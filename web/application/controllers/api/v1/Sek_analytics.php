<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Business analytics: growth vs previous period, customers, products, outlets. */
class Sek_analytics extends Sek_api_base
{
    public function index($account_id = 0)
    {
        if (!$this->require_method('GET') || !$this->require_auth()) {
            return;
        }
        $account = $this->sek_account_model->find((int) $account_id);
        if (!is_array($account) || (string) $account['type_code'] === 'personal') {
            $this->api_response->error('not_found', 'Akun usaha tidak ditemukan.', 404);
            return;
        }
        $role = $this->sek_account_model->member_role((int) $account_id, $this->api_auth->user_id());
        if ($role === NULL) {
            $this->api_response->error('forbidden', 'Anda tidak memiliki akses ke akun ini.', 403);
            return;
        }
        if (!in_array($role, array('owner', 'manager'), TRUE)) {
            $this->api_response->error('forbidden', 'Hanya pemilik atau manajer yang dapat melihat analitik.', 403);
            return;
        }
        $days = (int) $this->input->get('days', TRUE);
        if ($days <= 0) $days = 30;
        $days = min(365, max(1, $days));
        $now = time();
        $start = $now - ($days * 86400);
        $prev_start = $start - ($days * 86400);
        $currency = (string) ($account['currency_code'] ?? 'IDR');

        $current = $this->db->select('order_id, customer_user_id, status, total, subtotal, discount_total, loyalty_discount, delivery_fee, outlet_id, created_at, completed_at')
            ->from('sek_order')
            ->where('provider_account_id', (int) $account_id)
            ->where('created_at >=', gmdate('Y-m-d H:i:s', $start))
            ->get()->result_array();
        $previous = $this->db->select('order_id, customer_user_id, status, total, created_at')
            ->from('sek_order')
            ->where('provider_account_id', (int) $account_id)
            ->where('status', 'completed')
            ->where('created_at >=', gmdate('Y-m-d H:i:s', $prev_start))
            ->where('created_at <', gmdate('Y-m-d H:i:s', $start))
            ->get()->result_array();

        $revenue = 0.0;
        $orders = 0;
        $completed_count = 0;
        $completed_ids = array();
        $customers_now = array();
        $daily = array();
        $hours = array_fill(0, 24, 0);
        $outlets = array();
        for ($i = 0; $i < $days; $i++) {
            $key = gmdate('Y-m-d', $start + ($i * 86400));
            $daily[$key] = array('date' => $key, 'revenue' => 0.0, 'orders' => 0);
        }
        foreach ($current as $row) {
            $status = (string) $row['status'];
            if ($status === 'cancelled') continue;
            $orders++;
            $day = substr((string) $row['created_at'], 0, 10);
            if (!isset($daily[$day])) {
                $daily[$day] = array('date' => $day, 'revenue' => 0.0, 'orders' => 0);
            }
            $daily[$day]['orders']++;
            $hour = (int) substr((string) $row['created_at'], 11, 2);
            if ($hour >= 0 && $hour < 24) $hours[$hour]++;
            if ($status !== 'completed') continue;
            $total = (float) $row['total'];
            $revenue += $total;
            $completed_count++;
            $daily[$day]['revenue'] += $total;
            $completed_ids[] = (int) $row['order_id'];
            $uid = (int) $row['customer_user_id'];
            $customers_now[$uid] = TRUE;
            $oid = $row['outlet_id'] !== NULL ? (int) $row['outlet_id'] : 0;
            if (!isset($outlets[$oid])) $outlets[$oid] = array('outlet_id' => $oid, 'name' => 'Tanpa outlet', 'revenue' => 0.0, 'orders' => 0);
            $outlets[$oid]['revenue'] += $total;
            $outlets[$oid]['orders']++;
        }
        $prev_revenue = 0.0;
        foreach ($previous as $row) $prev_revenue += (float) $row['total'];
        $prev_orders = count($previous);

        $new_customers = 0;
        $returning = 0;
        foreach (array_keys($customers_now) as $uid) {
            $prior = $this->db->where('provider_account_id', (int) $account_id)
                ->where('customer_user_id', (int) $uid)
                ->where('status', 'completed')
                ->where('created_at <', gmdate('Y-m-d H:i:s', $start))
                ->count_all_results('sek_order');
            if ($prior > 0) $returning++;
            else $new_customers++;
        }
        $total_customers = $new_customers + $returning;
        $repeat_rate = $total_customers > 0 ? round(($returning / $total_customers) * 100, 1) : 0.0;

        $top_products = array();
        if ($completed_ids) {
            $rows = $this->db->select('name, SUM(quantity) AS qty, SUM(subtotal) AS revenue')
                ->where_in('order_id', $completed_ids)
                ->group_by('name')
                ->order_by('revenue', 'DESC')
                ->limit(10)
                ->get('sek_order_item')->result_array();
            foreach ($rows as $row) {
                $top_products[] = array(
                    'name' => (string) $row['name'],
                    'quantity' => (int) $row['qty'],
                    'revenue' => (float) $row['revenue'],
                );
            }
        }
        $outlet_names = array();
        foreach ($this->db->where('account_id', (int) $account_id)->get('sek_outlet')->result_array() as $outlet) {
            $outlet_names[(int) $outlet['outlet_id']] = (string) $outlet['name'];
        }
        $outlet_rows = array();
        foreach ($outlets as $oid => $entry) {
            if ($oid > 0 && isset($outlet_names[$oid])) $entry['name'] = $outlet_names[$oid];
            $outlet_rows[] = $entry;
        }
        usort($outlet_rows, function ($a, $b) { return $b['revenue'] <=> $a['revenue']; });

        $peak = array();
        foreach ($hours as $hour => $count) {
            if ($count <= 0) continue;
            $peak[] = array('hour' => $hour, 'orders' => $count);
        }
        usort($peak, function ($a, $b) { return $b['orders'] <=> $a['orders']; });

        $daily_rows = array_values($daily);
        usort($daily_rows, function ($a, $b) { return strcmp($a['date'], $b['date']); });

        $this->api_response->ok(array(
            'currency' => $currency,
            'days' => $days,
            'summary' => array(
                'revenue' => round($revenue, 2),
                'orders' => $orders,
                'avg_order' => $completed_count > 0 ? round($revenue / $completed_count, 2) : 0.0,
                'new_customers' => $new_customers,
                'returning_customers' => $returning,
                'repeat_rate' => $repeat_rate,
                'prev_revenue' => round($prev_revenue, 2),
                'prev_orders' => $prev_orders,
                'revenue_change' => $prev_revenue > 0 ? round((($revenue - $prev_revenue) / $prev_revenue) * 100, 1) : NULL,
                'orders_change' => $prev_orders > 0 ? round((($orders - $prev_orders) / $prev_orders) * 100, 1) : NULL,
            ),
            'daily' => $daily_rows,
            'top_products' => $top_products,
            'outlets' => $outlet_rows,
            'peak_hours' => array_slice($peak, 0, 6),
        ));
    }
}
