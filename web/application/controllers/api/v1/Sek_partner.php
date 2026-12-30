<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Scoped partner API keys + read/check-in integration endpoints. */
class Sek_partner extends Sek_api_base
{
    /** GET/POST /accounts/{id}/api-keys — manage partner keys as owner/manager. */
    public function keys($account_id = 0)
    {
        if (!$this->require_auth()) return;
        $account = $this->manager_account((int) $account_id);
        if ($account === NULL) return;
        $method = strtoupper((string) $this->input->method(TRUE));
        if ($method === 'GET') {
            $rows = $this->db->where('account_id', (int) $account_id)
                ->where('revoked_at IS NULL', NULL, FALSE)
                ->order_by('key_id', 'DESC')->get('sek_api_key')->result_array();
            $data = array();
            foreach ($rows as $row) $data[] = $this->key_payload($row);
            $this->api_response->ok(array('data' => $data));
            return;
        }
        if ($method !== 'POST') {
            $this->api_response->error('method_not_allowed', 'Metode tidak didukung.', 405);
            return;
        }
        $body = $this->body();
        if ($body === NULL) return;
        $name = trim((string) ($body['name'] ?? 'Partner'));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            $this->api_response->error('validation_error', 'Nama integrasi 2–80 karakter.', 422);
            return;
        }
        $scope_input = isset($body['scopes']) && is_array($body['scopes'])
            ? array_map('strval', $body['scopes']) : array();
        $scopes = array_values(array_intersect(array('read', 'write'), $scope_input));
        if (!$scopes) $scopes = array('read');
        $plain = 'sk_live_' . bin2hex(random_bytes(24));
        $prefix = substr($plain, 0, 14);
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_api_key', array(
            'account_id' => (int) $account_id,
            'created_by_user_id' => (int) $this->api_auth->user_id(),
            'name' => mb_substr($name, 0, 80),
            'key_prefix' => $prefix,
            'key_hash' => hash('sha256', $plain),
            'scopes' => implode(',', $scopes),
            'active' => 1,
            'created_at' => $now,
        ));
        $key_id = (int) $this->db->insert_id();
        $row = $this->db->where('key_id', $key_id)->get('sek_api_key')->row_array();
        $payload = $this->key_payload($row);
        $payload['key'] = $plain;
        $this->api_response->json(array('api_key' => $payload), 201);
    }

    /** DELETE /api-keys/{id} — revoke a partner key. */
    public function revoke_key($key_id = 0)
    {
        if (!$this->require_auth()) return;
        $row = $this->db->where('key_id', (int) $key_id)->limit(1)->get('sek_api_key')->row_array();
        if (!is_array($row) || $row['revoked_at'] !== NULL) {
            $this->api_response->error('not_found', 'API key tidak ditemukan.', 404);
            return;
        }
        if ($this->manager_account((int) $row['account_id']) === NULL) return;
        $this->db->where('key_id', (int) $key_id)->update('sek_api_key', array(
            'active' => 0,
            'revoked_at' => gmdate('Y-m-d H:i:s'),
        ));
        $this->api_response->ok(array('revoked' => TRUE));
    }

    /** GET /partner/me */
    public function me()
    {
        $key = $this->partner_key();
        if ($key === NULL) return;
        $account = $this->sek_account_model->find((int) $key['account_id']);
        $this->api_response->ok(array(
            'account' => array(
                'account_id' => (int) $key['account_id'],
                'display_name' => is_array($account) ? (string) $account['display_name'] : '',
                'handle' => is_array($account) ? (string) ($account['handle'] ?? '') : '',
                'type_code' => is_array($account) ? (string) $account['type_code'] : '',
            ),
            'key' => array(
                'key_id' => (int) $key['key_id'],
                'name' => (string) $key['name'],
                'scopes' => $this->scopes($key),
            ),
        ));
    }

    /** GET /partner/orders?status=&limit=&before_id= */
    public function orders()
    {
        $key = $this->partner_key(array('read'));
        if ($key === NULL) return;
        $status = strtolower(trim((string) $this->input->get('status', TRUE)));
        $before = (int) $this->input->get('before_id', TRUE);
        $limit = (int) $this->input->get('limit', TRUE);
        $limit = $limit > 0 ? min(50, $limit) : 20;
        $this->db->where('provider_account_id', (int) $key['account_id']);
        if ($status !== '') $this->db->where('status', $status);
        if ($before > 0) $this->db->where('order_id <', $before);
        $rows = $this->db->order_by('order_id', 'DESC')->limit($limit + 1)->get('sek_order')->result_array();
        $has_more = count($rows) > $limit;
        if ($has_more) $rows = array_slice($rows, 0, $limit);
        $this->load->model('sek_order_model');
        $ids = array_map(function ($r) { return (int) $r['order_id']; }, $rows);
        $items_map = $ids ? $this->sek_order_model->items_for($ids) : array();
        $data = array();
        foreach ($rows as $row) {
            $id = (int) $row['order_id'];
            $items = array();
            foreach (isset($items_map[$id]) ? $items_map[$id] : array() as $it) {
                $items[] = array(
                    'name' => (string) $it['name'],
                    'price' => (float) $it['price'],
                    'quantity' => (int) $it['quantity'],
                    'subtotal' => (float) $it['subtotal'],
                );
            }
            $data[] = array(
                'order_id' => $id,
                'code' => (string) $row['code'],
                'type' => (string) $row['type'],
                'status' => (string) $row['status'],
                'payment_method' => (string) $row['payment_method'],
                'payment_status' => (string) $row['payment_status'],
                'total' => (float) $row['total'],
                'currency' => (string) $row['currency'],
                'notes' => $row['notes'],
                'items' => $items,
                'created_at' => $this->utc($row['created_at']),
                'updated_at' => $this->utc($row['updated_at']),
            );
        }
        $this->api_response->ok(array('data' => $data, 'has_more' => $has_more));
    }

    /** GET /partner/events */
    public function events()
    {
        $key = $this->partner_key(array('read'));
        if ($key === NULL) return;
        $rows = $this->db->where('account_id', (int) $key['account_id'])
            ->order_by('start_at', 'DESC')->limit(100)->get('sek_event')->result_array();
        $data = array();
        foreach ($rows as $row) {
            $data[] = array(
                'event_id' => (int) $row['event_id'],
                'title' => (string) $row['title'],
                'description' => $row['description'],
                'location_name' => $row['location_name'],
                'start_at' => $this->utc($row['start_at']),
                'end_at' => $row['end_at'] !== NULL ? $this->utc($row['end_at']) : NULL,
                'capacity' => $row['capacity'] !== NULL ? (int) $row['capacity'] : NULL,
                'price' => (float) $row['price'],
                'currency' => (string) $row['currency_code'],
                'status' => (string) $row['status'],
                'registered_count' => $this->registered_count((int) $row['event_id']),
                'checked_in_count' => $this->checked_in_count((int) $row['event_id']),
                'created_at' => $this->utc($row['created_at']),
            );
        }
        $this->api_response->ok(array('data' => $data));
    }

    /** GET /partner/events/{id}/attendees */
    public function attendees($event_id = 0)
    {
        $key = $this->partner_key(array('read'));
        if ($key === NULL) return;
        $event = $this->owned_event((int) $event_id, (int) $key['account_id']);
        if ($event === NULL) return;
        $rows = $this->db->select('t.*, u.display_name AS user_name')
            ->from('sek_event_ticket t')
            ->join('sek_user u', 'u.user_id = t.user_id', 'left')
            ->where('t.event_id', (int) $event_id)
            ->order_by('t.ticket_id', 'ASC')->limit(500)->get()->result_array();
        $data = array();
        $checked_in = 0;
        foreach ($rows as $row) {
            if ($row['checked_in_at'] !== NULL) $checked_in += (int) $row['quantity'];
            $data[] = $this->ticket_payload($row);
        }
        $this->api_response->ok(array(
            'data' => $data,
            'summary' => array(
                'tickets' => count($data),
                'registered' => $this->registered_count((int) $event_id),
                'checked_in' => $checked_in,
            ),
        ));
    }

    /** POST /partner/events/{id}/check-in — requires write scope. */
    public function check_in($event_id = 0)
    {
        if (!$this->require_method('POST')) return;
        $key = $this->partner_key(array('write'));
        if ($key === NULL) return;
        $event = $this->owned_event((int) $event_id, (int) $key['account_id']);
        if ($event === NULL) return;
        $body = $this->body();
        if ($body === NULL) return;
        $ticket = $this->find_ticket((int) $event_id, $body);
        if ($ticket === NULL) return;
        if ((string) $ticket['status'] !== 'registered') {
            $this->api_response->error('unprocessable', 'Tiket tidak aktif.', 422);
            return;
        }
        if ($ticket['checked_in_at'] !== NULL) {
            $this->api_response->error('conflict', 'Tiket sudah check-in.', 409);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->where('ticket_id', (int) $ticket['ticket_id'])->update('sek_event_ticket', array(
            'checked_in_at' => $now,
            'checked_in_by' => (int) $key['created_by_user_id'],
        ));
        $fresh = $this->db->select('t.*, u.display_name AS user_name')
            ->from('sek_event_ticket t')
            ->join('sek_user u', 'u.user_id = t.user_id', 'left')
            ->where('t.ticket_id', (int) $ticket['ticket_id'])->limit(1)->get()->row_array();
        $this->api_response->ok(array('ticket' => $this->ticket_payload($fresh)));
    }

    /** POST /partner/events/{id}/check-in/undo — requires write scope. */
    public function undo_check_in($event_id = 0)
    {
        if (!$this->require_method('POST')) return;
        $key = $this->partner_key(array('write'));
        if ($key === NULL) return;
        $event = $this->owned_event((int) $event_id, (int) $key['account_id']);
        if ($event === NULL) return;
        $body = $this->body();
        if ($body === NULL) return;
        $ticket = $this->find_ticket((int) $event_id, $body);
        if ($ticket === NULL) return;
        $this->db->where('ticket_id', (int) $ticket['ticket_id'])->update('sek_event_ticket', array(
            'checked_in_at' => NULL,
            'checked_in_by' => NULL,
        ));
        $fresh = $this->db->select('t.*, u.display_name AS user_name')
            ->from('sek_event_ticket t')
            ->join('sek_user u', 'u.user_id = t.user_id', 'left')
            ->where('t.ticket_id', (int) $ticket['ticket_id'])->limit(1)->get()->row_array();
        $this->api_response->ok(array('ticket' => $this->ticket_payload($fresh)));
    }

    private function partner_key($required_scopes = array())
    {
        $raw = trim((string) $this->input->get_request_header('X-Api-Key', TRUE));
        if ($raw === '') {
            $auth = trim((string) $this->input->get_request_header('Authorization', TRUE));
            if (preg_match('/^Bearer\s+(sk_live_[A-Za-z0-9]+)$/i', $auth, $m)) {
                $raw = $m[1];
            }
        }
        if ($raw === '' || strpos($raw, 'sk_live_') !== 0) {
            $this->api_response->error('unauthenticated', 'API key diperlukan.', 401);
            return NULL;
        }
        $row = $this->db->where('key_hash', hash('sha256', $raw))->limit(1)->get('sek_api_key')->row_array();
        if (!is_array($row) || (int) $row['active'] !== 1 || $row['revoked_at'] !== NULL) {
            $this->api_response->error('unauthenticated', 'API key tidak valid atau sudah dicabut.', 401);
            return NULL;
        }
        foreach ($required_scopes as $scope) {
            if (!in_array($scope, $this->scopes($row), TRUE)) {
                $this->api_response->error('forbidden', 'Scope API key tidak mencukupi.', 403);
                return NULL;
            }
        }
        $this->db->where('key_id', (int) $row['key_id'])
            ->update('sek_api_key', array('last_used_at' => gmdate('Y-m-d H:i:s')));
        return $row;
    }

    private function scopes($row)
    {
        return array_values(array_filter(explode(',', (string) $row['scopes'])));
    }

    private function owned_event($event_id, $account_id)
    {
        $event = $this->db->where('event_id', (int) $event_id)
            ->where('account_id', (int) $account_id)->limit(1)->get('sek_event')->row_array();
        if (!is_array($event)) {
            $this->api_response->error('not_found', 'Event tidak ditemukan.', 404);
            return NULL;
        }
        return $event;
    }

    private function find_ticket($event_id, $body)
    {
        $ticket_id = isset($body['ticket_id']) ? (int) $body['ticket_id'] : 0;
        $code = strtoupper(trim((string) ($body['code'] ?? '')));
        if ($ticket_id <= 0 && $code === '') {
            $this->api_response->error('validation_error', 'Kode tiket atau ticket_id wajib diisi.', 422);
            return NULL;
        }
        $builder = $this->db->where('event_id', (int) $event_id);
        if ($ticket_id > 0) {
            $builder->where('ticket_id', $ticket_id);
        } else {
            $builder->where('code', $code);
        }
        $ticket = $builder->limit(1)->get('sek_event_ticket')->row_array();
        if (!is_array($ticket)) {
            $this->api_response->error('not_found', 'Tiket tidak ditemukan.', 404);
            return NULL;
        }
        return $ticket;
    }

    private function ticket_payload($row)
    {
        return array(
            'ticket_id' => (int) $row['ticket_id'],
            'event_id' => (int) $row['event_id'],
            'user_id' => (int) $row['user_id'],
            'display_name' => isset($row['user_name']) ? (string) $row['user_name'] : NULL,
            'code' => (string) $row['code'],
            'quantity' => (int) $row['quantity'],
            'total' => (float) $row['total'],
            'status' => (string) $row['status'],
            'created_at' => $this->utc($row['created_at']),
            'checked_in_at' => $row['checked_in_at'] !== NULL ? $this->utc($row['checked_in_at']) : NULL,
            'checked_in_by' => $row['checked_in_by'] !== NULL ? (int) $row['checked_in_by'] : NULL,
        );
    }

    private function registered_count($event_id)
    {
        $r = $this->db->select('COALESCE(SUM(quantity),0) AS total', FALSE)
            ->where('event_id', (int) $event_id)->where('status', 'registered')
            ->get('sek_event_ticket')->row_array();
        return is_array($r) ? (int) $r['total'] : 0;
    }

    private function checked_in_count($event_id)
    {
        $r = $this->db->select('COALESCE(SUM(quantity),0) AS total', FALSE)
            ->where('event_id', (int) $event_id)->where('status', 'registered')
            ->where('checked_in_at IS NOT NULL', NULL, FALSE)
            ->get('sek_event_ticket')->row_array();
        return is_array($r) ? (int) $r['total'] : 0;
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

    private function key_payload($row)
    {
        return array(
            'key_id' => (int) $row['key_id'],
            'account_id' => (int) $row['account_id'],
            'name' => (string) $row['name'],
            'key_prefix' => (string) $row['key_prefix'],
            'scopes' => $this->scopes($row),
            'active' => (int) $row['active'] === 1,
            'last_used_at' => $row['last_used_at'] !== NULL ? $this->utc($row['last_used_at']) : NULL,
            'created_at' => $this->utc($row['created_at']),
            'revoked_at' => $row['revoked_at'] !== NULL ? $this->utc($row['revoked_at']) : NULL,
        );
    }
}
