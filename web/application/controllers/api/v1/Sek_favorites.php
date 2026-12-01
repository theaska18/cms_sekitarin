<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Per-user saved destination points. */
class Sek_favorites extends Sek_api_base
{
    public function index()
    {
        if (!$this->require_method(array('GET', 'POST'))) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) === 'POST') {
            $this->create();
            return;
        }
        $rows = $this->db->where('user_id', $this->api_auth->user_id())
            ->order_by('created_at', 'DESC')
            ->get('sek_favorite_place')->result_array();
        $data = array();
        foreach ($rows as $row) {
            $data[] = $this->payload($row);
        }
        $this->api_response->ok(array('data' => $data));
    }

    public function show($favorite_id = 0)
    {
        if (!$this->require_method('DELETE')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $row = $this->db->where('favorite_id', (int) $favorite_id)
            ->where('user_id', $this->api_auth->user_id())
            ->limit(1)->get('sek_favorite_place')->row_array();
        if (!is_array($row)) {
            $this->api_response->error('not_found', 'Titik favorit tidak ditemukan.', 404);
            return;
        }
        $this->db->where('favorite_id', (int) $favorite_id)->delete('sek_favorite_place');
        $this->api_response->ok(array('status' => 'deleted'));
    }

    private function create()
    {
        $body = $this->body();
        if ($body === NULL) return;
        $name = trim((string) ($body['name'] ?? ''));
        $lat = $body['lat'] ?? NULL;
        $lng = $body['lng'] ?? NULL;
        if ($name === '' || mb_strlen($name) > 80) {
            $this->api_response->error('validation_error', 'Nama favorit wajib (maks 80).', 422);
            return;
        }
        if (!$this->valid_lat($lat) || !$this->valid_lng($lng)) {
            $this->api_response->error('validation_error', 'lat/lng tidak valid.', 422);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_favorite_place', array(
            'user_id' => $this->api_auth->user_id(),
            'name' => $name,
            'address' => isset($body['address']) ? mb_substr(trim((string) $body['address']), 0, 255) : NULL,
            'lat' => (float) $lat,
            'lng' => (float) $lng,
            'created_at' => $now,
        ));
        $row = $this->db->where('favorite_id', (int) $this->db->insert_id())
            ->get('sek_favorite_place')->row_array();
        $this->api_response->json(array('favorite' => $this->payload($row)), 201);
    }

    private function payload($row)
    {
        return array(
            'favorite_id' => (int) $row['favorite_id'],
            'name' => (string) $row['name'],
            'address' => $row['address'] !== NULL ? (string) $row['address'] : NULL,
            'lat' => (float) $row['lat'],
            'lng' => (float) $row['lng'],
            'created_at' => $this->utc($row['created_at']),
        );
    }
}
