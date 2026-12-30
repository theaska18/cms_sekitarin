<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Service/product/ride catalog per business account. */
class Sek_services extends Sek_api_base
{
    public function index($account_id = 0)
    {
        if (!$this->require_method(array('GET', 'POST'))) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $account = $this->sek_account_model->find((int) $account_id);
        if (!is_array($account) || (string) $account['status'] !== 'active') {
            $this->api_response->error('not_found', 'Akun tidak ditemukan.', 404);
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) === 'GET') {
            $active_only = !$this->api_validation->bool_value($this->input->get('include_inactive', TRUE));
            $rows = $this->sek_order_model->services((int) $account_id, $active_only);
            $ids = array_map(static function ($row) { return (int) $row['service_id']; }, $rows);
            $options = $this->sek_order_model->options_for($ids);
            $sold = $this->sek_order_model->sold_counts($ids);
            $data = array();
            foreach ($rows as $service) {
                $data[] = $this->service_payload(
                    $service,
                    isset($options[(int) $service['service_id']])
                        ? $options[(int) $service['service_id']] : array(),
                    isset($account['timezone']) ? (string) $account['timezone'] : 'Asia/Jakarta',
                    isset($sold[(int) $service['service_id']])
                        ? $sold[(int) $service['service_id']] : 0
                );
            }
            $this->api_response->ok(array('data' => $data));
            return;
        }

        if (!in_array($this->sek_account_model->member_role((int) $account_id, $this->api_auth->user_id()), array('owner', 'manager'), TRUE)
            && !$this->sek_account_model->member_can((int) $account_id, $this->api_auth->user_id(), 'catalog')) {
            $this->api_response->error('forbidden', 'Hanya owner, manager, atau staf berizin katalog yang dapat mengubah katalog.', 403);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $clean = $this->validated($body);
        if (is_string($clean)) {
            $this->api_response->error('validation_error', $clean, 422);
            return;
        }
        $options = $this->validated_options($body);
        if (is_string($options)) {
            $this->api_response->error('validation_error', $options, 422);
            return;
        }
        $service_id = $this->sek_order_model->create_service((int) $account_id, $clean);
        if (is_array($options)) {
            $this->sek_order_model->replace_service_options($service_id, $options);
        }
        $service = $this->sek_order_model->find_service($service_id);
        $this->api_response->json(array('service' => $this->service_payload($service)), 201);
    }

    public function show($service_id = 0)
    {
        if (!$this->require_method(array('PATCH', 'DELETE'))) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $service = $this->sek_order_model->find_service((int) $service_id);
        if (!is_array($service)) {
            $this->api_response->error('not_found', 'Layanan tidak ditemukan.', 404);
            return;
        }
        if (!in_array($this->sek_account_model->member_role((int) $service['account_id'], $this->api_auth->user_id()), array('owner', 'manager'), TRUE)
            && !$this->sek_account_model->member_can((int) $service['account_id'], $this->api_auth->user_id(), 'catalog')) {
            $this->api_response->error('forbidden', 'Hanya owner, manager, atau staf berizin katalog yang dapat mengubah katalog.', 403);
            return;
        }

        if (strtoupper((string) $this->input->method(TRUE)) === 'DELETE') {
            $this->sek_order_model->archive_service((int) $service_id);
            $this->api_response->ok(array('status' => 'archived', 'service_id' => (int) $service_id));
            return;
        }

        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $clean = $this->validated($body, TRUE);
        if (is_string($clean)) {
            $this->api_response->error('validation_error', $clean, 422);
            return;
        }
        $options = $this->validated_options($body);
        if (is_string($options)) {
            $this->api_response->error('validation_error', $options, 422);
            return;
        }
        $oldStock = $service['stock_quantity'] !== NULL ? (int) $service['stock_quantity'] : NULL;
        if ($this->sek_order_model->update_service((int) $service_id, $clean) === FALSE) {
            $this->api_response->error('server_error', 'Layanan gagal disimpan.', 500);
            return;
        }
        if (array_key_exists('stock_quantity', $clean) && $clean['stock_quantity'] !== NULL && $oldStock !== NULL) {
            $delta = (int) $clean['stock_quantity'] - $oldStock;
            if ($delta !== 0) {
                $this->sek_order_model->stock_move((int) $service['account_id'], (int) $service_id, $delta, 'adjust', 'Ubah stok', (int) $this->api_auth->user_id());
            }
        }
        if (is_array($options)) {
            $this->sek_order_model->replace_service_options((int) $service_id, $options);
        }
        $fresh = $this->sek_order_model->find_service((int) $service_id);
        $this->api_response->ok(array('service' => $this->service_payload($fresh)));
    }

