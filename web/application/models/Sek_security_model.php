<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * One-time email codes for sensitive account actions (payout account changes,
 * payout requests, account deletion) and payout cooling-period helpers.
 */
class Sek_security_model extends CI_Model
{
    const OTP_TTL_SECONDS = 600;
    const OTP_MAX_ATTEMPTS = 5;
    const OTP_RATE_WINDOW_MINUTES = 15;
    const OTP_RATE_MAX = 4;
    const PAYOUT_COOLING_HOURS = 24;

    public function table_ready()
    {
        return $this->db->table_exists('sek_security_otp');
    }

    /** Create and store a fresh OTP. Returns the plain code, or FALSE on rate limit. */
    public function create_otp($user_id, $purpose)
    {
        if (!$this->table_ready()) {
            return FALSE;
        }
        $user_id = (int) $user_id;
        $purpose = $this->clean_purpose($purpose);
        $now = time();
        $row = $this->db->select('COUNT(*) AS total', FALSE)
            ->where('user_id', $user_id)
            ->where('purpose', $purpose)
            ->where('created_at >=', gmdate('Y-m-d H:i:s', $now - self::OTP_RATE_WINDOW_MINUTES * 60))
            ->get('sek_security_otp')->row_array();
        if (is_array($row) && (int) $row['total'] >= self::OTP_RATE_MAX) {
            return FALSE;
        }
        $this->db->where('user_id', $user_id)
            ->where('purpose', $purpose)
            ->where('used_at IS NULL', NULL, FALSE)
            ->update('sek_security_otp', array('used_at' => gmdate('Y-m-d H:i:s', $now)));
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $this->db->insert('sek_security_otp', array(
            'user_id' => $user_id,
            'purpose' => $purpose,
            'code_hash' => password_hash($code, PASSWORD_DEFAULT),
            'expires_at' => gmdate('Y-m-d H:i:s', $now + self::OTP_TTL_SECONDS),
            'attempts' => 0,
            'created_at' => gmdate('Y-m-d H:i:s', $now),
        ));
        return $code;
    }

    /** Verify a code and consume it on success. */
    public function verify_otp($user_id, $purpose, $code)
    {
        if (!$this->table_ready()) {
            return FALSE;
        }
        $code = preg_replace('/\s+/', '', trim((string) $code));
        if (!preg_match('/^[0-9]{6}$/', $code)) {
            return FALSE;
        }
        $user_id = (int) $user_id;
        $purpose = $this->clean_purpose($purpose);
        $row = $this->db->where('user_id', $user_id)
            ->where('purpose', $purpose)
            ->where('used_at IS NULL', NULL, FALSE)
            ->order_by('otp_id', 'DESC')->limit(1)
            ->get('sek_security_otp')->row_array();
        if (!is_array($row)) {
            return FALSE;
        }
        if (strtotime((string) $row['expires_at']) < time()
            || (int) $row['attempts'] >= self::OTP_MAX_ATTEMPTS) {
            return FALSE;
        }
        $this->db->where('otp_id', (int) $row['otp_id'])
            ->update('sek_security_otp', array('attempts' => (int) $row['attempts'] + 1));
        if (!password_verify($code, (string) $row['code_hash'])) {
            return FALSE;
        }
        $this->db->where('otp_id', (int) $row['otp_id'])
            ->update('sek_security_otp', array('used_at' => gmdate('Y-m-d H:i:s')));
        return TRUE;
    }

    /** Payout account change cooling timestamp (UTC) or NULL when clear. */
    public function payout_cooling_until($user_id)
    {
        $row = $this->db->select('updated_at')
            ->where('user_id', (int) $user_id)->limit(1)
            ->get('sek_payout_account')->row_array();
        if (!is_array($row) || empty($row['updated_at'])) {
            return NULL;
        }
        $until = strtotime((string) $row['updated_at']) + self::PAYOUT_COOLING_HOURS * 3600;
        return $until > time() ? gmdate('Y-m-d H:i:s', $until) : NULL;
    }

    public function clean_purpose($purpose)
    {
        $allowed = array('payout_account', 'payout', 'delete_account');
        $purpose = strtolower(trim((string) $purpose));
        return in_array($purpose, $allowed, TRUE) ? $purpose : 'payout_account';
    }
}
