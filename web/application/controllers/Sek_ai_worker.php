<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Long-running AI queue worker.
 *
 * Run from the CLI (container):
 *   php /var/www/html/index.php sek_ai_worker run
 */
class Sek_ai_worker extends CI_Controller
{
    private $stop = FALSE;

    public function __construct()
    {
        parent::__construct();
        if (PHP_SAPI !== 'cli') {
            show_404();
        }
        $this->load->database();
        $this->load->model('sek_job_model');
        $this->load->model('sek_ai_model');
        $this->load->model('sek_identity_model');
        $this->load->model('sek_area_model');
        $this->load->model('sek_account_model');
        $this->load->library('sek_notifier');
    }

    public function run()
    {
        $once = in_array('--once', $_SERVER['argv'] ?? array(), TRUE);
        $worker = 'ai-' . gethostname() . '-' . getmypid();
        fwrite(STDOUT, '[' . gmdate('c') . '] ai worker started (' . $worker . ')' . PHP_EOL);
        $lastStale = 0;
        while (!$this->stop) {
            if (time() - $lastStale > 300) {
                $this->sek_job_model->release_stale(10);
                $lastStale = time();
            }
            $job = $this->sek_job_model->claim($worker);
            if (!is_array($job)) {
                if ($once) {
                    break;
                }
                usleep(2000000);
                continue;
            }
            try {
                $this->handle($job);
            } catch (Throwable $error) {
                fwrite(STDOUT, '[' . gmdate('c') . '] job ' . $job['job_id'] . ' failed: ' . $error->getMessage() . PHP_EOL);
                $this->sek_job_model->fail($job, $error->getMessage());
            }
            if ($once) {
                break;
            }
        }
        fwrite(STDOUT, '[' . gmdate('c') . '] ai worker stopped' . PHP_EOL);
    }

    private function handle($job)
    {
        $kind = (string) $job['kind'];
        $refId = (int) $job['ref_id'];
        fwrite(STDOUT, '[' . gmdate('c') . '] ' . $kind . ' #' . $refId . ' (attempt ' . (int) $job['attempts'] . ')' . PHP_EOL);
        if ($kind === 'identity_verification') {
            $this->handle_identity($job, $refId);
            return;
        }
        if ($kind === 'area_report') {
            $this->handle_area_report($job, $refId);
            return;
        }
        if ($kind === 'business_verification') {
            $this->handle_business_verification($job, $refId);
            return;
        }
        $this->sek_job_model->complete((int) $job['job_id'], 'skipped', 'unknown_kind');
    }

    private function handle_identity($job, $verificationId)
    {
        $verification = $this->sek_identity_model->find($verificationId);
        if (!is_array($verification) || (string) $verification['status'] !== 'pending') {
            $this->sek_job_model->complete((int) $job['job_id'], 'skipped', 'not_pending');
            return;
        }
        $ai = $this->sek_ai_model->review($verification);
        if ($ai['status'] === 'skipped') {
            $this->db->where('verification_id', $verificationId)->update('sek_verification', array('ai_status' => 'skipped'));
            $this->sek_job_model->complete((int) $job['job_id'], 'skipped', 'ai_disabled');
            return;
        }
        $this->sek_ai_model->record_result($verificationId, $ai);
        if ($ai['status'] === 'approved') {
            $this->sek_identity_model->approve($verificationId, 0);
        } elseif ($ai['status'] === 'rejected') {
            $reason = trim((string) ($ai['reason'] ?? ''));
            $this->sek_identity_model->reject($verificationId, 0, 'ai_rejected', $reason !== '' ? $reason : 'AI: identitas tidak cocok.');
        }
        $fresh = $this->sek_identity_model->find($verificationId);
        $status = is_array($fresh) ? (string) $fresh['status'] : 'pending';
        if ($status === 'approved') {
            $this->sek_notifier->notify_user((int) $verification['user_id'], 'identity_verification',
                'Identitas terverifikasi',
                'Verifikasi identitas Anda berhasil. Semua akun kini menampilkan badge terverifikasi.',
                array('status' => 'approved'));
        } elseif ($status === 'rejected') {
            $this->sek_notifier->notify_user((int) $verification['user_id'], 'identity_verification',
                'Pengajuan verifikasi ditolak',
                (string) ($fresh['reject_reason'] ?? 'Periksa kembali data dan foto Anda.'),
                array(
                    'status' => 'rejected',
                    'reject_code' => (string) ($fresh['reject_code'] ?? 'ai_rejected'),
                ));
        }
        $this->sek_job_model->complete((int) $job['job_id'], 'done');
    }