    /** GET/POST /accounts/{id}/stock-opname — physical stock count adjustment. */
    public function opname($account_id = 0)
    {
        if (!$this->require_method(array('GET', 'POST')) || !$this->require_auth()) return;
        $account = $this->sek_account_model->find((int) $account_id);
        if (!is_array($account) || (string) $account['status'] !== 'active') {
            $this->api_response->error('not_found', 'Akun tidak ditemukan.', 404);
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        $role = $this->sek_account_model->member_role((int) $account_id, $user_id);
        if ($role === NULL) {
            $this->api_response->error('forbidden', 'Anda tidak memiliki akses ke akun ini.', 403);
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) === 'GET') {
            $rows = $this->db->where('account_id', (int) $account_id)
                ->where('track_stock', 1)->where('kind !=', 'ride')
                ->order_by('name', 'ASC')->get('sek_service')->result_array();
            $data = array();
            foreach ($rows as $row) {
                $data[] = array(
                    'service_id' => (int) $row['service_id'],
                    'name' => (string) $row['name'],
                    'sku' => $row['sku'],
                    'unit' => (string) $row['unit'],
                    'stock_quantity' => $row['stock_quantity'] !== NULL ? (int) $row['stock_quantity'] : 0,
                    'stock_min' => $row['stock_min'] !== NULL ? (int) $row['stock_min'] : NULL,
                );
            }
            $this->api_response->ok(array('data' => $data));
            return;
        }
        if (!in_array($role, array('owner', 'manager'), TRUE)
            && !$this->sek_account_model->member_can((int) $account_id, $user_id, 'catalog')) {
            $this->api_response->error('forbidden', 'Hanya owner, manager, atau staf berizin katalog yang dapat melakukan opname.', 403);
            return;
        }
        $body = $this->body();
        if ($body === NULL) return;
        $service_id = (int) ($body['service_id'] ?? 0);
        $counted = $body['counted_quantity'] ?? NULL;
        if ($service_id <= 0 || $counted === NULL || !is_numeric($counted) || (int) $counted < 0) {
            $this->api_response->error('validation_error', 'Jumlah fisik harus angka ≥ 0.', 422);
            return;
        }
        $counted = (int) $counted;
        $service = $this->db->where('service_id', $service_id)
            ->where('account_id', (int) $account_id)->where('track_stock', 1)->limit(1)
            ->get('sek_service')->row_array();
        if (!is_array($service)) {
            $this->api_response->error('not_found', 'Produk berstok tidak ditemukan.', 404);
            return;
        }
        $current = $service['stock_quantity'] !== NULL ? (int) $service['stock_quantity'] : 0;
        $delta = $counted - $current;
        $note = isset($body['note']) ? trim((string) $body['note']) : '';
        $note = $note === '' ? 'Stok opname' : mb_substr('Opname: ' . $note, 0, 255);
        $now = gmdate('Y-m-d H:i:s');
        $this->db->where('service_id', $service_id)->update('sek_service', array(
            'stock_quantity' => $counted,
            'updated_at' => $now,
        ));
        $this->sek_order_model->stock_move((int) $account_id, $service_id, $delta, 'opname', $note, $user_id);
        $this->sek_order_model->low_stock_notify((int) $account_id, $service_id, $account);
        $fresh = $this->sek_order_model->find_service($service_id);
        $this->api_response->ok(array(
            'service' => $this->service_payload($fresh),
            'previous_stock' => $current,
            'counted_quantity' => $counted,
            'delta' => $delta,
        ));
    }

