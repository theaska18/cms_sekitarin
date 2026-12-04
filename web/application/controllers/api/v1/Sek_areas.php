<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/**
 * Map areas (admin-drawn building/zone polygons) and their businesses.
 *
 * The mobile map loads areas around the visible centre, renders each polygon
 * and collapses the businesses that belong to it into one building marker.
 */
class Sek_areas extends Sek_api_base
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('sek_area_model');
    }

    public function index()
    {
        if (!$this->require_method('GET')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $lat = $this->input->get('lat', TRUE);
        $lng = $this->input->get('lng', TRUE);
        if (!$this->valid_lat($lat) || !$this->valid_lng($lng)) {
            $this->api_response->error('validation_error', 'Query lat/lng wajib dan valid.', 422);
            return;
        }
        $radius = (int) $this->input->get('radius', TRUE);
        $radius = $radius > 0 ? max(100, min(20000, $radius)) : 1000;
        $rows = $this->sek_area_model->nearby((float) $lat, (float) $lng, $radius);
        $data = array();
        foreach ($rows as $row) {
            $data[] = $this->sek_area_model->nearby_payload($row);
        }
        $this->api_response->ok(array(
            'data' => $data,
            'radius_m' => $radius,
            'center' => array('lat' => (float) $lat, 'lng' => (float) $lng),
        ));
    }

    public function show($area_id = 0)
    {
        if (!$this->require_method('GET')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $row = $this->sek_area_model->find((int) $area_id);
        if (!is_array($row) || (string) $row['status'] !== 'active') {
            $this->api_response->error('not_found', 'Area tidak ditemukan.', 404);
            return;
        }
        $this->api_response->ok(array(
            'area' => $this->sek_area_model->nearby_payload($row),
        ));
    }

    /** Report a wrong/removed area (e.g. renamed or demolished building). */
    public function report($area_id = 0)
    {
        if (!$this->require_method('POST')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $area = $this->sek_area_model->find((int) $area_id);
        if (!is_array($area) || (string) $area['status'] !== 'active') {
            $this->api_response->error('not_found', 'Area tidak ditemukan.', 404);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $reason = strtolower(trim((string) ($body['reason'] ?? 'other')));
        if (!in_array($reason, array('name', 'missing', 'location', 'other'), TRUE)) {
            $reason = 'other';
        }
        $note = trim((string) ($body['note'] ?? ''));
        if (mb_strlen($note) > 500) {
            $this->api_response->error('validation_error', 'Catatan maksimal 500 karakter.', 422);
            return;
        }
        if (!$this->api_auth->rate_limit('area_report|' . (int) $area_id, 5, 3600, 300)) {
            $this->api_response->error('rate_limited', 'Terlalu banyak laporan. Coba lagi nanti.', 429);
            return;
        }
        $this->db->insert('sek_area_report', array(
            'area_id' => (int) $area_id,
            'user_id' => (int) $this->api_auth->user_id(),
            'account_id' => $this->viewer_account_id(),
            'reason' => $reason,
            'note' => $note !== '' ? $note : NULL,
            'status' => 'open',
            'ai_status' => 'queued',
            'created_at' => gmdate('Y-m-d H:i:s'),
        ));
        $report_id = (int) $this->db->insert_id();
        if ($report_id > 0) {
            $this->load->model('sek_job_model');
            $this->sek_job_model->enqueue('area_report', $report_id);
        }
        $this->api_response->ok(array('status' => 'reported'));
    }

    public function businesses($area_id = 0)
    {
        if (!$this->require_method('GET')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $area = $this->sek_area_model->find((int) $area_id);
        if (!is_array($area) || (string) $area['status'] !== 'active') {
            $this->api_response->error('not_found', 'Area tidak ditemukan.', 404);
            return;
        }
        $search = trim((string) $this->input->get('q', TRUE));
        if (mb_strlen($search) > 80) {
            $search = mb_substr($search, 0, 80);
        }
        $limit = (int) $this->input->get('limit', TRUE);
        $limit = $limit > 0 ? min(100, $limit) : 50;
        $offset = max(0, (int) $this->input->get('offset', TRUE));
        $rows = $this->sek_area_model->businesses((int) $area_id, $search, $limit, $offset);
        $viewer_user_id = $this->api_auth->user_id();
        $blocked = $this->sek_account_model->blocked_account_ids($this->viewer_account_id());
        $data = array();
        foreach ($rows as $row) {
            if ($blocked && in_array((int) $row['account_id'], $blocked, TRUE)) {
                continue;
            }
            $type = (string) $row['type_code'];
            $data[] = array(
                'account_id' => (int) $row['account_id'],
                'is_own' => (int) $row['user_id'] === (int) $viewer_user_id,
                'type_code' => $type,
                'type_label' => (string) ($row['label_id'] ?? ($row['label_en'] ?? $type)),
                'handle' => (string) $row['handle'],
                'display_name' => (string) $row['display_name'],
                'bio' => $row['bio'],
                'area_id' => (int) $area_id,
                'unit_label' => $row['unit_label'] !== NULL ? (string) $row['unit_label'] : NULL,
                'avatar_media_id' => $row['avatar_media_id'] !== NULL ? (int) $row['avatar_media_id'] : NULL,
                'lat' => (float) $row['lat'],
                'lng' => (float) $row['lng'],
                'is_online' => (int) $row['is_online'] === 1,
                'is_active' => $this->account_business_available($row),
                'active_until' => isset($row['active_until']) ? $this->utc($row['active_until']) : NULL,
                'verified' => !empty($row['verified_at'])
                    || (isset($row['identity_status']) && (string) $row['identity_status'] === 'verified'),
                'area_locked' => !empty($row['area_locked']),
            );
        }
        $this->api_response->ok(array(
            'area' => $this->sek_area_model->nearby_payload($area),
            'data' => $data,
            'total' => $this->sek_area_model->count_businesses((int) $area_id, $search),
            'limit' => $limit,
            'offset' => $offset,
        ));
    }
}
