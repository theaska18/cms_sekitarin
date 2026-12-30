<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * AI configuration plus the automatic identity-verification reviewer.
 *
 * The provider is expected to be OpenAI-compatible (chat/completions with
 * image_url content). Every failure is reported as `error`/`skipped` so the
 * caller can keep the submission in the manual review queue instead of
 * blocking the user.
 */
class Sek_ai_model extends CI_Model
{
    const MIN_CONFIDENCE = 0.6;
    const MAX_IMAGE_BYTES = 8388608;

    /**
     * Supported OpenAI-compatible vendors. The URL is resolved on the server so
     * the CMS form only needs a vendor + model for known providers.
     */
    public function providers()
    {
        return array(
            'openai' => array(
                'url' => 'https://api.openai.com/v1',
                'models' => array('gpt-4o-mini', 'gpt-4o', 'gpt-4.1-mini', 'gpt-4.1', 'o4-mini'),
            ),
            'opencode' => array(
                'url' => 'https://opencode.ai/zen/v1',
                'models' => array('mimo-v2.6-flash-free', 'kimi-k3', 'minimax-m3', 'deepseek-v4.1-flash', 'glm-5.3'),
            ),
            'opencode_go' => array(
                'url' => 'https://opencode.ai/zen/go/v1',
                'models' => array('deepseek-v4.1-flash', 'kimi-k3', 'minimax-m3', 'mimo-v2.6-flash', 'glm-5.3', 'glm-5.3-flash'),
                'session_header' => TRUE,
            ),
            'gemini' => array(
                'url' => 'https://generativelanguage.googleapis.com/v1beta/openai',
                'models' => array('gemini-2.0-flash', 'gemini-2.5-flash', 'gemini-2.5-pro', 'gemini-1.5-flash'),
            ),
            'openrouter' => array(
                'url' => 'https://openrouter.ai/api/v1',
                'models' => array('google/gemini-2.0-flash-001', 'openai/gpt-4o-mini', 'anthropic/claude-3.5-sonnet', 'meta-llama/llama-4-maverick'),
            ),
            'groq' => array(
                'url' => 'https://api.groq.com/openai/v1',
                'models' => array('meta-llama/llama-4-scout-17b-16e-instruct', 'meta-llama/llama-4-maverick-17b-128e-instruct'),
            ),
            'mistral' => array(
                'url' => 'https://api.mistral.ai/v1',
                'models' => array('pixtral-12b-2409', 'pixtral-large-latest', 'mistral-small-2503'),
            ),
            'deepseek' => array(
                'url' => 'https://api.deepseek.com/v1',
                'models' => array('deepseek-chat', 'deepseek-reasoner'),
            ),
            'xai' => array(
                'url' => 'https://api.x.ai/v1',
                'models' => array('grok-2-vision-latest', 'grok-4-fast', 'grok-4'),
            ),
            'together' => array(
                'url' => 'https://api.together.xyz/v1',
                'models' => array('meta-llama/Llama-4-Scout-17B-16E-Instruct', 'Qwen/Qwen2.5-VL-72B-Instruct'),
            ),
            'ollama' => array(
                'url' => 'http://localhost:11434/v1',
                'models' => array('llava', 'llama3.2-vision', 'qwen2.5vl', 'minicpm-v'),
                'editable_url' => TRUE,
            ),
            'custom' => array(
                'url' => '',
                'models' => array(),
                'editable_url' => TRUE,
            ),
        );
    }

    public function provider_url($provider, $custom_url = '')
    {
        $providers = $this->providers();
        $provider = isset($providers[$provider]) ? $provider : 'custom';
        if (!empty($providers[$provider]['editable_url'])) {
            $url = trim((string) $custom_url);
            return $url !== '' ? $url : $providers[$provider]['url'];
        }
        return $providers[$provider]['url'];
    }

    public function config($tenant_id)
    {
        return $this->db->where('tenant_id', (int) $tenant_id)
            ->limit(1)
            ->get('sek_ai_config')
            ->row_array();
    }

    /** Save only the delivery fee (system formula) configuration. */
    public function save_delivery($tenant_id, array $data, $user_id = NULL)
    {
        $tenant_id = (int) $tenant_id;
        if ($tenant_id < 1) {
            return FALSE;
        }
        $existing = $this->config($tenant_id);
        $now = gmdate('Y-m-d H:i:s');
        $row = array(
            'delivery_base_fee' => isset($data['delivery_base_fee'])
                ? round(max(0, (float) $data['delivery_base_fee']), 2)
                : (is_array($existing) && isset($existing['delivery_base_fee']) ? (float) $existing['delivery_base_fee'] : 5000),
            'delivery_per_km' => isset($data['delivery_per_km'])
                ? round(max(0, (float) $data['delivery_per_km']), 2)
                : (is_array($existing) && isset($existing['delivery_per_km']) ? (float) $existing['delivery_per_km'] : 2500),
            'delivery_step_km' => isset($data['delivery_step_km'])
                ? round(max(0, (float) $data['delivery_step_km']), 2)
                : (is_array($existing) && isset($existing['delivery_step_km']) ? (float) $existing['delivery_step_km'] : 0.5),
            'delivery_min_fee' => isset($data['delivery_min_fee'])
                ? round(max(0, (float) $data['delivery_min_fee']), 2)
                : (is_array($existing) && isset($existing['delivery_min_fee']) ? (float) $existing['delivery_min_fee'] : 5000),
            'delivery_max_fee' => isset($data['delivery_max_fee'])
                ? round(max(0, (float) $data['delivery_max_fee']), 2)
                : (is_array($existing) && isset($existing['delivery_max_fee']) ? (float) $existing['delivery_max_fee'] : 50000),
            'delivery_round_to' => isset($data['delivery_round_to'])
                ? round(max(0, (float) $data['delivery_round_to']), 2)
                : (is_array($existing) && isset($existing['delivery_round_to']) ? (float) $existing['delivery_round_to'] : 500),
            'delivery_rush_multiplier' => isset($data['delivery_rush_multiplier'])
                ? round(max(1, (float) $data['delivery_rush_multiplier']), 2)
                : (is_array($existing) && isset($existing['delivery_rush_multiplier']) ? (float) $existing['delivery_rush_multiplier'] : 1),
            'updated_at' => $now,
        );
        if ($user_id !== NULL) {
            $row['updated_by'] = (int) $user_id;
        }
        if (is_array($existing)) {
            $this->db->where('tenant_id', $tenant_id)->update('sek_ai_config', $row);
            return $this->db->affected_rows() >= 0;
        }
        $row['tenant_id'] = $tenant_id;
        $row['provider'] = 'custom';
        $row['api_url'] = '';
        $row['model'] = '';
        $row['verify_enabled'] = 0;
        $row['price_enabled'] = 0;
        $row['place_provider'] = 'osm';
        $row['route_url'] = '';
        $row['created_at'] = $now;
        return (bool) $this->db->insert('sek_ai_config', $row);
    }

    /** Delivery fee configuration; falls back to the first tenant row. */
    public function delivery_config($tenant_id = NULL)
    {
        if ($tenant_id !== NULL && (int) $tenant_id > 0) {
            $row = $this->config((int) $tenant_id);
            if (is_array($row)) {
                return $row;
            }
        }
        return $this->db->order_by('config_id', 'ASC')
            ->limit(1)
            ->get('sek_ai_config')
            ->row_array();
    }

    /** First enabled configuration; Sekitarin runs a single tenant. */
    public function enabled_config()
    {
        return $this->db->where('verify_enabled', 1)
            ->where('api_url <>', '')
            ->where('model <>', '')
            ->where('api_key_enc IS NOT NULL', NULL, FALSE)
            ->order_by('config_id', 'ASC')
            ->limit(1)
            ->get('sek_ai_config')
            ->row_array();
    }

