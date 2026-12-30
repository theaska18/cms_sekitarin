<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Service catalog and order state machine. */
class Sek_order_model extends CI_Model
{
    public function services($account_id, $active_only = TRUE)
    {
        $this->db->where('account_id', (int) $account_id);
        if ($active_only) {
            $this->db->where('is_active', 1);
        }
        return $this->db->order_by('kind', 'ASC')->order_by('name', 'ASC')
            ->get('sek_service')
            ->result_array();
    }

    public function find_service($service_id)
    {
        return $this->db->where('service_id', (int) $service_id)
            ->limit(1)
            ->get('sek_service')
            ->row_array();
    }

    public function sold_counts($service_ids)
    {
        if (!$service_ids) {
            return array();
        }
        $rows = $this->db
            ->select('oi.service_id, SUM(oi.quantity) AS sold', FALSE)
            ->from('sek_order_item oi')
            ->join('sek_order o', 'o.order_id = oi.order_id', 'inner')
            ->where_in('oi.service_id', array_map('intval', $service_ids))
            ->where('o.status', 'completed')
            ->group_by('oi.service_id')
            ->get()
            ->result_array();
        $counts = array();
        foreach ($rows as $row) {
            $counts[(int) $row['service_id']] = (int) $row['sold'];
        }
        return $counts;
    }

    public function options_for($service_ids)
    {
        if (!$service_ids) {
            return array();
        }
        $rows = $this->db->where_in('service_id', array_map('intval', $service_ids))
            ->order_by('sort_order', 'ASC')
            ->order_by('option_id', 'ASC')
            ->get('sek_service_option')
            ->result_array();
        $grouped = array();
        foreach ($rows as $row) {
            $grouped[(int) $row['service_id']][] = $row;
        }
        return $grouped;
    }

    public function find_service_option($option_id)
    {
        return $this->db->where('option_id', (int) $option_id)
            ->limit(1)
            ->get('sek_service_option')
            ->row_array();
    }

