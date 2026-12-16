<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Live shopping: RTMP/HLS sessions, comments, viewers and pinned products. */
class Sek_live extends Sek_api_base
{
    const VIEWER_WINDOW_SECONDS = 20;

    private function rtmp_base()
    {
        $value = trim((string) getenv('SEK_LIVE_RTMP_URL'));
        if ($value === '') {
            $value = 'rtmp://103.119.63.137:1936/live/';
        }
        return substr($value, -1) === '/' ? $value : $value . '/';
    }

    private function hls_base()
    {
        $value = trim((string) getenv('SEK_LIVE_HLS_URL'));
        if ($value === '') {
            $value = 'https://live.ckamal.com/live/';
        }
        return substr($value, -1) === '/' ? $value : $value . '/';
    }

    private function whep_base()
    {
        $value = trim((string) getenv('SEK_LIVE_WHEP_URL'));
        if ($value === '') {
            $value = 'http://mediamtx:8889/rtc/live/';
        }
        return substr($value, -1) === '/' ? $value : $value . '/';
    }

    private function find_live($live_id)
    {
        $row = $this->db->where('live_id', (int) $live_id)->limit(1)
            ->get('sek_live')->row_array();
        return is_array($row) ? $row : NULL;
    }

    private function host_payload($account_id)
    {
        $account = $this->sek_account_model->find((int) $account_id);
        if (!is_array($account)) {
            return NULL;
        }
        return array(
            'account_id' => (int) $account['account_id'],
            'display_name' => (string) $account['display_name'],
            'handle' => (string) $account['handle'],
            'type_code' => (string) $account['type_code'],
            'avatar_media_id' => !empty($account['avatar_media_id'])
                ? (int) $account['avatar_media_id'] : NULL,
            'verified' => $this->account_verified($account),
            'is_active' => $this->account_is_active($account),
            'currency' => strtoupper((string) ($account['currency_code'] ?? 'IDR')),
        );
    }

    private function product_payload($service)
    {
        $price = (float) $service['price'];
        $discount = isset($service['discount_price']) && $service['discount_price'] !== NULL
            ? (float) $service['discount_price'] : NULL;
        return array(
            'service_id' => (int) $service['service_id'],
            'account_id' => (int) $service['account_id'],
            'name' => (string) $service['name'],
            'description' => isset($service['description']) ? $service['description'] : NULL,
            'price' => $price,
            'discount_price' => $discount,
            'currency' => (string) ($service['currency'] ?? 'IDR'),
            'unit' => (string) ($service['unit'] ?? 'item'),
            'kind' => (string) ($service['kind'] ?? 'product'),
            'image_media_id' => !empty($service['image_media_id'])
                ? (int) $service['image_media_id'] : NULL,
            'track_stock' => (int) ($service['track_stock'] ?? 0) === 1,
            'stock_quantity' => isset($service['stock_quantity']) && $service['stock_quantity'] !== NULL
                ? (int) $service['stock_quantity'] : NULL,
            'is_active' => (int) ($service['is_active'] ?? 1) === 1,
            'is_available_now' => $this->service_available_now($service,
                'Asia/Jakarta'),
        );
    }

    private function products_for($live_id)
    {
        $rows = $this->db->select('lp.pinned, lp.sort_order, lp.service_id')
            ->from('sek_live_product lp')
            ->where('lp.live_id', (int) $live_id)
            ->order_by('lp.pinned', 'DESC')
            ->order_by('lp.sort_order', 'ASC')
            ->order_by('lp.live_product_id', 'ASC')
            ->get()->result_array();
        $products = array();
        foreach ((array) $rows as $row) {
            $service = $this->sek_order_model->find_service((int) $row['service_id']);
            if (!is_array($service)) {
                continue;
            }
            $payload = $this->product_payload($service);
            $payload['pinned'] = (int) $row['pinned'] === 1;
            $products[] = $payload;
        }
        return $products;
    }

    private function viewer_count($live)
    {
        $cutoff = gmdate('Y-m-d H:i:s', time() - self::VIEWER_WINDOW_SECONDS);
        $this->db->where('live_id', (int) $live['live_id'])
            ->where('last_seen_at >=', $cutoff)
            ->where('user_id !=', (int) $live['host_user_id']);
        return (int) $this->db->count_all_results('sek_live_viewer');
    }

