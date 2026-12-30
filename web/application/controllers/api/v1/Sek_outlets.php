<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Business outlets/branches for multi-outlet accounts. */
class Sek_outlets extends Sek_api_base
{
    public function index($account_id = 0)
    {
        if (!$this->require_method(array('GET', 'POST')) || !$this->require_auth()) {
            return;
        }
        $account = $this->accessible_account((int) $account_id);
        if ($account === NULL) {
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) === 'GET') {
            $rows = $this->db->where('account_id', (int) $account_id)
                ->order_by('is_active', 'DESC')->order_by('outlet_id', 'ASC')
                ->get('sek_outlet')->result_array();
            $data = array();
            foreach ($rows as $row) $data[] = $this->payload($row);
            $this->api_response->ok(array('data' => $data));
            return;
        }
        if (!$this->can_manage((int) $account_id)) {
            return;
        }
        $body = $this->body();
        if ($body === NULL) return;
        $name = trim((string) ($body['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 100) {
            $this->api_response->error('validation_error', 'Nama outlet wajib diisi.', 422);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $row = array(
            'account_id' => (int) $account_id,
            'name' => $name,
            'address' => $this->text($body, 'address', 255),
            'phone' => $this->text($body, 'phone', 32),
            'is_active' => array_key_exists('is_active', $body) ? (!empty($body['is_active']) ? 1 : 0) : 1,
            'created_at' => $now,
            'updated_at' => $now,
        );
        $this->db->insert('sek_outlet', $row);
        $row['outlet_id'] = (int) $this->db->insert_id();
        $this->api_response->json(array('outlet' => $this->payload($row)), 201);
    }

    public function show($outlet_id = 0)
    {
        if (!$this->require_method(array('PATCH', 'DELETE')) || !$this->require_auth()) {
            return;
        }
        $outlet = $this->db->where('outlet_id', (int) $outlet_id)->limit(1)->get('sek_outlet')->row_array();
        if (!is_array($outlet)) {
            $this->api_response->error('not_found', 'Outlet tidak ditemukan.', 404);
            return;
        }
        $account = $this->accessible_account((int) $outlet['account_id']);
        if ($account === NULL) return;
        if (!$this->can_manage((int) $outlet['account_id'])) return;
        if (strtoupper((string) $this->input->method(TRUE)) === 'DELETE') {
            $this->db->where('outlet_id', (int) $outlet_id)->delete('sek_outlet');
            $this->db->where('outlet_id', (int) $outlet_id)->update('sek_service', array('outlet_id' => NULL));
            $this->api_response->ok(array('status' => 'deleted'));
            return;
        }
        $body = $this->body();
        if ($body === NULL) return;
        $update = array('updated_at' => gmdate('Y-m-d H:i:s'));
        if (array_key_exists('name', $body)) {
            $name = trim((string) $body['name']);
            if ($name === '' || mb_strlen($name) > 100) {
                $this->api_response->error('validation_error', 'Nama outlet wajib diisi.', 422);
                return;
            }
            $update['name'] = $name;
        }
        foreach (array('address' => 255, 'phone' => 32) as $key => $max) {
            if (array_key_exists($key, $body)) $update[$key] = $this->text($body, $key, $max);
        }
        if (array_key_exists('is_active', $body)) {
            $update['is_active'] = !empty($body['is_active']) ? 1 : 0;
        }
        $this->db->where('outlet_id', (int) $outlet_id)->update('sek_outlet', $update);
        $fresh = $this->db->where('outlet_id', (int) $outlet_id)->get('sek_outlet')->row_array();
        $this->api_response->ok(array('outlet' => $this->payload($fresh)));
    }

    /** GET /accounts/{id}/outlets/{outlet_id}/stock — effective outlet prices & stock. */
    public function stock($account_id = 0, $outlet_id = 0)
    {
        if (!$this->require_method('GET') || !$this->require_auth()) return;
        $account = $this->accessible_account((int) $account_id);
        if ($account === NULL) return;
        $outlet = $this->db->where('outlet_id', (int) $outlet_id)
            ->where('account_id', (int) $account_id)->limit(1)->get('sek_outlet')->row_array();
        if (!is_array($outlet)) {
            $this->api_response->error('not_found', 'Outlet tidak ditemukan.', 404);
            return;
        }
        $services = $this->db->where('account_id', (int) $account_id)
            ->where('kind !=', 'ride')->order_by('name', 'ASC')->get('sek_service')->result_array();
        $overrides = array();
        foreach ($this->db->where('outlet_id', (int) $outlet_id)->get('sek_service_outlet')->result_array() as $row) {
            $overrides[(int) $row['service_id']] = $row;
        }
        $data = array();
        foreach ($services as $service) {
            $sid = (int) $service['service_id'];
            $override = isset($overrides[$sid]) ? $overrides[$sid] : NULL;
            $base_price = round((float) $service['price'], 2);
            $price = $override !== NULL && $override['price'] !== NULL ? round((float) $override['price'], 2) : $base_price;
            $base_discount = $service['discount_price'] !== NULL ? round((float) $service['discount_price'], 2) : NULL;
            $discount = $override !== NULL && $override['discount_price'] !== NULL
                ? round((float) $override['discount_price'], 2) : $base_discount;
            $base_stock = $service['stock_quantity'] !== NULL ? (int) $service['stock_quantity'] : NULL;
            $stock = $override !== NULL && $override['stock_quantity'] !== NULL
                ? (int) $override['stock_quantity'] : $base_stock;
            $data[] = array(
                'service_id' => $sid,
                'name' => (string) $service['name'],
                'kind' => (string) $service['kind'],
                'sku' => $service['sku'],
                'base_price' => $base_price,
                'base_discount_price' => $base_discount,
                'base_stock' => $base_stock,
                'price' => $price,
                'discount_price' => $discount,
                'stock_quantity' => $stock,
                'track_stock' => (int) ($service['track_stock'] ?? 0) === 1,
                'has_override' => $override !== NULL,
                'override_price' => $override !== NULL && $override['price'] !== NULL ? (float) $override['price'] : NULL,
                'override_discount_price' => $override !== NULL && $override['discount_price'] !== NULL ? (float) $override['discount_price'] : NULL,
                'override_stock_quantity' => $override !== NULL && $override['stock_quantity'] !== NULL ? (int) $override['stock_quantity'] : NULL,
                'effective_price' => $discount !== NULL && $discount > 0 && $discount < $price ? $discount : $price,
                'currency' => (string) $service['currency'],
            );
        }
        $this->api_response->ok(array('outlet' => $this->payload($outlet), 'data' => $data));
    }

    /** PATCH /accounts/{id}/outlets/{outlet_id}/stock/{service_id} — set/clear overrides. */
    public function update_stock($account_id = 0, $outlet_id = 0, $service_id = 0)
    {
        if (!$this->require_method(array('PATCH', 'POST')) || !$this->require_auth()) return;
        $account = $this->accessible_account((int) $account_id);
        if ($account === NULL) return;
        if (!$this->can_manage((int) $account_id)) return;
        $outlet = $this->db->where('outlet_id', (int) $outlet_id)
            ->where('account_id', (int) $account_id)->limit(1)->get('sek_outlet')->row_array();
        if (!is_array($outlet)) {
            $this->api_response->error('not_found', 'Outlet tidak ditemukan.', 404);
            return;
        }
        $service = $this->db->where('service_id', (int) $service_id)
            ->where('account_id', (int) $account_id)->limit(1)->get('sek_service')->row_array();
        if (!is_array($service)) {
            $this->api_response->error('not_found', 'Produk/jasa tidak ditemukan.', 404);
            return;
        }
        $body = $this->body();
        if ($body === NULL) return;
        $existing = $this->db->where('service_id', (int) $service_id)
            ->where('outlet_id', (int) $outlet_id)->limit(1)
            ->get('sek_service_outlet')->row_array();
        $row = is_array($existing) ? array(
            'price' => $existing['price'],
            'discount_price' => $existing['discount_price'],
            'stock_quantity' => $existing['stock_quantity'],
        ) : array('price' => NULL, 'discount_price' => NULL, 'stock_quantity' => NULL);
        foreach (array('price', 'discount_price', 'stock_quantity') as $key) {
            if (!array_key_exists($key, $body)) continue;
            $value = $body[$key];
            if ($value === NULL || $value === '') {
                $row[$key] = NULL;
                continue;
            }
            if ($key === 'stock_quantity') {
                $qty = (int) $value;
                if ($qty < 0) {
                    $this->api_response->error('validation_error', 'Stok tidak boleh negatif.', 422);
                    return;
                }
                $row[$key] = $qty;
            } else {
                $num = round((float) $value, 2);
                if ($num < 0) {
                    $this->api_response->error('validation_error', 'Harga tidak boleh negatif.', 422);
                    return;
                }
                $row[$key] = $num;
            }
        }
        $now = gmdate('Y-m-d H:i:s');
        if ($row['price'] === NULL && $row['discount_price'] === NULL && $row['stock_quantity'] === NULL) {
            if (is_array($existing)) {
                $this->db->where('service_id', (int) $service_id)
                    ->where('outlet_id', (int) $outlet_id)->delete('sek_service_outlet');
            }
        } elseif (is_array($existing)) {
            $this->db->where('service_id', (int) $service_id)
                ->where('outlet_id', (int) $outlet_id)
                ->update('sek_service_outlet', array_merge($row, array('updated_at' => $now)));
        } else {
            $this->db->insert('sek_service_outlet', array_merge($row, array(
                'service_id' => (int) $service_id,
                'outlet_id' => (int) $outlet_id,
                'updated_at' => $now,
            )));
        }
        $this->api_response->ok(array('status' => 'saved'));
    }

    /** POST /accounts/{id}/outlets/transfer — move outlet stock between branches. */
    public function transfer($account_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $account = $this->accessible_account((int) $account_id);
        if ($account === NULL) return;
        if (!$this->can_manage((int) $account_id)) return;
        $body = $this->body();
        if ($body === NULL) return;
        $service_id = (int) ($body['service_id'] ?? 0);
        $from_id = (int) ($body['from_outlet_id'] ?? 0);
        $to_id = (int) ($body['to_outlet_id'] ?? 0);
        $quantity = (int) ($body['quantity'] ?? 0);
        if ($service_id <= 0 || $from_id <= 0 || $to_id <= 0 || $from_id === $to_id || $quantity <= 0) {
            $this->api_response->error('validation_error', 'Data transfer tidak valid.', 422);
            return;
        }
        $service = $this->db->where('service_id', $service_id)
            ->where('account_id', (int) $account_id)->limit(1)->get('sek_service')->row_array();
        if (!is_array($service)) {
            $this->api_response->error('not_found', 'Produk/jasa tidak ditemukan.', 404);
            return;
        }
        $from = $this->db->where('outlet_id', $from_id)->where('account_id', (int) $account_id)
            ->limit(1)->get('sek_outlet')->row_array();
        $to = $this->db->where('outlet_id', $to_id)->where('account_id', (int) $account_id)
            ->limit(1)->get('sek_outlet')->row_array();
        if (!is_array($from) || !is_array($to)) {
            $this->api_response->error('not_found', 'Outlet tidak ditemukan.', 404);
            return;
        }
        $base_stock = $service['stock_quantity'] !== NULL ? (int) $service['stock_quantity'] : NULL;
        $from_row = $this->db->where('service_id', $service_id)->where('outlet_id', $from_id)
            ->limit(1)->get('sek_service_outlet')->row_array();
        $to_row = $this->db->where('service_id', $service_id)->where('outlet_id', $to_id)
            ->limit(1)->get('sek_service_outlet')->row_array();
        $from_stock = is_array($from_row) && $from_row['stock_quantity'] !== NULL
            ? (int) $from_row['stock_quantity'] : $base_stock;
        $to_stock = is_array($to_row) && $to_row['stock_quantity'] !== NULL
            ? (int) $to_row['stock_quantity'] : $base_stock;
        if ($from_stock === NULL || $to_stock === NULL) {
            $this->api_response->error('unprocessable', 'Produk ini tidak melacak stok.', 422);
            return;
        }
        if ($from_stock < $quantity) {
            $this->api_response->error('stock_insufficient', 'Stok outlet asal tidak mencukupi.', 422);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->save_outlet_stock($service_id, $from_id, $from_stock - $quantity, $from_row, $now);
        $this->save_outlet_stock($service_id, $to_id, $to_stock + $quantity, $to_row, $now);
        $this->sek_order_model->stock_move((int) $account_id, $service_id, -$quantity, 'transfer_out',
            'Transfer ke ' . (string) $to['name'], (int) $this->api_auth->user_id(), NULL);
        $this->sek_order_model->stock_move((int) $account_id, $service_id, $quantity, 'transfer_in',
            'Transfer dari ' . (string) $from['name'], (int) $this->api_auth->user_id(), NULL);
        $this->api_response->ok(array(
            'from_stock' => $from_stock - $quantity,
            'to_stock' => $to_stock + $quantity,
        ));
    }

    private function save_outlet_stock($service_id, $outlet_id, $stock, $existing, $now)
    {
        if (is_array($existing)) {
            $this->db->where('service_id', (int) $service_id)->where('outlet_id', (int) $outlet_id)
                ->update('sek_service_outlet', array('stock_quantity' => (int) $stock, 'updated_at' => $now));
        } else {
            $this->db->insert('sek_service_outlet', array(
                'service_id' => (int) $service_id,
                'outlet_id' => (int) $outlet_id,
                'stock_quantity' => (int) $stock,
                'updated_at' => $now,
            ));
        }
    }

    private function accessible_account($account_id)
    {
        $account = $this->sek_account_model->find((int) $account_id);
        if (!is_array($account) || (string) $account['type_code'] === 'personal') {
            $this->api_response->error('not_found', 'Akun usaha tidak ditemukan.', 404);
            return NULL;
        }
        if ($this->sek_account_model->member_role((int) $account_id, $this->api_auth->user_id()) === NULL) {
            $this->api_response->error('forbidden', 'Anda tidak memiliki akses ke akun ini.', 403);
            return NULL;
        }
        return $account;
    }

    private function can_manage($account_id)
    {
        $role = $this->sek_account_model->member_role((int) $account_id, $this->api_auth->user_id());
        if (!in_array($role, array('owner', 'manager'), TRUE)
            && !$this->sek_account_model->member_can((int) $account_id, $this->api_auth->user_id(), 'outlets')) {
            $this->api_response->error('forbidden', 'Hanya pemilik, manajer, atau staf berizin outlet yang dapat mengelola outlet.', 403);
            return FALSE;
        }
        return TRUE;
    }

    private function text($body, $key, $max)
    {
        $value = trim((string) ($body[$key] ?? ''));
        return $value === '' ? NULL : mb_substr($value, 0, $max);
    }

    private function payload($row)
    {
        return array(
            'outlet_id' => (int) $row['outlet_id'],
            'account_id' => (int) $row['account_id'],
            'name' => (string) $row['name'],
            'address' => isset($row['address']) ? $row['address'] : NULL,
            'phone' => isset($row['phone']) ? $row['phone'] : NULL,
            'is_active' => (int) $row['is_active'] === 1,
            'created_at' => $this->utc($row['created_at']),
            'updated_at' => $this->utc($row['updated_at']),
        );
    }
}
