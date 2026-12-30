<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Product/service reviews (buyers rate completed order items). */
class Sek_service_reviews extends Sek_api_base
{
    /** GET /services/{id}/reviews */
    public function index($service_id = 0)
    {
        if (!$this->require_method('GET') || !$this->require_auth()) return;
        $service = $this->db->where('service_id', (int) $service_id)->limit(1)
            ->get('sek_service')->row_array();
        if (!is_array($service)) {
            $this->api_response->error('not_found', 'Layanan tidak ditemukan.', 404);
            return;
        }
        $summary = $this->summary((int) $service_id);
        $rows = $this->db->select('r.*, u.display_name, a.handle, a.avatar_media_id, a.type_code')
            ->from('sek_service_review r')
            ->join('sek_user u', 'u.user_id = r.user_id', 'left')
            ->join('sek_account a', 'a.account_id = r.account_id AND a.type_code = \'personal\'', 'left')
            ->where('r.service_id', (int) $service_id)
            ->order_by('r.review_id', 'DESC')->limit(50)->get()->result_array();
        $data = array();
        $user_id = (int) $this->api_auth->user_id();
        foreach ($rows as $row) {
            $data[] = array(
                'review_id' => (int) $row['review_id'],
                'service_id' => (int) $row['service_id'],
                'order_id' => (int) $row['order_id'],
                'rating' => (int) $row['rating'],
                'body' => $row['body'],
                'display_name' => (string) ($row['display_name'] ?? ''),
                'handle' => (string) ($row['handle'] ?? ''),
                'avatar_media_id' => $row['avatar_media_id'] !== NULL ? (int) $row['avatar_media_id'] : NULL,
                'is_mine' => (int) $row['user_id'] === $user_id,
                'created_at' => $this->utc($row['created_at']),
            );
        }
        $this->api_response->ok(array(
            'service_id' => (int) $service_id,
            'rating_average' => $summary['average'],
            'rating_count' => $summary['count'],
            'distribution' => $summary['distribution'],
            'data' => $data,
        ));
    }

