<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'controllers/Admin.php';

/** Delivery fee (system formula + special area zones) configuration. */
class Admin_delivery extends Admin
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('sek_ai_model');
    }

    private function tenant_id()
    {
        return isset($this->current_user['tenant_id']) ? (int) $this->current_user['tenant_id'] : 0;
    }

    private function numeric_post($key)
    {
        $raw = trim((string) $this->input->post($key, TRUE));
        if ($raw === '') {
            return NULL;
        }
        $raw = str_replace(',', '.', $raw);
        return is_numeric($raw) ? (float) $raw : NULL;
    }

    public function delivery_index()
    {
        if (!$this->has_admin_menu_code('sek_delivery_fee')) {
            $this->output->set_status_header(403);
            $this->render_admin('admin/user/access_denied', 'sek_delivery_fee_heading', '/admin/application/delivery', array());
            return;
        }
        $can_update = $this->has_admin_access_code('sek_delivery_fee_update');
        $tenant_id = $this->tenant_id();
        $errors = array();
        if ($this->input->method(TRUE) === 'POST') {
            if (!$can_update) {
                $this->output->set_status_header(403);
                show_error('You do not have permission to change the delivery fee configuration.', 403);
                return;
            }
            $defaults = array(
                'delivery_base_fee' => 5000.0,
                'delivery_per_km' => 2500.0,
                'delivery_step_km' => 0.5,
                'delivery_min_fee' => 5000.0,
                'delivery_max_fee' => 50000.0,
                'delivery_round_to' => 500.0,
                'delivery_rush_multiplier' => 1.0,
            );
            $delivery = array();
            foreach ($defaults as $key => $default) {
                $value = $this->numeric_post($key);
                if ($value === NULL) {
                    $value = $default;
                    if (!in_array('delivery_numbers_invalid', $errors, TRUE)) {
                        $errors[] = 'delivery_numbers_invalid';
                    }
                }
                if ($value < 0) {
                    if (!in_array('delivery_numbers_invalid', $errors, TRUE)) {
                        $errors[] = 'delivery_numbers_invalid';
                    }
                    $value = $default;
                }
                $delivery[$key] = round($value, 2);
            }
            if ($delivery['delivery_rush_multiplier'] < 1.0
                || $delivery['delivery_rush_multiplier'] > 5.0) {
                $errors[] = 'delivery_rush_invalid';
            }
            if ($delivery['delivery_min_fee'] > $delivery['delivery_max_fee']) {
                $errors[] = 'delivery_range_invalid';
            }
            if (!$errors) {
                $saved = $this->sek_ai_model->save_delivery(
                    $tenant_id,
                    $delivery,
                    isset($this->current_user['user_id']) ? (int) $this->current_user['user_id'] : NULL
                );
                $this->session->set_flashdata(
                    'admin_delivery_status',
                    $saved ? 'saved' : 'save_failed'
                );
                redirect('/admin/application/delivery');
                return;
            }
            $this->session->set_flashdata('admin_delivery_errors', $errors);
        }

        $config = $this->sek_ai_model->delivery_config($tenant_id);
        $values = array(
            'delivery_base_fee' => 5000.0,
            'delivery_per_km' => 2500.0,
            'delivery_step_km' => 0.5,
            'delivery_min_fee' => 5000.0,
            'delivery_max_fee' => 50000.0,
            'delivery_round_to' => 500.0,
            'delivery_rush_multiplier' => 1.0,
        );
        if (is_array($config)) {
            foreach ($values as $key => $default) {
                if (isset($config[$key])) {
                    $values[$key] = (float) $config[$key];
                }
            }
        }
        $areas = array();
        if ($this->db->table_exists('sek_area')
            && $this->db->field_exists('delivery_fee', 'sek_area')) {
            $rows = $this->db->select('area_id, name, delivery_fee')
                ->from('sek_area')
                ->where('status', 'active')
                ->where('delivery_fee IS NOT NULL', NULL, FALSE)
                ->where('delivery_fee >', 0)
                ->order_by('name', 'ASC')
                ->get()->result_array();
            $areas = is_array($rows) ? $rows : array();
        }
        $this->render_admin('admin/delivery/index', 'sek_delivery_fee_heading', '/admin/application/delivery', array(
            'delivery_config' => $values,
            'delivery_areas' => $areas,
            'delivery_can_update' => $can_update,
            'delivery_errors' => $this->session->flashdata('admin_delivery_errors') ?: $errors,
            'delivery_status' => (string) $this->session->flashdata('admin_delivery_status'),
        ));
    }
}
