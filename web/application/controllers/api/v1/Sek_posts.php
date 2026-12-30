<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Posts, contact/nearby feed, profile grid, likes, comments, and reports. */
class Sek_posts extends Sek_api_base
{
    public function feed()
    {
        if (!$this->require_method('GET')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $lat = $this->input->get('lat', TRUE);
        $lng = $this->input->get('lng', TRUE);
        $radius = (int) $this->input->get('radius', TRUE);
        // Hard cap: the feed never includes nearby accounts beyond 2 km.
        $radius = $radius > 0 ? max(100, min(2000, $radius)) : 2000;
        $limit = (int) $this->input->get('limit', TRUE);
        $limit = $limit > 0 ? min(50, $limit) : 20;
        $before = (int) $this->input->get('before_id', TRUE);
        $scope_filter = strtolower(trim((string) $this->input->get('scope', TRUE)));
        if ($scope_filter === '') {
            $scope_filter = 'all';
        }
        if (!in_array($scope_filter, array('all', 'nearby', 'contact'), TRUE)) {
            $this->api_response->error('validation_error', 'scope harus all, nearby, atau contact.', 422);
            return;
        }

        if (($lat !== NULL && $lat !== '') || ($lng !== NULL && $lng !== '')) {
            if (!$this->valid_lat($lat) || !$this->valid_lng($lng)) {
                $this->api_response->error('validation_error', 'lat/lng tidak valid.', 422);
                return;
            }
        } else {
            $lat = NULL;
            $lng = NULL;
        }
        // The viewer position is only used to filter nearby posts; it is never
        // exposed to other users, so feed viewing does not need a share consent.
        $scope = $this->feed_scope($lat, $lng, $radius);
        $scope_ids = $scope['ids'];
        if ($scope_filter !== 'all') {
            $scope_ids = array_values(array_filter($scope_ids, static function ($account_id) use ($scope, $scope_filter) {
                if (!isset($scope['meta'][$account_id])) {
                    return FALSE;
                }
                if ($scope_filter === 'nearby') {
                    return !empty($scope['meta'][$account_id]['distance_m']);
                }
                return isset($scope['meta'][$account_id]['feed_source'])
                    && (string) $scope['meta'][$account_id]['feed_source'] === $scope_filter;
            }));
        }
        $rows = $scope_ids
            ? $this->sek_post_model->feed($scope_ids, $before, $limit)
            : array();
        $meta = $scope['meta'];
        $rows = $this->filter_visibility($rows, $meta);
        // No out-of-radius fallback: the feed only contains own accounts,
        // saved contacts, and accounts inside the 2 km radius.
        $fallback = FALSE;
        $has_more = count($rows) > $limit;
        if ($has_more) {
            $rows = array_slice($rows, 0, $limit);
        }
        $this->api_response->ok(array(
            'data' => $this->post_payloads($rows, $meta),
            'has_more' => $has_more,
            'fallback' => $fallback,
            'radius_m' => $lat !== NULL ? $radius : NULL,
        ));
    }

    /** GET /reels — vertical video feed (public + own/followed). */
    public function reels()
    {
        if (!$this->require_method('GET') || !$this->require_auth()) {
            return;
        }
        $limit = (int) $this->input->get('limit', TRUE);
        $limit = $limit > 0 ? min(30, $limit) : 12;
        $before = (int) $this->input->get('before_id', TRUE);
        $user_id = (int) $this->api_auth->user_id();
        $allowed = array();
        foreach ($this->sek_account_model->list_for_user($user_id) as $account) {
            $aid = (int) $account['account_id'];
            $allowed[] = $aid;
            foreach ($this->db->select('following_account_id')->where('follower_account_id', $aid)
                ->get('sek_follow')->result_array() as $row) {
                $allowed[] = (int) $row['following_account_id'];
            }
        }
        $allowed = array_values(array_unique($allowed));
        $rows = $this->sek_post_model->video_feed($allowed, $before > 0 ? $before : NULL, $limit);
        $has_more = count($rows) > $limit;
        if ($has_more) $rows = array_slice($rows, 0, $limit);
        $this->api_response->ok(array(
            'data' => $this->post_payloads($rows, array()),
            'has_more' => $has_more,
        ));
    }

    public function index()
    {
        if (!$this->require_method('POST')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $account = $this->account_context(TRUE);
        if ($account === NULL) {
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $caption = isset($body['caption']) ? trim((string) $body['caption']) : '';
        if (mb_strlen($caption) > 2200) {
            $this->api_response->error('validation_error', 'Caption maksimal 2200 karakter.', 422);
            return;
        }
        if ($this->moderation_block($caption, 'post')) {
            return;
        }
        $media_ids = isset($body['media_ids']) && is_array($body['media_ids'])
            ? array_values(array_unique(array_map('intval', $body['media_ids'])))
            : array();
        $media_ids = array_values(array_filter($media_ids, function ($id) {
            return $id > 0;
        }));
        if (count($media_ids) > 5) {
            $this->api_response->error('validation_error', 'Maksimal 5 media per post.', 422);
            return;
        }
        if ($caption === '' && !$media_ids) {
            $this->api_response->error('validation_error', 'Post memerlukan caption atau media.', 422);
            return;
        }
        foreach ($media_ids as $media_id) {
            $media = $this->sek_media_model->find($media_id);
            if (!is_array($media)
                || (int) $media['owner_user_id'] !== (int) $this->api_auth->user_id()
                || (string) $media['status'] !== 'ready'
                || (string) $media['purpose'] !== 'post'
                || !preg_match('#^(image|video)/#', (string) $media['mime'])) {
                $this->api_response->error('validation_error', 'media_ids berisi media yang tidak valid.', 422);
                return;
            }
        }

        $is_promo = !empty($body['is_promo']);
        $promo_text = isset($body['promo_text']) ? trim((string) $body['promo_text']) : NULL;
        if ($promo_text !== NULL && mb_strlen($promo_text) > 80) {
            $this->api_response->error('validation_error', 'promo_text maksimal 80 karakter.', 422);
            return;
        }
        // Promo is a business feature; personal accounts never create it.
        if ((string) $account['type_code'] === 'personal') {
            $is_promo = FALSE;
            $promo_text = NULL;
        }
        $visibility = isset($body['visibility'])
            ? strtolower(trim((string) $body['visibility'])) : 'nearby';
        if (!in_array($visibility, array('public', 'nearby', 'contacts'), TRUE)) {
            $this->api_response->error('validation_error', 'visibility harus public, nearby, atau contacts.', 422);
            return;
        }
        $post_id = $this->sek_post_model->create(
            $this->api_auth->user_id(),
            (int) $account['account_id'],
            $caption,
            $media_ids,
            $is_promo,
            $promo_text,
            $visibility
        );
        if ($post_id === NULL) {
            $this->api_response->error('server_error', 'Post gagal disimpan.', 500);
            return;
        }
        $post = $this->sek_post_model->find($post_id);
        $this->api_response->json(array('post' => $this->post_payload($post)), 201);
    }

    /** GET /posts/search?q=&kind=post|reel — search post/reel captions. */
    public function search()
    {
        if (!$this->require_method('GET') || !$this->require_auth()) return;
        $query = trim((string) $this->input->get('q', TRUE));
        if (mb_strlen($query) < 2) {
            $this->api_response->ok(array('data' => array()));
            return;
        }
        $query = mb_substr($query, 0, 100);
        $limit = (int) $this->input->get('limit', TRUE);
        $limit = $limit > 0 ? min(30, $limit) : 20;
        $reels_only = strtolower(trim((string) $this->input->get('kind', TRUE))) === 'reel';
        $user_id = (int) $this->api_auth->user_id();
        $allowed = array();
        foreach ($this->sek_account_model->list_for_user($user_id) as $account) {
            $aid = (int) $account['account_id'];
            $allowed[] = $aid;
            foreach ($this->db->select('following_account_id')->where('follower_account_id', $aid)
                ->get('sek_follow')->result_array() as $row) {
                $allowed[] = (int) $row['following_account_id'];
            }
        }
        $rows = $this->sek_post_model->search_posts($query, $limit, $reels_only, $allowed);
        $this->api_response->ok(array('data' => $this->post_payloads($rows, array())));
    }

    public function show($post_id = 0)
    {
        if (!$this->require_method(array('GET', 'PATCH', 'DELETE'))) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $post = $this->post_for((int) $post_id);
        if ($post === NULL) {
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) === 'PATCH') {
            $this->update_post($post);
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) === 'DELETE') {
            $this->delete_post($post);
            return;
        }
        $this->api_response->ok(array('post' => $this->post_payload($post)));
    }

    /** POST /posts/{id}/boost — pay from wallet to feature a post in the feed. */
    public function boost($post_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $post = $this->sek_post_model->find((int) $post_id);
        if (!is_array($post) || (string) $post['status'] !== 'active') {
            $this->api_response->error('not_found', 'Post tidak ditemukan.', 404);
            return;
        }
        $role = $this->sek_account_model->member_role((int) $post['account_id'], (int) $this->api_auth->user_id());
        if ((int) $post['user_id'] !== (int) $this->api_auth->user_id()
            && !in_array($role, array('owner', 'manager'), TRUE)) {
            $this->api_response->error('forbidden', 'Tidak dapat mem-boost post ini.', 403);
            return;
        }
        $body = $this->body();
        if ($body === NULL) return;
        $days = isset($body['days']) ? (int) $body['days'] : 1;
        $days = max(1, min(30, $days));
        $account = $this->sek_account_model->find((int) $post['account_id']);
        $currency = strtoupper((string) ($account['currency_code'] ?? 'IDR'));
        $min = $currency === 'IDR' ? 5000.0 : 1.0;
        $budget = isset($body['budget']) && is_numeric($body['budget']) ? round((float) $body['budget'], 2) : 0.0;
        if ($budget < $min) {
            $this->api_response->error('validation_error', 'Anggaran boost minimal ' . ($currency === 'IDR' ? 'Rp5.000' : '1') . '.', 422);
            return;
        }
        $owner_user_id = (int) ($account['user_id'] ?? 0);
        $this->load->model('sek_wallet_model');
        if ($this->sek_wallet_model->balance($owner_user_id, $currency) < $budget) {
            $this->api_response->error('insufficient_balance', 'Saldo tidak cukup untuk boost.', 422);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->trans_start();
        $this->db->insert('sek_post_boost', array(
            'post_id' => (int) $post_id,
            'account_id' => (int) $post['account_id'],
            'user_id' => (int) $this->api_auth->user_id(),
            'budget' => $budget,
            'currency_code' => $currency,
            'days' => $days,
            'status' => 'active',
            'start_at' => $now,
            'end_at' => gmdate('Y-m-d H:i:s', time() + $days * 86400),
            'created_at' => $now,
        ));
        $boost_id = (int) $this->db->insert_id();
        $this->sek_wallet_model->post(
            $owner_user_id,
            (int) $post['account_id'],
            $currency,
            -1.0 * $budget,
            'post_boost',
            'post_boost',
            $boost_id,
            'Boost post #' . (int) $post_id
        );
        $this->load->model('sek_ledger_model');
        $this->sek_ledger_model->post('post_boost', $boost_id, array(
            array('account' => 'seller_payable', 'debit' => $budget, 'credit' => 0),
            array('account' => 'platform_revenue', 'debit' => 0, 'credit' => $budget),
        ), 'Boost post #' . (int) $post_id);
        $this->db->trans_complete();
        if (!$this->db->trans_status()) {
            $this->api_response->error('server_error', 'Boost gagal diproses.', 500);
            return;
        }
        $row = $this->db->where('boost_id', $boost_id)->get('sek_post_boost')->row_array();
        $this->api_response->json(array(
            'boost' => array(
                'boost_id' => (int) $row['boost_id'],
                'post_id' => (int) $row['post_id'],
                'budget' => (float) $row['budget'],
                'currency' => (string) $row['currency_code'],
                'days' => (int) $row['days'],
                'status' => (string) $row['status'],
                'start_at' => $this->utc($row['start_at']),
                'end_at' => $this->utc($row['end_at']),
            ),
        ), 201);
    }

    private function update_post($post)
    {
        $role = $this->sek_account_model->member_role((int) $post['account_id'], $this->api_auth->user_id());
        if ((int) $post['user_id'] !== (int) $this->api_auth->user_id()
            && !in_array($role, array('owner', 'manager'), TRUE)) {
            $this->api_response->error('forbidden', 'Tidak dapat mengubah post ini.', 403);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $caption = array_key_exists('caption', $body)
            ? trim((string) $body['caption'])
            : (string) $post['caption'];
        if (mb_strlen($caption) > 2200) {
            $this->api_response->error('validation_error', 'Caption maksimal 2200 karakter.', 422);
            return;
        }
        if ($this->moderation_block($caption, 'post', (int) $post['post_id'])) {
            return;
        }
        $media_ids = NULL;
        if (array_key_exists('media_ids', $body) && is_array($body['media_ids'])) {
            $media_ids = array_values(array_unique(array_map('intval', $body['media_ids'])));
            $media_ids = array_values(array_filter($media_ids, function ($id) {
                return $id > 0;
            }));
            if (count($media_ids) > 5) {
                $this->api_response->error('validation_error', 'Maksimal 5 media per post.', 422);
                return;
            }
            foreach ($media_ids as $media_id) {
                $media = $this->sek_media_model->find($media_id);
                if (!is_array($media)
                    || (int) $media['owner_user_id'] !== (int) $this->api_auth->user_id()
                    || (string) $media['status'] !== 'ready'
                    || (string) $media['purpose'] !== 'post'
                    || !preg_match('#^(image|video)/#', (string) $media['mime'])) {
                    $this->api_response->error('validation_error', 'media_ids berisi media yang tidak valid.', 422);
                    return;
                }
            }
        }
        $media_count = $media_ids !== NULL
            ? count($media_ids)
            : $this->db->where('post_id', (int) $post['post_id'])->count_all_results('sek_post_media');
        if ($caption === '' && $media_count === 0) {
            $this->api_response->error('validation_error', 'Post memerlukan caption atau media.', 422);
            return;
        }
        $is_promo = array_key_exists('is_promo', $body) ? !empty($body['is_promo']) : NULL;
        $promo_text = array_key_exists('promo_text', $body)
            ? trim((string) $body['promo_text']) : NULL;
        if ($promo_text !== NULL && mb_strlen($promo_text) > 80) {
            $this->api_response->error('validation_error', 'promo_text maksimal 80 karakter.', 422);
            return;
        }
        $post_account = $this->sek_account_model->find((int) $post['account_id']);
        if (is_array($post_account)
            && (string) $post_account['type_code'] === 'personal') {
            $is_promo = FALSE;
            $promo_text = NULL;
        }
        $visibility = array_key_exists('visibility', $body)
            ? strtolower(trim((string) $body['visibility'])) : NULL;
        if ($visibility !== NULL && !in_array($visibility, array('public', 'nearby', 'contacts'), TRUE)) {
            $this->api_response->error('validation_error', 'visibility harus public, nearby, atau contacts.', 422);
            return;
        }
        $filter = array_key_exists('filter', $body)
            ? strtolower(trim((string) $body['filter'])) : NULL;
        if ($filter !== NULL && !in_array($filter, array('none', 'warm', 'cool', 'mono', 'retro', 'vivid'), TRUE)) {
            $filter = NULL;
        }
        $this->sek_post_model->update(
            (int) $post['post_id'],
            $caption,
            $media_ids,
            $is_promo,
            $promo_text,
            $visibility,
            $filter
        );
        $fresh = $this->sek_post_model->find((int) $post['post_id']);
        $this->api_response->ok(array('post' => $this->post_payload($fresh)));
    }

    public function profile($account_id = 0)
    {
        if (!$this->require_method('GET')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $account = $this->sek_account_model->find((int) $account_id);
        if (!is_array($account) || (string) $account['status'] !== 'active' || $this->viewer_blocked((int) $account_id)) {
            $this->api_response->error('not_found', 'Akun tidak ditemukan.', 404);
            return;
        }
        $limit = (int) $this->input->get('limit', TRUE);
        $limit = $limit > 0 ? min(50, $limit) : 20;
        $before = (int) $this->input->get('before_id', TRUE);
        $rows = $this->sek_post_model->profile_posts((int) $account_id, $before, $limit);
        $has_more = count($rows) > $limit;
        if ($has_more) {
            $rows = array_slice($rows, 0, $limit);
        }
        $this->api_response->ok(array(
            'data' => $this->post_payloads($rows),
            'has_more' => $has_more,
            'total' => $this->sek_post_model->profile_post_count((int) $account_id),
        ));
    }

    public function like($post_id = 0)
    {
        if (!$this->require_method(array('POST', 'DELETE'))) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $post = $this->post_for((int) $post_id);
        if ($post === NULL) {
            return;
        }
        $before = $this->sek_post_model->counts(array((int) $post_id), $this->api_auth->user_id());
        $was_liked = !empty($before[(int) $post_id]['liked']);
        if (strtoupper((string) $this->input->method(TRUE)) === 'DELETE') {
            $this->sek_post_model->unlike((int) $post_id, $this->api_auth->user_id());
            $liked = FALSE;
        } else {
            $this->sek_post_model->like((int) $post_id, $this->api_auth->user_id());
            $liked = TRUE;
            if (!$was_liked && (int) $post['user_id'] !== (int) $this->api_auth->user_id()) {
                $this->sek_notifier->notify_aggregated(
                    (int) $post['user_id'],
                    'post_like',
                    'post:' . (int) $post_id . ':like',
                    (string) $this->api_auth->user()['display_name'],
                    'menyukai post anda',
                    'Post anda' . (isset($post['caption']) && $post['caption'] !== '' ? ': ' . mb_substr((string) $post['caption'], 0, 120) : ''),
                    array('post_id' => (int) $post_id)
                );
            }
        }
        $counts = $this->sek_post_model->counts(array((int) $post_id), $this->api_auth->user_id());
        $this->api_response->ok(array(
            'status' => $liked ? 'liked' : 'unliked',
            'post_id' => (int) $post_id,
            'liked' => $liked,
            'like_count' => isset($counts[(int) $post_id]) ? $counts[(int) $post_id]['like_count'] : 0,
        ));
    }

    public function comments($post_id = 0)
    {
        if (!$this->require_method(array('GET', 'POST'))) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $post = $this->post_for((int) $post_id);
        if ($post === NULL) {
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) === 'GET') {
            $limit = (int) $this->input->get('limit', TRUE);
            $limit = $limit > 0 ? min(100, $limit) : 50;
            $before = (int) $this->input->get('before_id', TRUE);
            $rows = $this->sek_post_model->comments((int) $post_id, $before, $limit);
            $has_more = count($rows) > $limit;
            if ($has_more) {
                $rows = array_slice($rows, 0, $limit);
            }
            $comment_ids = array();
            foreach ($rows as $row) {
                $comment_ids[] = (int) $row['comment_id'];
            }
            $like_counts = $this->sek_post_model->comment_like_counts(
                $comment_ids,
                $this->api_auth->user_id()
            );
            $data = array();
            foreach ($rows as $row) {
                $data[] = $this->comment_payload(
                    $row,
                    $like_counts[(int) $row['comment_id']] ?? array()
                );
            }
            $this->api_response->ok(array('data' => $data, 'has_more' => $has_more));
            return;
        }

        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $text = isset($body['body']) ? trim((string) $body['body']) : '';
        if ($text === '' || mb_strlen($text) > 1000) {
            $this->api_response->error('validation_error', 'Komentar 1–1000 karakter.', 422);
            return;
        }
        if ($this->moderation_block($text, 'comment', (int) $post_id)) {
            return;
        }
        $parent_id = isset($body['parent_comment_id']) ? (int) $body['parent_comment_id'] : 0;
        $parent_comment = NULL;
        if ($parent_id > 0) {
            $parent_comment = $this->sek_post_model->comment($parent_id);
            if (!is_array($parent_comment)
                || (int) $parent_comment['post_id'] !== (int) $post_id
                || !empty($parent_comment['deleted_at'])) {
                $this->api_response->error('validation_error', 'Komentar induk tidak valid.', 422);
                return;
            }
        }
        // One level of threading: a reply to a reply stays under the root.
        $thread_root_id = $parent_comment !== NULL
            ? (int) ($parent_comment['parent_comment_id'] ?? 0)
            : 0;
        if ($thread_root_id <= 0) {
            $thread_root_id = $parent_id;
        }
        $comment_id = $this->sek_post_model->add_comment(
            (int) $post_id,
            $this->api_auth->user_id(),
            $text,
            $this->viewer_account_id(),
            $thread_root_id > 0 ? $thread_root_id : NULL
        );
        $comment = $this->sek_post_model->comment($comment_id);
        $comment['display_name'] = (string) $this->api_auth->user()['display_name'];
        // Resolve the viewer account before starting the query: calling it
        // inside where() runs member_role() on the same query builder and
        // leaks its select list (unknown column handle).
        $viewer_account_id = $this->viewer_account_id();
        $account = $this->db
            ->select('account_id, handle, avatar_media_id, display_name')
            ->where('account_id', $viewer_account_id)
            ->limit(1)
            ->get('sek_account')
            ->row_array();
        if (is_array($account)) {
            $comment['account_id'] = (int) $account['account_id'];
            $comment['handle'] = $account['handle'];
            $comment['avatar_media_id'] = $account['avatar_media_id'];
            $comment['display_name'] = $account['display_name'];
        }
        $actor_name = (string) $this->api_auth->user()['display_name'];
        if (is_array($parent_comment)) {
            $parent_owner = (int) $parent_comment['user_id'];
            if ($parent_owner !== (int) $this->api_auth->user_id()) {
                $this->sek_notifier->notify_aggregated(
                    $parent_owner,
                    'comment_reply',
                    'comment:' . (int) $parent_id . ':reply',
                    $actor_name,
                    'mengomentari komentar anda',
                    mb_substr($text, 0, 120),
                    array(
                        'post_id' => (int) $post_id,
                        'comment_id' => (int) $comment_id,
                        'parent_comment_id' => (int) $parent_id,
                    )
                );
            }
        } elseif ((int) $post['user_id'] !== (int) $this->api_auth->user_id()) {
            $this->sek_notifier->notify_aggregated(
                (int) $post['user_id'],
                'post_comment',
                'post:' . (int) $post_id . ':comment',
                $actor_name,
                'mengomentari post anda',
                mb_substr($text, 0, 120),
                array('post_id' => (int) $post_id, 'comment_id' => $comment_id)
            );
        }
        $like = $this->sek_post_model->comment_like_counts(
            array($comment_id),
            $this->api_auth->user_id()
        );
        $this->api_response->json(array(
            'comment' => $this->comment_payload($comment, $like[$comment_id] ?? array()),
        ), 201);
    }

    public function like_comment($comment_id = 0)
    {
        if (!$this->require_method('POST')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $comment = $this->sek_post_model->comment((int) $comment_id);
        if (!is_array($comment) || !empty($comment['deleted_at'])) {
            $this->api_response->error('not_found', 'Komentar tidak ditemukan.', 404);
            return;
        }
        $post = $this->post_for((int) $comment['post_id']);
        if ($post === NULL) {
            return;
        }
        $result = $this->sek_post_model->toggle_comment_like(
            (int) $comment_id,
            $this->api_auth->user_id()
        );
        if ($result['liked'] && (int) $comment['user_id'] !== (int) $this->api_auth->user_id()) {
            $this->sek_notifier->notify_aggregated(
                (int) $comment['user_id'],
                'comment_like',
                'comment:' . (int) $comment_id . ':like',
                (string) $this->api_auth->user()['display_name'],
                'menyukai komentar anda',
                mb_substr((string) $comment['body'], 0, 120),
                array(
                    'post_id' => (int) $comment['post_id'],
                    'comment_id' => (int) $comment_id,
                )
            );
        }
        $this->api_response->ok($result);
    }

    public function delete_comment($comment_id = 0)
    {
        if (!$this->require_method('DELETE')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $comment = $this->sek_post_model->comment((int) $comment_id);
        if (!is_array($comment) || !empty($comment['deleted_at'])) {
            $this->api_response->error('not_found', 'Komentar tidak ditemukan.', 404);
            return;
        }
        $post = $this->sek_post_model->find((int) $comment['post_id']);
        $is_comment_author = (int) $comment['user_id'] === (int) $this->api_auth->user_id();
        $is_post_owner = is_array($post) && (int) $post['user_id'] === (int) $this->api_auth->user_id();
        if (!$is_comment_author && !$is_post_owner) {
            $this->api_response->error('forbidden', 'Tidak dapat menghapus komentar ini.', 403);
            return;
        }
        $this->sek_post_model->delete_comment((int) $comment_id);
        $this->api_response->ok(array('status' => 'deleted', 'comment_id' => (int) $comment_id));
    }

    public function report($post_id = 0)
    {
        if (!$this->require_method('POST')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $post = $this->post_for((int) $post_id);
        if ($post === NULL) {
            return;
        }
        if ((int) $post['user_id'] === (int) $this->api_auth->user_id()) {
            $this->api_response->error('unprocessable', 'Tidak dapat melaporkan post sendiri.', 422);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $category = isset($body['category']) ? strtolower(trim((string) $body['category'])) : '';
        $description = isset($body['description']) ? trim((string) $body['description']) : NULL;
        if (!in_array($category, array('spam', 'abuse', 'fraud', 'inappropriate', 'other'), TRUE)) {
            $this->api_response->error('validation_error', 'Kategori laporan tidak valid.', 422);
            return;
        }
        if ($description !== NULL && mb_strlen($description) > 1000) {
            $this->api_response->error('validation_error', 'Deskripsi maksimal 1000 karakter.', 422);
            return;
        }
        if (!$this->api_auth->rate_limit('post_report|' . $this->api_auth->user_id(), 10, 86400, 3600)) {
            $this->api_response->error('rate_limited', 'Terlalu banyak laporan hari ini.', 429);
            return;
        }
        $report_id = $this->sek_social_model->create_report(
            $this->api_auth->user_id(),
            (int) $post['account_id'],
            $category,
            $description,
            (int) $post_id
        );
        $this->api_response->json(array(
            'report' => array(
                'report_id' => $report_id,
                'post_id' => (int) $post_id,
                'category' => $category,
                'status' => 'open',
            ),
        ), 201);
    }

    private function delete_post($post)
    {
        $is_author = (int) $post['user_id'] === (int) $this->api_auth->user_id();
        $role = $this->sek_account_model->member_role((int) $post['account_id'], $this->api_auth->user_id());
        if (!$is_author && !in_array($role, array('owner', 'manager'), TRUE)) {
            $this->api_response->error('forbidden', 'Tidak dapat menghapus post ini.', 403);
            return;
        }
        $this->sek_post_model->soft_delete((int) $post['post_id']);
        $this->api_response->ok(array('status' => 'deleted', 'post_id' => (int) $post['post_id']));
    }

    private function post_for($post_id)
    {
        $post = $this->sek_post_model->find($post_id);
        if (!is_array($post) || (string) $post['status'] !== 'active'
            || (string) $post['account_status'] !== 'active'
            || $this->viewer_blocked((int) $post['account_id'])) {
            $this->api_response->error('not_found', 'Post tidak ditemukan.', 404);
            return NULL;
        }
        return $post;
    }

    private function viewer_blocked($account_id)
    {
        $viewer = $this->viewer_account_id();
        return $viewer !== NULL && $this->sek_account_model->blocked_between($viewer, (int) $account_id);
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

    private function feed_scope($lat, $lng, $radius)
    {
        $ids = array();
        $meta = array();
        foreach ($this->sek_account_model->list_for_user($this->api_auth->user_id()) as $account) {
            $account_id = (int) $account['account_id'];
            $ids[] = $account_id;
            $meta[$account_id] = array('feed_source' => 'own', 'distance_m' => NULL);
        }
        foreach ($this->sek_account_model->contact_account_ids_expanded($this->api_auth->user_id()) as $account_id) {
            $account_id = (int) $account_id;
            $ids[] = $account_id;
            if (!isset($meta[$account_id])) {
                $meta[$account_id] = array('feed_source' => 'contact', 'distance_m' => NULL);
            }
        }
        if ($lat !== NULL && $lng !== NULL) {
            foreach ($this->sek_account_model->nearby_account_distances($lat, $lng, $radius, 500) as $account_id => $distance) {
                $account_id = (int) $account_id;
                $ids[] = $account_id;
                // Rounding could produce 0 when both accounts share a point;
                // the app only shows a distance for values above zero.
                $meters = max(1, (int) round($distance));
                if (!isset($meta[$account_id])) {
                    $meta[$account_id] = array(
                        'feed_source' => 'nearby',
                        'distance_m' => $meters,
                    );
                } else {
                    // Keep own/contact labels but still expose the radius distance.
                    $meta[$account_id]['distance_m'] = $meters;
                }
            }
        }
        foreach ($this->sek_account_model->following_account_ids_for_user($this->api_auth->user_id()) as $account_id) {
            $account_id = (int) $account_id;
            $ids[] = $account_id;
            if (!isset($meta[$account_id])) {
                $meta[$account_id] = array('feed_source' => 'following', 'distance_m' => NULL);
            }
        }
        $blocked = $this->sek_account_model->blocked_account_ids($this->viewer_account_id());
        $ids = array_values(array_unique(array_diff($ids, $blocked)));
        foreach ($blocked as $blocked_id) {
            unset($meta[$blocked_id]);
        }
        return array('ids' => $ids, 'meta' => $meta);
    }

    private function filter_visibility($rows, $meta)
    {
        return array_values(array_filter($rows, static function ($row) use ($meta) {
            $visibility = isset($row['visibility']) ? (string) $row['visibility'] : 'nearby';
            $account_id = (int) $row['account_id'];
            $source = isset($meta[$account_id]['feed_source'])
                ? (string) $meta[$account_id]['feed_source'] : 'own';
            if ($source === 'own') {
                return TRUE;
            }
            if ($source === 'contact') {
                return in_array($visibility, array('public', 'nearby', 'contacts'), TRUE);
            }
            if ($source === 'nearby') {
                return in_array($visibility, array('public', 'nearby'), TRUE);
            }
            if ($source === 'following') {
                return in_array($visibility, array('public', 'nearby', 'contacts'), TRUE);
            }
            if ($source === 'public') {
                return $visibility === 'public';
            }
            return FALSE;
        }));
    }

    private function post_payloads($rows, $meta = array())
    {
        if (!$rows) {
            return array();
        }
        $ids = array();
        foreach ($rows as $row) {
            $ids[] = (int) $row['post_id'];
        }
        $counts = $this->sek_post_model->counts($ids, $this->api_auth->user_id());
        $media = $this->sek_post_model->media_for($ids);
        $data = array();
        foreach ($rows as $row) {
            $data[] = $this->post_payload($row, $counts, $media, $meta);
        }
        return $data;
    }

    private function post_payload($post, $counts = NULL, $media_map = NULL, $scope_meta = array())
    {
        $post_id = (int) $post['post_id'];
        if ($counts === NULL) {
            $counts = $this->sek_post_model->counts(array($post_id), $this->api_auth->user_id());
        }
        if ($media_map === NULL) {
            $media_map = $this->sek_post_model->media_for(array($post_id));
        }
        $media = array();
        if (isset($media_map[$post_id])) {
            foreach ($media_map[$post_id] as $item) {
                $media[] = array(
                    'media_id' => (int) $item['media_id'],
                    'mime' => (string) $item['mime'],
                    'width' => $item['width'] !== NULL ? (int) $item['width'] : NULL,
                    'height' => $item['height'] !== NULL ? (int) $item['height'] : NULL,
                    'url' => '/api/v1/media/' . (int) $item['media_id'],
                );
            }
        }
        $count = isset($counts[$post_id]) ? $counts[$post_id] : array('like_count' => 0, 'comment_count' => 0, 'liked' => FALSE);
        $meta = isset($scope_meta[(int) $post['account_id']])
            ? $scope_meta[(int) $post['account_id']]
            : array('feed_source' => NULL, 'distance_m' => NULL);
        return array(
            'post_id' => $post_id,
            'feed_source' => $meta['feed_source'],
            'distance_m' => $meta['distance_m'],
            'caption' => $post['caption'],
            'is_promo' => !empty($post['is_promo']),
            'promo_text' => $post['promo_text'] !== NULL ? (string) $post['promo_text'] : NULL,
            'is_boosted' => !empty($post['boosted_until']) && strtotime((string) $post['boosted_until']) > time(),
            'boosted_until' => !empty($post['boosted_until']) && strtotime((string) $post['boosted_until']) > time()
                ? $this->utc($post['boosted_until']) : NULL,
            'visibility' => isset($post['visibility']) ? (string) $post['visibility'] : 'nearby',
            'filter' => isset($post['filter']) && (string) $post['filter'] !== '' ? (string) $post['filter'] : 'none',
            'media' => $media,
            'like_count' => (int) $count['like_count'],
            'comment_count' => (int) $count['comment_count'],
            'liked' => (bool) $count['liked'],
            'account' => array(
                'account_id' => (int) $post['account_id'],
                'type_code' => (string) $post['type_code'],
                'type_label' => (string) $post['label_id'],
                'handle' => (string) $post['handle'],
                'display_name' => (string) $post['display_name'],
                'avatar_media_id' => $post['avatar_media_id'] !== NULL ? (int) $post['avatar_media_id'] : NULL,
                'verified' => !empty($post['verified_at'])
                    || (isset($post['identity_status']) && (string) $post['identity_status'] === 'verified'),
                'lat' => isset($post['lat']) && $post['lat'] !== NULL ? (float) $post['lat'] : NULL,
                'lng' => isset($post['lng']) && $post['lng'] !== NULL ? (float) $post['lng'] : NULL,
            ),
            'created_at' => $this->utc($post['created_at']),
            'updated_at' => $this->utc($post['updated_at']),
        );
    }

    private function comment_payload($row, $like = array())
    {
        return array(
            'comment_id' => (int) $row['comment_id'],
            'post_id' => (int) $row['post_id'],
            'user_id' => (int) $row['user_id'],
            'account_id' => isset($row['account_id']) && $row['account_id'] !== NULL ? (int) $row['account_id'] : NULL,
            'handle' => isset($row['handle']) ? $row['handle'] : NULL,
            'avatar_media_id' => isset($row['avatar_media_id']) && $row['avatar_media_id'] !== NULL ? (int) $row['avatar_media_id'] : NULL,
            'display_name' => isset($row['display_name']) ? (string) $row['display_name'] : NULL,
            'type_code' => isset($row['type_code']) ? (string) $row['type_code'] : 'personal',
            'handle_scope' => isset($row['handle_scope']) ? (string) $row['handle_scope'] : 'personal',
            'body' => (string) $row['body'],
            'parent_comment_id' => isset($row['parent_comment_id']) && $row['parent_comment_id'] !== NULL
                ? (int) $row['parent_comment_id'] : NULL,
            'like_count' => (int) ($like['like_count'] ?? 0),
            'liked' => !empty($like['liked']),
            'created_at' => $this->utc($row['created_at']),
        );
    }
}
