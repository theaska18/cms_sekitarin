<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Accounts, members, profiles, and locations for Sekitar. */
class Sek_account_model extends CI_Model
{
    public function types($active_only = TRUE)
    {
        if ($active_only) {
            $this->db->where('is_active', 1);
        }
        return $this->db->order_by('sort_order', 'ASC')->get('sek_account_type')->result_array();
    }

    public function type($type_code)
    {
        return $this->db->where('type_code', (string) $type_code)
            ->limit(1)
            ->get('sek_account_type')
            ->row_array();
    }

    public function find($account_id)
    {
        return $this->db->select('a.*, t.label_id, t.label_en, t.allows_presence, t.allows_services, '
                . '(SELECT MAX(l.updated_at) FROM sek_account_location l WHERE l.account_id = a.account_id) AS location_updated_at, '
                . '(SELECT p.updated_at FROM sek_account_presence p WHERE p.account_id = a.account_id) AS presence_updated_at, '
                . '(SELECT MAX(d.last_seen_at) FROM sek_device d WHERE d.user_id = a.user_id AND d.revoked_at IS NULL) AS device_seen_at, u.identity_status, ')
            ->from('sek_account a')
            ->join('sek_account_type t', 't.type_code = a.type_code', 'inner')
            ->join('sek_user u', 'u.user_id = a.user_id', 'inner')
            ->where('a.account_id', (int) $account_id)
            ->limit(1)
            ->get()
            ->row_array();
    }

    public function personal_for_user($user_id)
    {
        return $this->db->select('a.*, t.label_id, t.label_en, t.allows_presence, t.allows_services, '
                . '(SELECT MAX(l.updated_at) FROM sek_account_location l WHERE l.account_id = a.account_id) AS location_updated_at, '
                . '(SELECT p.updated_at FROM sek_account_presence p WHERE p.account_id = a.account_id) AS presence_updated_at, '
                . '(SELECT MAX(d.last_seen_at) FROM sek_device d WHERE d.user_id = a.user_id AND d.revoked_at IS NULL) AS device_seen_at, u.identity_status, ')
            ->from('sek_account a')
            ->join('sek_account_type t', 't.type_code = a.type_code', 'inner')
            ->join('sek_user u', 'u.user_id = a.user_id', 'inner')
            ->where('a.user_id', (int) $user_id)
            ->where('a.type_code', 'personal')
            ->where('a.status', 'active')
            ->limit(1)
            ->get()
            ->row_array();
    }

    public function list_for_user($user_id)
    {
        return $this->db->select('a.*, t.label_id, t.label_en, t.allows_presence, t.allows_services, m.role, '
                . '(SELECT MAX(l.updated_at) FROM sek_account_location l WHERE l.account_id = a.account_id) AS location_updated_at, '
                . '(SELECT p.updated_at FROM sek_account_presence p WHERE p.account_id = a.account_id) AS presence_updated_at, '
                . '(SELECT MAX(d.last_seen_at) FROM sek_device d WHERE d.user_id = a.user_id AND d.revoked_at IS NULL) AS device_seen_at, u.identity_status, ')
            ->from('sek_account a')
            ->join('sek_account_member m', 'm.account_id = a.account_id AND m.status = \'active\'', 'inner')
            ->join('sek_account_type t', 't.type_code = a.type_code', 'inner')
            ->join('sek_user u', 'u.user_id = a.user_id', 'inner')
            ->where('m.user_id', (int) $user_id)
            ->where('a.status !=', 'archived')
            ->order_by('a.type_code = \'personal\'', 'DESC', FALSE)
            ->order_by('a.created_at', 'ASC')
            ->get()
            ->result_array();
    }

    public function member_role($account_id, $user_id)
    {
        $row = $this->db->select('role')
            ->where('account_id', (int) $account_id)
            ->where('user_id', (int) $user_id)
            ->where('status', 'active')
            ->limit(1)
            ->get('sek_account_member')
            ->row_array();
        return is_array($row) ? (string) $row['role'] : NULL;
    }

    public function permission_keys()
    {
        return array('orders', 'catalog', 'finance', 'outlets', 'staff', 'shifts', 'bookings');
    }

    public function default_permissions($role)
    {
        if (in_array((string) $role, array('owner', 'manager'), TRUE)) {
            return $this->permission_keys();
        }
        if ((string) $role === 'cashier') return array('orders', 'catalog', 'shifts', 'bookings');
        if ((string) $role === 'courier') return array('orders');
        return array('orders', 'catalog', 'bookings');
    }

    public function member_permissions($account_id, $user_id)
    {
        $row = $this->db->select('role, permissions')
            ->where('account_id', (int) $account_id)
            ->where('user_id', (int) $user_id)
            ->where('status', 'active')->limit(1)
            ->get('sek_account_member')->row_array();
        if (!is_array($row)) return array();
        $role = (string) $row['role'];
        if ($role === 'owner' || $role === 'manager') return $this->permission_keys();
        if (isset($row['permissions']) && trim((string) $row['permissions']) !== '') {
            $allowed = $this->permission_keys();
            $out = array();
            foreach (explode(',', (string) $row['permissions']) as $key) {
                $key = trim($key);
                if (in_array($key, $allowed, TRUE) && !in_array($key, $out, TRUE)) $out[] = $key;
            }
            return $out;
        }
        return $this->default_permissions($role);
    }