    /** GET /accounts/{id}/stock-movements — stock mutation ledger. */
    public function movements($account_id = 0)
    {
        if (!$this->require_method('GET') || !$this->require_auth()) return;
        $role = $this->sek_account_model->member_role((int) $account_id, $this->api_auth->user_id());
        if ($role === NULL) {
            $this->api_response->error('forbidden', 'Anda tidak memiliki akses ke akun ini.', 403);
            return;
        }
        $this->db->select('m.*, s.name AS service_name, u.display_name AS actor_name')
            ->from('sek_stock_movement m')
            ->join('sek_service s', 's.service_id = m.service_id', 'left')
            ->join('sek_user u', 'u.user_id = m.actor_user_id', 'left')
            ->where('m.account_id', (int) $account_id);
        $service_filter = (int) $this->input->get('service_id', TRUE);
        if ($service_filter > 0) $this->db->where('m.service_id', $service_filter);
        $rows = $this->db->order_by('m.movement_id', 'DESC')->limit(100)->get()->result_array();
        $data = array();
        foreach ($rows as $row) {
            $data[] = array(
                'movement_id' => (int) $row['movement_id'],
                'service_id' => (int) $row['service_id'],
                'service_name' => (string) ($row['service_name'] ?? ''),
                'delta' => (int) $row['delta'],
                'type' => (string) $row['type'],
                'note' => $row['note'],
                'actor_name' => $row['actor_name'],
                'created_at' => $this->utc($row['created_at']),
            );
        }
        $this->api_response->ok(array('data' => $data));
    }

    /** POST /accounts/{id}/services/import-ai — extract a catalog item from a photo. */
    public function import_ai($account_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $account = $this->sek_account_model->find((int) $account_id);
        if (!is_array($account) || (string) $account['status'] !== 'active') {
            $this->api_response->error('not_found', 'Akun tidak ditemukan.', 404);
            return;
        }
        if (!in_array($this->sek_account_model->member_role((int) $account_id, $this->api_auth->user_id()), array('owner', 'manager'), TRUE)
            && !$this->sek_account_model->member_can((int) $account_id, $this->api_auth->user_id(), 'catalog')) {
            $this->api_response->error('forbidden', 'Hanya owner, manager, atau staf berizin katalog yang dapat mengubah katalog.', 403);
            return;
        }
        $body = $this->body();
        if ($body === NULL) return;
        $media_id = isset($body['media_id']) ? (int) $body['media_id'] : 0;
        $media = $media_id > 0 ? $this->sek_media_model->find($media_id) : NULL;
        if (!is_array($media) || (int) $media['owner_user_id'] !== (int) $this->api_auth->user_id()
            || (string) $media['status'] !== 'ready') {
            $this->api_response->error('validation_error', 'media_id tidak valid.', 422);
            return;
        }
        $this->load->model('sek_ai_model');
        $result = $this->sek_ai_model->extract_product_from_media($media_id);
        if (!is_array($result) || ($result['status'] ?? '') !== 'ok') {
            $this->api_response->error('unprocessable', 'AI belum dapat membaca produk dari foto. Isi manual atau coba foto lain.', 422);
            return;
        }
        $item = $result['item'];
        $item['image_media_id'] = $media_id;
        $this->api_response->ok(array('item' => $item));
    }