    private function crypto_key()
    {
        $key = (string) config_item('encryption_key');
        if ($key === '') {
            $key = 'sekitarin-identity';
        }
        return hash('sha256', 'sek-ai|' . $key, TRUE);
    }

    public function encrypt_secret($plain)
    {
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt(
            (string) $plain,
            'aes-256-gcm',
            $this->crypto_key(),
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );
        if ($cipher === FALSE) {
            return NULL;
        }
        return base64_encode($iv . $tag . $cipher);
    }

    public function decrypt_secret($encoded)
    {
        $raw = base64_decode((string) $encoded, TRUE);
        if ($raw === FALSE || strlen($raw) < 29) {
            return NULL;
        }
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $cipher = substr($raw, 28);
        $plain = openssl_decrypt(
            $cipher,
            'aes-256-gcm',
            $this->crypto_key(),
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );
        return $plain === FALSE ? NULL : $plain;
    }

    public function mask_key($key)
    {
        $key = (string) $key;
        if ($key === '') {
            return NULL;
        }
        $tail = strlen($key) > 4 ? substr($key, -4) : $key;
        return '••••' . $tail;
    }

    public function save($tenant_id, array $data, $user_id = NULL)
    {
        $tenant_id = (int) $tenant_id;
        if ($tenant_id < 1) {
            return FALSE;
        }
        $existing = $this->config($tenant_id);
        $now = gmdate('Y-m-d H:i:s');
        $api_key = trim((string) ($data['api_key'] ?? ''));
        $providers = $this->providers();
        $provider = (string) ($data['provider'] ?? 'custom');
        if (!isset($providers[$provider])) {
            $provider = 'custom';
        }
        $place_provider = (string) ($data['place_provider'] ?? 'osm');
        if (!in_array($place_provider, array('osm', 'google', 'foursquare'), TRUE)) {
            $place_provider = 'osm';
        }
        $place_key = trim((string) ($data['place_api_key'] ?? ''));
        $row = array(
            'tenant_id' => $tenant_id,
            'provider' => $provider,
            'api_url' => mb_substr($this->provider_url($provider, $data['api_url'] ?? ''), 0, 255),
            'model' => mb_substr(trim((string) ($data['model'] ?? '')), 0, 120),
            'verify_enabled' => !empty($data['verify_enabled']) ? 1 : 0,
            'price_enabled' => !empty($data['price_enabled']) ? 1 : 0,
            'place_provider' => $place_provider,
            'route_url' => mb_substr(trim((string) ($data['route_url'] ?? '')), 0, 255),
            'delivery_base_fee' => isset($data['delivery_base_fee'])
                ? round(max(0, (float) $data['delivery_base_fee']), 2)
                : (is_array($existing) && isset($existing['delivery_base_fee']) ? (float) $existing['delivery_base_fee'] : 5000),
            'delivery_per_km' => isset($data['delivery_per_km'])
                ? round(max(0, (float) $data['delivery_per_km']), 2)
                : (is_array($existing) && isset($existing['delivery_per_km']) ? (float) $existing['delivery_per_km'] : 2500),
            'delivery_step_km' => isset($data['delivery_step_km'])
                ? round(max(0, (float) $data['delivery_step_km']), 2)
                : (is_array($existing) && isset($existing['delivery_step_km']) ? (float) $existing['delivery_step_km'] : 0.5),
            'delivery_min_fee' => isset($data['delivery_min_fee'])
                ? round(max(0, (float) $data['delivery_min_fee']), 2)
                : (is_array($existing) && isset($existing['delivery_min_fee']) ? (float) $existing['delivery_min_fee'] : 5000),
            'delivery_max_fee' => isset($data['delivery_max_fee'])
                ? round(max(0, (float) $data['delivery_max_fee']), 2)
                : (is_array($existing) && isset($existing['delivery_max_fee']) ? (float) $existing['delivery_max_fee'] : 50000),
            'delivery_round_to' => isset($data['delivery_round_to'])
                ? round(max(0, (float) $data['delivery_round_to']), 2)
                : (is_array($existing) && isset($existing['delivery_round_to']) ? (float) $existing['delivery_round_to'] : 500),
            'delivery_rush_multiplier' => isset($data['delivery_rush_multiplier'])
                ? round(max(1, (float) $data['delivery_rush_multiplier']), 2)
                : (is_array($existing) && isset($existing['delivery_rush_multiplier']) ? (float) $existing['delivery_rush_multiplier'] : 1),
            'updated_by' => $user_id !== NULL ? (int) $user_id : NULL,
            'created_at' => is_array($existing) ? (string) $existing['created_at'] : $now,
            'updated_at' => $now,
        );
        if ($place_key !== '') {
            $row['place_api_key_enc'] = $this->encrypt_secret($place_key);
            $row['place_api_key_masked'] = $this->mask_key($place_key);
        } else {
            $row['place_api_key_enc'] = is_array($existing) ? $existing['place_api_key_enc'] : NULL;
            $row['place_api_key_masked'] = is_array($existing) ? $existing['place_api_key_masked'] : NULL;
        }
        if ($api_key !== '') {
            $row['api_key_enc'] = $this->encrypt_secret($api_key);
            $row['api_key_masked'] = $this->mask_key($api_key);
        } else {
            $row['api_key_enc'] = is_array($existing) ? $existing['api_key_enc'] : NULL;
            $row['api_key_masked'] = is_array($existing) ? $existing['api_key_masked'] : NULL;
        }
        if (is_array($existing)) {
            $row['last_check_status'] = $existing['last_check_status'];
            $row['last_check_message'] = $existing['last_check_message'];
            $row['last_checked_at'] = $existing['last_checked_at'];
            $this->db->where('tenant_id', $tenant_id)->update('sek_ai_config', $row);
            return $this->db->affected_rows() >= 0;
        }
        return (bool) $this->db->insert('sek_ai_config', $row);
    }

    public function record_check($tenant_id, $status, $message)
    {
        $this->db->where('tenant_id', (int) $tenant_id)->update('sek_ai_config', array(
            'last_check_status' => mb_substr((string) $status, 0, 24),
            'last_check_message' => mb_substr((string) $message, 0, 255),
            'last_checked_at' => gmdate('Y-m-d H:i:s'),
        ));
    }

    /** Save the AI outcome on the submission for the CMS review screen. */
    public function record_result($verification_id, array $result)
    {
        $this->db->where('verification_id', (int) $verification_id)->update('sek_verification', array(
            'ai_status' => mb_substr((string) ($result['status'] ?? 'skipped'), 0, 16),
            'ai_score' => isset($result['score']) && $result['score'] !== NULL
                ? round(min(1, max(0, (float) $result['score'])), 3) : NULL,
            'ai_model' => isset($result['model']) ? mb_substr((string) $result['model'], 0, 120) : NULL,
            'ai_reason' => isset($result['reason']) && $result['reason'] !== ''
                ? mb_substr((string) $result['reason'], 0, 255) : NULL,
            'ai_checked_at' => gmdate('Y-m-d H:i:s'),
        ));
    }

