<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/**
 * Broadcast jobs (ride/delivery) that any nearby driver can hold and accept.
 *
 * Flow: mencari -> ditahan (60 s, releasable) -> ditugaskan -> menuju_pickup
 * -> diambil -> mengantar -> selesai. Chat orders stay in sek_chat_order.
 */
class Sek_broadcast extends Sek_api_base
{
    private $driver_types = array('driver_mobil', 'driver_motor', 'kurir_makanan');
    private $account_cache = array();
    private $active_statuses = array('ditugaskan', 'menuju_pickup', 'diambil', 'mengantar');

    public function __construct()
    {
        parent::__construct();
        $this->load->library('sek_notifier');
    }

    /** GET /broadcast/nearby (driver) or /broadcast/mine. */
    public function nearby()
    {
        if (!$this->require_method('GET') || !$this->require_auth()) {
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        $now = gmdate('Y-m-d H:i:s');
        $this->release_expired_holds($now);
        $this->expire_stale_jobs($now);
        $this->db->where('status', 'mencari')
            ->where('expires_at >', $now)
            ->where('requester_user_id !=', $user_id)
            ->order_by('created_at', 'DESC')
            ->limit(50);
        $jobs = $this->db->get('sek_broadcast_job')->result_array();
        $driver = $this->driver_account();
        if ($driver === NULL) {
            return; // driver_account() already emitted the error response.
        }
        if ($driver !== NULL) {
            $account_type = (string) $driver['type_code'];
            $jobs = array_values(array_filter($jobs, function ($job) use ($account_type) {
                return in_array($account_type, $this->types_for_job($job), TRUE);
            }));
        }
        if ($driver !== NULL) {
            $point = $this->seek_location((int) $driver['account_id']);
            if (is_array($point)) {
                $jobs = array_values(array_filter($jobs, function ($job) use ($point) {
                    return $this->haversine_m(
                        $point['lat'], $point['lng'],
                        (float) $job['pickup_lat'], (float) $job['pickup_lng']
                    ) <= 25000;
                }));
                usort($jobs, function ($a, $b) use ($point) {
                    $da = $this->haversine_m($point['lat'], $point['lng'],
                        (float) $a['pickup_lat'], (float) $a['pickup_lng']);
                    $db = $this->haversine_m($point['lat'], $point['lng'],
                        (float) $b['pickup_lat'], (float) $b['pickup_lng']);
                    return $da <=> $db;
                });
            }
        }
        $held = $this->db->where('status', 'ditahan')
            ->where('held_by_user_id', $user_id)
            ->where('hold_expires_at >', $now)
            ->order_by('created_at', 'DESC')
            ->limit(1)
            ->get('sek_broadcast_job')
            ->result_array();
        $this->api_response->ok(array(
            'data' => $this->payloads(array_merge($held, $jobs)),
            'held' => $held ? $this->payload($held[0]) : NULL,
        ));
    }

    /** GET /broadcast/mine — jobs assigned to the driver (active + recent). */
    public function mine()
    {
        if (!$this->require_method('GET') || !$this->require_auth()) {
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->release_expired_holds($now);
        $this->expire_stale_jobs($now);
        $rows = $this->db->where('driver_user_id', (int) $this->api_auth->user_id())
            ->or_where('held_by_user_id', (int) $this->api_auth->user_id())
            ->order_by('updated_at', 'DESC')
            ->limit(30)
            ->get('sek_broadcast_job')
            ->result_array();
        $this->api_response->ok(array('data' => $this->payloads($rows)));
    }

    /** GET /broadcast/requester — jobs this user asked for. */
    public function requester()
    {
        if (!$this->require_method('GET') || !$this->require_auth()) {
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->release_expired_holds($now);
        $this->expire_stale_jobs($now);
        $rows = $this->db->where('requester_user_id', (int) $this->api_auth->user_id())
            ->order_by('created_at', 'DESC')
            ->limit(20)
            ->get('sek_broadcast_job')
            ->result_array();
        $this->api_response->ok(array('data' => $this->payloads($rows)));
    }

    public function show($job_id = 0)
    {
        if (!$this->require_method('GET') || !$this->require_auth()) {
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->release_expired_holds($now);
        $this->expire_stale_jobs($now);
        $job = $this->job($job_id);
        if ($job === NULL) {
            return;
        }
        $this->api_response->ok(array('job' => $this->payload($job)));
    }

    /** POST /broadcast — a requester publishes a ride/delivery request. */
    public function create()
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $kind = isset($body['kind']) && (string) $body['kind'] === 'delivery'
            ? 'delivery' : 'ride';
        $pickup_lat = $body['pickup_lat'] ?? NULL;
        $pickup_lng = $body['pickup_lng'] ?? NULL;
        $drop_lat = $body['drop_lat'] ?? NULL;
        $drop_lng = $body['drop_lng'] ?? NULL;
        if (!$this->valid_lat($pickup_lat) || !$this->valid_lng($pickup_lng)
            || !$this->valid_lat($drop_lat) || !$this->valid_lng($drop_lng)) {
            $this->api_response->error('validation_error', 'Titik awal/tujuan tidak valid.', 422);
            return;
        }
        $price = isset($body['price']) && $body['price'] !== ''
            ? (float) $body['price'] : NULL;
        if ($price !== NULL && $price < 0) {
            $this->api_response->error('validation_error', 'Harga tidak valid.', 422);
            return;
        }
        $vehicle = isset($body['vehicle']) ? strtolower(trim((string) $body['vehicle'])) : 'motor';
        if (!in_array($vehicle, array('motor', 'mobil', 'kurir'), TRUE)) {
            $vehicle = 'motor';
        }
        $this->load->model('sek_route_model');
        $route = $this->sek_route_model->estimate(
            (float) $pickup_lat,
            (float) $pickup_lng,
            (float) $drop_lat,
            (float) $drop_lng
        );
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_broadcast_job', array(
            'kind' => $kind,
            'vehicle' => $vehicle,
            'order_id' => isset($body['order_id']) ? (int) $body['order_id'] : NULL,
            'requester_user_id' => (int) $this->api_auth->user_id(),
            'requester_account_id' => $this->personal_account_id(),
            'pickup_label' => $this->label($body['pickup_label'] ?? NULL),
            'pickup_lat' => (float) $pickup_lat,
            'pickup_lng' => (float) $pickup_lng,
            'drop_label' => $this->label($body['drop_label'] ?? NULL),
            'drop_lat' => (float) $drop_lat,
            'drop_lng' => (float) $drop_lng,
            'distance_m' => (int) $route['distance_m'],
            'duration_s' => (int) $route['duration_s'],
            'price' => $price,
            'currency_code' => 'IDR',
            'status' => 'mencari',
            'expires_at' => gmdate('Y-m-d H:i:s', time() + 600),
            'created_at' => $now,
            'updated_at' => $now,
        ));
        $job = $this->job((int) $this->db->insert_id());
        if ($job === NULL) {
            $this->api_response->error('server_error', 'Broadcast gagal dibuat.', 500);
            return;
        }
        $this->fan_out($job);
        $this->load->library('sek_realtime');
        $this->sek_realtime->publish_user(
            (int) $job['requester_user_id'],
            'broadcast.updated',
            $this->payload($job)
        );
        $this->api_response->json(array('job' => $this->payload($job)), 201);
    }

    /**
     * POST /orders/{id}/courier — a warung asks nearby couriers to deliver an
     * accepted delivery order. Uses the stored delivery fee as the offer.
     */
    public function order_courier($order_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $order = $this->sek_order_model->find_order((int) $order_id);
        if (!is_array($order)) {
            $this->api_response->error('not_found', 'Order tidak ditemukan.', 404);
            return;
        }
        $role = $this->sek_account_model->member_role(
            (int) $order['provider_account_id'],
            (int) $this->api_auth->user_id()
        );
        if (!in_array($role, array('owner', 'manager'), TRUE)) {
            $this->api_response->error('forbidden', 'Hanya pemilik warung yang dapat memanggil kurir.', 403);
            return;
        }
        if ((string) $order['type'] !== 'food') {
            $this->api_response->error('unprocessable', 'Kurir hanya untuk order makanan.', 422);
            return;
        }
        if (!in_array((string) $order['status'], array('accepted', 'in_progress'), TRUE)) {
            $this->api_response->error('unprocessable', 'Order belum siap dikirim.', 422);
            return;
        }
        if ($order['delivery_lat'] === NULL || $order['delivery_lng'] === NULL) {
            $this->api_response->error('unprocessable', 'Order ini tidak memakai pengantaran.', 422);
            return;
        }
        $existing = $this->db->where('order_id', (int) $order_id)
            ->where_in('status', array('mencari', 'ditahan', 'ditugaskan', 'menuju_pickup', 'diambil', 'mengantar'))
            ->count_all_results('sek_broadcast_job');
        if ($existing > 0) {
            $this->api_response->error('duplicate', 'Kurir sudah diminta untuk order ini.', 409);
            return;
        }
        $shop = $this->sek_account_model->location((int) $order['provider_account_id']);
        if (!is_array($shop) || $shop['lat'] === NULL || $shop['lng'] === NULL) {
            $this->api_response->error('unprocessable', 'Lokasi warung belum diatur.', 422);
            return;
        }
        $this->load->model('sek_route_model');
        $route = $this->sek_route_model->estimate(
            (float) $shop['lat'],
            (float) $shop['lng'],
            (float) $order['delivery_lat'],
            (float) $order['delivery_lng']
        );
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_broadcast_job', array(
            'kind' => 'delivery',
            'order_id' => (int) $order_id,
            'requester_user_id' => (int) $this->api_auth->user_id(),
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
        $job = $this->job((int) $this->db->insert_id());
        if ($job === NULL) {
            $this->api_response->error('server_error', 'Permintaan kurir gagal dibuat.', 500);
            return;
        }
        $this->fan_out($job);
        $this->api_response->json(array('job' => $this->payload($job)), 201);
    }

    /** POST /broadcast/{id}/payment — driver marks the cash payment received. */
    public function payment($job_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $job = $this->job($job_id);
        if ($job === NULL) {
            return;
        }
        if ((int) $job['driver_user_id'] !== (int) $this->api_auth->user_id()) {
            $this->api_response->error('forbidden', 'Hanya driver order ini yang dapat menandai pembayaran.', 403);
            return;
        }
        if (in_array((string) $job['status'], array('batal', 'kedaluwarsa'), TRUE)) {
            $this->api_response->error('unprocessable', 'Order ini sudah dibatalkan.', 422);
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
        $this->db->where('job_id', (int) $job_id)->update('sek_broadcast_job', array(
            'payment_method' => 'cash',
            'payment_status' => $status,
            'paid_at' => $status === 'paid' ? $now : NULL,
            'updated_at' => $now,
        ));
        $fresh = $this->job($job_id);
        $this->notify_requester($fresh, 'broadcast_payment');
        $this->api_response->ok(array('job' => $this->payload($fresh)));
    }

    /** POST /broadcast/{id}/rate — requester rates a completed job. */
    public function rate($job_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $job = $this->job($job_id);
        if ($job === NULL) {
            return;
        }
        if ((int) $job['requester_user_id'] !== (int) $this->api_auth->user_id()) {
            $this->api_response->error('forbidden', 'Hanya pemesan yang dapat menilai.', 403);
            return;
        }
        if ((string) $job['status'] !== 'selesai') {
            $this->api_response->error('unprocessable', 'Order belum selesai.', 422);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $rating = (int) ($body['rating'] ?? 0);
        if ($rating < 1 || $rating > 5) {
            $this->api_response->error('validation_error', 'Rating 1–5.', 422);
            return;
        }
        $note = isset($body['body']) ? trim((string) $body['body']) : '';
        $now = gmdate('Y-m-d H:i:s');
        $this->db->where('job_id', (int) $job_id)->update('sek_broadcast_job', array(
            'rating' => $rating,
            'rating_body' => $note !== '' ? mb_substr($note, 0, 500) : NULL,
            'rated_at' => $now,
            'updated_at' => $now,
        ));
        // Mirror the rating into the driver account reviews so it counts in
        // the profile rating just like chat order ratings.
        if (!empty($job['driver_account_id'])) {
            $reviewOrderId = -(int) $job_id;
            $existing = $this->db->where('account_id', (int) $job['driver_account_id'])
                ->where('user_id', (int) $this->api_auth->user_id())
                ->where('order_id', $reviewOrderId)
                ->limit(1)
                ->get('sek_review')
                ->row_array();
            $fields = array(
                'rating' => $rating,
                'body' => $note !== '' ? mb_substr($note, 0, 500) : NULL,
                'updated_at' => $now,
            );
            if (is_array($existing)) {
                $this->db->where('review_id', (int) $existing['review_id'])
                    ->update('sek_review', $fields);
            } else {
                $this->db->insert('sek_review', array_merge($fields, array(
                    'account_id' => (int) $job['driver_account_id'],
                    'user_id' => (int) $this->api_auth->user_id(),
                    'order_id' => $reviewOrderId,
                    'created_at' => $now,
                )));
            }
        }
        $this->api_response->ok(array('job' => $this->payload($this->job($job_id))));
    }

    /** POST /broadcast/{id}/cancel — the requester stops the search. */
    public function cancel($job_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $job = $this->job($job_id);
        if ($job === NULL) {
            return;
        }
        if ((int) $job['requester_user_id'] !== (int) $this->api_auth->user_id()) {
            $this->api_response->error('forbidden', 'Hanya pemesan yang dapat membatalkan.', 403);
            return;
        }
        if (!in_array((string) $job['status'], array('mencari', 'ditahan', 'ditugaskan', 'menuju_pickup', 'diambil'), TRUE)) {
            $this->api_response->error('unprocessable', 'Order ini tidak dapat dibatalkan.', 422);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->where('job_id', (int) $job_id)->update('sek_broadcast_job', array(
            'status' => 'batal',
            'cancel_code' => 'requester_cancelled',
            'held_by_user_id' => NULL,
            'held_by_account_id' => NULL,
            'hold_expires_at' => NULL,
            'updated_at' => $now,
        ));
        $fresh = $this->job($job_id);
        $this->load->library('sek_realtime');
        if (!empty($fresh['driver_user_id'])) {
            $this->sek_realtime->publish_user(
                (int) $fresh['driver_user_id'],
                'broadcast.updated',
                $this->payload($fresh)
            );
        }
        $this->sek_realtime->publish_user(
            (int) $fresh['requester_user_id'],
            'broadcast.updated',
            $this->payload($fresh)
        );
        $this->api_response->ok(array('job' => $this->payload($fresh)));
    }

    /** POST /broadcast/{id}/hold — swipe right keeps the job for 60 seconds. */
    public function hold($job_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $account = $this->driver_account();
        if ($account === NULL) {
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        $now = gmdate('Y-m-d H:i:s');
        $holdJob = $this->job($job_id);
        if (!is_array($holdJob)) {
            return;
        }
        if (!in_array((string) $account['type_code'], $this->types_for_job($holdJob), TRUE)) {
            $this->api_response->error('vehicle_mismatch', 'Tawaran ini untuk jenis kendaraan lain.', 409);
            return;
        }
        $existing = $this->db->where('status', 'ditahan')
            ->where('held_by_user_id', $user_id)
            ->where('hold_expires_at >', $now)
            ->count_all_results('sek_broadcast_job');
        if ($existing > 0) {
            $this->api_response->error('hold_exists', 'Anda masih menahan tawaran lain.', 409);
            return;
        }
        $activeJob = $this->db->where('driver_user_id', $user_id)
            ->where_in('status', $this->active_statuses)
            ->count_all_results('sek_broadcast_job');
        if ($activeJob > 0) {
            $this->api_response->error('driver_busy', 'Selesaikan pengantaran aktif terlebih dahulu.', 409);
            return;
        }
        $this->release_expired_holds($now);
        $this->db->query(
            'UPDATE sek_broadcast_job
             SET status = ?, held_by_user_id = ?, held_by_account_id = ?,
                 hold_expires_at = ?, updated_at = ?
             WHERE job_id = ? AND status = ? AND expires_at > ?',
            array(
                'ditahan', $user_id, (int) $account['account_id'],
                gmdate('Y-m-d H:i:s', time() + 300), $now,
                (int) $job_id, 'mencari', $now,
            )
        );
        if ($this->db->affected_rows() < 1) {
            $this->api_response->error('job_taken', 'Tawaran sudah diambil driver lain.', 409);
            return;
        }
        $job = $this->job($job_id);
        $this->notify_requester($job, 'broadcast_held');
        $this->api_response->ok(array('job' => $this->payload($job)));
    }

    /** POST /broadcast/{id}/release — returns a held job to the pool. */
    public function release($job_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        $now = gmdate('Y-m-d H:i:s');
        $this->db->query(
            'UPDATE sek_broadcast_job
             SET status = ?, held_by_user_id = NULL, held_by_account_id = NULL,
                 hold_expires_at = NULL, expires_at = ?, updated_at = ?
             WHERE job_id = ? AND status = ? AND held_by_user_id = ?',
            array('mencari', gmdate('Y-m-d H:i:s', time() + 600), $now,
                (int) $job_id, 'ditahan', $user_id)
        );
        if ($this->db->affected_rows() < 1) {
            $this->api_response->error('not_held', 'Tawaran tidak sedang Anda tahan.', 409);
            return;
        }
        $job = $this->job($job_id);
        $this->notify_requester($job, 'broadcast_released');
        $this->api_response->ok(array('job' => $this->payload($job)));
    }

    /** POST /broadcast/{id}/accept — commits the held job to this driver. */
    public function accept($job_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $account = $this->driver_account();
        if ($account === NULL) {
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        $now = gmdate('Y-m-d H:i:s');
        $current = $this->job($job_id);
        if (is_array($current)
            && in_array((string) $current['status'], $this->active_statuses, TRUE)
            && (int) $current['driver_user_id'] === $user_id) {
            // Idempotent: repeated taps after a successful accept.
            $this->api_response->ok(array('job' => $this->payload($current)));
            return;
        }
        if (!is_array($current)) {
            $this->api_response->error('not_found', 'Order tidak ditemukan.', 404);
            return;
        }
        if (!in_array((string) $account['type_code'], $this->types_for_job($current), TRUE)) {
            $this->api_response->error('vehicle_mismatch', 'Tawaran ini untuk jenis kendaraan lain.', 409);
            return;
        }
        $busy = $this->db->where('driver_account_id', (int) $account['account_id'])
            ->where_in('status', $this->active_statuses)
            ->count_all_results('sek_broadcast_job');
        if ($busy > 0) {
            $this->api_response->error('driver_busy', 'Selesaikan order aktif terlebih dahulu.', 409);
            return;
        }
        $this->db->query(
            'UPDATE sek_broadcast_job
             SET status = ?, driver_user_id = ?, driver_account_id = ?,
                 held_by_user_id = NULL, held_by_account_id = NULL,
                 hold_expires_at = NULL, updated_at = ?
             WHERE job_id = ? AND status = ? AND held_by_user_id = ?
               AND hold_expires_at > ?',
            array('ditugaskan', $user_id, (int) $account['account_id'], $now,
                (int) $job_id, 'ditahan', $user_id, $now)
        );
        if ($this->db->affected_rows() < 1) {
            $this->api_response->error('hold_expired', 'Waktu menahan tawaran sudah habis.', 409);
            return;
        }
        $job = $this->job($job_id);
        try {
            $this->ensure_conversation($job);
        } catch (Exception $error) {
            // The job is accepted; a chat card failure must not fail the call.
        }
        $this->notify_requester($job, 'broadcast_accepted');
        $this->api_response->ok(array('job' => $this->payload($job)));
    }

    /** POST /broadcast/{id}/status {action: to_pickup|picked|delivering|done|cancel} */
    public function status($job_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $job = $this->job($job_id);
        if ($job === NULL) {
            return;
        }
        $action = (string) ($body['action'] ?? '');
        $now = gmdate('Y-m-d H:i:s');
        $map = array(
            'to_pickup' => array('menuju_pickup', array('ditugaskan')),
            'picked' => array('diambil', array('menuju_pickup')),
            'delivering' => array('mengantar', array('diambil')),
            'done' => array('selesai', array('ditugaskan', 'menuju_pickup', 'diambil', 'mengantar')),
            'cancel' => array('batal', array('ditugaskan', 'menuju_pickup', 'diambil', 'mengantar')),
        );
        if (!isset($map[$action])) {
            $this->api_response->error('validation_error', 'Aksi tidak dikenal.', 422);
            return;
        }
        list($next, $allowed) = $map[$action];
        $is_driver = (int) $job['driver_user_id'] === (int) $this->api_auth->user_id();
        $is_requester = (int) $job['requester_user_id'] === (int) $this->api_auth->user_id();
        if (!$is_driver && !($action === 'cancel' && $is_requester)) {
            $this->api_response->error('forbidden', 'Hanya driver order ini yang dapat mengubah status.', 403);
            return;
        }
        if (!in_array((string) $job['status'], $allowed, TRUE)) {
            $this->api_response->error('invalid_status', 'Status order tidak mendukung aksi ini.', 409);
            return;
        }
        $fields = array('status' => $next, 'updated_at' => $now);
        if ($action === 'picked') {
            $fields['picked_at'] = $now;
        }
        if ($action === 'done') {
            $fields['completed_at'] = $now;
        }
        if ($action === 'cancel') {
            $fields['cancel_code'] = $this->label($body['cancel_code'] ?? 'other');
        }
        $this->db->where('job_id', (int) $job_id)->update('sek_broadcast_job', $fields);
        if ($action === 'done') {
            $this->apply_commission($job);
        }
        $fresh = $this->job($job_id);
        $this->notify_requester($fresh, 'broadcast_' . $action);
        $this->api_response->ok(array('job' => $this->payload($fresh)));
    }

    /** Candidate drivers get a WS event and a push for a new broadcast. */
    private function fan_out($job)
    {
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
        $payload = $this->payload($job);
        $this->load->library('sek_realtime');
        // No push/notification for new offers: drivers open the Offers tab and
        // pick jobs themselves. Only a silent WS event keeps an open list fresh.
        foreach ($rows as $row) {
            $uid = (int) $row['user_id'];
            $this->sek_realtime->publish_user($uid, 'broadcast.created', $payload);
        }
    }

    /**
     * Creates the direct chat (requester personal account <-> driver account)
     * and posts the order summary, so an accepted job behaves like a chat order.
     */
    private function ensure_conversation($job)
    {
        if (!is_array($job) || empty($job['requester_account_id']) || empty($job['driver_account_id'])) {
            return NULL;
        }
        $this->load->model('sek_chat_model');
        $model = $this->sek_chat_model;
        $conversation = $model->find_direct_accounts(
            (int) $job['requester_account_id'],
            (int) $job['driver_account_id']
        );
        if (!is_array($conversation)) {
            $model->create_conversation(
                'direct',
                (int) $job['requester_user_id'],
                NULL,
                array((int) $job['driver_user_id']),
                (int) $job['requester_account_id'],
                (int) $job['driver_account_id']
            );
            $conversation = $model->find_direct_accounts(
                (int) $job['requester_account_id'],
                (int) $job['driver_account_id']
            );
        }
        if (!is_array($conversation)) {
            return NULL;
        }
        // The order card is rendered from GET /conversations/{id}/broadcasts
        // (like chat orders), never stored as a chat message. Tell both sides
        // so their chat list picks the conversation up.
        $this->load->library('sek_realtime');
        $this->sek_realtime->publish_user(
            (int) $job['requester_user_id'],
            'conversation.revived',
            array('conversation_id' => (int) $conversation['conversation_id'])
        );
        $this->sek_realtime->publish_user(
            (int) $job['driver_user_id'],
            'conversation.revived',
            array('conversation_id' => (int) $conversation['conversation_id'])
        );
        $this->sek_realtime->publish(
            (int) $conversation['conversation_id'],
            'broadcast.card',
            array(
                'conversation_id' => (int) $conversation['conversation_id'],
                'job_id' => (int) $job['job_id'],
            )
        );
        return (int) $conversation['conversation_id'];
    }

    /** Deduct the platform commission from the driver payable on completion. */
    private function apply_commission($job)
    {
        $amount = (int) ($job['price'] ?? 0);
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
        $this->db->where('job_id', (int) $job['job_id'])
            ->update('sek_broadcast_job', array('platform_fee' => $fee));
        if ($fee > 0 && (string) ($job['payment_status'] ?? 'unpaid') === 'paid') {
            $this->load->model('sek_ledger_model');
            $this->sek_ledger_model->post('broadcast_commis', (int) $job['job_id'], array(
                array('account' => 'seller_payable', 'debit' => $fee, 'credit' => 0),
                array('account' => 'platform_revenue', 'debit' => 0, 'credit' => $fee),
            ), 'Komisi order driver #' . (int) $job['job_id']);
        }
        return $fee;
    }

    private function notify_requester($job, $event)
    {
        if (!is_array($job)) {
            return;
        }
        $this->load->library('sek_realtime');
        $payload = $this->payload($job);
        $this->sek_realtime->publish_user(
            (int) $job['requester_user_id'],
            'broadcast.updated',
            $payload
        );
        if (!empty($job['driver_user_id'])) {
            $this->sek_realtime->publish_user(
                (int) $job['driver_user_id'],
                'broadcast.updated',
                $payload
            );
        }
        $notify = array(
            'broadcast_accepted' => 'Driver menerima order Anda.',
            'broadcast_to_pickup' => 'Driver menuju titik jemput.',
            'broadcast_picked' => 'Driver sudah mengambil pesanan.',
            'broadcast_delivering' => 'Driver sedang mengantar.',
            'broadcast_done' => 'Order selesai.',
            'broadcast_cancel' => 'Order dibatalkan.',
        );
        if (isset($notify[$event])) {
            $this->load->library('sek_notifier');
            $this->sek_notifier->notify_user(
                (int) $job['requester_user_id'],
                'order_status',
                'Order driver otomatis',
                $notify[$event],
                array(
                    'kind' => 'broadcast',
                    'job_id' => (int) $job['job_id'],
                    'status' => (string) $job['status'],
                )
            );
        }
    }

    private function expire_stale_jobs($now)
    {
        $this->db->query(
            'UPDATE sek_broadcast_job SET status = ?, updated_at = ? '
            . 'WHERE status = ? AND expires_at <= ?',
            array('kedaluwarsa', $now, 'mencari', $now)
        );
    }

    private function release_expired_holds($now)
    {
        $this->db->query(
            'UPDATE sek_broadcast_job
             SET status = ?, held_by_user_id = NULL, held_by_account_id = NULL,
                 hold_expires_at = NULL, updated_at = ?
             WHERE status = ? AND hold_expires_at IS NOT NULL AND hold_expires_at <= ?',
            array('mencari', $now, 'ditahan', $now)
        );
    }

    private function seek_location($account_id)
    {
        $row = $this->sek_account_model->location((int) $account_id);
        if (is_array($row) && $row['lat'] !== NULL && $row['lng'] !== NULL) {
            return array('lat' => (float) $row['lat'], 'lng' => (float) $row['lng']);
        }
        return NULL;
    }

    /** Account types allowed to take a job (vehicle must match). */
    private function types_for_job($job)
    {
        $kind = (string) ($job['kind'] ?? 'ride');
        $vehicle = strtolower((string) ($job['vehicle'] ?? 'motor'));
        if ($kind === 'delivery') {
            return array('kurir_makanan', 'driver_motor');
        }
        if ($vehicle === 'mobil') {
            return array('driver_mobil');
        }
        if ($vehicle === 'kurir') {
            return array('kurir_makanan');
        }
        return array('driver_motor');
    }

    private function haversine_m($lat1, $lng1, $lat2, $lng2)
    {
        $r = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return 2 * $r * asin(min(1, sqrt($a)));
    }

    private function driver_account()
    {
        $account_id = $this->viewer_account_id();
        $account = $this->sek_account_model->find((int) $account_id);
        if (!is_array($account)
            || !in_array((string) $account['type_code'], $this->driver_types, TRUE)
            || (string) $account['status'] !== 'active') {
            $this->api_response->error('driver_required', 'Akun driver/kurir diperlukan.', 403);
            return NULL;
        }
        if ($this->sek_account_model->member_role((int) $account_id, (int) $this->api_auth->user_id()) === NULL) {
            $this->api_response->error('forbidden', 'Anda bukan anggota akun ini.', 403);
            return NULL;
        }
        return $account;
    }

    private function personal_account_id()
    {
        $personal = $this->sek_account_model->primary_account((int) $this->api_auth->user_id());
        return $personal !== NULL ? (int) $personal : $this->viewer_account_id();
    }

    private function job($job_id)
    {
        $job = $this->db->where('job_id', (int) $job_id)
            ->limit(1)
            ->get('sek_broadcast_job')
            ->row_array();
        if (!is_array($job)) {
            $this->api_response->error('not_found', 'Broadcast tidak ditemukan.', 404);
            return NULL;
        }
        return $job;
    }

    /** Broadcast jobs between the two accounts of a direct conversation. */
    public function conversation($conversation_id = 0)
    {
        if (!$this->require_method('GET') || !$this->require_auth()) {
            return;
        }
        $conversation_id = (int) $conversation_id;
        $this->load->model('sek_chat_model');
        if (!$this->sek_chat_model->membership($conversation_id, $this->api_auth->user_id())) {
            $this->api_response->error('not_found', 'Percakapan tidak ditemukan.', 404);
            return;
        }
        $conv = $this->db->where('conversation_id', $conversation_id)
            ->get('sek_conversation')->row_array();
        if (!is_array($conv) || (string) $conv['type'] !== 'direct') {
            $this->api_response->ok(array('data' => array()));
            return;
        }
        $a = (int) $conv['direct_account_a_id'];
        $b = (int) $conv['direct_account_b_id'];
        $rows = $this->db->where(
                "(requester_account_id = $a AND driver_account_id = $b) OR (requester_account_id = $b AND driver_account_id = $a)",
                NULL,
                FALSE
            )
            ->order_by('job_id', 'DESC')->limit(20)
            ->get('sek_broadcast_job')->result_array();
        $out = array();
        foreach ($rows as $row) {
            $out[] = $this->payload($row);
        }
        $this->api_response->ok(array('data' => $out));
    }

    /** Request-scoped account cache to avoid N+1 lookups in list payloads. */
    private function account_cached($id)
    {
        $id = (int) $id;
        if ($id <= 0) {
            return NULL;
        }
        if (!array_key_exists($id, $this->account_cache)) {
            $row = $this->sek_account_model->find($id);
            $this->account_cache[$id] = is_array($row) ? $row : NULL;
        }
        return $this->account_cache[$id];
    }

    private function payload($job)
    {
        $requester = NULL;
        if (!empty($job['requester_account_id'])) {
            $account = $this->account_cached((int) $job['requester_account_id']);
            if (is_array($account)) {
                $requester = array(
                    'account_id' => (int) $account['account_id'],
                    'display_name' => (string) $account['display_name'],
                    'handle' => (string) $account['handle'],
                    'avatar_media_id' => $account['avatar_media_id'] !== NULL ? (int) $account['avatar_media_id'] : NULL,
                );
            }
        }
        $driver_lat = NULL;
        $driver_lng = NULL;
        if (!empty($job['driver_account_id'])) {
            $point = $this->sek_account_model->presence((int) $job['driver_account_id']);
            if (!is_array($point) || $point['lat'] === NULL) {
                $point = $this->sek_account_model->location((int) $job['driver_account_id']);
            }
            if (is_array($point) && $point['lat'] !== NULL && $point['lng'] !== NULL) {
                $driver_lat = (float) $point['lat'];
                $driver_lng = (float) $point['lng'];
            }
        }
        $driver_profile = NULL;
        if (!empty($job['driver_account_id'])) {
            $dacc = $this->account_cached((int) $job['driver_account_id']);
            if (is_array($dacc)) {
                $driver_profile = array(
                    'account_id' => (int) $dacc['account_id'],
                    'display_name' => (string) $dacc['display_name'],
                    'handle' => (string) $dacc['handle'],
                    'avatar_media_id' => $dacc['avatar_media_id'] !== NULL ? (int) $dacc['avatar_media_id'] : NULL,
                    'type_code' => (string) $dacc['type_code'],
                    'is_active' => !empty($dacc['is_active']),
                    'is_online' => !empty($dacc['is_online']),
                );
            }
        }
        $driver_name = is_array($driver_profile)
            ? (string) $driver_profile['display_name'] : NULL;
        $payment_row = NULL;
        if (!in_array((string) $job['status'], array('mencari', 'ditahan'), TRUE)) {
            $payment_row = $this->db->select('channel, status')
                ->where('job_id', (int) $job['job_id'])
                ->order_by('payment_id', 'DESC')->limit(1)
                ->get('sek_payment')->row_array();
        }
        return array(
            'job_id' => (int) $job['job_id'],
            'kind' => (string) $job['kind'],
            'vehicle' => (string) ($job['vehicle'] ?? 'motor'),
            'order_id' => $job['order_id'] !== NULL ? (int) $job['order_id'] : NULL,
            'status' => (string) $job['status'],
            'requester_user_id' => (int) $job['requester_user_id'],
            'requester' => $requester,
            'pickup_label' => $job['pickup_label'],
            'pickup_lat' => (float) $job['pickup_lat'],
            'pickup_lng' => (float) $job['pickup_lng'],
            'drop_label' => $job['drop_label'],
            'drop_lat' => (float) $job['drop_lat'],
            'drop_lng' => (float) $job['drop_lng'],
            'distance_m' => (int) $job['distance_m'],
            'duration_s' => (int) $job['duration_s'],
            'price' => $job['price'] !== NULL ? (float) $job['price'] : NULL,
            'currency' => (string) $job['currency_code'],
            'held_by_me' => (int) $job['held_by_user_id'] === (int) $this->api_auth->user_id(),
            'hold_expires_at' => $job['hold_expires_at'] !== NULL ? $this->utc($job['hold_expires_at']) : NULL,
            'expires_at' => $this->utc($job['expires_at']),
            'is_mine' => (int) $job['driver_user_id'] === (int) $this->api_auth->user_id(),
            'driver_name' => $driver_name,
            'driver' => $driver_profile,
            'driver_lat' => $driver_lat,
            'driver_lng' => $driver_lng,
            'driver_account_id' => $job['driver_account_id'] !== NULL ? (int) $job['driver_account_id'] : NULL,
            'picked_at' => $job['picked_at'] !== NULL ? $this->utc($job['picked_at']) : NULL,
            'completed_at' => $job['completed_at'] !== NULL ? $this->utc($job['completed_at']) : NULL,
            'payment_method' => (string) ($job['payment_method'] ?? 'cash'),
            'payment_status' => (string) ($job['payment_status'] ?? 'unpaid'),
            'platform_fee' => (int) ($job['platform_fee'] ?? 0),
            'payout_status' => (string) ($job['payout_status'] ?? 'pending'),
            'payment_channel' => is_array($payment_row) && !empty($payment_row['channel'])
                ? (string) $payment_row['channel'] : NULL,
            'payment_record_status' => is_array($payment_row) && !empty($payment_row['status'])
                ? (string) $payment_row['status'] : NULL,
            'rating' => isset($job['rating']) && $job['rating'] !== NULL ? (int) $job['rating'] : NULL,
            'rating_body' => isset($job['rating_body']) ? $job['rating_body'] : NULL,
            'created_at' => $this->utc($job['created_at']),
        );
    }

    private function payloads($rows)
    {
        $out = array();
        foreach ($rows as $row) {
            $out[] = $this->payload($row);
        }
        return $out;
    }

    private function summary($job)
    {
        $price = $job['price'] !== NULL
            ? (string) $job['currency_code'] . ' ' . number_format((float) $job['price'], 0, ',', '.')
            : '';
        $km = number_format(((int) $job['distance_m']) / 1000, 1, ',', '.') . ' km';
        return trim($price . ' · ' . $km);
    }

    private function label($value)
    {
        $value = trim((string) $value);
        return $value !== '' ? mb_substr($value, 0, 255) : NULL;
    }
}
