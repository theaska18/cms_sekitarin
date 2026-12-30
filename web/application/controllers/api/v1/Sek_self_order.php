<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Public QR self-order menu + kitchen display (KDS) order pipeline. */
class Sek_self_order extends Sek_api_base
{
    /** GET/POST /accounts/{id}/self-order — enable/disable and get QR link. */
    public function settings($account_id = 0)
    {
        if (!$this->require_auth()) return;
        $account = $this->manager_account((int) $account_id);
        if ($account === NULL) return;
        $method = strtoupper((string) $this->input->method(TRUE));
        if ($method === 'POST') {
            $body = $this->body();
            if ($body === NULL) return;
            $enabled = !empty($body['enabled']) ? 1 : 0;
            $token = trim((string) ($account['self_order_token'] ?? ''));
            if ($token === '' && $enabled) {
                $token = substr(bin2hex(random_bytes(12)), 0, 20);
            }
            $this->db->where('account_id', (int) $account_id)->update('sek_account', array(
                'self_order_token' => $token !== '' ? $token : NULL,
                'self_order_enabled' => $enabled,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ));
            $account = $this->sek_account_model->find((int) $account_id);
        } elseif ($method !== 'GET') {
            $this->api_response->error('method_not_allowed', 'Metode tidak didukung.', 405);
            return;
        }
        $token = trim((string) ($account['self_order_token'] ?? ''));
        $this->api_response->ok(array(
            'enabled' => (int) ($account['self_order_enabled'] ?? 0) === 1,
            'token' => $token !== '' ? $token : NULL,
            'url' => $token !== '' ? $this->public_url($token) : NULL,
        ));
    }

    /** GET /accounts/{id}/self-orders — KDS queue (optional ?status=). */
    public function orders($account_id = 0)
    {
        if (!$this->require_method('GET') || !$this->require_auth()) return;
        if ($this->manager_account((int) $account_id) === NULL) return;
        $status = strtolower(trim((string) $this->input->get('status', TRUE)));
        $this->db->where('account_id', (int) $account_id);
        if (in_array($status, array('new', 'preparing', 'ready', 'done', 'cancelled'), TRUE)) {
            $this->db->where('status', $status);
        }
        $rows = $this->db->order_by('order_id', 'DESC')->limit(100)
            ->get('sek_self_order')->result_array();
        $data = array();
        foreach ($rows as $row) $data[] = $this->order_payload($row, TRUE);
        $this->api_response->ok(array('data' => $data));
    }

