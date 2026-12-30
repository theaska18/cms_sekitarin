<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Chat-based orders: requester -> driver account, price negotiation. */
class Sek_chat_orders extends Sek_api_base
{
    private $active_statuses = array('mengirim', 'terkirim', 'ditawar', 'disetujui', 'batal_diminta');

    /** AI initial price estimate for the order review step. */
    public function estimate()
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        if (!$this->api_auth->rate_limit('chat_order_price|' . $this->api_auth->user_id(), 60, 3600, 60)) {
            $this->api_response->error('rate_limited', 'Terlalu banyak permintaan harga. Coba lagi nanti.', 429);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $driver_id = (int) ($body['driver_account_id'] ?? 0);
        // Broadcast orders have no target driver; the estimate still works
        // using a generic vehicle and the requester's currency.
        $driver = $driver_id > 0 ? $this->sek_account_model->find($driver_id) : NULL;
        if ($driver_id > 0 && (!is_array($driver)
            || (string) $driver['status'] !== 'active'
            || !$this->is_driver_type((string) $driver['type_code']))) {
            $this->api_response->error('validation_error', 'Akun driver tidak valid.', 422);
            return;
        }
        $start_lat = $body['start_lat'] ?? NULL;
        $start_lng = $body['start_lng'] ?? NULL;
        $end_lat = $body['end_lat'] ?? NULL;
        $end_lng = $body['end_lng'] ?? NULL;
        if (!$this->valid_lat($start_lat) || !$this->valid_lng($start_lng)
            || !$this->valid_lat($end_lat) || !$this->valid_lng($end_lng)) {
            $this->api_response->error('validation_error', 'Titik awal/tujuan tidak valid.', 422);
            return;
        }
        // Distance and duration are always computed on the server; values from
        // the app could be forged to lower the price.
        $this->load->model('sek_route_model');
        $route = $this->sek_route_model->estimate($start_lat, $start_lng, $end_lat, $end_lng);
        $distance_m = (int) $route['distance_m'];
        $duration_s = (int) $route['duration_s'];
        $this->load->model('sek_ai_model');
        $estimate = $this->sek_ai_model->estimate_price(array(
            'start_lat' => $start_lat,
            'start_lng' => $start_lng,
            'end_lat' => $end_lat,
            'end_lng' => $end_lng,
            'distance_m' => $distance_m,
            'duration_s' => $duration_s,
            'vehicle' => is_array($driver)
                ? (strpos((string) $driver['type_code'], 'mobil') !== FALSE
                    ? 'mobil'
                    : ((string) $driver['type_code'] === 'courier' ? 'kurir' : 'motor'))
                : (in_array(strtolower((string) ($body['vehicle'] ?? 'motor')), array('motor', 'mobil', 'kurir'), TRUE)
                    ? strtolower((string) $body['vehicle'])
                    : 'motor'),
            'currency' => is_array($driver)
                ? (string) ($driver['currency_code'] ?? 'IDR')
                : 'IDR',
        ));
        $this->api_response->ok(array('estimate' => $estimate));
    }

