<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Geofenced attendance settings and staff payroll. */
class Sek_payroll extends Sek_api_base
{
    /** GET/POST /accounts/{id}/attendance-settings */
    public function settings($account_id = 0)
    {
        if (!$this->require_auth()) return;
        $account = $this->manager_account((int) $account_id);
        if ($account === NULL) return;
        $method = strtoupper((string) $this->input->method(TRUE));
        if ($method === 'POST') {
            $body = $this->body();
            if ($body === NULL) return;
            $lat = isset($body['lat']) && is_numeric($body['lat']) ? (float) $body['lat'] : NULL;
            $lng = isset($body['lng']) && is_numeric($body['lng']) ? (float) $body['lng'] : NULL;
            $radius = isset($body['radius_m']) && is_numeric($body['radius_m'])
                ? max(20, min(5000, (int) $body['radius_m'])) : 150;
            if (($lat === NULL) !== ($lng === NULL)) {
                $this->api_response->error('validation_error', 'lat/lng harus diisi berpasangan.', 422);
                return;
            }
            $this->db->where('account_id', (int) $account_id)->update('sek_account', array(
                'attendance_lat' => $lat,
                'attendance_lng' => $lng,
                'attendance_radius_m' => $radius,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ));
            $account = $this->sek_account_model->find((int) $account_id);
        } elseif ($method !== 'GET') {
            $this->api_response->error('method_not_allowed', 'Metode tidak didukung.', 405);
            return;
        }
        $this->api_response->ok(array(
            'lat' => isset($account['attendance_lat']) && $account['attendance_lat'] !== NULL ? (float) $account['attendance_lat'] : NULL,
            'lng' => isset($account['attendance_lng']) && $account['attendance_lng'] !== NULL ? (float) $account['attendance_lng'] : NULL,
            'radius_m' => (int) ($account['attendance_radius_m'] ?? 150),
            'enabled' => isset($account['attendance_lat']) && $account['attendance_lat'] !== NULL,
        ));
    }

