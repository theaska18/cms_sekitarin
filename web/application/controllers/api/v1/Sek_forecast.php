<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Demand / low-stock forecasting for tracked products of a business account. */
class Sek_forecast extends Sek_api_base
{
    /** GET /accounts/{id}/stock-forecast */
    public function stock($account_id = 0)
    {
        if (!$this->require_method('GET') || !$this->require_auth()) return;
        $account = $this->manager_account((int) $account_id);
        if ($account === NULL) return;
        $services = $this->db->select('service_id, name, stock_quantity, stock_min, cost_price, price, currency')
            ->where('account_id', (int) $account_id)
            ->where('track_stock', 1)
            ->where('is_active', 1)
            ->order_by('name', 'ASC')->get('sek_service')->result_array();
        $since14 = gmdate('Y-m-d H:i:s', time() - 14 * 86400);
        $since7 = gmdate('Y-m-d H:i:s', time() - 7 * 86400);
        $rows14 = $this->db->select('oi.service_id, COALESCE(SUM(oi.quantity),0) AS qty')
            ->from('sek_order_item oi')
            ->join('sek_order o', 'o.order_id = oi.order_id', 'inner')
            ->where('o.provider_account_id', (int) $account_id)
            ->where('o.status', 'completed')
            ->where('o.created_at >=', $since14)
            ->where('oi.service_id IS NOT NULL', NULL, FALSE)
            ->group_by('oi.service_id')->get()->result_array();
        $sold14 = array();
        foreach ($rows14 as $r) $sold14[(int) $r['service_id']] = (float) $r['qty'];
        $rows7 = $this->db->select('oi.service_id, COALESCE(SUM(oi.quantity),0) AS qty')
            ->from('sek_order_item oi')
            ->join('sek_order o', 'o.order_id = oi.order_id', 'inner')
            ->where('o.provider_account_id', (int) $account_id)
            ->where('o.status', 'completed')
            ->where('o.created_at >=', $since7)
            ->where('oi.service_id IS NOT NULL', NULL, FALSE)
            ->group_by('oi.service_id')->get()->result_array();
        $sold7 = array();
        foreach ($rows7 as $r) $sold7[(int) $r['service_id']] = (float) $r['qty'];

        $items = array();
        $counts = array('out' => 0, 'critical' => 0, 'low' => 0, 'ok' => 0);
        foreach ($services as $svc) {
            $id = (int) $svc['service_id'];
            $stock = $svc['stock_quantity'] !== NULL ? (float) $svc['stock_quantity'] : 0.0;
            $stockMin = max(0.0, (float) ($svc['stock_min'] ?? 0));
            $avgDaily = round(($sold14[$id] ?? 0.0) / 14.0, 2);
            $avg7 = round(($sold7[$id] ?? 0.0) / 7.0, 2);
            $daysLeft = $avgDaily > 0.01 ? round($stock / $avgDaily, 1) : NULL;
            $status = 'ok';
            if ($stock <= 0) {
                $status = 'out';
            } elseif (($stockMin > 0 && $stock <= $stockMin) || ($daysLeft !== NULL && $daysLeft <= 2)) {
                $status = 'critical';
            } elseif ($daysLeft !== NULL && $daysLeft <= 7) {
                $status = 'low';
            }
            $counts[$status]++;
            $target = max($stockMin, ceil($avg7 > 0 ? $avg7 * 7 : $avgDaily * 7));
            $reorder = max(0, (int) ceil($target - $stock));
            $items[] = array(
                'service_id' => $id,
                'name' => (string) $svc['name'],
                'currency' => (string) ($svc['currency'] ?? ($account['currency_code'] ?? 'IDR')),
                'stock' => $stock,
                'stock_min' => $stockMin,
                'sold_7d' => $sold7[$id] ?? 0.0,
                'sold_14d' => $sold14[$id] ?? 0.0,
                'avg_daily_7d' => $avg7,
                'avg_daily_14d' => $avgDaily,
                'days_left' => $daysLeft,
                'status' => $status,
                'reorder_qty' => $reorder,
                'cost_price' => $svc['cost_price'] !== NULL ? (float) $svc['cost_price'] : NULL,
            );
        }
        $order = array('out' => 0, 'critical' => 1, 'low' => 2, 'ok' => 3);
        usort($items, function ($a, $b) use ($order) {
            $oa = $order[$a['status']]; $ob = $order[$b['status']];
            if ($oa !== $ob) return $oa <=> $ob;
            $da = $a['days_left'] === NULL ? 999999 : $a['days_left'];
            $db = $b['days_left'] === NULL ? 999999 : $b['days_left'];
            return $da <=> $db;
        });
        $this->api_response->ok(array(
            'items' => $items,
            'summary' => $counts,
            'period_days' => 14,
            'generated_at' => $this->utc(gmdate('Y-m-d H:i:s')),
        ));
    }

    private function manager_account($account_id)
    {
        $account = $this->sek_account_model->find((int) $account_id);
        $role = is_array($account)
            ? $this->sek_account_model->member_role((int) $account_id, (int) $this->api_auth->user_id())
            : NULL;
        if (!is_array($account) || !in_array($role, array('owner', 'manager'), TRUE)
            || (string) $account['type_code'] === 'personal') {
            $this->api_response->error('forbidden', 'Akses usaha ditolak.', 403);
            return NULL;
        }
        return $account;
    }
}
