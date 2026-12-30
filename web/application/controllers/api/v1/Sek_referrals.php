<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Friend referral codes: invite new users and earn wallet credit. */
class Sek_referrals extends Sek_api_base
{
    private $reward = 10000.0;
    private $currency = 'IDR';

    /** GET /referrals — own code, stats and invited users. */
    public function index()
    {
        if (!$this->require_method('GET') || !$this->require_auth()) return;
        $user_id = (int) $this->api_auth->user_id();
        $code = $this->ensure_code($user_id);
        $this->settle_pending($user_id);
        $rows = $this->db->query(
            'SELECT r.*, u.display_name, u.handle FROM sek_referral r
             LEFT JOIN sek_user u ON u.user_id = r.referred_user_id
             WHERE r.referrer_user_id = ? ORDER BY r.referral_id DESC LIMIT 100',
            array($user_id)
        )->result_array();
        $data = array();
        $rewarded = 0;
        $total = 0.0;
        foreach ($rows as $row) {
            if ((string) $row['status'] === 'rewarded') {
                $rewarded++;
                $total += (float) $row['reward_amount'];
            }
            $data[] = array(
                'referral_id' => (int) $row['referral_id'],
                'display_name' => (string) ($row['display_name'] ?? ''),
                'handle' => (string) ($row['handle'] ?? ''),
                'status' => (string) $row['status'],
                'reward_amount' => (float) $row['reward_amount'],
                'currency' => (string) $row['currency'],
                'created_at' => $this->utc($row['created_at']),
                'rewarded_at' => $row['rewarded_at'] !== NULL ? $this->utc($row['rewarded_at']) : NULL,
            );
        }
        $this->api_response->ok(array(
            'code' => $code,
            'reward_amount' => $this->reward,
            'currency' => $this->currency,
            'invited_count' => count($rows),
            'rewarded_count' => $rewarded,
            'total_reward' => round($total, 2),
            'data' => $data,
        ));
    }

    /** POST /referrals/apply — attach an invite code after registration. */
    public function apply()
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $body = $this->body();
        if ($body === NULL) return;
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($body['code'] ?? '')));
        if ($code === '') {
            $this->api_response->error('validation_error', 'Kode undangan wajib diisi.', 422);
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        $user = $this->db->where('user_id', $user_id)->limit(1)->get('sek_user')->row_array();
        if (!is_array($user)) {
            $this->api_response->error('not_found', 'Pengguna tidak ditemukan.', 404);
            return;
        }
        if (!empty($user['referred_by_user_id'])) {
            $this->api_response->error('conflict', 'Anda sudah memakai kode undangan.', 409);
            return;
        }
        $referrer = $this->db->where('referral_code', $code)->limit(1)->get('sek_user')->row_array();
        if (!is_array($referrer)) {
            $this->api_response->error('not_found', 'Kode undangan tidak ditemukan.', 404);
            return;
        }
        if ((int) $referrer['user_id'] === $user_id) {
            $this->api_response->error('unprocessable', 'Tidak dapat memakai kode sendiri.', 422);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->where('user_id', $user_id)->update('sek_user', array(
            'referred_by_user_id' => (int) $referrer['user_id'],
        ));
        $existing = $this->db->where('referred_user_id', $user_id)->count_all_results('sek_referral');
        if (!$existing) {
            $this->db->insert('sek_referral', array(
                'referrer_user_id' => (int) $referrer['user_id'],
                'referred_user_id' => $user_id,
                'code' => $code,
                'status' => 'pending',
                'reward_amount' => 0,
                'currency' => $this->currency,
                'created_at' => $now,
            ));
        }
        $this->api_response->ok(array('applied' => TRUE));
    }

    private function ensure_code($user_id)
    {
        $row = $this->db->select('referral_code')->where('user_id', $user_id)->limit(1)
            ->get('sek_user')->row_array();
        $code = is_array($row) && !empty($row['referral_code']) ? (string) $row['referral_code'] : '';
        if ($code !== '') return $code;
        for ($i = 0; $i < 10; $i++) {
            $candidate = strtoupper(substr(bin2hex(random_bytes(5)), 0, 8));
            $exists = $this->db->where('referral_code', $candidate)->count_all_results('sek_user') > 0;
            if ($exists) continue;
            $this->db->where('user_id', $user_id)->update('sek_user', array('referral_code' => $candidate));
            return $candidate;
        }
        $fallback = 'U' . strtoupper(substr(bin2hex(random_bytes(5)), 0, 7));
        $this->db->where('user_id', $user_id)->update('sek_user', array('referral_code' => $fallback));
        return $fallback;
    }

    /** Rewards pending referrals once the invited user completes a paid order. */
    private function settle_pending($referrer_user_id)
    {
        $rows = $this->db->where('referrer_user_id', (int) $referrer_user_id)
            ->where('status', 'pending')->get('sek_referral')->result_array();
        if (!$rows) return;
        $this->load->model('sek_wallet_model');
        $this->load->library('sek_notifier');
        foreach ($rows as $row) {
            $referred = (int) $row['referred_user_id'];
            $order = $this->db->select('order_id')->from('sek_order')
                ->where('customer_user_id', $referred)->where('status', 'completed')
                ->where('payment_status', 'paid')->limit(1)->get()->row_array();
            $job = NULL;
            if (!is_array($order)) {
                $job = $this->db->select('job_id')->from('sek_broadcast_job')
                    ->where('requester_user_id', $referred)->where('status', 'selesai')
                    ->where('payment_status', 'paid')->limit(1)->get()->row_array();
            }
            if (!is_array($order) && !is_array($job)) continue;
            $now = gmdate('Y-m-d H:i:s');
            $this->db->where('referral_id', (int) $row['referral_id'])
                ->where('status', 'pending')->update('sek_referral', array(
                    'status' => 'rewarded',
                    'reward_amount' => $this->reward,
                    'rewarded_at' => $now,
                ));
            if ($this->db->affected_rows() < 1) continue;
            $this->sek_wallet_model->post(
                (int) $referrer_user_id,
                NULL,
                $this->currency,
                $this->reward,
                'referral_reward',
                'referral',
                (int) $row['referral_id'],
                'Hadiah undangan teman'
            );
            $this->sek_notifier->notify_user(
                (int) $referrer_user_id,
                'referral_reward',
                'Hadiah undangan teman',
                'Anda mendapat saldo Rp ' . number_format($this->reward, 0, ',', '.') . ' dari undangan yang berhasil.',
                array('referral_id' => (int) $row['referral_id'])
            );
        }
    }
}
