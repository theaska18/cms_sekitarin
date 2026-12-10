<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Ratings and short reviews for business accounts. */
class Sek_reviews extends Sek_api_base
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('sek_review_model');
    }

    public function index($account_id = 0)
    {
        if (!$this->require_method(array('GET', 'POST'))) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $account = $this->sek_account_model->find((int) $account_id);
        if (!is_array($account) || (string) $account['status'] !== 'active') {
            $this->api_response->error('not_found', 'Akun tidak ditemukan.', 404);
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) === 'POST') {
            $this->store($account);
            return;
        }
        $summary = $this->sek_review_model->summary((int) $account_id);
        $data = array();
        foreach ($this->sek_review_model->list_for((int) $account_id) as $row) {
            $data[] = array(
                'review_id' => (int) $row['review_id'],
                'user_id' => (int) $row['user_id'],
                'display_name' => (string) $row['display_name'],
                'rating' => (int) $row['rating'],
                'body' => $row['body'] !== NULL ? (string) $row['body'] : NULL,
                'reply_body' => $row['reply_body'] !== NULL ? (string) $row['reply_body'] : NULL,
                'replied_at' => $this->utc($row['replied_at']),
                'created_at' => $this->utc($row['created_at']),
                'updated_at' => $this->utc($row['updated_at']),
                'reviewer_avatar_media_id' => isset($row['reviewer_avatar_media_id'])
                    && $row['reviewer_avatar_media_id'] !== NULL
                    ? (int) $row['reviewer_avatar_media_id'] : NULL,
                'reviewer_handle' => (string) ($row['reviewer_handle'] ?? ''),
            );
        }
        $mine = $this->sek_review_model->mine((int) $account_id, $this->api_auth->user_id());
        $this->api_response->ok(array(
            'summary' => $summary,
            'data' => $data,
            'mine' => is_array($mine) ? array(
                'rating' => (int) $mine['rating'],
                'body' => $mine['body'] !== NULL ? (string) $mine['body'] : NULL,
            ) : NULL,
            'can_review' => (int) $account['user_id'] !== (int) $this->api_auth->user_id()
                && (string) $account['type_code'] !== 'personal',
        ));
    }


    /** Paged reviews for every business account owned by the signed-in user. */
    public function mine_business()
    {
        if (!$this->require_method('GET') || !$this->require_auth()) {
            return;
        }
        $ids = array();
        foreach ($this->sek_account_model->list_for_user($this->api_auth->user_id()) as $account) {
            if ((string) $account['type_code'] !== 'personal') {
                $ids[] = (int) $account['account_id'];
            }
        }
        if (!$ids) {
            $this->api_response->ok(array(
                'summary' => array(
                    'count' => 0,
                    'average' => 0.0,
                    'distribution' => array('1' => 0, '2' => 0, '3' => 0, '4' => 0, '5' => 0),
                    'unreplied' => 0,
                ),
                'data' => array(),
                'has_more' => FALSE,
            ));
            return;
        }
        $limit = (int) $this->input->get('limit', TRUE);
        $limit = $limit > 0 ? min(50, $limit) : 20;
        $before = (int) $this->input->get('before_id', TRUE);
        $filters = array();
        $account_id = (int) $this->input->get('account_id', TRUE);
        if ($account_id > 0 && in_array($account_id, $ids, TRUE)) {
            $filters['account_id'] = $account_id;
        }
        $rating = (int) $this->input->get('rating', TRUE);
        if ($rating >= 1 && $rating <= 5) {
            $filters['rating'] = $rating;
        }
        $replied = $this->input->get('replied', TRUE);
        if ($replied === '0' || $replied === '1') {
            $filters['replied'] = $replied === '1';
        }
        $summary_filters = isset($filters['account_id'])
            ? array('account_id' => $filters['account_id']) : array();
        $rows = $this->sek_review_model->list_for_accounts($ids, $before, $limit + 1, $filters);
        $has_more = count($rows) > $limit;
        if ($has_more) {
            $rows = array_slice($rows, 0, $limit);
        }
        $data = array();
        foreach ($rows as $row) {
            $data[] = array(
                'review_id' => (int) $row['review_id'],
                'account_id' => (int) $row['account_id'],
                'account_name' => (string) ($row['account_name'] ?? ''),
                'order_id' => $row['order_id'] !== NULL ? (int) $row['order_id'] : NULL,
                'user_id' => (int) $row['user_id'],
                'display_name' => (string) $row['display_name'],
                'rating' => (int) $row['rating'],
                'body' => $row['body'] !== NULL ? (string) $row['body'] : NULL,
                'reply_body' => $row['reply_body'] !== NULL ? (string) $row['reply_body'] : NULL,
                'replied_at' => $this->utc($row['replied_at']),
                'created_at' => $this->utc($row['created_at']),
                'updated_at' => $this->utc($row['updated_at']),
                'reviewer_avatar_media_id' => isset($row['reviewer_avatar_media_id'])
                    && $row['reviewer_avatar_media_id'] !== NULL
                    ? (int) $row['reviewer_avatar_media_id'] : NULL,
                'reviewer_handle' => (string) ($row['reviewer_handle'] ?? ''),
            );
        }
        $this->api_response->ok(array(
            'summary' => $this->sek_review_model->summary_for_accounts($ids, $summary_filters),
            'data' => $data,
            'has_more' => $has_more,
        ));
    }

    /** Owner/manager replies to a review (empty body clears the reply). */
    public function reply($review_id = 0)
    {
        if (!$this->require_method('POST')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $review = $this->sek_review_model->find((int) $review_id);
        if (!is_array($review)) {
            $this->api_response->error('not_found', 'Ulasan tidak ditemukan.', 404);
            return;
        }
        $role = $this->sek_account_model->member_role(
            (int) $review['account_id'],
            $this->api_auth->user_id()
        );
        if (!in_array($role, array('owner', 'manager'), TRUE)) {
            $this->api_response->error('forbidden', 'Hanya pemilik usaha yang dapat membalas.', 403);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $text = isset($body['body']) ? trim((string) $body['body']) : '';
        if (mb_strlen($text) > 500) {
            $this->api_response->error('validation_error', 'Balasan maksimal 500 karakter.', 422);
            return;
        }
        $this->sek_review_model->reply(
            (int) $review_id,
            (int) $review['account_id'],
            $this->api_auth->user_id(),
            $text === '' ? NULL : $text
        );
        $fresh = $this->sek_review_model->list_for((int) $review['account_id']);
        $payload = NULL;
        foreach ($fresh as $row) {
            if ((int) $row['review_id'] === (int) $review_id) {
                $payload = array(
                    'review_id' => (int) $row['review_id'],
                    'reply_body' => $row['reply_body'] !== NULL ? (string) $row['reply_body'] : NULL,
                    'replied_at' => $this->utc($row['replied_at']),
                );
                break;
            }
        }
        $this->api_response->ok(array('review' => $payload));
    }

    private function store($account)
    {
        if ((int) $account['user_id'] === (int) $this->api_auth->user_id()) {
            $this->api_response->error('forbidden', 'Tidak dapat mengulas akun sendiri.', 403);
            return;
        }
        if ((string) $account['type_code'] === 'personal') {
            $this->api_response->error('validation_error', 'Ulasan hanya untuk akun bisnis.', 422);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $rating = (int) ($body['rating'] ?? 0);
        if ($rating < 1 || $rating > 5) {
            $this->api_response->error('validation_error', 'Rating harus 1–5.', 422);
            return;
        }
        $text = isset($body['body']) ? trim((string) $body['body']) : '';
        if (mb_strlen($text) > 500) {
            $this->api_response->error('validation_error', 'Ulasan maksimal 500 karakter.', 422);
            return;
        }
        $review_id = $this->sek_review_model->save(
            (int) $account['account_id'],
            $this->api_auth->user_id(),
            $rating,
            $text
        );
        $this->api_response->ok(array(
            'review_id' => $review_id,
            'summary' => $this->sek_review_model->summary((int) $account['account_id']),
        ));
    }
}
