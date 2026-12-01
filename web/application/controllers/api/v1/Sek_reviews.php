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
                'created_at' => $this->utc($row['created_at']),
                'updated_at' => $this->utc($row['updated_at']),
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