    /**
     * Review a submitted verification with the configured provider.
     * Returns status skipped|approved|rejected|error plus score/reason/model.
     */
    public function review($verification)
    {
        $config = $this->enabled_config();
        if (!is_array($config)) {
            return array('status' => 'skipped', 'reason' => 'not_configured');
        }
        $api_key = $this->decrypt_secret($config['api_key_enc']);
        if ($api_key === NULL || $api_key === '') {
            return array('status' => 'error', 'reason' => 'api_key_unreadable');
        }
        $ktp = $this->image_part($verification['ktp_path'], $verification['ktp_mime']);
        $selfie = $this->image_part($verification['selfie_path'], $verification['selfie_mime']);
        if ($ktp === NULL || $selfie === NULL) {
            return array('status' => 'error', 'reason' => 'media_unavailable', 'model' => $config['model']);
        }

        $this->load->model('sek_identity_model');
        $full_nik = $this->sek_identity_model->full_nik($verification);
        $document_type = isset($verification['document_type']) ? (string) $verification['document_type'] : 'ktp';
        $document_label = $document_type === 'sim' ? 'SIM (driver license)' : 'kartu identitas (KTP/ID card)';
        $number_label = $document_type === 'sim' ? 'Nomor SIM' : 'Nomor identitas';
        $data = $number_label . ': ' . ($full_nik !== NULL && $full_nik !== '' ? (string) $full_nik : (string) $verification['nik_masked'])
            . "\nNama: " . (string) $verification['full_name']
            . "\nTanggal lahir: " . (string) ($verification['birth_date'] ?: '-');
        $prompt = "Periksa verifikasi identitas berikut.\n"
            . "Gambar 1 adalah foto " . $document_label . ", gambar 2 adalah selfie memegang " . $document_label . ".\n"
            . "Cocokkan nomor, nama, dan tanggal lahir pada dokumen dengan data pengguna; "
            . "pastikan foto dokumen jelas dan wajah pada selfie sama dengan wajah pada dokumen.\n"
            . $data . "\n"
            . "Jika gambar jelas bukan e-KTP/selfie, atau wajah jelas berbeda, tetap beri keputusan tegas. "
            . "Set manual_review=true HANYA jika foto terlalu buram/terpotong atau wajah tidak bisa dibandingkan. "
            . "Balas HANYA JSON valid tanpa teks lain dengan bentuk: "
            . '{"verified": true|false, "confidence": 0.0-1.0, "nik_match": true|false, '
            . '"face_match": true|false, "manual_review": true|false, "reason": "alasan singkat"}';

        $messages = array(
            array('role' => 'system', 'content' => 'Anda asisten verifikasi identitas yang ketat dan objektif.'),
            array('role' => 'user', 'content' => array(
                array('type' => 'text', 'text' => $prompt),
                array('type' => 'image_url', 'image_url' => array('url' => $ktp)),
                array('type' => 'image_url', 'image_url' => array('url' => $selfie)),
            )),
        );
        $response = $this->request($config, $api_key, $messages, 45);
        if (!$response['ok']) {
            return array(
                'status' => 'error',
                'reason' => $response['error'] !== '' ? $response['error'] : 'request_failed',
                'model' => $config['model'],
            );
        }
        $decision = $this->decode_decision($response['content']);
        if ($decision === NULL) {
            return array('status' => 'error', 'reason' => 'invalid_response', 'model' => $config['model']);
        }
        $confidence = isset($decision['confidence']) ? (float) $decision['confidence'] : 0.0;
        $verified = !empty($decision['verified']);
        $nik_match = array_key_exists('nik_match', $decision) ? (bool) $decision['nik_match'] : NULL;
        $face_match = array_key_exists('face_match', $decision) ? (bool) $decision['face_match'] : NULL;
        $manual_review = !empty($decision['manual_review']);
        $reason = isset($decision['reason']) ? trim((string) $decision['reason']) : '';
        if ($reason === '') {
            $reason = $verified ? 'AI: identitas cocok.' : 'AI: identitas tidak cocok.';
        }
        if ($verified && $confidence >= self::MIN_CONFIDENCE) {
            return array('status' => 'approved', 'score' => $confidence, 'reason' => $reason, 'model' => $config['model']);
        }
        // Reject a clear mismatch (data or face) with confidence, but leave
        // unclear/blurry photos and explicit manual_review for manual review.
        if (!$manual_review && !$verified && $confidence >= 0.75
            && ($nik_match === FALSE || $face_match === FALSE)) {
            return array('status' => 'rejected', 'score' => $confidence, 'reason' => $reason, 'model' => $config['model']);
        }
        if ($reason === '') {
            $reason = 'AI ragu atau foto/wajah tidak jelas.';
        }
        return array('status' => 'manual', 'score' => $confidence, 'reason' => $reason, 'model' => $config['model']);
    }

    /** Fetch the model catalog from the provider (GET /models). */
    public function list_models($config, $api_key)
    {
        if (!is_array($config) || trim((string) $config['api_url']) === '') {
            return array('ok' => FALSE, 'models' => array(), 'message' => 'Konfigurasi belum lengkap.');
        }
        $base = $this->base_url($config['api_url']);
        $provider = isset($config['provider']) ? (string) $config['provider'] : 'custom';
        $candidates = array($base . '/models');
        if ($provider === 'ollama') {
            $root = preg_replace('#/v1$#', '', $base);
            $candidates[] = $root . '/api/tags';
        }
        $last_error = 'Daftar model tidak tersedia dari vendor ini.';
        foreach ($candidates as $endpoint) {
            $response = $this->request_get($endpoint, (string) $api_key, 20, $provider);
            if (!$response['ok']) {
                $last_error = $response['error'];
                continue;
            }
            $models = $this->parse_models($response['content']);
            if ($models) {
                return array('ok' => TRUE, 'models' => $models, 'message' => '');
            }
            $last_error = 'Respons daftar model tidak dikenali.';
        }
        return array('ok' => FALSE, 'models' => array(), 'message' => $last_error);
    }

    private function provider_headers($provider)
    {
        if ((string) $provider === 'opencode_go') {
            // The Go lane uses the session header for routing; any stable value works.
            return array('x-opencode-session: sekitarin-' . bin2hex(random_bytes(8)));
        }
        return array();
    }

    private function base_url($url)
    {
        $url = rtrim(trim((string) $url), '/');
        if (substr($url, -17) === '/chat/completions') {
            $url = substr($url, 0, -17);
        }
        return rtrim($url, '/');
    }

    private function request_get($endpoint, $api_key, $timeout, $provider = '')
    {
        if (!preg_match('#^https?://#i', $endpoint)) {
            return array('ok' => FALSE, 'status' => 0, 'content' => '', 'error' => 'URL API tidak valid.');
        }
        $handle = curl_init($endpoint);
        curl_setopt_array($handle, array(
            CURLOPT_HTTPGET => TRUE,
            CURLOPT_HTTPHEADER => array_merge(
                array('Accept: application/json'),
                (string) $api_key !== '' ? array('Authorization: Bearer ' . $api_key) : array(),
                $this->provider_headers($provider)
            ),
            CURLOPT_RETURNTRANSFER => TRUE,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => max(5, (int) $timeout),
            CURLOPT_SSL_VERIFYPEER => TRUE,
        ));
        $raw = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($handle);
        curl_close($handle);
        if ($raw === FALSE) {
            return array('ok' => FALSE, 'status' => $status, 'content' => '', 'error' => 'Koneksi gagal: ' . $curl_error);
        }
        $decoded = json_decode((string) $raw, TRUE);
        if ($status < 200 || $status >= 300) {
            $message = 'HTTP ' . $status;
            if (is_array($decoded) && isset($decoded['error'])) {
                $err = $decoded['error'];
                $message .= ': ' . (is_array($err) ? (string) ($err['message'] ?? '') : (string) $err);
            }
            return array('ok' => FALSE, 'status' => $status, 'content' => '', 'error' => mb_substr($message, 0, 250));
        }
        return array('ok' => TRUE, 'status' => $status, 'content' => (string) $raw, 'error' => '');
    }

    private function parse_models($content)
    {
        $decoded = json_decode((string) $content, TRUE);
        if (!is_array($decoded)) {
            return array();
        }
        $rows = array();
        if (isset($decoded['data']) && is_array($decoded['data'])) {
            $rows = $decoded['data'];
        } elseif (isset($decoded['models']) && is_array($decoded['models'])) {
            $rows = $decoded['models'];
        } elseif (array_keys($decoded) === range(0, count($decoded) - 1)) {
            $rows = $decoded;
        }
        $models = array();
        foreach ($rows as $row) {
            if (is_string($row)) {
                $id = trim($row);
            } elseif (is_array($row)) {
                $id = trim((string) ($row['id'] ?? ($row['name'] ?? ($row['model'] ?? ''))));
            } else {
                $id = '';
            }
            if ($id !== '' && strlen($id) <= 200) {
                $models[$id] = TRUE;
            }
        }
        $models = array_keys($models);
        sort($models, SORT_NATURAL | SORT_FLAG_CASE);
        return array_slice($models, 0, 500);
    }

