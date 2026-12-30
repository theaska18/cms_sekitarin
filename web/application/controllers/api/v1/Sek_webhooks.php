<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Per-business webhook subscriptions and delivery history. */
class Sek_webhooks extends Sek_api_base
{
    public function events()
    {
        return array('order.created', 'order.updated', 'order.completed', 'payment.paid', 'self_order.created', 'event.ticket_paid', 'test');
    }

    /** GET/POST /accounts/{id}/webhooks */
    public function index($account_id = 0)
    {
        if (!$this->require_auth()) return;
        $account = $this->manager_account((int) $account_id);
        if ($account === NULL) return;
        $method = strtoupper((string) $this->input->method(TRUE));
        if ($method === 'GET') {
            $rows = $this->db->where('account_id', (int) $account_id)
                ->order_by('webhook_id', 'DESC')->get('sek_webhook')->result_array();
            $data = array();
            foreach ($rows as $row) $data[] = $this->payload($row);
            $this->api_response->ok(array('data' => $data, 'available_events' => $this->events()));
            return;
        }
        if ($method !== 'POST') {
            $this->api_response->error('method_not_allowed', 'Metode tidak didukung.', 405);
            return;
        }
        $body = $this->body();
        if ($body === NULL) return;
        $url = trim((string) ($body['url'] ?? ''));
        if (strlen($url) > 500 || !filter_var($url, FILTER_VALIDATE_URL)
            || !preg_match('#^https?://#i', $url)) {
            $this->api_response->error('validation_error', 'URL webhook tidak valid (http/https).', 422);
            return;
        }
        // Block obvious localhost / private network targets (SSRF guard).
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if ($host === 'localhost' || filter_var($host, FILTER_VALIDATE_IP)
            && !filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            $this->api_response->error('validation_error', 'Host webhook tidak diizinkan.', 422);
            return;
        }
        $requested = isset($body['events']) && is_array($body['events']) ? $body['events'] : array();
        $events = array_values(array_intersect($this->events(), array_map('strval', $requested)));
        if (!$events) $events = $this->events();
        $events = array_values(array_diff($events, array('test')));
        if (!$events) $events = array('order.created');
        $secret = 'whsec_' . bin2hex(random_bytes(20));
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_webhook', array(
            'account_id' => (int) $account_id,
            'url' => $url,
            'secret' => $secret,
            'events' => implode(',', $events),
            'active' => isset($body['active']) && !$body['active'] ? 0 : 1,
            'created_by_user_id' => (int) $this->api_auth->user_id(),
            'created_at' => $now,
            'updated_at' => $now,
        ));
        $row = $this->db->where('webhook_id', (int) $this->db->insert_id())->get('sek_webhook')->row_array();
        $this->api_response->json(array('webhook' => $this->payload($row)), 201);
    }

    /** DELETE /webhooks/{id} */
    public function show($webhook_id = 0)
    {
        if (!$this->require_auth()) return;
        $row = $this->db->where('webhook_id', (int) $webhook_id)->limit(1)->get('sek_webhook')->row_array();
        if (!is_array($row)) {
            $this->api_response->error('not_found', 'Webhook tidak ditemukan.', 404);
            return;
        }
        if ($this->manager_account((int) $row['account_id']) === NULL) return;
        $method = strtoupper((string) $this->input->method(TRUE));
        if ($method === 'DELETE') {
            $this->db->where('webhook_id', (int) $webhook_id)->delete('sek_webhook');
            $this->db->where('webhook_id', (int) $webhook_id)->delete('sek_webhook_delivery');
            $this->api_response->ok(array('deleted' => TRUE));
            return;
        }
        if ($method === 'POST') {
            $body = $this->body();
            if ($body === NULL) return;
            $active = isset($body['active']) ? (!empty($body['active']) ? 1 : 0) : (int) $row['active'];
            $this->db->where('webhook_id', (int) $webhook_id)->update('sek_webhook', array(
                'active' => $active,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ));
            $fresh = $this->db->where('webhook_id', (int) $webhook_id)->get('sek_webhook')->row_array();
            $this->api_response->ok(array('webhook' => $this->payload($fresh)));
            return;
        }
        $deliveries = $this->db->where('webhook_id', (int) $webhook_id)
            ->order_by('delivery_id', 'DESC')->limit(50)->get('sek_webhook_delivery')->result_array();
        $data = array();
        foreach ($deliveries as $d) {
            $data[] = array(
                'delivery_id' => (int) $d['delivery_id'],
                'event' => (string) $d['event'],
                'status' => (string) $d['status'],
                'attempts' => (int) $d['attempts'],
                'response_code' => $d['response_code'] !== NULL ? (int) $d['response_code'] : NULL,
                'created_at' => $this->utc($d['created_at']),
                'delivered_at' => $d['delivered_at'] !== NULL ? $this->utc($d['delivered_at']) : NULL,
            );
        }
        $this->api_response->ok(array('webhook' => $this->payload($row), 'deliveries' => $data));
    }

    /** POST /webhooks/{id}/rotate-secret — generate a new signing secret. */
    public function rotate_secret($webhook_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $row = $this->db->where('webhook_id', (int) $webhook_id)->limit(1)->get('sek_webhook')->row_array();
        if (!is_array($row)) {
            $this->api_response->error('not_found', 'Webhook tidak ditemukan.', 404);
            return;
        }
        if ($this->manager_account((int) $row['account_id']) === NULL) return;
        $secret = 'whsec_' . bin2hex(random_bytes(20));
        $this->db->where('webhook_id', (int) $webhook_id)->update('sek_webhook', array(
            'secret' => $secret,
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ));
        $fresh = $this->db->where('webhook_id', (int) $webhook_id)->get('sek_webhook')->row_array();
        $this->api_response->ok(array('webhook' => $this->payload($fresh)));
    }

    /** POST /webhooks/{id}/deliveries/{delivery_id}/redeliver — queue a copy of a delivery. */
    public function redeliver($webhook_id = 0, $delivery_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $row = $this->db->where('webhook_id', (int) $webhook_id)->limit(1)->get('sek_webhook')->row_array();
        if (!is_array($row)) {
            $this->api_response->error('not_found', 'Webhook tidak ditemukan.', 404);
            return;
        }
        if ($this->manager_account((int) $row['account_id']) === NULL) return;
        $delivery = $this->db->where('delivery_id', (int) $delivery_id)
            ->where('webhook_id', (int) $webhook_id)->limit(1)->get('sek_webhook_delivery')->row_array();
        if (!is_array($delivery)) {
            $this->api_response->error('not_found', 'Delivery tidak ditemukan.', 404);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_webhook_delivery', array(
            'webhook_id' => (int) $webhook_id,
            'event' => (string) $delivery['event'],
            'payload' => (string) $delivery['payload'],
            'status' => 'pending',
            'attempts' => 0,
            'next_attempt_at' => $now,
            'created_at' => $now,
        ));
        $new_id = (int) $this->db->insert_id();
        $this->api_response->json(array('queued' => TRUE, 'delivery_id' => $new_id), 201);
    }

    /** POST /webhooks/{id}/test — queue a test delivery. */
    public function test($webhook_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $row = $this->db->where('webhook_id', (int) $webhook_id)->limit(1)->get('sek_webhook')->row_array();
        if (!is_array($row)) {
            $this->api_response->error('not_found', 'Webhook tidak ditemukan.', 404);
            return;
        }
        if ($this->manager_account((int) $row['account_id']) === NULL) return;
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_webhook_delivery', array(
            'webhook_id' => (int) $webhook_id,
            'event' => 'test',
            'payload' => json_encode(array(
                'id' => 'evt_' . bin2hex(random_bytes(8)),
                'event' => 'test',
                'account_id' => (int) $row['account_id'],
                'data' => array('message' => 'Webhook ByDerr berfungsi.'),
                'created_at' => $this->utc($now),
            ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'status' => 'pending',
            'attempts' => 0,
            'next_attempt_at' => $now,
            'created_at' => $now,
        ));
        $this->api_response->json(array('queued' => TRUE), 201);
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
            'webhook_id' => (int) $row['webhook_id'],
            'account_id' => (int) $row['account_id'],
            'url' => (string) $row['url'],
            'secret' => (string) $row['secret'],
            'events' => array_values(array_filter(explode(',', (string) $row['events']))),
            'active' => (int) $row['active'] === 1,
            'created_at' => $this->utc($row['created_at']),
        );
    }
}
