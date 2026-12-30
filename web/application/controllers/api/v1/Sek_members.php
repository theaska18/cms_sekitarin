<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Staff management for business accounts. */
class Sek_members extends Sek_api_base
{
    public function index($account_id = 0)
    {
        if (!$this->require_method(array('GET', 'POST'))) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $account = $this->accessible_account((int) $account_id);
        if ($account === NULL) {
            return;
        }
        $role = $this->sek_account_model->member_role((int) $account['account_id'], $this->api_auth->user_id());

        if (strtoupper((string) $this->input->method(TRUE)) === 'GET') {
            $data = array();
            foreach ($this->sek_account_model->members((int) $account['account_id']) as $row) {
                $data[] = $this->member_payload($row);
            }
            $this->api_response->ok(array('data' => $data));
            return;
        }

        if ($role !== 'owner') {
            $this->api_response->error('forbidden', 'Hanya owner yang dapat menambah anggota.', 403);
            return;
        }
        $this->add_member($account);
    }

    public function show($account_id = 0, $user_id = 0)
    {
        if (!$this->require_method(array('PATCH', 'DELETE'))) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $account = $this->accessible_account((int) $account_id);
        if ($account === NULL) {
            return;
        }
        if ($this->sek_account_model->member_role((int) $account['account_id'], $this->api_auth->user_id()) !== 'owner') {
            $this->api_response->error('forbidden', 'Hanya owner yang dapat mengubah anggota.', 403);
            return;
        }
        $member = $this->sek_account_model->member_row((int) $account['account_id'], (int) $user_id);
        if (!is_array($member)) {
            $this->api_response->error('not_found', 'Anggota tidak ditemukan.', 404);
            return;
        }
        if ((string) $member['role'] === 'owner') {
            $this->api_response->error('unprocessable', 'Owner tidak dapat diubah atau dihapus.', 422);
            return;
        }

        if (strtoupper((string) $this->input->method(TRUE)) === 'DELETE') {
            $this->sek_account_model->remove_member((int) $account['account_id'], (int) $user_id);
            $this->api_response->ok(array('status' => 'removed'));
            return;
        }

        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $new_role = isset($body['role']) ? strtolower(trim((string) $body['role'])) : (string) $member['role'];
        if (!in_array($new_role, array('manager', 'staff', 'cashier', 'courier'), TRUE)) {
            $this->api_response->error('validation_error', 'Role harus manager, staff, cashier, atau courier.', 422);
            return;
        }
        $status = isset($body['status']) ? strtolower(trim((string) $body['status'])) : (string) $member['status'];
        if (!in_array($status, array('active', 'removed'), TRUE)) {
            $this->api_response->error('validation_error', 'Status tidak valid.', 422);
            return;
        }
        $update_member = array('role' => $new_role, 'status' => $status);
        if (array_key_exists('permissions', $body)) {
            $allowed_perms = $this->sek_account_model->permission_keys();
            $raw_perms = is_array($body['permissions']) ? $body['permissions'] : explode(',', (string) $body['permissions']);
            $perms = array();
            foreach ($raw_perms as $perm) {
                $perm = trim((string) $perm);
                if (in_array($perm, $allowed_perms, TRUE) && !in_array($perm, $perms, TRUE)) $perms[] = $perm;
            }
            $update_member['permissions'] = count($perms) ? implode(',', $perms) : NULL;
        }
        if (array_key_exists('commission_percent', $body)) {
            $commission = round((float) $body['commission_percent'], 2);
            if ($commission < 0 || $commission > 100) {
                $this->api_response->error('validation_error', 'Komisi harus 0–100.', 422);
                return;
            }
            $update_member['commission_percent'] = $commission;
        }
        $this->db->where('account_id', (int) $account['account_id'])
            ->where('user_id', (int) $user_id)
            ->update('sek_account_member', $update_member);
        $fresh = $this->sek_account_model->member_detail((int) $account['account_id'], (int) $user_id);
        $this->api_response->ok(array('member' => $this->member_payload($fresh)));
    }