    /** First configuration with AI order pricing enabled. */
    public function price_config()
    {
        return $this->db->where('price_enabled', 1)
            ->where('api_url <>', '')
            ->where('model <>', '')
            ->where('api_key_enc IS NOT NULL', NULL, FALSE)
            ->order_by('config_id', 'ASC')
            ->limit(1)
            ->get('sek_ai_config')
            ->row_array();
    }

    /**
     * Suggest an initial order price from distance, duration, terrain proxy,
     * city and country. Falls back to a basic distance formula when the AI
     * request fails, and returns enabled=false when pricing is disabled.
     */
    public function estimate_price(array $data)
    {
        $distance_m = max(0, (int) ($data['distance_m'] ?? 0));
        $duration_s = max(0, (int) ($data['duration_s'] ?? 0));
        $km = $distance_m / 1000;
        $minutes = $duration_s / 60;
        $currency = strtoupper(trim((string) ($data['currency'] ?? 'IDR')));
        if (!preg_match('/^[A-Z]{3}$/', $currency)) {
            $currency = 'IDR';
        }
        $vehicle = strtolower(trim((string) ($data['vehicle'] ?? 'motor')));
        if (!in_array($vehicle, array('motor', 'mobil', 'kurir'), TRUE)) {
            $vehicle = 'motor';
        }
        $formula = $this->price_formula($km, $minutes, $vehicle, $currency);
        $config = $this->price_config();
        if (!is_array($config)) {
            return array(
                'enabled' => FALSE,
                'source' => 'disabled',
                'price' => NULL,
                'min' => NULL,
                'max' => NULL,
                'currency' => $currency,
                'reason' => '',
                'model' => NULL,
                'distance_km' => round($km, 2),
                'duration_min' => (int) round($minutes),
                'city' => '',
                'country' => '',
                'vehicle' => $vehicle,
            );
        }
        $api_key = $this->decrypt_secret($config['api_key_enc']);
        if ($api_key === NULL || $api_key === '') {
            return $this->price_fallback($formula, $currency, $km, $minutes, 'api_key_unreadable', '', '', NULL, $vehicle);
        }
        $start = $this->reverse_geo((float) ($data['start_lat'] ?? 0), (float) ($data['start_lng'] ?? 0));
        $end = $this->reverse_geo((float) ($data['end_lat'] ?? 0), (float) ($data['end_lng'] ?? 0));
        $city = trim((string) ($end['city'] ?? ''));
        if ($city === '') {
            $city = trim((string) ($start['city'] ?? ''));
        }
        $region = trim((string) ($end['state'] ?? ($start['state'] ?? '')));
        $country = trim((string) ($end['country'] ?? ($start['country'] ?? '')));
        if ($country === '') {
            $country = trim((string) ($start['country'] ?? ''));
        }
        $speed = $duration_s > 0 ? ($km / ($duration_s / 3600)) : 0;
        $weather = $this->weather_at((float) ($data['start_lat'] ?? 0), (float) ($data['start_lng'] ?? 0));
        $local_hour = ((int) gmdate('G') + (int) round(((float) ($data['start_lng'] ?? 0)) / 15) + 24) % 24;
        $local_time = gmdate('l', time()) . ' ' . str_pad((string) $local_hour, 2, '0', STR_PAD_LEFT) . ':00';
        $prompt = "Anda penentu tarif awal jasa antar/ojek.\n"
            . "Negara: " . ($country !== '' ? $country : '-') . "\n"
            . "Kota/wilayah: " . trim($city . ($region !== '' ? ', ' . $region : '')) . "\n"
            . "Jarak: " . number_format($km, 1, '.', '') . " km\n"
            . "Durasi: " . (int) round($minutes) . " menit\n"
            . "Kecepatan rata-rata: " . number_format($speed, 1, '.', '') . " km/jam (indikasi medan/kemacetan)\n"
            . "Waktu lokal (perkiraan): " . $local_time . "\n"
            . "Cuaca saat ini: " . $weather . "\n"
            . "Kendaraan: " . ($vehicle === 'mobil' ? 'mobil' : ($vehicle === 'kurir' ? 'kurir (antar paket)' : 'motor')) . "\n"
            . "Mata uang: " . $currency . "\n"
            . "Tentukan harga awal yang wajar (bukan tarif final), mempertimbangkan biaya hidup setempat, medan, kepadatan, jam sibuk, cuaca, dan jarak. "
            . "Balas HANYA JSON valid: {\"price\": angka, \"min\": angka, \"max\": angka, \"reason\": \"alasan singkat\"} "
            . "tanpa pemisah ribuan.";
        $messages = array(
            array('role' => 'system', 'content' => 'Anda penentu tarif transportasi lokal yang objektif.'),
            array('role' => 'user', 'content' => $prompt),
        );
        $response = $this->request($config, $api_key, $messages, 45);
        if (!$response['ok']) {
            return $this->price_fallback($formula, $currency, $km, $minutes, $response['error'], $city, $country, $config['model'], $vehicle);
        }
        $decision = $this->decode_json($response['content']);
        $price = is_array($decision) ? (int) ($decision['price'] ?? 0) : 0;
        if ($price <= 0) {
            return $this->price_fallback($formula, $currency, $km, $minutes, 'invalid_response', $city, $country, $config['model'], $vehicle);
        }
        $min = isset($decision['min']) && (int) $decision['min'] > 0 ? (int) $decision['min'] : $formula['min'];
        $max = isset($decision['max']) && (int) $decision['max'] > 0 ? (int) $decision['max'] : $formula['max'];
        $price = max($formula['min'], min($formula['max'], $price));
        $reason = isset($decision['reason']) ? mb_substr(trim((string) $decision['reason']), 0, 255) : '';
        return array(
            'enabled' => TRUE,
            'source' => 'ai',
            'price' => $this->round_price($price, $currency),
            'min' => $this->round_price(max($formula['min'], min($min, $price)), $currency),
            'max' => $this->round_price(min($formula['max'], max($max, $price)), $currency),
            'currency' => $currency,
            'reason' => $reason,
            'model' => $config['model'],
            'distance_km' => round($km, 2),
            'duration_min' => (int) round($minutes),
            'city' => $city,
            'country' => $country,
            'vehicle' => $vehicle,
        );
    }

    private function price_formula($km, $minutes, $vehicle, $currency)
    {
        $is_car = $vehicle === 'mobil';
        $is_courier = $vehicle === 'kurir';
        $base = $is_car ? 12000 : ($is_courier ? 8000 : 7000);
        $per_km = $is_car ? 4500 : 2500;
        $per_min = $is_car ? 350 : 250;
        $price = $base + ($per_km * max(0, $km)) + ($per_min * max(0, $minutes));
        return array(
            'price' => $this->round_price($price, $currency),
            'min' => $this->round_price($price * 0.7, $currency),
            'max' => $this->round_price($price * 1.6, $currency),
        );
    }

    private function round_price($value, $currency)
    {
        $value = max(0, (float) $value);
        if ($currency === 'IDR') {
            return (int) (round($value / 500) * 500);
        }
        return (int) round($value);
    }