    /** GET/POST /accounts/{id}/payroll */
    public function index($account_id = 0)
    {
        if (!$this->require_auth()) return;
        $account = $this->manager_account((int) $account_id);
        if ($account === NULL) return;
        $method = strtoupper((string) $this->input->method(TRUE));
        if ($method === 'GET') {
            $rows = $this->db->select('p.*, u.display_name')
                ->from('sek_payroll p')
                ->join('sek_user u', 'u.user_id = p.user_id', 'left')
                ->where('p.account_id', (int) $account_id)
                ->order_by('p.payroll_id', 'DESC')->limit(100)->get()->result_array();
            $data = array();
            foreach ($rows as $row) $data[] = $this->payload($row);
            $this->api_response->ok(array('data' => $data, 'currency' => (string) ($account['currency_code'] ?? 'IDR')));
            return;
        }
        if ($method !== 'POST') {
            $this->api_response->error('method_not_allowed', 'Metode tidak didukung.', 405);
            return;
        }
        $body = $this->body();
        if ($body === NULL) return;
        $user_id = isset($body['user_id']) ? (int) $body['user_id'] : 0;
        $member = $this->db->where('account_id', (int) $account_id)->where('user_id', $user_id)
            ->limit(1)->get('sek_account_member')->row_array();
        if (!is_array($member)) {
            $this->api_response->error('validation_error', 'Staf tidak ditemukan di akun ini.', 422);
            return;
        }
        $start = trim((string) ($body['period_start'] ?? ''));
        $end = trim((string) ($body['period_end'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)
            || strtotime($start) === FALSE || strtotime($end) === FALSE || strtotime($start) > strtotime($end)) {
            $this->api_response->error('validation_error', 'Periode payroll tidak valid.', 422);
            return;
        }
        $hourly = isset($body['hourly_rate']) && is_numeric($body['hourly_rate']) ? max(0.0, (float) $body['hourly_rate']) : 0.0;
        $bonus = isset($body['bonus']) && is_numeric($body['bonus']) ? max(0.0, (float) $body['bonus']) : 0.0;
        $deduction = isset($body['deduction']) && is_numeric($body['deduction']) ? max(0.0, (float) $body['deduction']) : 0.0;
        $note = trim((string) ($body['note'] ?? ''));
        $payNow = !empty($body['paid']);
        $range_start = $start . ' 00:00:00';
        $range_end = $end . ' 23:59:59';
        $shifts = $this->db->where('account_id', (int) $account_id)->where('user_id', $user_id)
            ->where('clock_in >=', $range_start)->where('clock_in <=', $range_end)
            ->get('sek_staff_shift')->result_array();
        $seconds = 0;
        foreach ($shifts as $shift) {
            $in = strtotime((string) $shift['clock_in']);
            $out = !empty($shift['clock_out']) ? strtotime((string) $shift['clock_out']) : time();
            if ($in !== FALSE && $out !== FALSE && $out > $in) $seconds += ($out - $in);
        }
        $hours = round($seconds / 3600, 2);
        $comm = $this->db->select('COALESCE(SUM(staff_commission),0) AS total', FALSE)
            ->where('provider_account_id', (int) $account_id)
            ->where('staff_user_id', $user_id)
            ->where('status', 'completed')
            ->where('COALESCE(completed_at, updated_at) >=', $range_start)
            ->where('COALESCE(completed_at, updated_at) <=', $range_end)
            ->get('sek_order')->row_array();
        $commission = is_array($comm) ? round((float) $comm['total'], 2) : 0.0;
        $total = round(max(0.0, $hours * $hourly + $commission + $bonus - $deduction), 2);
        $now = gmdate('Y-m-d H:i:s');
        $this->db->trans_start();
        $this->db->insert('sek_payroll', array(
            'account_id' => (int) $account_id,
            'user_id' => $user_id,
            'period_start' => $start,
            'period_end' => $end,
            'hours' => $hours,
            'hourly_rate' => round($hourly, 2),
            'commission_total' => $commission,
            'bonus' => round($bonus, 2),
            'deduction' => round($deduction, 2),
            'total' => $total,
            'note' => $note !== '' ? mb_substr($note, 0, 300) : NULL,
            'status' => 'draft',
            'created_by_user_id' => (int) $this->api_auth->user_id(),
            'created_at' => $now,
        ));
        $payroll_id = (int) $this->db->insert_id();
        if ($payNow) {
            $this->mark_paid($payroll_id, (int) $account_id);
        }
        $this->db->trans_complete();
        if (!$this->db->trans_status()) {
            $this->api_response->error('server_error', 'Payroll gagal dibuat.', 500);
            return;
        }
        $row = $this->db->select('p.*, u.display_name')->from('sek_payroll p')
            ->join('sek_user u', 'u.user_id = p.user_id', 'left')
            ->where('p.payroll_id', $payroll_id)->limit(1)->get()->row_array();
        $this->api_response->json(array('payroll' => $this->payload($row)), 201);
    }

    /** POST /payroll/{id}/pay */
    public function pay($payroll_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $row = $this->db->where('payroll_id', (int) $payroll_id)->limit(1)->get('sek_payroll')->row_array();
        if (!is_array($row)) {
            $this->api_response->error('not_found', 'Payroll tidak ditemukan.', 404);
            return;
        }
        if ($this->manager_account((int) $row['account_id']) === NULL) return;
        if ((string) $row['status'] === 'paid') {
            $this->api_response->error('conflict', 'Payroll sudah dibayar.', 409);
            return;
        }
        $this->db->trans_start();
        $this->mark_paid((int) $payroll_id, (int) $row['account_id']);
        $this->db->trans_complete();
        if (!$this->db->trans_status()) {
            $this->api_response->error('server_error', 'Status payroll gagal diperbarui.', 500);
            return;
        }
        $fresh = $this->db->select('p.*, u.display_name')->from('sek_payroll p')
            ->join('sek_user u', 'u.user_id = p.user_id', 'left')
            ->where('p.payroll_id', (int) $payroll_id)->limit(1)->get()->row_array();
        $this->api_response->ok(array('payroll' => $this->payload($fresh)));
    }

    private function mark_paid($payroll_id, $account_id)
    {
        $row = $this->db->where('payroll_id', (int) $payroll_id)->limit(1)->get('sek_payroll')->row_array();
        if (!is_array($row)) return;
        $now = gmdate('Y-m-d H:i:s');
        $this->db->where('payroll_id', (int) $payroll_id)->update('sek_payroll', array(
            'status' => 'paid',
            'paid_at' => $now,
        ));
        if ((float) $row['total'] > 0) {
            $user = $this->db->select('display_name')->where('user_id', (int) $row['user_id'])
                ->limit(1)->get('sek_user')->row_array();
            $this->db->insert('sek_business_expense', array(
                'account_id' => (int) $account_id,
                'expense_date' => gmdate('Y-m-d'),
                'category' => 'payroll',
                'amount' => round((float) $row['total'], 2),
                'note' => 'Payroll ' . (string) ($user['display_name'] ?? '') . ' ' . (string) $row['period_start'] . ' s/d ' . (string) $row['period_end'],
                'created_by' => (int) $this->api_auth->user_id(),
                'created_at' => $now,
            ));
        }
    }

    private function manager_account($account_id)
    {
        $account = $this->sek_account_model->find((int) $account_id);
        $role = is_array($account)
            ? $this->sek_account_model->member_role((int) $account_id, (int) $this->api_auth->user_id())
            : NULL;
        if (!is_array($account) || !in_array($role, array('owner', 'manager'), TRUE)
            || (string) $account['type_code'] === 'personal') {
            $this->api_response->error('forbidden', 'Akses usaha ditolak.', 403);
            return NULL;
        }
        return $account;
    }

    private function payload($row)
    {
        return array(
            'payroll_id' => (int) $row['payroll_id'],
            'user_id' => (int) $row['user_id'],
            'display_name' => (string) ($row['display_name'] ?? ''),
            'period_start' => (string) $row['period_start'],
            'period_end' => (string) $row['period_end'],
            'hours' => (float) $row['hours'],
            'hourly_rate' => (float) $row['hourly_rate'],
            'commission_total' => (float) $row['commission_total'],
            'bonus' => (float) $row['bonus'],
            'deduction' => (float) $row['deduction'],
            'total' => (float) $row['total'],
            'note' => isset($row['note']) ? $row['note'] : NULL,
            'status' => (string) $row['status'],
            'created_at' => $this->utc($row['created_at']),
            'paid_at' => !empty($row['paid_at']) ? $this->utc($row['paid_at']) : NULL,
        );
    }
}
