<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** General promo/voucher codes owned by a business account. */
class Sek_promos extends Sek_api_base
{
    public function index($account_id = 0)
    {
        if (!$this->require_method(array('GET', 'POST'))) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $account = $this->owned_account((int) $account_id);
        if ($account === NULL) {
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) === 'GET') {
            $rows = $this->db->where('account_id', (int) $account['account_id'])
                ->order_by('is_active', 'DESC')
                ->order_by('promo_id', 'DESC')
                ->get('sek_promo_code')->result_array();
            $data = array();
            foreach ($rows as $row) {
                $data[] = $this->payload($row);
            }
            $this->api_response->ok(array('data' => $data));
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $code = strtoupper(trim((string) ($body['code'] ?? '')));
        if (!preg_match('/^[A-Z0-9_-]{3,32}$/', $code)) {
            $this->api_response->error('validation_error', 'Kode promo harus 3–32 karakter huruf/angka.', 422);
            return;
        }
        $type = strtolower(trim((string) ($body['discount_type'] ?? 'percent')));
        if (!in_array($type, array('percent', 'fixed'), TRUE)) {
            $this->api_response->error('validation_error', 'discount_type harus percent atau fixed.', 422);
            return;
        }
        $value = round((float) ($body['discount_value'] ?? 0), 2);
        if ($value <= 0 || ($type === 'percent' && $value > 100)) {
            $this->api_response->error('validation_error', 'Nilai diskon tidak valid.', 422);
            return;
        }
        $exists = $this->db->where('account_id', (int) $account['account_id'])
            ->where('code', $code)->count_all_results('sek_promo_code');
        if ($exists > 0) {
            $this->api_response->error('conflict', 'Kode promo sudah dipakai.', 409);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $row = array(
            'account_id' => (int) $account['account_id'],
            'code' => $code,
            'description' => $this->optional_text($body, 'description', 120),
            'discount_type' => $type,
            'discount_value' => $value,
            'min_spend' => round(max(0.0, (float) ($body['min_spend'] ?? 0)), 2),
            'max_discount' => isset($body['max_discount']) && (float) $body['max_discount'] > 0
                ? round((float) $body['max_discount'], 2) : NULL,
            'quota' => max(0, (int) ($body['quota'] ?? 0)),
            'per_user_limit' => max(1, (int) ($body['per_user_limit'] ?? 1)),
            'starts_at' => $this->utc_from_input($body['starts_at'] ?? NULL),
            'ends_at' => $this->utc_from_input($body['ends_at'] ?? NULL),
            'is_active' => $this->flag($body, 'is_active', 1),
            'created_at' => $now,
            'updated_at' => $now,
        );
        $this->db->insert('sek_promo_code', $row);
        $row['promo_id'] = (int) $this->db->insert_id();
        $this->api_response->json(array('promo' => $this->payload($row)), 201);
    }

    public function show($account_id = 0, $promo_id = 0)
    {
        if (!$this->require_method(array('PATCH', 'DELETE'))) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $account = $this->owned_account((int) $account_id);
        if ($account === NULL) {
            return;
        }
        $promo = $this->db->where('promo_id', (int) $promo_id)
            ->where('account_id', (int) $account['account_id'])
            ->limit(1)->get('sek_promo_code')->row_array();
        if (!is_array($promo)) {
            $this->api_response->error('not_found', 'Promo tidak ditemukan.', 404);
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) === 'DELETE') {
            $this->db->where('promo_id', (int) $promo_id)->delete('sek_promo_code');
            $this->api_response->ok(array('status' => 'deleted'));
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $update = array('updated_at' => gmdate('Y-m-d H:i:s'));
        if (array_key_exists('description', $body)) {
            $update['description'] = $this->optional_text($body, 'description', 120);
        }
        if (array_key_exists('discount_type', $body)) {
            $type = strtolower(trim((string) $body['discount_type']));
            if (!in_array($type, array('percent', 'fixed'), TRUE)) {
                $this->api_response->error('validation_error', 'discount_type harus percent atau fixed.', 422);
                return;
            }
            $update['discount_type'] = $type;
        }
        if (array_key_exists('discount_value', $body)) {
            $value = round((float) $body['discount_value'], 2);
            $type = isset($update['discount_type']) ? $update['discount_type'] : (string) $promo['discount_type'];
            if ($value <= 0 || ($type === 'percent' && $value > 100)) {
                $this->api_response->error('validation_error', 'Nilai diskon tidak valid.', 422);
                return;
            }
            $update['discount_value'] = $value;
        }
        if (array_key_exists('min_spend', $body)) {
            $update['min_spend'] = round(max(0.0, (float) $body['min_spend']), 2);
        }
        if (array_key_exists('max_discount', $body)) {
            $update['max_discount'] = (float) $body['max_discount'] > 0
                ? round((float) $body['max_discount'], 2) : NULL;
        }
        if (array_key_exists('quota', $body)) {
            $update['quota'] = max(0, (int) $body['quota']);
        }
        if (array_key_exists('per_user_limit', $body)) {
            $update['per_user_limit'] = max(1, (int) $body['per_user_limit']);
        }
        if (array_key_exists('starts_at', $body)) {
            $update['starts_at'] = $this->utc_from_input($body['starts_at']);
        }
        if (array_key_exists('ends_at', $body)) {
            $update['ends_at'] = $this->utc_from_input($body['ends_at']);
        }
        if (array_key_exists('is_active', $body)) {
            $update['is_active'] = !empty($body['is_active']) ? 1 : 0;
        }
        $this->db->where('promo_id', (int) $promo_id)->update('sek_promo_code', $update);
        $fresh = $this->db->where('promo_id', (int) $promo_id)->get('sek_promo_code')->row_array();
        $this->api_response->ok(array('promo' => $this->payload($fresh)));
    }

    /** POST /orders/promo-preview — validate a code and preview the discount. */
    public function preview()
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $provider_id = (int) ($body['provider_account_id'] ?? 0);
        $code = strtoupper(trim((string) ($body['code'] ?? '')));
        $subtotal = max(0.0, (float) ($body['subtotal'] ?? 0));
        $error = NULL;
        $result = $this->validate($provider_id, $code, $subtotal, (int) $this->api_auth->user_id(), $error);
        if (!is_array($result)) {
            $this->api_response->error('validation_error', $error ?: 'Kode promo tidak valid.', 422);
            return;
        }
        $this->api_response->ok(array('code' => $result['code'], 'discount' => $result['discount']));
    }