    private function add_member($account)
    {
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $email = isset($body['email']) ? strtolower(trim((string) $body['email'])) : '';
        $role = isset($body['role']) ? strtolower(trim((string) $body['role'])) : 'staff';
        $commission = isset($body['commission_percent']) ? round((float) $body['commission_percent'], 2) : 0.0;
        if ($commission < 0 || $commission > 100) {
            $this->api_response->error('validation_error', 'Komisi harus 0–100.', 422);
            return;
        }
        $permissions_value = NULL;
        if (array_key_exists('permissions', $body)) {
            $allowed_perms = $this->sek_account_model->permission_keys();
            $raw_perms = is_array($body['permissions']) ? $body['permissions'] : explode(',', (string) $body['permissions']);
            $perms = array();
            foreach ($raw_perms as $perm) {
                $perm = trim((string) $perm);
                if (in_array($perm, $allowed_perms, TRUE) && !in_array($perm, $perms, TRUE)) $perms[] = $perm;
            }
            $permissions_value = count($perms) ? implode(',', $perms) : NULL;
        }
        $errors = array();
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email tidak valid.';
        }
        if (!in_array($role, array('manager', 'staff', 'cashier', 'courier'), TRUE)) {
            $errors['role'] = 'Role harus manager, staff, cashier, atau courier.';
        }
        if ($errors) {
            $this->api_response->error('validation_error', 'Data anggota tidak valid.', 422, $errors);
            return;
        }
        $user = $this->sek_user_model->find_by_email($email);
        if (!is_array($user) || (string) $user['status'] !== 'active') {
            $this->api_response->error('not_found', 'Pengguna dengan email tersebut tidak ditemukan.', 404);
            return;
        }
        if ((int) $user['user_id'] === (int) $account['user_id']) {
            $this->api_response->error('unprocessable', 'Owner sudah terdaftar pada akun ini.', 422);
            return;
        }
        $this->sek_account_model->upsert_member((int) $account['account_id'], (int) $user['user_id'], $role);
        $member_update = array('commission_percent' => $commission);
        if (array_key_exists('permissions', $body)) $member_update['permissions'] = $permissions_value;
        $this->db->where('account_id', (int) $account['account_id'])
            ->where('user_id', (int) $user['user_id'])
            ->update('sek_account_member', $member_update);
        $member = $this->sek_account_model->member_detail((int) $account['account_id'], (int) $user['user_id']);
        $this->api_response->json(array('member' => $this->member_payload($member)), 201);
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

    private function member_payload($row)
    {
        $role = (string) $row['role'];
        $permissions = $this->sek_account_model->member_permissions((int) $row['account_id'], (int) $row['user_id']);
        if (!$permissions && isset($row['permissions'])) {
            // fallback for rows without account_id in payload
            $permissions = $this->sek_account_model->default_permissions($role);
        }
        return array(
            'user_id' => (int) $row['user_id'],
            'email' => (string) $row['email'],
            'display_name' => (string) $row['display_name'],
            'role' => (string) $row['role'],
            'status' => (string) $row['status'],
            'commission_percent' => isset($row['commission_percent']) ? (float) $row['commission_percent'] : 0.0,
            'permissions' => $permissions,
            'created_at' => $this->utc($row['created_at']),
        );
    }

    /** POST internal helper: record a staff activity. */
    public function activity_log($account_id, $user_id, $action, $detail = NULL)
    {
        $this->db->insert('sek_staff_activity', array(
            'account_id' => (int) $account_id,
            'user_id' => (int) $user_id,
            'action' => (string) $action,
            'detail' => $detail !== NULL ? mb_substr((string) $detail, 0, 255) : NULL,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ));
    }

