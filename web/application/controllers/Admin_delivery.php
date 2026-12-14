<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'controllers/Admin.php';

/** Delivery fee rules: countries first, then special province/city zones. */
class Admin_delivery extends Admin
{
    public function __construct()
    {
        parent::__construct();
    }

    private function access_allowed()
    {
        if (!$this->has_admin_menu_code('sek_delivery_fee')) {
            $this->output->set_status_header(403);
            $this->render_admin('admin/user/access_denied', 'sek_delivery_fee_heading', '/admin/application/delivery', array());
            return FALSE;
        }
        return TRUE;
    }

    private function can_update()
    {
        return $this->has_admin_access_code('sek_delivery_fee_update');
    }

    private function numeric_post($key, $default = NULL)
    {
        $raw = trim((string) $this->input->post($key, TRUE));
        if ($raw === '') {
            return $default;
        }
        $raw = str_replace(',', '.', $raw);
        return is_numeric($raw) ? (float) $raw : NULL;
    }

    private function zone($zone_id)
    {
        $row = $this->db->where('zone_id', (int) $zone_id)->limit(1)
            ->get('sek_delivery_zone')->row_array();
        return is_array($row) ? $row : NULL;
    }

    private function country_default($country_code)
    {
        $country_code = strtoupper(trim((string) $country_code));
        if (!preg_match('/^[A-Z]{2}$/', $country_code)) {
            return NULL;
        }
        $row = $this->db->where('country_code', $country_code)
            ->where('region_name', '')
            ->where('city_name', '')
            ->limit(1)->get('sek_delivery_zone')->row_array();
        return is_array($row) ? $row : NULL;
    }

    private function is_country_default($record)
    {
        return trim((string) ($record['region_name'] ?? '')) === ''
            && trim((string) ($record['city_name'] ?? '')) === '';
    }

    private function default_fee_values($record = array())
    {
        $defaults = array(
            'base_fee' => 5000.0, 'per_km' => 2500.0, 'step_km' => 0.5,
            'min_fee' => 5000.0, 'max_fee' => 50000.0, 'round_to' => 500.0,
            'rush_multiplier' => 1.0,
        );
        foreach ($defaults as $key => $default) {
            if (is_array($record) && isset($record[$key])) {
                $defaults[$key] = (float) $record[$key];
            }
        }
        return $defaults;
    }

    public function delivery_index()
    {
        if (!$this->access_allowed()) {
            return;
        }
        $countries = $this->db->where('region_name', '')
            ->where('city_name', '')
            ->order_by('country_name', 'ASC')
            ->order_by('country_code', 'ASC')
            ->get('sek_delivery_zone')->result_array();
        $counts = array();
        $zone_rows = $this->db->select('country_code, COUNT(*) AS total')
            ->where("(region_name <> '' OR city_name <> '')", NULL, FALSE)
            ->group_by('country_code')->get('sek_delivery_zone')->result_array();
        foreach ((array) $zone_rows as $row) {
            $counts[(string) $row['country_code']] = (int) $row['total'];
        }
        $this->render_admin('admin/delivery/index', 'sek_delivery_fee_heading', '/admin/application/delivery', array(
            'delivery_countries' => is_array($countries) ? $countries : array(),
            'delivery_zone_counts' => $counts,
            'delivery_can_update' => $this->can_update(),
            'delivery_status' => (string) $this->session->flashdata('admin_delivery_status'),
            'delivery_errors' => $this->session->flashdata('admin_delivery_errors') ?: array(),
        ));
    }

    public function delivery_country($country_code = '')
    {
        if (!$this->access_allowed()) {
            return;
        }
        $country = $this->country_default($country_code);
        if (!is_array($country)) {
            $this->session->set_flashdata('admin_delivery_status', 'not_found');
            redirect('/admin/application/delivery');
            return;
        }
        $zones = $this->db->where('country_code', $country['country_code'])
            ->where("(region_name <> '' OR city_name <> '')", NULL, FALSE)
            ->order_by('region_name', 'ASC')->order_by('city_name', 'ASC')
            ->get('sek_delivery_zone')->result_array();
        $this->render_admin('admin/delivery/country', 'sek_delivery_fee_heading',
            '/admin/application/delivery/country/' . $country['country_code'], array(
                'delivery_country' => $country,
                'delivery_zones' => is_array($zones) ? $zones : array(),
                'delivery_can_update' => $this->can_update(),
                'delivery_status' => (string) $this->session->flashdata('admin_delivery_status'),
                'delivery_errors' => $this->session->flashdata('admin_delivery_errors') ?: array(),
            ));
    }