    public function replace_service_options($service_id, $options)
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->where('service_id', (int) $service_id)->delete('sek_service_option');
        $order = 0;
        foreach ($options as $option) {
            $this->db->insert('sek_service_option', array(
                'service_id' => (int) $service_id,
                'group_name' => isset($option['group_name']) ? (string) $option['group_name'] : '',
                'name' => (string) $option['name'],
                'price_delta' => round((float) $option['price_delta'], 2),
                'is_active' => !empty($option['is_active']) ? 1 : 0,
                'sort_order' => $order++,
                'created_at' => $now,
                'updated_at' => $now,
            ));
        }
        return TRUE;
    }

    public function create_service($account_id, $data)
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_service', array(
            'account_id' => (int) $account_id,
            'name' => (string) $data['name'],
            'description' => isset($data['description']) ? $data['description'] : NULL,
            'price' => round((float) $data['price'], 2),
            'discount_price' => isset($data['discount_price'])
                ? round((float) $data['discount_price'], 2) : NULL,
            'currency' => isset($data['currency']) ? strtoupper((string) $data['currency']) : 'IDR',
            'unit' => isset($data['unit']) && (string) $data['unit'] !== ''
                ? (string) $data['unit'] : 'item',
            'kind' => (string) $data['kind'],
            'duration_minutes' => isset($data['duration_minutes']) ? (int) $data['duration_minutes'] : NULL,
            'available_days' => isset($data['available_days']) ? $data['available_days'] : NULL,
            'available_from' => isset($data['available_from']) ? $data['available_from'] : NULL,
            'available_to' => isset($data['available_to']) ? $data['available_to'] : NULL,
            'category' => isset($data['category']) && (string) $data['category'] !== ''
                ? (string) $data['category'] : NULL,
            'sku' => isset($data['sku']) && (string) $data['sku'] !== ''
                ? (string) $data['sku'] : NULL,
            'weight_grams' => isset($data['weight_grams']) ? (int) $data['weight_grams'] : NULL,
            'track_stock' => !empty($data['track_stock']) ? 1 : 0,
            'stock_quantity' => isset($data['stock_quantity']) ? (int) $data['stock_quantity'] : NULL,
            'stock_min' => isset($data['stock_min']) ? (int) $data['stock_min'] : NULL,
            'min_order' => isset($data['min_order']) ? max(1, (int) $data['min_order']) : 1,
            'image_media_id' => isset($data['image_media_id']) ? (int) $data['image_media_id'] : NULL,
            'is_active' => array_key_exists('is_active', $data)
                ? (!empty($data['is_active']) ? 1 : 0) : 1,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        return (int) $this->db->insert_id();
    }

    public function update_service($service_id, $fields)
    {
        if (!$fields) {
            return TRUE;
        }
        $fields['updated_at'] = gmdate('Y-m-d H:i:s');
        return $this->db->where('service_id', (int) $service_id)
            ->update('sek_service', $fields);
    }

    public function archive_service($service_id)
    {
        return $this->db->where('service_id', (int) $service_id)
            ->update('sek_service', array('is_active' => 0, 'updated_at' => gmdate('Y-m-d H:i:s')));
    }

    public function create_order($customer_user_id, $customer_account_id, $provider_account_id, $type, $items, $data)
    {
        $now = gmdate('Y-m-d H:i:s');
        $subtotal = 0.0;
        foreach ($items as $item) {
            $subtotal += (float) $item['subtotal'];
        }
        $discount_total = isset($data['discount_total']) ? max(0.0, (float) $data['discount_total']) : 0.0;
        $discount_total = min($discount_total, max(0.0, $subtotal));
        $delivery_fee = isset($data['delivery_fee']) ? round((float) $data['delivery_fee'], 2) : 0.0;
        $loyalty_discount = isset($data['loyalty_discount']) ? max(0.0, (float) $data['loyalty_discount']) : 0.0;
        $points_redeemed = isset($data['points_redeemed']) ? max(0, (int) $data['points_redeemed']) : 0;
        $this->db->trans_start();
        $this->db->insert('sek_order', array(
            'code' => $this->unique_code(),
            'type' => (string) $type,
            'customer_user_id' => (int) $customer_user_id,
            'customer_account_id' => $customer_account_id !== NULL ? (int) $customer_account_id : NULL,
            'provider_account_id' => (int) $provider_account_id,
            'status' => 'pending',
            'subtotal' => round($subtotal, 2),
            'discount_total' => round($discount_total, 2),
            'voucher_code' => isset($data['voucher_code']) ? $data['voucher_code'] : NULL,
            'loyalty_discount' => round($loyalty_discount, 2),
            'points_redeemed' => $points_redeemed,
            'outlet_id' => isset($data['outlet_id']) ? $data['outlet_id'] : NULL,
            'delivery_fee' => $delivery_fee,
            'total' => round(max(0.0, $subtotal - $discount_total - $loyalty_discount + $delivery_fee), 2),
            'currency' => isset($data['currency']) ? strtoupper((string) $data['currency']) : 'IDR',
            'payment_method' => isset($data['payment_method']) ? (string) $data['payment_method'] : 'cash',
            'notes' => isset($data['notes']) ? $data['notes'] : NULL,
            'delivery_address' => isset($data['delivery_address']) ? $data['delivery_address'] : NULL,
            'delivery_lat' => isset($data['delivery_lat']) ? $data['delivery_lat'] : NULL,
            'delivery_lng' => isset($data['delivery_lng']) ? $data['delivery_lng'] : NULL,
            'delivery_mode' => isset($data['delivery_mode']) ? $data['delivery_mode'] : NULL,
            'pickup_address' => isset($data['pickup_address']) ? $data['pickup_address'] : NULL,
            'pickup_lat' => isset($data['pickup_lat']) ? $data['pickup_lat'] : NULL,
            'pickup_lng' => isset($data['pickup_lng']) ? $data['pickup_lng'] : NULL,
            'dropoff_address' => isset($data['dropoff_address']) ? $data['dropoff_address'] : NULL,
            'dropoff_lat' => isset($data['dropoff_lat']) ? $data['dropoff_lat'] : NULL,
            'dropoff_lng' => isset($data['dropoff_lng']) ? $data['dropoff_lng'] : NULL,
            'scheduled_at' => isset($data['scheduled_at']) ? $data['scheduled_at'] : NULL,
            'live_id' => isset($data['live_id']) ? (int) $data['live_id'] : NULL,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        $order_id = (int) $this->db->insert_id();
        if ($points_redeemed > 0) {
            $loyalty_user = (int) $customer_user_id;
            $this->db->set('points', 'GREATEST(0, points - ' . $points_redeemed . ')', FALSE)
                ->set('updated_at', $now)
                ->where('account_id', (int) $provider_account_id)
                ->where('user_id', $loyalty_user)
                ->update('sek_loyalty');
            $this->db->insert('sek_loyalty_entry', array(
                'account_id' => (int) $provider_account_id,
                'user_id' => $loyalty_user,
                'order_id' => $order_id,
                'delta' => -$points_redeemed,
                'note' => 'Poin dipakai untuk order',
                'created_at' => $now,
            ));
        }
        foreach ($items as $item) {
            $this->db->insert('sek_order_item', array(
                'order_id' => $order_id,
                'service_id' => isset($item['service_id']) ? (int) $item['service_id'] : NULL,
                'name' => (string) $item['name'],
                'price' => round((float) $item['price'], 2),
                'original_price' => isset($item['original_price'])
                    ? round((float) $item['original_price'], 2) : NULL,
                'quantity' => (int) $item['quantity'],
                'subtotal' => round((float) $item['subtotal'], 2),
                'options_text' => isset($item['options_text']) ? $item['options_text'] : NULL,
                'flash_sale_id' => isset($item['flash_sale_id']) ? (int) $item['flash_sale_id'] : NULL,
            ));
        }
        $this->db->insert('sek_order_event', array(
            'order_id' => $order_id,
            'status' => 'pending',
            'actor_user_id' => (int) $customer_user_id,
            'note' => 'Order dibuat.',
            'created_at' => $now,
        ));
        $this->db->trans_complete();
        return $this->db->trans_status() ? $order_id : NULL;
    }

    public function find_order($order_id)
    {
        return $this->db->select('o.*, a.handle AS provider_handle, a.display_name AS provider_name, '
                . 'a.type_code AS provider_type, a.avatar_media_id AS provider_avatar_media_id, '
                . 'u.display_name AS customer_name')
            ->from('sek_order o')
            ->join('sek_account a', 'a.account_id = o.provider_account_id', 'inner')
            ->join('sek_user u', 'u.user_id = o.customer_user_id', 'inner')
            ->where('o.order_id', (int) $order_id)
            ->limit(1)
            ->get()
            ->row_array();
    }

    public function list_for_customer($user_id, $status, $before_id, $limit)
    {
        $query = $this->base_order_query();
        $query->where('o.customer_user_id', (int) $user_id);
        if ($status !== NULL && $status !== '') {
            $query->where('o.status', (string) $status);
        }
        if ((int) $before_id > 0) {
            $query->where('o.order_id <', (int) $before_id);
        }
        return $query->limit(max(1, min(50, (int) $limit)) + 1)->get()->result_array();
    }

    public function list_for_provider($account_id, $status, $before_id, $limit)
    {
        $query = $this->base_order_query();
        $query->where('o.provider_account_id', (int) $account_id);
        if ($status !== NULL && $status !== '') {
            $query->where('o.status', (string) $status);
        }
        if ((int) $before_id > 0) {
            $query->where('o.order_id <', (int) $before_id);
        }
        return $query->limit(max(1, min(50, (int) $limit)) + 1)->get()->result_array();
    }

    public function list_for_provider_accounts($account_ids, $status, $before_id, $limit)
    {
        $ids = array_values(array_filter(array_map('intval', (array) $account_ids)));
        if (!$ids) {
            return array();
        }
        $query = $this->base_order_query();
        $query->where_in('o.provider_account_id', $ids);
        if ($status !== NULL && $status !== '') {
            $query->where('o.status', (string) $status);
        }
        if ((int) $before_id > 0) {
            $query->where('o.order_id <', (int) $before_id);
        }
        return $query->limit(max(1, min(50, (int) $limit)) + 1)->get()->result_array();
    }

    public function items_for($order_ids)
    {
        if (!$order_ids) {
            return array();
        }
        $rows = $this->db->where_in('order_id', array_map('intval', $order_ids))
            ->order_by('item_id', 'ASC')
            ->get('sek_order_item')
            ->result_array();
        $grouped = array();
        foreach ($rows as $row) {
            $grouped[(int) $row['order_id']][] = $row;
        }
        return $grouped;
    }

    public function items($order_id)
    {
        return $this->db->where('order_id', (int) $order_id)
            ->order_by('item_id', 'ASC')
            ->get('sek_order_item')
            ->result_array();
    }

    public function events($order_id)
    {
        return $this->db->select('e.*, u.display_name AS actor_name')
            ->from('sek_order_event e')
            ->join('sek_user u', 'u.user_id = e.actor_user_id', 'left')
            ->where('e.order_id', (int) $order_id)
            ->order_by('e.event_id', 'ASC')
            ->get()
            ->result_array();
    }

    public function transition($order_id, $status, $actor_user_id, $note = NULL, $fields = array())
    {
        $now = gmdate('Y-m-d H:i:s');
        $update = array_merge($fields, array('status' => (string) $status, 'updated_at' => $now));
        if ($status === 'accepted') {
            $update['accepted_at'] = $now;
        } elseif ($status === 'in_progress' || $status === 'delivering') {
            $update['started_at'] = $now;
        } elseif ($status === 'completed') {
            $update['completed_at'] = $now;
        } elseif ($status === 'cancelled') {
            $update['cancelled_at'] = $now;
        }

        $this->db->trans_start();
        $this->db->where('order_id', (int) $order_id)->update('sek_order', $update);
        $this->db->insert('sek_order_event', array(
            'order_id' => (int) $order_id,
            'status' => (string) $status,
            'actor_user_id' => (int) $actor_user_id,
            'note' => $note !== NULL ? mb_substr((string) $note, 0, 255) : NULL,
            'created_at' => $now,
        ));
        $this->db->trans_complete();
        if ($this->db->trans_status() && (string) $status === 'completed') {
            $this->award_loyalty((int) $order_id);
        }
        return $this->db->trans_status();
    }

    /** Awards loyalty points once per completed order (idempotent). */
    public function award_loyalty($order_id)
    {
        $order = $this->db->where('order_id', (int) $order_id)->limit(1)->get('sek_order')->row_array();
        if (!is_array($order) || (string) $order['status'] !== 'completed') return 0;
        if ((int) ($order['points_earned'] ?? 0) > 0) return (int) $order['points_earned'];
        $account = $this->db->where('account_id', (int) $order['provider_account_id'])->limit(1)
            ->get('sek_account')->row_array();
        if (!is_array($account) || (int) ($account['loyalty_enabled'] ?? 0) !== 1) return 0;
        $rate = max(0, (int) ($account['loyalty_points_per_100'] ?? 1));
        if ($rate <= 0) return 0;
        $base = max(0.0, (float) $order['subtotal'] - (float) ($order['discount_total'] ?? 0)
            - (float) ($order['loyalty_discount'] ?? 0));
        $now = gmdate('Y-m-d H:i:s');
        $user_id = (int) $order['customer_user_id'];
        $existing = $this->db->where('order_id', (int) $order_id)->where('delta >', 0)
            ->count_all_results('sek_loyalty_entry');
        if ($existing > 0) return 0;
        $existing_points_row = $this->db->select('points')->where('account_id', (int) $order['provider_account_id'])
            ->where('user_id', $user_id)->limit(1)->get('sek_loyalty')->row_array();
        $current_points = is_array($existing_points_row) ? max(0, (int) $existing_points_row['points']) : 0;
        $tier_bonus = $current_points >= 2000 ? 5.0 : ($current_points >= 500 ? 2.0 : 0.0);
        $cashback = max(0.0, (float) ($account['loyalty_cashback_percent'] ?? 0));
        $multiplier = 1.0 + (($tier_bonus + $cashback) / 100.0);
        $points = (int) floor($base * $rate / 100.0 * $multiplier);
        if ($points <= 0) return 0;
        $this->db->where('order_id', (int) $order_id)->update('sek_order', array('points_earned' => $points));
        $row = $this->db->where('account_id', (int) $order['provider_account_id'])
            ->where('user_id', $user_id)->limit(1)->get('sek_loyalty')->row_array();
        if (is_array($row)) {
            $this->db->set('points', 'points + ' . $points, FALSE)
                ->set('updated_at', $now)
                ->where('account_id', (int) $order['provider_account_id'])
                ->where('user_id', $user_id)->update('sek_loyalty');
        } else {
            $this->db->insert('sek_loyalty', array(
                'account_id' => (int) $order['provider_account_id'],
                'user_id' => $user_id,
                'points' => $points,
                'updated_at' => $now,
            ));
        }
        $this->db->insert('sek_loyalty_entry', array(
            'account_id' => (int) $order['provider_account_id'],
            'user_id' => $user_id,
            'order_id' => (int) $order_id,
            'delta' => $points,
            'note' => 'Poin dari order',
            'created_at' => $now,
        ));
        return $points;
    }

    public function stock_move($account_id, $service_id, $delta, $type, $note = NULL, $actor_user_id = NULL, $order_id = NULL)
    {
        if ((int) $delta === 0) return;
        $this->db->insert('sek_stock_movement', array(
            'account_id' => (int) $account_id,
            'service_id' => (int) $service_id,
            'delta' => (int) $delta,
            'type' => in_array($type, array('order', 'pos', 'void', 'in', 'out', 'adjust', 'opname'), TRUE) ? $type : 'adjust',
            'note' => $note !== NULL ? mb_substr((string) $note, 0, 255) : NULL,
            'order_id' => $order_id !== NULL ? (int) $order_id : NULL,
            'actor_user_id' => $actor_user_id !== NULL ? (int) $actor_user_id : NULL,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ));
    }

    public function low_stock_notify($provider_account_id, $service_id, $account = NULL)
    {
        $service = $this->find_service((int) $service_id);
        if (!is_array($service) || (int) ($service['track_stock'] ?? 0) !== 1) return;
        $stock = $service['stock_quantity'] !== NULL ? (int) $service['stock_quantity'] : NULL;
        $min = (int) ($service['stock_min'] ?? 0);
        if ($stock === NULL || $min <= 0 || $stock > $min) return;
        $store = is_array($account) ? $account : $this->db->where('account_id', (int) $provider_account_id)
            ->limit(1)->get('sek_account')->row_array();
        if (!is_array($store) || empty($store['user_id'])) return;
        $this->load->library('sek_notifier');
        $this->sek_notifier->notify_users(
            array((int) $store['user_id']),
            'stock_low',
            'Stok menipis',
            (string) $service['name'] . ' tersisa ' . $stock . '.',
            array('account_id' => (int) $provider_account_id, 'service_id' => (int) $service_id)
        );
    }

    public function set_payment($order_id, $status)
    {
        return $this->db->where('order_id', (int) $order_id)
            ->update('sek_order', array(
                'payment_status' => (string) $status,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ));
    }

    private function base_order_query()
    {
        return $this->db->select('o.*, a.handle AS provider_handle, a.display_name AS provider_name, '
                . 'a.type_code AS provider_type, a.avatar_media_id AS provider_avatar_media_id, '
                . 'u.display_name AS customer_name')
            ->from('sek_order o')
            ->join('sek_account a', 'a.account_id = o.provider_account_id', 'inner')
            ->join('sek_user u', 'u.user_id = o.customer_user_id', 'inner')
            ->order_by('o.order_id', 'DESC');
    }

    private function unique_code()
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $code = 'ORD-' . gmdate('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
            $existing = $this->db->where('code', $code)->count_all_results('sek_order');
            if ($existing === 0) {
                return $code;
            }
        }
        return 'ORD-' . gmdate('ymdHis') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
    }
}
