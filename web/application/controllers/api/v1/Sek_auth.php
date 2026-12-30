<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Registration, login, token rotation, and email/password recovery. */
class Sek_auth extends Sek_api_base
{
    public function register()
    {
        if (!$this->require_method('POST')) {
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }

        $errors = $this->api_validation->check($body, array(
            'email' => 'required|email|max:190',
            'password' => 'required|min:8|max:200',
            'display_name' => 'required|min:1|max:80',
        ));
        $username = $this->sek_account_model->normalize_handle(
            isset($body['username']) ? (string) $body['username'] : ''
        );
        if ($username !== '' && !$this->sek_account_model->valid_handle($username)) {
            $errors['username'] = 'Username 3–40 karakter: huruf kecil, angka, titik, atau garis bawah.';
        }
        $confirmation = isset($body['password_confirmation']) ? (string) $body['password_confirmation'] : NULL;
        if ($confirmation !== NULL && !hash_equals((string) $body['password'], $confirmation)) {
            $errors['password_confirmation'] = 'Konfirmasi password tidak sama.';
        }
        $device = isset($body['device']) && is_array($body['device']) ? $body['device'] : array();
        $device_uuid = isset($device['device_uuid']) ? trim((string) $device['device_uuid']) : '';
        $platform = isset($device['platform']) ? strtolower(trim((string) $device['platform'])) : '';
        if ($device_uuid === '' || strlen($device_uuid) > 64) {
            $errors['device.device_uuid'] = 'device_uuid wajib diisi (maks 64 karakter).';
        }
        if (!in_array($platform, array('ios', 'android', 'web', 'macos', 'windows', 'linux'), TRUE)) {
            $errors['device.platform'] = 'platform harus ios, android, web, macos, windows, atau linux.';
        }
        if ($errors) {
            $this->api_response->error('validation_error', 'Data registrasi tidak valid.', 422, $errors);
            return;
        }

        $email = strtolower(trim((string) $body['email']));
        if (!$this->api_auth->rate_limit('register|' . $email, 10, 3600, 900)) {
            $this->api_response->error('rate_limited', 'Terlalu banyak percobaan. Coba lagi nanti.', 429);
            return;
        }
        if ($this->sek_user_model->email_exists($email)) {
            $this->api_response->error('conflict', 'Email sudah terdaftar.', 409, array('email' => 'Email sudah terdaftar.'));
            return;
        }
        if ($username !== '' && $this->sek_account_model->handle_exists($username, 'personal')) {
            $this->api_response->error('conflict', 'Username sudah dipakai.', 409, array('username' => 'Username sudah dipakai.'));
            return;
        }

        $local = strstr($email, '@', TRUE);
        $handle = $username !== ''
            ? $username
            : $this->sek_account_model->suggest_handle($local !== FALSE ? $local : $email, 'personal');
        $created = $this->sek_user_model->create_with_personal_account(
            $email,
            Sek_user_model::hash_password((string) $body['password']),
            (string) $body['display_name'],
            $handle
        );
        if ($created === NULL) {
            $this->api_response->error('conflict', 'Registrasi gagal. Email atau handle mungkin sudah dipakai.', 409);
            return;
        }

        $ref_code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($body['referral_code'] ?? '')));
        if ($ref_code !== '') {
            $referrer = $this->db->where('referral_code', $ref_code)->limit(1)->get('sek_user')->row_array();
            if (is_array($referrer) && (int) $referrer['user_id'] !== (int) $created['user_id']) {
                $this->db->where('user_id', (int) $created['user_id'])->update('sek_user', array(
                    'referred_by_user_id' => (int) $referrer['user_id'],
                ));
                $this->db->insert('sek_referral', array(
                    'referrer_user_id' => (int) $referrer['user_id'],
                    'referred_user_id' => (int) $created['user_id'],
                    'code' => $ref_code,
                    'status' => 'pending',
                    'reward_amount' => 0,
                    'currency' => 'IDR',
                    'created_at' => gmdate('Y-m-d H:i:s'),
                ));
            }
        }
        $verify_token = $this->sek_user_model->create_token($created['user_id'], 'verify_email', 86400);
        $this->sek_mailer->send_token($email, 'verify_email', $verify_token, 86400);

        $tokens = $this->api_auth->issue_tokens(
            $created['user_id'],
            $device_uuid,
            $platform,
            isset($device['app_version']) ? (string) $device['app_version'] : NULL,
            isset($device['push_token']) ? (string) $device['push_token'] : NULL,
            $created['account_id']
        );

        $this->api_auth->revoke_all_for_user($created['user_id'], (int) $tokens['device_id']);
        $this->sync_locale((int) $created['user_id']);
        $payload = $this->session_payload($created['user_id'], $tokens);
        $payload = $this->login_payload($payload, $tokens);
        $payload['email_verified'] = FALSE;
        if ($this->dev_tokens_enabled()) {
            $payload['dev_verification_token'] = $verify_token;
        }
        $this->api_response->json($payload, 201);
    }

    public function login()
    {
        if (!$this->require_method('POST')) {
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $errors = $this->api_validation->check($body, array(
            'email' => 'required|email|max:190',
            'password' => 'required|min:1|max:200',
        ));
        $device = isset($body['device']) && is_array($body['device']) ? $body['device'] : array();
        $device_uuid = isset($device['device_uuid']) ? trim((string) $device['device_uuid']) : '';
        $platform = isset($device['platform']) ? strtolower(trim((string) $device['platform'])) : '';
        if ($device_uuid === '' || strlen($device_uuid) > 64) {
            $errors['device.device_uuid'] = 'device_uuid wajib diisi (maks 64 karakter).';
        }
        if (!in_array($platform, array('ios', 'android', 'web', 'macos', 'windows', 'linux'), TRUE)) {
            $errors['device.platform'] = 'platform harus ios, android, web, macos, windows, atau linux.';
        }
        if ($errors) {
            $this->api_response->error('validation_error', 'Data login tidak valid.', 422, $errors);
            return;
        }

        $email = strtolower(trim((string) $body['email']));
        if (!$this->api_auth->rate_limit('login|' . $email, 10, 900, 900)) {
            $this->api_response->error('rate_limited', 'Terlalu banyak percobaan login. Coba lagi nanti.', 429);
            return;
        }

        $user = $this->sek_user_model->find_by_email($email);
        if (!is_array($user) || !password_verify((string) $body['password'], (string) $user['password_hash'])) {
            $this->api_response->error('invalid_credentials', 'Email atau password salah.', 401);
            return;
        }
        if ((string) $user['status'] !== 'active') {
            $this->api_response->error('forbidden', 'Akun tidak aktif.', 403);
            return;
        }
        if (!empty($user['totp_enabled']) && trim((string) ($user['totp_secret'] ?? '')) !== '') {
            $totp = isset($body['totp']) ? trim((string) $body['totp']) : '';
            if ($totp === '') {
                $this->api_response->error('totp_required', 'Masukkan kode autentikator 2FA.', 401);
                return;
            }
            require_once APPPATH . 'libraries/Totp.php';
            $totp_ok = Totp::verify((string) $user['totp_secret'], $totp);
            if (!$totp_ok && preg_match('/^[A-Za-z0-9]{6,12}$/', $totp)) {
                $codes = json_decode((string) ($user['totp_backup_codes'] ?? '[]'), TRUE);
                $codes = is_array($codes) ? $codes : array();
                $remain = array();
                $used = FALSE;
                foreach ($codes as $hash) {
                    if (!$used && password_verify(strtoupper($totp), $hash)) {
                        $used = TRUE;
                        continue;
                    }
                    $remain[] = $hash;
                }
                if ($used) {
                    $this->db->where('user_id', (int) $user['user_id'])
                        ->update('sek_user', array('totp_backup_codes' => json_encode($remain)));
                    $totp_ok = TRUE;
                }
            }
            if (!$totp_ok) {
                $this->api_response->error('totp_invalid', 'Kode autentikator/backup salah.', 401);
                return;
            }
        }

        $this->sek_user_model->touch_login((int) $user['user_id']);
        $active = $this->sek_account_model->primary_account((int) $user['user_id']);
        $tokens = $this->api_auth->issue_tokens(
            (int) $user['user_id'],
            $device_uuid,
            $platform,
            isset($device['app_version']) ? (string) $device['app_version'] : NULL,
            isset($device['push_token']) ? (string) $device['push_token'] : NULL,
            $active
        );

        $this->api_auth->revoke_all_for_user((int) $user['user_id'], (int) $tokens['device_id']);
        $this->notify_revoked((int) $user['user_id'], (int) $tokens['device_id']);
        $this->sync_locale((int) $user['user_id']);
        $payload = $this->session_payload((int) $user['user_id'], $tokens);
        $payload = $this->login_payload($payload, $tokens);
        $payload['email_verified'] = !empty($user['email_verified_at']);
        $this->api_response->ok($payload);
    }

    /**
     * Password-less sign-in for an account already saved on this device.
     * Revokes every other device of the same user (one active device).
     */
    public function switch_account()
    {
        if (!$this->require_method('POST')) {
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $errors = $this->api_validation->check($body, array(
            'login_key' => 'required|max:200',
        ));
        if ($errors) {
            $this->api_response->error('validation_error', 'Data masuk tidak valid.', 422, $errors);
            return;
        }
        $device = isset($body['device']) && is_array($body['device']) ? $body['device'] : array();
        $device_uuid = isset($device['device_uuid']) ? trim((string) $device['device_uuid']) : '';
        if (!$this->api_auth->rate_limit('switch|' . (string) $body['login_key'], 20, 900, 300)) {
            $this->api_response->error('rate_limited', 'Terlalu banyak percobaan. Coba lagi nanti.', 429);
            return;
        }
        $tokens = $this->api_auth->switch_by_login_key(
            (string) $body['login_key'],
            $device_uuid !== '' ? $device_uuid : NULL
        );
        if ($tokens === NULL) {
            $this->api_response->error(
                'unauthenticated',
                'Akun tersimpan tidak dapat dipakai lagi. Masuk dengan password.',
                401
            );
            return;
        }
        $user_id = isset($tokens['user_id']) ? (int) $tokens['user_id'] : 0;
        $this->notify_revoked($user_id, (int) $tokens['device_id']);
        $payload = $this->session_payload($user_id, $tokens);
        $payload = $this->login_payload($payload, $tokens);
        $payload['email_verified'] = TRUE;
        $this->api_response->ok($payload);
    }

    /** Returns a login key for the current session (first launch/upgrade). */
    public function login_key()
    {
        if (!$this->require_method('POST')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $device = $this->api_auth->device();
        $key = $this->api_auth->ensure_login_key((int) $device['device_id']);
        $this->api_response->ok(array('login_key' => $key));
    }

    /** Removes a saved account from this device. */
    public function forget_device()
    {
        if (!$this->require_method('POST')) {
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $errors = $this->api_validation->check($body, array(
            'login_key' => 'required|max:200',
        ));
        if ($errors) {
            $this->api_response->error('validation_error', 'Data tidak valid.', 422, $errors);
            return;
        }
        $this->api_auth->forget_login_key((string) $body['login_key']);
        $this->api_response->ok(array('status' => 'forgotten'));
    }

    /**
     * Keeps the stored notification language in sync with the app language
     * sent through Accept-Language.
     */
    /** Create a short-lived QR login session for the web client. */
    public function qr_start()
    {
        if (!$this->require_method('POST')) {
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $ip = (string) $this->input->ip_address();
        if (!$this->api_auth->rate_limit('qr_start|' . $ip, 30, 900, 60)) {
            $this->api_response->error('rate_limited', 'Terlalu banyak permintaan QR. Coba lagi nanti.', 429);
            return;
        }
        $device = isset($body['device']) && is_array($body['device']) ? $body['device'] : array();
        $device_uuid = isset($device['device_uuid']) ? trim((string) $device['device_uuid']) : '';
        if ($device_uuid === '' || strlen($device_uuid) > 64) {
            $device_uuid = 'web-' . bin2hex(random_bytes(12));
        }
        $app_version = isset($device['app_version']) ? substr((string) $device['app_version'], 0, 32) : NULL;
        $platform = isset($device['platform']) ? strtolower(trim((string) $device['platform'])) : 'web';
        if (!in_array($platform, array('web', 'macos', 'windows', 'linux'), TRUE)) {
            $platform = 'web';
        }
        $qr_id = bin2hex(random_bytes(16));
        $claim = bin2hex(random_bytes(32));
        $approve = bin2hex(random_bytes(32));
        $now = gmdate('Y-m-d H:i:s');
        $expires = gmdate('Y-m-d H:i:s', time() + 120);
        $this->db->where('expires_at <', gmdate('Y-m-d H:i:s', time() - 86400))->delete('sek_qr_login');
        $this->db->insert('sek_qr_login', array(
            'qr_id' => $qr_id,
            'claim_hash' => hash('sha256', $claim),
            'approve_hash' => hash('sha256', $approve),
            'status' => 'pending',
            'device_uuid' => $device_uuid,
            'platform' => $platform,
            'app_version' => $app_version,
            'user_agent' => substr((string) $this->input->user_agent(), 0, 255),
            'ip_address' => substr($ip, 0, 64),
            'created_at' => $now,
            'expires_at' => $expires,
        ));
        $this->api_response->ok(array(
            'qr_id' => $qr_id,
            'claim_token' => $claim,
            'qr_data' => 'byderr://qr-login?id=' . $qr_id . '&token=' . $approve,
            'expires_in' => 120,
            'expires_at' => $this->utc($expires),
        ));
    }

    /** Web polls this endpoint until the phone approves; tokens are issued once. */
    public function qr_poll()
    {
        if (!$this->require_method('POST')) {
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $qr_id = isset($body['qr_id']) ? trim((string) $body['qr_id']) : '';
        $claim = isset($body['claim_token']) ? trim((string) $body['claim_token']) : '';
        if ($qr_id === '' || $claim === '') {
            $this->api_response->error('validation_error', 'qr_id dan claim_token wajib diisi.', 422);
            return;
        }
        $row = $this->db->where('qr_id', $qr_id)->limit(1)->get('sek_qr_login')->row_array();
        if (!is_array($row) || !hash_equals((string) $row['claim_hash'], hash('sha256', $claim))) {
            $this->api_response->error('not_found', 'Sesi QR tidak ditemukan.', 404);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $status = (string) $row['status'];
        if ($status === 'pending' && (string) $row['expires_at'] < $now) {
            $this->db->where('qr_id', $qr_id)->update('sek_qr_login', array('status' => 'expired'));
            $status = 'expired';
        }
        if ($status !== 'approved') {
            $this->api_response->ok(array('status' => $status, 'expires_at' => $this->utc($row['expires_at'])));
            return;
        }
        if (!empty($row['consumed_at'])) {
            $this->api_response->error('conflict', 'Sesi QR sudah dipakai.', 409);
            return;
        }
        $user_id = (int) $row['user_id'];
        $user = $this->sek_user_model->find($user_id);
        if (!is_array($user) || (string) $user['status'] !== 'active') {
            $this->api_response->error('forbidden', 'Akun tidak aktif.', 403);
            return;
        }
        $claimed = $this->db->where('qr_id', $qr_id)
            ->where('consumed_at IS NULL', NULL, FALSE)
            ->update('sek_qr_login', array('status' => 'consumed', 'consumed_at' => $now));
        if (!$claimed) {
            $this->api_response->error('conflict', 'Sesi QR sudah dipakai.', 409);
            return;
        }
        $tokens = $this->api_auth->issue_tokens(
            $user_id,
            (string) $row['device_uuid'],
            (string) $row['platform'],
            $row['app_version'] !== NULL ? (string) $row['app_version'] : NULL,
            NULL,
            $row['active_account_id'] !== NULL ? (int) $row['active_account_id'] : NULL
        );
        $this->sek_user_model->touch_login($user_id);
        $this->sync_locale($user_id);
        $payload = $this->session_payload($user_id, $tokens);
        $payload = $this->login_payload($payload, $tokens);
        $payload['email_verified'] = !empty($user['email_verified_at']);
        $payload['status'] = 'approved';
        $this->api_response->ok($payload);
    }

    /** Phone (already signed in) approves a QR login from the web. */
    public function qr_approve()
    {
        if (!$this->require_method('POST')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $qr_id = isset($body['qr_id']) ? trim((string) $body['qr_id']) : '';
        $token = isset($body['token']) ? trim((string) $body['token']) : '';
        if ($qr_id === '' || $token === '') {
            $this->api_response->error('validation_error', 'qr_id dan token wajib diisi.', 422);
            return;
        }
        $row = $this->db->where('qr_id', $qr_id)->limit(1)->get('sek_qr_login')->row_array();
        if (!is_array($row) || !hash_equals((string) $row['approve_hash'], hash('sha256', $token))) {
            $this->api_response->error('not_found', 'QR tidak valid.', 404);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        if ((string) $row['status'] !== 'pending' || (string) $row['expires_at'] < $now) {
            if ((string) $row['status'] === 'pending') {
                $this->db->where('qr_id', $qr_id)->update('sek_qr_login', array('status' => 'expired'));
            }
            $this->api_response->error('conflict', 'QR sudah kedaluwarsa atau dipakai.', 409);
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        $account_id = NULL;
        if (isset($body['account_id']) && is_numeric($body['account_id'])) {
            $candidate = (int) $body['account_id'];
            if ($this->sek_account_model->member_role($candidate, $user_id) !== NULL) {
                $account_id = $candidate;
            }
        }
        if ($account_id === NULL) {
            $account_id = $this->active_account_id();
        }
        $updated = $this->db->where('qr_id', $qr_id)
            ->where('status', 'pending')
            ->update('sek_qr_login', array(
                'status' => 'approved',
                'user_id' => $user_id,
                'active_account_id' => $account_id,
                'approved_at' => $now,
            ));
        if (!$updated) {
            $this->api_response->error('conflict', 'QR sudah diproses.', 409);
            return;
        }
        $this->api_response->ok(array('status' => 'approved'));
    }

    /** Phone rejects a QR login request. */
    public function qr_deny()
    {
        if (!$this->require_method('POST')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $qr_id = isset($body['qr_id']) ? trim((string) $body['qr_id']) : '';
        $token = isset($body['token']) ? trim((string) $body['token']) : '';
        $row = $this->db->where('qr_id', $qr_id)->limit(1)->get('sek_qr_login')->row_array();
        if (!is_array($row) || !hash_equals((string) $row['approve_hash'], hash('sha256', $token))) {
            $this->api_response->error('not_found', 'QR tidak valid.', 404);
            return;
        }
        if ((string) $row['status'] === 'pending') {
            $this->db->where('qr_id', $qr_id)->update('sek_qr_login', array('status' => 'denied'));
        }
        $this->api_response->ok(array('status' => 'denied'));
    }

    private function sync_locale($user_id)
    {
        $this->load->library('sek_i18n');
        $locale = $this->sek_i18n->from_header();
        if ($this->sek_i18n->user_locale((int) $user_id) !== $locale) {
            $this->sek_i18n->set_user_locale((int) $user_id, $locale);
        }
    }

    private function login_payload($payload, $tokens)
    {
        $payload['device_id'] = (int) $tokens['device_id'];
        $payload['login_key'] = isset($tokens['login_key']) && $tokens['login_key'] !== NULL
            ? (string) $tokens['login_key'] : NULL;
        return $payload;
    }

    private function notify_revoked($user_id, $device_id)
    {
        if ((int) $user_id <= 0) {
            return;
        }
        try {
            $this->load->library('sek_realtime');
            $this->sek_realtime->publish_user((int) $user_id, 'auth.revoked', array(
                'device_id' => (int) $device_id,
            ));
        } catch (Exception $error) {
            // Realtime is best effort.
        }
    }

    public function refresh()
    {
        if (!$this->require_method('POST')) {
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $errors = $this->api_validation->check($body, array(
            'refresh_token' => 'required|max:200',
            'device_uuid' => 'required|max:64',
        ));
        if ($errors) {
            $this->api_response->error('validation_error', 'Data refresh tidak valid.', 422, $errors);
            return;
        }
        if (!$this->api_auth->rate_limit('refresh|' . (string) $body['device_uuid'], 60, 3600, 300)) {
            $this->api_response->error('rate_limited', 'Terlalu banyak refresh token.', 429);
            return;
        }

        $tokens = $this->api_auth->rotate((string) $body['refresh_token'], (string) $body['device_uuid']);
        if ($tokens === NULL) {
            $this->api_response->error('unauthenticated', 'Refresh token tidak valid atau sudah berakhir.', 401);
            return;
        }
        $this->api_response->ok($this->token_payload($tokens));
    }

    public function logout()
    {
        if (!$this->require_method('POST')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $device = $this->api_auth->device();
        $this->api_auth->revoke_device((int) $device['device_id'], $this->api_auth->user_id());
        $this->api_response->ok(array('status' => 'logged_out'));
    }

    public function verify_email()
    {
        if (!$this->require_method('POST')) {
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $errors = $this->api_validation->check($body, array('token' => 'required|max:200'));
        if ($errors) {
            $this->api_response->error('validation_error', 'Token wajib diisi.', 422, $errors);
            return;
        }
        $user_id = $this->sek_user_model->consume_token('verify_email', (string) $body['token']);
        if ($user_id === NULL) {
            $this->api_response->error('invalid_token', 'Token verifikasi tidak valid atau sudah berakhir.', 422);
            return;
        }
        $this->sek_user_model->mark_email_verified($user_id);
        $this->api_response->ok(array('status' => 'verified', 'email_verified' => TRUE));
    }

    public function resend_verification()
    {
        if (!$this->require_method('POST')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $user = $this->sek_user_model->find($this->api_auth->user_id());
        if (!empty($user['email_verified_at'])) {
            $this->api_response->ok(array('status' => 'already_verified', 'email_verified' => TRUE));
            return;
        }
        if (!$this->api_auth->rate_limit('resend|' . $user['user_id'], 3, 3600, 1800)) {
            $this->api_response->error('rate_limited', 'Terlalu banyak permintaan. Coba lagi nanti.', 429);
            return;
        }
        $token = $this->sek_user_model->create_token((int) $user['user_id'], 'verify_email', 86400);
        $this->sek_mailer->send_token($user['email'], 'verify_email', $token, 86400);
        $payload = array('status' => 'sent');
        if ($this->dev_tokens_enabled()) {
            $payload['dev_verification_token'] = $token;
        }
        $this->api_response->json($payload, 202);
    }

    public function forgot_password()
    {
        if (!$this->require_method('POST')) {
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $errors = $this->api_validation->check($body, array('email' => 'required|email|max:190'));
        if ($errors) {
            $this->api_response->error('validation_error', 'Email tidak valid.', 422, $errors);
            return;
        }
        $email = strtolower(trim((string) $body['email']));
        if (!$this->api_auth->rate_limit('forgot|' . $email, 5, 3600, 1800)) {
            $this->api_response->error('rate_limited', 'Terlalu banyak permintaan. Coba lagi nanti.', 429);
            return;
        }

        $payload = array('status' => 'accepted');
        $user = $this->sek_user_model->find_by_email($email);
        if (is_array($user) && (string) $user['status'] === 'active') {
            $token = $this->sek_user_model->create_token((int) $user['user_id'], 'reset_password', 3600);
            $this->sek_mailer->send_token($email, 'reset_password', $token, 3600);
            if ($this->dev_tokens_enabled()) {
                $payload['dev_reset_token'] = $token;
            }
        }
        $this->api_response->json($payload, 202);
    }

    public function reset_password()
    {
        if (!$this->require_method('POST')) {
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $errors = $this->api_validation->check($body, array(
            'token' => 'required|max:200',
            'password' => 'required|min:8|max:200',
        ));
        if ($errors) {
            $this->api_response->error('validation_error', 'Data reset password tidak valid.', 422, $errors);
            return;
        }
        $user_id = $this->sek_user_model->consume_token('reset_password', (string) $body['token']);
        if ($user_id === NULL) {
            $this->api_response->error('invalid_token', 'Token reset tidak valid atau sudah berakhir.', 422);
            return;
        }
        $this->sek_user_model->set_password($user_id, Sek_user_model::hash_password((string) $body['password']));
        $this->api_auth->revoke_all_for_user($user_id);
        $this->api_response->ok(array('status' => 'password_reset'));
    }

    private function session_payload($user_id, $tokens)
    {
        $user = $this->sek_user_model->find((int) $user_id);
        $accounts = array();
        foreach ($this->sek_account_model->list_for_user((int) $user_id) as $account) {
            $accounts[] = $this->account_payload($account, TRUE);
        }
        return array_merge($this->token_payload($tokens), array(
            'token_type' => 'Bearer',
            'user' => $this->user_payload($user),
            'accounts' => $accounts,
            'active_account_id' => $tokens['active_account_id'] !== NULL ? (int) $tokens['active_account_id'] : NULL,
        ));
    }

    private function dev_tokens_enabled()
    {
        return ENVIRONMENT !== 'production';
    }
}
