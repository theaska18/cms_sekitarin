<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'controllers/Admin.php';

/**
 * AI provider configuration for automatic identity verification.
 *
 * The settings are per tenant. When verification is enabled and the provider
 * answers, a new submission is approved/rejected automatically; otherwise the
 * existing manual review flow continues unchanged.
 */
class Admin_ai extends Admin
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('sek_ai_model');
    }

    private function access_allowed($access = '')
    {
        if (!$this->has_admin_menu_code('sek_ai_config')
            || ($access !== '' && !$this->has_admin_access_code($access))) {
            $this->output->set_status_header(403);
            $this->render_admin('admin/user/access_denied', 'sek_ai_config_heading', '/admin/application/ai', array());
            return FALSE;
        }
        return TRUE;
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

    public function ai_index()
    {
        if (!$this->access_allowed()) {
            return;
        }
        $can_update = $this->has_admin_access_code('sek_ai_config_update');
        $tenant_id = $this->tenant_id();
        $errors = array();
        if ($this->input->method(TRUE) === 'POST') {
            if (!$can_update) {
                $this->output->set_status_header(403);
                show_error('You do not have permission to change the AI configuration.', 403);
                return;
            }
            $providers = $this->sek_ai_model->providers();
            $provider = (string) $this->input->post('provider', TRUE);
            if (!isset($providers[$provider])) {
                $provider = 'custom';
            }
            $api_url = trim((string) $this->input->post('api_url', TRUE));
            if (empty($providers[$provider]['editable_url'])) {
                $api_url = '';
            }
            $model = trim((string) $this->input->post('model', TRUE));
            $api_key = trim((string) $this->input->post('api_key', TRUE));
            $enabled = $this->input->post('verify_enabled', TRUE) !== NULL;
            $price_enabled = $this->input->post('price_enabled', TRUE) !== NULL;
            $place_provider = (string) $this->input->post('place_provider', TRUE);
            if (!in_array($place_provider, array('osm', 'google', 'foursquare'), TRUE)) {
                $place_provider = 'osm';
            }
            $place_api_key = trim((string) $this->input->post('place_api_key', TRUE));
            $route_url = trim((string) $this->input->post('route_url', TRUE));
            if ($route_url !== '' && !preg_match('#^https?://#i', $route_url)) {
                $errors[] = 'route_url_invalid';
            }
            $existing = $this->sek_ai_model->config($tenant_id);
            $resolved_url = $this->sek_ai_model->provider_url($provider, $api_url);
            if ($resolved_url !== '' && !preg_match('#^https?://#i', $resolved_url)) {
                $errors[] = 'api_url_invalid';
            }
            if ($enabled && $resolved_url === '') {
                $errors[] = 'api_url_required';
            }
            if ($enabled && $model === '') {
                $errors[] = 'model_required';
            }
            if ($enabled && $api_key === ''
                && (!is_array($existing) || empty($existing['api_key_enc']))) {
                $errors[] = 'api_key_required';
            }
            $delivery = array();
            $numeric_fields = array(
                'delivery_base_fee' => 5000.0,
                'delivery_per_km' => 2500.0,
                'delivery_step_km' => 0.5,
                'delivery_min_fee' => 5000.0,
                'delivery_max_fee' => 50000.0,
                'delivery_round_to' => 500.0,
                'delivery_rush_multiplier' => 1.0,
            );
            foreach ($numeric_fields as $key => $default) {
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
                $saved = $this->sek_ai_model->save($tenant_id, array_merge(array(
                    'provider' => $provider,
                    'api_url' => $api_url,
                    'api_key' => $api_key,
                    'model' => $model,
                    'verify_enabled' => $enabled,
                    'price_enabled' => $price_enabled,
                    'place_provider' => $place_provider,
                    'place_api_key' => $place_api_key,
                    'route_url' => $route_url,
                ), $delivery), isset($this->current_user['user_id']) ? (int) $this->current_user['user_id'] : NULL);
                $this->session->set_flashdata(
                    'admin_ai_status',
                    $saved ? 'saved' : 'save_failed'
                );
                redirect('/admin/application/ai');
                return;
            }
            $this->session->set_flashdata('admin_ai_errors', $errors);
        }
        $config = $this->sek_ai_model->config($tenant_id);
        $providers = $this->sek_ai_model->providers();
        $current_provider = is_array($config) && !empty($config['provider']) && isset($providers[$config['provider']])
            ? (string) $config['provider'] : 'custom';
        $key_plain = is_array($config) ? $this->sek_ai_model->decrypt_secret($config['api_key_enc']) : NULL;
        $place_key_plain = is_array($config) ? $this->sek_ai_model->decrypt_secret($config['place_api_key_enc']) : NULL;
        $delivery_config = array();
        foreach (array('delivery_base_fee' => 5000.0, 'delivery_per_km' => 2500.0, 'delivery_step_km' => 0.5, 'delivery_min_fee' => 5000.0, 'delivery_max_fee' => 50000.0, 'delivery_round_to' => 500.0, 'delivery_rush_multiplier' => 1.0) as $key => $default) {
            $delivery_config[$key] = is_array($config) && isset($config[$key])
                ? (float) $config[$key] : $default;
        }
        $this->render_admin('admin/ai/index', 'sek_ai_config_heading', '/admin/application/ai', array(
            'ai_delivery_config' => $delivery_config,
            'ai_config' => is_array($config) ? $config : array(),
            'ai_key_plain' => $key_plain !== NULL ? $key_plain : '',
            'ai_place_provider' => is_array($config) && !empty($config['place_provider']) ? (string) $config['place_provider'] : 'osm',
            'ai_place_key_plain' => $place_key_plain !== NULL ? $place_key_plain : '',
            'ai_place_key_masked' => is_array($config) && !empty($config['place_api_key_masked']) ? (string) $config['place_api_key_masked'] : '',
            'ai_route_url' => is_array($config) && !empty($config['route_url'])
                ? (string) $config['route_url'] : '',
            'ai_providers' => $providers,
            'ai_provider' => $current_provider,
            'ai_key_masked' => is_array($config) && !empty($config['api_key_masked'])
                ? (string) $config['api_key_masked'] : '',
            'ai_has_key' => is_array($config) && !empty($config['api_key_enc']),
            'ai_enabled' => is_array($config) && (int) $config['verify_enabled'] === 1,
            'ai_price_enabled' => is_array($config) && !empty($config['price_enabled']),
            'ai_can_update' => $can_update,
            'ai_errors' => $this->session->flashdata('admin_ai_errors') ?: $errors,
            'ai_status' => (string) $this->session->flashdata('admin_ai_status'),
            'ai_message' => (string) $this->session->flashdata('admin_ai_message'),
        ));
    }

    /** AJAX: list the provider models so the CMS can fill the suggestion list. */
    public function ai_models()
    {
        if (!$this->access_allowed()) {
            return;
        }
        // Read-only endpoint: allow GET so a rotated CSRF token can never break
        // the "load models" button after another POST on the same page.
        if (!in_array($this->input->method(TRUE), array('GET', 'POST'), TRUE)) {
            $this->output->set_header('Allow: GET, POST')->set_status_header(405);
            return;
        }
        if (!$this->has_admin_access_code('sek_ai_config_update')) {
            $this->output->set_status_header(403);
            return;
        }
        $config = $this->sek_ai_model->config($this->tenant_id());
        $api_key = is_array($config) ? $this->sek_ai_model->decrypt_secret($config['api_key_enc']) : NULL;
        $result = $this->sek_ai_model->list_models($config, $api_key);
        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(array(
                'ok' => $result['ok'],
                'models' => $result['models'],
                'message' => $result['message'],
            )));
    }

    /** Provider check; keeps the last result on the configuration row. */
    public function ai_test()
    {
        if (!$this->access_allowed()) {
            return;
        }
        if ($this->input->method(TRUE) !== 'POST') {
            $this->output->set_header('Allow: POST')->set_status_header(405);
            return;
        }
        if (!$this->has_admin_access_code('sek_ai_config_update')) {
            $this->output->set_status_header(403);
            show_error('You do not have permission to test the AI configuration.', 403);
            return;
        }
        $tenant_id = $this->tenant_id();
        $config = $this->sek_ai_model->config($tenant_id);
        $api_key = is_array($config) ? $this->sek_ai_model->decrypt_secret($config['api_key_enc']) : NULL;
        if (!is_array($config) || $config['api_url'] === '' || $config['model'] === '' || $api_key === NULL) {
            $this->session->set_flashdata('admin_ai_status', 'test_failed');
            redirect('/admin/application/ai');
            return;
        }
        $result = $this->sek_ai_model->test($config, $api_key);
        $this->sek_ai_model->record_check(
            $tenant_id,
            $result['ok'] ? 'ok' : 'failed',
            $result['message']
        );
        $this->session->set_flashdata('admin_ai_status', $result['ok'] ? 'test_ok' : 'test_failed');
        $this->session->set_flashdata('admin_ai_message', $result['message']);
        redirect('/admin/application/ai');
    }
}
