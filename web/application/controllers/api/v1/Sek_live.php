<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Live shopping: RTMP/HLS sessions, comments, viewers and pinned products. */
class Sek_live extends Sek_api_base
{
    const VIEWER_WINDOW_SECONDS = 20;

    private $viewer_following_ids = NULL;
    private $viewer_contact_ids = NULL;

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

    private function parse_utc($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return NULL;
        }
        try {
            $dt = new DateTime($value);
            $dt->setTimezone(new DateTimeZone('UTC'));
            return $dt->format('Y-m-d H:i:s');
        } catch (Exception $e) {
            return NULL;
        }
    }

    private function can_manage($live)
    {
        $user_id = (int) $this->api_auth->user_id();
        if ($user_id === (int) $live['host_user_id']) {
            return TRUE;
        }
        $role = $this->sek_account_model->member_role((int) $live['host_account_id'], $user_id);
        return in_array($role, array('owner', 'manager'), TRUE);
    }

    private function viewer_contact_ids()
    {
        if ($this->viewer_contact_ids === NULL) {
            $user_id = (int) $this->api_auth->user_id();
            $ids = $user_id > 0
                ? $this->sek_account_model->contact_account_ids_expanded($user_id)
                : array();
            $this->viewer_contact_ids = array_fill_keys(array_map('intval', $ids), TRUE);
        }
        return $this->viewer_contact_ids;
    }

    private function is_contact_host($host_account_id)
    {
        $ids = $this->viewer_contact_ids();
        return isset($ids[(int) $host_account_id]);
    }

    private function viewer_following_ids()
    {
        if ($this->viewer_following_ids === NULL) {
            $user_id = (int) $this->api_auth->user_id();
            $ids = $user_id > 0
                ? $this->sek_account_model->following_account_ids_for_user($user_id)
                : array();
            $this->viewer_following_ids = array_fill_keys(array_map('intval', $ids), TRUE);
        }
        return $this->viewer_following_ids;
    }

    private function is_following_host($host_account_id)
    {
        $ids = $this->viewer_following_ids();
        return isset($ids[(int) $host_account_id]);
    }

    private function live_visible($live)
    {
        $visibility = isset($live['visibility']) ? (string) $live['visibility'] : 'public';
        if ($visibility !== 'contacts') {
            return TRUE;
        }
        $user_id = (int) $this->api_auth->user_id();
        if ($user_id === (int) $live['host_user_id']) {
            return TRUE;
        }
        if ($this->is_following_host((int) $live['host_account_id'])) {
            return TRUE;
        }
        return $this->is_contact_host((int) $live['host_account_id']);
    }

    /**
     * Accounts allowed in the live list for the current viewer using the same
     * audience rules as the post feed: own, saved contacts (all accounts of
     * the contact's owner), followed accounts, and accounts within 2 km.
     */
    private function live_audience_account_ids($distances)
    {
        $user_id = (int) $this->api_auth->user_id();
        $ids = array();
        foreach ((array) $this->sek_account_model->list_for_user($user_id) as $account) {
            $ids[] = (int) $account['account_id'];
        }
        foreach (array_keys($this->viewer_contact_ids()) as $account_id) {
            $ids[] = (int) $account_id;
        }
        foreach (array_keys($this->viewer_following_ids()) as $account_id) {
            $ids[] = (int) $account_id;
        }
        foreach (array_keys((array) $distances) as $account_id) {
            $ids[] = (int) $account_id;
        }
        $blocked = $this->sek_account_model->blocked_account_ids($this->viewer_account_id());
        $ids = array_unique(array_diff($ids, $blocked));
        return array_values(array_filter($ids));
    }

    private function guest_payload($row)
    {
        $account = !empty($row['account_id'])
            ? $this->sek_account_model->find((int) $row['account_id']) : NULL;
        $name = is_array($account) ? (string) $account['display_name'] : 'Pengguna';
        $handle = is_array($account) ? (string) $account['handle'] : '';
        $avatar = is_array($account) && !empty($account['avatar_media_id'])
            ? (int) $account['avatar_media_id'] : NULL;
        return array(
            'guest_id' => (int) $row['guest_id'],
            'user_id' => (int) $row['user_id'],
            'account_id' => !empty($row['account_id']) ? (int) $row['account_id'] : NULL,
            'display_name' => $name,
            'handle' => $handle,
            'avatar_media_id' => $avatar,
            'status' => (string) $row['status'],
            'joined_at' => $this->utc($row['joined_at']),
            'decided_at' => !empty($row['decided_at']) ? $this->utc($row['decided_at']) : NULL,
        );
    }

    private function cleanup_guests($live_id)
    {
        $now = gmdate('Y-m-d H:i:s');
        $stale = gmdate('Y-m-d H:i:s', time() - 45);
        $pending_stale = gmdate('Y-m-d H:i:s', time() - 120);
        $this->db->where('live_id', (int) $live_id)
            ->where('status', 'live')->where('last_seen_at <', $stale)
            ->update('sek_live_guest', array('status' => 'ended', 'ended_at' => $now));
        $this->db->where('live_id', (int) $live_id)
            ->where('status', 'pending')->where('joined_at <', $pending_stale)
            ->update('sek_live_guest', array(
                'status' => 'ended', 'decided_at' => $now, 'ended_at' => $now,
            ));
    }

    private function live_guests($live_id)
    {
        $this->cleanup_guests($live_id);
        $rows = $this->db->where('live_id', (int) $live_id)
            ->where('status', 'live')->order_by('joined_at', 'ASC')
            ->get('sek_live_guest')->result_array();
        $out = array();
        foreach ((array) $rows as $row) {
            $out[] = $this->guest_payload($row);
        }
        return $out;
    }

    private function live_join_requests($live_id)
    {
        $this->cleanup_guests($live_id);
        $rows = $this->db->where('live_id', (int) $live_id)
            ->where('status', 'pending')->order_by('joined_at', 'ASC')
            ->get('sek_live_guest')->result_array();
        $out = array();
        foreach ((array) $rows as $row) {
            $out[] = $this->guest_payload($row);
        }
        return $out;
    }

    private function current_guest_row($live_id, $user_id)
    {
        $row = $this->db->where('live_id', (int) $live_id)
            ->where('user_id', (int) $user_id)
            ->where_in('status', array('pending', 'live'))
            ->order_by('guest_id', 'DESC')->limit(1)
            ->get('sek_live_guest')->row_array();
        if (is_array($row)) {
            return $row;
        }
        $row = $this->db->where('live_id', (int) $live_id)
            ->where('user_id', (int) $user_id)
            ->order_by('guest_id', 'DESC')->limit(1)
            ->get('sek_live_guest')->row_array();
        return is_array($row) ? $row : NULL;
    }

    private function guest_display_name($row, $user_id)
    {
        if (is_array($row) && !empty($row['account_id'])) {
            $account = $this->sek_account_model->find((int) $row['account_id']);
            if (is_array($account) && trim((string) $account['display_name']) !== '') {
                return (string) $account['display_name'];
            }
        }
        $account = $this->sek_account_model->find($this->viewer_account_id());
        if (is_array($account) && trim((string) $account['display_name']) !== '') {
            return (string) $account['display_name'];
        }
        return 'Pengguna';
    }

    private function livekit_payload($live, $guest_row, $user_id)
    {
        $this->load->library('sek_livekit');
        if (!$this->sek_livekit->configured()) {
            return NULL;
        }
        $live_id = (int) $live['live_id'];
        $room = 'sekitar-live-' . $live_id;
        $is_host = $this->can_manage($live);
        $can_publish = FALSE;
        $hidden = TRUE;
        $guest_id = NULL;
        if (is_array($guest_row)
            && (int) $guest_row['user_id'] === (int) $user_id
            && (string) $guest_row['status'] === 'live') {
            $identity = 'guest_' . (int) $guest_row['guest_id'];
            $name = $this->guest_display_name($guest_row, $user_id);
            $can_publish = TRUE;
            $hidden = FALSE;
            $guest_id = (int) $guest_row['guest_id'];
        } elseif ($is_host) {
            $identity = 'host_' . $live_id . '_' . (int) $user_id;
            $host = $this->host_payload((int) $live['host_account_id']);
            $name = is_array($host) ? (string) $host['display_name'] : 'Host';
            $can_publish = TRUE;
            $hidden = FALSE;
        } else {
            $identity = 'viewer_' . $live_id . '_' . (int) $user_id;
            $name = $this->guest_display_name(NULL, $user_id);
        }
        $token = $this->sek_livekit->token($room, $identity, $name, $can_publish, $hidden, 3600);
        if ($token === NULL) {
            return NULL;
        }
        return array(
            'url' => $this->sek_livekit->url(),
            'room' => $room,
            'token' => $token,
            'identity' => $identity,
            'can_publish' => $can_publish,
            'hidden' => $hidden,
            'guest_id' => $guest_id,
            'expires_in' => 3600,
        );
    }

    private function my_join_payload($live, $user_id)
    {
        $row = $this->current_guest_row((int) $live['live_id'], $user_id);
        if (!is_array($row)) {
            return NULL;
        }
        $payload = $this->guest_payload($row);
        if ((string) $row['status'] === 'live'
            && (string) $live['status'] === 'live') {
            $payload['livekit'] = $this->livekit_payload($live, $row, $user_id);
        }
        return $payload;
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

    private function reminder_state($live, $user_id)
    {
        $live_id = (int) $live['live_id'];
        $is_reminded = $this->db->where('live_id', $live_id)
            ->where('user_id', (int) $user_id)
            ->count_all_results('sek_live_reminder') > 0;
        $count = (int) $this->db->where('live_id', $live_id)
            ->count_all_results('sek_live_reminder');
        return array($is_reminded, $count);
    }

    private function flash_sale_payload($row)
    {
        $now = time();
        $starts = strtotime((string) $row['starts_at']);
        $ends = strtotime((string) $row['ends_at']);
        $limit = isset($row['stock_limit']) && $row['stock_limit'] !== NULL
            ? (int) $row['stock_limit'] : NULL;
        $sold = (int) ($row['sold_count'] ?? 0);
        $remaining = $limit !== NULL ? max(0, $limit - $sold) : NULL;
        $active = $starts !== FALSE && $ends !== FALSE
            && $starts <= $now && $ends > $now
            && ($limit === NULL || $remaining > 0);
        return array(
            'flash_sale_id' => (int) $row['flash_sale_id'],
            'service_id' => (int) $row['service_id'],
            'discount_price' => (float) $row['discount_price'],
            'starts_at' => $this->utc($row['starts_at']),
            'ends_at' => $this->utc($row['ends_at']),
            'stock_limit' => $limit,
            'sold_count' => $sold,
            'remaining_stock' => $remaining,
            'active' => $active,
        );
    }

    private function flash_sales_for($live_id)
    {
        $now = gmdate('Y-m-d H:i:s');
        $rows = $this->db->where('live_id', (int) $live_id)
            ->where('ends_at >', $now)
            ->order_by('flash_sale_id', 'DESC')
            ->get('sek_live_flash_sale')->result_array();
        $out = array();
        foreach ((array) $rows as $row) {
            $out[] = $this->flash_sale_payload($row);
        }
        return $out;
    }

    private function voucher_payload($row, $user_id)
    {
        $now = time();
        $starts = strtotime((string) $row['starts_at']);
        $ends = !empty($row['ends_at']) ? strtotime((string) $row['ends_at']) : NULL;
        $quota = (int) ($row['quota'] ?? 0);
        $claimed_count = (int) ($row['claimed_count'] ?? 0);
        $claim = $this->db->where('voucher_id', (int) $row['voucher_id'])
            ->where('user_id', (int) $user_id)->limit(1)
            ->get('sek_live_voucher_claim')->row_array();
        $claimed = is_array($claim);
        $remaining = $quota > 0 ? max(0, $quota - $claimed_count) : NULL;
        $active = $starts !== FALSE && ($starts <= $now)
            && ($ends === NULL || $ends > $now)
            && ($quota === 0 || $claimed || $remaining > 0);
        return array(
            'voucher_id' => (int) $row['voucher_id'],
            'code' => (string) $row['code'],
            'discount_type' => (string) $row['discount_type'],
            'discount_value' => (float) $row['discount_value'],
            'min_spend' => (float) ($row['min_spend'] ?? 0),
            'max_discount' => isset($row['max_discount']) && $row['max_discount'] !== NULL
                ? (float) $row['max_discount'] : NULL,
            'quota' => $quota,
            'claimed_count' => $claimed_count,
            'used_count' => (int) ($row['used_count'] ?? 0),
            'remaining_quota' => $remaining,
            'starts_at' => $this->utc($row['starts_at']),
            'ends_at' => !empty($row['ends_at']) ? $this->utc($row['ends_at']) : NULL,
            'active' => $active,
            'claimed' => $claimed,
            'used' => is_array($claim) && !empty($claim['used_at']),
        );
    }

    private function vouchers_for($live_id, $user_id)
    {
        $now = gmdate('Y-m-d H:i:s');
        $rows = $this->db->where('live_id', (int) $live_id)
            ->where('(ends_at IS NULL OR ends_at > ' . $this->db->escape($now) . ')', NULL, FALSE)
            ->order_by('voucher_id', 'DESC')
            ->get('sek_live_voucher')->result_array();
        $out = array();
        foreach ((array) $rows as $row) {
            $out[] = $this->voucher_payload($row, $user_id);
        }
        return $out;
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
        $status = (string) $live['status'];
        $viewer_count = $status === 'live' ? $this->viewer_count($live) : 0;
        $started_ts = strtotime((string) $live['started_at']);
        $ended_ts = !empty($live['ended_at']) ? strtotime((string) $live['ended_at']) : time();
        $duration = ($status !== 'scheduled' && $started_ts !== FALSE && $ended_ts !== FALSE)
            ? max(0, (int) $ended_ts - (int) $started_ts) : 0;
        $stats = $this->order_stats((int) $live['live_id']);
        list($is_reminded, $reminder_count) = $this->reminder_state($live, $user_id);
        $payload = array(
            'live_id' => (int) $live['live_id'],
            'title' => (string) $live['title'],
            'description' => isset($live['description']) ? $live['description'] : NULL,
            'status' => $status,
            'scheduled_at' => !empty($live['scheduled_at']) ? $this->utc($live['scheduled_at']) : NULL,
            'is_reminded' => $is_reminded,
            'reminder_count' => $reminder_count,
            'cover_media_id' => !empty($live['cover_media_id']) ? (int) $live['cover_media_id'] : NULL,
            'comments_enabled' => !isset($live['comments_enabled']) || (int) $live['comments_enabled'] === 1,
            'slow_mode_seconds' => max(0, (int) ($live['slow_mode_seconds'] ?? 0)),
            'blocked_words' => isset($live['blocked_words']) ? (string) $live['blocked_words'] : '',
            'visibility' => isset($live['visibility']) ? (string) $live['visibility'] : 'public',
            'distance_m' => isset($live['_distance_m']) && $live['_distance_m'] !== NULL
                ? (int) $live['_distance_m'] : NULL,
            'is_following' => !$is_host && $this->is_following_host((int) $live['host_account_id']),
            'allow_join' => !empty($live['allow_join']),
            'max_guests' => max(1, (int) ($live['max_guests'] ?? 3)),
            'guests' => $status === 'live' ? $this->live_guests((int) $live['live_id']) : array(),
            'join_requests' => ($status === 'live' && $this->can_manage($live))
                ? $this->live_join_requests((int) $live['live_id']) : array(),
            'my_join' => ($status === 'live' && $user_id > 0)
                ? $this->my_join_payload($live, $user_id) : NULL,
            'hls_url' => $hls_url,
            'viewer_count' => $viewer_count,
            'peak_viewer_count' => max((int) ($live['peak_viewer_count'] ?? 0), $viewer_count),
            'like_count' => (int) ($live['like_count'] ?? 0),
            'duration_seconds' => $duration,
            'order_count' => $stats['order_count'],
            'gmv' => $stats['gmv'],
            'currency' => strtoupper((string) (($host['currency'] ?? 'IDR'))),
            'recent_orders' => $this->recent_orders((int) $live['live_id']),
            'flash_sales' => $this->flash_sales_for((int) $live['live_id']),
            'vouchers' => $this->vouchers_for((int) $live['live_id'], $user_id),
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
        $lat = $this->input->get('lat', TRUE);
        $lng = $this->input->get('lng', TRUE);
        $distances = array();
        if (($lat !== NULL && $lat !== '') || ($lng !== NULL && $lng !== '')) {
            if (!$this->valid_lat($lat) || !$this->valid_lng($lng)) {
                $this->api_response->error('validation_error', 'lat/lng tidak valid.', 422);
                return;
            }
            $distances = $this->sek_account_model->nearby_account_distances($lat, $lng, 2000, 500);
        }
        $host_account_id = (int) $this->input->get('host_account_id', TRUE);
        if ($host_account_id > 0) {
            $viewer_account_id = $this->viewer_account_id();
            if ($viewer_account_id !== NULL
                && $this->sek_account_model->blocked_between($viewer_account_id, $host_account_id)) {
                $this->api_response->ok(array('data' => array(), 'upcoming' => array()));
                return;
            }
            $host_rows = $this->db->where('status', 'live')
                ->where('host_account_id', $host_account_id)
                ->order_by('started_at', 'DESC')->limit(1)
                ->get('sek_live')->result_array();
            $host_data = array();
            foreach ((array) $host_rows as $row) {
                if (!$this->live_visible($row)) {
                    continue;
                }
                $host_data[] = $this->payload($row, FALSE, 0);
            }
            $this->api_response->ok(array('data' => $host_data, 'upcoming' => array()));
            return;
        }
        $audience = $this->live_audience_account_ids($distances);
        $rows = array();
        if ($audience) {
            $rows = $this->db->where('status', 'live')
                ->where_in('host_account_id', $audience)
                ->order_by('started_at', 'DESC')->limit(30)
                ->get('sek_live')->result_array();
        }
        $data = array();
        foreach ((array) $rows as $row) {
            if (!$this->live_visible($row)) {
                continue;
            }
            $host_id = (int) $row['host_account_id'];
            $row['_distance_m'] = isset($distances[$host_id])
                ? max(1, (int) round($distances[$host_id])) : NULL;
            $data[] = $this->payload($row, FALSE, 0);
        }
        $upcoming_rows = array();
        if ($audience) {
            $upcoming_rows = $this->db->where('status', 'scheduled')
                ->where_in('host_account_id', $audience)
                ->order_by('scheduled_at', 'ASC')->limit(30)
                ->get('sek_live')->result_array();
        }
        $upcoming = array();
        foreach ((array) $upcoming_rows as $row) {
            if (!$this->live_visible($row)) {
                continue;
            }
            $host_id = (int) $row['host_account_id'];
            $row['_distance_m'] = isset($distances[$host_id])
                ? max(1, (int) round($distances[$host_id])) : NULL;
            $upcoming[] = $this->payload($row, FALSE, 0);
        }
        $this->api_response->ok(array('data' => $data, 'upcoming' => $upcoming));
    }

    private function create_live()
    {
        $account = $this->account_context(TRUE);
        if ($account === NULL) {
            return;
        }
        $is_personal = (string) $account['type_code'] === 'personal';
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
        $scheduled_at = NULL;
        if (isset($body['scheduled_at']) && trim((string) $body['scheduled_at']) !== '') {
            $scheduled_at = $this->parse_utc((string) $body['scheduled_at']);
            if ($scheduled_at === NULL) {
                $this->api_response->error('validation_error', 'Jadwal live tidak valid.', 422);
                return;
            }
            if (strtotime($scheduled_at . ' UTC') <= time() + 20) {
                $this->api_response->error('validation_error', 'Jadwal live harus di masa depan.', 422);
                return;
            }
        }
        $account_id = (int) $account['account_id'];
        $selected = array();
        if (!$is_personal) {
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
        }
        $cover_media_id = NULL;
        if (isset($body['cover_media_id']) && (int) $body['cover_media_id'] > 0) {
            $cover_media_id = (int) $body['cover_media_id'];
        }
        $comments_enabled = 1;
        if (array_key_exists('comments_enabled', $body)) {
            $comments_enabled = !empty($body['comments_enabled']) ? 1 : 0;
        }
        $visibility = isset($body['visibility']) ? strtolower(trim((string) $body['visibility'])) : 'public';
        if (!in_array($visibility, array('public', 'contacts'), TRUE)) {
            $visibility = 'public';
        }
        $allow_join = !empty($body['allow_join']) ? 1 : 0;
        $max_guests = isset($body['max_guests']) ? (int) $body['max_guests'] : 3;
        $max_guests = max(1, min(4, $max_guests));
        $stream_key = bin2hex(random_bytes(16));
        $now = gmdate('Y-m-d H:i:s');
        if ($scheduled_at === NULL) {
            $active_rows = $this->db->select('live_id')
                ->where('host_account_id', $account_id)->where('status', 'live')
                ->get('sek_live')->result_array();
            $active_ids = array();
            foreach ((array) $active_rows as $active_row) {
                $active_ids[] = (int) $active_row['live_id'];
            }
            if ($active_ids) {
                $this->db->where_in('live_id', $active_ids)
                    ->where_in('status', array('pending', 'live'))
                    ->update('sek_live_guest', array(
                        'status' => 'ended', 'decided_at' => $now, 'ended_at' => $now,
                    ));
            }
            $this->db->where('host_account_id', $account_id)
                ->where('status', 'live')
                ->update('sek_live', array('status' => 'ended', 'ended_at' => $now, 'updated_at' => $now));
        }
        $this->db->insert('sek_live', array(
            'host_account_id' => $account_id,
            'host_user_id' => (int) $this->api_auth->user_id(),
            'title' => $title,
            'description' => $description !== '' ? $description : NULL,
            'stream_key' => $stream_key,
            'status' => $scheduled_at !== NULL ? 'scheduled' : 'live',
            'viewer_count' => 0,
            'started_at' => $scheduled_at !== NULL ? $scheduled_at : $now,
            'scheduled_at' => $scheduled_at,
            'cover_media_id' => $cover_media_id,
            'comments_enabled' => $comments_enabled,
            'visibility' => $visibility,
            'allow_join' => $allow_join,
            'max_guests' => $max_guests,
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
        if (!$this->live_visible($live)) {
            $this->api_response->error('forbidden', 'Live hanya untuk kontak host.', 403);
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
        $this->db->where('live_id', (int) $live['live_id'])
            ->where('user_id', $user_id)->where('status', 'live')
            ->update('sek_live_guest', array('last_seen_at' => $now));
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

    /** POST /live/{id}/join-settings — host toggles viewer joining. */
    public function join_settings($live_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $live = $this->find_live((int) $live_id);
        if ($live === NULL) {
            $this->api_response->error('not_found', 'Live tidak ditemukan.', 404);
            return;
        }
        if (!$this->can_manage($live)) {
            $this->api_response->error('forbidden', 'Hanya host yang dapat mengatur gabung live.', 403);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $allow = !empty($body['allow_join']) ? 1 : 0;
        $update = array('allow_join' => $allow, 'updated_at' => $now);
        if (isset($body['max_guests'])) {
            $update['max_guests'] = max(1, min(4, (int) $body['max_guests']));
        }
        $this->db->where('live_id', (int) $live['live_id'])->update('sek_live', $update);
        if (!$allow) {
            $this->db->where('live_id', (int) $live['live_id'])
                ->where_in('status', array('pending', 'live'))
                ->update('sek_live_guest', array(
                    'status' => 'ended', 'decided_at' => $now, 'ended_at' => $now,
                ));
        }
        $fresh = $this->find_live((int) $live['live_id']);
        $this->api_response->ok(array('live' => $this->payload($fresh, FALSE, 0)));
    }

    /** POST /live/{id}/join — viewer asks the host for permission to join. */
    public function join($live_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $live = $this->find_live((int) $live_id);
        if ($live === NULL) {
            $this->api_response->error('not_found', 'Live tidak ditemukan.', 404);
            return;
        }
        if (!$this->live_visible($live)) {
            $this->api_response->error('forbidden', 'Live hanya untuk kontak host.', 403);
            return;
        }
        if ((string) $live['status'] !== 'live') {
            $this->api_response->error('unprocessable', 'Live sudah berakhir.', 422);
            return;
        }
        if (empty($live['allow_join'])) {
            $this->api_response->error('forbidden', 'Host tidak mengizinkan penonton bergabung.', 403);
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        if ($this->can_manage($live)) {
            $this->api_response->error('forbidden', 'Host tidak dapat bergabung ke live sendiri.', 403);
            return;
        }
        $this->cleanup_guests((int) $live['live_id']);
        $existing = $this->current_guest_row((int) $live['live_id'], $user_id);
        if (is_array($existing)
            && in_array((string) $existing['status'], array('pending', 'live'), TRUE)) {
            $this->api_response->ok(array(
                'guest' => $this->guest_payload($existing),
                'my_join' => $this->my_join_payload($live, $user_id),
            ));
            return;
        }
        $max_guests = max(1, (int) ($live['max_guests'] ?? 3));
        $active = $this->db->where('live_id', (int) $live['live_id'])
            ->where('status', 'live')->count_all_results('sek_live_guest');
        if ($active >= $max_guests) {
            $this->api_response->error('unprocessable', 'Live sudah penuh.', 422);
            return;
        }
        $pending = $this->db->where('live_id', (int) $live['live_id'])
            ->where('status', 'pending')->count_all_results('sek_live_guest');
        if ($pending >= 20) {
            $this->api_response->error('unprocessable', 'Terlalu banyak permintaan bergabung.', 422);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_live_guest', array(
            'live_id' => (int) $live['live_id'],
            'user_id' => $user_id,
            'account_id' => $this->viewer_account_id(),
            'stream_key' => bin2hex(random_bytes(16)),
            'status' => 'pending',
            'joined_at' => $now,
            'last_seen_at' => $now,
        ));
        $guest_id = (int) $this->db->insert_id();
        $row = $this->db->where('guest_id', $guest_id)->limit(1)
            ->get('sek_live_guest')->row_array();
        $this->api_response->json(array(
            'guest' => $this->guest_payload($row),
            'my_join' => $this->my_join_payload($live, $user_id),
        ), 201);
    }

    /** POST /live/{id}/guest/{guest_id}/approve — host admits a requester. */
    public function approve_guest($live_id = 0, $guest_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $live = $this->find_live((int) $live_id);
        if ($live === NULL) {
            $this->api_response->error('not_found', 'Live tidak ditemukan.', 404);
            return;
        }
        if (!$this->can_manage($live)) {
            $this->api_response->error('forbidden', 'Hanya host yang dapat menyetujui.', 403);
            return;
        }
        $row = $this->db->where('guest_id', (int) $guest_id)
            ->where('live_id', (int) $live['live_id'])->limit(1)
            ->get('sek_live_guest')->row_array();
        if (!is_array($row) || (string) $row['status'] !== 'pending') {
            $this->api_response->error('not_found', 'Permintaan tidak ditemukan.', 404);
            return;
        }
        $this->cleanup_guests((int) $live['live_id']);
        $max_guests = max(1, (int) ($live['max_guests'] ?? 3));
        $active = $this->db->where('live_id', (int) $live['live_id'])
            ->where('status', 'live')->count_all_results('sek_live_guest');
        if ($active >= $max_guests) {
            $this->api_response->error('unprocessable', 'Live sudah penuh.', 422);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->where('guest_id', (int) $guest_id)->update('sek_live_guest', array(
            'status' => 'live',
            'decided_at' => $now,
            'last_seen_at' => $now,
        ));
        $fresh = $this->db->where('guest_id', (int) $guest_id)->limit(1)
            ->get('sek_live_guest')->row_array();
        $this->api_response->ok(array('guest' => $this->guest_payload($fresh)));
    }

    /** POST /live/{id}/guest/{guest_id}/reject — host rejects a requester. */
    public function reject_guest($live_id = 0, $guest_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $live = $this->find_live((int) $live_id);
        if ($live === NULL) {
            $this->api_response->error('not_found', 'Live tidak ditemukan.', 404);
            return;
        }
        if (!$this->can_manage($live)) {
            $this->api_response->error('forbidden', 'Hanya host yang dapat menolak.', 403);
            return;
        }
        $row = $this->db->where('guest_id', (int) $guest_id)
            ->where('live_id', (int) $live['live_id'])->limit(1)
            ->get('sek_live_guest')->row_array();
        if (!is_array($row)) {
            $this->api_response->error('not_found', 'Permintaan tidak ditemukan.', 404);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->where('guest_id', (int) $guest_id)->update('sek_live_guest', array(
            'status' => 'rejected', 'decided_at' => $now, 'ended_at' => $now,
        ));
        $this->api_response->ok(array('rejected' => TRUE));
    }

    /** POST /live/{id}/guest/{guest_id}/leave — guest leaves or host removes. */
    public function leave_guest($live_id = 0, $guest_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $live = $this->find_live((int) $live_id);
        if ($live === NULL) {
            $this->api_response->error('not_found', 'Live tidak ditemukan.', 404);
            return;
        }
        $row = $this->db->where('guest_id', (int) $guest_id)
            ->where('live_id', (int) $live['live_id'])->limit(1)
            ->get('sek_live_guest')->row_array();
        if (!is_array($row)) {
            $this->api_response->error('not_found', 'Peserta tidak ditemukan.', 404);
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        if ((int) $row['user_id'] !== $user_id && !$this->can_manage($live)) {
            $this->api_response->error('forbidden', 'Tidak dapat mengeluarkan peserta.', 403);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->where('guest_id', (int) $guest_id)->update('sek_live_guest', array(
            'status' => 'ended', 'decided_at' => $now, 'ended_at' => $now,
        ));
        $this->api_response->ok(array('left' => TRUE));
    }

    /** POST /live/{id}/livekit-token — short-lived token for guest video room. */
    public function livekit_token($live_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $live = $this->find_live((int) $live_id);
        if ($live === NULL) {
            $this->api_response->error('not_found', 'Live tidak ditemukan.', 404);
            return;
        }
        if (!$this->live_visible($live)) {
            $this->api_response->error('forbidden', 'Live hanya untuk kontak host.', 403);
            return;
        }
        if ((string) $live['status'] !== 'live') {
            $this->api_response->error('unprocessable', 'Live sudah berakhir.', 422);
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        $guest = $this->current_guest_row((int) $live['live_id'], $user_id);
        if (is_array($guest) && (string) $guest['status'] === 'live') {
            $now = gmdate('Y-m-d H:i:s');
            $this->db->where('guest_id', (int) $guest['guest_id'])
                ->update('sek_live_guest', array('last_seen_at' => $now));
        }
        $payload = $this->livekit_payload($live, $guest, $user_id);
        if ($payload === NULL) {
            $this->api_response->error('livekit_unavailable', 'Server LiveKit belum dikonfigurasi.', 503);
            return;
        }
        $this->api_response->ok($payload);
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
        if (!$this->live_visible($live)) {
            $this->api_response->error('forbidden', 'Live hanya untuk kontak host.', 403);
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

    /** POST /live/{id}/update — host edits a scheduled live. */
    public function update_live($live_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $live = $this->find_live((int) $live_id);
        if ($live === NULL) {
            $this->api_response->error('not_found', 'Live tidak ditemukan.', 404);
            return;
        }
        if (!$this->can_manage($live)) {
            $this->api_response->error('forbidden', 'Hanya host yang dapat mengubah jadwal live.', 403);
            return;
        }
        if ((string) $live['status'] !== 'scheduled') {
            $this->api_response->error('unprocessable', 'Hanya live terjadwal yang bisa diubah.', 422);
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
        $scheduled_at = isset($live['scheduled_at']) ? (string) $live['scheduled_at'] : NULL;
        if (isset($body['scheduled_at']) && trim((string) $body['scheduled_at']) !== '') {
            $parsed = $this->parse_utc((string) $body['scheduled_at']);
            if ($parsed === NULL) {
                $this->api_response->error('validation_error', 'Jadwal live tidak valid.', 422);
                return;
            }
            if (strtotime($parsed . ' UTC') <= time() + 20) {
                $this->api_response->error('validation_error', 'Jadwal live harus di masa depan.', 422);
                return;
            }
            $scheduled_at = $parsed;
        }
        $cover_media_id = NULL;
        if (isset($body['cover_media_id']) && (int) $body['cover_media_id'] > 0) {
            $cover_media_id = (int) $body['cover_media_id'];
        }
        $comments_enabled = array_key_exists('comments_enabled', $body)
            ? (!empty($body['comments_enabled']) ? 1 : 0)
            : (isset($live['comments_enabled']) ? (int) $live['comments_enabled'] : 1);
        $visibility = isset($body['visibility'])
            ? strtolower(trim((string) $body['visibility']))
            : (isset($live['visibility']) ? (string) $live['visibility'] : 'public');
        if (!in_array($visibility, array('public', 'contacts'), TRUE)) {
            $visibility = 'public';
        }
        $selected = array();
        if (isset($body['service_ids']) && is_array($body['service_ids'])) {
            $account_id = (int) $live['host_account_id'];
            $by_id = array();
            foreach ((array) $this->sek_order_model->services($account_id, TRUE) as $service) {
                if ((string) $service['kind'] !== 'ride') {
                    $by_id[(int) $service['service_id']] = $service;
                }
            }
            foreach (array_unique(array_map('intval', $body['service_ids'])) as $sid) {
                if (isset($by_id[$sid])) {
                    $selected[] = $sid;
                }
            }
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->where('live_id', (int) $live['live_id'])->update('sek_live', array(
            'title' => $title,
            'description' => $description !== '' ? $description : NULL,
            'scheduled_at' => $scheduled_at,
            'started_at' => $scheduled_at !== NULL ? $scheduled_at : $live['started_at'],
            'cover_media_id' => $cover_media_id,
            'comments_enabled' => $comments_enabled,
            'visibility' => $visibility,
            'updated_at' => $now,
        ));
        if ($selected) {
            $this->db->where('live_id', (int) $live['live_id'])->delete('sek_live_product');
            $index = 0;
            foreach ($selected as $sid) {
                $this->db->insert('sek_live_product', array(
                    'live_id' => (int) $live['live_id'],
                    'service_id' => $sid,
                    'pinned' => $index === 0 ? 1 : 0,
                    'sort_order' => $index,
                    'created_at' => $now,
                ));
                $index++;
            }
        }
        $fresh = $this->find_live((int) $live['live_id']);
        $this->api_response->ok(array('live' => $this->payload($fresh, FALSE, 0)));
    }

    /** POST /live/{id}/cancel — host cancels a scheduled live. */
    public function cancel_live($live_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $live = $this->find_live((int) $live_id);
        if ($live === NULL) {
            $this->api_response->error('not_found', 'Live tidak ditemukan.', 404);
            return;
        }
        if (!$this->can_manage($live)) {
            $this->api_response->error('forbidden', 'Hanya host yang dapat membatalkan jadwal live.', 403);
            return;
        }
        if ((string) $live['status'] !== 'scheduled') {
            $this->api_response->error('unprocessable', 'Hanya live terjadwal yang bisa dibatalkan.', 422);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->where('live_id', (int) $live['live_id'])->update('sek_live', array(
            'status' => 'ended',
            'ended_at' => $now,
            'updated_at' => $now,
        ));
        $this->db->where('live_id', (int) $live['live_id'])->delete('sek_live_reminder');
        $this->api_response->ok(array('cancelled' => TRUE));
    }

    /** POST /live/{id}/start — host starts a scheduled live now. */
    public function start($live_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $live = $this->find_live((int) $live_id);
        if ($live === NULL) {
            $this->api_response->error('not_found', 'Live tidak ditemukan.', 404);
            return;
        }
        if (!$this->can_manage($live)) {
            $this->api_response->error('forbidden', 'Hanya host yang dapat memulai live.', 403);
            return;
        }
        if ((string) $live['status'] === 'ended') {
            $this->api_response->error('unprocessable', 'Live sudah berakhir.', 422);
            return;
        }
        if ((string) $live['status'] === 'scheduled') {
            $now = gmdate('Y-m-d H:i:s');
            $this->db->where('live_id', (int) $live['live_id'])->update('sek_live', array(
                'status' => 'live',
                'started_at' => $now,
                'reminder_sent_at' => $now,
                'updated_at' => $now,
            ));
            $rows = $this->db->select('user_id')->where('live_id', (int) $live['live_id'])
                ->get('sek_live_reminder')->result_array();
            $user_ids = array();
            foreach ((array) $rows as $row) {
                $user_ids[] = (int) $row['user_id'];
            }
            $user_ids = array_values(array_diff(array_unique($user_ids), array((int) $live['host_user_id'])));
            if ($user_ids) {
                $host = $this->host_payload((int) $live['host_account_id']);
                $this->sek_notifier->notify_users(
                    $user_ids,
                    'live_started',
                    'Live dimulai',
                    'Live ' . (string) $live['title'] . ' sedang berlangsung.',
                    array(
                        'live_id' => (int) $live['live_id'],
                        'kind' => 'live',
                        'title' => (string) $live['title'],
                        'host_name' => is_array($host) ? (string) $host['display_name'] : '',
                    )
                );
            }
            $live = $this->find_live((int) $live['live_id']);
        }
        $this->api_response->ok(array('live' => $this->payload($live, FALSE, 0)));
    }

    /** POST /live/{id}/remind — toggle a reminder for a scheduled live. */
    public function remind($live_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $live = $this->find_live((int) $live_id);
        if ($live === NULL) {
            $this->api_response->error('not_found', 'Live tidak ditemukan.', 404);
            return;
        }
        if ((string) $live['status'] !== 'scheduled') {
            $this->api_response->error('unprocessable', 'Live ini tidak dapat diingatkan.', 422);
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        $existing = $this->db->where('live_id', (int) $live['live_id'])
            ->where('user_id', $user_id)->count_all_results('sek_live_reminder') > 0;
        if ($existing) {
            $this->db->where('live_id', (int) $live['live_id'])
                ->where('user_id', $user_id)->delete('sek_live_reminder');
            $reminded = FALSE;
        } else {
            $this->db->insert('sek_live_reminder', array(
                'live_id' => (int) $live['live_id'],
                'user_id' => $user_id,
                'created_at' => gmdate('Y-m-d H:i:s'),
            ));
            $reminded = TRUE;
        }
        $count = (int) $this->db->where('live_id', (int) $live['live_id'])
            ->count_all_results('sek_live_reminder');
        $this->api_response->ok(array(
            'is_reminded' => $reminded,
            'reminder_count' => $count,
        ));
    }

    /** POST /live/{id}/flash-sale — host starts a flash sale for a product. */
    public function flash_sale($live_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $live = $this->find_live((int) $live_id);
        if ($live === NULL) {
            $this->api_response->error('not_found', 'Live tidak ditemukan.', 404);
            return;
        }
        if (!$this->can_manage($live)) {
            $this->api_response->error('forbidden', 'Hanya host yang dapat membuat flash sale.', 403);
            return;
        }
        if ((string) $live['status'] !== 'live') {
            $this->api_response->error('unprocessable', 'Flash sale hanya bisa saat live berlangsung.', 422);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $service_id = isset($body['service_id']) ? (int) $body['service_id'] : 0;
        $service = $this->sek_order_model->find_service($service_id);
        if (!is_array($service) || (int) $service['account_id'] !== (int) $live['host_account_id']
            || (string) $service['kind'] === 'ride') {
            $this->api_response->error('validation_error', 'Produk tidak valid untuk live ini.', 422);
            return;
        }
        $original = (float) $service['price'];
        $effective = isset($service['discount_price']) && $service['discount_price'] !== NULL
            ? (float) $service['discount_price'] : $original;
        if ($effective <= 0) {
            $effective = $original;
        }
        $discount_price = isset($body['discount_price']) ? (float) $body['discount_price'] : 0;
        if ($discount_price <= 0 || $discount_price >= $effective) {
            $this->api_response->error('validation_error', 'Harga flash sale harus lebih rendah dari harga produk.', 422);
            return;
        }
        $duration = isset($body['duration_minutes']) ? (int) $body['duration_minutes'] : 10;
        if ($duration < 1 || $duration > 180) {
            $duration = 10;
        }
        $stock_limit = NULL;
        if (isset($body['stock_limit']) && $body['stock_limit'] !== NULL && $body['stock_limit'] !== '') {
            $stock_limit = (int) $body['stock_limit'];
            if ($stock_limit < 0) {
                $this->api_response->error('validation_error', 'Stok flash sale tidak valid.', 422);
                return;
            }
            if ($stock_limit === 0) {
                $stock_limit = NULL;
            }
        }
        $now = gmdate('Y-m-d H:i:s');
        $ends = gmdate('Y-m-d H:i:s', time() + $duration * 60);
        $this->db->where('live_id', (int) $live['live_id'])
            ->where('service_id', $service_id)
            ->where('ends_at >', $now)
            ->update('sek_live_flash_sale', array('ends_at' => $now, 'updated_at' => $now));
        $this->db->insert('sek_live_flash_sale', array(
            'live_id' => (int) $live['live_id'],
            'service_id' => $service_id,
            'discount_price' => round($discount_price, 2),
            'starts_at' => $now,
            'ends_at' => $ends,
            'stock_limit' => $stock_limit,
            'sold_count' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        $fresh = $this->find_live((int) $live['live_id']);
        $this->api_response->ok(array('live' => $this->payload($fresh, FALSE, 0)));
    }

    /** DELETE /live/{id}/flash-sale/{service_id} — host ends a flash sale early. */
    public function stop_flash_sale($live_id = 0, $service_id = 0)
    {
        if (!$this->require_method('DELETE') || !$this->require_auth()) {
            return;
        }
        $live = $this->find_live((int) $live_id);
        if ($live === NULL) {
            $this->api_response->error('not_found', 'Live tidak ditemukan.', 404);
            return;
        }
        if (!$this->can_manage($live)) {
            $this->api_response->error('forbidden', 'Hanya host yang dapat menghentikan flash sale.', 403);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->where('live_id', (int) $live['live_id'])
            ->where('service_id', (int) $service_id)
            ->where('ends_at >', $now)
            ->update('sek_live_flash_sale', array('ends_at' => $now, 'updated_at' => $now));
        $fresh = $this->find_live((int) $live['live_id']);
        $this->api_response->ok(array('live' => $this->payload($fresh, FALSE, 0)));
    }

    /** GET /live/{id}/vouchers — list active vouchers with claim state. */
    public function vouchers($live_id = 0)
    {
        if (!$this->require_method('GET') || !$this->require_auth()) {
            return;
        }
        $live = $this->find_live((int) $live_id);
        if ($live === NULL) {
            $this->api_response->error('not_found', 'Live tidak ditemukan.', 404);
            return;
        }
        $this->api_response->ok(array(
            'data' => $this->vouchers_for((int) $live['live_id'], (int) $this->api_auth->user_id()),
        ));
    }

    /** POST /live/{id}/voucher — host creates a voucher. */
    public function voucher($live_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $live = $this->find_live((int) $live_id);
        if ($live === NULL) {
            $this->api_response->error('not_found', 'Live tidak ditemukan.', 404);
            return;
        }
        if (!$this->can_manage($live)) {
            $this->api_response->error('forbidden', 'Hanya host yang dapat membuat voucher.', 403);
            return;
        }
        if ((string) $live['status'] !== 'live') {
            $this->api_response->error('unprocessable', 'Voucher hanya bisa dibuat saat live berlangsung.', 422);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $type = isset($body['discount_type']) ? strtolower(trim((string) $body['discount_type'])) : '';
        if (!in_array($type, array('percent', 'fixed'), TRUE)) {
            $this->api_response->error('validation_error', 'Tipe voucher harus percent atau fixed.', 422);
            return;
        }
        $value = isset($body['discount_value']) ? (float) $body['discount_value'] : 0;
        if ($value <= 0 || ($type === 'percent' && $value > 90)) {
            $this->api_response->error('validation_error', 'Nilai voucher tidak valid.', 422);
            return;
        }
        $min_spend = isset($body['min_spend']) ? max(0.0, (float) $body['min_spend']) : 0.0;
        $max_discount = NULL;
        if ($type === 'percent' && isset($body['max_discount']) && $body['max_discount'] !== NULL && $body['max_discount'] !== '') {
            $max_discount = (float) $body['max_discount'];
            if ($max_discount <= 0) {
                $max_discount = NULL;
            }
        }
        $quota = isset($body['quota']) ? (int) $body['quota'] : 0;
        if ($quota < 0) {
            $quota = 0;
        }
        $duration = isset($body['duration_minutes']) ? (int) $body['duration_minutes'] : 60;
        if ($duration < 1 || $duration > 1440) {
            $duration = 60;
        }
        $provided_code = isset($body['code']) ? preg_replace('/[^A-Za-z0-9]/', '', (string) $body['code']) : '';
        $base_code = strtoupper(substr((string) $provided_code, 0, 12));
        if ($base_code === '') {
            $base_code = 'LIVE' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
        }
        $code = $base_code;
        for ($attempt = 0; $attempt < 10; $attempt++) {
            if ($this->db->where('live_id', (int) $live['live_id'])
                ->where('code', $code)->count_all_results('sek_live_voucher') === 0) {
                break;
            }
            $code = substr($base_code, 0, 10) . strtoupper(substr(bin2hex(random_bytes(2)), 0, 3));
        }
        $now = gmdate('Y-m-d H:i:s');
        $ends = gmdate('Y-m-d H:i:s', time() + $duration * 60);
        $this->db->insert('sek_live_voucher', array(
            'live_id' => (int) $live['live_id'],
            'code' => $code,
            'discount_type' => $type,
            'discount_value' => round($value, 2),
            'min_spend' => round($min_spend, 2),
            'max_discount' => $max_discount !== NULL ? round($max_discount, 2) : NULL,
            'quota' => $quota,
            'claimed_count' => 0,
            'used_count' => 0,
            'starts_at' => $now,
            'ends_at' => $ends,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        $voucher_id = (int) $this->db->insert_id();
        $row = $this->db->where('voucher_id', $voucher_id)->limit(1)
            ->get('sek_live_voucher')->row_array();
        $this->api_response->json(array(
            'voucher' => $this->voucher_payload($row, (int) $this->api_auth->user_id()),
        ), 201);
    }

    /** DELETE /live/{id}/voucher/{voucher_id} — host stops a voucher early. */
    public function stop_voucher($live_id = 0, $voucher_id = 0)
    {
        if (!$this->require_method('DELETE') || !$this->require_auth()) {
            return;
        }
        $live = $this->find_live((int) $live_id);
        if ($live === NULL) {
            $this->api_response->error('not_found', 'Live tidak ditemukan.', 404);
            return;
        }
        if (!$this->can_manage($live)) {
            $this->api_response->error('forbidden', 'Hanya host yang dapat menghentikan voucher.', 403);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->where('voucher_id', (int) $voucher_id)
            ->where('live_id', (int) $live['live_id'])
            ->update('sek_live_voucher', array('ends_at' => $now, 'updated_at' => $now));
        $this->api_response->ok(array('ended' => TRUE));
    }

    /** POST /live/{id}/voucher/{voucher_id}/claim — viewer claims a voucher. */
    public function claim_voucher($live_id = 0, $voucher_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $live = $this->find_live((int) $live_id);
        if ($live === NULL) {
            $this->api_response->error('not_found', 'Live tidak ditemukan.', 404);
            return;
        }
        $row = $this->db->where('voucher_id', (int) $voucher_id)
            ->where('live_id', (int) $live['live_id'])->limit(1)
            ->get('sek_live_voucher')->row_array();
        if (!is_array($row)) {
            $this->api_response->error('not_found', 'Voucher tidak ditemukan.', 404);
            return;
        }
        $now = time();
        $ends = !empty($row['ends_at']) ? strtotime((string) $row['ends_at']) : NULL;
        if ($ends !== FALSE && $ends !== NULL && $ends <= $now) {
            $this->api_response->error('unprocessable', 'Voucher sudah berakhir.', 422);
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        $existing = $this->db->where('voucher_id', (int) $row['voucher_id'])
            ->where('user_id', $user_id)->limit(1)
            ->get('sek_live_voucher_claim')->row_array();
        if (!is_array($existing)) {
            $quota = (int) $row['quota'];
            if ($quota > 0 && (int) $row['claimed_count'] >= $quota) {
                $this->api_response->error('unprocessable', 'Kuota voucher habis.', 422);
                return;
            }
            $this->db->insert('sek_live_voucher_claim', array(
                'voucher_id' => (int) $row['voucher_id'],
                'user_id' => $user_id,
                'claimed_at' => gmdate('Y-m-d H:i:s'),
            ));
            $this->db->set('claimed_count', 'claimed_count + 1', FALSE)
                ->set('updated_at', gmdate('Y-m-d H:i:s'))
                ->where('voucher_id', (int) $row['voucher_id'])
                ->update('sek_live_voucher');
        }
        $row = $this->db->where('voucher_id', (int) $row['voucher_id'])->limit(1)
            ->get('sek_live_voucher')->row_array();
        $this->api_response->ok(array(
            'claimed' => TRUE,
            'voucher' => $this->voucher_payload($row, $user_id),
        ));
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
        if (isset($live['comments_enabled']) && (int) $live['comments_enabled'] !== 1) {
            $this->api_response->error('unprocessable', 'Komentar dimatikan oleh host.', 422);
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        $host_user_id = (int) $live['host_user_id'];
        $host_role = $this->sek_account_model->member_role((int) $live['host_account_id'], $user_id);
        $is_host = $user_id === $host_user_id || in_array($host_role, array('owner', 'manager'), TRUE);
        if (!$is_host) {
            $banned = $this->db->where('live_id', (int) $live['live_id'])->where('user_id', $user_id)
                ->count_all_results('sek_live_ban') > 0;
            if ($banned) {
                $this->api_response->error('forbidden', 'Anda diblokir dari komentar live ini.', 403);
                return;
            }
            $slow = max(0, (int) ($live['slow_mode_seconds'] ?? 0));
            if ($slow > 0) {
                $last = $this->db->select('created_at')->where('live_id', (int) $live['live_id'])
                    ->where('user_id', $user_id)->where('deleted_at IS NULL', NULL, FALSE)
                    ->order_by('comment_id', 'DESC')->limit(1)->get('sek_live_comment')->row_array();
                if (is_array($last) && strtotime((string) $last['created_at']) + $slow > time()) {
                    $wait = max(1, (int) (strtotime((string) $last['created_at']) + $slow - time()));
                    $this->api_response->error('rate_limited', 'Mode lambat: tunggu ' . $wait . ' detik.', 429);
                    return;
                }
            }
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
        if ($this->moderation_block($text, 'live_comment', (int) $live['live_id'])) {
            return;
        }
        $blocked = $this->blocked_words_list($live);
        if ($blocked) {
            $lower = function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
            foreach ($blocked as $word) {
                if (mb_strpos($lower, $word) !== FALSE) {
                    $this->api_response->error('validation_error', 'Komentar mengandung kata terlarang.', 422);
                    return;
                }
            }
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
        if (!$this->api_auth->rate_limit('live_like|' . $this->api_auth->user_id(), 600, 60, 60)) {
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

    /** POST /live/{id}/moderation — host sets slow mode and blocked words. */
    public function moderation($live_id = 0)
    {
        if (!$this->require_method(array('POST', 'PATCH')) || !$this->require_auth()) return;
        $live = $this->find_live((int) $live_id);
        if ($live === NULL) return;
        if (!$this->is_live_host($live)) {
            $this->api_response->error('forbidden', 'Hanya host yang dapat mengatur moderasi.', 403);
            return;
        }
        $body = $this->body();
        if ($body === NULL) return;
        $update = array('updated_at' => gmdate('Y-m-d H:i:s'));
        if (array_key_exists('slow_mode_seconds', $body)) {
            $slow = (int) $body['slow_mode_seconds'];
            if ($slow < 0 || $slow > 300) {
                $this->api_response->error('validation_error', 'Mode lambat 0–300 detik.', 422);
                return;
            }
            $update['slow_mode_seconds'] = $slow;
        }
        if (array_key_exists('blocked_words', $body)) {
            $raw = is_array($body['blocked_words']) ? implode(',', $body['blocked_words']) : (string) $body['blocked_words'];
            $raw = mb_substr(trim($raw), 0, 500);
            $update['blocked_words'] = $raw === '' ? NULL : $raw;
        }
        $this->db->where('live_id', (int) $live['live_id'])->update('sek_live', $update);
        $fresh = $this->find_live((int) $live['live_id']);
        $this->api_response->ok(array('live' => $this->payload($fresh, FALSE, 0)));
    }

    /** POST /live/{id}/ban — host blocks a viewer from commenting. */
    public function ban($live_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $live = $this->find_live((int) $live_id);
        if ($live === NULL) return;
        if (!$this->is_live_host($live)) {
            $this->api_response->error('forbidden', 'Hanya host yang dapat memblokir penonton.', 403);
            return;
        }
        $body = $this->body();
        if ($body === NULL) return;
        $user_id = (int) ($body['user_id'] ?? 0);
        if ($user_id <= 0 || $user_id === (int) $live['host_user_id']) {
            $this->api_response->error('validation_error', 'Pengguna tidak valid.', 422);
            return;
        }
        $exists = $this->db->where('live_id', (int) $live['live_id'])->where('user_id', $user_id)
            ->count_all_results('sek_live_ban') > 0;
        if (!$exists) {
            $this->db->insert('sek_live_ban', array(
                'live_id' => (int) $live['live_id'],
                'user_id' => $user_id,
                'banned_by' => (int) $this->api_auth->user_id(),
                'created_at' => gmdate('Y-m-d H:i:s'),
            ));
        }
        $this->db->where('live_id', (int) $live['live_id'])->where('user_id', $user_id)
            ->update('sek_live_comment', array('deleted_at' => gmdate('Y-m-d H:i:s')));
        $this->api_response->ok(array('banned' => TRUE, 'user_id' => $user_id));
    }

    /** POST /live/{id}/unban/{user_id} — host lifts a viewer block. */
    public function unban($live_id = 0, $user_id = 0)
    {
        if (!$this->require_method(array('POST', 'DELETE')) || !$this->require_auth()) return;
        $live = $this->find_live((int) $live_id);
        if ($live === NULL) return;
        if (!$this->is_live_host($live)) {
            $this->api_response->error('forbidden', 'Hanya host yang dapat membuka blokir.', 403);
            return;
        }
        $this->db->where('live_id', (int) $live['live_id'])->where('user_id', (int) $user_id)
            ->delete('sek_live_ban');
        $this->api_response->ok(array('banned' => FALSE, 'user_id' => (int) $user_id));
    }

    private function is_live_host($live)
    {
        $user_id = (int) $this->api_auth->user_id();
        if ($user_id === (int) $live['host_user_id']) return TRUE;
        $role = $this->sek_account_model->member_role((int) $live['host_account_id'], $user_id);
        return in_array($role, array('owner', 'manager'), TRUE);
    }

    private function blocked_words_list($live)
    {
        $raw = isset($live['blocked_words']) ? (string) $live['blocked_words'] : '';
        if (trim($raw) === '') return array();
        $list = array();
        foreach (preg_split('/[,\\n]+/', $raw) as $word) {
            $word = trim(function_exists('mb_strtolower') ? mb_strtolower($word, 'UTF-8') : strtolower($word));
            if ($word !== '' && mb_strlen($word) >= 2) $list[] = $word;
        }
        return $list;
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
            ->where_in('status', array('pending', 'live'))
            ->update('sek_live_guest', array(
                'status' => 'ended', 'decided_at' => $now, 'ended_at' => $now,
            ));
        $this->db->where('live_id', (int) $live['live_id'])
            ->update('sek_live', array('status' => 'ended', 'ended_at' => $now, 'updated_at' => $now));
        $live = $this->find_live((int) $live['live_id']);
        $this->api_response->ok(array('live' => $this->payload($live, FALSE, 0)));
    }
}
