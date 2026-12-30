<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Business keyword auto-replies and message templates. */
class Sek_auto_replies extends Sek_api_base
{
    /** GET/POST /accounts/{id}/auto-replies */
    public function index($account_id = 0)
    {
        if (!$this->require_auth()) return;
        $account = $this->manager_account((int) $account_id);
        if ($account === NULL) return;
        $method = strtoupper((string) $this->input->method(TRUE));
        if ($method === 'GET') {
            $rows = $this->db->where('account_id', (int) $account_id)
                ->order_by('reply_id', 'DESC')->get('sek_auto_reply')->result_array();
            $data = array();
            foreach ($rows as $row) $data[] = $this->payload($row);
            $this->api_response->ok(array('data' => $data));
            return;
        }
        if ($method !== 'POST') {
            $this->api_response->error('method_not_allowed', 'Metode tidak didukung.', 405);
            return;
        }
        $body = $this->body();
        if ($body === NULL) return;
        $keyword = trim((string) ($body['keyword'] ?? ''));
        $reply = trim((string) ($body['reply_text'] ?? ''));
        if (mb_strlen($keyword) < 1 || mb_strlen($keyword) > 100) {
            $this->api_response->error('validation_error', 'Kata kunci 1–100 karakter.', 422);
            return;
        }
        if (mb_strlen($reply) < 1 || mb_strlen($reply) > 1000) {
            $this->api_response->error('validation_error', 'Balasan 1–1000 karakter.', 422);
            return;
        }
        $count = $this->db->where('account_id', (int) $account_id)->count_all_results('sek_auto_reply');
        if ($count >= 30) {
            $this->api_response->error('validation_error', 'Maksimal 30 balasan otomatis.', 422);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_auto_reply', array(
            'account_id' => (int) $account_id,
            'keyword' => mb_substr($keyword, 0, 100),
            'reply_text' => mb_substr($reply, 0, 1000),
            'exact_match' => !empty($body['exact_match']) ? 1 : 0,
            'active' => isset($body['active']) && !$body['active'] ? 0 : 1,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        $row = $this->db->where('reply_id', (int) $this->db->insert_id())->get('sek_auto_reply')->row_array();
        $this->api_response->json(array('auto_reply' => $this->payload($row)), 201);
    }

    /** POST/DELETE /auto-replies/{id} */
    public function show($reply_id = 0)
    {
        if (!$this->require_auth()) return;
        $row = $this->db->where('reply_id', (int) $reply_id)->limit(1)->get('sek_auto_reply')->row_array();
        if (!is_array($row)) {
            $this->api_response->error('not_found', 'Balasan otomatis tidak ditemukan.', 404);
            return;
        }
        if ($this->manager_account((int) $row['account_id']) === NULL) return;
        $method = strtoupper((string) $this->input->method(TRUE));
        if ($method === 'DELETE') {
            $this->db->where('reply_id', (int) $reply_id)->delete('sek_auto_reply');
            $this->api_response->ok(array('deleted' => TRUE));
            return;
        }
        if ($method === 'POST') {
            $body = $this->body();
            if ($body === NULL) return;
            $data = array('updated_at' => gmdate('Y-m-d H:i:s'));
            if (array_key_exists('active', $body)) $data['active'] = !empty($body['active']) ? 1 : 0;
            if (isset($body['keyword']) && trim((string) $body['keyword']) !== '') {
                $data['keyword'] = mb_substr(trim((string) $body['keyword']), 0, 100);
            }
            if (isset($body['reply_text']) && trim((string) $body['reply_text']) !== '') {
                $data['reply_text'] = mb_substr(trim((string) $body['reply_text']), 0, 1000);
            }
            if (array_key_exists('exact_match', $body)) $data['exact_match'] = !empty($body['exact_match']) ? 1 : 0;
            $this->db->where('reply_id', (int) $reply_id)->update('sek_auto_reply', $data);
            $fresh = $this->db->where('reply_id', (int) $reply_id)->get('sek_auto_reply')->row_array();
            $this->api_response->ok(array('auto_reply' => $this->payload($fresh)));
            return;
        }
        $this->api_response->ok(array('auto_reply' => $this->payload($row)));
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

    private function payload($row)
    {
        return array(
            'reply_id' => (int) $row['reply_id'],
            'account_id' => (int) $row['account_id'],
            'keyword' => (string) $row['keyword'],
            'reply_text' => (string) $row['reply_text'],
            'exact_match' => (int) $row['exact_match'] === 1,
            'active' => (int) $row['active'] === 1,
            'created_at' => $this->utc($row['created_at']),
        );
    }
}