    /** GET /accounts/{id}/activity — staff activity log for owner/manager. */
    public function activity($account_id = 0)
    {
        if (!$this->require_method('GET') || !$this->require_auth()) return;
        $account = $this->accessible_account((int) $account_id);
        if ($account === NULL) return;
        if (!in_array($this->sek_account_model->member_role((int) $account_id, $this->api_auth->user_id()), array('owner', 'manager'), TRUE)
            && !$this->sek_account_model->member_can((int) $account_id, $this->api_auth->user_id(), 'shifts')) {
            $this->api_response->error('forbidden', 'Hanya pemilik atau manajer yang dapat melihat aktivitas.', 403);
            return;
        }
        $rows = $this->db->select('a.*, u.display_name')
            ->from('sek_staff_activity a')
            ->join('sek_user u', 'u.user_id = a.user_id', 'left')
            ->where('a.account_id', (int) $account_id)
            ->order_by('a.activity_id', 'DESC')->limit(100)->get()->result_array();
        $data = array();
        foreach ($rows as $row) {
            $data[] = array(
                'activity_id' => (int) $row['activity_id'],
                'user_id' => (int) $row['user_id'],
                'display_name' => (string) ($row['display_name'] ?? ''),
                'action' => (string) $row['action'],
                'detail' => $row['detail'],
                'created_at' => $this->utc($row['created_at']),
            );
        }
        $this->api_response->ok(array('data' => $data));
    }