    private function handle_business_verification($job, $accountId)
    {
        $account = $this->db->where('account_id', (int) $accountId)->limit(1)
            ->get('sek_account')->row_array();
        if (!is_array($account) || (string) $account['business_verify_status'] !== 'pending') {
            $this->sek_job_model->complete((int) $job['job_id'], 'skipped', 'not_pending');
            return;
        }
        $owner = $this->db->where('user_id', (int) $account['user_id'])->limit(1)
            ->get('sek_user')->row_array();
        if (!is_array($owner)) {
            $this->sek_job_model->complete((int) $job['job_id'], 'skipped', 'owner_missing');
            return;
        }
        $requirements = $this->sek_account_model->business_verify_requirements((string) $account['type_code']);
        if (!is_array($requirements) || (string) ($requirements['kind'] ?? '') !== 'vehicle') {
            // Other business types get their own AI reviewer.
            $this->db->where('account_id', (int) $accountId)->update('sek_account', array(
                'business_ai_status' => 'skipped',
                'business_ai_reason' => 'Tipe bisnis ini belum memiliki pemeriksaan AI.',
                'business_ai_checked_at' => gmdate('Y-m-d H:i:s'),
            ));
            $this->sek_job_model->complete((int) $job['job_id'], 'skipped', 'unsupported_kind');
            return;
        }
        $ai = $this->sek_ai_model->review_business_verification($account, $owner);
        $status = (string) ($ai['status'] ?? 'error');
        $reason = trim((string) ($ai['reason'] ?? ''));
        $now = gmdate('Y-m-d H:i:s');
        $fields = array(
            'business_ai_status' => $status,
            'business_ai_score' => isset($ai['score']) && $ai['score'] !== NULL
                ? round(min(1, max(0, (float) $ai['score'])), 3) : NULL,
            'business_ai_reason' => $reason !== '' ? mb_substr($reason, 0, 255) : NULL,
            'business_ai_checked_at' => $now,
            'updated_at' => $now,
        );
        if ($status === 'approved') {
            $fields['business_verify_status'] = 'approved';
            $fields['business_verified_at'] = $now;
            $fields['business_verify_note'] = NULL;
            $fields['verified_at'] = $now;
        } elseif ($status === 'rejected') {
            $fields['business_verify_status'] = 'rejected';
            $fields['verified_at'] = NULL;
            $fields['business_verify_note'] = mb_substr(
                $reason !== '' ? $reason : 'Dokumen atau wajah tidak cocok.', 0, 255);
        }
        $this->db->where('account_id', (int) $accountId)->update('sek_account', $fields);

        if ($status === 'approved') {
            $this->sek_notifier->notify_user(
                (int) $account['user_id'],
                'business_verification',
                'Verifikasi bisnis disetujui',
                'Akun ' . (string) $account['display_name'] . ' kini berbadge hijau.',
                array('status' => 'approved', 'account_id' => (int) $accountId)
            );
        } elseif ($status === 'rejected') {
            $this->sek_notifier->notify_user(
                (int) $account['user_id'],
                'business_verification',
                'Verifikasi bisnis ditolak',
                $reason !== '' ? $reason : 'Dokumen atau foto kendaraan tidak sesuai.',
                array('status' => 'rejected', 'account_id' => (int) $accountId)
            );
        }
        $this->sek_job_model->complete(
            (int) $job['job_id'],
            $status === 'error' ? 'done' : ($status === 'skipped' ? 'skipped' : 'done')
        );
    }