    private function price_fallback($formula, $currency, $km, $minutes, $reason = '', $city = '', $country = '', $model = NULL, $vehicle = 'motor')
    {
        return array(
            'enabled' => TRUE,
            'source' => 'formula',
            'price' => $formula['price'],
            'min' => $formula['min'],
            'max' => $formula['max'],
            'currency' => $currency,
            'reason' => $reason,
            'model' => $model,
            'distance_km' => round($km, 2),
            'duration_min' => (int) round($minutes),
            'city' => $city,
            'country' => $country,
            'vehicle' => $vehicle,
        );
    }

    private function weather_at($lat, $lng)
    {
        if ($lat == 0 && $lng == 0) {
            return 'tidak diketahui';
        }
        $url = 'https://api.open-meteo.com/v1/forecast?latitude=' . rawurlencode((string) $lat)
            . '&longitude=' . rawurlencode((string) $lng)
            . '&current=temperature_2m,precipitation,rain,weather_code,wind_speed_10m';
        $handle = curl_init($url);
        curl_setopt_array($handle, array(
            CURLOPT_RETURNTRANSFER => TRUE,
            CURLOPT_TIMEOUT => 4,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_HTTPHEADER => array('Accept: application/json', 'User-Agent: Sekitarin/1.0'),
        ));
        $raw = curl_exec($handle);
        curl_close($handle);
        $decoded = json_decode((string) $raw, TRUE);
        $current = $decoded['current'] ?? NULL;
        if (!is_array($current)) {
            return 'tidak diketahui';
        }
        $code = (int) ($current['weather_code'] ?? -1);
        $labels = array(
            0 => 'cerah', 1 => 'sebagian cerah', 2 => 'berawan', 3 => 'mendung',
            45 => 'berkabut', 48 => 'berkabut beku', 51 => 'gerimis ringan',
            53 => 'gerimis', 55 => 'gerimis lebat', 61 => 'hujan ringan',
            63 => 'hujan', 65 => 'hujan lebat', 71 => 'salju ringan', 73 => 'salju',
            75 => 'salju lebat', 80 => 'hujan lokal', 81 => 'hujan lokal lebat',
            82 => 'hujan sangat lebat', 95 => 'badai petir', 96 => 'badai petir hujan es',
            99 => 'badai petir hebat',
        );
        $label = isset($labels[$code]) ? $labels[$code] : 'kondisi tidak diketahui';
        $temp = isset($current['temperature_2m']) ? (float) $current['temperature_2m'] : NULL;
        $rain = isset($current['rain']) ? (float) $current['rain'] : 0.0;
        $wind = isset($current['wind_speed_10m']) ? (float) $current['wind_speed_10m'] : NULL;
        $text = $label;
        if ($temp !== NULL) $text .= ', ' . number_format($temp, 1, '.', '') . '°C';
        if ($rain > 0) $text .= ', hujan ' . number_format($rain, 1, '.', '') . ' mm';
        if ($wind !== NULL) $text .= ', angin ' . number_format($wind, 1, '.', '') . ' km/j';
        return $text;
    }

    private function reverse_geo($lat, $lng)
    {
        if ($lat == 0 && $lng == 0) {
            return array();
        }
        $url = 'https://photon.komoot.io/reverse?lat=' . rawurlencode((string) $lat)
            . '&lon=' . rawurlencode((string) $lng) . '&limit=1';
        $handle = curl_init($url);
        curl_setopt_array($handle, array(
            CURLOPT_RETURNTRANSFER => TRUE,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_HTTPHEADER => array('Accept: application/json', 'User-Agent: Sekitarin/1.0'),
        ));
        $raw = curl_exec($handle);
        curl_close($handle);
        $decoded = json_decode((string) $raw, TRUE);
        $props = $decoded['features'][0]['properties'] ?? array();
        return is_array($props) ? $props : array();
    }

    private function decode_json($content)
    {
        $text = trim((string) $content);
        $text = preg_replace('/^```(?:json)?/i', '', $text);
        $text = preg_replace('/```$/', '', $text);
        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if ($start === FALSE || $end === FALSE || $end <= $start) {
            return NULL;
        }
        $decoded = json_decode(substr($text, $start, $end - $start + 1), TRUE);
        return is_array($decoded) ? $decoded : NULL;
    }

    /**
     * Review a user's area report. Returns action=rename|archive|manual|no_change
     * plus confidence and a suggested name. Never applies anything itself.
     */
    public function review_area_report(array $report, array $area, $similar_count = 0)
    {
        $config = $this->enabled_config();
        if (!is_array($config)) {
            return array('status' => 'skipped', 'reason' => 'not_configured');
        }
        $api_key = $this->decrypt_secret($config['api_key_enc']);
        if ($api_key === NULL || $api_key === '') {
            return array('status' => 'error', 'reason' => 'api_key_unreadable');
        }
        $prompt = "Anda memeriksa laporan pengguna tentang area/bangunan di peta.\n"
            . "Nama area saat ini: " . (string) ($area['name'] ?? '') . "\n"
            . "Tipe: " . (string) ($area['type'] ?? 'building') . "\n"
            . "Kota: " . (string) ($area['city_name'] ?? '') . ", "
            . "Negara: " . (string) ($area['country_name'] ?? '') . "\n"
            . "Alasan laporan: " . (string) ($report['reason'] ?? 'other') . "\n"
            . "Catatan pengguna: " . (string) ($report['note'] ?? '') . "\n"
            . "Jumlah laporan serupa: " . (int) $similar_count . "\n"
            . "Tugas: tentukan tindakan paling aman.\n"
            . "- rename: hanya jika catatan jelas menyebut nama baru.\n"
            . "- archive: hanya jika bangunan/area jelas sudah tidak ada dan laporan meyakinkan.\n"
            . "- manual: jika lokasi salah, polygon perlu diubah, atau bukti tidak cukup.\n"
            . "- no_change: jika laporan tidak beralasan.\n"
            . "Balas HANYA JSON valid: {\"action\":\"rename|archive|manual|no_change\","
            . "\"confidence\":0.0-1.0,\"new_name\":\"\",\"reason\":\"singkat\"}";
        $messages = array(
            array('role' => 'system', 'content' => 'Anda moderator data peta yang konservatif.'),
            array('role' => 'user', 'content' => $prompt),
        );
        $response = $this->request($config, $api_key, $messages, 45);
        if (!$response['ok']) {
            return array('status' => 'error', 'reason' => $response['error'], 'model' => $config['model']);
        }
        $decision = $this->decode_json($response['content']);
        if (!is_array($decision) || !isset($decision['action'])) {
            return array('status' => 'error', 'reason' => 'invalid_response', 'model' => $config['model']);
        }
        $action = strtolower(trim((string) $decision['action']));
        if (!in_array($action, array('rename', 'archive', 'manual', 'no_change'), TRUE)) {
            $action = 'manual';
        }
        $confidence = isset($decision['confidence']) ? (float) $decision['confidence'] : 0.0;
        $new_name = isset($decision['new_name']) ? trim((string) $decision['new_name']) : '';
        return array(
            'status' => 'ok',
            'action' => $action,
            'confidence' => max(0, min(1, $confidence)),
            'new_name' => mb_substr($new_name, 0, 120),
            'reason' => mb_substr(trim((string) ($decision['reason'] ?? '')), 0, 255),
            'model' => $config['model'],
        );
    }

