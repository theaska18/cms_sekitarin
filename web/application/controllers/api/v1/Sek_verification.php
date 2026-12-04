<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/**
 * Identity verification for the signed-in user.
 *
 * Submissions are reviewed manually in the CMS. Once approved, every account
 * of that user (personal and business) is verified, because the identity is
 * owned by the person, not by an account.
 */
class Sek_verification extends Sek_api_base
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('sek_identity_model');
    }

    public function index()
    {
        if (!$this->require_method(array('GET', 'POST', 'DELETE'))) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $method = strtoupper((string) $this->input->method(TRUE));
        if ($method === 'POST') {
            $this->store();
            return;
        }
        if ($method === 'DELETE') {
            $this->withdraw();
            return;
        }
        $this->api_response->ok($this->status_payload($this->api_auth->user_id()));
    }

    private function store()
    {
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        if (!$this->api_validation->bool_value($body['consent'] ?? FALSE)) {
            $this->api_response->error(
                'validation_error',
                'Persetujuan pemrosesan data wajib dicentang.',
                422,
                array('consent' => 'Wajib disetujui.')
            );
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        $device = $this->api_auth->device();
        $result = $this->sek_identity_model->submit($user_id, array(
            'device_id' => is_array($device) ? (int) $device['device_id'] : NULL,
            'policy_version' => $body['policy_version'] ?? $this->sek_identity_model::POLICY_VERSION,
            'document_type' => $body['document_type'] ?? 'ktp',
            'nik' => $body['nik'] ?? '',
            'document_number' => $body['document_number'] ?? ($body['nik'] ?? ''),
            'full_name' => $body['full_name'] ?? '',
            'birth_date' => $body['birth_date'] ?? NULL,
            'ktp_media_id' => $body['ktp_media_id'] ?? 0,
            'selfie_media_id' => $body['selfie_media_id'] ?? 0,
            'note' => $body['note'] ?? '',
        ));
        if (is_string($result)) {
            $this->submission_error($result);
            return;
        }
        // Automatic AI review. Any error/skip keeps the manual queue untouched.
        $this->load->model('sek_ai_model');
        $ai = $this->sek_ai_model->review($result);
        $verification_id = (int) $result['verification_id'];
        if ($ai['status'] !== 'skipped') {
            $this->sek_ai_model->record_result($verification_id, $ai);
        }
        if ($ai['status'] === 'approved') {
            $this->sek_identity_model->approve($verification_id, 0);
        } elseif ($ai['status'] === 'rejected') {
            $reason = (string) ($ai['reason'] ?? '');
            if ($reason === '') {
                $reason = 'AI: identitas tidak cocok.';
            }
            $this->sek_identity_model->reject($verification_id, 0, 'ai_rejected', $reason);
        }
        $fresh = $this->sek_identity_model->find($verification_id);
        $status = is_array($fresh) ? (string) $fresh['status'] : 'pending';

        $this->load->library('sek_notifier');
        if ($status === 'approved') {
            $this->sek_notifier->notify_user(
                $user_id,
                'identity_verification',
                'Identitas terverifikasi',
                'Verifikasi identitas Anda berhasil. Semua akun kini menampilkan badge terverifikasi.',
                array('status' => 'approved')
            );
        } elseif ($status === 'rejected') {
            $this->sek_notifier->notify_user(
                $user_id,
                'identity_verification',
                'Pengajuan verifikasi ditolak',
                (string) ($fresh['reject_reason'] ?? 'Periksa kembali data dan foto Anda.'),
                array('status' => 'rejected')
            );
        } else {
            $this->sek_notifier->notify_user(
                $user_id,
                'identity_verification',
                'Pengajuan verifikasi diterima',
                'Identitas Anda sedang ditinjau. Kami akan mengabari hasilnya.',
                array('status' => 'pending')
            );
        }
        $this->api_response->json(array(
            'status' => $status,
            'verification' => $this->status_payload($user_id),
            'ai' => array(
                'status' => (string) $ai['status'],
                'reason' => isset($ai['reason']) ? (string) $ai['reason'] : '',
            ),
        ), 201);
    }

    private function withdraw()
    {
        $user_id = (int) $this->api_auth->user_id();
        $body = $this->body();
        $policy = is_array($body) && isset($body['policy_version'])
            ? (string) $body['policy_version']
            : trim((string) $this->input->get('policy_version', TRUE));
        $device = $this->api_auth->device();
        $result = $this->sek_identity_model->withdraw(
            $user_id,
            is_array($device) ? (int) $device['device_id'] : NULL,
            $policy
        );
        if ($result !== TRUE) {
            $this->api_response->error('server_error', 'Penghapusan data gagal. Coba lagi.', 500);
            return;
        }
        $this->load->library('sek_notifier');
        $this->sek_notifier->notify_user(
            $user_id,
            'identity_verification',
            'Data verifikasi dihapus',
            'Persetujuan ditarik dan data verifikasi Anda telah dihapus.',
            array('status' => 'withdrawn')
        );
        $this->api_response->ok(array('status' => 'withdrawn') + $this->status_payload($user_id));
    }

    private function submission_error($code)
    {
        $messages = array(
            'already_verified' => 'Identitas Anda sudah terverifikasi.',
            'already_pending' => 'Pengajuan Anda masih menunggu peninjauan.',
            'cooldown' => 'Anda dapat mengajukan ulang setelah 24 jam.',
            'attempts_exceeded' => 'Batas percobaan verifikasi sudah tercapai. Hubungi dukungan.',
            'nik_taken' => 'NIK ini sudah terdaftar pada akun lain.',
            'invalid_nik' => 'NIK harus terdiri dari 16 angka.',
            'invalid_document_number' => 'Nomor identitas tidak valid. NIK harus 16 angka; nomor SIM 8–20 angka.',
            'invalid_name' => 'Nama sesuai KTP wajib diisi (2–120 karakter).',
            'invalid_media' => 'Foto KTP dan selfie memegang KTP wajib diunggah.',
            'server_error' => 'Pengajuan gagal disimpan. Coba lagi.',
        );
        $message = isset($messages[$code]) ? $messages[$code] : 'Pengajuan tidak valid.';
        $status = in_array($code, array('already_verified', 'already_pending'), TRUE) ? 409 : 422;
        if ($code === 'cooldown') {
            $status = 429;
        }
        $this->api_response->error($code, $message, $status);
    }

    private function status_payload($user_id)
    {
        $user_id = (int) $user_id;
        $user = $this->sek_user_model->find($user_id);
        $status = is_array($user) && !empty($user['identity_status'])
            ? (string) $user['identity_status'] : 'none';
        $identity = $this->sek_identity_model->identity_for_user($user_id);
        $last = $this->sek_identity_model->latest_for_user($user_id);
        $cooldown = $this->sek_identity_model->cooldown_seconds($user_id);
        $attempts = (int) $this->db->where('user_id', $user_id)
            ->where('status', 'rejected')
            ->count_all_results('sek_verification');
        $can_submit = $status !== 'verified'
            && $status !== 'pending'
            && $cooldown === 0
            && $attempts < 3;
        $payload = array(
            'identity_status' => $status,
            'verified' => $status === 'verified',
            'verified_at' => is_array($identity)
                ? $this->utc($identity['verified_at']) : NULL,
            'can_submit' => $can_submit,
            'attempts' => $attempts,
            'max_attempts' => 3,
            'cooldown_seconds' => $cooldown,
            'policy_version' => $this->sek_identity_model::POLICY_VERSION,
            'last_submission' => NULL,
        );
        if (is_array($last)) {
            $payload['last_submission'] = array(
                'verification_id' => (int) $last['verification_id'],
                'status' => (string) $last['status'],
                'full_name' => (string) $last['full_name'],
                'document_type' => isset($last['document_type']) ? (string) $last['document_type'] : 'ktp',
                'nik_masked' => (string) $last['nik_masked'],
                'submitted_at' => $this->utc($last['submitted_at']),
                'reviewed_at' => $this->utc($last['reviewed_at']),
                'reject_code' => $last['reject_code'],
                'reject_reason' => $last['reject_reason'],
            );
        }
        return $payload;
    }
}