    /** GET /orders/{id}/service-reviews — item review state for the buyer. */
    public function order_reviews($order_id = 0)
    {
        if (!$this->require_method('GET') || !$this->require_auth()) return;
        $order = $this->sek_order_model->find_order((int) $order_id);
        if (!is_array($order)) {
            $this->api_response->error('not_found', 'Order tidak ditemukan.', 404);
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        if ((int) $order['customer_user_id'] !== $user_id) {
            $this->api_response->error('forbidden', 'Hanya pemesan yang dapat menilai produk.', 403);
            return;
        }
        $grouped = $this->sek_order_model->items_for(array((int) $order['order_id']));
        $items = isset($grouped[(int) $order['order_id']]) ? $grouped[(int) $order['order_id']] : array();
        $reviews = array();
        foreach ($this->db->where('order_id', (int) $order['order_id'])->where('user_id', $user_id)
            ->get('sek_service_review')->result_array() as $row) {
            $reviews[(int) $row['service_id']] = $row;
        }
        $data = array();
        foreach ($items as $item) {
            $sid = (int) $item['service_id'];
            $review = isset($reviews[$sid]) ? $reviews[$sid] : NULL;
            $data[] = array(
                'service_id' => $sid,
                'name' => (string) $item['name'],
                'quantity' => (int) $item['quantity'],
                'rating' => $review !== NULL ? (int) $review['rating'] : NULL,
                'body' => $review !== NULL ? $review['body'] : NULL,
                'reviewed' => $review !== NULL,
            );
        }
        $this->api_response->ok(array('data' => $data));
    }

    /** POST /services/{id}/reviews {order_id, rating, body} */
    public function create($service_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $body = $this->body();
        if ($body === NULL) return;
        $service = $this->db->where('service_id', (int) $service_id)->limit(1)
            ->get('sek_service')->row_array();
        if (!is_array($service)) {
            $this->api_response->error('not_found', 'Layanan tidak ditemukan.', 404);
            return;
        }
        $order_id = (int) ($body['order_id'] ?? 0);
        $rating = (int) ($body['rating'] ?? 0);
        if ($rating < 1 || $rating > 5) {
            $this->api_response->error('validation_error', 'Rating harus 1–5.', 422);
            return;
        }
        $text = isset($body['body']) ? trim((string) $body['body']) : '';
        if (mb_strlen($text) > 500) $text = mb_substr($text, 0, 500);
        $order = $this->sek_order_model->find_order($order_id);
        if (!is_array($order)) {
            $this->api_response->error('not_found', 'Order tidak ditemukan.', 404);
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        if ((int) $order['customer_user_id'] !== $user_id) {
            $this->api_response->error('forbidden', 'Hanya pemesan yang dapat menilai produk.', 403);
            return;
        }
        if ((string) $order['status'] !== 'completed') {
            $this->api_response->error('unprocessable', 'Ulasan hanya untuk order yang sudah selesai.', 422);
            return;
        }
        if ((int) $order['provider_account_id'] !== (int) $service['account_id']) {
            $this->api_response->error('validation_error', 'Produk tidak ada di order ini.', 422);
            return;
        }
        $grouped = $this->sek_order_model->items_for(array($order_id));
        $found = FALSE;
        foreach (isset($grouped[$order_id]) ? $grouped[$order_id] : array() as $item) {
            if ((int) $item['service_id'] === (int) $service_id) {
                $found = TRUE;
                break;
            }
        }
        if (!$found) {
            $this->api_response->error('validation_error', 'Produk tidak ada di order ini.', 422);
            return;
        }
        $existing = $this->db->where('order_id', $order_id)->where('service_id', (int) $service_id)
            ->where('user_id', $user_id)->count_all_results('sek_service_review');
        if ($existing > 0) {
            $this->api_response->error('conflict', 'Anda sudah menilai produk ini.', 409);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_service_review', array(
            'service_id' => (int) $service_id,
            'account_id' => (int) $order['customer_account_id'],
            'order_id' => $order_id,
            'user_id' => $user_id,
            'rating' => $rating,
            'body' => $text !== '' ? $text : NULL,
            'created_at' => $now,
        ));
        $review_id = (int) $this->db->insert_id();
        $provider = $this->db->select('user_id')->where('account_id', (int) $order['provider_account_id'])
            ->limit(1)->get('sek_account')->row_array();
        if (is_array($provider) && !empty($provider['user_id'])) {
            $this->load->library('sek_notifier');
            $this->sek_notifier->notify_user(
                (int) $provider['user_id'],
                'service_review',
                'Ulasan produk baru',
                (string) $service['name'] . ' mendapat rating ' . $rating . '/5.',
                array('service_id' => (int) $service_id, 'order_id' => $order_id)
            );
        }
        $summary = $this->summary((int) $service_id);
        $this->api_response->json(array(
            'review' => array(
                'review_id' => $review_id,
                'service_id' => (int) $service_id,
                'order_id' => $order_id,
                'rating' => $rating,
                'body' => $text !== '' ? $text : NULL,
                'created_at' => $this->utc($now),
            ),
            'rating_average' => $summary['average'],
            'rating_count' => $summary['count'],
        ), 201);
    }

    private function summary($service_id)
    {
        $rows = $this->db->select('rating, COUNT(*) AS total')->where('service_id', (int) $service_id)
            ->group_by('rating')->get('sek_service_review')->result_array();
        $distribution = array('5' => 0, '4' => 0, '3' => 0, '2' => 0, '1' => 0);
        $count = 0;
        $sum = 0;
        foreach ($rows as $row) {
            $r = (string) ((int) $row['rating']);
            $n = (int) $row['total'];
            if (isset($distribution[$r])) $distribution[$r] = $n;
            $count += $n;
            $sum += $n * (int) $row['rating'];
        }
        return array(
            'count' => $count,
            'average' => $count > 0 ? round($sum / $count, 2) : NULL,
            'distribution' => $distribution,
        );
    }
}