    /**
     * Cross-check a place name against OSM/Photon around a coordinate.
     * Used before auto-renaming or auto-archiving an area.
     */
    public function verify_area_name($name, $lat, $lng, $radius_m = 800)
    {
        $name = trim((string) $name);
        if ($name === '' || ((float) $lat == 0.0 && (float) $lng == 0.0)) {
            return array('found' => FALSE, 'matched_name' => NULL, 'distance_m' => NULL, 'city' => '', 'source' => NULL);
        }
        $config = $this->db->order_by('config_id', 'ASC')->limit(1)->get('sek_ai_config')->row_array();
        $provider = is_array($config) ? (string) ($config['place_provider'] ?? 'osm') : 'osm';
        $key = is_array($config) ? $this->decrypt_secret($config['place_api_key_enc']) : NULL;
        $candidates = array();
        if ($provider === 'google' && $key !== NULL && $key !== '') {
            $candidates = $this->google_places_lookup($name, $lat, $lng, $radius_m, $key);
        } elseif ($provider === 'foursquare' && $key !== NULL && $key !== '') {
            $candidates = $this->foursquare_lookup($name, $lat, $lng, $radius_m, $key);
        }
        if (!$candidates) {
            $candidates = $this->photon_lookup($name, $lat, $lng);
        }
        if (!$candidates) {
            $candidates = $this->nominatim_lookup($name, $lat, $lng);
        }
        $needle = $this->normalize_place_name($name);
        $best = NULL;
        foreach ($candidates as $candidate) {
            $candidateName = trim((string) ($candidate['name'] ?? ''));
            if ($candidateName === '') {
                continue;
            }
            $haystack = $this->normalize_place_name($candidateName);
            $percent = 0.0;
            similar_text($needle, $haystack, $percent);
            if ($haystack === '' || ($percent < 70 && strpos($haystack, $needle) === FALSE && strpos($needle, $haystack) === FALSE)) {
                continue;
            }
            $distance = $this->haversine_m((float) $lat, (float) $lng, (float) $candidate['lat'], (float) $candidate['lng']);
            if ($distance <= (float) $radius_m && ($best === NULL || $distance < $best['distance_m'])) {
                $best = array(
                    'found' => TRUE,
                    'matched_name' => $candidateName,
                    'distance_m' => (int) round($distance),
                    'city' => trim((string) ($candidate['city'] ?? '')),
                    'source' => (string) ($candidate['source'] ?? 'unknown'),
                );
            }
        }
        return $best !== NULL ? $best : array('found' => FALSE, 'matched_name' => NULL, 'distance_m' => NULL, 'city' => '', 'source' => NULL);
    }

    private function photon_lookup($name, $lat, $lng)
    {
        $url = 'https://photon.komoot.io/api/?q=' . rawurlencode($name)
            . '&limit=10&lat=' . rawurlencode((string) $lat)
            . '&lon=' . rawurlencode((string) $lng);
        $decoded = $this->fetch_json($url);
        $out = array();
        foreach (($decoded['features'] ?? array()) as $feature) {
            $props = $feature['properties'] ?? array();
            $coords = $feature['geometry']['coordinates'] ?? NULL;
            if (!is_array($props) || !is_array($coords) || count($coords) < 2) continue;
            $out[] = array('name' => $props['name'] ?? '', 'lat' => $coords[1], 'lng' => $coords[0], 'city' => $props['city'] ?? '', 'source' => 'OSM/Photon');
        }
        return $out;
    }

    private function nominatim_lookup($name, $lat, $lng)
    {
        $url = 'https://nominatim.openstreetmap.org/search?format=jsonv2&limit=10'
            . '&q=' . rawurlencode($name) . '&lat=' . rawurlencode((string) $lat) . '&lon=' . rawurlencode((string) $lng);
        $decoded = $this->fetch_json($url);
        $out = array();
        foreach ($decoded as $row) {
            if (!is_array($row) || !isset($row['lat'], $row['lon'])) continue;
            $display = (string) ($row['display_name'] ?? '');
            $out[] = array('name' => trim(explode(',', $display)[0]), 'lat' => $row['lat'], 'lng' => $row['lon'], 'city' => '', 'source' => 'OSM/Nominatim');
        }
        return $out;
    }

    private function google_places_lookup($name, $lat, $lng, $radius, $key)
    {
        $body = array(
            'textQuery' => $name,
            'maxResultCount' => 10,
            'locationBias' => array('circle' => array(
                'center' => array('latitude' => (float) $lat, 'longitude' => (float) $lng),
                'radius' => (float) $radius,
            )),
        );
        $raw = $this->post_json('https://places.googleapis.com/v1/places:searchText', $body, array(
            'X-Goog-Api-Key: ' . $key,
            'X-Goog-FieldMask: places.displayName,places.location,places.formattedAddress',
        ));
        $decoded = json_decode((string) $raw, TRUE);
        $out = array();
        foreach (($decoded['places'] ?? array()) as $place) {
            $loc = $place['location'] ?? NULL;
            if (!is_array($loc) || !isset($loc['latitude'], $loc['longitude'])) continue;
            $out[] = array(
                'name' => $place['displayName']['text'] ?? '',
                'lat' => $loc['latitude'], 'lng' => $loc['longitude'],
                'city' => '', 'source' => 'Google Places',
            );
        }
        return $out;
    }

    private function foursquare_lookup($name, $lat, $lng, $radius, $key)
    {
        $url = 'https://api.foursquare.com/v3/places/search?limit=10'
            . '&query=' . rawurlencode($name)
            . '&ll=' . rawurlencode($lat . ',' . $lng)
            . '&radius=' . (int) min(100000, max(1, $radius));
        $raw = $this->get_with_headers($url, array('Authorization: ' . $key, 'Accept: application/json'));
        $decoded = json_decode((string) $raw, TRUE);
        $out = array();
        foreach (($decoded['results'] ?? array()) as $place) {
            $geo = $place['geocodes']['main'] ?? NULL;
            if (!is_array($geo) || !isset($geo['latitude'], $geo['longitude'])) continue;
            $out[] = array(
                'name' => $place['name'] ?? '',
                'lat' => $geo['latitude'], 'lng' => $geo['longitude'],
                'city' => $place['location']['locality'] ?? '', 'source' => 'Foursquare',
            );
        }
        return $out;
    }

    private function fetch_json($url)
    {
        $raw = $this->get_with_headers($url, array('Accept: application/json'));
        $decoded = json_decode((string) $raw, TRUE);
        return is_array($decoded) ? $decoded : array();
    }

    private function get_with_headers($url, array $headers)
    {
        $handle = curl_init($url);
        curl_setopt_array($handle, array(
            CURLOPT_RETURNTRANSFER => TRUE,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_HTTPHEADER => array_merge($headers, array('User-Agent: Sekitarin/1.0')),
        ));
        $raw = curl_exec($handle);
        curl_close($handle);
        return $raw === FALSE ? '' : $raw;
    }

    private function post_json($url, array $body, array $headers)
    {
        $handle = curl_init($url);
        curl_setopt_array($handle, array(
            CURLOPT_POST => TRUE,
            CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => array_merge(array('Content-Type: application/json'), $headers),
            CURLOPT_RETURNTRANSFER => TRUE,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_CONNECTTIMEOUT => 4,
        ));
        $raw = curl_exec($handle);
        curl_close($handle);
        return $raw === FALSE ? '' : $raw;
    }

    private function normalize_place_name($value)
    {
        $value = mb_strtolower(trim((string) $value));
        return preg_replace('/[^a-z0-9]+/u', '', $value);
    }