    private function handle_area_report($job, $reportId)
    {
        $report = $this->db->where('report_id', (int) $reportId)->limit(1)
            ->get('sek_area_report')->row_array();
        if (!is_array($report) || (string) $report['status'] !== 'open') {
            $this->sek_job_model->complete((int) $job['job_id'], 'skipped', 'not_open');
            return;
        }
        $area = $this->sek_area_model->find((int) $report['area_id']);
        if (!is_array($area) || (string) $area['status'] !== 'active') {
            $this->db->where('report_id', (int) $reportId)->update('sek_area_report', array(
                'ai_status' => 'skipped', 'ai_reason' => 'Area sudah tidak aktif.',
                'ai_processed_at' => gmdate('Y-m-d H:i:s'),
            ));
            $this->sek_job_model->complete((int) $job['job_id'], 'skipped', 'area_inactive');
            return;
        }
        $similar = (int) $this->db->where('area_id', (int) $area['area_id'])
            ->where('status', 'open')
            ->where('reason', (string) $report['reason'])
            ->count_all_results('sek_area_report');
        $ai = $this->sek_ai_model->review_area_report($report, $area, $similar);
        $now = gmdate('Y-m-d H:i:s');
        if ($ai['status'] !== 'ok') {
            $this->db->where('report_id', (int) $reportId)->update('sek_area_report', array(
                'ai_status' => $ai['status'] === 'skipped' ? 'skipped' : 'error',
                'ai_reason' => mb_substr((string) ($ai['reason'] ?? ''), 0, 255),
                'ai_processed_at' => $now,
            ));
            $this->sek_job_model->complete((int) $job['job_id'], $ai['status'] === 'skipped' ? 'skipped' : 'done');
            return;
        }
        $action = (string) $ai['action'];
        $confidence = (float) $ai['confidence'];
        $newName = trim((string) ($ai['new_name'] ?? ''));
        $aiReason = trim((string) ($ai['reason'] ?? ''));
        $lat = (float) ($area['anchor_lat'] ?? 0);
        $lng = (float) ($area['anchor_lng'] ?? 0);
        if ($lat == 0.0 && $lng == 0.0) {
            $lat = ((float) ($area['min_lat'] ?? 0) + (float) ($area['max_lat'] ?? 0)) / 2;
            $lng = ((float) ($area['min_lng'] ?? 0) + (float) ($area['max_lng'] ?? 0)) / 2;
        }
        $applied = FALSE;
        if ($action === 'rename' && $confidence >= 0.85 && $newName !== ''
            && mb_strlen($newName) >= 3 && mb_strlen($newName) <= 120) {
            $check = $this->sek_ai_model->verify_area_name($newName, $lat, $lng, 800);
            if (!empty($check['found'])) {
                $this->db->where('area_id', (int) $area['area_id'])->update('sek_area', array(
                    'name' => $newName, 'updated_at' => $now,
                ));
                $applied = TRUE;
                $aiReason .= ' Terverifikasi di peta: ' . (string) $check['matched_name']
                    . ' (' . (int) $check['distance_m'] . ' m).';
            } else {
                $action = 'manual';
                $aiReason .= ' Nama baru tidak ditemukan di peta sekitar; perlu tinjauan admin.';
            }
        } elseif ($action === 'archive' && $confidence >= 0.90 && (string) $report['reason'] === 'missing') {
            $check = $this->sek_ai_model->verify_area_name((string) $area['name'], $lat, $lng, 300);
            if (!empty($check['found'])) {
                $action = 'manual';
                $aiReason .= ' Nama area masih ditemukan di peta sekitar; tidak diarsipkan.';
            } else {
                $this->db->where('area_id', (int) $area['area_id'])->update('sek_area', array(
                    'status' => 'archived', 'updated_at' => $now,
                ));
                $this->db->where('area_id', (int) $area['area_id'])->update('sek_account', array(
                    'area_id' => NULL, 'area_locked' => 0,
                ));
                $applied = TRUE;
            }
        } else {
            $action = $action === 'archive' ? 'manual' : $action;
        }
        $this->db->where('report_id', (int) $reportId)->update('sek_area_report', array(
            'ai_status' => $applied ? 'applied' : 'manual',
            'ai_action' => $action,
            'ai_confidence' => round(max(0, min(1, $confidence)), 3),
            'ai_reason' => mb_substr((string) ($ai['reason'] ?? ''), 0, 255),
            'ai_new_name' => $newName !== '' ? mb_substr($newName, 0, 120) : NULL,
            'ai_processed_at' => $now,
            'status' => $applied ? 'resolved' : 'open',
            'resolved_at' => $applied ? $now : NULL,
        ));
        if ($applied && (int) $similar > 1) {
            $this->db->where('area_id', (int) $area['area_id'])
                ->where('status', 'open')
                ->update('sek_area_report', array('status' => 'resolved', 'resolved_at' => $now));
        }
        $this->sek_job_model->complete((int) $job['job_id'], 'done');
    }
}