    private function order_stats($live_id)
    {
        $row = $this->db->select('COUNT(*) AS order_count, COALESCE(SUM(total), 0) AS gmv', FALSE)
            ->from('sek_order')
            ->where('live_id', (int) $live_id)
            ->where("status <> 'cancelled'", NULL, FALSE)
            ->get()->row_array();
        return array(
            'order_count' => (int) ($row['order_count'] ?? 0),
            'gmv' => (float) ($row['gmv'] ?? 0),
        );
    }

    private function recent_orders($live_id)
    {
        $rows = $this->db->select('o.order_id, o.total, o.currency, o.created_at, a.display_name AS customer_name', FALSE)
            ->from('sek_order o')
            ->join('sek_account a', 'a.account_id = o.customer_account_id', 'left')
            ->where('o.live_id', (int) $live_id)
            ->where("o.status <> 'cancelled'", NULL, FALSE)
            ->order_by('o.order_id', 'DESC')
            ->limit(5)
            ->get()->result_array();
        $orders = array();
        foreach ((array) $rows as $row) {
            $orders[] = array(
                'order_id' => (int) $row['order_id'],
                'customer_name' => !empty($row['customer_name']) ? (string) $row['customer_name'] : NULL,
                'total' => (float) $row['total'],
                'currency' => strtoupper((string) ($row['currency'] ?? 'IDR')),
                'created_at' => $this->utc($row['created_at']),
            );
        }
        return $orders;
    }

    private function comment_payload($row)
    {
        $account = !empty($row['account_id'])
            ? $this->sek_account_model->find((int) $row['account_id']) : NULL;
        $name = is_array($account) ? (string) $account['display_name'] : 'Pengguna';
        $handle = is_array($account) ? (string) $account['handle'] : '';
        $avatar = is_array($account) && !empty($account['avatar_media_id'])
            ? (int) $account['avatar_media_id'] : NULL;
        return array(
            'comment_id' => (int) $row['comment_id'],
            'user_id' => (int) $row['user_id'],
            'account_id' => !empty($row['account_id']) ? (int) $row['account_id'] : NULL,
            'body' => (string) $row['body'],
            'created_at' => $this->utc($row['created_at']),
            'sender' => array(
                'display_name' => $name,
                'handle' => $handle,
                'avatar_media_id' => $avatar,
            ),
        );
    }

    private function payload($live, $include_comments = FALSE, $since_id = 0)
    {
        $user_id = (int) $this->api_auth->user_id();
        $is_host = $user_id === (int) $live['host_user_id'];
        $products = $this->products_for((int) $live['live_id']);
        $pinned = NULL;
        foreach ($products as $product) {
            if (!empty($product['pinned'])) {
                $pinned = $product;
                break;
            }
        }
        $hls_url = $this->hls_base() . $live['stream_key'] . '.m3u8';
        $host = $this->host_payload((int) $live['host_account_id']);
        $viewer_count = $live['status'] === 'live' ? $this->viewer_count($live) : 0;
        $started_ts = strtotime((string) $live['started_at']);
        $ended_ts = !empty($live['ended_at']) ? strtotime((string) $live['ended_at']) : time();
        $duration = ($started_ts !== FALSE && $ended_ts !== FALSE)
            ? max(0, (int) $ended_ts - (int) $started_ts) : 0;
        $stats = $this->order_stats((int) $live['live_id']);
        $payload = array(
            'live_id' => (int) $live['live_id'],
            'title' => (string) $live['title'],
            'description' => isset($live['description']) ? $live['description'] : NULL,
            'status' => (string) $live['status'],
            'hls_url' => $hls_url,
            'viewer_count' => $viewer_count,
            'peak_viewer_count' => max((int) ($live['peak_viewer_count'] ?? 0), $viewer_count),
            'like_count' => (int) ($live['like_count'] ?? 0),
            'duration_seconds' => $duration,
            'order_count' => $stats['order_count'],
            'gmv' => $stats['gmv'],
            'currency' => strtoupper((string) (($host['currency'] ?? 'IDR'))),
            'recent_orders' => $this->recent_orders((int) $live['live_id']),
            'started_at' => $this->utc($live['started_at']),
            'ended_at' => $this->utc($live['ended_at']),
            'host' => $host,
            'is_host' => $is_host,
            'products' => $products,
            'pinned_product' => $pinned,
        );
        if ($is_host) {
            $payload['stream_key'] = (string) $live['stream_key'];
            $payload['rtmp_url'] = $this->rtmp_base();
        }
        if ($include_comments) {
            $this->db->select('*')->from('sek_live_comment')
                ->where('live_id', (int) $live['live_id'])
                ->where('deleted_at IS NULL', NULL, FALSE);
            if ($since_id > 0) {
                $this->db->where('comment_id >', (int) $since_id)
                    ->order_by('comment_id', 'ASC')->limit(50);
                $rows = $this->db->get()->result_array();
            } else {
                $rows = $this->db->order_by('comment_id', 'DESC')->limit(50)
                    ->get()->result_array();
                $rows = array_reverse((array) $rows);
            }
            $comments = array();
            foreach ((array) $rows as $row) {
                $comments[] = $this->comment_payload($row);
            }
            $payload['comments'] = $comments;
        }
        return $payload;
    }

