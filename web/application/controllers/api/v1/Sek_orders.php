<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Food, service, and ride orders with a shared state machine. */
class Sek_orders extends Sek_api_base
{
    private $allowed_statuses = array('pending', 'accepted', 'in_progress', 'delivering', 'completed', 'cancelled');

    public function index()
    {
        $this->expire_pending_orders();
        if (!$this->require_method(array('GET', 'POST'))) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) === 'POST') {
            $this->create_order();
            return;
        }

        $role = strtolower(trim((string) $this->input->get('role', TRUE)));
        $role = $role === 'provider' ? 'provider' : 'customer';
        $status = strtolower(trim((string) $this->input->get('status', TRUE)));
        if ($status !== '' && !in_array($status, $this->allowed_statuses, TRUE)) {
            $this->api_response->error('validation_error', 'status tidak valid.', 422);
            return;
        }
        $before = (int) $this->input->get('before_id', TRUE);
        $limit = (int) $this->input->get('limit', TRUE);
        $limit = $limit > 0 ? min(50, $limit) : 20;

        if ($role === 'provider') {
            if ((int) $this->input->get('all_accounts', TRUE) === 1) {
                $ids = array();
                foreach ($this->sek_account_model->list_for_user($this->api_auth->user_id()) as $row) {
                    if ((string) $row['type_code'] !== 'personal') {
                        $ids[] = (int) $row['account_id'];
                    }
                }
                $rows = $this->sek_order_model->list_for_provider_accounts(
                    $ids, $status, $before, $limit
                );
            } else {
                $account = $this->account_context(TRUE);
                if ($account === NULL) {
                    return;
                }
                $rows = $this->sek_order_model->list_for_provider(
                    (int) $account['account_id'], $status, $before, $limit
                );
            }
        } else {
            $rows = $this->sek_order_model->list_for_customer($this->api_auth->user_id(), $status, $before, $limit);
        }
        $has_more = count($rows) > $limit;
        if ($has_more) {
            $rows = array_slice($rows, 0, $limit);
        }
        $this->api_response->ok(array(
            'data' => $this->order_payloads($rows),
            'has_more' => $has_more,
            'role' => $role,
        ));
    }

    /** POST /orders/delivery-estimate — system delivery fee quote for a destination. */
    public function delivery_estimate()
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        if (!$this->api_auth->rate_limit('order_delivery_quote|' . $this->api_auth->user_id(), 120, 3600, 60)) {
            $this->api_response->error('rate_limited', 'Terlalu banyak permintaan ongkir. Coba lagi nanti.', 429);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $provider_id = isset($body['provider_account_id']) ? (int) $body['provider_account_id'] : 0;
        $provider = $provider_id > 0 ? $this->sek_account_model->find($provider_id) : NULL;
        if (!is_array($provider) || (string) $provider['status'] !== 'active') {
            $this->api_response->error('validation_error', 'Akun penyedia tidak valid.', 422);
            return;
        }
        $point = isset($body['delivery']) && is_array($body['delivery']) ? $body['delivery'] : $body;
        $lat = $point['lat'] ?? NULL;
        $lng = $point['lng'] ?? NULL;
        if (!$this->valid_lat($lat) || !$this->valid_lng($lng)) {
            $this->api_response->error('validation_error', 'Titik antar tidak valid.', 422);
            return;
        }
        $quote = $this->delivery_quote($provider, (float) $lat, (float) $lng);
        if ($quote === NULL) {
            $this->api_response->error('unprocessable', 'Lokasi penyedia belum diatur.', 422);
            return;
        }
        $delivery_mode = isset($body['delivery_mode'])
            ? strtolower(trim((string) $body['delivery_mode'])) : 'external';
        if ($delivery_mode === 'internal') {
            $quote = $this->internal_delivery_quote($provider, $quote);
        }
        $this->api_response->ok(array('quote' => $quote));
    }

    /** GET /orders/pos/shift — today's POS shift summary. */
    public function pos_shift()
    {
        if (!$this->require_method('GET') || !$this->require_auth()) return;
        $account_id = (int) $this->viewer_account_id();
        $account = $account_id > 0 ? $this->sek_account_model->find($account_id) : NULL;
        $role = is_array($account) ? $this->sek_account_model->member_role($account_id, $this->api_auth->user_id()) : NULL;
        if (!is_array($account) || $role === NULL || $role === 'courier') {
            $this->api_response->error('forbidden', 'Akun usaha tidak valid.', 403);
            return;
        }
        $date = trim((string) $this->input->get('date', TRUE));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = gmdate('Y-m-d');
        $start = $date . ' 00:00:00';
        $end = $date . ' 23:59:59';
        $rows = $this->db->where('provider_account_id', $account_id)
            ->where('created_at >=', $start)->where('created_at <=', $end)
            ->like('notes', '[POS#', 'after')
            ->order_by('order_id', 'DESC')->get('sek_order')->result_array();
        $cash = 0.0; $transfer = 0.0; $voidTotal = 0.0; $cashCount = 0; $transferCount = 0; $voidCount = 0; $activeCount = 0;
        foreach ($rows as $row) {
            if ((string) $row['status'] === 'cancelled') {
                $voidCount++;
                $voidTotal += (float) $row['total'];
                continue;
            }
            $activeCount++;
            if ((string) $row['payment_method'] === 'transfer') {
                $transfer += (float) $row['total'];
                $transferCount++;
            } else {
                $cash += (float) $row['total'];
                $cashCount++;
            }
        }
        $this->api_response->ok(array(
            'date' => $date,
            'currency' => (string) ($account['currency_code'] ?? 'IDR'),
            'summary' => array(
                'orders' => $activeCount,
                'cash_total' => round($cash, 2),
                'cash_count' => $cashCount,
                'transfer_total' => round($transfer, 2),
                'transfer_count' => $transferCount,
                'void_count' => $voidCount,
                'void_total' => round($voidTotal, 2),
                'total' => round($cash + $transfer, 2),
            ),
            'orders' => array_map(function ($row) {
                return array(
                    'order_id' => (int) $row['order_id'],
                    'code' => (string) $row['code'],
                    'total' => (float) $row['total'],
                    'payment_method' => (string) $row['payment_method'],
                    'payment_status' => (string) $row['payment_status'],
                    'status' => (string) $row['status'],
                    'created_at' => $this->utc($row['created_at']),
                );
            }, array_slice($rows, 0, 50)),
        ));
    }

    /** POST /orders/pos/{id}/void — cancel a same-day POS sale and restock. */
    public function pos_void($order_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $order = $this->sek_order_model->find_order((int) $order_id);
        if (!is_array($order)) {
            $this->api_response->error('not_found', 'Order tidak ditemukan.', 404);
            return;
        }
        $account_id = (int) $order['provider_account_id'];
        $role = $this->sek_account_model->member_role($account_id, $this->api_auth->user_id());
        if (!in_array($role, array('owner', 'manager', 'staff', 'cashier'), TRUE)) {
            $this->api_response->error('forbidden', 'Tidak memiliki akses ke order ini.', 403);
            return;
        }
        if (strpos((string) ($order['notes'] ?? ''), '[POS#') === FALSE) {
            $this->api_response->error('unprocessable', 'Hanya transaksi kasir yang dapat di-void.', 422);
            return;
        }
        if ((string) $order['status'] === 'cancelled') {
            $this->api_response->error('unprocessable', 'Transaksi sudah dibatalkan.', 422);
            return;
        }
        if (substr((string) $order['created_at'], 0, 10) !== gmdate('Y-m-d')) {
            $this->api_response->error('unprocessable', 'Hanya transaksi hari ini yang dapat di-void.', 422);
            return;
        }
        $body = $this->body();
        $reason = is_array($body) && isset($body['reason']) ? mb_substr(trim((string) $body['reason']), 0, 200) : '';
        $this->restock_order((int) $order_id);
        $this->sek_order_model->transition((int) $order_id, 'cancelled', (int) $this->api_auth->user_id(),
            'Void kasir' . ($reason !== '' ? ': ' . $reason : ''));
        $this->sek_order_model->set_payment((int) $order_id, 'refunded');
        if ((int) ($order['points_earned'] ?? 0) > 0) {
            $pts = (int) $order['points_earned'];
            $this->db->set('points', 'GREATEST(0, points - ' . $pts . ')', FALSE)
                ->where('account_id', $account_id)
                ->where('user_id', (int) $order['customer_user_id'])
                ->update('sek_loyalty');
            $this->db->insert('sek_loyalty_entry', array(
                'account_id' => $account_id,
                'user_id' => (int) $order['customer_user_id'],
                'order_id' => (int) $order_id,
                'delta' => -$pts,
                'note' => 'Void kasir',
                'created_at' => gmdate('Y-m-d H:i:s'),
            ));
        }
        $fresh = $this->sek_order_model->find_order((int) $order_id);
        $this->db->insert('sek_staff_activity', array(
            'account_id' => $account_id,
            'user_id' => (int) $this->api_auth->user_id(),
            'action' => 'pos_void',
            'detail' => 'Void ' . (string) $fresh['code'] . ($reason !== '' ? ' · ' . $reason : ''),
            'created_at' => gmdate('Y-m-d H:i:s'),
        ));
        $this->publish_order($fresh);
        $this->dispatch_webhooks((int) $fresh['provider_account_id'], 'order.updated', $this->order_webhook_data($fresh));
        $this->api_response->ok(array('order' => $this->order_payload($fresh)));
    }

    /** POST /orders/pos — walk-in sale recorded by a business (cash/POS). */
    public function pos()
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $account_id = isset($body['account_id']) ? (int) $body['account_id'] : (int) $this->viewer_account_id();
        $account = $account_id > 0 ? $this->sek_account_model->find($account_id) : NULL;
        $role = is_array($account)
            ? $this->sek_account_model->member_role($account_id, $this->api_auth->user_id()) : NULL;
        if (!is_array($account) || $role === NULL || (string) $account['status'] === 'archived'
            || (string) $account['type_code'] === 'personal') {
            $this->api_response->error('forbidden', 'Akun usaha tidak valid.', 403);
            return;
        }
        if ($role === 'courier') {
            $this->api_response->error('forbidden', 'Akun kurir tidak dapat membuka kasir.', 403);
            return;
        }
        $client_ref = isset($body['client_ref']) ? substr(trim((string) $body['client_ref']), 0, 64) : '';
        if ($client_ref !== '') {
            $marker = '%[POS#' . $client_ref . ']%';
            $existing = $this->db->select('order_id')
                ->where('provider_account_id', $account_id)
                ->like('notes', '[POS#' . $client_ref . ']', 'both')
                ->limit(1)->get('sek_order')->row_array();
            if (is_array($existing)) {
                $order = $this->sek_order_model->find_order((int) $existing['order_id']);
                $this->api_response->ok(array('order' => $this->order_payload($order)));
                return;
            }
            unset($marker);
        }
        $raw_items = isset($body['items']) && is_array($body['items']) ? $body['items'] : array();
        if (!$raw_items || count($raw_items) > 40) {
            $this->api_response->error('validation_error', 'items wajib (1–40 item).', 422);
            return;
        }
        $items = array();
        $subtotal = 0.0;
        $currency = 'IDR';
        $kind = 'product';
        $outlet_id = isset($body['outlet_id']) ? (int) $body['outlet_id'] : NULL;
        $outlet_name = '';
        if ($outlet_id !== NULL) {
            $outlet_row_check = $this->db->where('outlet_id', $outlet_id)
                ->where('account_id', $account_id)->limit(1)->get('sek_outlet')->row_array();
            if (is_array($outlet_row_check)) {
                $outlet_name = (string) $outlet_row_check['name'];
            } else {
                $outlet_id = NULL;
            }
        }
        $outlet_stock_ids = array();
        foreach ($raw_items as $index => $raw) {
            $service_id = isset($raw['service_id']) ? (int) $raw['service_id'] : 0;
            $quantity = isset($raw['quantity']) ? (int) $raw['quantity'] : 1;
            $service = $this->sek_order_model->find_service($service_id);
            if (!is_array($service) || (int) $service['account_id'] !== $account_id
                || (int) $service['is_active'] !== 1 || (string) $service['kind'] === 'ride') {
                $this->api_response->error('validation_error', 'Item ke-' . $index . ' tidak valid.', 422);
                return;
            }
            if ($quantity < 1 || $quantity > 999) {
                $this->api_response->error('validation_error', 'Quantity item harus 1–999.', 422);
                return;
            }
            $outlet_row = NULL;
            if ($outlet_id !== NULL) {
                $outlet_row = $this->db->where('service_id', $service_id)
                    ->where('outlet_id', $outlet_id)->limit(1)->get('sek_service_outlet')->row_array();
            }
            $effective_stock = isset($service['stock_quantity']) && $service['stock_quantity'] !== NULL
                ? (int) $service['stock_quantity'] : NULL;
            if (is_array($outlet_row) && $outlet_row['stock_quantity'] !== NULL) {
                $effective_stock = (int) $outlet_row['stock_quantity'];
                $outlet_stock_ids[$service_id] = TRUE;
            }
            if (isset($service['track_stock']) && (int) $service['track_stock'] === 1
                && $effective_stock !== NULL && $quantity > $effective_stock) {
                $this->api_response->error('stock_insufficient', 'Stok ' . (string) $service['name'] . ' tidak mencukupi.', 422);
                return;
            }
            $base_price = round((float) $service['price'], 2);
            if (is_array($outlet_row) && $outlet_row['price'] !== NULL) {
                $base_price = round((float) $outlet_row['price'], 2);
            }
            $discount = isset($service['discount_price']) && $service['discount_price'] !== NULL
                ? round((float) $service['discount_price'], 2) : NULL;
            if (is_array($outlet_row) && $outlet_row['discount_price'] !== NULL) {
                $discount = round((float) $outlet_row['discount_price'], 2);
            }
            $price = $base_price;
            if ($discount !== NULL && $discount > 0 && $discount < $base_price) {
                $price = $discount;
            }
            if ($outlet_id === NULL && !empty($service['outlet_id'])) {
                $outlet_id = (int) $service['outlet_id'];
            }
            $items[] = array(
                'service_id' => $service_id,
                'name' => (string) $service['name'],
                'price' => $price,
                'original_price' => $base_price,
                'quantity' => $quantity,
                'subtotal' => round($price * $quantity, 2),
            );
            $subtotal += round($price * $quantity, 2);
            if ($index === 0) {
                $currency = (string) ($service['currency'] ?? 'IDR');
                $kind = (string) $service['kind'];
            }
        }
        $payment = isset($body['payment_method']) ? strtolower(trim((string) $body['payment_method'])) : 'cash';
        if (!in_array($payment, array('cash', 'transfer'), TRUE)) {
            $this->api_response->error('validation_error', 'payment_method harus cash atau transfer.', 422);
            return;
        }
        $customer_name = isset($body['customer_name']) ? trim((string) $body['customer_name']) : '';
        $labels = array();
        if ($customer_name !== '') $labels[] = 'Pelanggan: ' . mb_substr($customer_name, 0, 60);
        if ($client_ref !== '') $labels[] = '[POS#' . $client_ref . ']';
        $notes = implode(' · ', $labels);
        $data = array(
            'currency' => $currency,
            'payment_method' => $payment,
        );
        if ($outlet_id !== NULL) $data['outlet_id'] = $outlet_id;
        if ($notes !== '') $data['notes'] = mb_substr($notes, 0, 500);
        $order_id = $this->sek_order_model->create_order(
            (int) $this->api_auth->user_id(),
            NULL,
            $account_id,
            $kind === 'product' ? 'food' : 'service',
            $items,
            $data
        );
        if ($order_id === NULL) {
            $this->api_response->error('server_error', 'Order gagal dibuat.', 500);
            return;
        }
        foreach ($items as $item) {
            $use_outlet_stock = $outlet_id !== NULL && !empty($outlet_stock_ids[(int) $item['service_id']]);
            if ($use_outlet_stock) {
                $this->db->query(
                    'UPDATE sek_service_outlet SET stock_quantity = stock_quantity - ?, updated_at = ? '
                    . 'WHERE service_id = ? AND outlet_id = ? AND stock_quantity IS NOT NULL AND stock_quantity >= ?',
                    array((int) $item['quantity'], gmdate('Y-m-d H:i:s'), (int) $item['service_id'], (int) $outlet_id, (int) $item['quantity'])
                );
            } else {
                $this->db->query(
                    'UPDATE sek_service SET stock_quantity = stock_quantity - ?, updated_at = ? '
                    . 'WHERE service_id = ? AND track_stock = 1 AND stock_quantity IS NOT NULL '
                    . 'AND stock_quantity >= ?',
                    array((int) $item['quantity'], gmdate('Y-m-d H:i:s'), (int) $item['service_id'], (int) $item['quantity'])
                );
            }
            $move_note = 'Penjualan kasir' . ($use_outlet_stock && $outlet_name !== '' ? ' · ' . $outlet_name : '');
            $this->sek_order_model->stock_move($account_id, (int) $item['service_id'], -(int) $item['quantity'], 'pos', $move_note, (int) $this->api_auth->user_id(), $order_id);
            $this->sek_order_model->low_stock_notify($account_id, (int) $item['service_id'], $account);
        }
        $now = gmdate('Y-m-d H:i:s');
        $staff_user = (int) $this->api_auth->user_id();
        $member = $this->db->select('commission_percent')->where('account_id', $account_id)
            ->where('user_id', $staff_user)->limit(1)->get('sek_account_member')->row_array();
        $commission_pct = is_array($member) ? max(0.0, min(100.0, (float) $member['commission_percent'])) : 0.0;
        $commission_amt = $commission_pct > 0 ? round($subtotal * $commission_pct / 100.0, 2) : 0.0;
        $this->db->where('order_id', $order_id)->update('sek_order', array(
            'staff_user_id' => $staff_user,
            'staff_commission' => $commission_amt,
        ));
        $this->sek_order_model->transition($order_id, 'completed', $staff_user,
            'Penjualan kasir', array('payment_status' => 'paid', 'paid_at' => $now, 'accepted_at' => $now));
        $order = $this->sek_order_model->find_order($order_id);
        $this->apply_commission($order);
        $order = $this->sek_order_model->find_order($order_id);
        $this->db->insert('sek_staff_activity', array(
            'account_id' => $account_id,
            'user_id' => (int) $this->api_auth->user_id(),
            'action' => 'pos_sale',
            'detail' => 'Order ' . (string) $order['code'] . ' · ' . number_format((float) $order['total'], 0, ',', '.') . ' ' . (string) $order['currency'],
            'created_at' => gmdate('Y-m-d H:i:s'),
        ));
        $this->publish_order($order);
        $this->dispatch_webhooks((int) $order['provider_account_id'], 'order.created', $this->order_webhook_data($order));
        $this->dispatch_webhooks((int) $order['provider_account_id'], 'order.completed', $this->order_webhook_data($order));
        $this->api_response->json(array('order' => $this->order_payload($order)), 201);
    }

    /** Self-delivery fee = configured base + per-km rate * route distance. */
    private function internal_delivery_quote($provider, $quote)
    {
        if (!is_array($quote)) {
            return $quote;
        }
        $base = isset($provider['internal_delivery_base'])
            ? max(0.0, (float) $provider['internal_delivery_base']) : 0.0;
        $per_km = isset($provider['internal_delivery_per_km'])
            ? max(0.0, (float) $provider['internal_delivery_per_km']) : 0.0;
        $distance_m = max(0.0, (float) ($quote['distance_m'] ?? 0));
        $km = $distance_m / 1000.0;
        $quote['delivery_fee'] = round(max(0.0, $base + ($per_km * $km)), 2);
        $quote['source'] = 'internal';
        $quote['zone'] = NULL;
        $quote['zone_name'] = NULL;
        $quote['breakdown'] = array(
            'distance_km' => round($km, 2),
            'base_fee' => $base,
            'per_km' => $per_km,
            'internal' => TRUE,
        );
        return $quote;
    }

    /** System-generated delivery fee using country/province/city rules. */
    private function delivery_quote($provider, $lat, $lng)
    {
        $provider_id = (int) $provider['account_id'];
        $shop = $this->sek_account_model->location($provider_id);
        if (!is_array($shop) || !isset($shop['lat'], $shop['lng'])
            || $shop['lat'] === NULL || $shop['lng'] === NULL) {
            return NULL;
        }
        $this->load->model('sek_route_model');
        $route = $this->sek_route_model->estimate(
            (float) $shop['lat'],
            (float) $shop['lng'],
            $lat,
            $lng
        );
        $distance_m = max(0, (int) ($route['distance_m'] ?? 0));
        $duration_s = max(0, (int) ($route['duration_s'] ?? 0));
        $currency = strtoupper(trim((string) ($provider['currency_code'] ?? 'IDR')));
        if (!preg_match('/^[A-Z]{3}$/', $currency)) {
            $currency = 'IDR';
        }
        $km = $distance_m / 1000;

        // Resolve the destination's country, province/state and city.
        $this->load->model('sek_area_model');
        $geo = $this->sek_area_model->reverse_geocode($lat, $lng);
        $country = strtoupper(trim((string) ($geo['country_code'] ?? '')));
        if ($country === '') {
            $country = strtoupper(trim((string) ($provider['country_code'] ?? 'ID')));
        }
        if (!preg_match('/^[A-Z]{2}$/', $country)) {
            $country = 'ID';
        }
        $region = mb_strtolower(trim((string) ($geo['region_name'] ?? '')));
        $city = mb_strtolower(trim((string) ($geo['city_name'] ?? '')));
        $country_name = trim((string) ($geo['country_name'] ?? ''));
        if ($country_name === '') {
            $country_name = $country;
        }

        $defaults = array(
            'zone_id' => NULL,
            'country_code' => $country,
            'region_name' => '',
            'city_name' => '',
            'country_name' => '',
            'currency_code' => $currency,
            'base_fee' => 5000.0,
            'per_km' => 2500.0,
            'step_km' => 0.5,
            'min_fee' => 5000.0,
            'max_fee' => 50000.0,
            'round_to' => 500.0,
            'rush_multiplier' => 1.0,
        );
        $rule = NULL;
        $best_score = 0;
        if ($this->db->table_exists('sek_delivery_zone')) {
            $rules = $this->db->where('is_active', 1)
                ->where('country_code', $country)
                ->order_by('zone_id', 'ASC')
                ->get('sek_delivery_zone')
                ->result_array();
            foreach ((array) $rules as $candidate) {
                $r_city = mb_strtolower(trim((string) ($candidate['city_name'] ?? '')));
                $r_region = mb_strtolower(trim((string) ($candidate['region_name'] ?? '')));
                if ($r_city !== '') {
                    if ($city === '' || $r_city !== $city) {
                        continue;
                    }
                    if ($r_region !== '' && $r_region !== $region) {
                        continue;
                    }
                    $score = 3;
                } elseif ($r_region !== '') {
                    if ($region === '' || $r_region !== $region) {
                        continue;
                    }
                    $score = 2;
                } else {
                    $score = 1;
                }
                if ($score > $best_score) {
                    $best_score = $score;
                    $rule = $candidate;
                }
            }
        }
        $source = 'formula';
        if (is_array($rule)) {
            $rule = array_merge($defaults, $rule);
            $source = 'zone';
        } else {
            $rule = $defaults;
        }
        $base = max(0.0, (float) $rule['base_fee']);
        $per_km = max(0.0, (float) $rule['per_km']);
        $step = max(0.0, (float) $rule['step_km']);
        $min_fee = max(0.0, (float) $rule['min_fee']);
        $max_fee = max($min_fee, (float) $rule['max_fee']);
        $round_to = max(0.0, (float) $rule['round_to']);
        $rush = max(1.0, (float) $rule['rush_multiplier']);

        $billable_km = ($step > 0 && $km > 0)
            ? ceil($km / $step) * $step
            : $km;
        $fee = $base + ($per_km * $billable_km);
        $rush_applied = FALSE;
        if ($rush > 1.0) {
            $timezone = !empty($provider['timezone'])
                ? (string) $provider['timezone'] : 'Asia/Jakarta';
            try {
                $now = new DateTime('now', new DateTimeZone($timezone));
                $hour = (int) $now->format('G') + ((int) $now->format('i')) / 60.0;
                $is_rush = ($hour >= 6.0 && $hour < 9.0)
                    || ($hour >= 16.0 && $hour < 19.5);
                if ($is_rush) {
                    $fee *= $rush;
                    $rush_applied = TRUE;
                }
            } catch (Exception $e) {
                $rush_applied = FALSE;
            }
        }
        $fee = max($min_fee, min($max_fee, $fee));
        if ($round_to > 0) {
            $fee = ceil($fee / $round_to) * $round_to;
            $fee = max($min_fee, min($max_fee, $fee));
        }
        $fee = round(max(0.0, $fee), 2);

        $parts = array();
        if (trim((string) $rule['city_name']) !== '') {
            $parts[] = trim((string) $rule['city_name']);
        }
        if (trim((string) $rule['region_name']) !== '') {
            $parts[] = trim((string) $rule['region_name']);
        }
        $rule_country = trim((string) ($rule['country_name'] ?? ''));
        if ($rule_country === '') {
            $rule_country = $country_name;
        }
        $zone_name = $parts ? implode(', ', array_unique($parts)) : $rule_country;

        return array(
            'delivery_fee' => $fee,
            'distance_m' => $distance_m,
            'duration_s' => $duration_s,
            'eta_min' => $duration_s > 0 ? (int) ceil($duration_s / 60) : 0,
            'currency' => $currency,
            'source' => $source,
            'zone' => $rule['zone_id'] !== NULL ? (int) $rule['zone_id'] : NULL,
            'zone_name' => $zone_name,
            'country_code' => $country,
            'region_name' => (string) ($geo['region_name'] ?? ''),
            'city_name' => (string) ($geo['city_name'] ?? ''),
            'breakdown' => array(
                'distance_km' => round($km, 2),
                'base_fee' => $base,
                'per_km' => $per_km,
                'billable_km' => round($billable_km, 2),
                'step_km' => $step,
                'min_fee' => $min_fee,
                'max_fee' => $max_fee,
                'round_to' => $round_to,
                'rush_multiplier' => $rush,
                'rush_applied' => $rush_applied,
            ),
        );
    }

    public function show($order_id = 0)
    {
        $this->expire_pending_orders();
        if (!$this->require_method('GET')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $order = $this->participant_order((int) $order_id);
        if ($order === NULL) {
            return;
        }
        $order = $this->auto_release_escrow_if_due($order);
        $payload = $this->order_payload($order);
        if ((int) $order['customer_user_id'] === (int) $this->api_auth->user_id()) {
            $payload['delivery_otp'] = !empty($order['delivery_otp']) ? (string) $order['delivery_otp'] : NULL;
        }
        $payload['events'] = array();
        foreach ($this->sek_order_model->events((int) $order_id) as $event) {
            $payload['events'][] = array(
                'status' => (string) $event['status'],
                'actor_user_id' => $event['actor_user_id'] !== NULL ? (int) $event['actor_user_id'] : NULL,
                'actor_name' => $event['actor_name'],
                'note' => $event['note'],
                'created_at' => $this->utc($event['created_at']),
            );
        }
        $this->api_response->ok(array('order' => $payload));
    }

    public function accept($order_id = 0)
    {
        if (!$this->require_method('POST')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $order = $this->provider_action_order((int) $order_id);
        if ($order === NULL) {
            return;
        }
        if (!in_array((string) $order['status'], array('pending'), TRUE)) {
            $this->api_response->error('unprocessable', 'Status order tidak mengizinkan aksi ini.', 422);
            return;
        }
        if ((string) ($order['payment_method'] ?? 'cash') === 'cash') {
            $base = max(0.0, (float) ($order['subtotal'] ?? 0) - (float) ($order['discount_total'] ?? 0));
            $fee = $this->marketplace_fee($base);
            $provider = $this->sek_account_model->find((int) $order['provider_account_id']);
            $owner = is_array($provider) ? (int) $provider['user_id'] : 0;
            $currency = (string) ($order['currency'] ?? 'IDR');
            $this->load->model('sek_wallet_model');
            if ($owner > 0 && !$this->sek_wallet_model->can_accept_cash($owner, $currency, $fee)) {
                $info = $this->sek_wallet_model->debt_info($owner, $currency);
                $this->api_response->error(
                    'debt_limit',
                    'Batas hutang tercapai. Lunasi hutang ' . number_format((float) $info['debt'], 0, ',', '.') . ' ' . $currency . ' terlebih dahulu.',
                    422,
                    array('debt' => $info['debt'], 'debt_limit' => $info['debt_limit'], 'currency' => $currency)
                );
                return;
            }
        }
        $this->sek_order_model->transition((int) $order['order_id'], 'accepted', $this->api_auth->user_id(), 'Order diterima.');
        $otp = trim((string) ($order['delivery_otp'] ?? ''));
        if ($otp === '') {
            $otp = (string) random_int(1000, 9999);
            $this->db->where('order_id', (int) $order['order_id'])->update('sek_order', array('delivery_otp' => $otp));
        }
        $fresh = $this->sek_order_model->find_order((int) $order['order_id']);
        if ($fresh['delivery_lat'] !== NULL && $fresh['delivery_lng'] !== NULL
            && (string) ($fresh['delivery_mode'] ?? 'external') !== 'internal'
            && (string) ($fresh['payment_status'] ?? 'unpaid') === 'paid') {
            $this->load->model('sek_broadcast_model');
            if ($this->sek_broadcast_model->active_order_courier_count((int) $fresh['order_id']) === 0) {
                $created = $this->sek_broadcast_model->create_order_courier($fresh, (int) $this->api_auth->user_id());
                if (!isset($created['error'])) {
                    $job = $this->db->where('job_id', (int) $created['job_id'])->limit(1)
                        ->get('sek_broadcast_job')->row_array();
                    if (is_array($job)) {
                        $this->sek_broadcast_model->fan_out($job);
                    }
                }
            }
        }
        $this->post_order_event($fresh, 'order_action', 'accept', array(), (int) $this->api_auth->user_id());
        $this->notify_order($fresh, 'Update order', 'Order ' . $fresh['code'] . ' sekarang accepted.', 'order_status');
        $this->publish_order($fresh);
        $this->dispatch_webhooks((int) $fresh['provider_account_id'], 'order.updated', $this->order_webhook_data($fresh));
        $this->api_response->ok(array('order' => $this->order_payload($fresh)));
    }

    public function progress($order_id = 0)
    {
        $order = $this->provider_action_order((int) $order_id);
        if ($order === NULL) {
            return;
        }
        if (!$this->market_payment_ready($order)) {
            $this->api_response->error(
                'payment_required',
                'Pembayaran transfer belum lunas.',
                422
            );
            return;
        }
        $this->provider_transition($order_id, 'in_progress', array('accepted'));
    }

    public function deliver($order_id = 0)
    {
        $order = $this->provider_action_order((int) $order_id);
        if ($order === NULL) {
            return;
        }
        if (!$this->market_payment_ready($order)) {
            $this->api_response->error(
                'payment_required',
                'Pembayaran transfer belum lunas.',
                422
            );
            return;
        }
        if ((string) $order['type'] !== 'food') {
            $this->api_response->error('unprocessable', 'Status delivering hanya untuk order makanan.', 422);
            return;
        }
        $this->transition($order, 'delivering', array('in_progress'), 'Pesanan sedang diantar.');
    }

    public function complete($order_id = 0)
    {
        $order = $this->provider_action_order((int) $order_id);
        if ($order === NULL) {
            return;
        }
        if (!$this->market_payment_ready($order)) {
            $this->api_response->error(
                'payment_required',
                'Pembayaran transfer belum lunas.',
                422
            );
            return;
        }
        $this->transition($order, 'completed', array('accepted', 'in_progress', 'delivering'), 'Order selesai.');
    }

    /** Transfer orders must be paid (Duitku) before the provider processes them. */
    private function market_payment_ready($order)
    {
        if ((string) ($order['payment_method'] ?? 'cash') !== 'transfer') {
            return TRUE;
        }
        return (string) ($order['payment_status'] ?? 'unpaid') === 'paid';
    }

    /**
     * Replaces the item list while the order is still being prepared. Stock is
     * reconciled by delta so nothing is double-counted.
     */
    public function items($order_id = 0)
    {
        if (!$this->require_method('POST')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $order = $this->participant_order((int) $order_id);
        if ($order === NULL) {
            return;
        }
        if ((string) $order['status'] !== 'pending') {
            $this->api_response->error(
                'unprocessable',
                'Item hanya dapat diubah sebelum order diterima.',
                422
            );
            return;
        }
        if ((string) ($order['payment_status'] ?? 'unpaid') === 'paid') {
            $this->api_response->error(
                'unprocessable',
                'Item tidak dapat diubah setelah pembayaran lunas.',
                422
            );
            return;
        }
        if ((string) $order['type'] === 'ride') {
            $this->api_response->error('unprocessable', 'Order ride tidak mendukung ubah item.', 422);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $raw = isset($body['items']) && is_array($body['items']) ? $body['items'] : array();
        if (!$raw || count($raw) > 20) {
            $this->api_response->error('validation_error', 'items wajib (1–20 item).', 422);
            return;
        }
        $provider_id = (int) $order['provider_account_id'];
        $expected_kind = (string) $order['type'] === 'food' ? 'product' : 'service';
        $requested = array();
        foreach ($raw as $row) {
            $sid = isset($row['service_id']) ? (int) $row['service_id'] : 0;
            $qty = isset($row['quantity']) ? (int) $row['quantity'] : 1;
            if ($sid <= 0 || $qty < 0 || $qty > 99) {
                $this->api_response->error('validation_error', 'Item tidak valid.', 422);
                return;
            }
            $requested[$sid] = $qty;
        }
        $old = array();
        $existing = $this->sek_order_model->items_for(array((int) $order_id));
        foreach (isset($existing[(int) $order_id]) ? $existing[(int) $order_id] : array() as $item) {
            if (isset($item['options_text']) && $item['options_text'] !== NULL && $item['options_text'] !== '') {
                $this->api_response->error('unprocessable', 'Order dengan opsi tidak dapat diubah itemnya.', 422);
                return;
            }
            if ($item['service_id'] !== NULL) {
                $old[(int) $item['service_id']] = (int) $item['quantity'];
            }
        }
        $services = array();
        $new_items = array();
        $subtotal = 0.0;
        $currency = (string) $order['currency'];
        foreach (array_unique(array_merge(array_keys($old), array_keys($requested))) as $sid) {
            $service = $this->sek_order_model->find_service((int) $sid);
            if (!is_array($service)
                || (int) $service['account_id'] !== $provider_id
                || (string) $service['kind'] !== $expected_kind) {
                $this->api_response->error('validation_error', 'Item tidak valid untuk order ini.', 422);
                return;
            }
            $old_qty = isset($old[$sid]) ? $old[$sid] : 0;
            $new_qty = isset($requested[$sid]) ? $requested[$sid] : 0;
            if ($new_qty > 0) {
                $min_order = (int) ($service['min_order'] ?? 1);
                if ($new_qty < $min_order) {
                    $this->api_response->error('validation_error', 'Minimal order ' . $min_order . ' untuk ' . $service['name'] . '.', 422);
                    return;
                }
                if ((int) ($service['track_stock'] ?? 0) === 1 && $service['stock_quantity'] !== NULL) {
                    $available = (int) $service['stock_quantity'] + $old_qty;
                    if ($new_qty > $available) {
                        $this->api_response->error('stock_insufficient', 'Stok ' . $service['name'] . ' tidak mencukupi.', 422);
                        return;
                    }
                }
            }
            $services[$sid] = $service;
            $delta = $new_qty - $old_qty;
            if ($delta !== 0) {
                $this->db->query(
                    'UPDATE sek_service SET stock_quantity = stock_quantity - ?, updated_at = ? '
                    . 'WHERE service_id = ? AND track_stock = 1 AND stock_quantity IS NOT NULL '
                    . 'AND (stock_quantity - ?) >= 0',
                    array($delta, gmdate('Y-m-d H:i:s'), $sid, $delta)
                );
            }
            if ($new_qty > 0) {
                $price = round((float) $service['price'], 2);
                $original_price = $price;
                $discount = $service['discount_price'] !== NULL ? round((float) $service['discount_price'], 2) : NULL;
                if ($discount !== NULL && $discount > 0 && $discount < $price) {
                    $price = $discount;
                }
                $new_items[] = array(
                    'service_id' => (int) $sid,
                    'name' => (string) $service['name'],
                    'price' => $price,
                    'original_price' => max($original_price, $price),
                    'quantity' => $new_qty,
                    'subtotal' => round($price * $new_qty, 2),
                );
                $subtotal += $price * $new_qty;
            }
        }
        if (!$new_items) {
            $this->api_response->error('validation_error', 'Minimal satu item.', 422);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->trans_start();
        $this->db->where('order_id', (int) $order_id)->delete('sek_order_item');
        foreach ($new_items as $item) {
            $this->db->insert('sek_order_item', array(
                'order_id' => (int) $order_id,
                'service_id' => $item['service_id'],
                'name' => $item['name'],
                'price' => $item['price'],
                'original_price' => isset($item['original_price']) ? $item['original_price'] : NULL,
                'quantity' => $item['quantity'],
                'subtotal' => $item['subtotal'],
            ));
        }
        $fee = isset($order['delivery_fee']) ? (float) $order['delivery_fee'] : 0;
        $this->db->where('order_id', (int) $order_id)->update('sek_order', array(
            'subtotal' => round($subtotal, 2),
            'total' => round($subtotal + $fee, 2),
            'updated_at' => $now,
        ));
        $this->db->insert('sek_order_event', array(
            'order_id' => (int) $order_id,
            'status' => (string) $order['status'],
            'actor_user_id' => (int) $this->api_auth->user_id(),
            'note' => 'Item order diperbarui.',
            'created_at' => $now,
        ));
        $this->db->trans_complete();
        if (!$this->db->trans_status()) {
            $this->api_response->error('server_error', 'Item gagal diperbarui.', 500);
            return;
        }
        $fresh = $this->sek_order_model->find_order((int) $order_id);
        $this->notify_order($fresh, 'Order diperbarui', 'Item order ' . $fresh['code'] . ' diperbarui.', 'order_status');
        $this->publish_order($fresh);
        $this->dispatch_webhooks((int) $fresh['provider_account_id'], 'order.updated', $this->order_webhook_data($fresh));
        $this->api_response->ok(array('order' => $this->order_payload($fresh)));
    }

    /** Provider rejects a pending order with a localisable reason code. */
    public function reject($order_id = 0)
    {
        if (!$this->require_method('POST')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $order = $this->provider_action_order((int) $order_id);
        if ($order === NULL) {
            return;
        }
        if ((string) $order['status'] !== 'pending') {
            $this->api_response->error('unprocessable', 'Order ini sudah diproses.', 422);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $code = isset($body['reason_code']) ? strtolower(trim((string) $body['reason_code'])) : 'other';
        $allowed = array('out_of_stock', 'closed', 'busy', 'too_far', 'other');
        if (!in_array($code, $allowed, TRUE)) {
            $code = 'other';
        }
        $note = isset($body['reason']) ? trim((string) $body['reason']) : '';
        $now = gmdate('Y-m-d H:i:s');
        $this->db->where('order_id', (int) $order_id)
            ->where('status', 'pending')
            ->update('sek_order', array(
                'status' => 'cancelled',
                'cancel_code' => $code,
                'updated_at' => $now,
            ));
        if ($this->db->affected_rows() < 1) {
            $this->api_response->error('unprocessable', 'Order sudah diproses.', 422);
            return;
        }
        $this->db->insert('sek_order_event', array(
            'order_id' => (int) $order_id,
            'status' => 'cancelled',
            'actor_user_id' => (int) $this->api_auth->user_id(),
            'note' => $note !== '' ? mb_substr($note, 0, 255) : 'Ditolak oleh penyedia.',
            'created_at' => $now,
        ));
        $this->restock_order((int) $order_id);
        $this->load->library('sek_notifier');
        $this->sek_notifier->notify_user(
            (int) $order['customer_user_id'],
            'order_cancelled',
            'Order ditolak',
            'Order ' . (string) $order['code'] . ' ditolak oleh penyedia.',
            array(
                'order_id' => (int) $order_id,
                'status' => 'cancelled',
                'reject_code' => $code,
            )
        );
        $fresh = $this->sek_order_model->find_order((int) $order_id);
        $this->post_order_event($fresh, 'order_action', 'cancel', array(
            'reason' => $note !== '' ? $note : $code,
        ), (int) $this->api_auth->user_id());
        $this->publish_order($fresh);
        $this->dispatch_webhooks((int) $fresh['provider_account_id'], 'order.updated', $this->order_webhook_data($fresh));
        $this->api_response->ok(array('order' => $this->order_payload($fresh)));
    }

    public function cancel($order_id = 0)
    {
        if (!$this->require_method('POST')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $order = $this->participant_order((int) $order_id);
        if ($order === NULL) {
            return;
        }
        if (!in_array((string) $order['status'], array('pending', 'accepted'), TRUE)) {
            $this->api_response->error('unprocessable', 'Order pada status ini tidak dapat dibatalkan.', 422);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $reason = isset($body['reason']) ? trim((string) $body['reason']) : '';
        if (mb_strlen($reason) > 255) {
            $this->api_response->error('validation_error', 'Alasan maksimal 255 karakter.', 422);
            return;
        }
        $this->transition($order, 'cancelled', array('pending', 'accepted'), $reason !== '' ? $reason : 'Dibatalkan.');
        $this->publish_order($this->sek_order_model->find_order((int) $order_id));
        $this->restock_order((int) $order_id);
    }

    private function restock_order($order_id)
    {
        $order = $this->sek_order_model->find_order((int) $order_id);
        $account_id = is_array($order) ? (int) $order['provider_account_id'] : 0;
        $grouped = $this->sek_order_model->items_for(array((int) $order_id));
        foreach (isset($grouped[(int) $order_id]) ? $grouped[(int) $order_id] : array() as $item) {
            if (empty($item['service_id'])) {
                continue;
            }
            $restored_outlet = FALSE;
            if (!empty($order['outlet_id'])) {
                $restore_outlet_row = $this->db->where('service_id', (int) $item['service_id'])
                    ->where('outlet_id', (int) $order['outlet_id'])->limit(1)
                    ->get('sek_service_outlet')->row_array();
                if (is_array($restore_outlet_row) && $restore_outlet_row['stock_quantity'] !== NULL) {
                    $this->db->query(
                        'UPDATE sek_service_outlet SET stock_quantity = stock_quantity + ?, updated_at = ? '
                        . 'WHERE service_id = ? AND outlet_id = ?',
                        array((int) $item['quantity'], gmdate('Y-m-d H:i:s'), (int) $item['service_id'], (int) $order['outlet_id'])
                    );
                    $restored_outlet = TRUE;
                }
            }
            if (!$restored_outlet) {
                $this->db->query(
                    'UPDATE sek_service SET stock_quantity = stock_quantity + ?, updated_at = ? '
                    . 'WHERE service_id = ? AND track_stock = 1 AND stock_quantity IS NOT NULL',
                    array(
                        (int) $item['quantity'],
                        gmdate('Y-m-d H:i:s'),
                        (int) $item['service_id'],
                    )
                );
            }
            if ($account_id > 0) {
                $this->sek_order_model->stock_move($account_id, (int) $item['service_id'], (int) $item['quantity'], 'void', 'Stok kembali', (int) $this->api_auth->user_id(), (int) $order_id);
            }
        }
    }

    public function payment($order_id = 0)
    {
        if (!$this->require_method('POST')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $order = $this->provider_action_order((int) $order_id);
        if ($order === NULL) {
            return;
        }
        if ((string) $order['payment_method'] === 'transfer') {
            $this->api_response->error(
                'unprocessable',
                'Pembayaran transfer diproses melalui tagihan Duitku.',
                422
            );
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $status = isset($body['status']) ? strtolower(trim((string) $body['status'])) : '';
        if (!in_array($status, array('paid', 'refunded'), TRUE)) {
            $this->api_response->error('validation_error', 'status pembayaran harus paid atau refunded.', 422);
            return;
        }
        $this->sek_order_model->set_payment((int) $order_id, $status);
        $fresh = $this->sek_order_model->find_order((int) $order_id);
        if ((string) $fresh['status'] === 'completed') {
            $this->apply_commission($fresh);
        }
        $this->load->model('sek_wallet_model');
        $this->sek_wallet_model->settle_market_order((int) $order_id);
        $fresh = $this->sek_order_model->find_order((int) $order_id);
        $this->post_order_event($fresh, 'order_action', 'payment', array(
            'payment_status' => $status === 'paid' ? 'paid' : 'unpaid',
            'channel' => 'cash',
        ), (int) $this->api_auth->user_id());
        $this->notify_order($fresh, 'Pembayaran order', 'Status pembayaran ' . $order['code'] . ' menjadi ' . $status . '.', 'order_payment');
        $this->publish_order($fresh);
        $this->dispatch_webhooks((int) $fresh['provider_account_id'], 'order.updated', $this->order_webhook_data($fresh));
        if ($status === 'paid') {
            $this->dispatch_webhooks((int) $fresh['provider_account_id'], 'payment.paid', array(
                'kind' => 'market_order',
                'order_id' => (int) $fresh['order_id'],
                'code' => (string) $fresh['code'],
                'amount' => (float) $fresh['total'],
                'channel' => 'cash',
                'reference' => (string) $fresh['code'],
            ));
        }
        $this->api_response->ok(array('order' => $this->order_payload($fresh)));
    }

    /**
     * Pending marketplace orders expire after 3 minutes so a warung cannot be
     * left waiting forever; stock is returned and the requester is notified.
     */
    private function expire_pending_orders()
    {
        $cutoff = gmdate('Y-m-d H:i:s', time() - 180);
        $rows = $this->db->where('status', 'pending')
            ->where('created_at <', $cutoff)
            ->order_by('order_id', 'ASC')
            ->limit(50)
            ->get('sek_order')
            ->result_array();
        if (!$rows) {
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->load->library('sek_notifier');
        foreach ($rows as $order) {
            $order_id = (int) $order['order_id'];
            $this->db->where('order_id', $order_id)
                ->where('status', 'pending')
                ->update('sek_order', array('status' => 'cancelled', 'updated_at' => $now));
            if ($this->db->affected_rows() < 1) {
                continue;
            }
            $this->db->insert('sek_order_event', array(
                'order_id' => $order_id,
                'status' => 'cancelled',
                'actor_user_id' => NULL,
                'note' => 'Tidak dikonfirmasi dalam 3 menit.',
                'created_at' => $now,
            ));
            $grouped = $this->sek_order_model->items_for(array($order_id));
            foreach (isset($grouped[$order_id]) ? $grouped[$order_id] : array() as $item) {
                if (empty($item['service_id'])) {
                    continue;
                }
                $restored_outlet = FALSE;
                if (!empty($order['outlet_id'])) {
                    $exp_outlet_row = $this->db->where('service_id', (int) $item['service_id'])
                        ->where('outlet_id', (int) $order['outlet_id'])->limit(1)
                        ->get('sek_service_outlet')->row_array();
                    if (is_array($exp_outlet_row) && $exp_outlet_row['stock_quantity'] !== NULL) {
                        $this->db->query(
                            'UPDATE sek_service_outlet SET stock_quantity = stock_quantity + ?, updated_at = ? '
                            . 'WHERE service_id = ? AND outlet_id = ?',
                            array((int) $item['quantity'], $now, (int) $item['service_id'], (int) $order['outlet_id'])
                        );
                        $restored_outlet = TRUE;
                    }
                }
                if (!$restored_outlet) {
                    $this->db->query(
                        'UPDATE sek_service SET stock_quantity = stock_quantity + ?, updated_at = ? '
                        . 'WHERE service_id = ? AND track_stock = 1 AND stock_quantity IS NOT NULL',
                        array((int) $item['quantity'], $now, (int) $item['service_id'])
                    );
                }
            }
            $this->sek_notifier->notify_user(
                (int) $order['customer_user_id'],
                'order_cancelled',
                'Order kedaluwarsa',
                'Pesanan ' . (string) $order['code'] . ' tidak dikonfirmasi dalam 3 menit.',
                array(
                    'order_id' => $order_id,
                    'status' => 'cancelled',
                    'reject_code' => 'timeout',
                )
            );
            $fresh_expired = $this->sek_order_model->find_order($order_id);
            if (is_array($fresh_expired)) {
                $this->publish_order($fresh_expired);
                $this->dispatch_webhooks((int) $fresh_expired['provider_account_id'], 'order.updated', $this->order_webhook_data($fresh_expired));
            }
        }
    }

    private function create_order()
    {
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        if ($this->order_risk_blocked((int) $this->api_auth->user_id())) {
            return;
        }
        $type = isset($body['type']) ? strtolower(trim((string) $body['type'])) : '';
        if (!in_array($type, array('food', 'service', 'ride'), TRUE)) {
            $this->api_response->error('validation_error', 'type harus food, service, atau ride.', 422);
            return;
        }
        $provider_id = isset($body['provider_account_id']) ? (int) $body['provider_account_id'] : 0;
        $provider = $this->sek_account_model->find($provider_id);
        if (!is_array($provider) || (string) $provider['status'] !== 'active') {
            $this->api_response->error('not_found', 'Akun penyedia tidak ditemukan.', 404);
            return;
        }
        if ((int) $provider['user_id'] === (int) $this->api_auth->user_id()) {
            $this->api_response->error('unprocessable', 'Tidak dapat memesan dari akun sendiri.', 422);
            return;
        }
        $customer_account = $this->viewer_account_id();
        if ($customer_account !== NULL && $this->sek_account_model->blocked_between($customer_account, $provider_id)) {
            $this->api_response->error('forbidden', 'Akun penyedia ini diblokir.', 403);
            return;
        }

        $raw_items = isset($body['items']) && is_array($body['items']) ? $body['items'] : array();
        if (!$raw_items || count($raw_items) > 20) {
            $this->api_response->error('validation_error', 'items wajib (1–20 item).', 422);
            return;
        }
        $expected_kind = $type === 'food' ? 'product' : $type;
        $items = array();
        $currency = 'IDR';
        $provider_account = $this->sek_account_model->find($provider_id);
        $provider_timezone = is_array($provider_account) && !empty($provider_account['timezone'])
            ? (string) $provider_account['timezone'] : 'Asia/Jakarta';
        $live_id = NULL;
        if (isset($body['live_id']) && (int) $body['live_id'] > 0
            && $this->db->table_exists('sek_live')) {
            $candidate = (int) $body['live_id'];
            $live = $this->db->where('live_id', $candidate)
                ->where('status', 'live')->limit(1)->get('sek_live')->row_array();
            if (is_array($live) && (int) $live['host_account_id'] === $provider_id) {
                $live_id = $candidate;
            }
        }
        $flash_purchases = array();
        $voucher_id_to_use = NULL;
        $outlet_id = isset($body['outlet_id']) ? (int) $body['outlet_id'] : NULL;
        $outlet_name = '';
        if ($outlet_id !== NULL) {
            $outlet_check = $this->db->where('outlet_id', $outlet_id)
                ->where('account_id', $provider_id)->limit(1)->get('sek_outlet')->row_array();
            if (is_array($outlet_check)) {
                $outlet_name = (string) $outlet_check['name'];
            } else {
                $outlet_id = NULL;
            }
        }
        $outlet_stock_ids = array();
        foreach ($raw_items as $index => $raw) {
            $service_id = isset($raw['service_id']) ? (int) $raw['service_id'] : 0;
            $quantity = isset($raw['quantity']) ? (int) $raw['quantity'] : 1;
            $service = $this->sek_order_model->find_service($service_id);
            if (!is_array($service)
                || (int) $service['account_id'] !== $provider_id
                || (int) $service['is_active'] !== 1
                || (string) $service['kind'] !== $expected_kind) {
                $this->api_response->error('validation_error', 'Item ke-' . $index . ' tidak valid untuk tipe order ini.', 422);
                return;
            }
            if ($quantity < 1 || $quantity > 99) {
                $this->api_response->error('validation_error', 'Quantity item harus 1–99.', 422);
                return;
            }
            if (!$this->service_available_now($service, $provider_timezone)) {
                $this->api_response->error(
                    'service_closed',
                    (string) $service['name'] . ' sedang tutup.',
                    422,
                    array('service_id' => $service_id)
                );
                return;
            }
            $item_outlet = $outlet_id !== NULL ? $outlet_id
                : (!empty($service['outlet_id']) ? (int) $service['outlet_id'] : NULL);
            $outlet_row = NULL;
            if ($item_outlet !== NULL) {
                $outlet_row = $this->db->where('service_id', $service_id)
                    ->where('outlet_id', $item_outlet)->limit(1)->get('sek_service_outlet')->row_array();
            }
            $effective_stock = isset($service['stock_quantity']) && $service['stock_quantity'] !== NULL
                ? (int) $service['stock_quantity'] : NULL;
            if (is_array($outlet_row) && $outlet_row['stock_quantity'] !== NULL) {
                $effective_stock = (int) $outlet_row['stock_quantity'];
                if ($outlet_id !== NULL) $outlet_stock_ids[$service_id] = TRUE;
            }
            if (isset($service['track_stock']) && (int) $service['track_stock'] === 1
                && $effective_stock !== NULL
                && $quantity > $effective_stock) {
                $this->api_response->error(
                    'stock_insufficient',
                    'Stok ' . (string) $service['name'] . ' tidak mencukupi.',
                    422
                );
                return;
            }
            $price = round((float) $service['price'], 2);
            if (is_array($outlet_row) && $outlet_row['price'] !== NULL) {
                $price = round((float) $outlet_row['price'], 2);
            }
            $original_price = $price;
            $discount = isset($service['discount_price']) && $service['discount_price'] !== NULL
                ? round((float) $service['discount_price'], 2) : NULL;
            if (is_array($outlet_row) && $outlet_row['discount_price'] !== NULL) {
                $discount = round((float) $outlet_row['discount_price'], 2);
            }
            if ($discount !== NULL && $discount > 0 && $discount < $price) {
                $price = $discount;
            }
            $flash_sale_id = NULL;
            if ($live_id !== NULL) {
                $flash = $this->active_flash_sale($live_id, $service_id);
                if (is_array($flash)) {
                    $limit = isset($flash['stock_limit']) && $flash['stock_limit'] !== NULL
                        ? (int) $flash['stock_limit'] : NULL;
                    $sold = (int) ($flash['sold_count'] ?? 0);
                    $remaining = $limit !== NULL ? ($limit - $sold) : NULL;
                    $flash_price = round((float) $flash['discount_price'], 2);
                    if ($remaining !== NULL && $remaining <= 0) {
                        // Flash quota exhausted: fall back to the regular price.
                    } elseif ($remaining !== NULL && $quantity > $remaining) {
                        $this->api_response->error('flash_stock_insufficient',
                            'Stok flash sale ' . (string) $service['name'] . ' tidak mencukupi.', 422);
                        return;
                    } elseif ($flash_price > 0 && $flash_price < $price) {
                        $price = $flash_price;
                        $flash_sale_id = (int) $flash['flash_sale_id'];
                        $flash_purchases[$flash_sale_id] =
                            ($flash_purchases[$flash_sale_id] ?? 0) + $quantity;
                    }
                }
            }
            $option_ids = array();
            if (isset($raw['option_ids']) && is_array($raw['option_ids'])) {
                foreach ($raw['option_ids'] as $option_id) {
                    $option_id = (int) $option_id;
                    if ($option_id > 0) {
                        $option_ids[$option_id] = $option_id;
                    }
                }
            } elseif (isset($raw['option_id']) && (int) $raw['option_id'] > 0) {
                $option_ids[(int) $raw['option_id']] = (int) $raw['option_id'];
            }
            $group_seen = array();
            $option_names = array();
            foreach ($option_ids as $option_id) {
                $option = $this->sek_order_model->find_service_option($option_id);
                if (!is_array($option)
                    || (int) $option['service_id'] !== $service_id
                    || (int) $option['is_active'] !== 1) {
                    $this->api_response->error('validation_error', 'Opsi item ke-' . $index . ' tidak valid.', 422);
                    return;
                }
                $group = isset($option['group_name']) && (string) $option['group_name'] !== ''
                    ? (string) $option['group_name'] : 'default';
                if (isset($group_seen[$group])) {
                    $this->api_response->error('validation_error', 'Pilih satu opsi per grup.', 422);
                    return;
                }
                $group_seen[$group] = TRUE;
                $price = round($price + (float) $option['price_delta'], 2);
                $original_price = round($original_price + (float) $option['price_delta'], 2);
                $option_names[] = $group !== 'default'
                    ? $group . ': ' . (string) $option['name']
                    : (string) $option['name'];
            }
            if ($price < 0) {
                $price = 0;
            }
            if ($original_price < $price) {
                $original_price = $price;
            }
            $items[] = array(
                'service_id' => $service_id,
                'name' => (string) $service['name'],
                'price' => $price,
                'original_price' => $original_price,
                'quantity' => $quantity,
                'subtotal' => round($price * $quantity, 2),
                'options_text' => $option_names
                    ? mb_substr(implode(', ', $option_names), 0, 200) : NULL,
                'flash_sale_id' => $flash_sale_id,
            );
            if ($index === 0) {
                $currency = (string) $service['currency'];
            }
        }
        if ($type === 'ride' && (count($items) !== 1 || $items[0]['quantity'] !== 1)) {
            $this->api_response->error('validation_error', 'Order ride memakai satu layanan dengan quantity 1.', 422);
            return;
        }

        $items_subtotal = 0.0;
        foreach ($items as $item) {
            $items_subtotal += (float) $item['subtotal'];
        }
        $voucher_discount = 0.0;
        $voucher_code = NULL;
        $promo_id_to_use = NULL;
        if (isset($body['voucher_code']) && trim((string) $body['voucher_code']) !== '') {
            $code = strtoupper(trim((string) $body['voucher_code']));
            if ($live_id === NULL) {
                $promo = $this->db->where('account_id', $provider_id)
                    ->where('code', $code)->limit(1)
                    ->get('sek_promo_code')->row_array();
                if (!is_array($promo) || (int) $promo['is_active'] !== 1) {
                    $this->api_response->error('validation_error', 'Kode promo tidak valid.', 422);
                    return;
                }
                $pnow = time();
                if (!empty($promo['starts_at']) && strtotime((string) $promo['starts_at']) > $pnow) {
                    $this->api_response->error('unprocessable', 'Promo belum berlaku.', 422);
                    return;
                }
                if (!empty($promo['ends_at']) && strtotime((string) $promo['ends_at']) <= $pnow) {
                    $this->api_response->error('unprocessable', 'Promo sudah berakhir.', 422);
                    return;
                }
                $pquota = (int) $promo['quota'];
                if ($pquota > 0 && (int) $promo['used_count'] >= $pquota) {
                    $this->api_response->error('unprocessable', 'Kuota promo habis.', 422);
                    return;
                }
                $plimit = max(1, (int) $promo['per_user_limit']);
                $pused = $this->db->where('promo_id', (int) $promo['promo_id'])
                    ->where('user_id', (int) $this->api_auth->user_id())
                    ->count_all_results('sek_promo_redemption');
                if ($pused >= $plimit) {
                    $this->api_response->error('unprocessable', 'Kamu sudah memakai promo ini.', 422);
                    return;
                }
                if ($items_subtotal < (float) $promo['min_spend']) {
                    $this->api_response->error('validation_error', 'Minimal belanja untuk promo belum terpenuhi.', 422);
                    return;
                }
                if ((string) $promo['discount_type'] === 'percent') {
                    $voucher_discount = $items_subtotal * ((float) $promo['discount_value']) / 100.0;
                    $cap = isset($promo['max_discount']) && $promo['max_discount'] !== NULL
                        ? (float) $promo['max_discount'] : NULL;
                    if ($cap !== NULL && $cap > 0 && $voucher_discount > $cap) {
                        $voucher_discount = $cap;
                    }
                } else {
                    $voucher_discount = (float) $promo['discount_value'];
                }
                $voucher_discount = round(min($items_subtotal, max(0.0, $voucher_discount)), 2);
                $voucher_code = (string) $promo['code'];
                $promo_id_to_use = (int) $promo['promo_id'];
            } else {
                $code = strtoupper(trim((string) $body['voucher_code']));
                $voucher = $this->db->where('live_id', $live_id)
                    ->where('code', $code)->limit(1)
                    ->get('sek_live_voucher')->row_array();
                if (!is_array($voucher)) {
                    $this->api_response->error('validation_error', 'Kode voucher tidak valid.', 422);
                    return;
                }
                $vnow = time();
                $vstarts = strtotime((string) $voucher['starts_at']);
                $vends = !empty($voucher['ends_at']) ? strtotime((string) $voucher['ends_at']) : NULL;
                if ($vstarts !== FALSE && $vstarts > $vnow) {
                    $this->api_response->error('unprocessable', 'Voucher belum berlaku.', 422);
                    return;
                }
                if ($vends !== FALSE && $vends !== NULL && $vends <= $vnow) {
                    $this->api_response->error('unprocessable', 'Voucher sudah berakhir.', 422);
                    return;
                }
                $claim = $this->db->where('voucher_id', (int) $voucher['voucher_id'])
                    ->where('user_id', (int) $this->api_auth->user_id())->limit(1)
                    ->get('sek_live_voucher_claim')->row_array();
                if (!is_array($claim)) {
                    $this->api_response->error('unprocessable', 'Klaim voucher terlebih dahulu di live.', 422);
                    return;
                }
                if (!empty($claim['used_at'])) {
                    $this->api_response->error('unprocessable', 'Voucher sudah dipakai.', 422);
                    return;
                }
                $vquota = (int) $voucher['quota'];
                if ($vquota > 0 && (int) $voucher['used_count'] >= $vquota) {
                    $this->api_response->error('unprocessable', 'Kuota voucher habis.', 422);
                    return;
                }
                $min_spend = (float) ($voucher['min_spend'] ?? 0);
                if ($items_subtotal < $min_spend) {
                    $this->api_response->error('validation_error', 'Minimal belanja untuk voucher belum terpenuhi.', 422);
                    return;
                }
                if ((string) $voucher['discount_type'] === 'percent') {
                    $voucher_discount = $items_subtotal * ((float) $voucher['discount_value']) / 100.0;
                    $cap = isset($voucher['max_discount']) && $voucher['max_discount'] !== NULL
                        ? (float) $voucher['max_discount'] : NULL;
                    if ($cap !== NULL && $cap > 0 && $voucher_discount > $cap) {
                        $voucher_discount = $cap;
                    }
                } else {
                    $voucher_discount = (float) $voucher['discount_value'];
                }
                $voucher_discount = round(min($items_subtotal, max(0.0, $voucher_discount)), 2);
                $voucher_code = (string) $voucher['code'];
                $voucher_id_to_use = (int) $voucher['voucher_id'];
            }
        }

        $loyalty_discount = 0.0;
        $points_redeemed = 0;
        $provider_account = $this->sek_account_model->find($provider_id);
        if (isset($body['redeem_points']) && (int) $body['redeem_points'] > 0
            && is_array($provider_account) && (int) ($provider_account['loyalty_enabled'] ?? 0) === 1) {
            $loyalty_row = $this->db->select('points')->where('account_id', $provider_id)
                ->where('user_id', (int) $this->api_auth->user_id())->limit(1)
                ->get('sek_loyalty')->row_array();
            $balance = is_array($loyalty_row) ? max(0, (int) $loyalty_row['points']) : 0;
            $remaining = max(0.0, $items_subtotal - $voucher_discount);
            $points_redeemed = min($balance, (int) $body['redeem_points'], (int) floor($remaining));
            if ($points_redeemed > 0) {
                $loyalty_discount = round(min($remaining, (float) $points_redeemed), 2);
            }
        }
        if ($outlet_id !== NULL) {
            $outlet = $this->db->where('outlet_id', (int) $outlet_id)
                ->where('account_id', $provider_id)->limit(1)->get('sek_outlet')->row_array();
            if (!is_array($outlet)) $outlet_id = NULL;
        }
        $data = array('currency' => $currency);
        if ($voucher_discount > 0) {
            $data['discount_total'] = $voucher_discount;
            $data['voucher_code'] = $voucher_code;
        }
        if ($loyalty_discount > 0) {
            $data['loyalty_discount'] = $loyalty_discount;
            $data['points_redeemed'] = $points_redeemed;
        }
        if ($outlet_id !== NULL) {
            $data['outlet_id'] = $outlet_id;
        }
        if ($live_id !== NULL) {
            $data['live_id'] = $live_id;
        }
        $payment = isset($body['payment_method']) ? strtolower(trim((string) $body['payment_method'])) : 'cash';
        if (!in_array($payment, array('cash', 'transfer'), TRUE)) {
            $this->api_response->error('validation_error', 'payment_method harus cash atau transfer.', 422);
            return;
        }
        $data['payment_method'] = $payment;
        foreach (array('notes' => 500, 'delivery_address' => 255, 'pickup_address' => 255, 'dropoff_address' => 255) as $key => $max) {
            if (isset($body[$key]) && trim((string) $body[$key]) !== '') {
                $value = trim((string) $body[$key]);
                if (mb_strlen($value) > $max) {
                    $this->api_response->error('validation_error', $key . ' terlalu panjang.', 422);
                    return;
                }
                $data[$key] = $value;
            }
        }
        foreach (array('delivery', 'pickup', 'dropoff') as $prefix) {
            if (!isset($body[$prefix]) || !is_array($body[$prefix])) {
                continue;
            }
            $point = $body[$prefix];
            if (!$this->valid_lat(isset($point['lat']) ? $point['lat'] : NULL)
                || !$this->valid_lng(isset($point['lng']) ? $point['lng'] : NULL)) {
                $this->api_response->error('validation_error', $prefix . ' lat/lng tidak valid.', 422);
                return;
            }
            $data[$prefix . '_lat'] = (float) $point['lat'];
            $data[$prefix . '_lng'] = (float) $point['lng'];
        }
        if ($type === 'ride' && (!isset($data['pickup_lat']) || !isset($data['dropoff_lat']))) {
            $this->api_response->error('validation_error', 'Order ride memerlukan pickup dan dropoff.', 422);
            return;
        }
        if (isset($data['delivery_lat'], $data['delivery_lng'])) {
            $delivery_mode = strtolower(trim((string) ($body['delivery_mode'] ?? '')));
            $allow_external = !isset($provider['fulfill_delivery']) || (int) $provider['fulfill_delivery'] === 1;
            $allow_internal = isset($provider['fulfill_internal']) && (int) $provider['fulfill_internal'] === 1;
            if (!in_array($delivery_mode, array('external', 'internal'), TRUE)) {
                $delivery_mode = $allow_external ? 'external' : ($allow_internal ? 'internal' : '');
            }
            if ($delivery_mode === 'internal' && !$allow_internal) {
                $this->api_response->error('unprocessable', 'Kirim internal tidak tersedia untuk usaha ini.', 422);
                return;
            }
            if ($delivery_mode === 'external' && !$allow_external) {
                $this->api_response->error('unprocessable', 'Diantar tidak tersedia untuk usaha ini.', 422);
                return;
            }
            if (!in_array($delivery_mode, array('external', 'internal'), TRUE)) {
                $this->api_response->error('unprocessable', 'Pilih metode pemenuhan yang tersedia.', 422);
                return;
            }
            $data['delivery_mode'] = $delivery_mode;
        } elseif ($type === 'food'
            && isset($provider['fulfill_pickup']) && (int) $provider['fulfill_pickup'] !== 1) {
            $this->api_response->error('unprocessable', 'Ambil di tempat tidak tersedia untuk usaha ini.', 422);
            return;
        }
        $delivery_mode_payment = isset($data['delivery_mode']) ? (string) $data['delivery_mode'] : 'external';
        if (isset($data['delivery_lat'], $data['delivery_lng'])
            && $delivery_mode_payment !== 'internal'
            && $data['payment_method'] !== 'transfer') {
            $this->api_response->error(
                'prepaid_required',
                'Order antar wajib dibayar transfer terlebih dahulu (tanpa COD).',
                422
            );
            return;
        }
        if (isset($data['delivery_lat'], $data['delivery_lng'])) {
            $quote = $this->delivery_quote(
                $provider,
                (float) $data['delivery_lat'],
                (float) $data['delivery_lng']
            );
            if (is_array($quote) && (string) ($data['delivery_mode'] ?? 'external') === 'internal') {
                $quote = $this->internal_delivery_quote($provider, $quote);
            }
            $data['delivery_fee'] = $quote !== NULL ? (float) $quote['delivery_fee'] : 0;
        }
        if (isset($body['scheduled_at']) && trim((string) $body['scheduled_at']) !== '') {
            $scheduled = $this->parse_utc((string) $body['scheduled_at']);
            if ($scheduled === NULL) {
                $this->api_response->error('validation_error', 'scheduled_at tidak valid.', 422);
                return;
            }
            $data['scheduled_at'] = $scheduled;
        }

        $order_id = $this->sek_order_model->create_order(
            $this->api_auth->user_id(),
            $customer_account,
            $provider_id,
            $type,
            $items,
            $data
        );
        if ($order_id === NULL) {
            $this->api_response->error('server_error', 'Order gagal dibuat.', 500);
            return;
        }
        $now_after_order = gmdate('Y-m-d H:i:s');
        foreach ($flash_purchases as $flash_id => $flash_qty) {
            $this->db->set('sold_count', 'sold_count + ' . (int) $flash_qty, FALSE)
                ->set('updated_at', $now_after_order)
                ->where('flash_sale_id', (int) $flash_id)
                ->update('sek_live_flash_sale');
        }
        if ($voucher_id_to_use !== NULL) {
            $this->db->where('voucher_id', (int) $voucher_id_to_use)
                ->where('user_id', (int) $this->api_auth->user_id())
                ->update('sek_live_voucher_claim', array('used_at' => $now_after_order));
            $this->db->set('used_count', 'used_count + 1', FALSE)
                ->set('updated_at', $now_after_order)
                ->where('voucher_id', (int) $voucher_id_to_use)
                ->update('sek_live_voucher');
        }
        if ($promo_id_to_use !== NULL) {
            $this->db->insert('sek_promo_redemption', array(
                'promo_id' => (int) $promo_id_to_use,
                'order_id' => (int) $order_id,
                'user_id' => (int) $this->api_auth->user_id(),
                'code' => (string) $voucher_code,
                'discount' => (float) $voucher_discount,
                'created_at' => $now_after_order,
            ));
            $this->db->set('used_count', 'used_count + 1', FALSE)
                ->set('updated_at', $now_after_order)
                ->where('promo_id', (int) $promo_id_to_use)
                ->update('sek_promo_code');
        }
        foreach ($items as $item) {
            $use_outlet_stock = $outlet_id !== NULL && !empty($outlet_stock_ids[(int) $item['service_id']]);
            if ($use_outlet_stock) {
                $this->db->query(
                    'UPDATE sek_service_outlet SET stock_quantity = stock_quantity - ?, updated_at = ? '
                    . 'WHERE service_id = ? AND outlet_id = ? AND stock_quantity IS NOT NULL AND stock_quantity >= ?',
                    array((int) $item['quantity'], gmdate('Y-m-d H:i:s'), (int) $item['service_id'], (int) $outlet_id, (int) $item['quantity'])
                );
            } else {
                $this->db->query(
                    'UPDATE sek_service SET stock_quantity = stock_quantity - ?, updated_at = ? '
                    . 'WHERE service_id = ? AND track_stock = 1 AND stock_quantity IS NOT NULL '
                    . 'AND stock_quantity >= ?',
                    array(
                        (int) $item['quantity'],
                        gmdate('Y-m-d H:i:s'),
                        (int) $item['service_id'],
                        (int) $item['quantity'],
                    )
                );
            }
            $move_note = 'Order ' . (string) ($order['code'] ?? '') . ($use_outlet_stock && $outlet_name !== '' ? ' · ' . $outlet_name : '');
            $this->sek_order_model->stock_move($provider_id, (int) $item['service_id'], -(int) $item['quantity'], 'order', $move_note, (int) $this->api_auth->user_id(), $order_id);
            $this->sek_order_model->low_stock_notify($provider_id, (int) $item['service_id'], $provider_account);
        }
        $order = $this->sek_order_model->find_order($order_id);
        try {
            $this->ensure_conversation($order);
            $this->post_order_event($order, 'order');
        } catch (Exception $error) {
            // The order is created; a chat card failure must not fail the call.
        }
        $this->notify_order($order, 'Order baru', 'Order ' . $order['code'] . ' menunggu konfirmasi.', 'order_new');
        $this->publish_order($order);
        $this->dispatch_webhooks((int) $order['provider_account_id'], 'order.created', $this->order_webhook_data($order));
        $this->api_response->json(array('order' => $this->order_payload($order)), 201);
    }

    private function provider_transition($order_id, $to, $from)
    {
        if (!$this->require_method('POST')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $order = $this->provider_action_order((int) $order_id);
        if ($order === NULL) {
            return;
        }
        $note = $to === 'accepted' ? 'Order diterima.' : 'Order diproses.';
        $this->transition($order, $to, $from, $note);
    }

    private function transition($order, $to, $from, $note)
    {
        if (!in_array((string) $order['status'], $from, TRUE)) {
            $this->api_response->error('unprocessable', 'Status order tidak mengizinkan aksi ini.', 422);
            return;
        }
        $this->sek_order_model->transition((int) $order['order_id'], $to, $this->api_auth->user_id(), $note);
        $fresh = $this->sek_order_model->find_order((int) $order['order_id']);
        if ($to === 'completed') {
            $this->apply_commission($fresh);
            $this->load->model('sek_wallet_model');
            $this->sek_wallet_model->settle_market_order((int) $order['order_id']);
            $fresh = $this->sek_order_model->find_order((int) $order['order_id']);
        }
        $event_action = NULL;
        if ($to === 'in_progress') $event_action = 'progress';
        elseif ($to === 'delivering') $event_action = 'deliver';
        elseif ($to === 'completed') $event_action = 'finish';
        elseif ($to === 'cancelled') $event_action = 'cancel';
        if ($event_action !== NULL) {
            $extra = array();
            if ($event_action === 'cancel') {
                $reason = isset($fresh['cancel_code']) && $fresh['cancel_code'] !== NULL
                    ? (string) $fresh['cancel_code'] : '';
                if ($reason === '' || $reason === 'other') {
                    $reason = (string) $note;
                }
                $extra['reason'] = $reason;
            }
            $this->post_order_event($fresh, 'order_action', $event_action, $extra,
                (int) $this->api_auth->user_id());
        }
        $this->notify_order($fresh, 'Update order', 'Order ' . $fresh['code'] . ' sekarang ' . $to . '.', 'order_status');
        $this->publish_order($fresh);
        $webhook_data = $this->order_webhook_data($fresh);
        $this->dispatch_webhooks((int) $fresh['provider_account_id'], 'order.updated', $webhook_data);
        if ($to === 'completed') {
            $this->dispatch_webhooks((int) $fresh['provider_account_id'], 'order.completed', $webhook_data);
        }
        $this->api_response->ok(array('order' => $this->order_payload($fresh)));
    }

    private function participant_order($order_id)
    {
        $order = $this->sek_order_model->find_order($order_id);
        if (!is_array($order)) {
            $this->api_response->error('not_found', 'Order tidak ditemukan.', 404);
            return NULL;
        }
        $is_customer = (int) $order['customer_user_id'] === (int) $this->api_auth->user_id();
        $is_provider = $this->sek_account_model->member_role((int) $order['provider_account_id'], $this->api_auth->user_id()) !== NULL;
        if (!$is_customer && !$is_provider) {
            $this->api_response->error('not_found', 'Order tidak ditemukan.', 404);
            return NULL;
        }
        return $order;
    }

    private function provider_action_order($order_id)
    {
        if (!$this->require_method('POST')) {
            return NULL;
        }
        if (!$this->require_auth()) {
            return NULL;
        }
        $order = $this->sek_order_model->find_order($order_id);
        if (!is_array($order)) {
            $this->api_response->error('not_found', 'Order tidak ditemukan.', 404);
            return NULL;
        }
        $role = $this->sek_account_model->member_role((int) $order['provider_account_id'], $this->api_auth->user_id());
        if ($role === NULL || $role === 'courier') {
            $this->api_response->error('forbidden', 'Hanya penyedia yang dapat melakukan aksi ini.', 403);
            return NULL;
        }
        return $order;
    }

    private function marketplace_fee($base)
    {
        if ($base <= 0) {
            return 0;
        }
        $rule = $this->db->where('scope', 'order')->where('active', 1)
            ->order_by('rule_id', 'ASC')->limit(1)
            ->get('sek_fee_rule')->row_array();
        if (!is_array($rule)) {
            return 0;
        }
        $fee = (int) round($base * ((float) $rule['percent'] / 100)) + (int) $rule['fixed'];
        if ((int) $rule['min_fee'] > 0) {
            $fee = max($fee, (int) $rule['min_fee']);
        }
        if ((int) $rule['max_fee'] > 0) {
            $fee = min($fee, (int) $rule['max_fee']);
        }
        return max(0, min((int) round($base), $fee));
    }

    /** Platform commission for marketplace orders (items subtotal after discount). */
    private function apply_commission($order)
    {
        if (!is_array($order)) {
            return 0;
        }
        $order_id = (int) $order['order_id'];
        $subtotal = (float) ($order['subtotal'] ?? 0);
        $discount = (float) ($order['discount_total'] ?? 0);
        $base = max(0.0, $subtotal - $discount);
        if ($base <= 0) {
            return 0;
        }
        $fee = $this->marketplace_fee($base);
        if ((float) ($order['platform_fee'] ?? 0) !== (float) $fee) {
            $this->db->where('order_id', $order_id)->update('sek_order', array(
                'platform_fee' => $fee,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ));
        }
        if ((string) ($order['status'] ?? '') !== 'completed') {
            return $fee;
        }
        if ($fee <= 0) {
            return $fee;
        }
        $posted = $this->db->where('ref_type', 'market_order_commission')
            ->where('ref_id', $order_id)
            ->count_all_results('sek_ledger_entry');
        if ($posted > 0) {
            return $fee;
        }
        $this->load->model('sek_ledger_model');
        $this->sek_ledger_model->post('market_order_commission', $order_id, array(
            array('account' => 'seller_payable', 'debit' => $fee, 'credit' => 0),
            array('account' => 'platform_revenue', 'debit' => 0, 'credit' => $fee),
        ), 'Komisi order marketplace #' . $order_id);
        return $fee;
    }

    private function post_order_event($order, $type, $action = NULL, $extra = array(), $actor_user_id = NULL, $actor_account_id = NULL)
    {
        if (!is_array($order) || empty($order['order_id'])) {
            return NULL;
        }
        $order_id = (int) $order['order_id'];
        $customer_user_id = (int) ($order['customer_user_id'] ?? 0);
        $customer_account_id = isset($order['customer_account_id']) && $order['customer_account_id'] !== NULL
            ? (int) $order['customer_account_id']
            : $this->sek_account_model->primary_account($customer_user_id);
        $provider_account_id = isset($order['provider_account_id']) ? (int) $order['provider_account_id'] : 0;
        if ($customer_account_id <= 0 || $provider_account_id <= 0) {
            return NULL;
        }
        $this->load->model('sek_chat_model');
        $conversation = $this->sek_chat_model->find_direct_accounts($customer_account_id, $provider_account_id);
        /** @var int $conversation_id */
        if (!is_array($conversation)) {
            $conversation_id = $this->ensure_conversation($order);
            if (!$conversation_id) {
                return NULL;
            }
        } else {
            $conversation_id = (int) $conversation['conversation_id'];
        }
        if ($type === 'order') {
            $sender_user = $customer_user_id;
            $sender_account = $customer_account_id;
        } else {
            $sender_user = $actor_user_id !== NULL ? (int) $actor_user_id : (int) $this->api_auth->user_id();
            if ($actor_account_id !== NULL) {
                $sender_account = (int) $actor_account_id;
            } elseif ($sender_user === $customer_user_id) {
                $sender_account = $customer_account_id;
            } else {
                $sender_account = $provider_account_id;
            }
        }
        $data = array(
            'kind' => 'market',
            'order_id' => $order_id,
            'code' => (string) ($order['code'] ?? ''),
            'amount' => (float) ($order['total'] ?? 0),
            'currency' => (string) ($order['currency'] ?? 'IDR'),
            'status' => (string) ($order['status'] ?? ''),
            'order_type' => (string) ($order['type'] ?? 'food'),
            'payment_method' => (string) ($order['payment_method'] ?? 'cash'),
            'payment_status' => (string) ($order['payment_status'] ?? 'unpaid'),
        );
        if (isset($order['delivery_mode']) && $order['delivery_mode'] !== NULL) {
            $data['delivery_mode'] = (string) $order['delivery_mode'];
        }
        if ($action !== NULL) {
            $data['action'] = (string) $action;
        }
        foreach ($extra as $key => $value) {
            $data[$key] = $value;
        }
        $message_id = $this->sek_chat_model->create_message(
            $conversation_id,
            $sender_user,
            $sender_account,
            array(
                'type' => $type,
                'body' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            )
        );
        if ($message_id === NULL) {
            return NULL;
        }
        $message = $this->sek_chat_model->message($message_id);
        if (!is_array($message)) {
            return NULL;
        }
        $this->load->library('sek_realtime');
        $payload = $this->message_payload($message, array(), $sender_user);
        $this->sek_realtime->publish($conversation_id, 'message.created', $payload);
        return $message_id;
    }

    /**
     * Ensures the direct chat between the customer's personal account and the
     * provider's business account exists, so marketplace orders render a card
     * in chat like broadcast jobs do. No synthetic chat message is stored.
     */
    private function ensure_conversation($order)
    {
        if (!is_array($order) || empty($order['customer_user_id']) || empty($order['provider_account_id'])) {
            return NULL;
        }
        $customer_user_id = (int) $order['customer_user_id'];
        $customer_account_id = isset($order['customer_account_id']) && $order['customer_account_id'] !== NULL
            ? (int) $order['customer_account_id']
            : $this->sek_account_model->primary_account($customer_user_id);
        $provider_account_id = (int) $order['provider_account_id'];
        $provider = $this->sek_account_model->find($provider_account_id);
        $provider_user_id = is_array($provider) ? (int) $provider['user_id'] : 0;
        if ($customer_account_id <= 0 || $provider_user_id <= 0) {
            return NULL;
        }
        $this->load->model('sek_chat_model');
        $model = $this->sek_chat_model;
        $conversation = $model->find_direct_accounts($customer_account_id, $provider_account_id);
        if (!is_array($conversation)) {
            $model->create_conversation(
                'direct',
                $customer_user_id,
                NULL,
                array($provider_user_id),
                $customer_account_id,
                $provider_account_id
            );
            $conversation = $model->find_direct_accounts($customer_account_id, $provider_account_id);
        }
        if (!is_array($conversation)) {
            return NULL;
        }
        $conversation_id = (int) $conversation['conversation_id'];
        $model->add_member($conversation_id, $customer_user_id);
        $model->add_member($conversation_id, $provider_user_id);
        $this->load->library('sek_realtime');
        foreach (array_unique(array($customer_user_id, $provider_user_id)) as $user_id) {
            $this->sek_realtime->publish_user(
                (int) $user_id,
                'conversation.revived',
                array('conversation_id' => $conversation_id)
            );
        }
        $this->sek_realtime->publish(
            $conversation_id,
            'market_order.card',
            array(
                'conversation_id' => $conversation_id,
                'order_id' => (int) $order['order_id'],
            )
        );
        return $conversation_id;
    }

    /** GET /conversations/{id}/market-orders — marketplace cards for both accounts. */
    public function conversation($conversation_id = 0)
    {
        if (!$this->require_method('GET') || !$this->require_auth()) {
            return;
        }
        $conversation_id = (int) $conversation_id;
        $this->load->model('sek_chat_model');
        if (!$this->sek_chat_model->membership($conversation_id, $this->api_auth->user_id())) {
            $this->api_response->error('not_found', 'Percakapan tidak ditemukan.', 404);
            return;
        }
        $conv = $this->db->where('conversation_id', $conversation_id)
            ->get('sek_conversation')->row_array();
        if (!is_array($conv) || (string) $conv['type'] !== 'direct') {
            $this->api_response->ok(array('data' => array()));
            return;
        }
        $a = (int) $conv['direct_account_a_id'];
        $b = (int) $conv['direct_account_b_id'];
        if ($a <= 0 || $b <= 0) {
            $this->api_response->ok(array('data' => array()));
            return;
        }
        $rows = $this->db->select('order_id')
            ->from('sek_order')
            ->where(
                '(customer_account_id = ' . $a . ' AND provider_account_id = ' . $b . ')'
                . ' OR (customer_account_id = ' . $b . ' AND provider_account_id = ' . $a . ')',
                NULL,
                FALSE
            )
            ->order_by('order_id', 'DESC')
            ->limit(30)
            ->get()->result_array();
        $out = array();
        foreach ($rows as $row) {
            $order = $this->sek_order_model->find_order((int) $row['order_id']);
            if (is_array($order)) {
                $out[] = $this->order_payload($order);
            }
        }
        $this->api_response->ok(array('data' => $out));
    }

    /** Realtime hint so provider/customer screens refresh order badges. */
    private function order_webhook_data($order)
    {
        return array(
            'order_id' => (int) $order['order_id'],
            'code' => (string) $order['code'],
            'status' => (string) $order['status'],
            'total' => (float) $order['total'],
            'currency' => (string) $order['currency'],
            'payment_method' => (string) $order['payment_method'],
            'payment_status' => (string) $order['payment_status'],
            'type' => (string) $order['type'],
            'updated_at' => $this->utc($order['updated_at']),
        );
    }

    private function publish_order($order)
    {
        if (!is_array($order)) {
            return;
        }
        $this->load->library('sek_realtime');
        $payload = array(
            'order_id' => (int) $order['order_id'],
            'code' => (string) $order['code'],
            'status' => (string) $order['status'],
            'type' => (string) $order['type'],
            'payment_method' => (string) $order['payment_method'],
            'payment_status' => (string) $order['payment_status'],
            'total' => (float) $order['total'],
            'currency' => (string) $order['currency'],
            'customer_user_id' => (int) $order['customer_user_id'],
            'provider_name' => isset($order['provider_name']) ? (string) $order['provider_name'] : '',
            'notes' => isset($order['notes']) ? $order['notes'] : NULL,
            'is_pos' => strpos((string) ($order['notes'] ?? ''), '[POS#') !== FALSE,
            'rating' => isset($order['rating']) && $order['rating'] !== NULL
                ? (int) $order['rating'] : NULL,
        );
        $users = array((int) $order['customer_user_id']);
        foreach ($this->sek_account_model->members((int) $order['provider_account_id']) as $member) {
            $users[] = (int) $member['user_id'];
        }
        foreach (array_unique($users) as $user_id) {
            $this->sek_realtime->publish_user($user_id, 'order.updated', $payload);
        }
    }

    private function notify_order($order, $title, $body, $type)
    {
        $users = array((int) $order['customer_user_id']);
        foreach ($this->sek_account_model->members((int) $order['provider_account_id']) as $member) {
            $users[] = (int) $member['user_id'];
        }
        $users = array_values(array_unique($users));
        $users = array_values(array_diff($users, array((int) $this->api_auth->user_id())));
        if ($users) {
            $this->sek_notifier->notify_users($users, $type, $title, $body, array(
                'order_id' => (int) $order['order_id'],
                'code' => (string) $order['code'],
                'status' => (string) $order['status'],
                'kind' => $type === 'order_new' ? 'marketplace_order' : 'marketplace_order_update',
                'provider_account_id' => (int) $order['provider_account_id'],
                'order_label' => (string) $order['customer_name'],
            ));
        }
    }

    /** Last known location of the customer's personal account, if shared. */
    private function customer_location($user_id)
    {
        $personal = $this->sek_account_model->primary_account((int) $user_id);
        if ($personal === NULL) {
            return NULL;
        }
        $point = $this->sek_account_model->location((int) $personal);
        if (!is_array($point) || $point['lat'] === NULL || $point['lng'] === NULL) {
            return NULL;
        }
        return array(
            'lat' => (float) $point['lat'],
            'lng' => (float) $point['lng'],
            'address' => $point['address'],
        );
    }

    /** Latest courier broadcast for a delivery order, if any. */
    private function courier_payload($order_id)
    {
        $row = $this->db->select('job_id, kind, vehicle, status, driver_user_id, driver_account_id, price, currency_code, hold_expires_at, rating, rating_body, rated_at, pickup_lat, pickup_lng, drop_lat, drop_lng')
            ->where('order_id', (int) $order_id)
            ->order_by('job_id', 'DESC')
            ->limit(1)
            ->get('sek_broadcast_job')
            ->row_array();
        if (!is_array($row)) {
            return NULL;
        }
        $driver_name = NULL;
        if (!empty($row['driver_user_id'])) {
            $driver = $this->sek_user_model->find((int) $row['driver_user_id']);
            if (is_array($driver)) {
                $driver_name = (string) $driver['display_name'];
            }
        }
        $driver_lat = NULL;
        $driver_lng = NULL;
        $driver_plate = NULL;
        $driver_account_type = NULL;
        if (!empty($row['driver_account_id'])) {
            $dacc = $this->sek_account_model->find((int) $row['driver_account_id']);
            if (is_array($dacc)) {
                $driver_plate = isset($dacc['vehicle_plate']) && $dacc['vehicle_plate'] !== NULL
                    ? (string) $dacc['vehicle_plate'] : NULL;
                $driver_account_type = isset($dacc['type_code']) ? (string) $dacc['type_code'] : NULL;
            }
            $point = $this->sek_account_model->presence((int) $row['driver_account_id']);
            if (!is_array($point) || $point['lat'] === NULL) {
                $point = $this->sek_account_model->location((int) $row['driver_account_id']);
            }
            if (is_array($point) && $point['lat'] !== NULL && $point['lng'] !== NULL) {
                $driver_lat = (float) $point['lat'];
                $driver_lng = (float) $point['lng'];
            }
        }
        return array(
            'job_id' => (int) $row['job_id'],
            'kind' => (string) ($row['kind'] ?? 'delivery'),
            'vehicle' => (string) ($row['vehicle'] ?? 'kurir'),
            'status' => (string) $row['status'],
            'driver_user_id' => $row['driver_user_id'] !== NULL ? (int) $row['driver_user_id'] : NULL,
            'driver_account_id' => $row['driver_account_id'] !== NULL ? (int) $row['driver_account_id'] : NULL,
            'driver_name' => $driver_name,
            'driver_plate' => $driver_plate,
            'driver_type' => $driver_account_type,
            'driver_lat' => $driver_lat,
            'driver_lng' => $driver_lng,
            'price' => $row['price'] !== NULL ? (float) $row['price'] : NULL,
            'currency' => (string) $row['currency_code'],
            'hold_expires_at' => $row['hold_expires_at'] !== NULL ? $this->utc($row['hold_expires_at']) : NULL,
            'pickup_lat' => $row['pickup_lat'] !== NULL ? (float) $row['pickup_lat'] : NULL,
            'pickup_lng' => $row['pickup_lng'] !== NULL ? (float) $row['pickup_lng'] : NULL,
            'drop_lat' => $row['drop_lat'] !== NULL ? (float) $row['drop_lat'] : NULL,
            'drop_lng' => $row['drop_lng'] !== NULL ? (float) $row['drop_lng'] : NULL,
            'rating' => isset($row['rating']) && $row['rating'] !== NULL ? (int) $row['rating'] : NULL,
            'rating_body' => isset($row['rating_body']) && $row['rating_body'] !== NULL ? (string) $row['rating_body'] : NULL,
            'rated_at' => isset($row['rated_at']) && $row['rated_at'] !== NULL ? $this->utc($row['rated_at']) : NULL,
        );
    }

    private function order_payloads($rows)
    {
        if (!$rows) {
            return array();
        }
        $ids = array();
        foreach ($rows as $row) {
            $ids[] = (int) $row['order_id'];
        }
        $items = $this->sek_order_model->items_for($ids);
        $data = array();
        foreach ($rows as $row) {
            $data[] = $this->order_payload($row, $items);
        }
        return $data;
    }

    /** POST /orders/{id}/confirm-receipt — buyer releases escrowed transfer funds. */
    public function confirm_receipt($order_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $order = $this->participant_order((int) $order_id);
        if ($order === NULL) {
            return;
        }
        if ((int) $order['customer_user_id'] !== (int) $this->api_auth->user_id()) {
            $this->api_response->error('forbidden', 'Hanya pemesan yang dapat mengonfirmasi pesanan.', 403);
            return;
        }
        if ((string) $order['status'] !== 'completed') {
            $this->api_response->error('unprocessable', 'Order belum selesai.', 422);
            return;
        }
        if ((string) ($order['payment_method'] ?? 'cash') === 'cash'
            || (string) ($order['payment_status'] ?? '') !== 'paid') {
            $this->api_response->error('unprocessable', 'Tidak ada dana escrow untuk order ini.', 422);
            return;
        }
        if (!empty($order['escrow_released_at'])) {
            $this->api_response->error('unprocessable', 'Dana sudah dilepas ke penjual.', 422);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->where('order_id', (int) $order_id)->update('sek_order', array(
            'escrow_released_at' => $now,
            'updated_at' => $now,
        ));
        $fresh = $this->sek_order_model->find_order((int) $order_id);
        $this->apply_commission($fresh);
        $this->load->model('sek_wallet_model');
        $this->sek_wallet_model->settle_market_order((int) $order_id);
        $fresh = $this->sek_order_model->find_order((int) $order_id);
        try {
            $this->post_order_event($fresh, 'order_action', 'escrow_release', array(), (int) $this->api_auth->user_id());
        } catch (Exception $e) {
        }
        $this->notify_order($fresh, 'Pembayaran diterima', 'Pemesan mengonfirmasi order ' . $fresh['code'] . '. Dana diteruskan ke saldo Anda.', 'order_status');
        $this->publish_order($fresh);
        $this->dispatch_webhooks((int) $fresh['provider_account_id'], 'order.updated', $this->order_webhook_data($fresh));
        $this->api_response->ok(array('order' => $this->order_payload($fresh)));
    }

    /** Release escrow for completed transfer orders older than the hold window. */
    private function auto_release_escrow_if_due($order)
    {
        if ((string) ($order['status'] ?? '') !== 'completed'
            || (string) ($order['payment_method'] ?? 'cash') === 'cash'
            || (string) ($order['payment_status'] ?? '') !== 'paid'
            || !empty($order['escrow_released_at'])) {
            return $order;
        }
        $completed = strtotime((string) ($order['completed_at'] ?? $order['updated_at'] ?? ''));
        if ($completed === FALSE || $completed > time() - 3 * 86400) {
            return $order;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->where('order_id', (int) $order['order_id'])->update('sek_order', array(
            'escrow_released_at' => $now,
            'updated_at' => $now,
        ));
        $fresh = $this->sek_order_model->find_order((int) $order['order_id']);
        $this->apply_commission($fresh);
        $this->load->model('sek_wallet_model');
        $this->sek_wallet_model->settle_market_order((int) $order['order_id']);
        return $this->sek_order_model->find_order((int) $order['order_id']);
    }

    /** CLI maintenance: release every escrow order past the hold window. */
    public function release_due_escrow()
    {
        if (PHP_SAPI !== 'cli') {
            show_404();
        }
        $rows = $this->db->where('status', 'completed')
            ->where('payment_method !=', 'cash')
            ->where('payment_status', 'paid')
            ->where('escrow_released_at IS NULL', NULL, FALSE)
            ->where('COALESCE(completed_at, updated_at) <=', gmdate('Y-m-d H:i:s', time() - 3 * 86400))
            ->get('sek_order')->result_array();
        $count = 0;
        foreach ($rows as $row) {
            $this->auto_release_escrow_if_due($row);
            $count++;
        }
        echo 'released=' . $count . "\n";
    }

    /** GET/POST /orders/{id}/disputes — list or open a refund/complaint case. */
    public function disputes($order_id = 0)
    {
        if (!$this->require_method(array('GET', 'POST')) || !$this->require_auth()) {
            return;
        }
        $order = $this->participant_order((int) $order_id);
        if ($order === NULL) {
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) === 'GET') {
            $rows = $this->db->where('order_id', (int) $order_id)
                ->order_by('dispute_id', 'DESC')->get('sek_order_dispute')->result_array();
            $data = array();
            foreach ($rows as $row) {
                $data[] = $this->dispute_payload($row);
            }
            $this->api_response->ok(array('data' => $data));
            return;
        }
        if ((int) $order['customer_user_id'] !== (int) $this->api_auth->user_id()) {
            $this->api_response->error('forbidden', 'Hanya pemesan yang dapat mengajukan komplain.', 403);
            return;
        }
        $open = $this->db->where('order_id', (int) $order_id)
            ->where_in('status', array('open', 'escalated'))->count_all_results('sek_order_dispute');
        if ($open > 0) {
            $this->api_response->error('conflict', 'Masih ada komplain yang sedang diproses.', 409);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $reason = strtolower(trim((string) ($body['reason'] ?? 'other')));
        if (!in_array($reason, array('not_received', 'wrong_item', 'damaged', 'late', 'overcharge', 'other'), TRUE)) {
            $reason = 'other';
        }
        $description = isset($body['description']) ? trim((string) $body['description']) : '';
        if (mb_strlen($description) > 500) {
            $description = mb_substr($description, 0, 500);
        }
        $media_id = isset($body['evidence_media_id']) && (int) $body['evidence_media_id'] > 0
            ? (int) $body['evidence_media_id'] : NULL;
        $order_total = round((float) $order['total'], 2);
        $requested = isset($body['requested_refund_amount']) && is_numeric($body['requested_refund_amount'])
            ? round((float) $body['requested_refund_amount'], 2) : NULL;
        if ($requested !== NULL && ($requested <= 0 || $requested > $order_total)) {
            $this->api_response->error('validation_error', 'Jumlah refund tidak valid.', 422);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_order_dispute', array(
            'order_id' => (int) $order_id,
            'opened_by_user_id' => (int) $this->api_auth->user_id(),
            'reason' => $reason,
            'description' => $description !== '' ? $description : NULL,
            'evidence_media_id' => $media_id,
            'requested_refund_amount' => $requested,
            'status' => 'open',
            'created_at' => $now,
            'updated_at' => $now,
        ));
        $id = (int) $this->db->insert_id();
        $row = $this->db->where('dispute_id', $id)->get('sek_order_dispute')->row_array();
        try {
            $this->post_order_event($order, 'order_action', 'dispute', array(), (int) $this->api_auth->user_id());
        } catch (Exception $error) {
        }
        $this->notify_order($order, 'Komplain baru', 'Order ' . $order['code'] . ' memiliki komplain dari pemesan.', 'order_status');
        $this->api_response->json(array('dispute' => $this->dispute_payload($row)), 201);
    }

    /** POST /orders/{id}/disputes/{dispute_id} — provider accepts/rejects a complaint. */
    public function respond_dispute($order_id = 0, $dispute_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $order = $this->provider_action_order((int) $order_id);
        if ($order === NULL) {
            return;
        }
        $dispute = $this->db->where('dispute_id', (int) $dispute_id)
            ->where('order_id', (int) $order_id)->limit(1)->get('sek_order_dispute')->row_array();
        if (!is_array($dispute)) {
            $this->api_response->error('not_found', 'Komplain tidak ditemukan.', 404);
            return;
        }
        if (!in_array((string) $dispute['status'], array('open', 'escalated'), TRUE)) {
            $this->api_response->error('unprocessable', 'Komplain sudah ditangani.', 422);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $action = strtolower(trim((string) ($body['action'] ?? '')));
        if (!in_array($action, array('accept', 'reject'), TRUE)) {
            $this->api_response->error('validation_error', 'action harus accept atau reject.', 422);
            return;
        }
        $note = isset($body['note']) ? mb_substr(trim((string) $body['note']), 0, 500) : NULL;
        $now = gmdate('Y-m-d H:i:s');
        $update = array(
            'status' => $action === 'accept' ? 'accepted' : 'rejected',
            'response_note' => $note !== '' ? $note : NULL,
            'responded_by_user_id' => (int) $this->api_auth->user_id(),
            'updated_at' => $now,
        );
        if ($action === 'accept') {
            $amount = isset($dispute['requested_refund_amount']) && $dispute['requested_refund_amount'] !== NULL
                ? (float) $dispute['requested_refund_amount'] : (float) $order['total'];
            $amount = max(0.01, min((float) $order['total'], round($amount, 2)));
            $update['refund_amount'] = $amount;
            if ((float) $amount >= (float) $order['total'] - 0.005
                && (string) ($order['payment_method'] ?? 'cash') === 'transfer'
                && (string) ($order['payment_status'] ?? '') === 'paid') {
                $this->sek_order_model->set_payment((int) $order_id, 'refunded');
            }
        }
        $this->db->where('dispute_id', (int) $dispute_id)->update('sek_order_dispute', $update);
        try {
            $this->post_order_event($order, 'order_action', $action === 'accept' ? 'dispute_accept' : 'dispute_reject', array(), (int) $this->api_auth->user_id());
        } catch (Exception $error) {
        }
        $fresh = $this->sek_order_model->find_order((int) $order_id);
        $this->notify_order($fresh, 'Komplain ' . ($action === 'accept' ? 'diterima' : 'ditolak'),
            'Order ' . $order['code'] . ': ' . ($action === 'accept' ? 'komplain diterima.' : 'komplain ditolak.'), 'order_status');
        $this->publish_order($fresh);
        $row = $this->db->where('dispute_id', (int) $dispute_id)->get('sek_order_dispute')->row_array();
        $this->api_response->ok(array('dispute' => $this->dispute_payload($row), 'order' => $this->order_payload($fresh)));
    }

    /** POST /orders/{id}/pickup-proof — pickup photo/signature by provider. */
    public function pickup_proof($order_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $order = $this->provider_action_order((int) $order_id);
        if ($order === NULL) return;
        if (!in_array((string) $order['status'], array('accepted', 'in_progress', 'delivering'), TRUE)) {
            $this->api_response->error('unprocessable', 'Bukti pengambilan hanya dapat diunggah sebelum order selesai.', 422);
            return;
        }
        $body = $this->body();
        if ($body === NULL) $body = array();
        $media_id = isset($body['media_id']) ? (int) $body['media_id'] : 0;
        $signature_id = isset($body['signature_media_id']) ? (int) $body['signature_media_id'] : 0;
        $note = isset($body['note']) ? mb_substr(trim((string) $body['note']), 0, 255) : '';
        if ($media_id <= 0 && $signature_id <= 0 && $note === '') {
            $this->api_response->error('validation_error', 'Lampirkan foto, tanda tangan, atau catatan pengambilan.', 422);
            return;
        }
        foreach (array($media_id, $signature_id) as $mid) {
            if ($mid <= 0) continue;
            $media = $this->db->where('media_id', $mid)->limit(1)->get('sek_media')->row_array();
            if (!is_array($media) || (int) $media['owner_user_id'] !== (int) $this->api_auth->user_id()) {
                $this->api_response->error('validation_error', 'Media bukti tidak valid.', 422);
                return;
            }
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->where('order_id', (int) $order_id)->update('sek_order', array(
            'pickup_proof_media_id' => $media_id > 0 ? $media_id : NULL,
            'pickup_signature_media_id' => $signature_id > 0 ? $signature_id : NULL,
            'pickup_proof_note' => $note !== '' ? $note : NULL,
            'pickup_proof_at' => $now,
            'updated_at' => $now,
        ));
        $fresh = $this->sek_order_model->find_order((int) $order_id);
        $this->publish_order($fresh);
        $this->api_response->ok(array('order' => $this->order_payload($fresh)));
    }

    /** POST /orders/{id}/proof — delivery photo + optional OTP by the provider. */
    public function delivery_proof($order_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $order = $this->provider_action_order((int) $order_id);
        if ($order === NULL) {
            return;
        }
        if (!in_array((string) $order['status'], array('accepted', 'in_progress', 'delivering'), TRUE)) {
            $this->api_response->error('unprocessable', 'Bukti hanya dapat diunggah sebelum order selesai.', 422);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $media_id = isset($body['media_id']) ? (int) $body['media_id'] : 0;
        $signature_id = isset($body['signature_media_id']) ? (int) $body['signature_media_id'] : 0;
        $otp = trim((string) ($body['otp'] ?? ''));
        $expected = trim((string) ($order['delivery_otp'] ?? ''));
        if ($media_id <= 0 && $signature_id <= 0 && ($expected === '' || $otp !== $expected)) {
            $this->api_response->error('validation_error', 'Lampirkan foto bukti atau masukkan OTP yang benar.', 422);
            return;
        }
        foreach (array($media_id, $signature_id) as $mid) {
            if ($mid <= 0) continue;
            $media = $this->db->where('media_id', $mid)->limit(1)->get('sek_media')->row_array();
            if (!is_array($media) || (int) $media['owner_user_id'] !== (int) $this->api_auth->user_id()) {
                $this->api_response->error('validation_error', 'Media bukti tidak valid.', 422);
                return;
            }
        }
        $note = isset($body['note']) ? mb_substr(trim((string) $body['note']), 0, 255) : NULL;
        $now = gmdate('Y-m-d H:i:s');
        $this->db->where('order_id', (int) $order_id)->update('sek_order', array(
            'delivery_proof_media_id' => $media_id > 0 ? $media_id : NULL,
            'delivery_signature_media_id' => $signature_id > 0 ? $signature_id : NULL,
            'delivery_proof_note' => $note !== '' ? $note : NULL,
            'delivery_proof_at' => $now,
            'updated_at' => $now,
        ));
        $fresh = $this->sek_order_model->find_order((int) $order_id);
        $this->publish_order($fresh);
        $this->api_response->ok(array('order' => $this->order_payload($fresh)));
    }

    /** POST /orders/{id}/disputes/{dispute_id}/escalate — customer asks admin. */
    public function escalate_dispute($order_id = 0, $dispute_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $order = $this->participant_order((int) $order_id);
        if ($order === NULL) return;
        if ((int) $order['customer_user_id'] !== (int) $this->api_auth->user_id()) {
            $this->api_response->error('forbidden', 'Hanya pemesan yang dapat mengeskalasi komplain.', 403);
            return;
        }
        $dispute = $this->db->where('dispute_id', (int) $dispute_id)
            ->where('order_id', (int) $order_id)->limit(1)->get('sek_order_dispute')->row_array();
        if (!is_array($dispute)) {
            $this->api_response->error('not_found', 'Komplain tidak ditemukan.', 404);
            return;
        }
        if (!in_array((string) $dispute['status'], array('open', 'rejected'), TRUE)) {
            $this->api_response->error('unprocessable', 'Komplain ini tidak dapat dieskalasi.', 422);
            return;
        }
        $body = $this->body();
        $note = is_array($body) && isset($body['note']) ? mb_substr(trim((string) $body['note']), 0, 500) : NULL;
        $now = gmdate('Y-m-d H:i:s');
        $update = array('status' => 'escalated', 'updated_at' => $now);
        if ($note !== NULL && $note !== '') {
            $update['response_note'] = trim(((string) ($dispute['response_note'] ?? '')) . "\nPelanggan: " . $note);
        }
        $this->db->where('dispute_id', (int) $dispute_id)->update('sek_order_dispute', $update);
        $row = $this->db->where('dispute_id', (int) $dispute_id)->get('sek_order_dispute')->row_array();
        try {
            $this->post_order_event($order, 'order_action', 'dispute_escalate', array(), (int) $this->api_auth->user_id());
        } catch (Exception $error) {
        }
        $provider = $this->sek_account_model->find((int) $order['provider_account_id']);
        if (is_array($provider) && !empty($provider['user_id'])) {
            $this->notify_order($order, 'Komplain dieskalasi', 'Komplain order ' . $order['code'] . ' dieskalasi ke admin.', 'order_status');
        }
        $this->api_response->ok(array('dispute' => $this->dispute_payload($row)));
    }

    private function dispute_payload($row)
    {
        return array(
            'dispute_id' => (int) $row['dispute_id'],
            'order_id' => (int) $row['order_id'],
            'reason' => (string) $row['reason'],
            'description' => isset($row['description']) ? $row['description'] : NULL,
            'evidence_media_id' => isset($row['evidence_media_id']) && $row['evidence_media_id'] !== NULL
                ? (int) $row['evidence_media_id'] : NULL,
            'status' => (string) $row['status'],
            'response_note' => isset($row['response_note']) ? $row['response_note'] : NULL,
            'requested_refund_amount' => isset($row['requested_refund_amount']) && $row['requested_refund_amount'] !== NULL
                ? (float) $row['requested_refund_amount'] : NULL,
            'refund_amount' => isset($row['refund_amount']) && $row['refund_amount'] !== NULL
                ? (float) $row['refund_amount'] : NULL,
            'refund_status' => isset($row['refund_status']) ? $row['refund_status'] : NULL,
            'refund_method' => isset($row['refund_method']) ? $row['refund_method'] : NULL,
            'refund_reference' => isset($row['refund_reference']) ? $row['refund_reference'] : NULL,
            'refunded_at' => isset($row['refunded_at']) && $row['refunded_at'] !== NULL
                ? $this->utc($row['refunded_at']) : NULL,
            'created_at' => $this->utc($row['created_at']),
            'updated_at' => $this->utc($row['updated_at']),
        );
    }

    private function order_payload($order, $items_map = NULL)
    {
        $order_id = (int) $order['order_id'];
        if ($items_map === NULL) {
            $items_map = $this->sek_order_model->items_for(array($order_id));
        }
        $payment_row = $this->db->select('channel, status')
            ->group_start()
            ->where('market_order_id', $order_id)
            ->or_where('order_id', $order_id)
            ->group_end()
            ->order_by('payment_id', 'DESC')
            ->limit(1)
            ->get('sek_payment')
            ->row_array();
        $items = array();
        if (isset($items_map[$order_id])) {
            foreach ($items_map[$order_id] as $item) {
                $items[] = array(
                    'service_id' => $item['service_id'] !== NULL ? (int) $item['service_id'] : NULL,
                    'name' => (string) $item['name'],
                    'price' => (float) $item['price'],
                    'original_price' => isset($item['original_price']) && $item['original_price'] !== NULL
                        ? (float) $item['original_price'] : (float) $item['price'],
                    'quantity' => (int) $item['quantity'],
                    'subtotal' => (float) $item['subtotal'],
                    'options_text' => isset($item['options_text']) && $item['options_text'] !== NULL
                        ? (string) $item['options_text'] : NULL,
                );
            }
        }
        $customer_handle = '';
        $customer_avatar = NULL;
        $customer_type = 'personal';
        if (!empty($order['customer_account_id'])) {
            $customer_account = $this->db->select('handle, avatar_media_id, type_code')
                ->where('account_id', (int) $order['customer_account_id'])
                ->limit(1)->get('sek_account')->row_array();
            if (is_array($customer_account)) {
                $customer_handle = (string) ($customer_account['handle'] ?? '');
                $customer_avatar = isset($customer_account['avatar_media_id']) && $customer_account['avatar_media_id'] !== NULL
                    ? (int) $customer_account['avatar_media_id'] : NULL;
                $customer_type = (string) ($customer_account['type_code'] ?? 'personal');
            }
        }
        return array(
            'order_id' => $order_id,
            'code' => (string) $order['code'],
            'type' => (string) $order['type'],
            'status' => (string) $order['status'],
            'payment_method' => (string) $order['payment_method'],
            'payment_status' => (string) $order['payment_status'],
            'payment_channel' => is_array($payment_row) && !empty($payment_row['channel'])
                ? (string) $payment_row['channel'] : NULL,
            'payment_record_status' => is_array($payment_row) && !empty($payment_row['status'])
                ? (string) $payment_row['status'] : NULL,
            'paid_at' => isset($order['paid_at']) ? $this->utc($order['paid_at']) : NULL,
            'escrow_released_at' => isset($order['escrow_released_at']) ? $this->utc($order['escrow_released_at']) : NULL,
            'escrow_pending' => (string) ($order['status'] ?? '') === 'completed'
                && (string) ($order['payment_method'] ?? 'cash') !== 'cash'
                && (string) ($order['payment_status'] ?? '') === 'paid'
                && empty($order['escrow_released_at']),
            'rating' => isset($order['rating']) && $order['rating'] !== NULL
                ? (int) $order['rating'] : NULL,
            'rating_body' => isset($order['rating_body']) && $order['rating_body'] !== NULL
                ? (string) $order['rating_body'] : NULL,
            'rated_at' => isset($order['rated_at']) ? $this->utc($order['rated_at']) : NULL,
            'subtotal' => (float) $order['subtotal'],
            'discount_total' => isset($order['discount_total']) ? (float) $order['discount_total'] : 0.0,
            'loyalty_discount' => isset($order['loyalty_discount']) ? (float) $order['loyalty_discount'] : 0.0,
            'points_redeemed' => isset($order['points_redeemed']) ? (int) $order['points_redeemed'] : 0,
            'points_earned' => isset($order['points_earned']) ? (int) $order['points_earned'] : 0,
            'outlet_id' => isset($order['outlet_id']) && $order['outlet_id'] !== NULL ? (int) $order['outlet_id'] : NULL,
            'voucher_code' => isset($order['voucher_code']) && $order['voucher_code'] !== NULL
                ? (string) $order['voucher_code'] : NULL,
            'delivery_fee' => isset($order['delivery_fee']) ? (float) $order['delivery_fee'] : 0.0,
            'platform_fee' => isset($order['platform_fee']) ? (float) $order['platform_fee'] : 0.0,
            'delivery_mode' => isset($order['delivery_mode']) && $order['delivery_mode'] !== NULL
                ? (string) $order['delivery_mode']
                : ($order['delivery_lat'] !== NULL ? 'external' : NULL),
            'total' => (float) $order['total'],
            'currency' => (string) $order['currency'],
            'notes' => $order['notes'],
            'is_pos' => strpos((string) ($order['notes'] ?? ''), '[POS#') !== FALSE,
            'cancel_code' => isset($order['cancel_code']) ? $order['cancel_code'] : NULL,
            'items' => $items,
            'provider' => array(
                'account_id' => (int) $order['provider_account_id'],
                'handle' => (string) $order['provider_handle'],
                'display_name' => (string) $order['provider_name'],
                'type_code' => (string) $order['provider_type'],
                'avatar_media_id' => $order['provider_avatar_media_id'] !== NULL ? (int) $order['provider_avatar_media_id'] : NULL,
            ),
            'customer' => array(
                'user_id' => (int) $order['customer_user_id'],
                'account_id' => $order['customer_account_id'] !== NULL ? (int) $order['customer_account_id'] : NULL,
                'display_name' => (string) $order['customer_name'],
                'handle' => $customer_handle,
                'type_code' => $customer_type,
                'avatar_media_id' => $customer_avatar,
            ),
            'customer_location' => $this->customer_location((int) $order['customer_user_id']),
            'courier' => $this->courier_payload($order_id),
            'delivery' => $order['delivery_lat'] !== NULL ? array(
                'lat' => (float) $order['delivery_lat'],
                'lng' => (float) $order['delivery_lng'],
                'address' => $order['delivery_address'],
            ) : NULL,
            'pickup' => $order['pickup_lat'] !== NULL ? array(
                'lat' => (float) $order['pickup_lat'],
                'lng' => (float) $order['pickup_lng'],
                'address' => $order['pickup_address'],
            ) : NULL,
            'dropoff' => $order['dropoff_lat'] !== NULL ? array(
                'lat' => (float) $order['dropoff_lat'],
                'lng' => (float) $order['dropoff_lng'],
                'address' => $order['dropoff_address'],
            ) : NULL,
            'scheduled_at' => $this->utc($order['scheduled_at']),
            'live_id' => isset($order['live_id']) && $order['live_id'] !== NULL
                ? (int) $order['live_id'] : NULL,
            'outlet_name' => !empty($order['outlet_id'])
                ? (string) (($outlet_row = $this->db->select('name')->where('outlet_id', (int) $order['outlet_id'])->limit(1)->get('sek_outlet')->row_array()) && isset($outlet_row['name']) ? $outlet_row['name'] : '')
                : NULL,
            'cancel_reason' => $order['cancel_reason'],
            'delivery_proof' => array(
                'media_id' => isset($order['delivery_proof_media_id']) && $order['delivery_proof_media_id'] !== NULL
                    ? (int) $order['delivery_proof_media_id'] : NULL,
                'signature_media_id' => isset($order['delivery_signature_media_id']) && $order['delivery_signature_media_id'] !== NULL
                    ? (int) $order['delivery_signature_media_id'] : NULL,
                'note' => isset($order['delivery_proof_note']) ? $order['delivery_proof_note'] : NULL,
                'at' => isset($order['delivery_proof_at']) && $order['delivery_proof_at'] !== NULL
                    ? $this->utc($order['delivery_proof_at']) : NULL,
            ),
            'pickup_proof' => array(
                'media_id' => isset($order['pickup_proof_media_id']) && $order['pickup_proof_media_id'] !== NULL
                    ? (int) $order['pickup_proof_media_id'] : NULL,
                'signature_media_id' => isset($order['pickup_signature_media_id']) && $order['pickup_signature_media_id'] !== NULL
                    ? (int) $order['pickup_signature_media_id'] : NULL,
                'note' => isset($order['pickup_proof_note']) ? $order['pickup_proof_note'] : NULL,
                'at' => isset($order['pickup_proof_at']) && $order['pickup_proof_at'] !== NULL
                    ? $this->utc($order['pickup_proof_at']) : NULL,
            ),
            'created_at' => $this->utc($order['created_at']),
            'updated_at' => $this->utc($order['updated_at']),
            'accepted_at' => $this->utc($order['accepted_at']),
            'started_at' => $this->utc($order['started_at']),
            'completed_at' => $this->utc($order['completed_at']),
            'cancelled_at' => $this->utc($order['cancelled_at']),
        );
    }

    /** POST /orders/{id}/rate — customer rates the provider after completion. */
    public function rate($order_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $order = $this->sek_order_model->find_order((int) $order_id);
        if (!is_array($order)) {
            $this->api_response->error('not_found', 'Order tidak ditemukan.', 404);
            return;
        }
        if ((int) $order['customer_user_id'] !== (int) $this->api_auth->user_id()) {
            $this->api_response->error('forbidden', 'Hanya pemesan yang dapat menilai.', 403);
            return;
        }
        if ((string) $order['status'] !== 'completed') {
            $this->api_response->error('unprocessable', 'Order belum selesai.', 422);
            return;
        }
        if (strpos((string) ($order['notes'] ?? ''), '[POS#') !== FALSE) {
            $this->api_response->error('unprocessable', 'Order kasir tidak memiliki penilaian.', 422);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $rating = (int) ($body['rating'] ?? 0);
        if ($rating < 1 || $rating > 5) {
            $this->api_response->error('validation_error', 'Rating harus 1–5.', 422);
            return;
        }
        $text = isset($body['body']) ? trim((string) $body['body']) : '';
        if (mb_strlen($text) > 500) {
            $this->api_response->error('validation_error', 'Ulasan maksimal 500 karakter.', 422);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->where('order_id', (int) $order_id)->update('sek_order', array(
            'rating' => $rating,
            'rating_body' => $text === '' ? NULL : $text,
            'rated_at' => $now,
            'updated_at' => $now,
        ));
        // Mirror into account reviews so it counts in the provider profile
        // rating, like chat-order/driver ratings. A high negative order key
        // keeps marketplace ids from colliding with chat orders (positive)
        // and broadcast jobs (negative job id).
        $provider = $this->sek_account_model->find((int) $order['provider_account_id']);
        if (is_array($provider) && (string) $provider['type_code'] !== 'personal') {
            $review_order_id = -(2000000000 + (int) $order_id);
            $this->load->model('sek_review_model');
            $existing = $this->sek_review_model->mine(
                (int) $provider['account_id'],
                (int) $this->api_auth->user_id(),
                $review_order_id
            );
            if (is_array($existing)) {
                $this->db->where('review_id', (int) $existing['review_id'])->update('sek_review', array(
                    'rating' => $rating,
                    'body' => $text === '' ? NULL : $text,
                    'updated_at' => $now,
                ));
            } else {
                $this->db->insert('sek_review', array(
                    'account_id' => (int) $provider['account_id'],
                    'user_id' => (int) $this->api_auth->user_id(),
                    'order_id' => $review_order_id,
                    'rating' => $rating,
                    'body' => $text === '' ? NULL : $text,
                    'created_at' => $now,
                    'updated_at' => $now,
                ));
            }
        }
        $fresh = $this->sek_order_model->find_order((int) $order_id);
        $this->post_order_event($fresh, 'order_action', 'rate', array(
            'rating' => $rating,
        ), (int) $this->api_auth->user_id());
        $this->publish_order($fresh);
        $this->api_response->ok(array('order' => $this->order_payload($fresh)));
    }

    private function active_flash_sale($live_id, $service_id)
    {
        if (!$this->db->table_exists('sek_live_flash_sale')) {
            return NULL;
        }
        $now = gmdate('Y-m-d H:i:s');
        $row = $this->db->where('live_id', (int) $live_id)
            ->where('service_id', (int) $service_id)
            ->where('starts_at <=', $now)
            ->where('ends_at >', $now)
            ->order_by('flash_sale_id', 'DESC')->limit(1)
            ->get('sek_live_flash_sale')->row_array();
        return is_array($row) ? $row : NULL;
    }

    private function parse_utc($value)
    {
        $value = trim((string) $value);
        $value = str_replace('T', ' ', $value);
        $value = rtrim($value, 'Z');
        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $value)) {
            $value .= ':00';
        }
        $date = DateTime::createFromFormat('!Y-m-d H:i:s', $value, new DateTimeZone('UTC'));
        return $date !== FALSE ? $date->format('Y-m-d H:i:s') : NULL;
    }
}