    public function member_can($account_id, $user_id, $permission)
    {
        return in_array((string) $permission, $this->member_permissions($account_id, $user_id), TRUE);
    }

    public function primary_account($user_id)
    {
        $row = $this->db->select('a.account_id')
            ->from('sek_account a')
            ->join('sek_account_member m', 'm.account_id = a.account_id AND m.status = \'active\'', 'inner')
            ->where('m.user_id', (int) $user_id)
            ->where('a.status', 'active')
            ->order_by('a.type_code = \'personal\'', 'DESC', FALSE)
            ->order_by('a.created_at', 'ASC')
            ->limit(1)
            ->get()
            ->row_array();
        return is_array($row) ? (int) $row['account_id'] : NULL;
    }

    public function normalize_handle($handle)
    {
        $handle = strtolower(trim((string) $handle));
        return ltrim($handle, '@');
    }

    public function valid_handle($handle)
    {
        return (bool) preg_match('/^[a-z0-9._]{3,40}$/', $this->normalize_handle($handle));
    }

    public function find_by_handle($handle, $scope = NULL)
    {
        $this->db->select('a.*, t.label_id, t.label_en, t.allows_presence, t.allows_services, '
                . '(SELECT MAX(l.updated_at) FROM sek_account_location l WHERE l.account_id = a.account_id) AS location_updated_at, '
                . '(SELECT p.updated_at FROM sek_account_presence p WHERE p.account_id = a.account_id) AS presence_updated_at, '
                . '(SELECT MAX(d.last_seen_at) FROM sek_device d WHERE d.user_id = a.user_id AND d.revoked_at IS NULL) AS device_seen_at, u.identity_status')
            ->from('sek_account a')
            ->join('sek_account_type t', 't.type_code = a.type_code', 'inner')
            ->join('sek_user u', 'u.user_id = a.user_id', 'inner')
            ->where('a.handle', $this->normalize_handle($handle));
        if ($scope !== NULL) {
            $this->db->where('a.handle_scope', (string) $scope);
        }
        return $this->db->order_by('a.type_code = \'personal\'', 'DESC', FALSE)
            ->limit(1)
            ->get()
            ->row_array();
    }

    public function find_all_by_handle($handle)
    {
        return $this->db->select('a.*, t.label_id, t.label_en, t.allows_presence, t.allows_services, '
                . '(SELECT MAX(l.updated_at) FROM sek_account_location l WHERE l.account_id = a.account_id) AS location_updated_at, '
                . '(SELECT p.updated_at FROM sek_account_presence p WHERE p.account_id = a.account_id) AS presence_updated_at, '
                . '(SELECT MAX(d.last_seen_at) FROM sek_device d WHERE d.user_id = a.user_id AND d.revoked_at IS NULL) AS device_seen_at, u.identity_status')
            ->from('sek_account a')
            ->join('sek_account_type t', 't.type_code = a.type_code', 'inner')
            ->join('sek_user u', 'u.user_id = a.user_id', 'inner')
            ->where('a.handle', $this->normalize_handle($handle))
            ->where('a.status', 'active')
            ->order_by('a.type_code = \'personal\'', 'DESC', FALSE)
            ->limit(10)
            ->get()
            ->result_array();
    }

    public function handle_scope_for_type($type_code)
    {
        return (string) $type_code === 'personal' ? 'personal' : 'business';
    }

    public function handle_exists($handle, $scope = NULL)
    {
        $this->db->where('handle', $this->normalize_handle($handle));
        if ($scope !== NULL) {
            $this->db->where('handle_scope', (string) $scope);
        }
        return $this->db->count_all_results('sek_account') > 0;
    }

    /**
     * Document requirements for business verification, per account type.
     *
     * Drivers/couriers are the first enabled group (vehicle documents). New
     * business types only need a new entry here plus the columns that store
     * their documents; the API, worker and CMS list are already generic.
     * Returns NULL when the type has no verification flow yet.
     */
    public function business_verify_requirements($type_code)
    {
        $type = (string) $type_code;
        if (strpos($type, 'driver_') === 0 || $type === 'courier') {
            return array(
                'kind' => 'vehicle',
                'plate_required' => TRUE,
                'documents' => array(
                    'stnk_media_id' => 'STNK',
                    'vehicle_photo_media_id' => 'Foto kendaraan (plat terlihat)',
                    'vehicle_selfie_media_id' => 'Selfie dengan kendaraan',
                ),
            );
        }
        // TODO: food/service businesses (NIB, permit, storefront photo, ...).
        return NULL;
    }

