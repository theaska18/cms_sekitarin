<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Sensitive-action email verification codes. */
class Sek_security extends Sek_api_base
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('sek_security_model');
    }

    /** POST /me/security/otp — email a 6-digit code for a sensitive action. */
    public function request_otp()
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $purpose = $this->sek_security_model->clean_purpose($body['purpose'] ?? '');
        $user = $this->sek_user_model->find($this->api_auth->user_id());
        if (!is_array($user) || empty($user['email'])) {
            $this->api_response->error('not_found', 'Akun tidak ditemukan.', 404);
            return;
        }
        if (empty($user['email_verified_at'])) {
            $this->api_response->error('email_unverified', 'Verifikasi email Anda terlebih dahulu.', 403);
            return;
        }
        if (!$this->sek_security_model->table_ready()) {
            $this->api_response->error('unavailable', 'Fitur verifikasi belum tersedia.', 503);
            return;
        }
        $code = $this->sek_security_model->create_otp((int) $user['user_id'], $purpose);
        if ($code === FALSE) {
            $this->api_response->error('rate_limited', 'Terlalu banyak permintaan kode. Coba lagi beberapa menit lagi.', 429);
            return;
        }
        $this->sek_mailer->send_otp((string) $user['email'], $purpose, $code, 600);
        $this->api_response->ok(array(
            'status' => 'sent',
            'purpose' => $purpose,
            'expires_in' => 600,
            'masked_email' => $this->mask_email((string) $user['email']),
        ));
    }

    /** GET /me/security/totp — current 2FA status. */
    public function totp_status()
    {
        if (!$this->require_method('GET') || !$this->require_auth()) return;
        $user = $this->sek_user_model->find((int) $this->api_auth->user_id());
        $codes = $this->backup_codes($user);
        $this->api_response->ok(array(
            'enabled' => !empty($user['totp_enabled']) && trim((string) ($user['totp_secret'] ?? '')) !== '',
            'pending' => trim((string) ($user['totp_secret'] ?? '')) !== '' && empty($user['totp_enabled']),
            'backup_remaining' => count($codes),
        ));
    }

    /** POST /me/security/totp/setup — generate a secret (not active until confirmed). */
    public function totp_setup()
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $user = $this->sek_user_model->find((int) $this->api_auth->user_id());
        if (!is_array($user)) {
            $this->api_response->error('not_found', 'Akun tidak ditemukan.', 404);
            return;
        }
        if (!empty($user['totp_enabled'])) {
            $this->api_response->error('conflict', '2FA sudah aktif.', 409);
            return;
        }
        require_once APPPATH . 'libraries/Totp.php';
        $secret = Totp::generate_secret();
        $this->db->where('user_id', (int) $user['user_id'])->update('sek_user', array(
            'totp_secret' => $secret,
            'totp_enabled' => 0,
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ));
        $label = 'ByDerr:' . (string) $user['email'];
        $this->api_response->ok(array(
            'secret' => $secret,
            'otpauth_uri' => Totp::uri($secret, $label, 'ByDerr'),
        ));
    }

    /** POST /me/security/totp/confirm — verify code and enable with backup codes. */
    public function totp_confirm()
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $body = $this->body();
        if ($body === NULL) return;
        $code = trim((string) ($body['code'] ?? ''));
        $user = $this->sek_user_model->find((int) $this->api_auth->user_id());
        $secret = trim((string) ($user['totp_secret'] ?? ''));
        if ($secret === '') {
            $this->api_response->error('unprocessable', 'Mulai pengaturan 2FA terlebih dahulu.', 422);
            return;
        }
        require_once APPPATH . 'libraries/Totp.php';
        if (!Totp::verify($secret, $code)) {
            $this->api_response->error('validation_error', 'Kode autentikator salah.', 422);
            return;
        }
        $plain = array();
        $hashes = array();
        for ($i = 0; $i < 8; $i++) {
            $c = strtoupper(substr(bin2hex(random_bytes(5)), 0, 8));
            $plain[] = $c;
            $hashes[] = password_hash($c, PASSWORD_DEFAULT);
        }
        $this->db->where('user_id', (int) $user['user_id'])->update('sek_user', array(
            'totp_enabled' => 1,
            'totp_backup_codes' => json_encode($hashes),
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ));
        $this->api_response->ok(array('enabled' => TRUE, 'backup_codes' => $plain));
    }

    /** POST /me/security/totp/disable — verify TOTP or backup code, then turn off. */
    public function totp_disable()
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $body = $this->body();
        if ($body === NULL) return;
        $user = $this->sek_user_model->find((int) $this->api_auth->user_id());
        if (empty($user['totp_enabled'])) {
            $this->api_response->ok(array('enabled' => FALSE));
            return;
        }
        $secret = (string) $user['totp_secret'];
        $code = trim((string) ($body['code'] ?? ''));
        require_once APPPATH . 'libraries/Totp.php';
        $ok = Totp::verify($secret, $code);
        if (!$ok) {
            $codes = $this->backup_codes($user);
            $remain = array();
            foreach ($codes as $hash) {
                if (!$ok && password_verify(strtoupper($code), $hash)) {
                    $ok = TRUE;
                    continue;
                }
                $remain[] = $hash;
            }
            if ($ok && count($remain) !== count($codes)) {
                $this->db->where('user_id', (int) $user['user_id'])
                    ->update('sek_user', array('totp_backup_codes' => json_encode($remain)));
            }
        }
        if (!$ok) {
            $this->api_response->error('validation_error', 'Kode autentikator/backup salah.', 422);
            return;
        }
        $this->db->where('user_id', (int) $user['user_id'])->update('sek_user', array(
            'totp_enabled' => 0,
            'totp_secret' => NULL,
            'totp_backup_codes' => NULL,
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ));
        $this->api_response->ok(array('enabled' => FALSE));
    }

    private function backup_codes($user)
    {
        $raw = isset($user['totp_backup_codes']) ? (string) $user['totp_backup_codes'] : '';
        $codes = json_decode($raw, TRUE);
        return is_array($codes) ? $codes : array();
    }

    private function mask_email($email)
    {
        $parts = explode('@', $email, 2);
        if (count($parts) !== 2) {
            return $email;
        }
        $name = $parts[0];
        $keep = min(2, strlen($name));
        return substr($name, 0, $keep) . str_repeat('*', max(1, strlen($name) - $keep)) . '@' . $parts[1];
    }
}