    /** GET/POST /accounts/{id}/shifts — staff attendance clock in/out. */
    public function shifts($account_id = 0)
    {
        if (!$this->require_method(array('GET', 'POST')) || !$this->require_auth()) return;
        $account = $this->accessible_account((int) $account_id);
        if ($account === NULL) return;
        $user_id = (int) $this->api_auth->user_id();
        $role = $this->sek_account_model->member_role((int) $account_id, $user_id);
        if (strtoupper((string) $this->input->method(TRUE)) === 'GET') {
            $month = trim((string) $this->input->get('month', TRUE));
            if (!preg_match('/^\d{4}-\d{2}$/', $month)) $month = gmdate('Y-m');
            $start = $month . '-01 00:00:00';
            $end = gmdate('Y-m-t 23:59:59', strtotime($month . '-01'));
            $this->db->select('s.*, u.display_name')
                ->from('sek_staff_shift s')
                ->join('sek_user u', 'u.user_id = s.user_id', 'left')
                ->where('s.account_id', (int) $account_id)
                ->where('s.clock_in >=', $start)->where('s.clock_in <=', $end);
            if (!in_array($role, array('owner', 'manager'), TRUE)
                && !$this->sek_account_model->member_can((int) $account_id, $user_id, 'shifts')) {
                $this->db->where('s.user_id', $user_id);
            }
            $rows = $this->db->order_by('s.clock_in', 'DESC')->get()->result_array();
            $data = array();
            $open = NULL;
            foreach ($rows as $row) {
                $item = array(
                    'shift_id' => (int) $row['shift_id'],
                    'user_id' => (int) $row['user_id'],
                    'display_name' => (string) ($row['display_name'] ?? ''),
                    'clock_in' => $this->utc($row['clock_in']),
                    'clock_out' => $row['clock_out'] !== NULL ? $this->utc($row['clock_out']) : NULL,
                    'note' => $row['note'],
                    'is_mine' => (int) $row['user_id'] === $user_id,
                    'clock_in_lat' => isset($row['clock_in_lat']) && $row['clock_in_lat'] !== NULL ? (float) $row['clock_in_lat'] : NULL,
                    'clock_in_lng' => isset($row['clock_in_lng']) && $row['clock_in_lng'] !== NULL ? (float) $row['clock_in_lng'] : NULL,
                    'distance_m' => isset($row['distance_m']) && $row['distance_m'] !== NULL ? (int) $row['distance_m'] : NULL,
                    'within_geofence' => isset($row['within_geofence']) && $row['within_geofence'] !== NULL ? (int) $row['within_geofence'] : NULL,
                );
                if ($row['clock_out'] === NULL && (int) $row['user_id'] === $user_id) $open = $item;
                $data[] = $item;
            }
            $this->api_response->ok(array('month' => $month, 'data' => $data, 'open' => $open));
            return;
        }
        $body = $this->body();
        $action = is_array($body) && isset($body['action']) ? strtolower(trim((string) $body['action'])) : 'in';
        $now = gmdate('Y-m-d H:i:s');
        if ($action === 'in') {
            $open = $this->db->where('account_id', (int) $account_id)->where('user_id', $user_id)
                ->where('clock_out IS NULL', NULL, FALSE)->limit(1)->get('sek_staff_shift')->row_array();
            if (is_array($open)) {
                $this->api_response->error('conflict', 'Anda masih memiliki shift yang belum ditutup.', 409);
                return;
            }
            $note = is_array($body) && isset($body['note']) ? mb_substr(trim((string) $body['note']), 0, 255) : NULL;
            $geo = $this->attendance_geofence($account, is_array($body) ? $body : array());
            if ($geo === FALSE) return;
            $this->db->insert('sek_staff_shift', array(
                'account_id' => (int) $account_id,
                'user_id' => $user_id,
                'clock_in' => $now,
                'note' => $note !== '' ? $note : NULL,
                'clock_in_lat' => $geo['lat'],
                'clock_in_lng' => $geo['lng'],
                'distance_m' => $geo['distance_m'],
                'within_geofence' => $geo['within'] !== NULL ? ($geo['within'] ? 1 : 0) : NULL,
                'created_at' => $now,
            ));
            $this->activity_log((int) $account_id, $user_id, 'clock_in', 'Absen masuk');
            $this->api_response->json(array('shift' => array(
                'shift_id' => (int) $this->db->insert_id(),
                'clock_in' => $this->utc($now),
                'clock_out' => NULL,
            )), 201);
            return;
        }
        $open = $this->db->where('account_id', (int) $account_id)->where('user_id', $user_id)
            ->where('clock_out IS NULL', NULL, FALSE)->order_by('shift_id', 'DESC')->limit(1)
            ->get('sek_staff_shift')->row_array();
        if (!is_array($open)) {
            $this->api_response->error('unprocessable', 'Tidak ada shift aktif.', 422);
            return;
        }
        $geo = $this->attendance_geofence($account, is_array($body) ? $body : array());
        if ($geo === FALSE) return;
        $this->db->where('shift_id', (int) $open['shift_id'])->update('sek_staff_shift', array(
            'clock_out' => $now,
            'clock_out_lat' => $geo['lat'],
            'clock_out_lng' => $geo['lng'],
            'distance_m' => $geo['distance_m'],
            'within_geofence' => $geo['within'] !== NULL ? ($geo['within'] ? 1 : 0) : NULL,
        ));
        $this->activity_log((int) $account_id, $user_id, 'clock_out', 'Absen pulang');
        $this->api_response->ok(array('shift' => array(
            'shift_id' => (int) $open['shift_id'],
            'clock_in' => $this->utc($open['clock_in']),
            'clock_out' => $this->utc($now),
        )));
    }
    /** Validate the optional account geofence for a clock action. */
    private function attendance_geofence($account, $body)
    {
        $lat = isset($body['lat']) && is_numeric($body['lat']) ? (float) $body['lat'] : NULL;
        $lng = isset($body['lng']) && is_numeric($body['lng']) ? (float) $body['lng'] : NULL;
        $aLat = isset($account['attendance_lat']) && $account['attendance_lat'] !== NULL ? (float) $account['attendance_lat'] : NULL;
        $aLng = isset($account['attendance_lng']) && $account['attendance_lng'] !== NULL ? (float) $account['attendance_lng'] : NULL;
        if ($aLat === NULL || $aLng === NULL) {
            return array('lat' => $lat, 'lng' => $lng, 'distance_m' => NULL, 'within' => NULL);
        }
        if ($lat === NULL || $lng === NULL) {
            $this->api_response->error('location_required', 'Lokasi diperlukan untuk absen di lokasi usaha.', 422);
            return FALSE;
        }
        $radius = max(20, (int) ($account['attendance_radius_m'] ?? 150));
        $distance = $this->haversine($lat, $lng, $aLat, $aLng);
        if ($distance > $radius) {
            $this->api_response->error(
                'outside_geofence',
                'Anda berada di luar area absen (' . (int) round($distance) . ' m, maksimal ' . $radius . ' m).',
                422
            );
            return FALSE;
        }
        return array('lat' => $lat, 'lng' => $lng, 'distance_m' => (int) round($distance), 'within' => TRUE);
    }

    private function haversine($lat1, $lng1, $lat2, $lng2)
    {
        $r = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) * sin($dLng / 2);
        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