    public function suggest_handle($seed, $scope = 'personal')
    {
        $base = strtolower((string) $seed);
        $base = preg_replace('/[^a-z0-9._]+/', '', $base);
        $base = trim($base, '._');
        if (strlen($base) < 3) {
            $base = 'user' . $base;
        }
        $base = substr($base, 0, 32);
        $candidate = $base;
        $attempt = 0;
        while ($this->handle_exists($candidate, $scope) && $attempt < 20) {
            $attempt++;
            $candidate = substr($base, 0, 32) . substr(bin2hex(random_bytes(3)), 0, 4);
        }
        return $candidate;
    }

    /**
     * Create a business account with owner membership and base location.
     * Returns the new account_id or NULL.
     */
    public function create($user_id, $data)
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->trans_start();
        $this->db->insert('sek_account', array(
            'user_id' => (int) $user_id,
            'type_code' => (string) $data['type_code'],
            'handle' => strtolower((string) $data['handle']),
            'handle_scope' => $this->handle_scope_for_type((string) $data['type_code']),
            'display_name' => (string) $data['display_name'],
            'bio' => isset($data['bio']) ? $data['bio'] : NULL,
            'phone' => isset($data['phone']) ? $data['phone'] : NULL,
            'address' => isset($data['address']) ? $data['address'] : NULL,
            'unit_label' => isset($data['unit_label']) ? $data['unit_label'] : NULL,
            'vehicle_plate' => isset($data['vehicle_plate']) ? mb_substr(trim((string) $data['vehicle_plate']), 0, 20) : NULL,
            'service_radius_m' => isset($data['service_radius_m']) ? (int) $data['service_radius_m'] : 5000,
            'location_mode' => isset($data['location_mode']) ? (string) $data['location_mode'] : 'fixed',
            'timezone' => isset($data['timezone']) ? (string) $data['timezone'] : 'Asia/Jakarta',
            'is_online' => 0,
            'is_active' => 1,
            'active_until' => gmdate('Y-m-d H:i:s', time() + 86400),
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ));
        $account_id = (int) $this->db->insert_id();

        $this->db->insert('sek_account_member', array(
            'account_id' => $account_id,
            'user_id' => (int) $user_id,
            'role' => 'owner',
            'status' => 'active',
            'created_at' => $now,
        ));

        if (isset($data['lat'], $data['lng'])) {
            $this->db->query(
                'INSERT INTO sek_account_location (account_id, location, address, source, updated_at) '
                . 'VALUES (?, ST_SRID(POINT(?, ?), 4326), ?, ?, ?)',
                array(
                    $account_id,
                    (float) $data['lng'],
                    (float) $data['lat'],
                    isset($data['address']) ? $data['address'] : NULL,
                    isset($data['source']) ? (string) $data['source'] : 'manual',
                    $now,
                )
            );
        }

