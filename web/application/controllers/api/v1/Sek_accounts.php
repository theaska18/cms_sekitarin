<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Account list, creation, profile updates, activation, and search. */
class Sek_accounts extends Sek_api_base
{
    public function index()
    {
        if (!$this->require_method(array('GET', 'POST'))) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) === 'POST') {
            $this->create_account();
            return;
        }
        $data = array();
        $user_id = (int) $this->api_auth->user_id();
        $viewer_account = $this->viewer_account_id();
        $account_rows = $this->sek_account_model->list_for_user($user_id);
        $account_ids = array();
        foreach ((array) $account_rows as $row) {
            $account_ids[] = (int) $row['account_id'];
        }
        $follow_stats = $this->sek_account_model->follow_stats($account_ids);
        foreach ($account_rows as $account) {
            $this->attach_follow_info($account, $user_id, $viewer_account, $follow_stats);
            $data[] = $this->account_payload($account, TRUE);
        }
        $this->api_response->ok(array(
            'data' => $data,
            'active_account_id' => $this->active_account_id(),
        ));
    }

    public function show($account_id = 0)
    {
        if (!$this->require_method(array('GET', 'PATCH', 'DELETE'))) {
            return;
        }
        $method = strtoupper((string) $this->input->method(TRUE));
        if ($method === 'GET') {
            $this->show_account((int) $account_id);
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $account = $this->account_context_for((int) $account_id);
        if ($account === NULL) {
            return;
        }
        if ($method === 'DELETE') {
            $this->archive_account($account);
            return;
        }
        $this->update_account($account);
    }

    public function activate($account_id = 0)
    {
        if (!$this->require_method('POST')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $account = $this->account_context_for((int) $account_id);
        if ($account === NULL) {
            return;
        }
        $device = $this->api_auth->device();
        $this->db->where('device_id', (int) $device['device_id'])
            ->update('sek_device', array('active_account_id' => (int) $account['account_id']));
        $this->attach_follow_info($account, $this->api_auth->user_id(), $this->viewer_account_id());
        $this->api_response->ok(array(
            'status' => 'activated',
            'active_account_id' => (int) $account['account_id'],
            'account' => $this->account_payload($account, TRUE),
        ));
    }

    public function follow($account_id = 0)
    {
        if (!$this->require_method(array('POST', 'DELETE'))) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $target = $this->sek_account_model->find((int) $account_id);
        if (!is_array($target) || (string) $target['status'] !== 'active') {
            $this->api_response->error('not_found', 'Akun tidak ditemukan.', 404);
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        $follower_id = $this->viewer_account_id();
        if ($follower_id === NULL) {
            $this->api_response->error('account_required', 'Pilih akun terlebih dahulu.', 422);
            return;
        }
        if ((int) $target['user_id'] === $user_id || (int) $follower_id === (int) $target['account_id']) {
            $this->api_response->error('unprocessable', 'Tidak dapat mengikuti akun sendiri.', 422);
            return;
        }
        if ($this->sek_account_model->blocked_between((int) $follower_id, (int) $account_id)) {
            $this->api_response->error('forbidden', 'Akun ini diblokir.', 403);
            return;
        }
        $unfollow = strtoupper((string) $this->input->method(TRUE)) === 'DELETE';
        if ($unfollow) {
            $this->sek_account_model->unfollow((int) $follower_id, (int) $account_id);
        } else {
            $this->sek_account_model->follow((int) $follower_id, (int) $account_id);
        }
        $stats = $this->sek_account_model->follow_stats(array((int) $account_id));
        $counts = isset($stats[(int) $account_id]) ? $stats[(int) $account_id] : array(
            'followers_count' => 0,
            'following_count' => 0,
        );
        $this->api_response->ok(array(
            'status' => $unfollow ? 'not_following' : 'following',
            'account_id' => (int) $account_id,
            'is_following' => !$unfollow,
            'followers_count' => (int) $counts['followers_count'],
            'following_count' => (int) $counts['following_count'],
        ));
    }

    public function followers($account_id = 0)
    {
        $this->follow_list((int) $account_id, 'followers');
    }

    public function following($account_id = 0)
    {
        $this->follow_list((int) $account_id, 'following');
    }

    private function follow_list($account_id, $type)
    {
        if (!$this->require_method('GET')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $account = $this->sek_account_model->find($account_id);
        if (!is_array($account) || (string) $account['status'] !== 'active') {
            $this->api_response->error('not_found', 'Akun tidak ditemukan.', 404);
            return;
        }
        $limit = (int) $this->input->get('limit', TRUE);
        $limit = $limit > 0 ? min(100, $limit) : 50;
        $offset = (int) $this->input->get('offset', TRUE);
        $offset = $offset > 0 ? $offset : 0;
        $query = trim((string) $this->input->get('q', TRUE));
        if (mb_strlen($query) > 80) {
            $query = mb_substr($query, 0, 80);
        }
        $rows = $type === 'followers'
            ? $this->sek_account_model->followers_for($account_id, $limit, $offset, $query)
            : $this->sek_account_model->following_for($account_id, $limit, $offset, $query);
        $has_more = count($rows) > $limit;
        if ($has_more) {
            $rows = array_slice($rows, 0, $limit);
        }
        $next_offset = $offset + count($rows);
        $user_id = (int) $this->api_auth->user_id();
        $viewer_account = $this->viewer_account_id();
        $viewer_following = $viewer_account !== NULL
            ? array_fill_keys($this->sek_account_model->following_account_ids_for_account($viewer_account), TRUE)
            : array();
        $ids = array();
        foreach ((array) $rows as $row) {
            $ids[] = (int) $row['account_id'];
        }
        $stats = $this->sek_account_model->follow_stats($ids);
        $blocked = $viewer_account !== NULL
            ? $this->sek_account_model->blocked_account_ids($viewer_account)
            : array();
        $data = array();
        foreach ((array) $rows as $row) {
            $id = (int) $row['account_id'];
            if (in_array($id, $blocked, TRUE)) {
                continue;
            }
            $counts = isset($stats[$id]) ? $stats[$id] : array('followers_count' => 0, 'following_count' => 0);
            $is_self = (int) $row['user_id'] === $user_id;
            $row['followers_count'] = (int) $counts['followers_count'];
            $row['following_count'] = (int) $counts['following_count'];
            $row['is_self'] = $is_self;
            $row['is_following'] = !$is_self && isset($viewer_following[$id]);
            $data[] = $this->account_payload($row);
        }
        $this->api_response->ok(array(
            'data' => $data,
            'has_more' => $has_more,
            'next_offset' => $next_offset,
        ));
    }

    public function handle_available()
    {
        if (!$this->require_method('GET')) {
            return;
        }
        $handle = $this->sek_account_model->normalize_handle($this->input->get('handle', TRUE));
        $scope = strtolower(trim((string) $this->input->get('scope', TRUE)));
        $scope = $scope === 'business' ? 'business' : 'personal';
        if (!$this->sek_account_model->valid_handle($handle)) {
            $this->api_response->error('validation_error', 'Username 3–40 karakter: huruf kecil, angka, titik, atau garis bawah.', 422, array('handle' => 'Format tidak valid.'));
            return;
        }
        if (!$this->api_auth->rate_limit('handle_check', 120, 3600, 300)) {
            $this->api_response->error('rate_limited', 'Terlalu banyak pengecekan username.', 429);
            return;
        }
        $this->api_response->ok(array(
            'handle' => $handle,
            'scope' => $scope,
            'available' => !$this->sek_account_model->handle_exists($handle, $scope),
        ));
    }

    public function lookup()
    {
        if (!$this->require_method('GET')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $handle = $this->sek_account_model->normalize_handle($this->input->get('handle', TRUE));
        if (!$this->sek_account_model->valid_handle($handle)) {
            $this->api_response->error('validation_error', 'Username tidak valid.', 422);
            return;
        }
        $scope = strtolower(trim((string) $this->input->get('scope', TRUE)));
        $accounts = $this->sek_account_model->find_all_by_handle($handle);
        if ($scope === 'personal' || $scope === 'business') {
            $accounts = array_values(array_filter($accounts, function ($item) use ($scope) {
                return (string) $item['handle_scope'] === $scope;
            }));
        }
        $viewer_account = $this->viewer_account_id();
        if ($viewer_account !== NULL) {
            $accounts = array_values(array_filter($accounts, function ($item) use ($viewer_account) {
                return !$this->sek_account_model->blocked_between($viewer_account, (int) $item['account_id']);
            }));
        }
        if (!$accounts) {
            $this->api_response->error('not_found', 'Akun dengan username tersebut tidak ditemukan.', 404);
            return;
        }
        $payloads = array();
        foreach ($accounts as $account) {
            $private = $this->sek_account_model->member_role((int) $account['account_id'], $this->api_auth->user_id()) !== NULL;
            $payloads[] = $this->account_payload($account, $private);
        }
        $this->api_response->ok(array(
            'account' => $payloads[0],
            'accounts' => $payloads,
            'ambiguous' => count($payloads) > 1,
        ));
    }

    public function search()
    {
        if (!$this->require_method('GET')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $query = trim((string) $this->input->get('q', TRUE));
        if (mb_strlen($query) < 2) {
            $this->api_response->error('validation_error', 'Kata kunci minimal 2 karakter.', 422, array('q' => 'Minimal 2 karakter.'));
            return;
        }
        $limit = (int) $this->input->get('limit', TRUE);
        $limit = $limit > 0 ? min(20, $limit) : 20;
        $data = array();
        foreach ($this->sek_account_model->search($query, $limit, $this->viewer_account_id()) as $account) {
            $data[] = $this->account_payload($account);
        }
        $this->api_response->ok(array('data' => $data));
    }

    public function hours($account_id = 0)
    {
        if (!$this->require_method(array('GET', 'PUT'))) {
            return;
        }
        $account = $this->sek_account_model->find((int) $account_id);
        $method = strtoupper((string) $this->input->method(TRUE));

        if ($method === 'GET') {
            if (!is_array($account) || (string) $account['status'] !== 'active') {
                $this->api_response->error('not_found', 'Akun tidak ditemukan.', 404);
                return;
            }
            $data = array();
            foreach ($this->sek_account_model->hours((int) $account_id) as $row) {
                $data[] = $this->hours_payload($row);
            }
            $this->api_response->ok(array('data' => $data));
            return;
        }

        if (!$this->require_auth()) {
            return;
        }
        if (!is_array($account)) {
            $this->api_response->error('not_found', 'Akun tidak ditemukan.', 404);
            return;
        }
        $role = $this->sek_account_model->member_role((int) $account_id, $this->api_auth->user_id());
        if (!in_array($role, array('owner', 'manager'), TRUE)) {
            $this->api_response->error('forbidden', 'Hanya owner atau manager yang dapat mengubah jam buka.', 403);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $rows = isset($body['hours']) && is_array($body['hours']) ? $body['hours'] : array();
        $errors = array();
        $seen = array();
        $clean = array();
        foreach ($rows as $index => $row) {
            if (!is_array($row) || !isset($row['weekday'])) {
                $errors['hours.' . $index] = 'Format jadwal tidak valid.';
                continue;
            }
            $weekday = (int) $row['weekday'];
            if ($weekday < 0 || $weekday > 6 || isset($seen[$weekday])) {
                $errors['hours.' . $index . '.weekday'] = 'Hari tidak valid atau duplikat.';
                continue;
            }
            $seen[$weekday] = TRUE;
            $closed = !empty($row['is_closed']);
            $open = isset($row['open_time']) ? (string) $row['open_time'] : '';
            $close = isset($row['close_time']) ? (string) $row['close_time'] : '';
            if (!$closed) {
                if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $open)
                    || !preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $close)) {
                    $errors['hours.' . $index . '.open_time'] = 'Jam harus berformat HH:MM.';
                    continue;
                }
                if (strlen($open) === 5) {
                    $open .= ':00';
                }
                if (strlen($close) === 5) {
                    $close .= ':00';
                }
                if ($open >= $close) {
                    $errors['hours.' . $index . '.close_time'] = 'Jam tutup harus setelah jam buka.';
                    continue;
                }
            } else {
                $open = $open !== '' ? $open : '00:00:00';
                $close = $close !== '' ? $close : '00:00:00';
            }
            $clean[] = array(
                'weekday' => $weekday,
                'open_time' => $open,
                'close_time' => $close,
                'is_closed' => $closed,
            );
        }
        if ($errors) {
            $this->api_response->error('validation_error', 'Jadwal buka tidak valid.', 422, $errors);
            return;
        }
        $this->sek_account_model->replace_hours((int) $account_id, $clean);
        $data = array();
        foreach ($this->sek_account_model->hours((int) $account_id) as $row) {
            $data[] = $this->hours_payload($row);
        }
        $this->api_response->ok(array('data' => $data));
    }

    private function hours_payload($row)
    {
        return array(
            'weekday' => (int) $row['weekday'],
            'open_time' => substr((string) $row['open_time'], 0, 5),
            'close_time' => substr((string) $row['close_time'], 0, 5),
            'is_closed' => (int) $row['is_closed'] === 1,
        );
    }

    private function show_account($account_id)
    {
        $account = $this->sek_account_model->find($account_id);
        if (!is_array($account) || (string) $account['status'] !== 'active') {
            $this->api_response->error('not_found', 'Akun tidak ditemukan.', 404);
            return;
        }
        $viewer = $this->api_auth->authenticate(FALSE);
        $private = is_array($viewer)
            && $this->sek_account_model->member_role($account_id, (int) $viewer['user_id']) !== NULL;
        if (is_array($viewer) && !$private) {
            $viewer_account = $this->viewer_account_id();
            if ($viewer_account !== NULL && $this->sek_account_model->blocked_between($viewer_account, $account_id)) {
                $this->api_response->error('not_found', 'Akun tidak ditemukan.', 404);
                return;
            }
        }
        $viewer_user_id = is_array($viewer) ? (int) $viewer['user_id'] : NULL;
        $viewer_account_id = is_array($viewer) ? $this->viewer_account_id() : NULL;
        $this->attach_follow_info($account, $viewer_user_id, $viewer_account_id);
        $payload = $this->account_payload($account, $private);
        $busy = $this->sek_account_model->busy_order_account_ids(array((int) $account_id));
        $payload['order_busy'] = isset($busy[(int) $account_id]);
        if ($private || $account['type_code'] !== 'personal') {
            $location = $this->sek_account_model->location($account_id);
            if (is_array($location)) {
                $payload['location'] = array(
                    'lat' => (float) $location['lat'],
                    'lng' => (float) $location['lng'],
                    'address' => $location['address'],
                    'source' => (string) $location['source'],
                    'updated_at' => $this->utc($location['updated_at']),
                );
            }
        }
        $hours = array();
        foreach ($this->sek_account_model->hours($account_id) as $row) {
            $hours[] = $this->hours_payload($row);
        }
        $payload['hours'] = $hours;
        $this->api_response->ok(array('account' => $payload));
    }

    private function create_account()
    {
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $errors = $this->api_validation->check($body, array(
            'type_code' => 'required|max:32',
            'display_name' => 'required|min:1|max:120',
            'bio' => 'max:500',
            'address' => 'max:255',
            'phone' => 'max:32',
        ));
        $type = $this->sek_account_model->type(isset($body['type_code']) ? (string) $body['type_code'] : '');
        if (!is_array($type) || (int) $type['is_active'] !== 1) {
            $errors['type_code'] = 'Tipe akun tidak dikenal.';
        } elseif ((string) $type['type_code'] === 'personal') {
            $errors['type_code'] = 'Akun personal dibuat otomatis saat registrasi.';
        }
        if (!isset($errors['type_code']) && is_array($type)) {
            $type_code = (string) $type['type_code'];
            $is_driver_type = strpos($type_code, 'driver_') === 0
                || in_array($type_code, array('kurir_makanan', 'kurir', 'courier'), TRUE);
            if ($is_driver_type) {
                $owned = $this->db->where('user_id', (int) $this->api_auth->user_id())
                    ->where('type_code', $type_code)
                    ->where('status', 'active')
                    ->count_all_results('sek_account');
                if ($owned > 0) {
                    $errors['type_code'] = 'Anda sudah memiliki bisnis dengan tipe ini.';
                }
            }
        }

        $handle = isset($body['handle']) ? strtolower(trim((string) $body['handle'])) : '';
        if ($handle !== '' && !preg_match('/^[a-z0-9._]{3,40}$/', $handle)) {
            $errors['handle'] = 'Handle 3–40 karakter: huruf kecil, angka, titik, atau garis bawah.';
        }
        if ($handle === '') {
            $handle = $this->sek_account_model->suggest_handle(
                isset($body['display_name']) ? (string) $body['display_name'] : 'usaha',
                'business'
            );
        }
        if ($this->sek_account_model->handle_exists($handle, 'business')) {
            $errors['handle'] = 'Handle sudah dipakai.';
        }

        $radius = isset($body['service_radius_m']) ? (int) $body['service_radius_m'] : 5000;
        if ($radius < 100 || $radius > 50000) {
            $errors['service_radius_m'] = 'Radius layanan 100–50000 meter.';
        }
        $location_mode = isset($body['location_mode'])
            ? strtolower(trim((string) $body['location_mode']))
            : 'fixed';
        if (!in_array($location_mode, array('fixed', 'realtime'), TRUE)) {
            $errors['location_mode'] = 'location_mode harus fixed atau realtime.';
        }

        $timezone = isset($body['timezone']) ? trim((string) $body['timezone']) : 'Asia/Jakarta';
        if (!in_array($timezone, timezone_identifiers_list(), TRUE)) {
            $errors['timezone'] = 'Zona waktu tidak valid.';
        }

        $location = isset($body['location']) && is_array($body['location']) ? $body['location'] : array();
        if (!$this->valid_lat(isset($location['lat']) ? $location['lat'] : NULL)
            || !$this->valid_lng(isset($location['lng']) ? $location['lng'] : NULL)) {
            $errors['location'] = 'Lokasi lat/lng wajib dan valid.';
        }
        if ($errors) {
            $this->api_response->error('validation_error', 'Data akun tidak valid.', 422, $errors);
            return;
        }

        $account_id = $this->sek_account_model->create($this->api_auth->user_id(), array(
            'type_code' => (string) $type['type_code'],
            'handle' => $handle,
            'display_name' => trim((string) $body['display_name']),
            'bio' => isset($body['bio']) ? trim((string) $body['bio']) : NULL,
            'phone' => isset($body['phone']) ? trim((string) $body['phone']) : NULL,
            'address' => isset($body['address']) ? trim((string) $body['address']) : NULL,
            'service_radius_m' => $radius,
            'location_mode' => $location_mode,
            'timezone' => $timezone,
            'vehicle_plate' => isset($body['vehicle_plate'])
                ? strtoupper(preg_replace('/[^A-Za-z0-9 ]+/', '', trim((string) $body['vehicle_plate'])))
                : NULL,
            'lat' => (float) $location['lat'],
            'lng' => (float) $location['lng'],
            'source' => 'manual',
        ));
        if ($account_id === NULL) {
            $this->api_response->error('conflict', 'Akun gagal dibuat. Handle mungkin sudah dipakai.', 409);
            return;
        }

        $account = $this->sek_account_model->find($account_id);
        $account['role'] = 'owner';
        $payload = $this->account_payload($account, TRUE);
        $location_row = $this->sek_account_model->location($account_id);
        if (is_array($location_row)) {
            $payload['location'] = array(
                'lat' => (float) $location_row['lat'],
                'lng' => (float) $location_row['lng'],
                'address' => $location_row['address'],
                'source' => (string) $location_row['source'],
            );
        }
        $this->api_response->json(array('account' => $payload), 201);
    }

    /** Submit business verification for the account's type-specific documents. */
    public function business_verification($account_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $account = $this->account_context_for((int) $account_id);
        if ($account === NULL) {
            return;
        }
        $requirements = $this->sek_account_model->business_verify_requirements((string) $account['type_code']);
        if (!is_array($requirements)) {
            $this->api_response->error(
                'unprocessable',
                'Verifikasi bisnis untuk tipe akun ini belum tersedia.',
                422
            );
            return;
        }
        $owner = $this->sek_user_model->find((int) $account['user_id']);
        if (!is_array($owner) || (string) ($owner['identity_status'] ?? '') !== 'verified') {
            $this->api_response->error('identity_required', 'Verifikasi identitas pribadi harus disetujui terlebih dahulu.', 403);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        if (!$this->api_validation->bool_value($body['consent'] ?? FALSE)) {
            $this->api_response->error(
                'validation_error',
                'Persetujuan pemrosesan dokumen wajib dicentang.',
                422,
                array('consent' => 'Wajib disetujui.')
            );
            return;
        }
        $policy = mb_substr((string) ($body['policy_version'] ?? ''), 0, 20);
        if ($policy === '') {
            $policy = $this->sek_identity_model::POLICY_VERSION;
        }
        $mediaIds = array();
        foreach (array_keys($requirements['documents']) as $field) {
            $mediaId = (int) ($body[$field] ?? 0);
            $media = $mediaId > 0
                ? $this->db->where('media_id', $mediaId)->limit(1)->get('sek_media')->row_array()
                : NULL;
            if (!is_array($media)
                || (int) $media['owner_user_id'] !== (int) $this->api_auth->user_id()
                || (string) $media['purpose'] !== 'document'
                || strpos((string) $media['mime'], 'image/') !== 0) {
                $this->api_response->error('validation_error', 'Foto ' . $field . ' tidak valid.', 422);
                return;
            }
            $mediaIds[$field] = $mediaId;
        }
        if (!empty($requirements['plate_required'])) {
            $plate = strtoupper(preg_replace('/[^A-Za-z0-9 ]+/', '', trim((string) ($body['vehicle_plate'] ?? ''))));
            $accountPlate = strtoupper((string) ($account['vehicle_plate'] ?? ''));
            if ($plate === '' || $plate !== $accountPlate) {
                $this->api_response->error('validation_error', 'Plat nomor harus sama dengan plat di pengaturan akun.', 422);
                return;
            }
        }
        $now = gmdate('Y-m-d H:i:s');
        $fields = array(
            'business_verify_status' => 'pending',
            'business_verify_note' => NULL,
            'business_verify_submitted_at' => $now,
            'business_ai_status' => 'queued',
            'business_ai_score' => NULL,
            'business_ai_reason' => NULL,
            'business_ai_checked_at' => NULL,
            'verified_at' => NULL,
            'updated_at' => $now,
        );
        // Document columns are shared for now; the vehicle kind stores its
        // three photos, later kinds add their own columns.
        foreach ($mediaIds as $field => $mediaId) {
            $fields[$field] = $mediaId;
        }
        $this->db->where('account_id', (int) $account['account_id'])->update('sek_account', $fields);
        $device = $this->api_auth->device();
        $this->db->insert('sek_consent', array(
            'user_id' => (int) $this->api_auth->user_id(),
            'scope' => 'business',
            'granted' => 1,
            'policy_version' => $policy,
            'device_id' => is_array($device) ? (int) $device['device_id'] : NULL,
            'granted_at' => $now,
            'created_at' => $now,
        ));
        $this->load->model('sek_job_model');
        $this->sek_job_model->enqueue('business_verification', (int) $account['account_id']);
        $this->api_response->json(array(
            'status' => 'pending',
            'account' => $this->account_payload($this->sek_account_model->find((int) $account['account_id']), TRUE),
        ), 201);
    }

    private function update_account($account)
    {
        $role = $this->sek_account_model->member_role((int) $account['account_id'], $this->api_auth->user_id());
        if (!in_array($role, array('owner', 'manager'), TRUE)) {
            $this->api_response->error('forbidden', 'Hanya owner atau manager yang dapat mengubah profil.', 403);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }

        if ((string) $account['type_code'] === 'personal'
            && array_key_exists('display_name', $body)
            && trim((string) $body['display_name']) !== trim((string) $account['display_name'])) {
            $owner = $this->sek_user_model->find((int) $account['user_id']);
            if (is_array($owner) && isset($owner['identity_status'])
                && (string) $owner['identity_status'] === 'verified') {
                $this->api_response->error(
                    'identity_locked',
                    'Nama tidak dapat diubah karena identitas sudah terverifikasi.',
                    403
                );
                return;
            }
        }

        $fields = array();
        $type_code_account = (string) $account['type_code'];
        $is_driver = strpos($type_code_account, 'driver_') === 0
            || in_array($type_code_account, array('courier', 'kurir_makanan', 'kurir'), TRUE);
        if ($is_driver && array_key_exists('vehicle_plate', $body)) {
            $plate = strtoupper(preg_replace('/[^A-Za-z0-9 ]+/', '', trim((string) $body['vehicle_plate'])));
            if ($plate !== '' && (mb_strlen($plate) < 3 || mb_strlen($plate) > 20)) {
                $this->api_response->error('validation_error', 'Plat nomor tidak valid (3–20 karakter).', 422);
                return;
            }
            $fields['vehicle_plate'] = $plate !== '' ? $plate : NULL;
        }
        foreach (array('display_name' => 120, 'bio' => 500, 'address' => 255, 'phone' => 32, 'unit_label' => 60) as $key => $max) {
            if (!array_key_exists($key, $body)) {
                continue;
            }
            $value = trim((string) $body[$key]);
            if ($key === 'display_name' && $value === '') {
                $this->api_response->error('validation_error', 'display_name tidak boleh kosong.', 422);
                return;
            }
            if (mb_strlen($value) > $max) {
                $this->api_response->error('validation_error', $key . ' terlalu panjang.', 422);
                return;
            }
            $fields[$key] = $value !== '' ? $value : NULL;
        }

        if (array_key_exists('handle', $body)) {
            $handle = strtolower(trim((string) $body['handle']));
            if (!preg_match('/^[a-z0-9._]{3,40}$/', $handle)) {
                $this->api_response->error('validation_error', 'Handle tidak valid.', 422, array('handle' => '3–40 karakter.'));
                return;
            }
            $scope = $this->sek_account_model->handle_scope_for_type((string) $account['type_code']);
            if ($handle !== (string) $account['handle']
                && $this->sek_account_model->handle_exists($handle, $scope)) {
                $this->api_response->error('conflict', 'Handle sudah dipakai.', 409, array('handle' => 'Sudah dipakai.'));
                return;
            }
            $fields['handle'] = $handle;
        }

        if (array_key_exists('service_radius_m', $body)) {
            $radius = (int) $body['service_radius_m'];
            if ($radius < 100 || $radius > 50000) {
                $this->api_response->error('validation_error', 'Radius layanan 100–50000 meter.', 422);
                return;
            }
            $fields['service_radius_m'] = $radius;
        }

        if (array_key_exists('timezone', $body)) {
            $timezone = trim((string) $body['timezone']);
            if (!in_array($timezone, timezone_identifiers_list(), TRUE)) {
                $this->api_response->error('validation_error', 'Zona waktu tidak valid.', 422);
                return;
            }
            $fields['timezone'] = $timezone;
        }

        if (array_key_exists('location_mode', $body)) {
            $mode = strtolower(trim((string) $body['location_mode']));
            if (!in_array($mode, array('fixed', 'realtime'), TRUE)) {
                $this->api_response->error('validation_error', 'location_mode harus fixed atau realtime.', 422);
                return;
            }
            $fields['location_mode'] = $mode;
        }

        if (!$is_driver) {
            foreach (array('internal_delivery_base' => 100000000, 'internal_delivery_per_km' => 100000000) as $fee_key => $fee_max) {
                if (!array_key_exists($fee_key, $body)) {
                    continue;
                }
                if (!is_numeric($body[$fee_key])) {
                    $this->api_response->error('validation_error', $fee_key . ' tidak valid.', 422);
                    return;
                }
                $fee_value = round((float) $body[$fee_key], 2);
                if ($fee_value < 0 || $fee_value > $fee_max) {
                    $this->api_response->error('validation_error', $fee_key . ' tidak valid.', 422);
                    return;
                }
                $fields[$fee_key] = $fee_value;
            }
            $fulfill_keys = array('fulfill_pickup', 'fulfill_delivery', 'fulfill_internal');
            $fulfill_given = array();
            foreach ($fulfill_keys as $key) {
                if (array_key_exists($key, $body)) {
                    $fulfill_given[$key] = $this->api_validation->bool_value($body[$key]) ? 1 : 0;
                }
            }
            if ($fulfill_given) {
                $merged = array(
                    'fulfill_pickup' => array_key_exists('fulfill_pickup', $fulfill_given)
                        ? $fulfill_given['fulfill_pickup']
                        : (int) ($account['fulfill_pickup'] ?? 1),
                    'fulfill_delivery' => array_key_exists('fulfill_delivery', $fulfill_given)
                        ? $fulfill_given['fulfill_delivery']
                        : (int) ($account['fulfill_delivery'] ?? 1),
                    'fulfill_internal' => array_key_exists('fulfill_internal', $fulfill_given)
                        ? $fulfill_given['fulfill_internal']
                        : (int) ($account['fulfill_internal'] ?? 0),
                );
                if (!$merged['fulfill_pickup'] && !$merged['fulfill_delivery'] && !$merged['fulfill_internal']) {
                    $this->api_response->error(
                        'validation_error',
                        'Pilih minimal satu metode pemenuhan.',
                        422
                    );
                    return;
                }
                foreach ($fulfill_given as $key => $value) {
                    $fields[$key] = $value;
                }
            }
        }

        if (array_key_exists('is_active', $body)) {
            $active = $this->api_validation->bool_value($body['is_active']);
            $fields['is_active'] = $active ? 1 : 0;
            $fields['active_until'] = $active
                ? gmdate('Y-m-d H:i:s', time() + 86400)
                : NULL;
        }

        foreach (array('avatar_media_id', 'cover_media_id') as $media_field) {
            if (!array_key_exists($media_field, $body)) {
                continue;
            }
            $media_id = (int) $body[$media_field];
            if ($media_id > 0 && !$this->sek_account_model->media_belongs_to($media_id, $this->api_auth->user_id())) {
                $this->api_response->error('validation_error', 'Media tidak ditemukan.', 422, array($media_field => 'Tidak valid.'));
                return;
            }
            $fields[$media_field] = $media_id > 0 ? $media_id : NULL;
        }

        if ($fields) {
            $this->sek_account_model->update((int) $account['account_id'], $fields);
        }

        if (isset($body['location']) && is_array($body['location'])) {
            $location = $body['location'];
            if (!$this->valid_lat(isset($location['lat']) ? $location['lat'] : NULL)
                || !$this->valid_lng(isset($location['lng']) ? $location['lng'] : NULL)) {
                $this->api_response->error('validation_error', 'Lokasi lat/lng tidak valid.', 422);
                return;
            }
            $this->sek_account_model->set_location(
                (int) $account['account_id'],
                (float) $location['lat'],
                (float) $location['lng'],
                isset($location['address']) ? (string) $location['address'] : (isset($fields['address']) ? $fields['address'] : NULL),
                isset($location['source']) ? (string) $location['source'] : 'manual'
            );
        }

        $fresh = $this->sek_account_model->find((int) $account['account_id']);
        $fresh['role'] = $role;
        $payload = $this->account_payload($fresh, TRUE);
        $location_row = $this->sek_account_model->location((int) $account['account_id']);
        if (is_array($location_row)) {
            $payload['location'] = array(
                'lat' => (float) $location_row['lat'],
                'lng' => (float) $location_row['lng'],
                'address' => $location_row['address'],
                'source' => (string) $location_row['source'],
                'updated_at' => $this->utc($location_row['updated_at']),
            );
        }
        $this->api_response->ok(array('account' => $payload));
    }

    private function archive_account($account)
    {
        $role = $this->sek_account_model->member_role((int) $account['account_id'], $this->api_auth->user_id());
        if ($role !== 'owner') {
            $this->api_response->error('forbidden', 'Hanya owner yang dapat mengarsipkan akun.', 403);
            return;
        }
        if ((string) $account['type_code'] === 'personal') {
            $this->api_response->error('unprocessable', 'Akun personal tidak dapat diarsipkan.', 422);
            return;
        }
        $this->sek_account_model->update((int) $account['account_id'], array('status' => 'archived', 'is_online' => 0));
        $this->db->where('account_id', (int) $account['account_id'])->delete('sek_account_presence');
        $this->api_response->ok(array('status' => 'archived'));
    }

    private function account_context_for($account_id)
    {
        $account = $this->sek_account_model->find($account_id);
        if (!is_array($account) || (string) $account['status'] === 'archived') {
            $this->api_response->error('not_found', 'Akun tidak ditemukan.', 404);
            return NULL;
        }
        if ($this->sek_account_model->member_role($account_id, $this->api_auth->user_id()) === NULL) {
            $this->api_response->error('forbidden', 'Anda tidak memiliki akses ke akun ini.', 403);
            return NULL;
        }
        return $account;
    }
}