    private function haversine_m($lat1, $lng1, $lat2, $lng2)
    {
        $r = 6371000.0;
        $d_lat = deg2rad($lat2 - $lat1);
        $d_lng = deg2rad($lng2 - $lng1);
        $a = sin($d_lat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($d_lng / 2) ** 2;
        return 2 * $r * asin(min(1, sqrt($a)));
    }

    /**
     * Review driver/business verification: STNK, vehicle photo with plate,
     * selfie with the vehicle, and the user's verified face reference.
     */
    public function review_business_verification(array $account, array $owner)
    {
        $config = $this->enabled_config();
        if (!is_array($config)) {
            return array('status' => 'skipped', 'reason' => 'not_configured');
        }
        $api_key = $this->decrypt_secret($config['api_key_enc']);
        if ($api_key === NULL || $api_key === '') {
            return array('status' => 'error', 'reason' => 'api_key_unreadable');
        }
        $stnk = $this->media_image((int) ($account['stnk_media_id'] ?? 0));
        $vehicle = $this->media_image((int) ($account['vehicle_photo_media_id'] ?? 0));
        $selfie = $this->media_image((int) ($account['vehicle_selfie_media_id'] ?? 0));
        $referenceId = (int) $this->db->select('selfie_media_id')
            ->where('user_id', (int) $owner['user_id'])
            ->where('status', 'approved')
            ->order_by('verification_id', 'DESC')->limit(1)
            ->get('sek_verification')->row()->selfie_media_id ?? 0;
        if ($referenceId <= 0) {
            $personal = $this->db->select('avatar_media_id')->where('user_id', (int) $owner['user_id'])
                ->where('type_code', 'personal')->limit(1)->get('sek_account')->row_array();
            $referenceId = (int) ($personal['avatar_media_id'] ?? 0);
        }
        $reference = $this->media_image($referenceId);
        if ($stnk === NULL || $vehicle === NULL || $selfie === NULL) {
            return array('status' => 'error', 'reason' => 'media_unavailable', 'model' => $config['model']);
        }
        $plate = (string) ($account['vehicle_plate'] ?? '');
        $prompt = "Periksa verifikasi bisnis driver berikut.\n"
            . "Gambar 1: foto STNK. Gambar 2: foto kendaraan dengan plat nomor terlihat. "
            . "Gambar 3: selfie pemilik bersama kendaraan. "
            . ($reference !== NULL ? "Gambar 4: referensi wajah dari verifikasi identitas pengguna. " : '')
            . "\nPlat nomor yang didaftarkan: " . $plate . "\n"
            . "Nama pemilik: " . (string) ($owner['display_name'] ?? '') . "\n"
            . "Tugas: pastikan STNK milik pengguna, plat pada STNK/foto kendaraan cocok dengan plat yang didaftarkan, "
            . "dan wajah pada selfie cocok dengan referensi wajah. "
            . "Jika salah satu foto tidak tersedia, tidak terlihat, buram, bukan dokumen yang diminta, "
            . "atau plat nomor tidak terbaca, maka verified=false dengan confidence minimal 0.85 dan manual_review=false "
            . "(pengguna harus mengunggah ulang). Gunakan manual_review=true HANYA bila semua foto jelas "
            . "tetapi masih ada keraguan kecil yang perlu dilihat admin. "
            . "Balas HANYA JSON: {\"verified\":true|false,\"confidence\":0.0-1.0,"
            . "\"manual_review\":true|false,\"reason\":\"singkat\"}";
        $content = array(array('type' => 'text', 'text' => $prompt),
            array('type' => 'image_url', 'image_url' => array('url' => $stnk)),
            array('type' => 'image_url', 'image_url' => array('url' => $vehicle)),
            array('type' => 'image_url', 'image_url' => array('url' => $selfie)));
        if ($reference !== NULL) {
            $content[] = array('type' => 'image_url', 'image_url' => array('url' => $reference));
        }
        $messages = array(
            array('role' => 'system', 'content' => 'Anda pemeriksa verifikasi bisnis yang ketat dan objektif.'),
            array('role' => 'user', 'content' => $content),
        );
        $response = $this->request($config, $api_key, $messages, 60);
        if (!$response['ok']) {
            return array('status' => 'error', 'reason' => $response['error'], 'model' => $config['model']);
        }
        $decision = $this->decode_decision($response['content']);
        if ($decision === NULL) {
            return array('status' => 'error', 'reason' => 'invalid_response', 'model' => $config['model']);
        }
        $confidence = isset($decision['confidence']) ? (float) $decision['confidence'] : 0.0;
        $verified = !empty($decision['verified']);
        $manual = !empty($decision['manual_review']);
        $reason = trim((string) ($decision['reason'] ?? ''));
        if ($reason === '') {
            $reason = $verified ? 'Dokumen dan wajah cocok.' : 'Dokumen atau wajah tidak cocok.';
        }
        // A clear mismatch/unreadable document is rejected immediately, even
        // when the model also sets manual_review: the user can resubmit right
        // away (no cooldown, no account block). Manual review is only for
        // genuinely ambiguous cases.
        if (!$verified && $confidence >= 0.75) {
            return array('status' => 'rejected', 'score' => $confidence, 'reason' => $reason, 'model' => $config['model']);
        }
        if ($manual) {
            return array('status' => 'manual', 'score' => $confidence, 'reason' => $reason, 'model' => $config['model']);
        }
        if ($verified && $confidence >= self::MIN_CONFIDENCE) {
            return array('status' => 'approved', 'score' => $confidence, 'reason' => $reason, 'model' => $config['model']);
        }
        return array('status' => 'manual', 'score' => $confidence, 'reason' => $reason, 'model' => $config['model']);
    }

    /** Extract product fields from a photo using the configured vision model. */
    public function extract_product_from_media($media_id)
    {
        $config = $this->enabled_config();
        if (!is_array($config)) {
            return array('status' => 'error', 'reason' => 'not_configured');
        }
        $api_key = $this->decrypt_secret($config['api_key_enc']);
        if ($api_key === NULL || $api_key === '') {
            return array('status' => 'error', 'reason' => 'api_key_unreadable');
        }
        $image = $this->media_image((int) $media_id);
        if ($image === NULL) {
            return array('status' => 'error', 'reason' => 'media_unavailable');
        }
        $prompt = "Ekstrak data produk dari foto berikut. "
            . "Balas HANYA JSON: {\"name\":\"nama produk singkat\",\"price\":angka,"
            . "\"description\":\"deskripsi singkat maks 120 karakter\",\"category\":\"kategori singkat\","
            . "\"kind\":\"product\"|\"service\",\"unit\":\"pcs\",\"discount_price\":angka|null}. "
            . "Jika harga tidak terlihat gunakan 0. Jangan menambahkan teks lain.";
        $messages = array(
            array('role' => 'system', 'content' => 'Anda asisten katalog produk.'),
            array('role' => 'user', 'content' => array(
                array('type' => 'text', 'text' => $prompt),
                array('type' => 'image_url', 'image_url' => array('url' => $image)),
            )),
        );
        $response = $this->request($config, $api_key, $messages, 60);
        if (!$response['ok']) {
            return array('status' => 'error', 'reason' => $response['error']);
        }
        $data = $this->decode_json($response['content']);
        if (!is_array($data) || empty($data['name'])) {
            return array('status' => 'error', 'reason' => 'invalid_response');
        }
        $price = isset($data['price']) ? (float) $data['price'] : 0.0;
        $discount = isset($data['discount_price']) && $data['discount_price'] !== NULL
            ? (float) $data['discount_price'] : NULL;
        return array(
            'status' => 'ok',
            'item' => array(
                'name' => mb_substr(trim((string) $data['name']), 0, 120),
                'price' => max(0.0, round($price, 2)),
                'discount_price' => ($discount !== NULL && $discount > 0 && $discount < $price)
                    ? round($discount, 2) : NULL,
                'description' => isset($data['description'])
                    ? mb_substr(trim((string) $data['description']), 0, 500) : NULL,
                'category' => isset($data['category']) && trim((string) $data['category']) !== ''
                    ? mb_substr(trim((string) $data['category']), 0, 60) : NULL,
                'kind' => isset($data['kind']) && (string) $data['kind'] === 'service' ? 'service' : 'product',
                'unit' => isset($data['unit']) && trim((string) $data['unit']) !== ''
                    ? mb_substr(trim((string) $data['unit']), 0, 20) : 'pcs',
            ),
        );
    }

    /** Translate arbitrary text using the configured chat model. */
    public function translate_text($text, $target_language)
    {
        $config = $this->enabled_config();
        if (!is_array($config)) {
            return array('status' => 'error', 'reason' => 'not_configured');
        }
        $api_key = $this->decrypt_secret($config['api_key_enc']);
        if ($api_key === NULL || $api_key === '') {
            return array('status' => 'error', 'reason' => 'api_key_unreadable');
        }
        $text = trim((string) $text);
        if ($text === '') return array('status' => 'error', 'reason' => 'empty');
        $target = preg_replace('/[^A-Za-z-]/', '', (string) $target_language);
        if ($target === '') $target = 'en';
        $prompt = "Terjemahkan teks berikut ke bahasa dengan kode ISO '$target'. "
            . "Pertahankan nada, emoji, dan format baris. Balas HANYA dengan hasil terjemahan tanpa penjelasan.\n\n" . $text;
        $messages = array(
            array('role' => 'system', 'content' => 'Anda penerjemah yang akurat dan alami.'),
            array('role' => 'user', 'content' => $prompt),
        );
        $response = $this->request($config, $api_key, $messages, 45);
        if (!$response['ok']) {
            return array('status' => 'error', 'reason' => $response['error']);
        }
        $translation = trim((string) $response['content']);
        if ($translation === '') {
            return array('status' => 'error', 'reason' => 'empty_response');
        }
        return array('status' => 'ok', 'translation' => mb_substr($translation, 0, 4000));
    }

    private function media_image($media_id)
    {
        if ((int) $media_id <= 0) {
            return NULL;
        }
        $media = $this->db->where('media_id', (int) $media_id)->limit(1)->get('sek_media')->row_array();
        if (!is_array($media) || (string) $media['status'] !== 'ready') {
            return NULL;
        }
        return $this->image_part($media['path'], $media['mime']);
    }

    /** Quick provider check used by the CMS "Test connection" button. */
    public function test($config, $api_key)
    {
        if (!is_array($config) || trim((string) $config['api_url']) === ''
            || trim((string) $config['model']) === '' || (string) $api_key === '') {
            return array('ok' => FALSE, 'message' => 'Konfigurasi belum lengkap.');
        }
        $messages = array(
            array('role' => 'system', 'content' => 'Balas hanya dengan JSON {"ok":true}.'),
            array('role' => 'user', 'content' => 'ping'),
        );
        $response = $this->request($config, (string) $api_key, $messages, 20);
        if (!$response['ok']) {
            return array('ok' => FALSE, 'message' => $response['error']);
        }
        return array('ok' => TRUE, 'message' => 'Koneksi berhasil (' . (int) $response['status'] . ').');
    }

    private function image_part($path, $mime)
    {
        if ((string) $path === '') {
            return NULL;
        }
        $absolute = FCPATH . ltrim((string) $path, '/');
        if (!is_file($absolute)) {
            return NULL;
        }
        $size = (int) filesize($absolute);
        if ($size <= 0 || $size > self::MAX_IMAGE_BYTES) {
            return NULL;
        }
        $mime = strpos((string) $mime, 'image/') === 0 ? (string) $mime : 'image/jpeg';
        return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($absolute));
    }