    /** GET /live (active lives) or POST /live (start live as active account). */
    public function index()
    {
        if (!$this->require_method(array('GET', 'POST'))) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) === 'POST') {
            $this->create_live();
            return;
        }
        $rows = $this->db->where('status', 'live')
            ->order_by('started_at', 'DESC')->limit(30)
            ->get('sek_live')->result_array();
        $data = array();
        foreach ((array) $rows as $row) {
            $data[] = $this->payload($row, FALSE, 0);
        }
        $this->api_response->ok(array('data' => $data));
    }

    private function create_live()
    {
        $account = $this->account_context(TRUE);
        if ($account === NULL) {
            return;
        }
        if ((string) $account['type_code'] === 'personal') {
            $this->api_response->error('validation_error', 'Live hanya untuk akun bisnis.', 422);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $title = trim((string) ($body['title'] ?? ''));
        if ($title === '' || mb_strlen($title) > 150) {
            $this->api_response->error('validation_error', 'Judul live wajib diisi (maksimal 150 karakter).', 422);
            return;
        }
        $description = trim((string) ($body['description'] ?? ''));
        if (mb_strlen($description) > 500) {
            $description = mb_substr($description, 0, 500);
        }
        $account_id = (int) $account['account_id'];
        $services = $this->sek_order_model->services($account_id, TRUE);
        $by_id = array();
        foreach ((array) $services as $service) {
            if ('ride' === (string) $service['kind']) {
                continue;
            }
            $by_id[(int) $service['service_id']] = $service;
        }
        $requested = isset($body['service_ids']) && is_array($body['service_ids'])
            ? array_values(array_unique(array_filter(array_map('intval', $body['service_ids']))))
            : array();
        $selected = array();
        if ($requested) {
            foreach ($requested as $sid) {
                if (isset($by_id[$sid])) {
                    $selected[] = $by_id[$sid];
                }
            }
            if (!$selected) {
                $this->api_response->error('validation_error', 'Pilih minimal satu produk yang valid.', 422);
                return;
            }
        } else {
            $selected = array_slice(array_values($by_id), 0, 20);
        }
        if (!$selected) {
            $this->api_response->error('validation_error', 'Katalog produk masih kosong.', 422);
            return;
        }
        $stream_key = bin2hex(random_bytes(16));
        $now = gmdate('Y-m-d H:i:s');
        $this->db->where('host_account_id', $account_id)
            ->where('status', 'live')
            ->update('sek_live', array('status' => 'ended', 'ended_at' => $now, 'updated_at' => $now));
        $this->db->insert('sek_live', array(
            'host_account_id' => $account_id,
            'host_user_id' => (int) $this->api_auth->user_id(),
            'title' => $title,
            'description' => $description !== '' ? $description : NULL,
            'stream_key' => $stream_key,
            'status' => 'live',
            'viewer_count' => 0,
            'started_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        $live_id = (int) $this->db->insert_id();
        $index = 0;
        foreach ($selected as $service) {
            $this->db->insert('sek_live_product', array(
                'live_id' => $live_id,
                'service_id' => (int) $service['service_id'],
                'pinned' => $index === 0 ? 1 : 0,
                'sort_order' => $index,
                'created_at' => $now,
            ));
            $index++;
        }
        $live = $this->find_live($live_id);
        $this->api_response->json(array('live' => $this->payload($live, FALSE, 0)), 201);
    }

    /** GET /live/{id} — poll live state, comments and viewer count. */
    public function show($live_id = 0)
    {
        if (!$this->require_method('GET') || !$this->require_auth()) {
            return;
        }
        $live = $this->find_live((int) $live_id);
        if ($live === NULL) {
            $this->api_response->error('not_found', 'Live tidak ditemukan.', 404);
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        $now = gmdate('Y-m-d H:i:s');
        db_upsert_row('sek_live_viewer', array(
            'live_id' => (int) $live['live_id'],
            'user_id' => $user_id,
            'account_id' => $this->viewer_account_id(),
            'last_seen_at' => $now,
        ), array('live_id', 'user_id'));
        if ((string) $live['status'] === 'live') {
            $current_viewers = $this->viewer_count($live);
            if ($current_viewers > (int) ($live['peak_viewer_count'] ?? 0)) {
                $this->db->where('live_id', (int) $live['live_id'])
                    ->update('sek_live', array('peak_viewer_count' => $current_viewers));
                $live['peak_viewer_count'] = $current_viewers;
            }
        }
        $since_id = (int) $this->input->get('since_id', TRUE);
        $this->api_response->ok(array('live' => $this->payload($live, TRUE, $since_id)));
    }

    /** POST /live/{id}/whep — proxy a WebRTC WHEP offer to MediaMTX. */
    public function whep($live_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $live = $this->find_live((int) $live_id);
        if ($live === NULL) {
            $this->api_response->error('not_found', 'Live tidak ditemukan.', 404);
            return;
        }
        if ((string) $live['status'] !== 'live') {
            $this->api_response->error('unprocessable', 'Live sudah berakhir.', 422);
            return;
        }
        $offer = (string) $this->input->raw_input_stream;
        if (trim($offer) === '') {
            $this->api_response->error('validation_error', 'Penawaran media kosong.', 422);
            return;
        }
        $url = $this->whep_base() . $live['stream_key'] . '/whep';
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $offer,
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/sdp',
                'Accept: application/sdp',
            ),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HEADER => false,
        ));
        $answer = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errno = curl_errno($ch);
        curl_close($ch);
        if ($errno !== 0 || $answer === false) {
            $this->api_response->error('live_unavailable', 'Server live tidak dapat dihubungi.', 503);
            return;
        }
        if ($status < 200 || $status >= 300) {
            $this->api_response->error('live_unavailable', 'Siaran belum siap diputar.', 502);
            return;
        }
        $this->output->set_status_header(201);
        $this->output->set_header('Content-Type: application/sdp');
        $this->output->set_header('Cache-Control: no-store');
        $this->output->set_output((string) $answer);
    }

    /** POST /live/{id}/comment — send a live comment. */
    public function comment($live_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $live = $this->find_live((int) $live_id);
        if ($live === NULL) {
            $this->api_response->error('not_found', 'Live tidak ditemukan.', 404);
            return;
        }
        if ((string) $live['status'] !== 'live') {
            $this->api_response->error('unprocessable', 'Live sudah berakhir.', 422);
            return;
        }
        if (!$this->api_auth->rate_limit('live_comment|' . $this->api_auth->user_id(), 60, 60, 20)) {
            $this->api_response->error('rate_limited', 'Terlalu cepat mengirim komentar.', 429);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $text = trim((string) ($body['body'] ?? ''));
        if ($text === '' || mb_strlen($text) > 300) {
            $this->api_response->error('validation_error', 'Komentar wajib diisi (maksimal 300 karakter).', 422);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_live_comment', array(
            'live_id' => (int) $live['live_id'],
            'user_id' => (int) $this->api_auth->user_id(),
            'account_id' => $this->viewer_account_id(),
            'body' => $text,
            'created_at' => $now,
        ));
        $comment_id = (int) $this->db->insert_id();
        $row = $this->db->where('comment_id', $comment_id)->limit(1)
            ->get('sek_live_comment')->row_array();
        $this->api_response->json(array('comment' => $this->comment_payload($row)), 201);
    }

    /** POST /live/{id}/pin — host pins or adds a product to the live. */
    public function pin($live_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $live = $this->find_live((int) $live_id);
        if ($live === NULL) {
            $this->api_response->error('not_found', 'Live tidak ditemukan.', 404);
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        $role = $this->sek_account_model->member_role((int) $live['host_account_id'], $user_id);
        if ($user_id !== (int) $live['host_user_id']
            && !in_array($role, array('owner', 'manager'), TRUE)) {
            $this->api_response->error('forbidden', 'Hanya host yang dapat memilih produk.', 403);
            return;
        }
        if ((string) $live['status'] !== 'live') {
            $this->api_response->error('unprocessable', 'Live sudah berakhir.', 422);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $service_id = isset($body['service_id']) ? (int) $body['service_id'] : 0;
        if ($service_id === 0) {
            $this->db->where('live_id', (int) $live['live_id'])
                ->update('sek_live_product', array('pinned' => 0));
            $fresh = $this->find_live((int) $live['live_id']);
            $this->api_response->ok(array('live' => $this->payload($fresh, FALSE, 0)));
            return;
        }
        $service = $this->sek_order_model->find_service($service_id);
        if (!is_array($service) || (int) $service['account_id'] !== (int) $live['host_account_id']) {
            $this->api_response->error('validation_error', 'Produk tidak valid untuk live ini.', 422);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $exists = $this->db->where('live_id', (int) $live['live_id'])
            ->where('service_id', $service_id)->count_all_results('sek_live_product');
        if ($exists < 1) {
            $max = $this->db->select_max('sort_order')->where('live_id', (int) $live['live_id'])
                ->get('sek_live_product')->row_array();
            $this->db->insert('sek_live_product', array(
                'live_id' => (int) $live['live_id'],
                'service_id' => $service_id,
                'pinned' => 0,
                'sort_order' => ((int) ($max['sort_order'] ?? 0)) + 1,
                'created_at' => $now,
            ));
        }
        $this->db->where('live_id', (int) $live['live_id'])
            ->update('sek_live_product', array('pinned' => 0));
        $this->db->where('live_id', (int) $live['live_id'])
            ->where('service_id', $service_id)
            ->update('sek_live_product', array('pinned' => 1));
        $this->api_response->ok(array('live' => $this->payload($live, FALSE, 0)));
    }

    /** POST /live/{id}/like — viewers send a like heart. */
    public function like($live_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $live = $this->find_live((int) $live_id);
        if ($live === NULL) {
            $this->api_response->error('not_found', 'Live tidak ditemukan.', 404);
            return;
        }
        if ((string) $live['status'] !== 'live') {
            $this->api_response->error('unprocessable', 'Live sudah berakhir.', 422);
            return;
        }
        if (!$this->api_auth->rate_limit('live_like|' . $this->api_auth->user_id(), 120, 60, 20)) {
            $this->api_response->error('rate_limited', 'Terlalu cepat mengirim suka.', 429);
            return;
        }
        $this->db->set('like_count', 'like_count + 1', FALSE)
            ->where('live_id', (int) $live['live_id'])
            ->update('sek_live');
        $row = $this->db->select('like_count')->where('live_id', (int) $live['live_id'])
            ->get('sek_live')->row_array();
        $this->api_response->ok(array('like_count' => (int) ($row['like_count'] ?? 0)));
    }

    /** POST /live/{id}/comment/{comment_id}/delete — host removes a comment. */
    public function delete_comment($live_id = 0, $comment_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $live = $this->find_live((int) $live_id);
        if ($live === NULL) {
            $this->api_response->error('not_found', 'Live tidak ditemukan.', 404);
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        $role = $this->sek_account_model->member_role((int) $live['host_account_id'], $user_id);
        if ($user_id !== (int) $live['host_user_id']
            && !in_array($role, array('owner', 'manager'), TRUE)) {
            $this->api_response->error('forbidden', 'Hanya host yang dapat menghapus komentar.', 403);
            return;
        }
        $row = $this->db->where('comment_id', (int) $comment_id)
            ->where('live_id', (int) $live['live_id'])->limit(1)
            ->get('sek_live_comment')->row_array();
        if (!is_array($row)) {
            $this->api_response->error('not_found', 'Komentar tidak ditemukan.', 404);
            return;
        }
        if (empty($row['deleted_at'])) {
            $this->db->where('comment_id', (int) $comment_id)
                ->update('sek_live_comment', array('deleted_at' => gmdate('Y-m-d H:i:s')));
        }
        $this->api_response->ok(array('deleted' => TRUE));
    }

    /** POST /live/{id}/end — host ends the live. */
    public function end($live_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $live = $this->find_live((int) $live_id);
        if ($live === NULL) {
            $this->api_response->error('not_found', 'Live tidak ditemukan.', 404);
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        $role = $this->sek_account_model->member_role((int) $live['host_account_id'], $user_id);
        if ($user_id !== (int) $live['host_user_id']
            && !in_array($role, array('owner', 'manager'), TRUE)) {
            $this->api_response->error('forbidden', 'Hanya host yang dapat mengakhiri live.', 403);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->where('live_id', (int) $live['live_id'])
            ->update('sek_live', array('status' => 'ended', 'ended_at' => $now, 'updated_at' => $now));
        $live = $this->find_live((int) $live['live_id']);
        $this->api_response->ok(array('live' => $this->payload($live, FALSE, 0)));
    }
}