    public function delivery_new($country_code = '')
    {
        if (!$this->access_allowed()) {
            return;
        }
        if (!$this->can_update()) {
            $this->output->set_status_header(403);
            show_error('You do not have permission to change the delivery fee configuration.', 403);
            return;
        }
        $old = $this->session->flashdata('admin_delivery_old');
        $country = strtoupper(trim((string) $country_code));
        if ($country !== '') {
            $country_row = $this->country_default($country);
            if (!is_array($country_row)) {
                $this->session->set_flashdata('admin_delivery_status', 'not_found');
                redirect('/admin/application/delivery');
                return;
            }
            $record = is_array($old) ? $old : array_merge(array(
                'zone_id' => 0, 'country_code' => $country_row['country_code'],
                'country_name' => (string) $country_row['country_name'],
                'currency_code' => (string) $country_row['currency_code'],
                'region_name' => '', 'city_name' => '', 'is_active' => 1,
            ), $this->default_fee_values($country_row));
            $this->render_delivery_form($record, FALSE, 'zone', $this->session->flashdata('admin_delivery_errors') ?: array());
            return;
        }
        $record = is_array($old) ? $old : array_merge(array(
            'zone_id' => 0, 'country_code' => '', 'country_name' => '',
            'currency_code' => 'USD', 'region_name' => '', 'city_name' => '', 'is_active' => 1,
        ), $this->default_fee_values());
        $this->render_delivery_form($record, FALSE, 'country', $this->session->flashdata('admin_delivery_errors') ?: array());
    }

    public function delivery_edit($zone_id = 0)
    {
        if (!$this->access_allowed()) {
            return;
        }
        if (!$this->can_update()) {
            $this->output->set_status_header(403);
            show_error('You do not have permission to change the delivery fee configuration.', 403);
            return;
        }
        $old = $this->session->flashdata('admin_delivery_old');
        $record = is_array($old) ? $old : $this->zone((int) $zone_id);
        if (!is_array($record)) {
            $this->session->set_flashdata('admin_delivery_status', 'not_found');
            redirect('/admin/application/delivery');
            return;
        }
        $mode = $this->is_country_default($record) ? 'country' : 'zone';
        $this->render_delivery_form($record, TRUE, $mode, $this->session->flashdata('admin_delivery_errors') ?: array());
    }

    private function render_delivery_form($record, $is_edit, $mode, $errors)
    {
        $this->render_admin('admin/delivery/form', 'sek_delivery_fee_heading', $is_edit
            ? '/admin/application/delivery/edit/' . (int) $record['zone_id']
            : '/admin/application/delivery/new', array(
                'delivery_record' => $record,
                'delivery_is_edit' => $is_edit,
                'delivery_form_mode' => $mode,
                'delivery_errors' => $errors,
            ));
    }

