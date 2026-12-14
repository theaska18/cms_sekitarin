<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'controllers/Admin.php';

/**
 * Map areas: admin-drawn polygons that group the businesses inside them.
 *
 * Overlapping polygons are rejected. Creating or editing an area re-evaluates
 * the businesses inside it; deleting an area releases them (they never get
 * deleted) and they go back to individual map pins.
 */
class Admin_areas extends Admin
{
    private $per_page = 20;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('sek_area_model');
        $this->load->library('finance_filter_panel');
        $this->load->library('finance_list_table');
    }

    private function require_areas_access($access = '')
    {
        if (!$this->has_admin_menu_code('sek_areas')
            || ($access !== '' && !$this->has_admin_access_code($access))) {
            $this->output->set_status_header(403);
            $this->render_admin('admin/user/access_denied', 'sek_areas_heading', '/admin/application/areas', array());
            return FALSE;
        }
        return TRUE;
    }

    private function ready()
    {
        return $this->db->table_exists('sek_area')
            && $this->db->field_exists('area_id', 'sek_account');
    }

    private function points_from_request($source = 'post')
    {
        $raw = $source === 'get'
            ? $this->input->get('points', FALSE)
            : $this->input->post('points', FALSE);
        if (!is_string($raw) || trim($raw) === '') {
            return NULL;
        }
        $decoded = json_decode($raw, TRUE);
        return is_array($decoded) ? $decoded : NULL;
    }

    private function area_fields_from_request($editing_id = 0)
    {
        $points = $this->points_from_request('post');
        if ($points === NULL) {
            return array('error' => 'points');
        }
        $wkt = $this->sek_area_model->polygon_wkt($points);
        $bbox = $this->sek_area_model->polygon_bbox($points);
        if ($wkt === NULL || $bbox === NULL || !$this->sek_area_model->valid_polygon($wkt)) {
            return array('error' => 'polygon_invalid');
        }
        $conflicts = $this->sek_area_model->conflicts($wkt, (int) $editing_id);
        if ($conflicts) {
            return array('error' => 'polygon_overlap', 'conflict' => $conflicts[0]['name']);
        }
        $name = trim((string) $this->input->post('name', TRUE));
        if ($name === '' || mb_strlen($name) > 120) {
            return array('error' => 'name');
        }
        $type = (string) $this->input->post('type', TRUE);
        if (!in_array($type, $this->sek_area_model->types(), TRUE)) {
            $type = 'building';
        }
        $anchor_mode = (string) $this->input->post('anchor_mode', TRUE);
        if ($anchor_mode !== 'manual') {
            $anchor_mode = 'auto';
        }
        $anchor_lat = $this->input->post('anchor_lat', TRUE);
        $anchor_lng = $this->input->post('anchor_lng', TRUE);
        if ($anchor_mode === 'manual'
            && (!is_numeric($anchor_lat) || !is_numeric($anchor_lng))) {
            return array('error' => 'anchor');
        }
        $delivery_raw = trim((string) $this->input->post('delivery_fee', TRUE));
        $delivery_fee = NULL;
        if ($delivery_raw !== '') {
            $delivery_raw = str_replace(',', '.', $delivery_raw);
            if (!is_numeric($delivery_raw) || (float) $delivery_raw < 0) {
                return array('error' => 'delivery_fee');
            }
            $delivery_fee = round((float) $delivery_raw, 2);
            if ($delivery_fee <= 0) {
                $delivery_fee = NULL;
            }
        }
        return array(
            'name' => $name,
            'type' => $type,
            'polygon' => $wkt,
            'bbox' => $bbox,
            'anchor_mode' => $anchor_mode,
            'anchor_lat' => $anchor_mode === 'manual' ? (float) $anchor_lat : NULL,
            'anchor_lng' => $anchor_mode === 'manual' ? (float) $anchor_lng : NULL,
            'delivery_fee' => $delivery_fee,
        );
    }

    public function areas_index()
    {
        if (!$this->require_areas_access()) {
            return;
        }
        $search = trim((string) $this->input->get('search', TRUE));
        if (mb_strlen($search) > 120) {
            $search = mb_substr($search, 0, 120);
        }
        $type = (string) $this->input->get('type', TRUE);
        if (!in_array($type, $this->sek_area_model->types(), TRUE)) {
            $type = '';
        }
        $page = max(1, (int) $this->input->get('page', TRUE));
        $ready = $this->ready();
        $total = $ready ? $this->sek_area_model->count_admin($search, $type) : 0;
        $page_count = max(1, (int) ceil($total / $this->per_page));
        $page = min($page, $page_count);
        $rows = $ready
            ? $this->sek_area_model->list_admin_page($search, 'updated_at', 'DESC', $this->per_page, ($page - 1) * $this->per_page)
            : array();
        $flash = $this->session->flashdata('admin_areas_status');
        $this->render_admin('admin/areas/index', 'sek_areas_heading', '/admin/application/areas', array(
            'areas_rows' => $rows,
            'areas_search' => $search,
            'areas_type' => $type,
            'areas_page' => $page,
            'areas_page_count' => $page_count,
            'areas_total' => $total,
            'areas_ready' => $ready,
            'areas_report_counts' => $ready ? $this->sek_area_model->open_report_counts() : array(),
            'areas_open_reports' => $ready ? $this->sek_area_model->count_open_reports() : 0,
            'areas_status_key' => is_string($flash) ? $flash : '',
            'areas_can_add' => $this->has_admin_access_code('sek_areas_add'),
            'areas_can_update' => $this->has_admin_access_code('sek_areas_update'),
            'areas_can_delete' => $this->has_admin_access_code('sek_areas_delete'),
            'areas_can_assign' => $this->has_admin_access_code('sek_areas_assign'),
        ));
    }

    public function areas_form($area_id = 0)
    {
        $area_id = (int) $area_id;
        if (!$this->require_areas_access($area_id > 0 ? 'sek_areas_update' : 'sek_areas_add')) {
            return;
        }
        $area = $area_id > 0 ? $this->sek_area_model->find($area_id) : NULL;
        if ($area_id > 0 && !is_array($area)) {
            show_404();
            return;
        }
        $points = array();
        if (is_array($area) && !empty($area['polygon_geojson'])) {
            $decoded = json_decode((string) $area['polygon_geojson'], TRUE);
            if (is_array($decoded) && isset($decoded['coordinates'][0])) {
                foreach ($decoded['coordinates'][0] as $pair) {
                    if (is_array($pair) && count($pair) >= 2) {
                        $points[] = array('lat' => (float) $pair[1], 'lng' => (float) $pair[0]);
                    }
                }
            }
        }
        $flash = $this->session->flashdata('admin_areas_status');
        $this->render_admin('admin/areas/form', 'sek_areas_heading', '/admin/application/areas', array(
            'area' => $area,
            'area_id' => $area_id,
            'area_points' => $points,
            'areas_ready' => $this->ready(),
            'areas_status_key' => is_string($flash) ? $flash : '',
            'areas_can_update' => $this->has_admin_access_code('sek_areas_update'),
            'areas_can_add' => $this->has_admin_access_code('sek_areas_add'),
        ));
    }

    public function areas_save($area_id = 0)
    {
        $area_id = (int) $area_id;
        if (!$this->require_areas_access($area_id > 0 ? 'sek_areas_update' : 'sek_areas_add')) {
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) !== 'POST') {
            redirect('/admin/application/areas');
            return;
        }
        if (!$this->ready()) {
            $this->session->set_flashdata('admin_areas_status', 'unavailable');
            redirect('/admin/application/areas');
            return;
        }
        $fields = $this->area_fields_from_request($area_id);
        if (isset($fields['error'])) {
            $this->session->set_flashdata('admin_areas_status', $fields['error']);
            if (isset($fields['conflict'])) {
                $this->session->set_flashdata('admin_areas_conflict', $fields['conflict']);
            }
            redirect($area_id > 0
                ? '/admin/application/areas/' . $area_id . '/edit'
                : '/admin/application/areas/new');
            return;
        }
        if ($area_id > 0) {
            $this->sek_area_model->update($area_id, $fields);
            $this->session->set_flashdata('admin_areas_status', 'updated');
            redirect('/admin/application/areas/' . $area_id);
            return;
        }
        $admin_user_id = isset($this->current_user['user_id'])
            ? (int) $this->current_user['user_id'] : NULL;
        $new_id = $this->sek_area_model->create($fields, $admin_user_id);
        if ($new_id <= 0) {
            $this->session->set_flashdata('admin_areas_status', 'error');
            redirect('/admin/application/areas/new');
            return;
        }
        $this->session->set_flashdata('admin_areas_status', 'created');
        redirect('/admin/application/areas/' . $new_id);
    }

    public function areas_detail($area_id = 0)
    {
        if (!$this->require_areas_access()) {
            return;
        }
        $area = $this->sek_area_model->find((int) $area_id);
        if (!is_array($area) || (string) $area['status'] !== 'active') {
            show_404();
            return;
        }
        $search = trim((string) $this->input->get('search', TRUE));
        if (mb_strlen($search) > 120) {
            $search = mb_substr($search, 0, 120);
        }
        $page = max(1, (int) $this->input->get('page', TRUE));
        $total = $this->sek_area_model->count_businesses((int) $area['area_id'], $search);
        $page_count = max(1, (int) ceil($total / $this->per_page));
        $page = min($page, $page_count);
        $businesses = $this->sek_area_model->businesses(
            (int) $area['area_id'],
            $search,
            $this->per_page,
            ($page - 1) * $this->per_page
        );
        $points = array();
        if (!empty($area['polygon_geojson'])) {
            $decoded = json_decode((string) $area['polygon_geojson'], TRUE);
            if (is_array($decoded) && isset($decoded['coordinates'][0])) {
                foreach ($decoded['coordinates'][0] as $pair) {
                    if (is_array($pair) && count($pair) >= 2) {
                        $points[] = array('lat' => (float) $pair[1], 'lng' => (float) $pair[0]);
                    }
                }
            }
        }
        $flash = $this->session->flashdata('admin_areas_status');
        $this->render_admin('admin/areas/detail', 'sek_areas_heading', '/admin/application/areas', array(
            'area' => $area,
            'area_points' => $points,
            'area_businesses' => $businesses,
            'area_business_total' => $total,
            'area_business_search' => $search,
            'area_reports' => $this->db->table_exists('sek_area_report')
                ? $this->sek_area_model->reports_for_area((int) $area['area_id'], 30)
                : array(),
            'area_page' => $page,
            'area_page_count' => $page_count,
            'areas_status_key' => is_string($flash) ? $flash : '',
            'areas_can_update' => $this->has_admin_access_code('sek_areas_update'),
            'areas_can_delete' => $this->has_admin_access_code('sek_areas_delete'),
            'areas_can_assign' => $this->has_admin_access_code('sek_areas_assign'),
        ));
    }

    public function areas_refresh_geo($area_id = 0)
    {
        if (!$this->require_areas_access('sek_areas_update')) {
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) !== 'POST') {
            redirect('/admin/application/areas/' . (int) $area_id);
            return;
        }
        $this->sek_area_model->refresh_admin_area((int) $area_id);
        $this->session->set_flashdata('admin_areas_status', 'geo_refreshed');
        redirect('/admin/application/areas/' . (int) $area_id);
    }

    /** Server-side DataTables endpoint for the area listing. */
    public function areas_data()
    {
        $this->load->library('datatable_server');
        if (!$this->has_admin_menu_code('sek_areas')) {
            $this->datatable_server->error(403);
            return;
        }
        if (!$this->ready()) {
            $this->datatable_server->error(503);
            return;
        }
        $this->datatable_server->respond(
            array(1 => 'name', 2 => 'type', 3 => 'city_name', 4 => 'business_count', 5 => 'updated_at'),
            function () {
                return $this->sek_area_model->count_admin('');
            },
            function ($search) {
                return $this->sek_area_model->count_admin($search);
            },
            function ($search, $length, $start, $order, $direction) {
                return $this->sek_area_model->list_admin_page($search, $order, $direction, $length, $start);
            },
            array('max_length' => 200, 'max_search_length' => 120, 'default_order' => 'updated_at')
        );
    }

    public function areas_reports()
    {
        if (!$this->require_areas_access()) {
            return;
        }
        $filter = (string) $this->input->get('filter', TRUE);
        if (!in_array($filter, array('open', 'resolved', 'all'), TRUE)) {
            $filter = 'open';
        }
        $reports = $this->db->table_exists('sek_area_report')
            ? $this->sek_area_model->all_reports($filter === 'all' ? '' : $filter)
            : array();
        $open = $this->db->table_exists('sek_area_report')
            ? $this->sek_area_model->count_open_reports() : 0;
        $resolved = $this->db->table_exists('sek_area_report')
            ? $this->db->where('status', 'resolved')->count_all_results('sek_area_report') : 0;
        $flash = $this->session->flashdata('admin_areas_status');
        $this->render_admin('admin/areas/reports', 'sek_areas_heading', '/admin/application/areas', array(
            'area_reports' => $reports,
            'area_report_filter' => $filter,
            'area_report_open' => $open,
            'area_report_resolved' => $resolved,
            'areas_status_key' => is_string($flash) ? $flash : '',
            'areas_can_update' => $this->has_admin_access_code('sek_areas_update'),
        ));
    }

    public function areas_report_resolve($report_id = 0)
    {
        if (!$this->require_areas_access('sek_areas_update')) {
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) !== 'POST') {
            redirect('/admin/application/areas/reports');
            return;
        }
        $admin_user_id = isset($this->current_user['user_id'])
            ? (int) $this->current_user['user_id'] : NULL;
        $this->sek_area_model->resolve_report((int) $report_id, $admin_user_id);
        $this->session->set_flashdata('admin_areas_status', 'report_resolved');
        redirect('/admin/application/areas/reports');
    }

    public function areas_delete($area_id = 0)
    {
        if (!$this->require_areas_access('sek_areas_delete')) {
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) !== 'POST') {
            redirect('/admin/application/areas/' . (int) $area_id);
            return;
        }
        $area = $this->sek_area_model->find((int) $area_id);
        if (!is_array($area)) {
            show_404();
            return;
        }
        $this->sek_area_model->delete((int) $area_id);
        $this->session->set_flashdata('admin_areas_status', 'deleted');
        redirect('/admin/application/areas');
    }

    public function areas_assign($area_id = 0)
    {
        if (!$this->require_areas_access('sek_areas_assign')) {
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) !== 'POST') {
            redirect('/admin/application/areas/' . (int) $area_id);
            return;
        }
        $account_id = (int) $this->input->post('account_id', TRUE);
        $action = (string) $this->input->post('action', TRUE);
        if ($action === 'lock') {
            $this->sek_area_model->set_lock($account_id, TRUE);
            $this->session->set_flashdata('admin_areas_status', 'locked');
        } elseif ($action === 'unlock') {
            $this->sek_area_model->set_lock($account_id, FALSE);
            $this->session->set_flashdata('admin_areas_status', 'unlocked');
        } elseif ($action === 'exclude') {
            $this->sek_area_model->set_excluded($account_id, TRUE);
            $this->session->set_flashdata('admin_areas_status', 'excluded');
        } elseif ($action === 'include') {
            $this->sek_area_model->set_excluded($account_id, FALSE);
            $this->session->set_flashdata('admin_areas_status', 'included');
        } else {
            $this->session->set_flashdata('admin_areas_status', 'invalid');
        }
        redirect('/admin/application/areas/' . (int) $area_id);
    }

    /** JSON preview used while drawing: how many businesses fall inside. */
    public function areas_preview()
    {
        if (!$this->require_areas_access()) {
            return;
        }
        $points = $this->points_from_request('get');
        $wkt = $this->sek_area_model->polygon_wkt($points);
        if ($wkt === NULL || !$this->ready()) {
            $this->output->set_content_type('application/json')
                ->set_output(json_encode(array('ok' => FALSE, 'count' => 0, 'names' => array())));
            return;
        }
        $rows = $this->sek_area_model->preview_businesses($wkt, 12);
        $names = array();
        foreach ($rows as $row) {
            $names[] = (string) $row['display_name'];
        }
        $exclude = (int) $this->input->get('exclude', TRUE);
        $conflicts = $this->sek_area_model->conflicts($wkt, $exclude);
        $this->output->set_content_type('application/json')
            ->set_output(json_encode(array(
                'ok' => TRUE,
                'count' => $this->sek_area_model->preview_count($wkt),
                'names' => $names,
                'conflicts' => array_map(function ($row) {
                    return (string) $row['name'];
                }, $conflicts),
            )));
    }
}
