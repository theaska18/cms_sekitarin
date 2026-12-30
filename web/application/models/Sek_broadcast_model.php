<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Shared creation/fan-out for broadcast jobs (ride/delivery). */
class Sek_broadcast_model extends CI_Model
{
    private $driver_types = array('driver_mobil', 'driver_motor', 'kurir_makanan', 'kurir_barang', 'courier');

    public function active_order_courier_count($order_id)
    {
        return (int) $this->db->where('order_id', (int) $order_id)
            ->where_in('status', array('mencari', 'ditahan', 'ditugaskan', 'menuju_pickup', 'diambil', 'mengantar'))
            ->count_all_results('sek_broadcast_job');
    }

    /**
     * Creates a delivery job for an accepted marketplace order. Internal
     * delivery targets only driver accounts owned by the provider's owner.
     */
    public function create_order_courier($order, $requester_user_id)
    {
        $this->load->model('sek_account_model');
        $this->load->model('sek_route_model');
        $order_id = (int) $order['order_id'];
        $shop = $this->sek_account_model->location((int) $order['provider_account_id']);
        if (!is_array($shop) || $shop['lat'] === NULL || $shop['lng'] === NULL) {
            return array('error' => 'shop_location');
        }
        $route = $this->sek_route_model->estimate(
            (float) $shop['lat'],
            (float) $shop['lng'],
            (float) $order['delivery_lat'],
            (float) $order['delivery_lng']
        );
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_broadcast_job', array(
            'code' => $this->unique_code(),
            'kind' => 'delivery',
            'vehicle' => 'kurir',
            'order_id' => (int) $order_id,
            'requester_user_id' => (int) $requester_user_id,
            'requester_account_id' => (int) $order['provider_account_id'],
            'pickup_label' => (string) $order['provider_name'],
            'pickup_lat' => (float) $shop['lat'],
            'pickup_lng' => (float) $shop['lng'],
            'drop_label' => $this->label($order['delivery_address'] ?? NULL),
            'drop_lat' => (float) $order['delivery_lat'],
            'drop_lng' => (float) $order['delivery_lng'],
            'distance_m' => (int) $route['distance_m'],
            'duration_s' => (int) $route['duration_s'],
            'price' => (float) ($order['delivery_fee'] ?? 0),
            'currency_code' => (string) ($order['currency'] ?? 'IDR'),
            'status' => 'mencari',
            'expires_at' => gmdate('Y-m-d H:i:s', time() + 600),
            'created_at' => $now,
            'updated_at' => $now,
        ));
        return array(
            'job_id' => (int) $this->db->insert_id(),
        );
    }

    private function unique_code()
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $code = 'ORD-' . gmdate('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
            if ($this->db->where('code', $code)->count_all_results('sek_broadcast_job') === 0) {
                return $code;
            }
        }
        return 'ORD-' . gmdate('ymdHis') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
    }

    /** Account types allowed to take a job (vehicle must match). */
    public function types_for_job($job)
    {
        $kind = (string) ($job['kind'] ?? 'ride');
        $vehicle = strtolower((string) ($job['vehicle'] ?? 'motor'));
        if ($kind === 'delivery') {
            return array('kurir_makanan', 'kurir_barang', 'courier');
        }
        if ($vehicle === 'mobil') {
            return array('driver_mobil');
        }
        if ($vehicle === 'kurir') {
            return array('kurir_makanan', 'kurir_barang', 'courier');
        }
        return array('driver_motor');
    }

    /** Notify candidate drivers: internal owner user or nearby couriers. */
    public function fan_out($job)
    {
        if (!is_array($job)) {
            return;
        }
        $payload = array(
            'job_id' => (int) $job['job_id'],
            'kind' => (string) $job['kind'],
            'vehicle' => (string) ($job['vehicle'] ?? 'motor'),
            'order_id' => $job['order_id'] !== NULL ? (int) $job['order_id'] : NULL,
            'status' => (string) $job['status'],
            'requester_user_id' => (int) $job['requester_user_id'],
            'created_at' => gmdate('Y-m-d\TH:i:s\Z', strtotime((string) $job['created_at'] . ' UTC')),
        );
        $this->load->library('sek_realtime');
        $fan_types = $this->types_for_job($job);
        $type_ph = implode(',', array_fill(0, count($fan_types), '?'));
        $fan_params = array_merge(
            array((float) $job['pickup_lng'], (float) $job['pickup_lat']),
            $fan_types,
            array('active', (int) $job['requester_user_id'],
                (float) $job['pickup_lng'], (float) $job['pickup_lat'])
        );
        $rows = $this->db->query(
            'SELECT DISTINCT a.user_id,
                    ST_Distance(l.location::geography, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography) AS distance_m
             FROM sek_account a
             INNER JOIN sek_account_location l ON l.account_id = a.account_id
             WHERE a.type_code IN (' . $type_ph . ')
               AND a.status = ?
               AND a.is_active = 1
               AND a.user_id <> ?
               AND ST_Distance(l.location::geography, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography) <= 15000
             ORDER BY distance_m ASC
             LIMIT 80',
            $fan_params
        )->result_array();
        if (!$rows) {
            $rows = $this->db->select('DISTINCT a.user_id', FALSE)
                ->from('sek_account a')
                ->where_in('a.type_code', $fan_types)
                ->where('a.status', 'active')
                ->where('a.is_active', 1)
                ->where('a.user_id !=', (int) $job['requester_user_id'])
                ->limit(80)
                ->get()
                ->result_array();
        }
        foreach ($rows as $row) {
            $uid = (int) $row['user_id'];
            $this->sek_realtime->publish_user($uid, 'broadcast.created', $payload);
        }
        $this->auto_hold_nearest($job, $fan_types);
    }

    /**
     * Auto-dispatch: pre-hold a new job for 60 seconds for the nearest
     * available eligible driver (no active job / no active hold). The rest of
     * the drivers still receive broadcast.created; if the chosen driver does
     * not accept, the existing hold-expiry returns the job to the pool.
     */
    public function auto_hold_nearest($job, $types = NULL)
    {
        if (!is_array($job) || empty($job['job_id'])) return;
        $job_id = (int) $job['job_id'];
        $now = gmdate('Y-m-d H:i:s');
        $types = is_array($types) ? $types : $this->types_for_job($job);
        $type_ph = implode(',', array_fill(0, count($types), '?'));
        $params = array_merge(
            $types,
            array('active', (int) $job['requester_user_id'], $now, $now,
                (float) $job['pickup_lng'], (float) $job['pickup_lat'],
                (float) $job['pickup_lng'], (float) $job['pickup_lat'])
        );
        $candidate = $this->db->query(
            'SELECT a.account_id, a.user_id
             FROM sek_account a
             INNER JOIN sek_account_location l ON l.account_id = a.account_id
             WHERE a.type_code IN (' . $type_ph . ')
               AND a.status = ?
               AND a.is_active = 1
               AND a.user_id <> ?
               AND NOT EXISTS (
                 SELECT 1 FROM sek_broadcast_job j
                 WHERE j.driver_account_id = a.account_id
                   AND j.status IN (\'ditugaskan\',\'menuju_pickup\',\'diambil\',\'mengantar\',\'ditahan\')
                   AND (j.status <> \'ditahan\' OR j.hold_expires_at > ?)
               )
               AND NOT EXISTS (
                 SELECT 1 FROM sek_broadcast_job h
                 WHERE h.held_by_user_id = a.user_id
                   AND h.status = \'ditahan\' AND h.hold_expires_at > ?
               )
               AND ST_Distance(l.location::geography, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography) <= 15000
             ORDER BY ST_Distance(l.location::geography, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography) ASC
             LIMIT 1',
            $params
        )->row_array();
        if (!is_array($candidate)) return;
        $this->db->query(
            'UPDATE sek_broadcast_job
             SET status = ?, held_by_user_id = ?, held_by_account_id = ?,
                 hold_expires_at = ?, updated_at = ?
             WHERE job_id = ? AND status = ? AND expires_at > ?',
            array(
                'ditahan',
                (int) $candidate['user_id'],
                (int) $candidate['account_id'],
                gmdate('Y-m-d H:i:s', time() + 60),
                $now,
                $job_id,
                'mencari',
                $now,
            )
        );
    }

    private function label($value)
    {
        $value = trim((string) $value);
        return $value !== '' ? mb_substr($value, 0, 255) : NULL;
    }
}