    public function delivery_save($zone_id = 0)
    {
        if (!$this->access_allowed()) {
            return;
        }
        if (!$this->can_update()) {
            $this->output->set_status_header(403);
            show_error('You do not have permission to change the delivery fee configuration.', 403);
            return;
        }
        if ($this->input->method(TRUE) !== 'POST') {
            redirect('/admin/application/delivery');
            return;
        }
        $zone_id = (int) $zone_id;
        $existing = $zone_id > 0 ? $this->zone($zone_id) : NULL;
        if ($zone_id > 0 && $existing === NULL) {
            $this->session->set_flashdata('admin_delivery_status', 'not_found');
            redirect('/admin/application/delivery');
            return;
        }
        $mode = (string) $this->input->post('mode', TRUE) === 'zone' ? 'zone' : 'country';
        if ($existing !== NULL) {
            $mode = $this->is_country_default($existing) ? 'country' : 'zone';
        }
        $errors = array();
        $country = strtoupper(trim((string) $this->input->post('country_code', TRUE)));
        if ($existing !== NULL) {
            $country = (string) $existing['country_code'];
        }
        if (!preg_match('/^[A-Z]{2}$/', $country)) {
            $errors[] = 'country_invalid';
        }
        $region = '';
        $city = '';
        $country_name = '';
        $currency = '';
        if ($mode === 'country') {
            $country_name = trim((string) $this->input->post('country_name', TRUE));
            if ($country_name === '' || mb_strlen($country_name) > 120) {
                $errors[] = 'country_name_invalid';
            }
            $country_name = mb_substr($country_name, 0, 120);
            $currency = strtoupper(trim((string) $this->input->post('currency_code', TRUE)));
            if (!preg_match('/^[A-Z]{3}$/', $currency)) {
                $errors[] = 'currency_invalid';
            }
            if ($existing === NULL) {
                $taken = $this->country_default($country);
                if (is_array($taken)) {
                    $errors[] = 'duplicate';
                }
            }
        } else {
            $region = trim((string) $this->input->post('region_name', TRUE));
            $city = trim((string) $this->input->post('city_name', TRUE));
            if (mb_strlen($region) > 120) {
                $region = mb_substr($region, 0, 120);
            }
            if (mb_strlen($city) > 120) {
                $city = mb_substr($city, 0, 120);
            }
            if ($region === '' && $city === '') {
                $errors[] = 'zone_scope_required';
            }
            $country_row = $this->country_default($country);
            if (!is_array($country_row)) {
                $errors[] = 'country_default_missing';
                $country_name = $country;
                $currency = 'IDR';
            } else {
                $country_name = (string) $country_row['country_name'];
                $currency = (string) $country_row['currency_code'];
            }
        }
        $values = array();
        foreach ($this->default_fee_values() as $key => $default) {
            $value = $this->numeric_post($key, $default);
            if ($value === NULL || $value < 0) {
                $errors[] = 'numbers_invalid';
                $value = $default;
            }
            $values[$key] = round($value, 2);
        }
        if ($values['rush_multiplier'] < 1.0 || $values['rush_multiplier'] > 5.0) {
            $errors[] = 'rush_invalid';
        }
        if ($values['min_fee'] > $values['max_fee']) {
            $errors[] = 'range_invalid';
        }
        $active = $this->input->post('is_active', TRUE) !== NULL ? 1 : 0;
        if (!$errors) {
            $rows = $this->db->where('country_code', $country)
                ->where('zone_id !=', $zone_id)
                ->get('sek_delivery_zone')->result_array();
            foreach ((array) $rows as $row) {
                if (mb_strtolower(trim((string) $row['region_name'])) === mb_strtolower($region)
                    && mb_strtolower(trim((string) $row['city_name'])) === mb_strtolower($city)) {
                    $errors[] = 'duplicate';
                    break;
                }
            }
        }
        if ($errors) {
            $this->session->set_flashdata('admin_delivery_errors', $errors);
            $this->session->set_flashdata('admin_delivery_old', array_merge(array(
                'zone_id' => $zone_id, 'country_code' => $country,
                'country_name' => $country_name, 'currency_code' => $currency,
                'region_name' => $region, 'city_name' => $city, 'is_active' => $active,
            ), $values));
            redirect($zone_id > 0
                ? '/admin/application/delivery/edit/' . $zone_id
                : ($mode === 'zone' && $country !== '' ? '/admin/application/delivery/new/' . $country : '/admin/application/delivery/new'));
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $row = array_merge(array(
            'country_code' => $country,
            'region_name' => $region,
            'city_name' => $city,
            'country_name' => $country_name,
            'currency_code' => $currency,
            'is_active' => $active,
            'updated_at' => $now,
        ), $values);
        if ($zone_id > 0) {
            $this->db->where('zone_id', $zone_id)->update('sek_delivery_zone', $row);
        } else {
            $row['created_at'] = $now;
            $this->db->insert('sek_delivery_zone', $row);
        }
        $this->session->set_flashdata('admin_delivery_status', 'saved');
        redirect($mode === 'zone'
            ? '/admin/application/delivery/country/' . $country
            : '/admin/application/delivery');
    }

    public function delivery_delete($zone_id = 0)
    {
        if (!$this->access_allowed()) {
            return;
        }
        if (!$this->can_update()) {
            $this->output->set_status_header(403);
            show_error('You do not have permission to change the delivery fee configuration.', 403);
            return;
        }
        if ($this->input->method(TRUE) !== 'POST') {
            redirect('/admin/application/delivery');
            return;
        }
        $zone = $this->zone((int) $zone_id);
        if ($zone === NULL) {
            $this->session->set_flashdata('admin_delivery_status', 'not_found');
            redirect('/admin/application/delivery');
            return;
        }
        $is_default = $this->is_country_default($zone);
        if ($is_default) {
            $this->db->where('country_code', $zone['country_code'])->delete('sek_delivery_zone');
            $this->session->set_flashdata('admin_delivery_status', 'deleted');
            redirect('/admin/application/delivery');
            return;
        }
        $this->db->where('zone_id', (int) $zone_id)->delete('sek_delivery_zone');
        $this->session->set_flashdata('admin_delivery_status', 'deleted');
        redirect('/admin/application/delivery/country/' . $zone['country_code']);
    }
}