    private function haversine_m($lat1, $lng1, $lat2, $lng2)
    {
        $r = 6371000.0;
        $d_lat = deg2rad($lat2 - $lat1);
        $d_lng = deg2rad($lng2 - $lng1);
        $a = sin($d_lat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($d_lng / 2) ** 2;
        return 2 * $r * asin(min(1, sqrt($a)));
    }

    public function index($conversation_id = 0)
    {
        if (!$this->require_method(array('GET', 'POST'))) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $account = $this->account_context(TRUE);
        if ($account === NULL) {
            return;
        }
        $conversation_id = (int) $conversation_id;
        if (!$this->sek_chat_model->membership($conversation_id, $this->api_auth->user_id())) {
            $this->api_response->error('not_found', 'Percakapan tidak ditemukan.', 404);
            return;
        }
        $this->expire_stale(array(
            'where' => 'conversation_id = ?',
            'params' => array($conversation_id),
        ));
        if (strtoupper((string) $this->input->method(TRUE)) === 'POST') {
            $this->create_order($conversation_id, $account);
            return;
        }
        if ((int) $this->input->get('all', TRUE) === 1) {
            $rows = $this->db->where('conversation_id', $conversation_id)
                ->order_by('order_id', 'DESC')->limit(20)
                ->get('sek_chat_order')->result_array();
            $history = array();
            foreach ($rows as $row) {
                $history[] = $this->payload($row);
            }
            $this->api_response->ok(array('data' => $history, 'order' => NULL));
            return;
        }
        $row = $this->db->where('conversation_id', $conversation_id)
            ->order_by('order_id', 'DESC')->limit(1)
            ->get('sek_chat_order')->row_array();
        $this->api_response->ok(array(
            'order' => is_array($row) ? $this->payload($row) : NULL,
        ));
    }

    public function show($order_id = 0)
    {
        if (!$this->require_method('GET') || !$this->require_auth()) {
            return;
        }
        $order = $this->find_visible((int) $order_id);
        if ($order === NULL) {
            return;
        }
        $this->api_response->ok(array('order' => $this->payload($order)));
    }

    /** Order history for the signed-in user (driver or requester). */
    public function mine()
    {
        if (!$this->require_method('GET') || !$this->require_auth()) {
            return;
        }
        $role = strtolower(trim((string) $this->input->get('role', TRUE)));
        $limit = (int) $this->input->get('limit', TRUE);
        if ($limit <= 0) {
            $limit = 50;
        }
        $limit = min(100, $limit);
        $before = (int) $this->input->get('before_id', TRUE);
        $params = array();
        $conditions = array();
        if ($role === 'requester') {
            $conditions[] = 'o.requester_user_id = ?';
            $params[] = (int) $this->api_auth->user_id();
        } else {
            $ids = array();
            foreach ($this->sek_account_model->list_for_user($this->api_auth->user_id()) as $account) {
                $ids[] = (int) $account['account_id'];
            }
            if (!$ids) {
                $this->api_response->ok(array('data' => array(), 'has_more' => FALSE));
                return;
            }
            $conditions[] = 'o.driver_account_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
            $params = $ids;
        }
        if ($before > 0) {
            $conditions[] = 'o.order_id < ?';
            $params[] = $before;
        }
        $where = 'WHERE ' . implode(' AND ', $conditions);
        if ($role === 'requester') {
            $this->expire_stale(array(
                'where' => 'requester_user_id = ?',
                'params' => array((int) $this->api_auth->user_id()),
            ));
        } else {
            $this->expire_stale(array(
                'where' => 'driver_account_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')',
                'params' => $ids,
            ));
        }
        $sql = 'SELECT o.*, ra.display_name AS requester_name, ra.handle AS requester_handle, '
            . 'ra.avatar_media_id AS requester_avatar_media_id, ra.type_code AS requester_type, '
            . 'ra.is_active AS requester_active, ra.is_online AS requester_online, '
            . 'ru.identity_status AS requester_identity_status, '
            . 'da.display_name AS driver_name, da.handle AS driver_handle, da.type_code AS driver_type, '
            . 'da.avatar_media_id AS driver_avatar_media_id, da.is_active AS driver_active, '
            . 'da.is_online AS driver_online, da.verified_at AS driver_verified_at, '
            . 'da.business_verify_status AS driver_business_verify_status, '
            . 'du.identity_status AS driver_identity_status, '
            . '(SELECT sp.channel FROM sek_payment sp WHERE sp.order_id = o.order_id ORDER BY sp.payment_id DESC LIMIT 1) AS payment_channel, '
            . '(SELECT sp.status FROM sek_payment sp WHERE sp.order_id = o.order_id ORDER BY sp.payment_id DESC LIMIT 1) AS payment_record_status '
            . 'FROM sek_chat_order o '
            . 'LEFT JOIN sek_account ra ON ra.account_id = o.requester_account_id '
            . 'LEFT JOIN sek_account da ON da.account_id = o.driver_account_id '
            . 'LEFT JOIN sek_user du ON du.user_id = da.user_id '
            . 'LEFT JOIN sek_user ru ON ru.user_id = ra.user_id '
            . $where . ' ORDER BY o.order_id DESC LIMIT ' . (int) ($limit + 1);
        $rows = $this->db->query($sql, $params)->result_array();
        $has_more = count($rows) > $limit;
        if ($has_more) {
            $rows = array_slice($rows, 0, $limit);
        }
        $data = array();
        foreach ($rows as $row) {
            $payload = $this->payload($row);
            $payload['requester_name'] = (string) ($row['requester_name'] ?? '');
            $payload['requester_handle'] = $row['requester_handle'] ?? NULL;
            $payload['driver_name'] = (string) ($row['driver_name'] ?? '');
            $payload['driver_handle'] = $row['driver_handle'] ?? NULL;
            $payload['requester_avatar_media_id'] =
                isset($row['requester_avatar_media_id']) && $row['requester_avatar_media_id'] !== NULL
                    ? (int) $row['requester_avatar_media_id'] : NULL;
            $payload['requester_type'] = (string) ($row['requester_type'] ?? '');
            $payload['requester_active'] = !empty($row['requester_active']);
            $payload['requester_online'] = !empty($row['requester_online']);
            $payload['requester_verified'] = (isset($row['requester_identity_status'])
                && (string) $row['requester_identity_status'] === 'verified');
            $payload['driver_type'] = (string) ($row['driver_type'] ?? '');
            $payload['driver_avatar_media_id'] =
                isset($row['driver_avatar_media_id']) && $row['driver_avatar_media_id'] !== NULL
                    ? (int) $row['driver_avatar_media_id'] : NULL;
            $payload['driver_active'] = !empty($row['driver_active']);
            $payload['driver_online'] = !empty($row['driver_online']);
            $payload['driver_verified'] = $this->account_verified(array(
                'type_code' => (string) ($row['driver_type'] ?? ''),
                'verified_at' => $row['driver_verified_at'] ?? NULL,
                'identity_status' => $row['driver_identity_status'] ?? NULL,
                'business_verify_status' => $row['driver_business_verify_status'] ?? NULL,
            ));
            $data[] = $payload;
        }
        $this->api_response->ok(array(
            'data' => $data,
            'has_more' => $has_more,
            'role' => $role,
        ));
    }

