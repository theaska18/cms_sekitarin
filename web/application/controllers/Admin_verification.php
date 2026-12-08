<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'controllers/Admin.php';

/**
 * Manual identity verification review.
 *
 * One approved identity (per `sek_user`) verifies every account owned by that
 * user, including business accounts created later, because the badge is derived
 * from the owner's identity status.
 */
class Admin_verification extends Admin
{
    private $per_page = 20;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('sek_identity_model');
        $this->load->model('sek_trust_model');
    }

    private function require_verification_access($access = '', $menu = 'sek_verification')
    {
        $menus = $menu === 'sek_business_verification'
            ? array('sek_business_verification', 'sek_verification')
            : array((string) $menu);
        $has_menu = FALSE;
        foreach ($menus as $candidate) {
            if ($this->has_admin_menu_code($candidate)) {
                $has_menu = TRUE;
                break;
            }
        }
        if (!$has_menu
            || ($access !== '' && !$this->has_admin_access_code($access))) {
            $this->output->set_status_header(403);
            $this->render_admin('admin/user/access_denied', 'sek_verification_heading', '/admin/application/verification', array());
            return FALSE;
        }
        return TRUE;
    }

    private function ready()
    {
        return $this->db->table_exists('sek_verification')
            && $this->db->table_exists('sek_identity');
    }

    public function verification_index()
    {
        if (!$this->require_verification_access()) {
            return;
        }
        $status = (string) $this->input->get('status', TRUE);
        if (!in_array($status, array('pending', 'approved', 'rejected'), TRUE)) {
            $status = '';
        }
        $search = trim((string) $this->input->get('search', TRUE));
        if (mb_strlen($search) > 120) {
            $search = mb_substr($search, 0, 120);
        }
        $page = max(1, (int) $this->input->get('page', TRUE));
        $ready = $this->ready();
        if ($ready) {
            $this->sek_identity_model->purge_documents();
        }
        $total = $ready ? $this->sek_identity_model->count_admin($status, $search) : 0;
        $page_count = max(1, (int) ceil($total / $this->per_page));
        $page = min($page, $page_count);
        $rows = $ready
            ? $this->sek_identity_model->list_admin($status, $search, $this->per_page, ($page - 1) * $this->per_page)
            : array();
        $flash = $this->session->flashdata('admin_verification_status');
        $this->render_admin('admin/verification/index', 'sek_verification_heading', '/admin/application/verification', array(
            'verification_rows' => $rows,
            'verification_status' => $status,
            'verification_search' => $search,
            'verification_page' => $page,
            'verification_page_count' => $page_count,
            'verification_total' => $total,
            'verification_counts' => $ready
                ? $this->sek_identity_model->counts_by_status()
                : array('pending' => 0, 'approved' => 0, 'rejected' => 0),
            'verification_ready' => $ready,
            'verification_status_key' => is_string($flash) ? $flash : '',
            'verification_can_review' => $this->has_admin_access_code('sek_verification_update'),
            'verification_can_revoke' => $this->has_admin_access_code('sek_verification_revoke'),
        ));
    }

    // ----- Driver/business verification ---------------------------------

    public function business_index()
    {
        if (!$this->require_verification_access('', 'sek_business_verification')) {
            return;
        }
        $status = (string) $this->input->get('status', TRUE);
        if (!in_array($status, array('pending', 'approved', 'rejected', 'all'), TRUE)) {
            $status = 'pending';
        }
        $this->db->select('a.*, u.display_name AS owner_name, u.email AS owner_email, u.identity_status')
            ->from('sek_account a')
            ->join('sek_user u', 'u.user_id = a.user_id', 'inner')
            ->where('a.type_code <>', 'personal')
            ->where('a.business_verify_status <>', 'none')
            ->order_by('a.business_verify_submitted_at', 'DESC');
        if ($status !== 'all') {
            $this->db->where('a.business_verify_status', $status);
        }
        $rows = $this->db->get()->result_array();
        $this->sek_trust_model->purge_business_documents();
        $flash = $this->session->flashdata('admin_verification_status');
        $this->render_admin('admin/verification/business_index', 'sek_business_verification_heading', '/admin/application/verification/business', array(
            'business_rows' => $rows,
            'business_status' => $status,
            'verification_status_key' => is_string($flash) ? $flash : '',
            'verification_can_review' => $this->has_admin_access_code('sek_verification_update'),
        ));
    }

    public function business_detail($account_id = 0)
    {
        if (!$this->require_verification_access('', 'sek_business_verification')) {
            return;
        }
        $account = $this->db->select('a.*, u.display_name AS owner_name, u.email AS owner_email, u.identity_status')
            ->from('sek_account a')
            ->join('sek_user u', 'u.user_id = a.user_id', 'inner')
            ->where('a.account_id', (int) $account_id)
            ->limit(1)->get()->row_array();
        if (!is_array($account)) {
            show_404();
            return;
        }
        $media = array();
        foreach (array('stnk_media_id', 'vehicle_photo_media_id', 'vehicle_selfie_media_id') as $field) {
            $media[$field] = !empty($account[$field])
                ? $this->db->where('media_id', (int) $account[$field])->limit(1)->get('sek_media')->row_array()
                : NULL;
        }
        $flash = $this->session->flashdata('admin_verification_status');
        $this->render_admin('admin/verification/business_detail', 'sek_business_verification_heading', '/admin/application/verification/business', array(
            'business' => $account,
            'business_media' => $media,
            'business_events' => $this->sek_trust_model->events((int) $account_id),
            'verification_status_key' => is_string($flash) ? $flash : '',
            'verification_can_review' => $this->has_admin_access_code('sek_verification_update'),
        ));
    }

    public function business_media($account_id = 0, $kind = 'stnk')
    {
        if (!$this->require_verification_access('', 'sek_business_verification')) {
            return;
        }
        $account = $this->db->where('account_id', (int) $account_id)->limit(1)->get('sek_account')->row_array();
        if (!is_array($account)) {
            show_404();
            return;
        }
        $field = $kind === 'vehicle' ? 'vehicle_photo_media_id'
            : ($kind === 'selfie' ? 'vehicle_selfie_media_id' : 'stnk_media_id');
        $media = !empty($account[$field])
            ? $this->db->where('media_id', (int) $account[$field])->limit(1)->get('sek_media')->row_array()
            : NULL;
        if (!is_array($media)) {
            show_404();
            return;
        }
        $this->sek_trust_model->event(
            (int) $account_id,
            isset($this->current_user['user_id']) ? (int) $this->current_user['user_id'] : NULL,
            'media_viewed',
            'Dokumen ' . $kind . ' dibuka.'
        );
        $path = (string) $media['path'];
        $root = realpath(FCPATH . 'data/sekitar-media');
        $file = realpath(FCPATH . $path);
        if ($file === FALSE || $root === FALSE || strpos($file, $root) !== 0 || !is_file($file)) {
            show_404();
            return;
        }
        $this->output->set_header('Cache-Control: no-store, private, max-age=0')
            ->set_header('X-Content-Type-Options: nosniff')
            ->set_content_type((string) $media['mime'])
            ->set_output(file_get_contents($file));
    }

    public function business_approve($account_id = 0)
    {
        if (!$this->require_verification_access('sek_verification_update', 'sek_business_verification')
            || !$this->require_post()) {
            return;
        }
        $account = $this->db->where('account_id', (int) $account_id)->limit(1)->get('sek_account')->row_array();
        if (!is_array($account)) {
            show_404();
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->where('account_id', (int) $account_id)->update('sek_account', array(
            'business_verify_status' => 'approved',
            'business_verified_at' => $now,
            'business_reviewed_by' => isset($this->current_user['user_id']) ? (int) $this->current_user['user_id'] : NULL,
            'business_verify_note' => NULL,
            'verified_at' => $now,
            'updated_at' => $now,
        ));
        $this->sek_trust_model->event(
            (int) $account_id,
            isset($this->current_user['user_id']) ? (int) $this->current_user['user_id'] : NULL,
            'approved',
            'Verifikasi bisnis disetujui admin.'
        );
        $this->notify((int) $account['user_id'], 'Verifikasi bisnis disetujui',
            'Akun bisnis ' . (string) $account['display_name'] . ' kini berbadge hijau.',
            array('status' => 'approved', 'account_id' => (int) $account_id));
        $this->set_status('approved');
        redirect('/admin/application/verification/business');
    }

    public function business_reject($account_id = 0)
    {
        if (!$this->require_verification_access('sek_verification_update', 'sek_business_verification')
            || !$this->require_post()) {
            return;
        }
        $account = $this->db->where('account_id', (int) $account_id)->limit(1)->get('sek_account')->row_array();
        if (!is_array($account)) {
            show_404();
            return;
        }
        $reason = trim((string) $this->input->post('reject_reason', TRUE));
        if ($reason === '') {
            $reason = 'Dokumen atau foto kendaraan tidak sesuai.';
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->where('account_id', (int) $account_id)->update('sek_account', array(
            'business_verify_status' => 'rejected',
            'business_reviewed_by' => isset($this->current_user['user_id']) ? (int) $this->current_user['user_id'] : NULL,
            'business_verify_note' => mb_substr($reason, 0, 255),
            'verified_at' => NULL,
            'updated_at' => $now,
        ));
        $this->sek_trust_model->event(
            (int) $account_id,
            isset($this->current_user['user_id']) ? (int) $this->current_user['user_id'] : NULL,
            'rejected',
            $reason
        );
        $this->notify((int) $account['user_id'], 'Verifikasi bisnis ditolak', $reason,
            array('status' => 'rejected', 'account_id' => (int) $account_id));
        $this->set_status('rejected');
        redirect('/admin/application/verification/business');
    }

    public function verification_detail($verification_id = 0)
    {
        if (!$this->require_verification_access()) {
            return;
        }
        $verification = $this->sek_identity_model->find((int) $verification_id);
        if (!is_array($verification)) {
            show_404();
            return;
        }
        $this->sek_identity_model->event(
            (int) $verification_id,
            isset($this->current_user['user_id']) ? (int) $this->current_user['user_id'] : NULL,
            'viewed'
        );
        $flash = $this->session->flashdata('admin_verification_status');
        $this->render_admin('admin/verification/detail', 'sek_verification_heading', '/admin/application/verification', array(
            'verification' => $verification,
            'verification_accounts' => $this->sek_identity_model->accounts_for_user((int) $verification['user_id']),
            'verification_events' => $this->sek_identity_model->events((int) $verification_id),
            'verification_identity' => $this->sek_identity_model->identity_for_user((int) $verification['user_id']),
            'verification_full_nik' => $this->sek_identity_model->full_nik($verification),
            'verification_status_key' => is_string($flash) ? $flash : '',
            'verification_can_review' => $this->has_admin_access_code('sek_verification_update'),
            'verification_can_revoke' => $this->has_admin_access_code('sek_verification_revoke'),
        ));
    }

    /** Stream a private KTP/selfie image to a reviewer (never public). */
    public function verification_media($verification_id = 0, $kind = 'ktp')
    {
        if (!$this->require_verification_access()) {
            return;
        }
        $verification = $this->sek_identity_model->find((int) $verification_id);
        if (!is_array($verification)) {
            show_404();
            return;
        }
        $kind = $kind === 'selfie' ? 'selfie' : 'ktp';
        $this->sek_identity_model->event(
            (int) $verification_id,
            isset($this->current_user['user_id']) ? (int) $this->current_user['user_id'] : NULL,
            'media_viewed',
            'Dokumen ' . $kind . ' dibuka.'
        );
        $path = (string) $verification[$kind . '_path'];
        $mime = (string) $verification[$kind . '_mime'];
        $root = realpath(FCPATH . 'data/sekitar-media');
        $file = realpath(FCPATH . $path);
        if ($path === '' || $file === FALSE || $root === FALSE || strpos($file, $root) !== 0
            || !is_file($file)) {
            show_404();
            return;
        }
        if ($mime === '') {
            $mime = 'application/octet-stream';
        }
        $this->output->set_header('Cache-Control: no-store, private, max-age=0')
            ->set_header('Pragma: no-cache')
            ->set_header('X-Content-Type-Options: nosniff')
            ->set_content_type($mime)
            ->set_output(file_get_contents($file));
    }

    public function verification_approve($verification_id = 0)
    {
        if (!$this->require_verification_access('sek_verification_update') || !$this->require_post()) {
            return;
        }
        $admin_id = isset($this->current_user['user_id']) ? (int) $this->current_user['user_id'] : NULL;
        $result = $this->sek_identity_model->approve((int) $verification_id, $admin_id);
        $this->finish($result, 'approved', (int) $verification_id);
    }

    public function verification_reject($verification_id = 0)
    {
        if (!$this->require_verification_access('sek_verification_update') || !$this->require_post()) {
            return;
        }
        $code = trim((string) $this->input->post('reject_code', TRUE));
        $reason = trim((string) $this->input->post('reject_reason', TRUE));
        if ($code === '') {
            $code = 'other';
        }
        if ($reason === '') {
            $reason = $this->reason_label($code);
        }
        $admin_id = isset($this->current_user['user_id']) ? (int) $this->current_user['user_id'] : NULL;
        $result = $this->sek_identity_model->reject((int) $verification_id, $admin_id, $code, $reason);
        $this->finish($result, 'rejected', (int) $verification_id);
    }

    /** Re-run the AI reviewer for a pending submission (e.g. after an error). */
    public function verification_ai_review($verification_id = 0)
    {
        if (!$this->require_verification_access('sek_verification_update') || !$this->require_post()) {
            return;
        }
        $verification = $this->sek_identity_model->find((int) $verification_id);
        if (!is_array($verification)) {
            $this->set_status('error');
            redirect('/admin/application/verification');
            return;
        }
        if ((string) $verification['status'] !== 'pending') {
            $this->set_status('error');
            redirect('/admin/application/verification/' . (int) $verification_id);
            return;
        }
        $this->db->where('verification_id', (int) $verification_id)
            ->update('sek_verification', array('ai_status' => 'queued'));
        $this->load->model('sek_job_model');
        $this->sek_job_model->enqueue('identity_verification', (int) $verification_id);
        $this->set_status('ai_queued');
        redirect('/admin/application/verification/' . (int) $verification_id);
    }

    public function verification_revoke($verification_id = 0)
    {
        if (!$this->require_verification_access('sek_verification_revoke') || !$this->require_post()) {
            return;
        }
        $verification = $this->sek_identity_model->find((int) $verification_id);
        if (!is_array($verification)) {
            $this->set_status('error');
            redirect('/admin/application/verification');
            return;
        }
        $reason = trim((string) $this->input->post('reject_reason', TRUE));
        $admin_id = isset($this->current_user['user_id']) ? (int) $this->current_user['user_id'] : NULL;
        $result = $this->sek_identity_model->revoke((int) $verification['user_id'], $admin_id, $reason);
        if ($result === TRUE) {
            $this->sek_identity_model->purge_one((int) $verification_id);
            $this->db->where('verification_id', (int) $verification_id)
                ->update('sek_verification', array('status' => 'rejected', 'updated_at' => gmdate('Y-m-d H:i:s')));
            $this->notify(
                (int) $verification['user_id'],
                'Verifikasi identitas dicabut',
                $reason !== '' ? $reason : 'Verifikasi identitas Anda dicabut. Hubungi dukungan bila perlu.',
                array('status' => 'revoked', 'reject_code' => 'revoked')
            );
            $this->set_status('revoked');
        } else {
            $this->set_status($result === 'not_verified' ? 'error' : 'error');
        }
        redirect('/admin/application/verification');
    }

    private function finish($result, $ok_status, $verification_id)
    {
        if ($result === TRUE) {
            $verification = $this->sek_identity_model->find((int) $verification_id);
            if (is_array($verification)) {
                if ($ok_status === 'approved') {
                    $this->notify(
                        (int) $verification['user_id'],
                        'Identitas terverifikasi',
                        'Identitas Anda telah diverifikasi. Semua akun Anda kini berbadge hijau.',
                        array('status' => 'verified')
                    );
                } else {
                    $reason = (string) $verification['reject_reason'];
                    $this->notify(
                        (int) $verification['user_id'],
                        'Verifikasi identitas ditolak',
                        $reason !== '' ? $reason : 'Pengajuan verifikasi ditolak. Periksa kembali data Anda.',
                        array(
                            'status' => 'rejected',
                            'reason' => $reason,
                            'reject_code' => (string) ($verification['reject_code'] ?? 'other'),
                        )
                    );
                }
            }
            $this->set_status($ok_status);
            redirect('/admin/application/verification/' . (int) $verification_id);
            return;
        }
        $this->set_status($result === 'nik_taken' ? 'nik_taken' : 'error');
        redirect('/admin/application/verification/' . (int) $verification_id);
    }

    private function notify($user_id, $title, $body, $data)
    {
        $this->load->library('sek_notifier');
        $this->sek_notifier->notify_user($user_id, 'identity_verification', $title, $body, $data);
    }

    private function reason_label($code)
    {
        $labels = array(
            'blurry' => 'Foto tidak jelas. Silakan unggah ulang foto e-KTP dan selfie yang lebih terang.',
            'mismatch' => 'NIK dan nama tidak cocok dengan e-KTP.',
            'not_owner' => 'Foto selfie tidak menunjukkan pemilik e-KTP.',
            'duplicate' => 'NIK ini sudah terdaftar pada akun lain.',
            'other' => 'Pengajuan verifikasi ditolak.',
        );
        return isset($labels[$code]) ? $labels[$code] : $labels['other'];
    }

    private function require_post()
    {
        if (strtoupper((string) $this->input->method(TRUE)) !== 'POST') {
            $this->output->set_status_header(405);
            return FALSE;
        }
        return TRUE;
    }

    private function set_status($status)
    {
        $this->session->set_flashdata('admin_verification_status', (string) $status);
    }
}
