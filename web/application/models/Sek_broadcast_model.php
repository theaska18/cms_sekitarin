<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Shared creation/fan-out for broadcast jobs (ride/delivery). */
class Sek_broadcast_model extends CI_Model
{
    private $driver_types = array('driver_mobil', 'driver_motor', 'kurir_makanan');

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
        $provider = $this->sek_account_model->find((int) $order['provider_account_id']);
        $mode = isset($order['delivery_mode']) && (string) $order['delivery_mode'] === 'internal'
            ? 'internal' : 'external';
        $internal_user_id = ($mode === 'internal' && is_array($provider))
            ? (int) $provider['user_id'] : NULL;
        $route = $this->sek_route_model->estimate(
            (float) $shop['lat'],
            (float) $shop['lng'],
            (float) $order['delivery_lat'],
            (float) $order['delivery_lng']
        );
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_broadcast_job', array(
            'kind' => 'delivery',
            'vehicle' => 'kurir',
            'order_id' => (int) $order_id,
            'requester_user_id' => (int) $requester_user_id,
            'requester_account_id' => (int) $order['provider_account_id'],
            'internal_user_id' => $internal_user_id,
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
            'internal_user_id' => $internal_user_id,
        );
    }

    /** Account types allowed to take a job (vehicle must match). */
    public function types_for_job($job)
    {
        $kind = (string) ($job['kind'] ?? 'ride');
        $vehicle = strtolower((string) ($job['vehicle'] ?? 'motor'));
        if ($kind === 'delivery') {
            if (!empty($job['internal_user_id'])) {
                return $this->driver_types;
            }
            return array('kurir_makanan');
        }
        if ($vehicle === 'mobil') {
            return array('driver_mobil');
        }
        if ($vehicle === 'kurir') {
            return array('kurir_makanan');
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
            'internal' => !empty($job['internal_user_id']),
            'created_at' => $this->utc($job['created_at']),
        );
        $this->load->library('sek_realtime');
        $internal_user_id = !empty($job['internal_user_id']) ? (int) $job['internal_user_id'] : 0;
        if ($internal_user_id > 0) {
            $this->sek_realtime->publish_user($internal_user_id, 'broadcast.created', $payload);
            return;
        }
        if (!empty($job['internal_user_id'])) {
            return;
        }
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
                    ST_Distance_Sphere(l.location, ST_SRID(POINT(?, ?), 4326)) AS distance_m
             FROM sek_account a
             INNER JOIN sek_account_location l ON l.account_id = a.account_id
             WHERE a.type_code IN (' . $type_ph . ')
               AND a.status = ?
               AND a.is_active = 1
               AND a.user_id <> ?
               AND ST_Distance_Sphere(l.location, ST_SRID(POINT(?, ?), 4326)) <= 15000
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
    }

    private function label($value)
    {
        $value = trim((string) $value);
        return $value !== '' ? mb_substr($value, 0, 255) : NULL;
    }
}
