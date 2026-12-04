<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Trust & safety records for business verification and GPS blocks.
 *
 * Business verification documents (STNK, vehicle photo, selfie) are private and
 * are purged on a schedule, matching the identity document retention policy.
 * Every admin view/decision is recorded so document access is auditable.
 */
class Sek_trust_model extends CI_Model
{
    const RETAIN_APPROVED_DAYS = 90;
    const RETAIN_REJECTED_DAYS = 30;
    const RETAIN_PENDING_DAYS = 180;

    /** Business document columns that belong to the vehicle verification kind. */
    const DOCUMENT_FIELDS = array(
        'stnk_media_id',
        'vehicle_photo_media_id',
        'vehicle_selfie_media_id',
    );

    public function table_ready()
    {
        return $this->db->table_exists('sek_account_trust_event');
    }

    public function event($account_id, $actor_user_id, $action, $notes = '')
    {
        if (!$this->table_ready()) {
            return FALSE;
        }
        return $this->db->insert('sek_account_trust_event', array(
            'account_id' => (int) $account_id,
            'actor_user_id' => $actor_user_id !== NULL ? (int) $actor_user_id : NULL,
            'action' => mb_substr((string) $action, 0, 32),
            'notes' => $notes !== '' ? mb_substr((string) $notes, 0, 255) : NULL,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ));
    }

    public function events($account_id, $limit = 50)
    {
        if (!$this->table_ready()) {
            return array();
        }
        return $this->db->where('account_id', (int) $account_id)
            ->order_by('event_id', 'DESC')
            ->limit(max(1, min(200, (int) $limit)))
            ->get('sek_account_trust_event')
            ->result_array();
    }

    /**
     * Remove business verification documents after the retention window.
     * Approved submissions keep the status and badge; only the files go away.
     */
    public function purge_business_documents()
    {
        if (!$this->db->table_exists('sek_account')
            || !in_array('business_docs_purged_at', $this->columns('sek_account'), TRUE)) {
            return 0;
        }
        $rows = $this->db->select('account_id, business_verify_status, business_verified_at, business_verify_submitted_at')
            ->from('sek_account')
            ->where('business_docs_purged_at IS NULL', NULL, FALSE)
            ->where('(stnk_media_id IS NOT NULL OR vehicle_photo_media_id IS NOT NULL OR vehicle_selfie_media_id IS NOT NULL)', NULL, FALSE)
            ->where('('
                . "(business_verify_status = 'approved' AND business_verified_at <= " . $this->ago(self::RETAIN_APPROVED_DAYS) . ")"
                . " OR (business_verify_status = 'rejected' AND business_verify_submitted_at <= " . $this->ago(self::RETAIN_REJECTED_DAYS) . ")"
                . " OR (business_verify_status = 'pending' AND business_verify_submitted_at <= " . $this->ago(self::RETAIN_PENDING_DAYS) . ")"
                . ')', NULL, FALSE)
            ->get()
            ->result_array();
        $purged = 0;
        foreach ($rows as $row) {
            $this->delete_documents((int) $row['account_id']);
            $purged++;
        }
        return $purged;
    }

    private function delete_documents($account_id)
    {
        $account = $this->db->where('account_id', (int) $account_id)->limit(1)
            ->get('sek_account')->row_array();
        if (!is_array($account)) {
            return FALSE;
        }
        foreach (self::DOCUMENT_FIELDS as $field) {
            $media_id = (int) ($account[$field] ?? 0);
            if ($media_id <= 0) {
                continue;
            }
            $media = $this->db->where('media_id', $media_id)->limit(1)
                ->get('sek_media')->row_array();
            if (is_array($media)) {
                $this->delete_media_file((string) $media['path']);
                $this->db->where('media_id', $media_id)->delete('sek_media');
            }
        }
        $fields = array(
            'business_docs_purged_at' => gmdate('Y-m-d H:i:s'),
            'updated_at' => gmdate('Y-m-d H:i:s'),
        );
        foreach (self::DOCUMENT_FIELDS as $field) {
            $fields[$field] = NULL;
        }
        $this->db->where('account_id', (int) $account_id)->update('sek_account', $fields);
        $this->event($account_id, NULL, 'documents_purged', 'Dokumen verifikasi bisnis dihapus otomatis (retensi).');
        return TRUE;
    }

    private function delete_media_file($path)
    {
        if ($path === '') {
            return;
        }
        $root = realpath(FCPATH . 'data/sekitar-media');
        $file = realpath(FCPATH . $path);
        if ($root !== FALSE && $file !== FALSE
            && strpos($file, $root . DIRECTORY_SEPARATOR) === 0 && is_file($file)) {
            @unlink($file);
        }
    }

    /** GPS-blocked accounts (active or history), newest first. */
    public function gps_blocks($status = 'active', $search = '', $limit = 100)
    {
        $this->db->select('a.account_id, a.user_id, a.type_code, a.handle, a.display_name, a.vehicle_plate, '
                . 'a.location_suspect, a.location_suspect_at, a.location_suspect_reason, '
                . 'a.location_block_until, a.location_block_reason, u.display_name AS owner_name, u.email AS owner_email, '
                . 't.label_id, t.label_en')
            ->from('sek_account a')
            ->join('sek_user u', 'u.user_id = a.user_id', 'inner')
            ->join('sek_account_type t', 't.type_code = a.type_code', 'inner')
            ->where('a.type_code <>', 'personal')
            ->group_start()
                ->where('a.location_suspect', 1)
                ->or_where('a.location_block_until IS NOT NULL', NULL, FALSE)
            ->group_end();
        if ($status === 'active') {
            $this->db->where('a.location_block_until >', gmdate('Y-m-d H:i:s'));
        } elseif ($status === 'expired') {
            $this->db->where('a.location_block_until <=', gmdate('Y-m-d H:i:s'));
        }
        if ($search !== '') {
            $like = $this->db->escape_like_str($search);
            $this->db->group_start()
                ->like('a.display_name', $like, 'both')
                ->or_like('a.handle', $like, 'both')
                ->or_like('u.email', $like, 'both')
                ->group_end();
        }
        return $this->db->order_by('a.location_block_until', 'DESC', FALSE)
            ->limit(max(1, min(200, (int) $limit)))
            ->get()
            ->result_array();
    }

    public function clear_gps_block($account_id, $actor_user_id, $note = '')
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->where('account_id', (int) $account_id)->update('sek_account', array(
            'location_suspect' => 0,
            'location_suspect_at' => NULL,
            'location_suspect_reason' => NULL,
            'location_block_until' => NULL,
            'location_block_reason' => NULL,
            'updated_at' => $now,
        ));
        $this->event(
            (int) $account_id,
            $actor_user_id,
            'gps_block_cleared',
            $note !== '' ? $note : 'Blokir GPS dicabut admin.'
        );
        return $this->db->affected_rows() >= 0;
    }

    private function columns($table)
    {
        $fields = $this->db->field_data($table);
        $names = array();
        if (is_array($fields)) {
            foreach ($fields as $field) {
                if (isset($field->name)) {
                    $names[] = $field->name;
                }
            }
        }
        return $names;
    }

    private function ago($days)
    {
        return "'" . gmdate('Y-m-d H:i:s', time() - ((int) $days * 86400)) . "'";
    }
}