    private function validated($body, $partial = FALSE)
    {
        $fields = array();
        if (!$partial || array_key_exists('name', $body)) {
            $name = isset($body['name']) ? trim((string) $body['name']) : '';
            if ($name === '' || mb_strlen($name) > 120) {
                return 'Nama layanan wajib (maks 120 karakter).';
            }
            $fields['name'] = $name;
        }
        if (!$partial || array_key_exists('price', $body)) {
            if (!isset($body['price']) || !is_numeric($body['price']) || (float) $body['price'] < 0) {
                return 'Harga tidak valid.';
            }
            $fields['price'] = round((float) $body['price'], 2);
        }
        if (!$partial || array_key_exists('kind', $body)) {
            $kind = isset($body['kind']) ? strtolower(trim((string) $body['kind'])) : 'service';
            if (!in_array($kind, array('product', 'service', 'ride'), TRUE)) {
                return 'kind harus product, service, atau ride.';
            }
            $fields['kind'] = $kind;
        }
        if (array_key_exists('discount_price', $body)) {
            $raw = $body['discount_price'];
            if ($raw === NULL || $raw === '' || (is_numeric($raw) && (float) $raw <= 0)) {
                $fields['discount_price'] = NULL;
            } elseif (!is_numeric($raw)) {
                return 'Harga diskon tidak valid.';
            } else {
                $discount = round((float) $raw, 2);
                if (isset($fields['price']) && $discount >= (float) $fields['price']) {
                    return 'Harga diskon harus lebih kecil dari harga asli.';
                }
                $fields['discount_price'] = $discount;
            }
        }
        foreach (array('description' => 500, 'unit' => 20) as $key => $max) {
            if (array_key_exists($key, $body)) {
                $value = trim((string) $body[$key]);
                if (mb_strlen($value) > $max) {
                    return $key . ' terlalu panjang.';
                }
                if ($key === 'unit') {
                    // `unit` is NOT NULL in the schema; an empty value would
                    // silently reject the whole update, so fall back to item.
                    $fields['unit'] = $value !== '' ? $value : 'item';
                } else {
                    $fields[$key] = $value !== '' ? $value : NULL;
                }
            }
        }
        if (array_key_exists('currency', $body)) {
            $currency = strtoupper(trim((string) $body['currency']));
            if (!preg_match('/^[A-Z]{3}$/', $currency)) {
                return 'currency harus 3 huruf.';
            }
            $fields['currency'] = $currency;
        }
        foreach (array('category' => 40, 'sku' => 60) as $key => $max) {
            if (!array_key_exists($key, $body)) {
                continue;
            }
            $value = trim((string) $body[$key]);
            if (mb_strlen($value) > $max) {
                return $key . ' terlalu panjang.';
            }
            $fields[$key] = $value !== '' ? $value : NULL;
        }
        if (array_key_exists('weight_grams', $body)) {
            $raw = $body['weight_grams'];
            if ($raw === NULL || $raw === '' || (is_numeric($raw) && (int) $raw <= 0)) {
                $fields['weight_grams'] = NULL;
            } elseif (!is_numeric($raw) || (int) $raw < 0 || (int) $raw > 1000000) {
                return 'Berat tidak valid.';
            } else {
                $fields['weight_grams'] = (int) $raw;
            }
        }
        if (array_key_exists('duration_minutes', $body)) {
            $duration = (int) $body['duration_minutes'];
            if ($duration < 0 || $duration > 1440) {
                return 'duration_minutes 0–1440.';
            }
            $fields['duration_minutes'] = $duration > 0 ? $duration : NULL;
        }
        if (array_key_exists('track_stock', $body)) {
            $track = $this->api_validation->bool_value($body['track_stock']);
            $fields['track_stock'] = $track ? 1 : 0;
            if (!$track) {
                $fields['stock_quantity'] = NULL;
                $fields['stock_min'] = NULL;
            }
        }
        if (array_key_exists('stock_quantity', $body) && !empty($fields['track_stock'])) {
            if (!is_numeric($body['stock_quantity']) || (int) $body['stock_quantity'] < 0) {
                return 'Stok tidak valid.';
            }
            $fields['stock_quantity'] = (int) $body['stock_quantity'];
        }
        if (array_key_exists('stock_min', $body) && !empty($fields['track_stock'])) {
            if (!is_numeric($body['stock_min']) || (int) $body['stock_min'] < 0) {
                return 'Stok minimum tidak valid.';
            }
            $fields['stock_min'] = (int) $body['stock_min'];
        }
        if (array_key_exists('min_order', $body)) {
            if (!is_numeric($body['min_order']) || (int) $body['min_order'] < 1) {
                return 'Minimal order minimal 1.';
            }
            $fields['min_order'] = (int) $body['min_order'];
        }
        if (array_key_exists('available_days', $body)) {
            $raw = trim((string) $body['available_days']);
            if ($raw === '') {
                $fields['available_days'] = NULL;
            } else {
                $days = array();
                foreach (explode(',', $raw) as $day) {
                    $value = (int) trim($day);
                    if ($value >= 1 && $value <= 7) {
                        $days[$value] = $value;
                    }
                }
                if (!$days) {
                    return 'Hari ketersediaan tidak valid.';
                }
                sort($days);
                $fields['available_days'] = implode(',', $days);
            }
        }
        foreach (array('available_from', 'available_to') as $time_key) {
            if (!array_key_exists($time_key, $body)) {
                continue;
            }
            $raw = trim((string) $body[$time_key]);
            if ($raw === '') {
                $fields[$time_key] = NULL;
                continue;
            }
            if (!preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9](:[0-5][0-9])?$/', $raw)) {
                return 'Jam ketersediaan tidak valid.';
            }
            $fields[$time_key] = strlen($raw) === 5 ? $raw . ':00' : $raw;
        }
        if (isset($fields['available_from'], $fields['available_to'])
            && $fields['available_from'] === $fields['available_to']) {
            return 'Jam buka dan tutup tidak boleh sama.';
        }
        if (array_key_exists('outlet_id', $body)) {
            $oid = $body['outlet_id'];
            $fields['outlet_id'] = ($oid === NULL || $oid === '' || (int) $oid <= 0) ? NULL : (int) $oid;
        }
        if (array_key_exists('is_active', $body)) {
            $fields['is_active'] = $this->api_validation->bool_value($body['is_active']) ? 1 : 0;
        }
        if (array_key_exists('image_media_id', $body)) {
            $image_id = (int) $body['image_media_id'];
            if ($image_id > 0 && !$this->sek_account_model->media_belongs_to(
                $image_id,
                $this->api_auth->user_id()
            )) {
                return 'Gambar tidak valid.';
            }
            $fields['image_media_id'] = $image_id > 0 ? $image_id : NULL;
        }
        if (!$partial && !isset($fields['kind'])) {
            $fields['kind'] = 'service';
        }
        if (!$partial && !isset($fields['currency'])) {
            $fields['currency'] = 'IDR';
        }
        if (!$partial && !isset($fields['unit'])) {
            $fields['unit'] = 'item';
        }
        return $fields;
    }

    private function validated_options($body)
    {
        if (!array_key_exists('options', $body)) {
            return NULL;
        }
        if (!is_array($body['options'])) {
            return 'options harus berupa daftar.';
        }
        $options = array();
        foreach (array_slice($body['options'], 0, 20) as $raw) {
            if (!is_array($raw)) {
                return 'Opsi tidak valid.';
            }
            $name = isset($raw['name']) ? trim((string) $raw['name']) : '';
            if ($name === '' || mb_strlen($name) > 60) {
                return 'Nama opsi wajib (maks 60 karakter).';
            }
            $group = isset($raw['group_name']) ? trim((string) $raw['group_name']) : '';
            if (mb_strlen($group) > 40) {
                return 'Grup opsi maks 40 karakter.';
            }
            $delta = isset($raw['price_delta']) ? (float) $raw['price_delta'] : 0;
            if ($delta < 0 || $delta > 1000000) {
                return 'Harga tambahan opsi tidak valid.';
            }
            $options[] = array(
                'group_name' => $group,
                'name' => $name,
                'price_delta' => round($delta, 2),
                'is_active' => !isset($raw['is_active'])
                    || $this->api_validation->bool_value($raw['is_active']) ? 1 : 0,
            );
        }
        return $options;
    }

    /** GET/PUT /services/{id}/recipe — recipe/BOM ingredients + automatic HPP. */
    public function recipe($service_id = 0)
    {
        if (!$this->require_method(array('GET', 'PUT', 'POST')) || !$this->require_auth()) return;
        $service = $this->sek_order_model->find_service((int) $service_id);
        if (!is_array($service)) {
            $this->api_response->error('not_found', 'Layanan tidak ditemukan.', 404);
            return;
        }
        $account_id = (int) $service['account_id'];
        if (!in_array($this->sek_account_model->member_role($account_id, $this->api_auth->user_id()), array('owner', 'manager'), TRUE)
            && !$this->sek_account_model->member_can($account_id, $this->api_auth->user_id(), 'catalog')) {
            $this->api_response->error('forbidden', 'Hanya owner, manager, atau staf berizin katalog yang dapat mengelola resep.', 403);
            return;
        }
        if (!$this->db->table_exists('sek_service_recipe')) {
            $this->api_response->error('server_error', 'Fitur resep belum dimigrasi.', 500);
            return;
        }
        $method = strtoupper((string) $this->input->method(TRUE));
        if ($method !== 'GET') {
            $body = $this->body();
            if ($body === NULL) return;
            $raw_items = isset($body['items']) && is_array($body['items']) ? $body['items'] : NULL;
            if ($raw_items === NULL || count($raw_items) > 60) {
                $this->api_response->error('validation_error', 'items resep wajib (maks 60 bahan).', 422);
                return;
            }
            $items = array();
            $seen = array();
            foreach ($raw_items as $index => $raw) {
                if (!is_array($raw)) {
                    $this->api_response->error('validation_error', 'Bahan ke-' . ($index + 1) . ' tidak valid.', 422);
                    return;
                }
                $ingredient_id = isset($raw['ingredient_service_id']) ? (int) $raw['ingredient_service_id'] : 0;
                $quantity = isset($raw['quantity']) && is_numeric($raw['quantity']) ? (float) $raw['quantity'] : 0;
                if ($ingredient_id <= 0 || $ingredient_id === (int) $service_id) {
                    $this->api_response->error('validation_error', 'Bahan ke-' . ($index + 1) . ' tidak valid.', 422);
                    return;
                }
                if (isset($seen[$ingredient_id])) {
                    $this->api_response->error('validation_error', 'Bahan duplikat.', 422);
                    return;
                }
                if ($quantity <= 0 || $quantity > 100000) {
                    $this->api_response->error('validation_error', 'Jumlah bahan tidak valid.', 422);
                    return;
                }
                $ingredient = $this->db->where('service_id', $ingredient_id)
                    ->where('account_id', $account_id)->limit(1)->get('sek_service')->row_array();
                if (!is_array($ingredient)) {
                    $this->api_response->error('validation_error', 'Bahan tidak ditemukan di akun ini.', 422);
                    return;
                }
                $seen[$ingredient_id] = TRUE;
                $items[] = array('ingredient_service_id' => $ingredient_id, 'quantity' => round($quantity, 3));
            }
            $now = gmdate('Y-m-d H:i:s');
            $this->db->trans_start();
            $this->db->where('service_id', (int) $service_id)->delete('sek_service_recipe');
            $hpp = 0.0;
            foreach ($items as $item) {
                $this->db->insert('sek_service_recipe', array(
                    'account_id' => $account_id,
                    'service_id' => (int) $service_id,
                    'ingredient_service_id' => $item['ingredient_service_id'],
                    'quantity' => $item['quantity'],
                    'created_at' => $now,
                ));
                $ingredient = $this->db->where('service_id', $item['ingredient_service_id'])
                    ->limit(1)->get('sek_service')->row_array();
                $cost = is_array($ingredient) && $ingredient['cost_price'] !== NULL
                    ? (float) $ingredient['cost_price'] : 0.0;
                $hpp += $cost * $item['quantity'];
            }
            if ($items) {
                $this->db->where('service_id', (int) $service_id)
                    ->update('sek_service', array('cost_price' => round($hpp, 2)));
            }
            $this->db->trans_complete();
            if (!$this->db->trans_status()) {
                $this->api_response->error('server_error', 'Resep gagal disimpan.', 500);
                return;
            }
            $fresh = $this->sek_order_model->find_service((int) $service_id);
            $this->api_response->ok($this->recipe_payload($fresh));
            return;
        }
        $this->api_response->ok($this->recipe_payload($service));
    }

    private function recipe_payload($service)
    {
        $service_id = (int) $service['service_id'];
        $account_id = (int) $service['account_id'];
        $rows = $this->db->select('r.quantity, s.service_id, s.name, s.unit, s.kind, s.cost_price, s.price')
            ->from('sek_service_recipe r')
            ->join('sek_service s', 's.service_id = r.ingredient_service_id', 'inner')
            ->where('r.service_id', $service_id)
            ->order_by('r.recipe_id', 'ASC')->get()->result_array();
        $items = array();
        $hpp = 0.0;
        foreach ($rows as $row) {
            $cost = $row['cost_price'] !== NULL ? (float) $row['cost_price'] : 0.0;
            $qty = (float) $row['quantity'];
            $subtotal = round($cost * $qty, 2);
            $hpp += $subtotal;
            $items[] = array(
                'ingredient_service_id' => (int) $row['service_id'],
                'name' => (string) $row['name'],
                'unit' => (string) $row['unit'],
                'kind' => (string) $row['kind'],
                'cost_price' => $row['cost_price'] !== NULL ? $cost : NULL,
                'price' => (float) $row['price'],
                'quantity' => $qty,
                'subtotal' => $subtotal,
            );
        }
        $price = (float) $service['price'];
        $effective = isset($service['discount_price']) && $service['discount_price'] !== NULL
            && (float) $service['discount_price'] > 0 && (float) $service['discount_price'] < $price
            ? (float) $service['discount_price'] : $price;
        $margin = round($effective - $hpp, 2);
        $available = $this->db->select('service_id, name, unit, kind, cost_price, price, track_stock')
            ->where('account_id', $account_id)->where('service_id !=', $service_id)
            ->where('is_active', 1)->where('kind !=', 'ride')
            ->order_by('name', 'ASC')->limit(300)->get('sek_service')->result_array();
        $candidates = array();
        foreach ($available as $row) {
            $candidates[] = array(
                'service_id' => (int) $row['service_id'],
                'name' => (string) $row['name'],
                'unit' => (string) $row['unit'],
                'kind' => (string) $row['kind'],
                'cost_price' => $row['cost_price'] !== NULL ? (float) $row['cost_price'] : NULL,
                'price' => (float) $row['price'],
            );
        }
        return array(
            'service' => array(
                'service_id' => $service_id,
                'name' => (string) $service['name'],
                'kind' => (string) $service['kind'],
                'price' => $price,
                'discount_price' => isset($service['discount_price']) && $service['discount_price'] !== NULL
                    ? (float) $service['discount_price'] : NULL,
                'effective_price' => $effective,
                'currency' => (string) $service['currency'],
                'cost_price' => isset($service['cost_price']) && $service['cost_price'] !== NULL
                    ? (float) $service['cost_price'] : NULL,
            ),
            'items' => $items,
            'hpp' => round($hpp, 2),
            'margin' => $margin,
            'margin_percent' => $effective > 0 ? round($margin / $effective * 100, 1) : 0.0,
            'available' => $candidates,
        );
    }

    private function service_payload($service, $options = NULL, $timezone = NULL, $sold = NULL)
    {
        $rating_row = $this->db->select('AVG(rating) AS avg_rating, COUNT(*) AS rating_count')
            ->where('service_id', (int) $service['service_id'])
            ->get('sek_service_review')->row_array();
        $rating_count = is_array($rating_row) ? (int) $rating_row['rating_count'] : 0;
        if ($sold === NULL) {
            $counts = $this->sek_order_model->sold_counts(array((int) $service['service_id']));
            $sold = isset($counts[(int) $service['service_id']])
                ? $counts[(int) $service['service_id']] : 0;
        }
        if ($timezone === NULL) {
            $owner = $this->sek_account_model->find((int) $service['account_id']);
            $timezone = is_array($owner) && isset($owner['timezone'])
                ? (string) $owner['timezone'] : 'Asia/Jakarta';
        }
        return array(
            'service_id' => (int) $service['service_id'],
            'account_id' => (int) $service['account_id'],
            'name' => (string) $service['name'],
            'description' => $service['description'],
            'price' => (float) $service['price'],
            'cost_price' => isset($service['cost_price']) && $service['cost_price'] !== NULL
                ? (float) $service['cost_price'] : NULL,
            'discount_price' => $service['discount_price'] !== NULL
                ? (float) $service['discount_price'] : NULL,
            'currency' => (string) $service['currency'],
            'unit' => (string) $service['unit'],
            'kind' => (string) $service['kind'],
            'duration_minutes' => $service['duration_minutes'] !== NULL ? (int) $service['duration_minutes'] : NULL,
            'category' => isset($service['category']) && (string) $service['category'] !== ''
                ? (string) $service['category'] : NULL,
            'sku' => isset($service['sku']) && (string) $service['sku'] !== ''
                ? (string) $service['sku'] : NULL,
            'weight_grams' => isset($service['weight_grams'])
                ? (int) $service['weight_grams'] : NULL,
            'outlet_id' => isset($service['outlet_id']) && $service['outlet_id'] !== NULL
                ? (int) $service['outlet_id'] : NULL,
            'track_stock' => (int) ($service['track_stock'] ?? 0) === 1,
            'stock_quantity' => $service['stock_quantity'] !== NULL ? (int) $service['stock_quantity'] : NULL,
            'rating_average' => $rating_count > 0 ? round((float) $rating_row['avg_rating'], 2) : NULL,
            'rating_count' => $rating_count,
            'stock_min' => $service['stock_min'] !== NULL ? (int) $service['stock_min'] : NULL,
            'min_order' => (int) ($service['min_order'] ?? 1),
            'available_days' => isset($service['available_days']) && $service['available_days'] !== NULL
                ? (string) $service['available_days'] : NULL,
            'available_from' => isset($service['available_from']) && $service['available_from'] !== NULL
                ? substr((string) $service['available_from'], 0, 5) : NULL,
            'available_to' => isset($service['available_to']) && $service['available_to'] !== NULL
                ? substr((string) $service['available_to'], 0, 5) : NULL,
            'is_available_now' => $this->service_available_now($service, $timezone),
            'sold_count' => (int) $sold,
            'options' => array_map(static function ($option) {
                return array(
                    'option_id' => (int) $option['option_id'],
                    'group_name' => isset($option['group_name']) ? (string) $option['group_name'] : '',
                    'name' => (string) $option['name'],
                    'price_delta' => (float) $option['price_delta'],
                    'is_active' => (int) $option['is_active'] === 1,
                );
            }, is_array($options) ? $options : ($this->sek_order_model->options_for(
                array((int) $service['service_id'])
            )[(int) $service['service_id']] ?? array())),
            'image_media_id' => $service['image_media_id'] !== NULL ? (int) $service['image_media_id'] : NULL,
            'is_active' => (int) $service['is_active'] === 1,
            'created_at' => $this->utc($service['created_at']),
            'updated_at' => $this->utc($service['updated_at']),
        );
    }
}