    /** POST /self-orders/{id}/status — KDS status update. */
    public function update_status($order_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $body = $this->body();
        if ($body === NULL) return;
        $order = $this->db->where('order_id', (int) $order_id)->limit(1)
            ->get('sek_self_order')->row_array();
        if (!is_array($order)) {
            $this->api_response->error('not_found', 'Self-order tidak ditemukan.', 404);
            return;
        }
        if ($this->manager_account((int) $order['account_id']) === NULL) return;
        $status = strtolower(trim((string) ($body['status'] ?? '')));
        if (!in_array($status, array('preparing', 'ready', 'done', 'cancelled'), TRUE)) {
            $this->api_response->error('validation_error', 'Status tidak valid.', 422);
            return;
        }
        $old = (string) $order['status'];
        if ($status === $old) {
            $this->api_response->ok(array('order' => $this->order_payload($order, TRUE)));
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->trans_start();
        if ($status === 'cancelled' && $old !== 'cancelled') {
            $this->restore_stock((int) $order_id, (int) $order['account_id']);
        }
        $this->db->where('order_id', (int) $order_id)->update('sek_self_order', array(
            'status' => $status,
            'updated_at' => $now,
        ));
        $this->db->trans_complete();
        if (!$this->db->trans_status()) {
            $this->api_response->error('server_error', 'Status gagal diperbarui.', 500);
            return;
        }
        $fresh = $this->db->where('order_id', (int) $order_id)->get('sek_self_order')->row_array();
        $this->api_response->ok(array('order' => $this->order_payload($fresh, TRUE)));
    }

    /** GET /self-order/{token} — public menu for the QR page. */
    public function catalog($token = '')
    {
        if (!$this->require_method('GET')) return;
        $account = $this->public_account($token);
        if ($account === NULL) return;
        $services = $this->db->select('service_id, name, description, price, discount_price, image_media_id, category, kind, track_stock, stock_quantity, is_active')
            ->where('account_id', (int) $account['account_id'])
            ->where('is_active', 1)
            ->where('kind !=', 'ride')
            ->order_by('kind', 'ASC')->order_by('name', 'ASC')
            ->get('sek_service')->result_array();
        $items = array();
        foreach ($services as $row) {
            $price = (float) $row['price'];
            $discount = isset($row['discount_price']) && $row['discount_price'] !== NULL ? (float) $row['discount_price'] : NULL;
            if ($discount !== NULL && $discount > 0 && $discount < $price) $price = $discount;
            $items[] = array(
                'service_id' => (int) $row['service_id'],
                'name' => (string) $row['name'],
                'description' => isset($row['description']) ? $row['description'] : NULL,
                'price' => round($price, 2),
                'original_price' => round((float) $row['price'], 2),
                'image_media_id' => $row['image_media_id'] !== NULL ? (int) $row['image_media_id'] : NULL,
                'category' => isset($row['category']) ? $row['category'] : NULL,
                'kind' => (string) $row['kind'],
                'available' => !((int) $row['track_stock'] === 1 && $row['stock_quantity'] !== NULL && (int) $row['stock_quantity'] <= 0),
            );
        }
        $this->api_response->ok(array(
            'business' => array(
                'name' => (string) $account['display_name'],
                'handle' => (string) $account['handle'],
                'avatar_media_id' => $account['avatar_media_id'] !== NULL ? (int) $account['avatar_media_id'] : NULL,
                'currency_code' => (string) ($account['currency_code'] ?? 'IDR'),
            ),
            'items' => $items,
        ));
    }

    /** POST /self-order/{token}/orders — submit a guest table order. */
    public function submit($token = '')
    {
        if (!$this->require_method('POST')) return;
        $account = $this->public_account($token);
        if ($account === NULL) return;
        $body = $this->body();
        if ($body === NULL) return;
        $account_id = (int) $account['account_id'];
        if ($this->db->where('account_id', $account_id)
            ->where('created_at >=', gmdate('Y-m-d H:i:s', time() - 3600))
            ->count_all_results('sek_self_order') >= 120) {
            $this->api_response->error('rate_limited', 'Terlalu banyak pesanan. Coba lagi nanti.', 429);
            return;
        }
        $raw_items = isset($body['items']) && is_array($body['items']) ? $body['items'] : array();
        if (!$raw_items || count($raw_items) > 30) {
            $this->api_response->error('validation_error', 'Pilih minimal 1 menu (maksimal 30).', 422);
            return;
        }
        $this->load->model('sek_order_model');
        $items = array();
        $total = 0.0;
        $currency = (string) ($account['currency_code'] ?? 'IDR');
        foreach ($raw_items as $raw) {
            $service_id = isset($raw['service_id']) ? (int) $raw['service_id'] : 0;
            $quantity = isset($raw['quantity']) ? (int) $raw['quantity'] : 0;
            if ($quantity < 1 || $quantity > 99) {
                $this->api_response->error('validation_error', 'Jumlah menu tidak valid.', 422);
                return;
            }
            $service = $this->sek_order_model->find_service($service_id);
            if (!is_array($service) || (int) $service['account_id'] !== $account_id
                || (int) $service['is_active'] !== 1 || (string) $service['kind'] === 'ride') {
                $this->api_response->error('validation_error', 'Menu tidak tersedia.', 422);
                return;
            }
            if ((int) ($service['track_stock'] ?? 0) === 1
                && $service['stock_quantity'] !== NULL
                && (int) $service['stock_quantity'] < $quantity) {
                $this->api_response->error('stock_insufficient', 'Stok ' . (string) $service['name'] . ' tidak mencukupi.', 422);
                return;
            }
            $price = (float) $service['price'];
            $discount = isset($service['discount_price']) && $service['discount_price'] !== NULL
                ? (float) $service['discount_price'] : NULL;
            if ($discount !== NULL && $discount > 0 && $discount < $price) $price = $discount;
            $subtotal = round($price * $quantity, 2);
            $items[] = array(
                'service_id' => $service_id,
                'name' => (string) $service['name'],
                'price' => round($price, 2),
                'quantity' => $quantity,
                'subtotal' => $subtotal,
                'note' => isset($raw['note']) ? mb_substr(trim((string) $raw['note']), 0, 120) : NULL,
            );
            $total += $subtotal;
            $currency = (string) ($service['currency'] ?? $currency);
        }
        $table_label = mb_substr(trim((string) ($body['table_label'] ?? '')), 0, 40);
        $customer_name = mb_substr(trim((string) ($body['customer_name'] ?? '')), 0, 80);
        $note = mb_substr(trim((string) ($body['note'] ?? '')), 0, 300);
        $now = gmdate('Y-m-d H:i:s');
        $code = 'SO-' . gmdate('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $this->db->trans_start();
        $this->db->insert('sek_self_order', array(
            'account_id' => $account_id,
            'code' => $code,
            'table_label' => $table_label !== '' ? $table_label : NULL,
            'customer_name' => $customer_name !== '' ? $customer_name : NULL,
            'note' => $note !== '' ? $note : NULL,
            'total' => round($total, 2),
            'currency_code' => $currency,
            'status' => 'new',
            'created_at' => $now,
            'updated_at' => $now,
        ));
        $order_id = (int) $this->db->insert_id();
        foreach ($items as $item) {
            $this->db->insert('sek_self_order_item', array(
                'order_id' => $order_id,
                'service_id' => $item['service_id'],
                'name' => $item['name'],
                'price' => $item['price'],
                'quantity' => $item['quantity'],
                'subtotal' => $item['subtotal'],
                'note' => $item['note'],
            ));
            $service = $this->sek_order_model->find_service((int) $item['service_id']);
            if (is_array($service) && (int) ($service['track_stock'] ?? 0) === 1) {
                $this->db->set('stock_quantity', 'GREATEST(0, COALESCE(stock_quantity,0) - ' . (int) $item['quantity'] . ')', FALSE)
                    ->where('service_id', (int) $item['service_id'])->update('sek_service');
                $this->db->insert('sek_stock_movement', array(
                    'account_id' => $account_id,
                    'service_id' => (int) $item['service_id'],
                    'delta' => -1.0 * (int) $item['quantity'],
                    'type' => 'sale',
                    'note' => 'Self-order ' . $code,
                    'created_at' => $now,
                ));
            }
        }
        $this->db->trans_complete();
        if (!$this->db->trans_status()) {
            $this->api_response->error('server_error', 'Pesanan gagal dikirim.', 500);
            return;
        }
        $row = $this->db->where('order_id', $order_id)->get('sek_self_order')->row_array();
        try {
            $this->sek_notifier->notify_user(
                (int) $account['user_id'],
                'self_order_new',
                'Self-order baru ' . $code,
                ($table_label !== '' ? 'Meja ' . $table_label . ' · ' : '') . $currency . ' ' . number_format($total, 0, ',', '.'),
                array('self_order_id' => $order_id, 'account_id' => $account_id)
            );
        } catch (Exception $e) {
        }
        $this->dispatch_webhooks($account_id, 'self_order.created', array(
            'order_id' => $order_id,
            'code' => $code,
            'table_label' => $table_label !== '' ? $table_label : NULL,
            'total' => round($total, 2),
            'currency' => $currency,
            'status' => 'new',
        ));
        $this->api_response->json(array('order' => $this->order_payload($row, TRUE)), 201);
    }

    private function restore_stock($order_id, $account_id)
    {
        $items = $this->db->where('order_id', (int) $order_id)
            ->get('sek_self_order_item')->result_array();
        $now = gmdate('Y-m-d H:i:s');
        foreach ($items as $item) {
            $service_id = $item['service_id'] !== NULL ? (int) $item['service_id'] : 0;
            if ($service_id <= 0) continue;
            $service = $this->db->where('service_id', $service_id)->limit(1)->get('sek_service')->row_array();
            if (!is_array($service) || (int) ($service['track_stock'] ?? 0) !== 1) continue;
            $this->db->set('stock_quantity', 'COALESCE(stock_quantity,0) + ' . (int) $item['quantity'], FALSE)
                ->where('service_id', $service_id)->update('sek_service');
            $this->db->insert('sek_stock_movement', array(
                'account_id' => (int) $account_id,
                'service_id' => $service_id,
                'delta' => (float) $item['quantity'],
                'type' => 'cancel',
                'note' => 'Self-order dibatalkan',
                'created_at' => $now,
            ));
        }
    }

    private function public_account($token)
    {
        $token = preg_replace('/[^a-zA-Z0-9]/', '', (string) $token);
        $row = $token === '' ? NULL : $this->db->where('self_order_token', $token)->limit(1)
            ->get('sek_account')->row_array();
        if (!is_array($row) || (int) ($row['self_order_enabled'] ?? 0) !== 1
            || (string) $row['status'] !== 'active') {
            $this->api_response->error('not_found', 'Menu self-order tidak ditemukan atau nonaktif.', 404);
            return NULL;
        }
        return $row;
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

    private function public_url($token)
    {
        $base = rtrim((string) config_item('base_url'), '/');
        if ($base === '' || strpos($base, 'localhost') !== FALSE || strpos($base, '127.0.0.1') !== FALSE) {
            $base = 'https://byderr.com';
        }
        return $base . '/order/' . rawurlencode($token);
    }

    private function order_payload($row, $with_items = FALSE)
    {
        $payload = array(
            'order_id' => (int) $row['order_id'],
            'code' => (string) $row['code'],
            'account_id' => (int) $row['account_id'],
            'table_label' => isset($row['table_label']) ? $row['table_label'] : NULL,
            'customer_name' => isset($row['customer_name']) ? $row['customer_name'] : NULL,
            'note' => isset($row['note']) ? $row['note'] : NULL,
            'total' => (float) $row['total'],
            'currency_code' => (string) ($row['currency_code'] ?? 'IDR'),
            'status' => (string) $row['status'],
            'created_at' => $this->utc($row['created_at']),
            'updated_at' => $this->utc($row['updated_at']),
        );
        if ($with_items) {
            $items = $this->db->where('order_id', (int) $row['order_id'])
                ->order_by('item_id', 'ASC')->get('sek_self_order_item')->result_array();
            $payload['items'] = array();
            foreach ($items as $it) {
                $payload['items'][] = array(
                    'item_id' => (int) $it['item_id'],
                    'service_id' => $it['service_id'] !== NULL ? (int) $it['service_id'] : NULL,
                    'name' => (string) $it['name'],
                    'price' => (float) $it['price'],
                    'quantity' => (int) $it['quantity'],
                    'subtotal' => (float) $it['subtotal'],
                    'note' => isset($it['note']) ? $it['note'] : NULL,
                );
            }
        }
        return $payload;
    }
}