    private function endpoint($url)
    {
        $url = rtrim(trim((string) $url), '/');
        if (substr($url, -17) === '/chat/completions') {
            return $url;
        }
        return $url . '/chat/completions';
    }

    private function request($config, $api_key, array $messages, $timeout)
    {
        $endpoint = $this->endpoint($config['api_url']);
        if (!preg_match('#^https?://#i', $endpoint)) {
            return array('ok' => FALSE, 'status' => 0, 'content' => '', 'error' => 'URL API tidak valid.');
        }
        $body = array(
            'model' => (string) $config['model'],
            'temperature' => 0,
            'max_tokens' => 4000,
            'messages' => $messages,
        );
        $provider = isset($config['provider']) ? (string) $config['provider'] : '';
        if (in_array($provider, array('opencode', 'opencode_go'), TRUE)
            && stripos((string) $config['model'], 'deepseek') !== FALSE) {
            // OpenCode's DeepSeek reasoning can consume the whole budget and
            // leave the visible JSON empty; low effort keeps room for content.
            $body['reasoning_effort'] = 'low';
        }
        $result = array('ok' => FALSE, 'status' => 0, 'raw' => '', 'error' => '');
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $result = $this->execute_request($endpoint, $api_key, $body, $timeout, $provider);
            if ($result['ok']) {
                break;
            }
            $error = strtolower((string) $result['error']);
            if ($result['status'] === 400 && strpos($error, 'max_completion_tokens') !== FALSE
                && array_key_exists('max_tokens', $body)) {
                unset($body['max_tokens']);
                $body['max_completion_tokens'] = 4000;
                continue;
            }
            if ($result['status'] === 400 && strpos($error, 'temperature') !== FALSE
                && array_key_exists('temperature', $body)) {
                unset($body['temperature']);
                continue;
            }
            break;
        }
        if (!$result['ok']) {
            return array('ok' => FALSE, 'status' => $result['status'], 'content' => '', 'error' => $result['error']);
        }
        $decoded = json_decode((string) $result['raw'], TRUE);
        $content = '';
        $reasoning = '';
        if (is_array($decoded) && isset($decoded['choices'][0]['message'])) {
            $message = $decoded['choices'][0]['message'];
            if (isset($message['content'])) {
                $content = $message['content'];
                if (is_array($content)) {
                    $texts = array();
                    foreach ($content as $part) {
                        if (is_array($part) && isset($part['text'])) {
                            $texts[] = (string) $part['text'];
                        }
                    }
                    $content = implode("\n", $texts);
                }
            }
            if (isset($message['reasoning_content'])) {
                $reasoning = (string) $message['reasoning_content'];
            }
        }
        if (trim((string) $content) === '' && $reasoning !== '') {
            // Reasoning models (e.g. DeepSeek on OpenCode Go) may leave the
            // visible content empty while the JSON decision is in reasoning.
            $content = $reasoning;
        }
        if (trim((string) $content) === '') {
            return array('ok' => FALSE, 'status' => $result['status'], 'content' => '', 'error' => 'Respons AI kosong.');
        }
        return array('ok' => TRUE, 'status' => $result['status'], 'content' => (string) $content, 'error' => '');
    }

    private function execute_request($endpoint, $api_key, array $body, $timeout, $provider)
    {
        $handle = curl_init($endpoint);
        curl_setopt_array($handle, array(
            CURLOPT_POST => TRUE,
            CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => array_merge(array(
                'Content-Type: application/json',
                'Authorization: Bearer ' . $api_key,
            ), $this->provider_headers($provider)),
            CURLOPT_RETURNTRANSFER => TRUE,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => max(5, (int) $timeout),
            CURLOPT_SSL_VERIFYPEER => TRUE,
        ));
        $raw = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($handle);
        curl_close($handle);
        if ($raw === FALSE) {
            return array('ok' => FALSE, 'status' => $status, 'raw' => '', 'error' => 'Koneksi gagal: ' . $curl_error);
        }
        $decoded = json_decode((string) $raw, TRUE);
        if ($status < 200 || $status >= 300) {
            $message = 'HTTP ' . $status;
            if (is_array($decoded) && isset($decoded['error'])) {
                $err = $decoded['error'];
                $message .= ': ' . (is_array($err) ? (string) ($err['message'] ?? '') : (string) $err);
            }
            return array('ok' => FALSE, 'status' => $status, 'raw' => '', 'error' => mb_substr($message, 0, 250));
        }
        return array('ok' => TRUE, 'status' => $status, 'raw' => (string) $raw, 'error' => '');
    }

    private function decode_decision($content)
    {
        $text = trim((string) $content);
        $text = preg_replace('/^```(?:json)?/i', '', $text);
        $text = preg_replace('/```$/', '', $text);
        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if ($start === FALSE || $end === FALSE || $end <= $start) {
            return NULL;
        }
        $decoded = json_decode(substr($text, $start, $end - $start + 1), TRUE);
        if (!is_array($decoded) || !array_key_exists('verified', $decoded)) {
            return NULL;
        }
        return $decoded;
    }
}
