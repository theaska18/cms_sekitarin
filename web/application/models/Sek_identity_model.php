<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Identity verification store.
 *
 * A person is verified once (per `sek_user`); the unique NIK hash in
 * `sek_identity` enforces one identity per user and one user per NIK. Account
 * badges are derived from the owner's identity status, so approving or
 * revoking affects every account of that user.
 */
class Sek_identity_model extends CI_Model
{
    const COOLDOWN_SECONDS = 86400;
    const MAX_ATTEMPTS = 3;
    const POLICY_VERSION = '2026-12-04';
    const RETAIN_APPROVED_DAYS = 90;
    const RETAIN_REJECTED_DAYS = 30;
    const RETAIN_PENDING_DAYS = 180;

    public function nik_hash($nik)
    {
        $key = (string) config_item('encryption_key');
        if ($key === '') {
            $key = 'sekitarin-identity';
        }
        return hash_hmac('sha256', (string) $nik, $key);
    }

    public function mask_nik($nik)
    {
        $nik = preg_replace('/\D+/', '', (string) $nik);
        if (strlen($nik) < 8) {
            return str_repeat('*', strlen($nik));
        }
        return substr($nik, 0, 4) . str_repeat('*', max(0, strlen($nik) - 8)) . substr($nik, -4);
    }

    public function valid_nik($nik)
    {
        return (bool) preg_match('/^\d{16}$/', (string) $nik);
    }

    /** Driver licenses (SIM) use 8-20 digits; e-KTP uses exactly 16. */
    public function valid_document_number($document_type, $number)
    {
        $number = preg_replace('/\D+/', '', (string) $number);
        if ((string) $document_type === 'sim') {
            return (bool) preg_match('/^\d{8,20}$/', $number);
        }
        return $this->valid_nik($number);
    }

    private function crypto_key()
    {
        $key = (string) config_item('encryption_key');
        if ($key === '') {
            $key = 'sekitarin-identity';
        }
        return hash('sha256', $key, TRUE);
    }