    /** Shared validation used by checkout (`Sek_orders`) and preview. */
    public function validate($provider_id, $code, $subtotal, $user_id, &$error = NULL)
    {
        $promo = $this->db->where('account_id', (int) $provider_id)
            ->where('code', strtoupper(trim((string) $code)))
            ->limit(1)->get('sek_promo_code')->row_array();
        if (!is_array($promo) || (int) $promo['is_active'] !== 1) {
            $error = 'Kode promo tidak valid.';
            return NULL;
        }
        $now = time();
        if (!empty($promo['starts_at']) && strtotime((string) $promo['starts_at']) > $now) {
            $error = 'Promo belum berlaku.';
            return NULL;
        }
        if (!empty($promo['ends_at']) && strtotime((string) $promo['ends_at']) <= $now) {
            $error = 'Promo sudah berakhir.';
            return NULL;
        }
        $quota = (int) $promo['quota'];
        if ($quota > 0 && (int) $promo['used_count'] >= $quota) {
            $error = 'Kuota promo habis.';
            return NULL;
        }
        $limit = max(1, (int) $promo['per_user_limit']);
        $used = $this->db->where('promo_id', (int) $promo['promo_id'])
            ->where('user_id', (int) $user_id)->count_all_results('sek_promo_redemption');
        if ($used >= $limit) {
            $error = 'Kamu sudah memakai promo ini.';
            return NULL;
        }
        $min_spend = (float) $promo['min_spend'];
        if ($subtotal < $min_spend) {
            $error = 'Minimal belanja untuk promo belum terpenuhi.';
            return NULL;
        }
        $discount = 0.0;
        if ((string) $promo['discount_type'] === 'percent') {
            $discount = $subtotal * ((float) $promo['discount_value']) / 100.0;
            if (!empty($promo['max_discount']) && (float) $promo['max_discount'] > 0) {
                $discount = min($discount, (float) $promo['max_discount']);
            }
        } else {
            $discount = (float) $promo['discount_value'];
        }
        $discount = round(min($subtotal, max(0.0, $discount)), 2);
        return array('promo_id' => (int) $promo['promo_id'], 'code' => (string) $promo['code'], 'discount' => $discount);
    }

    private function owned_account($account_id)
    {
        $account = $this->sek_account_model->find((int) $account_id);
        if (!is_array($account) || (string) $account['status'] === 'archived'
            || (string) $account['type_code'] === 'personal') {
            $this->api_response->error('not_found', 'Akun usaha tidak ditemukan.', 404);
            return NULL;
        }
        $role = $this->sek_account_model->member_role((int) $account_id, $this->api_auth->user_id());
        if ($role === NULL || !in_array($role, array('owner', 'manager'), TRUE)) {
            $this->api_response->error('forbidden', 'Hanya pemilik atau manajer yang dapat mengelola promo.', 403);
            return NULL;
        }
        return $account;
    }

    private function optional_text($body, $key, $max)
    {
        if (!isset($body[$key])) return NULL;
        $value = trim((string) $body[$key]);
        return $value === '' ? NULL : mb_substr($value, 0, $max);
    }

    private function utc_from_input($value)
    {
        if ($value === NULL || trim((string) $value) === '') return NULL;
        $ts = strtotime((string) $value);
        return $ts === FALSE ? NULL : gmdate('Y-m-d H:i:s', $ts);
    }

    private function flag($body, $key, $default)
    {
        if (!array_key_exists($key, $body)) return $default;
        return !empty($body[$key]) ? 1 : 0;
    }

    private function payload($row)
    {
        return array(
            'promo_id' => (int) $row['promo_id'],
            'account_id' => (int) $row['account_id'],
            'code' => (string) $row['code'],
            'description' => isset($row['description']) ? $row['description'] : NULL,
            'discount_type' => (string) $row['discount_type'],
            'discount_value' => (float) $row['discount_value'],
            'min_spend' => (float) $row['min_spend'],
            'max_discount' => isset($row['max_discount']) && $row['max_discount'] !== NULL
                ? (float) $row['max_discount'] : NULL,
            'quota' => (int) $row['quota'],
            'used_count' => (int) $row['used_count'],
            'per_user_limit' => (int) $row['per_user_limit'],
            'starts_at' => isset($row['starts_at']) && $row['starts_at'] !== NULL
                ? $this->utc($row['starts_at']) : NULL,
            'ends_at' => isset($row['ends_at']) && $row['ends_at'] !== NULL
                ? $this->utc($row['ends_at']) : NULL,
            'is_active' => (int) $row['is_active'] === 1,
            'created_at' => $this->utc($row['created_at']),
            'updated_at' => $this->utc($row['updated_at']),
        );
    }
}
