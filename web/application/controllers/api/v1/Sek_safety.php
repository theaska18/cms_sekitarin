<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Emergency contacts, SOS alerts, and shareable live trip status links. */
class Sek_safety extends Sek_api_base
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('sek_order_model');
    }

    /** GET/POST /safety/contacts and DELETE /safety/contacts/{id}. */
    public function contacts($contact_id = 0)
    {
        if (!$this->require_auth()) {
            return;
        }
        $method = strtoupper((string) $this->input->method(TRUE));
        $user_id = (int) $this->api_auth->user_id();
        if ($method === 'GET') {
            $this->api_response->ok(array('data' => $this->contact_rows($user_id)));
            return;
        }
        if ($method === 'DELETE') {
            $this->db->where('contact_id', (int) $contact_id)
                ->where('user_id', $user_id)
                ->delete('sek_emergency_contact');
            $this->api_response->ok(array('deleted' => $this->db->affected_rows() > 0));
            return;
        }
        if ($method !== 'POST') {
            $this->api_response->error('method_not_allowed', 'Metode tidak didukung.', 405);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $count = $this->db->where('user_id', $user_id)->count_all_results('sek_emergency_contact');
        if ($count >= 5) {
            $this->api_response->error('validation_error', 'Maksimal 5 kontak darurat.', 422);
            return;
        }
        $name = trim((string) ($body['name'] ?? ''));
        $phone = preg_replace('/[^0-9+]/', '', (string) ($body['phone'] ?? ''));
        $relation = trim((string) ($body['relation'] ?? ''));
        if (mb_strlen($name) < 1 || mb_strlen($name) > 80) {
            $this->api_response->error('validation_error', 'Nama kontak wajib diisi.', 422);
            return;
        }
        if (!preg_match('/^\+?[0-9]{6,20}$/', $phone)) {
            $this->api_response->error('validation_error', 'Nomor telepon tidak valid.', 422);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_emergency_contact', array(
            'user_id' => $user_id,
            'name' => mb_substr($name, 0, 120),
            'phone' => $phone,
            'relation' => $relation !== '' ? mb_substr($relation, 0, 60) : NULL,
            'created_at' => $now,
        ));
        $id = (int) $this->db->insert_id();
        $row = $this->db->where('contact_id', $id)->get('sek_emergency_contact')->row_array();
        $this->api_response->json(array('contact' => $this->contact_payload($row)), 201);
    }

    /** POST /safety/sos — record an emergency alert with optional location. */
    public function sos()
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        $order_id = isset($body['order_id']) && (int) $body['order_id'] > 0 ? (int) $body['order_id'] : NULL;
        if ($order_id !== NULL && !$this->user_in_order($order_id, $user_id)) {
            $this->api_response->error('forbidden', 'Order tidak ditemukan.', 403);
            return;
        }
        $lat = isset($body['lat']) && is_numeric($body['lat']) ? (float) $body['lat'] : NULL;
        $lng = isset($body['lng']) && is_numeric($body['lng']) ? (float) $body['lng'] : NULL;
        $note = isset($body['note']) ? mb_substr(trim((string) $body['note']), 0, 300) : NULL;
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_safety_alert', array(
            'user_id' => $user_id,
            'order_id' => $order_id,
            'kind' => 'sos',
            'lat' => $lat,
            'lng' => $lng,
            'note' => $note !== '' ? $note : NULL,
            'status' => 'active',
            'created_at' => $now,
        ));
        $alert_id = (int) $this->db->insert_id();
        try {
            $this->sek_notifier->notify_user(
                $user_id,
                'safety_alert',
                'Sinyal darurat terkirim',
                'Kontak darurat dan tim ByDerr akan segera dihubungi.',
                array('alert_id' => $alert_id)
            );
        } catch (Exception $e) {
        }
        $this->api_response->json(array(
            'alert' => array(
                'alert_id' => $alert_id,
                'order_id' => $order_id,
                'lat' => $lat,
                'lng' => $lng,
                'created_at' => $this->utc($now),
            ),
            'contacts' => $this->contact_rows($user_id),
            'map_url' => ($lat !== NULL && $lng !== NULL)
                ? 'https://www.google.com/maps?q=' . rawurlencode($lat . ',' . $lng) : NULL,
        ), 201);
    }

    /** POST /safety/trip-share — create or reuse a shareable trip status link. */
    public function trip_share()
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        $order_id = isset($body['order_id']) ? (int) $body['order_id'] : 0;
        if ($order_id <= 0 || !$this->user_in_order($order_id, $user_id)) {
            $this->api_response->error('forbidden', 'Order tidak ditemukan.', 403);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $row = $this->db->where('order_id', $order_id)
            ->where('user_id', $user_id)
            ->where('active', 1)
            ->where('expires_at >', $now)
            ->order_by('share_id', 'DESC')->limit(1)
            ->get('sek_trip_share')->row_array();
        if (!is_array($row)) {
            $token = bin2hex(random_bytes(16));
            $this->db->insert('sek_trip_share', array(
                'user_id' => $user_id,
                'order_id' => $order_id,
                'token' => $token,
                'active' => 1,
                'created_at' => $now,
                'expires_at' => gmdate('Y-m-d H:i:s', time() + 12 * 3600),
            ));
            $row = $this->db->where('token', $token)->get('sek_trip_share')->row_array();
        }
        $base = rtrim((string) config_item('base_url'), '/');
        if ($base === '' || strpos($base, 'localhost') !== FALSE) {
            $base = 'https://byderr.com';
        }
        $this->api_response->ok(array(
            'token' => (string) $row['token'],
            'url' => $base . '/trip/' . $row['token'],
            'expires_at' => $this->utc($row['expires_at']),
        ));
    }

    /** POST /safety/trip-share/{token}/location — owner updates shared position. */
    public function trip_location($token = '')
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $row = $this->db->where('token', (string) $token)->limit(1)
            ->get('sek_trip_share')->row_array();
        if (!is_array($row) || (int) $row['user_id'] !== (int) $this->api_auth->user_id()) {
            $this->api_response->error('not_found', 'Tautan perjalanan tidak ditemukan.', 404);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $lat = isset($body['lat']) && is_numeric($body['lat']) ? (float) $body['lat'] : NULL;
        $lng = isset($body['lng']) && is_numeric($body['lng']) ? (float) $body['lng'] : NULL;
        if ($lat === NULL || $lng === NULL) {
            $this->api_response->error('validation_error', 'lat/lng tidak valid.', 422);
            return;
        }
        $this->db->where('share_id', (int) $row['share_id'])->update('sek_trip_share', array(
            'last_lat' => $lat,
            'last_lng' => $lng,
            'last_seen_at' => gmdate('Y-m-d H:i:s'),
        ));
        $this->api_response->ok(array('status' => 'updated'));
    }

    /** GET /safety/trip/{token} — public trip status for shared links. */
    public function trip_public($token = '')
    {
        if (!$this->require_method('GET')) {
            return;
        }
        $row = $this->db->select('s.*, o.code, o.status AS order_status, o.dropoff_address AS end_label, o.updated_at AS order_updated_at, u.display_name AS owner_name')
            ->from('sek_trip_share s')
            ->join('sek_order o', 'o.order_id = s.order_id', 'left')
            ->join('sek_user u', 'u.user_id = s.user_id', 'left')
            ->where('s.token', (string) $token)->limit(1)
            ->get()->row_array();
        if (!is_array($row) || !(int) $row['active'] || strtotime((string) $row['expires_at']) < time()) {
            $this->api_response->error('not_found', 'Tautan perjalanan tidak ditemukan atau kedaluwarsa.', 404);
            return;
        }
        $this->api_response->ok(array(
            'owner_name' => (string) ($row['owner_name'] ?? ''),
            'order_code' => (string) ($row['code'] ?? ''),
            'order_status' => (string) ($row['order_status'] ?? ''),
            'destination' => (string) ($row['end_label'] ?? ''),
            'updated_at' => $this->utc($row['order_updated_at'] ?? $row['created_at']),
            'last_lat' => $row['last_lat'] !== NULL ? (float) $row['last_lat'] : NULL,
            'last_lng' => $row['last_lng'] !== NULL ? (float) $row['last_lng'] : NULL,
            'last_seen_at' => $this->utc($row['last_seen_at']),
            'expires_at' => $this->utc($row['expires_at']),
        ));
    }

    private function user_in_order($order_id, $user_id)
    {
        $order = $this->sek_order_model->find_order((int) $order_id);
        if (!is_array($order)) {
            return FALSE;
        }
        if (isset($order['customer_user_id']) && (int) $order['customer_user_id'] === (int) $user_id) {
            return TRUE;
        }
        $provider = $this->db->select('user_id')->where('account_id', (int) ($order['provider_account_id'] ?? 0))
            ->limit(1)->get('sek_account')->row_array();
        return is_array($provider) && (int) $provider['user_id'] === (int) $user_id;
    }

    private function contact_rows($user_id)
    {
        $rows = $this->db->where('user_id', (int) $user_id)
            ->order_by('contact_id', 'ASC')->get('sek_emergency_contact')->result_array();
        $data = array();
        foreach ($rows as $row) {
            $data[] = $this->contact_payload($row);
        }
        return $data;
    }

    private function contact_payload($row)
    {
        return array(
            'contact_id' => (int) $row['contact_id'],
            'name' => (string) $row['name'],
            'phone' => (string) $row['phone'],
            'relation' => isset($row['relation']) ? $row['relation'] : NULL,
        );
    }
}