    /** AES-256-GCM, stored as base64(iv | tag | ciphertext). */
    public function encrypt_nik($nik)
    {
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt(
            (string) $nik,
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

    public function decrypt_nik($encoded)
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

    /** Full NIK for an authorised reviewer (never returned by the mobile API). */
    public function full_nik($verification)
    {
        if (!is_array($verification)) {
            return NULL;
        }
        if (!empty($verification['nik_enc'])) {
            return $this->decrypt_nik($verification['nik_enc']);
        }
        return !empty($verification['nik']) ? (string) $verification['nik'] : NULL;
    }

    public function identity_for_user($user_id)
    {
        return $this->db->where('user_id', (int) $user_id)
            ->limit(1)
            ->get('sek_identity')
            ->row_array();
    }

    public function identity_by_nik($nik_hash)
    {
        return $this->db->where('nik_hash', (string) $nik_hash)
            ->limit(1)
            ->get('sek_identity')
            ->row_array();
    }

    /** Latest submission (any status) for the app screen. */
    public function latest_for_user($user_id)
    {
        return $this->db->where('user_id', (int) $user_id)
            ->order_by('verification_id', 'DESC')
            ->limit(1)
            ->get('sek_verification')
            ->row_array();
    }

    public function pending_for_user($user_id)
    {
        return $this->db->where('user_id', (int) $user_id)
            ->where('status', 'pending')
            ->order_by('verification_id', 'DESC')
            ->limit(1)
            ->get('sek_verification')
            ->row_array();
    }

    /** Seconds left before a rejected user may submit again. */
    public function cooldown_seconds($user_id)
    {
        $last = $this->db->where('user_id', (int) $user_id)
            ->where('status', 'rejected')
            ->order_by('verification_id', 'DESC')
            ->limit(1)
            ->get('sek_verification')
            ->row_array();
        if (!is_array($last) || empty($last['reviewed_at'])) {
            return 0;
        }
        $until = strtotime((string) $last['reviewed_at'] . ' UTC') + self::COOLDOWN_SECONDS;
        return max(0, $until - time());
    }

    /**
     * Store a new submission. Returns the verification row or an error code:
     * - already_verified, already_pending, cooldown, attempts_exceeded,
     *   nik_taken, invalid_nik, invalid_name, invalid_media.
     */
    public function submit($user_id, $data)
    {
        $user_id = (int) $user_id;
        if ($this->identity_for_user($user_id)) {
            return 'already_verified';
        }
        if ($this->pending_for_user($user_id)) {
            return 'already_pending';
        }
        if ($this->cooldown_seconds($user_id) > 0) {
            return 'cooldown';
        }
        $attempts = (int) $this->db->where('user_id', $user_id)
            ->where('status', 'rejected')
            ->count_all_results('sek_verification');
        if ($attempts >= self::MAX_ATTEMPTS) {
            return 'attempts_exceeded';
        }

        $document_type = strtolower(trim((string) ($data['document_type'] ?? 'ktp')));
        $document_type = $document_type === 'sim' ? 'sim' : 'ktp';
        $nik = preg_replace('/\D+/', '', (string) ($data['document_number'] ?? ($data['nik'] ?? '')));
        if (!$this->valid_document_number($document_type, $nik)) {
            return 'invalid_document_number';
        }
        $full_name = trim((string) ($data['full_name'] ?? ''));
        if (mb_strlen($full_name) < 2 || mb_strlen($full_name) > 120) {
            return 'invalid_name';
        }
        $nik_hash = $this->nik_hash($nik);
        if ($this->identity_by_nik($nik_hash)) {
            return 'nik_taken';
        }
        $ktp_media_id = (int) ($data['ktp_media_id'] ?? 0);
        $selfie_media_id = (int) ($data['selfie_media_id'] ?? 0);
        if (!$this->valid_media($ktp_media_id, $user_id)
            || !$this->valid_media($selfie_media_id, $user_id)) {
            return 'invalid_media';
        }
        $birth_date = trim((string) ($data['birth_date'] ?? ''));
        if ($birth_date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $birth_date)) {
            $birth_date = NULL;
        }
        if ($birth_date === '') {
            $birth_date = NULL;
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->trans_start();
        $this->db->insert('sek_verification', array(
            'user_id' => $user_id,
            'status' => 'pending',
            'document_type' => $document_type,
            'nik' => NULL,
            'nik_enc' => $this->encrypt_nik($nik),
            'nik_hash' => $nik_hash,
            'nik_masked' => $this->mask_nik($nik),
            'full_name' => $full_name,
            'birth_date' => $birth_date,
            'ktp_media_id' => $ktp_media_id,
            'selfie_media_id' => $selfie_media_id,
            'note' => mb_substr(trim((string) ($data['note'] ?? '')), 0, 500) ?: NULL,
            'attempts' => $attempts + 1,
            'submitted_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        $verification_id = (int) $this->db->insert_id();
        $this->event($verification_id, NULL, 'submitted', 'Pengajuan dikirim pengguna.');
        $policy = trim((string) ($data['policy_version'] ?? ''));
        if ($policy === '') {
            $policy = self::POLICY_VERSION;
        }
        $this->db->insert('sek_consent', array(
            'user_id' => $user_id,
            'scope' => 'identity',
            'granted' => 1,
            'policy_version' => mb_substr($policy, 0, 20),
            'device_id' => !empty($data['device_id']) ? (int) $data['device_id'] : NULL,
            'granted_at' => $now,
            'created_at' => $now,
        ));
        $this->db->where('user_id', $user_id)->update('sek_user', array(
            'identity_status' => 'pending',
            'updated_at' => $now,
        ));
        $this->db->trans_complete();
        if (!$this->db->trans_status()) {
            return 'server_error';
        }
        return $this->find($verification_id);
    }

    private function valid_media($media_id, $user_id)
    {
        if ($media_id <= 0) {
            return FALSE;
        }
        $media = $this->db->select('media_id, owner_user_id, purpose, mime, status')
            ->where('media_id', $media_id)
            ->limit(1)
            ->get('sek_media')
            ->row_array();
        if (!is_array($media)) {
            return FALSE;
        }
        return (int) $media['owner_user_id'] === (int) $user_id
            && (string) $media['purpose'] === 'document'
            && (string) $media['status'] === 'ready'
            && strpos((string) $media['mime'], 'image/') === 0;
    }

    public function find($verification_id)
    {
        return $this->db->select('v.*, u.email, u.display_name AS user_display_name, '
                . 'u.identity_status, u.identity_verified_at, '
                . 'k.path AS ktp_path, k.mime AS ktp_mime, k.width AS ktp_width, k.height AS ktp_height, '
                . 's.path AS selfie_path, s.mime AS selfie_mime, s.width AS selfie_width, s.height AS selfie_height')
            ->from('sek_verification v')
            ->join('sek_user u', 'u.user_id = v.user_id', 'inner')
            ->join('sek_media k', 'k.media_id = v.ktp_media_id', 'left')
            ->join('sek_media s', 's.media_id = v.selfie_media_id', 'left')
            ->where('v.verification_id', (int) $verification_id)
            ->limit(1)
            ->get()
            ->row_array();
    }

    /**
     * Approve a submission: creates the identity, locks the NIK and marks every
     * account of the user verified. Returns an error code or TRUE.
     */
    public function approve($verification_id, $admin_user_id)
    {
        $verification = $this->find($verification_id);
        if (!is_array($verification)) {
            return 'not_found';
        }
        if ((string) $verification['status'] !== 'pending') {
            return 'not_pending';
        }
        $user_id = (int) $verification['user_id'];
        if ($this->identity_for_user($user_id)) {
            return 'already_verified';
        }
        if ($this->identity_by_nik($verification['nik_hash'])) {
            return 'nik_taken';
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->trans_start();
        $this->db->insert('sek_identity', array(
            'user_id' => $user_id,
            'document_type' => isset($verification['document_type']) ? (string) $verification['document_type'] : 'ktp',
            'nik_hash' => (string) $verification['nik_hash'],
            'nik_masked' => (string) $verification['nik_masked'],
            'full_name' => (string) $verification['full_name'],
            'verified_at' => $now,
            'verified_by' => (int) $admin_user_id,
            'created_at' => $now,
        ));
        $this->db->where('verification_id', (int) $verification_id)->update('sek_verification', array(
            'status' => 'approved',
            'reviewed_at' => $now,
            'reviewed_by' => (int) $admin_user_id,
            'reject_code' => NULL,
            'reject_reason' => NULL,
            'updated_at' => $now,
        ));
        $this->db->where('user_id', $user_id)->update('sek_user', array(
            'identity_status' => 'verified',
            'identity_verified_at' => $now,
            'updated_at' => $now,
        ));
        // Business accounts need their own verification; only personal
        // accounts inherit the person's verified badge.
        $this->db->where('user_id', $user_id)
            ->where('type_code', 'personal')
            ->where('verified_at IS NULL', NULL, FALSE)
            ->update('sek_account', array('verified_at' => $now, 'updated_at' => $now));
        $this->event($verification_id, $admin_user_id, 'approved');
        $this->db->trans_complete();
        return $this->db->trans_status() ? TRUE : 'server_error';
    }

    public function reject($verification_id, $admin_user_id, $code, $reason)
    {
        $verification = $this->find($verification_id);
        if (!is_array($verification)) {
            return 'not_found';
        }
        if ((string) $verification['status'] !== 'pending') {
            return 'not_pending';
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->trans_start();
        $this->db->where('verification_id', (int) $verification_id)->update('sek_verification', array(
            'status' => 'rejected',
            'reject_code' => mb_substr((string) $code, 0, 32),
            'reject_reason' => mb_substr((string) $reason, 0, 255),
            'reviewed_at' => $now,
            'reviewed_by' => (int) $admin_user_id,
            'updated_at' => $now,
        ));
        $this->db->where('user_id', (int) $verification['user_id'])
            ->where('identity_status', 'pending')
            ->update('sek_user', array('identity_status' => 'rejected', 'updated_at' => $now));
        $this->event($verification_id, $admin_user_id, 'rejected', (string) $reason);
        $this->db->trans_complete();
        return $this->db->trans_status() ? TRUE : 'server_error';
    }

    /** Remove the identity; every account loses the verified badge. */
    public function revoke($user_id, $admin_user_id, $reason = '')
    {
        $identity = $this->identity_for_user($user_id);
        if (!is_array($identity)) {
            return 'not_verified';
        }
        $now = gmdate('Y-m-d H:i:s');
        $last = $this->db->where('user_id', (int) $user_id)
            ->order_by('verification_id', 'DESC')
            ->limit(1)
            ->get('sek_verification')
            ->row_array();
        $this->db->trans_start();
        $this->db->where('user_id', (int) $user_id)->delete('sek_identity');
        $this->db->where('user_id', (int) $user_id)->update('sek_user', array(
            'identity_status' => 'revoked',
            'identity_verified_at' => NULL,
            'updated_at' => $now,
        ));
        $this->db->where('user_id', (int) $user_id)->update('sek_account', array(
            'verified_at' => NULL,
            'updated_at' => $now,
        ));
        if (is_array($last)) {
            $this->event((int) $last['verification_id'], $admin_user_id, 'revoked', (string) $reason);
        }
        $this->db->trans_complete();
        return $this->db->trans_status() ? TRUE : 'server_error';
    }

    public function event($verification_id, $actor_user_id, $action, $notes = '')
    {
        $this->db->insert('sek_verification_event', array(
            'verification_id' => (int) $verification_id,
            'actor_user_id' => $actor_user_id !== NULL ? (int) $actor_user_id : NULL,
            'action' => (string) $action,
            'notes' => $notes !== '' ? mb_substr((string) $notes, 0, 255) : NULL,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ));
    }

    /**
     * Delete KTP/selfie files and media rows older than the retention window,
     * keeping the hash, status and audit trail.
     */
    public function purge_documents()
    {
        $now = gmdate('Y-m-d H:i:s');
        $rows = $this->db->select('verification_id, ktp_media_id, selfie_media_id, status')
            ->from('sek_verification')
            ->where('documents_purged_at IS NULL', NULL, FALSE)
            ->where('(ktp_media_id IS NOT NULL OR selfie_media_id IS NOT NULL)', NULL, FALSE)
            ->where('('
                . "(status = 'approved' AND reviewed_at <= " . db_ago_expr(self::RETAIN_APPROVED_DAYS, 'DAY') . ")"
                . " OR (status = 'rejected' AND reviewed_at <= " . db_ago_expr(self::RETAIN_REJECTED_DAYS, 'DAY') . ")"
                . " OR (status = 'pending' AND submitted_at <= " . db_ago_expr(self::RETAIN_PENDING_DAYS, 'DAY') . ")"
                . ')', NULL, FALSE)
            ->get()
            ->result_array();
        $purged = 0;
        foreach ($rows as $row) {
            $this->db->trans_start();
            $media_ids = array();
            foreach (array('ktp_media_id', 'selfie_media_id') as $column) {
                if (!empty($row[$column])) {
                    $media_ids[] = (int) $row[$column];
                }
            }
            if ($media_ids) {
                $media_rows = $this->db->where_in('media_id', $media_ids)
                    ->get('sek_media')
                    ->result_array();
                foreach ($media_rows as $media) {
                    $this->delete_media_file((string) $media['path']);
                    $this->db->where('media_id', (int) $media['media_id'])->delete('sek_media');
                }
            }
            $this->db->where('verification_id', (int) $row['verification_id'])
                ->update('sek_verification', array(
                    'ktp_media_id' => NULL,
                    'selfie_media_id' => NULL,
                    'nik_enc' => NULL,
                    'nik' => NULL,
                    'documents_purged_at' => $now,
                    'updated_at' => $now,
                ));
            $this->event((int) $row['verification_id'], NULL, 'purged', 'Dokumen dihapus otomatis (retensi).');
            $this->db->trans_complete();
            if ($this->db->trans_status()) {
                $purged++;
            }
        }
        return $purged;
    }

    /** Purge one submission immediately (revoke / manual erase). */
    public function purge_one($verification_id)
    {
        $row = $this->db->select('verification_id, ktp_media_id, selfie_media_id')
            ->where('verification_id', (int) $verification_id)
            ->limit(1)
            ->get('sek_verification')
            ->row_array();
        if (!is_array($row)) {
            return FALSE;
        }
        $media_ids = array();
        if (!empty($row['ktp_media_id'])) {
            $media_ids[] = (int) $row['ktp_media_id'];
        }
        if (!empty($row['selfie_media_id'])) {
            $media_ids[] = (int) $row['selfie_media_id'];
        }
        if ($media_ids) {
            foreach ($this->db->where_in('media_id', $media_ids)->get('sek_media')->result_array() as $media) {
                $this->delete_media_file((string) $media['path']);
                $this->db->where('media_id', (int) $media['media_id'])->delete('sek_media');
            }
        }
        $this->db->where('verification_id', (int) $verification_id)->update('sek_verification', array(
            'ktp_media_id' => NULL,
            'selfie_media_id' => NULL,
            'nik_enc' => NULL,
            'nik' => NULL,
            'documents_purged_at' => gmdate('Y-m-d H:i:s'),
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ));
        $this->event((int) $verification_id, NULL, 'purged', 'Dokumen dihapus manual.');
        return TRUE;
    }

    private function delete_media_file($path)
    {
        $root = realpath(FCPATH . 'data/sekitar-media');
        $file = realpath(FCPATH . $path);
        if ($root !== FALSE && $file !== FALSE && strpos($file, $root . DIRECTORY_SEPARATOR) === 0 && is_file($file)) {
            @unlink($file);
        }
    }

    /** Withdraw consent: remove the identity, documents and badge. */
    public function withdraw($user_id, $device_id = NULL, $policy_version = '')
    {
        $user_id = (int) $user_id;
        $last = $this->latest_for_user($user_id);
        $this->db->trans_start();
        $this->db->where('user_id', $user_id)->delete('sek_identity');
        $this->db->where('user_id', $user_id)->update('sek_user', array(
            'identity_status' => 'none',
            'identity_verified_at' => NULL,
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ));
        $this->db->where('user_id', $user_id)->update('sek_account', array(
            'verified_at' => NULL,
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ));
        if (is_array($last)) {
            $media_ids = array();
            if (!empty($last['ktp_media_id'])) {
                $media_ids[] = (int) $last['ktp_media_id'];
            }
            if (!empty($last['selfie_media_id'])) {
                $media_ids[] = (int) $last['selfie_media_id'];
            }
            if ($media_ids) {
                foreach ($this->db->where_in('media_id', $media_ids)->get('sek_media')->result_array() as $media) {
                    $this->delete_media_file((string) $media['path']);
                    $this->db->where('media_id', (int) $media['media_id'])->delete('sek_media');
                }
            }
            $this->db->where('verification_id', (int) $last['verification_id'])->update('sek_verification', array(
                'status' => 'rejected',
                'ktp_media_id' => NULL,
                'selfie_media_id' => NULL,
                'nik_enc' => NULL,
                'nik' => NULL,
                'reject_code' => 'consent_withdrawn',
                'reject_reason' => 'Pengguna menarik persetujuan dan meminta penghapusan data.',
                'documents_purged_at' => gmdate('Y-m-d H:i:s'),
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ));
            $this->event((int) $last['verification_id'], NULL, 'revoked', 'Consent ditarik pengguna.');
        }
        $this->db->insert('sek_consent', array(
            'user_id' => $user_id,
            'scope' => 'identity',
            'granted' => 0,
            'policy_version' => $policy_version !== '' ? mb_substr($policy_version, 0, 20) : self::POLICY_VERSION,
            'device_id' => $device_id !== NULL ? (int) $device_id : NULL,
            'revoked_at' => gmdate('Y-m-d H:i:s'),
            'created_at' => gmdate('Y-m-d H:i:s'),
        ));
        $this->db->trans_complete();
        return $this->db->trans_status() ? TRUE : 'server_error';
    }

    public function events($verification_id)
    {
        return $this->db->where('verification_id', (int) $verification_id)
            ->order_by('event_id', 'ASC')
            ->get('sek_verification_event')
            ->result_array();
    }

    // ----- Admin listing -------------------------------------------------

    public function count_admin($status = '', $search = '')
    {
        $this->apply_admin_filters($status, $search);
        return (int) $this->db->count_all_results('sek_verification v');
    }

    public function list_admin($status, $search, $limit, $offset)
    {
        $this->apply_admin_filters($status, $search);
        return $this->db->select('v.*, u.email, u.display_name AS user_display_name, u.identity_status, '
                . 'u.identity_verified_at, '
                . '(SELECT COUNT(*) FROM sek_account a WHERE a.user_id = v.user_id AND a.status != \'archived\') AS account_count')
            ->from('sek_verification v')
            ->join('sek_user u', 'u.user_id = v.user_id', 'inner')
            ->order_by('v.submitted_at', 'DESC')
            ->limit((int) $limit, (int) $offset)
            ->get()
            ->result_array();
    }

    private function apply_admin_filters($status, $search)
    {
        if (in_array((string) $status, array('pending', 'approved', 'rejected'), TRUE)) {
            $this->db->where('v.status', (string) $status);
        }
        $search = trim((string) $search);
        if ($search !== '') {
            $search = mb_strtolower($search);
            $this->db->group_start()
                ->like('LOWER(u.email)', $search)
                ->or_like('LOWER(u.display_name)', $search)
                ->or_like('LOWER(v.full_name)', $search)
                ->or_like('LOWER(v.nik_masked)', $search)
                ->group_end();
        }
    }

    public function counts_by_status()
    {
        $rows = $this->db->select('status, COUNT(*) AS total')
            ->group_by('status')
            ->get('sek_verification')
            ->result_array();
        $counts = array('pending' => 0, 'approved' => 0, 'rejected' => 0);
        foreach ($rows as $row) {
            $counts[(string) $row['status']] = (int) $row['total'];
        }
        return $counts;
    }

    public function accounts_for_user($user_id)
    {
        return $this->db->select('a.account_id, a.type_code, a.handle, a.display_name, a.status, '
                . 'a.verified_at, t.label_id')
            ->from('sek_account a')
            ->join('sek_account_type t', 't.type_code = a.type_code', 'inner')
            ->where('a.user_id', (int) $user_id)
            ->where('a.status !=', 'archived')
            ->order_by('a.type_code = \'personal\'', 'DESC', FALSE)
            ->get()
            ->result_array();
    }
}
