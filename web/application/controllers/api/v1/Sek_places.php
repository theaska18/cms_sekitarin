<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Account base location, live presence, and nearby map queries. */
class Sek_places extends Sek_api_base
{
    public function location($account_id = 0)
    {
        if (!$this->require_method('PUT')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $account = $this->accessible_account((int) $account_id);
        if ($account === NULL) {
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        if (!$this->valid_lat(isset($body['lat']) ? $body['lat'] : NULL)
            || !$this->valid_lng(isset($body['lng']) ? $body['lng'] : NULL)) {
            $this->api_response->error('validation_error', 'lat/lng tidak valid.', 422);
            return;
        }
        $address = isset($body['address']) ? trim((string) $body['address']) : NULL;
        if ($address !== NULL && mb_strlen($address) > 255) {
            $this->api_response->error('validation_error', 'Alamat maksimal 255 karakter.', 422);
            return;
        }
        $source = isset($body['source']) ? strtolower(trim((string) $body['source'])) : 'manual';
        if (!in_array($source, array('manual', 'gps', 'geocode'), TRUE)) {
            $this->api_response->error('validation_error', 'source tidak valid.', 422);
            return;
        }
        $mock = $this->api_validation->bool_value(isset($body['mock_location']) ? $body['mock_location'] : NULL);
        $this->flag_if_suspect($account, $body, $mock, NULL);
        $this->sek_account_model->set_location(
            (int) $account['account_id'],
            (float) $body['lat'],
            (float) $body['lng'],
            $address,
            $source
        );
        $location = $this->sek_account_model->location((int) $account['account_id']);
        $fresh = $this->sek_account_model->find((int) $account['account_id']);
        $this->api_response->ok(array('location' => $this->location_payload($location), 'account' => $this->account_payload($fresh, TRUE)));
    }

    public function presence($account_id = 0)
    {
        if (!$this->require_method(array('GET', 'PUT', 'DELETE'))) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $account = $this->accessible_account((int) $account_id);
        if ($account === NULL) {
            return;
        }
        $method = strtoupper((string) $this->input->method(TRUE));

        if ($method === 'GET') {
            $presence = $this->sek_account_model->presence((int) $account['account_id']);
            $this->api_response->ok(array('presence' => is_array($presence) ? $this->presence_payload($presence) : NULL));
            return;
        }
        if ($method === 'DELETE') {
            $this->sek_account_model->delete_presence((int) $account['account_id']);
            $this->api_response->ok(array('status' => 'offline'));
            return;
        }

        if ((int) $account['allows_presence'] !== 1) {
            $this->api_response->error('unprocessable', 'Tipe akun ini tidak memiliki presence realtime.', 422);
            return;
        }
        if (!$this->location_consent_granted()) {
            $this->api_response->error('forbidden', 'Persetujuan lokasi belum diberikan.', 403);
            return;
        }
        if (!$this->api_auth->rate_limit('presence|' . (int) $account['account_id'], 1, 5, 5)) {
            $this->api_response->error('rate_limited', 'Perbarui presence maksimal sekali per 5 detik.', 429);
            return;
        }

        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        if (!$this->valid_lat(isset($body['lat']) ? $body['lat'] : NULL)
            || !$this->valid_lng(isset($body['lng']) ? $body['lng'] : NULL)) {
            $this->api_response->error('validation_error', 'lat/lng tidak valid.', 422);
            return;
        }
        $accuracy = isset($body['accuracy_m']) ? max(0, min(10000, (int) $body['accuracy_m'])) : NULL;
        $heading = isset($body['heading']) ? max(0, min(359, (int) $body['heading'])) : NULL;
        $speed = isset($body['speed_mps']) ? max(0, min(200, (float) $body['speed_mps'])) : NULL;
        $mock = $this->api_validation->bool_value(isset($body['mock_location']) ? $body['mock_location'] : NULL);

        $previous = $this->sek_account_model->presence((int) $account['account_id']);
        $this->flag_if_suspect($account, $body, $mock, $previous);

        $this->sek_account_model->upsert_presence(
            (int) $account['account_id'],
            (float) $body['lat'],
            (float) $body['lng'],
            $accuracy,
            $heading,
            $speed
        );
        $presence = $this->sek_account_model->presence((int) $account['account_id']);
        $fresh = $this->sek_account_model->find((int) $account['account_id']);
        $this->api_response->ok(array('presence' => $this->presence_payload($presence), 'account' => $this->account_payload($fresh, TRUE)));
    }

    public function nearby()
    {
        if (!$this->require_method('GET')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $lat = $this->input->get('lat', TRUE);
        $lng = $this->input->get('lng', TRUE);
        if (!$this->valid_lat($lat) || !$this->valid_lng($lng)) {
            $this->api_response->error('validation_error', 'Query lat/lng wajib dan valid.', 422);
            return;
        }
        $query = trim((string) $this->input->get('q', TRUE));
        $radius = (int) $this->input->get('radius', TRUE);
        // A keyword search may span far beyond the visible map area.
        $max_radius = $query !== '' ? 50000 : 5000;
        $radius = $radius > 0 ? max(100, min($max_radius, $radius)) : 1000;
        $limit = (int) $this->input->get('limit', TRUE);
        $limit = $limit > 0 ? min(100, $limit) : 50;
        $online_only = $this->api_validation->bool_value($this->input->get('online', TRUE));

        $types = array();
        $raw_types = trim((string) $this->input->get('types', TRUE));
        if ($raw_types !== '') {
            $known = array();
            foreach ($this->sek_account_model->types() as $type) {
                $known[] = (string) $type['type_code'];
            }
            foreach (explode(',', $raw_types) as $type_code) {
                $type_code = strtolower(trim($type_code));
                if ($type_code !== '' && in_array($type_code, $known, TRUE)) {
                    $types[] = $type_code;
                }
            }
            if (!$types) {
                $this->api_response->error('validation_error', 'types tidak valid.', 422);
                return;
            }
        }

        $blocked = $this->sek_account_model->blocked_account_ids($this->viewer_account_id());
        $live_sharing = $this->location_consent_granted();
        $rows = $this->sek_account_model->nearby(
            (float) $lat,
            (float) $lng,
            $radius,
            $types,
            $online_only,
            $blocked,
            $limit,
            $live_sharing,
            $query
        );

        $rows = array_values(array_filter($rows, function ($row) {
            if ((string) $row['type_code'] === 'personal') {
                return TRUE;
            }
            return $this->account_business_available($row);
        }));
        $data = array();
        $viewer_user_id = $this->api_auth->user_id();
        foreach ($rows as $row) {
            $data[] = array(
                'account_id' => (int) $row['account_id'],
                'is_own' => (int) $row['user_id'] === (int) $viewer_user_id,
                'type_code' => (string) $row['type_code'],
                'type_label' => (string) $row['label_id'],
                'handle' => (string) $row['handle'],
                'display_name' => (string) $row['display_name'],
                'bio' => $row['bio'],
                'area_id' => !empty($row['area_id']) ? (int) $row['area_id'] : NULL,
                'unit_label' => isset($row['unit_label']) && $row['unit_label'] !== NULL
                    ? (string) $row['unit_label'] : NULL,
                'avatar_media_id' => $row['avatar_media_id'] !== NULL ? (int) $row['avatar_media_id'] : NULL,
                'lat' => (float) $row['lat'],
                'lng' => (float) $row['lng'],
                'distance_m' => (int) round((float) $row['distance_m']),
                'is_online' => (int) $row['is_online'] === 1,
                'is_active' => $this->account_business_available($row),
                'active_until' => isset($row['active_until']) ? $this->utc($row['active_until']) : NULL,
                'location_mode' => isset($row['location_mode']) ? (string) $row['location_mode'] : 'fixed',
                'source' => (string) $row['source'],
                'order_busy' => isset($this->sek_account_model->busy_order_account_ids(array((int) $row['account_id']))[(int) $row['account_id']]),
                'verified' => $this->account_verified($row),
                'location_suspect' => !empty($row['location_suspect']),
                'last_seen_at' => $this->utc($row['last_seen_at']),
            );
        }
        $this->api_response->ok(array(
            'data' => $data,
            'radius_m' => $radius,
            'live_sharing' => $live_sharing,
            'center' => array('lat' => (float) $lat, 'lng' => (float) $lng),
        ));
    }

    private function accessible_account($account_id)
    {
        $account = $this->sek_account_model->find((int) $account_id);
        if (!is_array($account) || (string) $account['status'] === 'archived') {
            $this->api_response->error('not_found', 'Akun tidak ditemukan.', 404);
            return NULL;
        }
        if ($this->sek_account_model->member_role((int) $account_id, $this->api_auth->user_id()) === NULL) {
            $this->api_response->error('forbidden', 'Anda tidak memiliki akses ke akun ini.', 403);
            return NULL;
        }
        return $account;
    }

    /**
     * Mark the account when the device reports a mocked location or jumps
     * faster than physically possible. Drivers lose the right to accept orders
     * for 24 hours.
     */
    private function flag_if_suspect($account, $body, $mock, $previous)
    {
        $accountId = (int) $account['account_id'];
        $reason = '';
        if ($mock) {
            $reason = 'mock_location';
        } elseif (is_array($previous) && !empty($previous['updated_at'])
            && $previous['lat'] !== NULL && $previous['lng'] !== NULL) {
            $prevTs = strtotime((string) $previous['updated_at'] . ' UTC');
            $elapsed = $prevTs === FALSE ? 0 : (time() - $prevTs);
            if ($elapsed >= 3) {
                $distance = $this->haversine_m(
                    (float) $previous['lat'],
                    (float) $previous['lng'],
                    (float) $body['lat'],
                    (float) $body['lng']
                );
                // 55 m/s is ~198 km/h: impossible for a road vehicle in traffic.
                if (($distance / $elapsed) > 55) {
                    $reason = 'impossible_speed';
                }
            }
        }
        if ($reason === '') {
            return;
        }
        $type = (string) $account['type_code'];
        $isDriver = strpos($type, 'driver_') === 0 || $type === 'courier';
        $this->sek_account_model->flag_location_suspect($accountId, $reason, $isDriver ? 24 : 0);
    }

    private function haversine_m($lat1, $lng1, $lat2, $lng2)
    {
        $r = 6371000.0;
        $d_lat = deg2rad($lat2 - $lat1);
        $d_lng = deg2rad($lng2 - $lng1);
        $a = sin($d_lat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($d_lng / 2) ** 2;
        return 2 * $r * asin(min(1.0, sqrt($a)));
    }

    private function location_consent_granted()
    {
        $row = $this->db->where('user_id', $this->api_auth->user_id())
            ->where('scope', 'location')
            ->order_by('created_at', 'DESC')
            ->limit(1)
            ->get('sek_consent')
            ->row_array();
        return is_array($row) && (int) $row['granted'] === 1;
    }

    private function location_payload($row)
    {
        return array(
            'lat' => (float) $row['lat'],
            'lng' => (float) $row['lng'],
            'address' => $row['address'],
            'source' => (string) $row['source'],
            'updated_at' => $this->utc($row['updated_at']),
        );
    }

    private function presence_payload($row)
    {
        return array(
            'account_id' => (int) $row['account_id'],
            'lat' => (float) $row['lat'],
            'lng' => (float) $row['lng'],
            'accuracy_m' => $row['accuracy_m'] !== NULL ? (int) $row['accuracy_m'] : NULL,
            'heading' => $row['heading'] !== NULL ? (int) $row['heading'] : NULL,
            'speed_mps' => $row['speed_mps'] !== NULL ? (float) $row['speed_mps'] : NULL,
            'is_online' => (int) $row['is_online'] === 1,
            'updated_at' => $this->utc($row['updated_at']),
        );
    }
}