        $this->db->trans_complete();
        if ($this->db->trans_status() === FALSE) {
            return NULL;
        }
        if (isset($data['lat'], $data['lng'])) {
            $this->load->model('sek_area_model');
            $this->sek_area_model->assign_account($account_id);
        }
        return $account_id;
    }

    public function update($account_id, $fields)
    {
        if (!$fields) {
            return TRUE;
        }
        $fields['updated_at'] = gmdate('Y-m-d H:i:s');
        return $this->db->where('account_id', (int) $account_id)
            ->update('sek_account', $fields);
    }

    public function set_location($account_id, $lat, $lng, $address = NULL, $source = 'manual')
    {
        $result = $this->db->query(
            'INSERT INTO sek_account_location (account_id, location, address, source, updated_at) '
            . 'VALUES (?, ST_SRID(POINT(?, ?), 4326), ?, ?, ?) '
            . (db_is_postgres()
                ? 'ON CONFLICT (account_id) DO UPDATE SET location = EXCLUDED.location, address = EXCLUDED.address, source = EXCLUDED.source, updated_at = EXCLUDED.updated_at'
                : 'ON DUPLICATE KEY UPDATE location = VALUES(location), address = VALUES(address), source = VALUES(source), updated_at = VALUES(updated_at)'),
            array(
                (int) $account_id,
                (float) $lng,
                (float) $lat,
                $address,
                (string) $source,
                gmdate('Y-m-d H:i:s'),
            )
        );
        if ($result) {
            $this->load->model('sek_area_model');
            $this->sek_area_model->assign_account((int) $account_id);
        }
        return $result;
    }

    public function location($account_id)
    {
        return $this->db->select(geo_lat_expr('location') . ' AS lat, ' . geo_lng_expr('location') . ' AS lng, address, source, updated_at')
            ->where('account_id', (int) $account_id)
            ->limit(1)
            ->get('sek_account_location')
            ->row_array();
    }

    public function active_account_ids_for_user($user_id)
    {
        if ((int) $user_id <= 0) {
            return array();
        }
        $rows = $this->db->select('account_id')
            ->where('user_id', (int) $user_id)
            ->where('status', 'active')
            ->get('sek_account')
            ->result_array();
        $ids = array();
        foreach ($rows as $row) {
            $ids[] = (int) $row['account_id'];
        }
        return $ids;
    }

    public function blocked_between($account_a, $account_b)
    {
        if ((int) $account_a <= 0 || (int) $account_b <= 0) {
            return FALSE;
        }
        $count = $this->db->where('blocker_account_id', (int) $account_a)
            ->where('blocked_account_id', (int) $account_b)
            ->count_all_results('sek_block');
        if ($count > 0) {
            return TRUE;
        }
        return $this->db->where('blocker_account_id', (int) $account_b)
            ->where('blocked_account_id', (int) $account_a)
            ->count_all_results('sek_block') > 0;
    }

    public function blocked_account_ids($account_id)
    {
        if ((int) $account_id <= 0) {
            return array();
        }
        $rows = $this->db->select('blocked_account_id AS account_id')
            ->where('blocker_account_id', (int) $account_id)
            ->get('sek_block')
            ->result_array();
        $rows2 = $this->db->select('blocker_account_id AS account_id')
            ->where('blocked_account_id', (int) $account_id)
            ->get('sek_block')
            ->result_array();
        $ids = array();
        foreach (array_merge($rows, $rows2) as $row) {
            $ids[(int) $row['account_id']] = (int) $row['account_id'];
        }
        return array_values($ids);
    }

    public function hours($account_id)
    {
        return $this->db->where('account_id', (int) $account_id)
            ->order_by('weekday', 'ASC')
            ->get('sek_account_hours')
            ->result_array();
    }

    public function replace_hours($account_id, $rows)
    {
        $this->db->trans_start();
        $this->db->where('account_id', (int) $account_id)->delete('sek_account_hours');
        foreach ($rows as $row) {
            $this->db->insert('sek_account_hours', array(
                'account_id' => (int) $account_id,
                'weekday' => (int) $row['weekday'],
                'open_time' => (string) $row['open_time'],
                'close_time' => (string) $row['close_time'],
                'is_closed' => !empty($row['is_closed']) ? 1 : 0,
            ));
        }
        $this->db->trans_complete();
        return $this->db->trans_status();
    }

    public function members($account_id)
    {
        return $this->db->select('m.account_id, m.user_id, m.role, m.status, m.commission_percent, m.permissions, m.created_at, '
                . 'u.email, u.display_name')
            ->from('sek_account_member m')
            ->join('sek_user u', 'u.user_id = m.user_id', 'inner')
            ->where('m.account_id', (int) $account_id)
            ->order_by('m.role = \'owner\'', 'DESC', FALSE)
            ->order_by('m.created_at', 'ASC')
            ->get()
            ->result_array();
    }

    public function member_detail($account_id, $user_id)
    {
        return $this->db->select('m.account_id, m.user_id, m.role, m.status, m.commission_percent, m.permissions, m.created_at, '
                . 'u.email, u.display_name')
            ->from('sek_account_member m')
            ->join('sek_user u', 'u.user_id = m.user_id', 'inner')
            ->where('m.account_id', (int) $account_id)
            ->where('m.user_id', (int) $user_id)
            ->limit(1)
            ->get()
            ->row_array();
    }

    public function member_row($account_id, $user_id)
    {
        return $this->db->where('account_id', (int) $account_id)
            ->where('user_id', (int) $user_id)
            ->limit(1)
            ->get('sek_account_member')
            ->row_array();
    }

    public function upsert_member($account_id, $user_id, $role)
    {
        $now = gmdate('Y-m-d H:i:s');
        $existing = $this->member_row($account_id, $user_id);
        if (is_array($existing)) {
            return $this->db->where('account_id', (int) $account_id)
                ->where('user_id', (int) $user_id)
                ->update('sek_account_member', array('role' => (string) $role, 'status' => 'active'));
        }
        return $this->db->insert('sek_account_member', array(
            'account_id' => (int) $account_id,
            'user_id' => (int) $user_id,
            'role' => (string) $role,
            'status' => 'active',
            'created_at' => $now,
        ));
    }

    public function remove_member($account_id, $user_id)
    {
        return $this->db->where('account_id', (int) $account_id)
            ->where('user_id', (int) $user_id)
            ->update('sek_account_member', array('status' => 'removed'));
    }

    public function search($query, $limit = 20, $viewer_account_id = NULL)
    {
        $like = $this->db->escape_like_str(mb_strtolower((string) $query));
        $blocked = $this->blocked_account_ids($viewer_account_id);
        $this->db->select('a.*, t.label_id, t.label_en, u.identity_status, '
                . '(SELECT MAX(l.updated_at) FROM sek_account_location l WHERE l.account_id = a.account_id) AS location_updated_at, '
                . '(SELECT p.updated_at FROM sek_account_presence p WHERE p.account_id = a.account_id) AS presence_updated_at, '
                . '(SELECT MAX(d.last_seen_at) FROM sek_device d WHERE d.user_id = a.user_id AND d.revoked_at IS NULL) AS device_seen_at, u.identity_status')
            ->from('sek_account a')
            ->join('sek_account_type t', 't.type_code = a.type_code', 'inner')
            ->join('sek_user u', 'u.user_id = a.user_id', 'inner')
            ->where('a.status', 'active')
            ->group_start()
                ->like('LOWER(a.handle)', $like, 'both', FALSE)
                ->or_like('LOWER(a.display_name)', $like, 'both', FALSE)
            ->group_end();
        if ($blocked) {
            $this->db->where_not_in('a.account_id', $blocked);
        }
        return $this->db->order_by('a.verified_at IS NULL', 'ASC', FALSE)
            ->order_by('a.display_name', 'ASC')
            ->limit(max(1, min(20, (int) $limit)))
            ->get()
            ->result_array();
    }

    public function presence($account_id)
    {
        return $this->db->select('p.account_id, ' . geo_lat_expr('p.location') . ' AS lat, ' . geo_lng_expr('p.location') . ' AS lng, '
                . 'p.accuracy_m, p.heading, p.speed_mps, p.is_online, p.updated_at')
            ->where('p.account_id', (int) $account_id)
            ->limit(1)
            ->get('sek_account_presence p')
            ->row_array();
    }

    public function upsert_presence($account_id, $lat, $lng, $accuracy, $heading, $speed)
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->trans_start();
        $this->db->query(
            'INSERT INTO sek_account_presence (account_id, location, accuracy_m, heading, speed_mps, is_online, updated_at) '
            . 'VALUES (?, ST_SRID(POINT(?, ?), 4326), ?, ?, ?, 1, ?) '
            . (db_is_postgres()
                ? 'ON CONFLICT (account_id) DO UPDATE SET location = EXCLUDED.location, accuracy_m = EXCLUDED.accuracy_m, heading = EXCLUDED.heading, speed_mps = EXCLUDED.speed_mps, is_online = 1, updated_at = EXCLUDED.updated_at'
                : 'ON DUPLICATE KEY UPDATE location = VALUES(location), accuracy_m = VALUES(accuracy_m), heading = VALUES(heading), speed_mps = VALUES(speed_mps), is_online = 1, updated_at = VALUES(updated_at)'),
            array(
                (int) $account_id,
                (float) $lng,
                (float) $lat,
                $accuracy !== NULL ? (int) $accuracy : NULL,
                $heading !== NULL ? (int) $heading : NULL,
                $speed !== NULL ? (float) $speed : NULL,
                $now,
            )
        );
        $this->db->where('account_id', (int) $account_id)
            ->update('sek_account', array('is_online' => 1, 'updated_at' => $now));
        $this->db->trans_complete();
        return $this->db->trans_status();
    }

    /**
     * Flag a fake/impossible location. Drivers are blocked from accepting
     * orders for [block_hours] hours so spoofing cannot be used to grab trips.
     */
    public function flag_location_suspect($account_id, $reason, $block_hours = 0)
    {
        $now = gmdate('Y-m-d H:i:s');
        $fields = array(
            'location_suspect' => 1,
            'location_suspect_at' => $now,
            'location_suspect_reason' => mb_substr((string) $reason, 0, 120),
            'updated_at' => $now,
        );
        if ((int) $block_hours > 0) {
            $fields['location_block_until'] = gmdate('Y-m-d H:i:s', time() + ((int) $block_hours * 3600));
            $fields['location_block_reason'] = mb_substr((string) $reason, 0, 120);
        }
        $this->db->where('account_id', (int) $account_id)->update('sek_account', $fields);
        return $this->db->affected_rows() >= 0;
    }

    /** True when the driver is still inside the 24-hour GPS block window. */
    public function location_blocked($account)
    {
        return is_array($account)
            && !empty($account['location_block_until'])
            && (string) $account['location_block_until'] > gmdate('Y-m-d H:i:s');
    }

    public function delete_presence($account_id)
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->trans_start();
        $this->db->where('account_id', (int) $account_id)->delete('sek_account_presence');
        $this->db->where('account_id', (int) $account_id)
            ->update('sek_account', array('is_online' => 0, 'updated_at' => $now));
        $this->db->trans_complete();
        return $this->db->trans_status();
    }

    /**
     * Nearby business POIs plus live presence, merged and sorted by distance.
     * Coordinates use MySQL's SRID 4326 axis order: POINT(longitude, latitude).
     */
    public function nearby($lat, $lng, $radius_m, $types, $online_only, $blocked_ids, $limit, $include_realtime = TRUE, $query = '')
    {
        $distance_sql = 'ST_Distance_Sphere(%s.location, ST_SRID(POINT(?, ?), 4326))';
        $base = array((float) $lng, (float) $lat);

        $place_sql = 'SELECT a.account_id, a.user_id, a.type_code, a.handle, a.display_name, a.bio, a.area_id, a.unit_label, a.avatar_media_id, '
            . 'a.is_online, a.is_active, a.active_until, a.location_mode, a.verified_at, a.business_verify_status, a.location_suspect, a.service_radius_m, t.label_id, t.label_en, u.identity_status, '
            . geo_lat_expr('l.location') . ' AS lat, ' . geo_lng_expr('l.location') . ' AS lng, '
            . sprintf($distance_sql, 'l') . ' AS distance_m, \'place\' AS source, NULL AS last_seen_at '
            . 'FROM sek_account a '
            . 'INNER JOIN sek_account_type t ON t.type_code = a.type_code '
            . 'INNER JOIN sek_user u ON u.user_id = a.user_id '
            . 'INNER JOIN sek_account_location l ON l.account_id = a.account_id '
            . 'WHERE a.status = \'active\' AND a.type_code <> \'personal\' '
            . 'AND ' . sprintf($distance_sql, 'l') . ' <= ?';
        if (!$include_realtime) {
            $place_sql .= ' AND a.location_mode = \'fixed\'';
        }
        $params = array_merge($base, $base, array((int) $radius_m));
        if ($types) {
            $place_sql .= ' AND a.type_code IN (' . implode(',', array_fill(0, count($types), '?')) . ')';
            $params = array_merge($params, $types);
        }
        if ($blocked_ids) {
            $place_sql .= ' AND a.account_id NOT IN (' . implode(',', array_fill(0, count($blocked_ids), '?')) . ')';
            $params = array_merge($params, $blocked_ids);
        }
        if ($query !== '') {
            // Match name, handle, description and address so a keyword search
            // finds businesses that are not already on screen.
            $like = '%' . mb_strtolower($query) . '%';
            $place_sql .= ' AND (LOWER(a.display_name) LIKE ? OR LOWER(a.handle) LIKE ?'
                . ' OR LOWER(COALESCE(a.bio, \'\')) LIKE ? OR LOWER(COALESCE(a.address, \'\')) LIKE ?)';
            $params = array_merge($params, array($like, $like, $like, $like));
        }
        $place_sql .= ' ORDER BY distance_m ASC LIMIT ?';
        $params[] = (int) $limit;

        $presence_sql = 'SELECT a.account_id, a.user_id, a.type_code, a.handle, a.display_name, a.bio, a.area_id, a.unit_label, a.avatar_media_id, '
            . 'a.is_online, a.is_active, a.active_until, a.location_mode, a.verified_at, a.business_verify_status, a.location_suspect, a.service_radius_m, t.label_id, t.label_en, u.identity_status, '
            . geo_lat_expr('p.location') . ' AS lat, ' . geo_lng_expr('p.location') . ' AS lng, '
            . sprintf($distance_sql, 'p') . ' AS distance_m, \'live\' AS source, p.updated_at AS last_seen_at '
            . 'FROM sek_account a '
            . 'INNER JOIN sek_account_type t ON t.type_code = a.type_code '
            . 'INNER JOIN sek_user u ON u.user_id = a.user_id '
            . 'INNER JOIN sek_account_presence p ON p.account_id = a.account_id '
            . 'WHERE a.status = \'active\' AND t.allows_presence = 1 AND p.is_online = 1 '
            . 'AND p.updated_at >= ' . db_ago_expr(5, 'MINUTE') . ' '
            . 'AND ' . sprintf($distance_sql, 'p') . ' <= ?';
        $presence_params = array_merge($base, $base, array((int) $radius_m));
        if ($types) {
            $presence_sql .= ' AND a.type_code IN (' . implode(',', array_fill(0, count($types), '?')) . ')';
            $presence_params = array_merge($presence_params, $types);
        }
        if ($blocked_ids) {
            $presence_sql .= ' AND a.account_id NOT IN (' . implode(',', array_fill(0, count($blocked_ids), '?')) . ')';
            $presence_params = array_merge($presence_params, $blocked_ids);
        }
        if ($query !== '') {
            $like = '%' . mb_strtolower($query) . '%';
            $presence_sql .= ' AND (LOWER(a.display_name) LIKE ? OR LOWER(a.handle) LIKE ?'
                . ' OR LOWER(COALESCE(a.bio, \'\')) LIKE ? OR LOWER(COALESCE(a.address, \'\')) LIKE ?)';
            $presence_params = array_merge($presence_params, array($like, $like, $like, $like));
        }
        $presence_sql .= ' ORDER BY distance_m ASC LIMIT ?';
        $presence_params[] = (int) $limit;

        // With online=1 only fresh presence is relevant; base POIs would show
        // stale online flags for accounts whose presence stopped updating.
        $places = $online_only ? array() : $this->db->query($place_sql, $params)->result_array();
        $presence = $include_realtime
            ? $this->db->query($presence_sql, $presence_params)->result_array()
            : array();

        $merged = array();
        foreach ($places as $row) {
            $merged[(int) $row['account_id']] = $row;
        }
        foreach ($presence as $row) {
            $merged[(int) $row['account_id']] = $row;
        }
        $rows = array_values($merged);
        usort($rows, function ($left, $right) {
            return (float) $left['distance_m'] <=> (float) $right['distance_m'];
        });
        return array_slice($rows, 0, (int) $limit);
    }

    /** Account id => nearest distance for accounts inside the radius. */
    /** Driver accounts currently holding an active chat order. */
    public function busy_order_account_ids($account_ids)
    {
        $ids = array_values(array_filter(array_map('intval', (array) $account_ids)));
        if (!$ids) {
            return array();
        }
        $rows = $this->db->select('driver_account_id')
            ->where_in('driver_account_id', $ids)
            ->where_in('status', array('mengirim', 'terkirim', 'ditawar', 'disetujui', 'batal_diminta'))
            ->group_by('driver_account_id')
            ->get('sek_chat_order')->result_array();
        $busy = array();
        foreach ($rows as $row) {
            $busy[(int) $row['driver_account_id']] = TRUE;
        }
        return $busy;
    }

    public function nearby_account_distances($lat, $lng, $radius_m, $limit = 500)
    {
        $rows = $this->db->query(
            'SELECT account_id, MIN(distance_m) AS distance_m FROM ('
            . 'SELECT account_id, ST_Distance_Sphere(location, ST_SRID(POINT(?, ?), 4326)) AS distance_m '
            . 'FROM sek_account_location '
            . 'WHERE ST_Distance_Sphere(location, ST_SRID(POINT(?, ?), 4326)) <= ? '
            . 'UNION ALL '
            . 'SELECT account_id, ST_Distance_Sphere(location, ST_SRID(POINT(?, ?), 4326)) AS distance_m '
            . 'FROM sek_account_presence '
            . 'WHERE is_online = 1 AND updated_at >= ' . db_ago_expr(5, 'MINUTE') . ' '
            . 'AND ST_Distance_Sphere(location, ST_SRID(POINT(?, ?), 4326)) <= ? '
            . ') AS nearby GROUP BY account_id ORDER BY distance_m ASC LIMIT ?',
            array(
                (float) $lng,
                (float) $lat,
                (float) $lng,
                (float) $lat,
                (int) $radius_m,
                (float) $lng,
                (float) $lat,
                (float) $lng,
                (float) $lat,
                (int) $radius_m,
                (int) $limit,
            )
        )->result_array();
        $distances = array();
        foreach ($rows as $row) {
            $distances[(int) $row['account_id']] = (float) $row['distance_m'];
        }
        return $distances;
    }

    /** Account ids that have a base point or fresh presence inside the radius. */
    public function nearby_account_ids($lat, $lng, $radius_m, $limit = 500)
    {
        $rows = $this->db->query(
            'SELECT account_id FROM sek_account_location '
            . 'WHERE ST_Distance_Sphere(location, ST_SRID(POINT(?, ?), 4326)) <= ? '
            . 'UNION '
            . 'SELECT account_id FROM sek_account_presence '
            . 'WHERE is_online = 1 AND updated_at >= ' . db_ago_expr(5, 'MINUTE') . ' '
            . 'AND ST_Distance_Sphere(location, ST_SRID(POINT(?, ?), 4326)) <= ? '
            . 'LIMIT ?',
            array(
                (float) $lng,
                (float) $lat,
                (int) $radius_m,
                (float) $lng,
                (float) $lat,
                (int) $radius_m,
                (int) $limit,
            )
        )->result_array();
        $ids = array();
        foreach ($rows as $row) {
            $ids[] = (int) $row['account_id'];
        }
        return $ids;
    }

    public function media_belongs_to($media_id, $user_id)
    {
        return $this->db->where('media_id', (int) $media_id)
            ->where('owner_user_id', (int) $user_id)
            ->count_all_results('sek_media') > 0;
    }

    public function follow_stats($account_ids)
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $account_ids))));
        $result = array();
        foreach ($ids as $id) {
            $result[$id] = array('followers_count' => 0, 'following_count' => 0);
        }
        if (!$ids) {
            return $result;
        }
        $rows = $this->db->select('following_account_id, COUNT(*) AS total')
            ->where_in('following_account_id', $ids)
            ->group_by('following_account_id')
            ->get('sek_follow')->result_array();
        foreach ($rows as $row) {
            $id = (int) $row['following_account_id'];
            if (isset($result[$id])) {
                $result[$id]['followers_count'] = (int) $row['total'];
            }
        }
        $rows = $this->db->select('follower_account_id, COUNT(*) AS total')
            ->where_in('follower_account_id', $ids)
            ->group_by('follower_account_id')
            ->get('sek_follow')->result_array();
        foreach ($rows as $row) {
            $id = (int) $row['follower_account_id'];
            if (isset($result[$id])) {
                $result[$id]['following_count'] = (int) $row['total'];
            }
        }
        return $result;
    }

    public function is_following($follower_account_id, $following_account_id)
    {
        if ((int) $follower_account_id <= 0 || (int) $following_account_id <= 0) {
            return FALSE;
        }
        return $this->db->where('follower_account_id', (int) $follower_account_id)
            ->where('following_account_id', (int) $following_account_id)
            ->count_all_results('sek_follow') > 0;
    }

    public function follow($follower_account_id, $following_account_id)
    {
        if ($this->is_following($follower_account_id, $following_account_id)) {
            return TRUE;
        }
        return $this->db->insert('sek_follow', array(
            'follower_account_id' => (int) $follower_account_id,
            'following_account_id' => (int) $following_account_id,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ));
    }

    public function unfollow($follower_account_id, $following_account_id)
    {
        return $this->db->where('follower_account_id', (int) $follower_account_id)
            ->where('following_account_id', (int) $following_account_id)
            ->delete('sek_follow');
    }

    public function following_account_ids_for_user($user_id)
    {
        if ((int) $user_id <= 0) {
            return array();
        }
        $rows = $this->db->select('f.following_account_id')
            ->distinct()
            ->from('sek_follow f')
            ->join('sek_account a', 'a.account_id = f.follower_account_id', 'inner')
            ->where('a.user_id', (int) $user_id)
            ->where('a.status', 'active')
            ->get()->result_array();
        $ids = array();
        foreach ($rows as $row) {
            $ids[] = (int) $row['following_account_id'];
        }
        return $ids;
    }

    public function follows_any_account_of_user($user_id, $following_account_id)
    {
        if ((int) $user_id <= 0 || (int) $following_account_id <= 0) {
            return FALSE;
        }
        return $this->db->from('sek_follow f')
            ->join('sek_account a', 'a.account_id = f.follower_account_id', 'inner')
            ->where('a.user_id', (int) $user_id)
            ->where('a.status', 'active')
            ->where('f.following_account_id', (int) $following_account_id)
            ->count_all_results() > 0;
    }

    public function following_account_ids_for_account($follower_account_id)
    {
        if ((int) $follower_account_id <= 0) {
            return array();
        }
        $rows = $this->db->select('following_account_id')
            ->where('follower_account_id', (int) $follower_account_id)
            ->get('sek_follow')->result_array();
        $ids = array();
        foreach ($rows as $row) {
            $ids[] = (int) $row['following_account_id'];
        }
        return $ids;
    }

    private function apply_follow_search($query)
    {
        $query = trim((string) $query);
        if ($query === '') {
            return;
        }
        $like = $this->db->escape_like_str(mb_strtolower($query));
        $this->db->group_start()
            ->like('LOWER(a.display_name)', $like, 'both', FALSE)
            ->or_like('LOWER(a.handle)', $like, 'both', FALSE)
            ->group_end();
    }

    public function followers_for($account_id, $limit = 50, $offset = 0, $query = '')
    {
        $this->db->select('a.*, t.label_id, t.label_en, t.allows_presence, t.allows_services, u.identity_status, f.created_at AS followed_at')
            ->from('sek_follow f')
            ->join('sek_account a', 'a.account_id = f.follower_account_id', 'inner')
            ->join('sek_account_type t', 't.type_code = a.type_code', 'inner')
            ->join('sek_user u', 'u.user_id = a.user_id', 'inner')
            ->where('f.following_account_id', (int) $account_id)
            ->where('a.status', 'active');
        $this->apply_follow_search($query);
        return $this->db->order_by('f.created_at', 'DESC')
            ->limit(max(1, min(101, (int) $limit + 1)))
            ->offset(max(0, (int) $offset))
            ->get()->result_array();
    }

    public function following_for($account_id, $limit = 50, $offset = 0, $query = '')
    {
        $this->db->select('a.*, t.label_id, t.label_en, t.allows_presence, t.allows_services, u.identity_status, f.created_at AS followed_at')
            ->from('sek_follow f')
            ->join('sek_account a', 'a.account_id = f.following_account_id', 'inner')
            ->join('sek_account_type t', 't.type_code = a.type_code', 'inner')
            ->join('sek_user u', 'u.user_id = a.user_id', 'inner')
            ->where('f.follower_account_id', (int) $account_id)
            ->where('a.status', 'active');
        $this->apply_follow_search($query);
        return $this->db->order_by('f.created_at', 'DESC')
            ->limit(max(1, min(101, (int) $limit + 1)))
            ->offset(max(0, (int) $offset))
            ->get()->result_array();
    }

    /**
     * All active accounts owned by the same users as the viewer's saved
     * contacts. Saving a person's personal account therefore also includes
     * their business accounts for feed, live and visibility checks.
     */
    public function contact_account_ids_expanded($user_id)
    {
        if ((int) $user_id <= 0) {
            return array();
        }
        $saved_rows = $this->db->select('account_id')
            ->where('owner_user_id', (int) $user_id)
            ->get('sek_contact')->result_array();
        $saved = array();
        foreach ((array) $saved_rows as $row) {
            $saved[] = (int) $row['account_id'];
        }
        if (!$saved) {
            return array();
        }
        $owner_rows = $this->db->select('user_id')->distinct()
            ->where_in('account_id', $saved)
            ->get('sek_account')->result_array();
        $owner_ids = array();
        foreach ((array) $owner_rows as $row) {
            $owner_ids[] = (int) $row['user_id'];
        }
        if (!$owner_ids) {
            return array();
        }
        $rows = $this->db->select('account_id')
            ->where_in('user_id', $owner_ids)
            ->where('status', 'active')
            ->get('sek_account')->result_array();
        $ids = array();
        foreach ((array) $rows as $row) {
            $ids[] = (int) $row['account_id'];
        }
        return array_values(array_unique($ids));
    }
}