    private function create_order($conversation_id, $account)
    {
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        if ($this->order_risk_blocked((int) $this->api_auth->user_id())) {
            return;
        }
        $driver_id = (int) ($body['driver_account_id'] ?? 0);
        $driver = $this->sek_account_model->find($driver_id);
        if (!is_array($driver) || (string) $driver['status'] !== 'active'
            || !$this->is_driver_type((string) $driver['type_code'])) {
            $this->api_response->error('validation_error', 'Akun driver tidak valid.', 422);
            return;
        }
        $driver_member = $this->sek_chat_model->membership(
            $conversation_id,
            (int) $driver['user_id'],
            FALSE
        );
        if (!is_array($driver_member)) {
            $this->api_response->error('validation_error', 'Driver bukan anggota percakapan ini.', 422);
            return;
        }
        // A direct chat hidden/deleted by the driver must come back when an
        // order arrives, matching the incoming-message revive behaviour.
        if (!empty($driver_member['left_at'])) {
            $conversation_row = $this->sek_chat_model->find($conversation_id);
            if (!is_array($conversation_row)
                || (string) $conversation_row['type'] !== 'direct') {
                $this->api_response->error('validation_error', 'Driver bukan anggota percakapan ini.', 422);
                return;
            }
            $revived = $this->sek_chat_model->left_member_ids($conversation_id);
            $this->sek_chat_model->reactivate_direct_members($conversation_id);
            foreach ((array) $revived as $revived_user_id) {
                $this->sek_realtime->publish_user(
                    (int) $revived_user_id,
                    'conversation.revived',
                    array('conversation_id' => (int) $conversation_id)
                );
            }
        }
        $start_lat = $body['start_lat'] ?? NULL;
        $start_lng = $body['start_lng'] ?? NULL;
        $end_lat = $body['end_lat'] ?? NULL;
        $end_lng = $body['end_lng'] ?? NULL;
        if (!$this->valid_lat($start_lat) || !$this->valid_lng($start_lng)
            || !$this->valid_lat($end_lat) || !$this->valid_lng($end_lng)) {
            $this->api_response->error('validation_error', 'Titik awal/tujuan tidak valid.', 422);
            return;
        }
        $busy = $this->db->where('driver_account_id', $driver_id)
            ->where_in('status', $this->active_statuses)
            ->count_all_results('sek_chat_order');
        if ($busy > 0) {
            $this->api_response->error('driver_busy', 'Driver sedang menangani order aktif.', 409);
            return;
        }
        $price = isset($body['requester_price']) && $body['requester_price'] !== NULL
            && $body['requester_price'] !== '' ? (float) $body['requester_price'] : NULL;
        if ($price !== NULL && $price < 0) {
            $this->api_response->error('validation_error', 'Harga tidak valid.', 422);
            return;
        }
        // Orders always belong to the user's personal account, even when a
        // business account is selected in the app.
        $requester_account_id = (int) $account['account_id'];
        $personal_id = $this->sek_account_model->primary_account((int) $this->api_auth->user_id());
        if ($personal_id !== NULL) {
            $personal = $this->sek_account_model->find($personal_id);
            if (is_array($personal) && (string) $personal['type_code'] === 'personal') {
                $requester_account_id = $personal_id;
            }
        }
        $start_mode = (($body['start_mode'] ?? '') === 'current') ? 'current' : 'picked';
        $this->load->model('sek_route_model');
        if ($start_mode === 'current') {
            // Personal accounts publish their position through the location
            // endpoint; business accounts through presence.
            $here = $this->sek_account_model->presence($requester_account_id);
            if (!is_array($here) || $here['lat'] === NULL) {
                $here = $this->sek_account_model->location($requester_account_id);
            }
            $updated = is_array($here) && !empty($here['updated_at'])
                ? strtotime((string) $here['updated_at'] . ' UTC') : FALSE;
            $fresh = $updated !== FALSE && (time() - $updated) <= 600;
            if ($fresh && isset($here['lat'], $here['lng'])
                && $here['lat'] !== NULL && $here['lng'] !== NULL) {
                $gap = $this->sek_route_model->haversine_m(
                    (float) $here['lat'],
                    (float) $here['lng'],
                    (float) $start_lat,
                    (float) $start_lng
                );
                if ($gap > 500) {
                    $this->api_response->error(
                        'start_point_far',
                        'Titik jemput terlalu jauh dari lokasi Anda saat ini (maksimal 500 m).',
                        422
                    );
                    return;
                }
            }
        }
        if (!empty($driver['location_block_until'])
            && (string) $driver['location_block_until'] > gmdate('Y-m-d H:i:s')) {
            $this->api_response->error('driver_blocked', 'Driver sedang diblokir sementara karena lokasi tidak valid.', 423);
            return;
        }
        $currency = strtoupper(trim((string) ($driver['currency_code'] ?? 'IDR')));
        if (!preg_match('/^[A-Z]{3}$/', $currency)) {
            $currency = 'IDR';
        }
        $route = $this->sek_route_model->estimate($start_lat, $start_lng, $end_lat, $end_lng);
        $driver_gap_m = NULL;
        $driver_here = $this->sek_account_model->presence($driver_id);
        if (!is_array($driver_here) || !isset($driver_here['lat']) || $driver_here['lat'] === NULL) {
            $driver_here = $this->sek_account_model->location($driver_id);
        }
        if (is_array($driver_here)
            && isset($driver_here['lat'], $driver_here['lng'])
            && $driver_here['lat'] !== NULL && $driver_here['lng'] !== NULL) {
            $driver_gap_m = (int) round($this->sek_route_model->haversine_m(
                (float) $driver_here['lat'],
                (float) $driver_here['lng'],
                (float) $start_lat,
                (float) $start_lng
            ));
        }
        $client_distance = max(0, (int) ($body['distance_m'] ?? 0));
        $route_mismatch = 0;
        if ($client_distance > 0 && (int) $route['distance_m'] > 0) {
            $delta = abs($client_distance - (int) $route['distance_m'])
                / (float) $route['distance_m'];
            $route_mismatch = $delta > 0.20 ? 1 : 0;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_chat_order', array(
            'code' => $this->unique_code(),
            'conversation_id' => (int) $conversation_id,
            'requester_user_id' => (int) $this->api_auth->user_id(),
            'requester_account_id' => $requester_account_id,
            'driver_account_id' => $driver_id,
            'start_label' => isset($body['start_label']) ? mb_substr(trim((string) $body['start_label']), 0, 255) : NULL,
            'start_lat' => (float) $start_lat,
            'start_lng' => (float) $start_lng,
            'start_mode' => $start_mode,
            'end_label' => isset($body['end_label']) ? mb_substr(trim((string) $body['end_label']), 0, 255) : NULL,
            'end_lat' => (float) $end_lat,
            'end_lng' => (float) $end_lng,
            'distance_m' => (int) $route['distance_m'],
            'duration_s' => (int) $route['duration_s'],
            'client_distance_m' => $client_distance > 0 ? $client_distance : NULL,
            'route_mismatch' => $route_mismatch,
            'currency_code' => $currency,
            'expires_at' => gmdate('Y-m-d H:i:s', time() + 300),
            'requester_price' => $price,
            'last_offer_by' => ($price !== NULL && (int) $price > 0) ? 'requester' : NULL,
            'status' => 'mengirim',
            'created_at' => $now,
            'updated_at' => $now,
        ));
        $order_id = (int) $this->db->insert_id();
        $order = $this->find($order_id);
        $this->db->where('order_id', $order_id)
            ->update('sek_chat_order', array('status' => 'terkirim'));
        $order = $this->find($order_id);
        $this->publish($order);
        $this->sek_notifier->notify_user(
            (int) $driver['user_id'],
            'order_request',
            'Order baru',
            $this->order_summary_text($order),
            array(
                'order_id' => $order_id,
                'conversation_id' => (int) $conversation_id,
                'driver_account_id' => $driver_id,
                'order_label' => (string) ($order['end_label'] ?: 'Tujuan'),
                'kind' => 'chat_order',
            )
        );
        $this->post_order_event($order, 'order', NULL, array(
            'distance_m' => (int) $order['distance_m'],
            'driver_distance_m' => $driver_gap_m,
        ));
        $this->api_response->json(array('order' => $this->payload($order)), 201);
    }

    public function offer($order_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $order = $this->find_visible((int) $order_id);
        if ($order === NULL) {
            return;
        }
        if (!$this->is_driver($order)) {
            $this->api_response->error('forbidden', 'Hanya driver yang dapat menawar.', 403);
            return;
        }
        if (!in_array((string) $order['status'], array('terkirim', 'ditawar'), TRUE)) {
            $this->api_response->error('unprocessable', 'Order tidak dapat ditawar sekarang.', 422);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $price = (int) ($body['price'] ?? 0);
        if ($price <= 0) {
            $this->api_response->error('validation_error', 'Harga tidak valid.', 422);
            return;
        }
        $this->update_order($order, array(
            'driver_price' => $price,
            'last_offer_by' => 'driver',
            'price_locked' => !empty($body['lock_price']) ? 1 : 0,
            'status' => 'ditawar',
        ));
        $fresh = $this->find((int) $order['order_id']);
        if (is_array($fresh)) {
            $currency = (string) ($fresh['currency_code'] ?? 'IDR');
            $distance = ((int) $fresh['distance_m']) / 1000;
            $summary = $currency . ' ' . number_format($price, 0, ',', '.')
                . ' · ' . number_format($distance, 1, ',', '.') . ' km';
            $this->sek_notifier->notify_user(
                (int) $fresh['requester_user_id'],
                'order_offer',
                'Penawaran baru dari driver',
                $summary,
                array(
                    'kind' => 'chat_order_offer',
                    'order_id' => (int) $fresh['order_id'],
                    'conversation_id' => (int) $fresh['conversation_id'],
                    'driver_account_id' => (int) $fresh['driver_account_id'],
                    'price' => (int) $price,
                    'currency' => $currency,
                )
            );
        }
        if (is_array($fresh)) {
            $this->post_order_event($fresh, 'order_action', 'offer', array(
                'amount' => $price,
                'locked' => !empty($body['lock_price']),
            ));
        }
        $this->api_response->ok(array('order' => $this->payload($fresh)));
    }

    public function counter($order_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $order = $this->find_visible((int) $order_id);
        if ($order === NULL) {
            return;
        }
        if (!$this->is_requester($order)) {
            $this->api_response->error('forbidden', 'Hanya pemesan yang dapat menawar balik.', 403);
            return;
        }
        if ((int) $order['price_locked'] === 1) {
            $this->api_response->error('unprocessable', 'Harga sudah dikunci driver.', 422);
            return;
        }
        if (!in_array((string) $order['status'], array('ditawar'), TRUE)) {
            $this->api_response->error('unprocessable', 'Order belum ditawar driver.', 422);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $price = (int) ($body['price'] ?? 0);
        if ($price <= 0) {
            $this->api_response->error('validation_error', 'Harga tidak valid.', 422);
            return;
        }
        $this->update_order($order, array(
            'requester_price' => $price,
            'last_offer_by' => 'requester',
            'status' => 'ditawar',
        ));
        $fresh = $this->find((int) $order['order_id']);
        $this->post_order_event($fresh, 'order_action', 'counter', array('amount' => $price));
        $this->api_response->ok(array('order' => $this->payload($fresh)));
    }

    public function accept($order_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $order = $this->find_visible((int) $order_id);
        if ($order === NULL) {
            return;
        }
        $driver = $this->is_driver($order);
        $requester = $this->is_requester($order);
        if (!$driver && !$requester) {
            $this->api_response->error('forbidden', 'Tidak berhak menyetujui order ini.', 403);
            return;
        }
        if ($driver) {
            $driver_account = $this->sek_account_model->find((int) $order['driver_account_id']);
            if (is_array($driver_account) && !empty($driver_account['location_block_until'])
                && (string) $driver_account['location_block_until'] > gmdate('Y-m-d H:i:s')) {
                $this->api_response->error(
                    'location_blocked',
                    'Akun ini diblokir sementara (24 jam) karena lokasi terdeteksi palsu.',
                    423
                );
                return;
            }
            if ($order['requester_price'] === NULL) {
                $this->api_response->error('unprocessable', 'Pemesan tidak menetapkan harga.', 422);
                return;
            }
        } elseif ($order['driver_price'] === NULL) {
            $this->api_response->error('unprocessable', 'Driver belum menawar.', 422);
            return;
        }
        $this->update_order($order, array(
            'status' => 'disetujui',
            'trip_phase' => 'pickup',
            'accepted_at' => gmdate('Y-m-d H:i:s'),
        ));
        $fresh = $this->find((int) $order['order_id']);
        $this->post_order_event($fresh, 'order_action', 'accept');
        $this->api_response->ok(array('order' => $this->payload($fresh)));
    }

    public function request_cancel($order_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $order = $this->find_visible((int) $order_id);
        if ($order === NULL) {
            return;
        }
        if (!$this->is_requester($order)) {
            $this->api_response->error('forbidden', 'Hanya pemesan yang dapat meminta pembatalan.', 403);
            return;
        }
        if ((string) $order['status'] !== 'disetujui') {
            $this->api_response->error('unprocessable', 'Order belum disetujui.', 422);
            return;
        }
        $this->update_order($order, array('status' => 'batal_diminta'));
        $fresh = $this->find((int) $order['order_id']);
        $this->post_order_event($fresh, 'order_action', 'request_cancel');
        $this->api_response->ok(array('order' => $this->payload($fresh)));
    }

    public function approve_cancel($order_id = 0)
    {
        $order = $this->cancel_action($order_id, TRUE);
        if ($order === NULL) return;
        $this->update_order($order, array('status' => 'dibatalkan'));
        $fresh = $this->find((int) $order['order_id']);
        $this->post_order_event($fresh, 'order_action', 'cancel', array(
            'reason' => (string) ($fresh['cancel_reason'] ?? ''),
        ));
        $this->api_response->ok(array('order' => $this->payload($fresh)));
    }

    public function reject_cancel($order_id = 0)
    {
        $order = $this->cancel_action($order_id, TRUE);
        if ($order === NULL) return;
        $this->update_order($order, array('status' => 'disetujui'));
        $fresh = $this->find((int) $order['order_id']);
        $this->post_order_event($fresh, 'order_action', 'cancel_rejected');
        $this->api_response->ok(array('order' => $this->payload($fresh)));
    }

    public function cancel($order_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $order = $this->find_visible((int) $order_id);
        if ($order === NULL) {
            return;
        }
        $driver = $this->is_driver($order);
        $requester = $this->is_requester($order);
        if (!$driver && !$requester) {
            $this->api_response->error('forbidden', 'Tidak berhak membatalkan order ini.', 403);
            return;
        }
        if ($requester && !$driver
            && in_array((string) $order['status'], array('disetujui', 'batal_diminta'), TRUE)) {
            $this->api_response->error('unprocessable', 'Minta persetujuan driver untuk membatalkan.', 422);
            return;
        }
        $body = $this->body();
        $reason = is_array($body) && isset($body['reason'])
            ? mb_substr(trim((string) $body['reason']), 0, 255) : NULL;
        if ($reason === NULL || $reason === '') {
            $reason = $driver ? 'Driver tidak dapat menerima order' : NULL;
        }
        $actor = $driver ? 'driver' : 'requester';
        $this->update_order($order, array(
            'status' => 'dibatalkan',
            'cancel_reason' => $reason,
            'cancelled_by' => $actor,
        ));
        $fresh = $this->find((int) $order['order_id']);
        $this->notify_cancelled($fresh, $actor);
        $this->post_order_event($fresh, 'order_action', 'cancel', array(
            'cancelled_by' => $actor,
            'reason' => $reason,
        ));
        $this->api_response->ok(array('order' => $this->payload($fresh)));
    }

    public function finish($order_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $order = $this->find_visible((int) $order_id);
        if ($order === NULL) {
            return;
        }
        if (!$this->is_driver($order)) {
            $this->api_response->error('forbidden', 'Hanya driver yang dapat menyelesaikan order.', 403);
            return;
        }
        if ((string) $order['status'] !== 'disetujui') {
            $this->api_response->error('unprocessable', 'Order belum disetujui.', 422);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->update_order($order, array(
            'status' => 'selesai',
            'finished_at' => $now,
            'settled_at' => $now,
        ));
        $fee = $this->apply_commission($order);
        $this->load->model('sek_wallet_model');
        $this->sek_wallet_model->settle_chat_order((int) $order['order_id']);
        $fresh = $this->find((int) $order['order_id']);
        $this->post_order_event($fresh, 'order_action', 'finish');
        $this->api_response->ok(array(
            'order' => $this->payload($fresh),
            'platform_fee' => $fee,
        ));
    }

    /** Driver marks a chat order paid in cash (COD) or back to unpaid. */
    public function payment($order_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $order = $this->find_visible((int) $order_id);
        if ($order === NULL) {
            return;
        }
        if (!$this->is_driver($order)) {
            $this->api_response->error('forbidden', 'Hanya driver order ini yang dapat menandai pembayaran.', 403);
            return;
        }
        $body = $this->body();
        $status = is_array($body) && isset($body['status'])
            ? strtolower(trim((string) $body['status'])) : 'paid';
        if (!in_array($status, array('paid', 'unpaid'), TRUE)) {
            $this->api_response->error('validation_error', 'status harus paid atau unpaid.', 422);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->where('order_id', (int) $order['order_id'])->update('sek_chat_order', array(
            'payment_status' => $status,
            'paid_at' => $status === 'paid' ? $now : NULL,
            'updated_at' => $now,
        ));
        $fresh = $this->find((int) $order['order_id']);
        $this->load->model('sek_wallet_model');
        $this->sek_wallet_model->settle_chat_order((int) $order['order_id']);
        if ($status === 'paid' && (int) ($fresh['platform_fee'] ?? 0) > 0) {
            $fee = (float) $fresh['platform_fee'];
            $fresh_id = (int) $fresh['order_id'];
            $this->load->model('sek_ledger_model');
            $posted = $this->db->where('ref_type', 'order_commission')
                ->where('ref_id', $fresh_id)->count_all_results('sek_ledger_entry');
            if ($posted === 0) {
                $this->sek_ledger_model->post('order_commission', $fresh_id, array(
                    array('account' => 'seller_payable', 'debit' => $fee, 'credit' => 0),
                    array('account' => 'platform_revenue', 'debit' => 0, 'credit' => $fee),
                ), 'Komisi order #' . $fresh_id);
            }
        }
        $this->load->library('sek_realtime');
        $payload = array(
            'order_id' => (int) $fresh['order_id'],
            'conversation_id' => (int) $fresh['conversation_id'],
            'requester_user_id' => (int) $fresh['requester_user_id'],
            'driver_account_id' => (int) $fresh['driver_account_id'],
            'status' => (string) $fresh['status'],
            'payment_status' => $status,
            'payment_channel' => 'cash',
            'paid_at' => $status === 'paid' ? gmdate('Y-m-d\TH:i:s\Z') : NULL,
        );
        $this->sek_realtime->publish((int) $fresh['conversation_id'], 'chat_order.updated', $payload);
        $this->sek_realtime->publish_user((int) $fresh['requester_user_id'], 'chat_order.updated', $payload);
        $driver = $this->db->where('account_id', (int) $fresh['driver_account_id'])->limit(1)
            ->get('sek_account')->row_array();
        if (is_array($driver) && !empty($driver['user_id'])) {
            $this->sek_realtime->publish_user((int) $driver['user_id'], 'chat_order.updated', $payload);
        }
        $this->post_order_event($fresh, 'order_action', 'payment', array(
            'payment_status' => $status,
            'channel' => 'cash',
        ));
        if ($status === 'paid' && !empty($fresh['driver_account_id'])) {
            $amount = 0.0;
            if (isset($fresh['driver_price']) && $fresh['driver_price'] !== NULL) {
                $amount = (float) $fresh['driver_price'];
            } elseif (isset($fresh['requester_price']) && $fresh['requester_price'] !== NULL) {
                $amount = (float) $fresh['requester_price'];
            }
            $this->dispatch_webhooks((int) $fresh['driver_account_id'], 'payment.paid', array(
                'kind' => 'chat_order',
                'order_id' => (int) $fresh['order_id'],
                'code' => (string) ($fresh['code'] ?? ''),
                'amount' => $amount,
                'channel' => 'cash',
                'reference' => (string) ($fresh['code'] ?? ''),
            ));
        }
        $this->api_response->ok(array('order' => $this->payload($fresh)));
    }

    /** Requester rates the driver after completion; also updates the review. */
    public function rate($order_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $order = $this->find_visible((int) $order_id);
        if ($order === NULL) {
            return;
        }
        if (!$this->is_requester($order)) {
            $this->api_response->error('forbidden', 'Hanya pemesan yang dapat menilai.', 403);
            return;
        }
        if ((string) $order['status'] !== 'selesai') {
            $this->api_response->error('unprocessable', 'Order belum selesai.', 422);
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
        $this->db->where('order_id', (int) $order['order_id'])->update('sek_chat_order', array(
            'rating' => $rating,
            'rating_body' => $text === '' ? NULL : $text,
            'rated_at' => $now,
            'updated_at' => $now,
        ));
        $driver = $this->sek_account_model->find((int) $order['driver_account_id']);
        if (is_array($driver)) {
            $this->load->model('sek_review_model');
            $existing = $this->sek_review_model->mine(
                (int) $driver['account_id'],
                (int) $this->api_auth->user_id(),
                (int) $order['order_id']
            );
            if (is_array($existing)) {
                $this->db->where('review_id', (int) $existing['review_id'])->update('sek_review', array(
                    'rating' => $rating,
                    'body' => $text === '' ? NULL : $text,
                    'updated_at' => $now,
                ));
            } else {
                $this->db->insert('sek_review', array(
                    'account_id' => (int) $driver['account_id'],
                    'user_id' => (int) $this->api_auth->user_id(),
                    'order_id' => (int) $order['order_id'],
                    'rating' => $rating,
                    'body' => $text === '' ? NULL : $text,
                    'created_at' => $now,
                    'updated_at' => $now,
                ));
            }
        }
        $fresh = $this->find((int) $order['order_id']);
        $this->publish($fresh);
        $this->post_order_event($fresh, 'order_action', 'rate', array('rating' => $rating));
        $this->api_response->ok(array('order' => $this->payload($fresh)));
    }

    /** Driver announces the current trip phase (pickup / delivering). */
    public function phase($order_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $order = $this->find_visible((int) $order_id);
        if ($order === NULL) {
            return;
        }
        if (!$this->is_driver($order)) {
            $this->api_response->error('forbidden', 'Hanya driver yang dapat mengubah status perjalanan.', 403);
            return;
        }
        if ((string) $order['status'] !== 'disetujui') {
            $this->api_response->error('unprocessable', 'Order belum disetujui.', 422);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $phase = strtolower(trim((string) ($body['phase'] ?? '')));
        if (!in_array($phase, array('pickup', 'delivering'), TRUE)) {
            $this->api_response->error('validation_error', 'Fase perjalanan tidak valid.', 422);
            return;
        }
        if ((string) $order['trip_phase'] === $phase) {
            $this->api_response->ok(array('order' => $this->payload($order)));
            return;
        }
        $this->update_order($order, array('trip_phase' => $phase));
        $fresh = $this->find((int) $order['order_id']);
        $this->publish($fresh);
        $this->post_order_event($fresh, 'order_action', 'phase', array('phase' => $phase));
        $this->api_response->ok(array('order' => $this->payload($fresh)));
    }

    /**
     * Driver reports that the destination is not what was agreed (a requester
     * can pick a closer destination to lower the price). The order is cancelled
     * and the requester's account gets a mismatch counter for fraud scoring.
     */
    public function destination_report($order_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $order = $this->find_visible((int) $order_id);
        if ($order === NULL) {
            return;
        }
        if (!$this->is_driver($order)) {
            $this->api_response->error('forbidden', 'Hanya driver yang dapat melaporkan tujuan.', 403);
            return;
        }
        if (!in_array((string) $order['status'], array('disetujui'), TRUE)) {
            $this->api_response->error('unprocessable', 'Order belum disetujui.', 422);
            return;
        }
        $body = $this->body();
        $reason = is_array($body) && isset($body['reason'])
            ? mb_substr(trim((string) $body['reason']), 0, 255) : '';
        if ($reason === '') {
            $reason = 'Tujuan tidak sesuai dengan kesepakatan.';
        }
        $this->update_order($order, array(
            'status' => 'dibatalkan',
            'cancel_reason' => $reason,
            'cancelled_by' => 'driver',
            'destination_reported' => 1,
        ));
        $this->db->set('destination_mismatch_count', 'destination_mismatch_count + 1', FALSE)
            ->where('account_id', (int) $order['requester_account_id'])
            ->update('sek_account');
        $fresh = $this->find((int) $order['order_id']);
        $this->notify_cancelled($fresh, 'driver');
        $this->post_order_event($fresh, 'order_action', 'destination_report', array(
            'reason' => $reason,
        ));
        $this->api_response->ok(array('order' => $this->payload($fresh)));
    }

    /** Insert a chat message for a driver order (order bubble or action event). */
    private function post_order_event($order, $type, $action = NULL, $extra = array(), $actor_user_id = NULL, $actor_account_id = NULL)
    {
        if (!is_array($order) || empty($order['conversation_id'])) {
            return NULL;
        }
        $conversation_id = (int) $order['conversation_id'];
        $requester_user_id = (int) $order['requester_user_id'];
        $requester_account_id = isset($order['requester_account_id']) && $order['requester_account_id'] !== NULL
            ? (int) $order['requester_account_id'] : NULL;
        $driver_account_id = isset($order['driver_account_id']) && $order['driver_account_id'] !== NULL
            ? (int) $order['driver_account_id'] : NULL;
        if ($type === 'order') {
            $sender_user = $requester_user_id;
            $sender_account = $requester_account_id;
        } else {
            $sender_user = $actor_user_id !== NULL ? (int) $actor_user_id : (int) $this->api_auth->user_id();
            if ($actor_account_id !== NULL) {
                $sender_account = (int) $actor_account_id;
            } elseif ($sender_user === $requester_user_id) {
                $sender_account = $requester_account_id;
            } else {
                $sender_account = $driver_account_id;
            }
        }
        $amount = isset($order['driver_price']) && $order['driver_price'] !== NULL
            ? (float) $order['driver_price']
            : (isset($order['requester_price']) && $order['requester_price'] !== NULL
                ? (float) $order['requester_price'] : 0.0);
        $data = array(
            'kind' => 'chat_order',
            'order_id' => (int) $order['order_id'],
            'code' => isset($order['code']) ? (string) $order['code'] : '',
            'amount' => $amount,
            'currency' => (string) ($order['currency_code'] ?? 'IDR'),
            'status' => (string) ($order['status'] ?? ''),
            'start_label' => isset($order['start_label']) ? (string) $order['start_label'] : '',
            'end_label' => isset($order['end_label']) ? (string) $order['end_label'] : '',
            'distance_m' => isset($order['distance_m']) ? (int) $order['distance_m'] : 0,
        );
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
        $payload = $this->message_payload($message, array(), $sender_user);
        $this->sek_realtime->publish($conversation_id, 'message.created', $payload);
        return $message_id;
    }

    private function unique_code()
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $code = 'ORD-' . gmdate('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
            $existing = $this->db->where('code', $code)->count_all_results('sek_chat_order');
            if ($existing === 0) {
                return $code;
            }
        }
        return 'ORD-' . gmdate('ymdHis') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
    }

    private function cancel_action($order_id, $driver_only)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return NULL;
        }
        $order = $this->find_visible((int) $order_id);
        if ($order === NULL) {
            return NULL;
        }
        if ($driver_only && !$this->is_driver($order)) {
            $this->api_response->error('forbidden', 'Hanya driver yang dapat menjawab.', 403);
            return NULL;
        }
        if ((string) $order['status'] !== 'batal_diminta') {
            $this->api_response->error('unprocessable', 'Tidak ada permintaan pembatalan.', 422);
            return NULL;
        }
        return $order;
    }

    private function update_order($order, $fields)
    {
        $fields['updated_at'] = gmdate('Y-m-d H:i:s');
        $this->db->where('order_id', (int) $order['order_id'])->update('sek_chat_order', $fields);
        $fresh = $this->find((int) $order['order_id']);
        $this->publish($fresh);
    }

    private function publish($order)
    {
        if (!is_array($order)) return;
        $payload = $this->payload($order);
        $this->sek_realtime->publish(
            (int) $order['conversation_id'],
            'chat_order.updated',
            $payload
        );
        $this->sek_realtime->publish_user(
            (int) $order['requester_user_id'],
            'chat_order.updated',
            $payload
        );
        $driver = $this->sek_account_model->find((int) $order['driver_account_id']);
        if (is_array($driver)
            && (int) $driver['user_id'] !== (int) $order['requester_user_id']) {
            $this->sek_realtime->publish_user(
                (int) $driver['user_id'],
                'chat_order.updated',
                $payload
            );
        }
    }

    /** Cancel orders whose 5 minute negotiation window has passed. */
    private function expire_stale($filter)
    {
        $now = gmdate('Y-m-d H:i:s');
        $sql = 'SELECT order_id FROM sek_chat_order '
            . "WHERE status IN ('terkirim','ditawar') "
            . 'AND expires_at IS NOT NULL AND expires_at < ? AND '
            . $filter['where'];
        $params = array_merge(array($now), isset($filter['params']) ? $filter['params'] : array());
        $rows = $this->db->query($sql, $params)->result_array();
        foreach ($rows as $row) {
            $this->cancel_expired((int) $row['order_id'], $now);
        }
    }

    private function notify_cancelled($order, $actor)
    {
        if (!is_array($order)) {
            return;
        }
        $driver = $this->sek_account_model->find((int) $order['driver_account_id']);
        $driverName = is_array($driver) ? (string) $driver['display_name'] : 'Driver';
        $reason = trim((string) ($order['cancel_reason'] ?? ''));
        if ($reason === '') {
            $reason = $actor === 'driver'
                ? 'Driver tidak dapat menerima order'
                : ($actor === 'system' ? 'Tidak dijawab dalam 5 menit' : 'Dibatalkan pemesan');
        }
        $title = $actor === 'driver'
            ? 'Order ditolak driver'
            : ($actor === 'system' ? 'Order kedaluwarsa' : 'Order dibatalkan');
        $body = $driverName . ' · ' . $reason;
        $data = array(
            'kind' => 'chat_order_cancelled',
            'order_id' => (int) $order['order_id'],
            'conversation_id' => (int) $order['conversation_id'],
            'driver_account_id' => (int) $order['driver_account_id'],
            'driver_vehicle_plate' => isset($order['driver_vehicle_plate']) && $order['driver_vehicle_plate'] !== NULL
                ? (string) $order['driver_vehicle_plate'] : NULL,
            'driver_location_blocked' => isset($order['driver_location_block_until'])
                && $order['driver_location_block_until'] !== NULL
                && (string) $order['driver_location_block_until'] > gmdate('Y-m-d H:i:s'),
            'status' => 'dibatalkan',
            'cancelled_by' => (string) $actor,
            'reason' => $reason,
        );
        $recipients = array();
        if ($actor === 'driver' || $actor === 'system') {
            $recipients[] = (int) $order['requester_user_id'];
        }
        if ($actor === 'requester' || $actor === 'system') {
            if (is_array($driver)) {
                $recipients[] = (int) $driver['user_id'];
            }
        }
        $recipients = array_values(array_unique(array_filter($recipients)));
        foreach ($recipients as $user_id) {
            if ($user_id === (int) $this->api_auth->user_id() && $actor !== 'system') {
                continue;
            }
            $this->sek_notifier->notify_user(
                $user_id,
                'order_cancelled',
                $title,
                $body,
                $data
            );
        }
    }

    private function cancel_expired($order_id, $now)
    {
        $order = $this->find($order_id);
        if (!is_array($order)) {
            return;
        }
        if (!in_array((string) $order['status'], array('terkirim', 'ditawar'), TRUE)) {
            return;
        }
        $this->db->where('order_id', $order_id)
            ->where_in('status', array('terkirim', 'ditawar'))
            ->update('sek_chat_order', array(
                'status' => 'dibatalkan',
                'cancel_reason' => 'Tidak dijawab dalam 5 menit',
                'cancelled_by' => 'system',
                'updated_at' => $now,
            ));
        if ((int) $this->db->affected_rows() !== 1) {
            return;
        }
        $fresh = $this->find($order_id);
        $this->publish($fresh);
        $this->post_order_event($fresh, 'order_action', 'expired', array('system' => TRUE));
        $this->notify_cancelled($fresh, 'system');
    }

    private function find_visible($order_id)
    {
        $order = $this->find($order_id);
        if (!is_array($order)) {
            $this->api_response->error('not_found', 'Order tidak ditemukan.', 404);
            return NULL;
        }
        if (in_array((string) $order['status'], array('terkirim', 'ditawar'), TRUE)
            && !empty($order['expires_at'])
            && (string) $order['expires_at'] < gmdate('Y-m-d H:i:s')) {
            $this->cancel_expired((int) $order['order_id'], gmdate('Y-m-d H:i:s'));
            $order = $this->find($order_id);
            if (!is_array($order)) {
                $this->api_response->error('not_found', 'Order tidak ditemukan.', 404);
                return NULL;
            }
        }
        $user_id = (int) $this->api_auth->user_id();
        $requester = (int) $order['requester_user_id'] === $user_id;
        $driver_account = $this->sek_account_model->find((int) $order['driver_account_id']);
        $driver = is_array($driver_account)
            && (int) $driver_account['user_id'] === $user_id;
        if (!$requester && !$driver) {
            $this->api_response->error('forbidden', 'Tidak berhak melihat order ini.', 403);
            return NULL;
        }
        return $order;
    }

    private function find($order_id)
    {
        return $this->db->select('o.*, a.vehicle_plate AS driver_vehicle_plate, a.type_code AS driver_type, a.location_block_until AS driver_location_block_until, '
                . '(SELECT sp.channel FROM sek_payment sp WHERE sp.order_id = o.order_id ORDER BY sp.payment_id DESC LIMIT 1) AS payment_channel, '
                . '(SELECT sp.status FROM sek_payment sp WHERE sp.order_id = o.order_id ORDER BY sp.payment_id DESC LIMIT 1) AS payment_record_status')
            ->from('sek_chat_order o')
            ->join('sek_account a', 'a.account_id = o.driver_account_id', 'left')
            ->where('o.order_id', (int) $order_id)
            ->limit(1)->get()->row_array();
    }

    /** Deduct the platform commission from the seller payable on completion. */
    private function apply_commission($order)
    {
        $amount = (int) ($order['driver_price'] ?? 0);
        if ($amount <= 0) {
            $amount = (int) ($order['requester_price'] ?? 0);
        }
        if ($amount <= 0) {
            return 0;
        }
        $rule = $this->db->where('scope', 'order')->where('active', 1)
            ->order_by('rule_id', 'ASC')->limit(1)
            ->get('sek_fee_rule')->row_array();
        if (!is_array($rule)) {
            return 0;
        }
        $fee = (int) round($amount * ((float) $rule['percent'] / 100)) + (int) $rule['fixed'];
        if ((int) $rule['min_fee'] > 0) {
            $fee = max($fee, (int) $rule['min_fee']);
        }
        if ((int) $rule['max_fee'] > 0) {
            $fee = min($fee, (int) $rule['max_fee']);
        }
        $fee = max(0, min($amount, $fee));
        $this->db->where('order_id', (int) $order['order_id'])
            ->update('sek_chat_order', array('platform_fee' => $fee));
        $order_id = (int) $order['order_id'];
        if ($fee <= 0) {
            return $fee;
        }
        $posted = $this->db->where('ref_type', 'order_commission')
            ->where('ref_id', $order_id)->count_all_results('sek_ledger_entry');
        if ($posted === 0) {
            $this->load->model('sek_ledger_model');
            $this->sek_ledger_model->post('order_commission', $order_id, array(
                array('account' => 'seller_payable', 'debit' => $fee, 'credit' => 0),
                array('account' => 'platform_revenue', 'debit' => 0, 'credit' => $fee),
            ), 'Komisi order #' . $order_id);
        }
        return $fee;
    }

    private function is_driver($order)
    {
        $account = $this->account_context(TRUE);
        return $account !== NULL && (int) $account['account_id'] === (int) $order['driver_account_id'];
    }

    private function is_driver_type($type_code)
    {
        return strpos($type_code, 'driver_') === 0 || $type_code === 'courier';
    }

    private function is_requester($order)
    {
        return (int) $order['requester_user_id'] === (int) $this->api_auth->user_id();
    }

    private function order_summary_text($order)
    {
        $distance = (int) $order['distance_m'];
        return ($order['end_label'] ?: 'Tujuan') . ' · ' . number_format($distance / 1000, 1) . ' km';
    }

    private function payload($order)
    {
        if (!is_array($order)) return NULL;
        return array(
            'order_id' => (int) $order['order_id'],
            'code' => isset($order['code']) ? (string) $order['code'] : NULL,
            'conversation_id' => (int) $order['conversation_id'],
            'status' => (string) $order['status'],
            'trip_phase' => isset($order['trip_phase']) && $order['trip_phase'] !== NULL
                ? (string) $order['trip_phase'] : NULL,
            'requester_account_id' => (int) $order['requester_account_id'],
            'driver_account_id' => (int) $order['driver_account_id'],
            'driver_type' => isset($order['driver_type']) && $order['driver_type'] !== NULL
                ? (string) $order['driver_type'] : NULL,
            'start' => array(
                'lat' => (float) $order['start_lat'],
                'lng' => (float) $order['start_lng'],
                'label' => $order['start_label'],
                'mode' => (string) $order['start_mode'],
            ),
            'end' => array(
                'lat' => (float) $order['end_lat'],
                'lng' => (float) $order['end_lng'],
                'label' => $order['end_label'],
            ),
            'distance_m' => (int) $order['distance_m'],
            'duration_s' => (int) $order['duration_s'],
            'payment_status' => isset($order['payment_status']) ? (string) $order['payment_status'] : 'unpaid',
            'payment_channel' => isset($order['payment_channel']) && $order['payment_channel'] !== NULL
                ? (string) $order['payment_channel'] : NULL,
            'payment_record_status' => isset($order['payment_record_status']) && $order['payment_record_status'] !== NULL
                ? (string) $order['payment_record_status'] : NULL,
            'paid_at' => isset($order['paid_at']) ? $this->utc($order['paid_at']) : NULL,
            'route_mismatch' => !empty($order['route_mismatch']),
            'client_distance_m' => isset($order['client_distance_m']) && $order['client_distance_m'] !== NULL
                ? (int) $order['client_distance_m'] : NULL,
            'destination_reported' => !empty($order['destination_reported']),
            'currency' => (string) $order['currency_code'],
            'expires_at' => isset($order['expires_at']) ? $this->utc($order['expires_at']) : NULL,
            'requester_price' => $order['requester_price'] !== NULL ? (float) $order['requester_price'] : NULL,
            'last_offer_by' => isset($order['last_offer_by']) && $order['last_offer_by'] !== NULL
                ? (string) $order['last_offer_by'] : NULL,
            'driver_price' => $order['driver_price'] !== NULL ? (float) $order['driver_price'] : NULL,
            'price_locked' => (int) $order['price_locked'] === 1,
            'cancel_reason' => $order['cancel_reason'],
            'cancelled_by' => isset($order['cancelled_by']) ? $order['cancelled_by'] : NULL,
            'created_at' => $this->utc($order['created_at']),
            'updated_at' => $this->utc($order['updated_at']),
            'accepted_at' => $this->utc($order['accepted_at']),
            'finished_at' => $this->utc($order['finished_at']),
            'rating' => $order['rating'] !== NULL ? (int) $order['rating'] : NULL,
            'rating_body' => $order['rating_body'] !== NULL ? (string) $order['rating_body'] : NULL,
            'rated_at' => $this->utc($order['rated_at']),
        );
    }
}
