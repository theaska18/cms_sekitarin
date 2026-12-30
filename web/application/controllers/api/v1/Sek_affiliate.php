<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Affiliate program: own code, apply a code, and commission stats. */
class Sek_affiliate extends Sek_api_base
{
    /** GET /affiliate */
    public function index()
    {
        if (!$this->require_method('GET') || !$this->require_auth()) return;
        $user_id = (int) $this->api_auth->user_id();
        $own = $this->ensure_affiliate($user_id);
        $rows = $this->db->select('r.*, u.display_name')
            ->from('sek_affiliate_referral r')
            ->join('sek_user u', 'u.user_id = r.referred_user_id', 'left')
            ->where('r.affiliate_user_id', $user_id)
            ->order_by('r.referral_id', 'DESC')->limit(100)->get()->result_array();
        $commissions = $this->db->where('affiliate_user_id', $user_id)
            ->order_by('commission_id', 'DESC')->limit(50)->get('sek_affiliate_commission')->result_array();
        $total = 0.0;
        $currency = 'IDR';
        foreach ($commissions as $c) {
            $total += (float) $c['commission'];
            $currency = (string) $c['currency_code'];
        }
        $referrals = array();
        foreach ($rows as $row) {
            $orders = (int) $this->db->where('affiliate_user_id', $user_id)
                ->where('referred_user_id', (int) $row['referred_user_id'])
                ->count_all_results('sek_affiliate_commission');
            $earned = $this->db->select('COALESCE(SUM(commission),0) AS total', FALSE)
                ->where('affiliate_user_id', $user_id)
                ->where('referred_user_id', (int) $row['referred_user_id'])
                ->get('sek_affiliate_commission')->row_array();
            $referrals[] = array(
                'referred_user_id' => (int) $row['referred_user_id'],
                'display_name' => (string) ($row['display_name'] ?? ''),
                'handle' => '',
                'orders' => $orders,
                'earned' => is_array($earned) ? (float) $earned['total'] : 0.0,
                'created_at' => $this->utc($row['created_at']),
            );
        }
        $applied = $this->db->select('r.code, a.commission_percent, a.active, r.created_at')
            ->from('sek_affiliate_referral r')
            ->join('sek_affiliate a', 'a.user_id = r.affiliate_user_id', 'inner')
            ->where('r.referred_user_id', $user_id)->limit(1)->get()->row_array();
        $base = rtrim((string) config_item('base_url'), '/');
        if ($base === '' || strpos($base, 'localhost') !== FALSE || strpos($base, '127.0.0.1') !== FALSE) {
            $base = 'https://byderr.com';
        }
        $this->api_response->ok(array(
            'code' => (string) $own['code'],
            'commission_percent' => (float) $own['commission_percent'],
            'share_url' => $base . '/?aff=' . rawurlencode((string) $own['code']),
            'invited_count' => count($referrals),
            'orders_count' => count($commissions),
            'total_earned' => round($total, 2),
            'currency' => $currency,
            'referrals' => $referrals,
            'applied' => is_array($applied) ? array(
                'code' => (string) $applied['code'],
                'commission_percent' => (float) $applied['commission_percent'],
                'created_at' => $this->utc($applied['created_at']),
            ) : NULL,
            'commissions' => array_map(function ($c) {
                return array(
                    'commission_id' => (int) $c['commission_id'],
                    'ref_type' => (string) $c['ref_type'],
                    'ref_id' => (int) $c['ref_id'],
                    'base_amount' => (float) $c['base_amount'],
                    'commission' => (float) $c['commission'],
                    'currency' => (string) $c['currency_code'],
                    'created_at' => $this->utc($c['created_at']),
                );
            }, $commissions),
        ));
    }

    /** POST /affiliate/apply — attach an affiliate code to the current user. */
    public function apply()
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $body = $this->body();
        if ($body === NULL) return;
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($body['code'] ?? '')));
        if ($code === '') {
            $this->api_response->error('validation_error', 'Kode affiliate wajib diisi.', 422);
            return;
        }
        $affiliate = $this->db->where('code', $code)->limit(1)->get('sek_affiliate')->row_array();
        if (!is_array($affiliate) || (int) $affiliate['active'] !== 1) {
            $this->api_response->error('not_found', 'Kode affiliate tidak ditemukan.', 404);
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        if ((int) $affiliate['user_id'] === $user_id) {
            $this->api_response->error('unprocessable', 'Tidak dapat memakai kode sendiri.', 422);
            return;
        }
        $existing = $this->db->where('referred_user_id', $user_id)->count_all_results('sek_affiliate_referral');
        if ($existing > 0) {
            $this->api_response->error('conflict', 'Anda sudah memakai kode affiliate.', 409);
            return;
        }
        $this->db->insert('sek_affiliate_referral', array(
            'affiliate_user_id' => (int) $affiliate['user_id'],
            'referred_user_id' => $user_id,
            'code' => $code,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ));
        $this->api_response->ok(array('applied' => TRUE, 'code' => $code));
    }

    private function ensure_affiliate($user_id)
    {
        $row = $this->db->where('user_id', (int) $user_id)->limit(1)->get('sek_affiliate')->row_array();
        if (is_array($row)) return $row;
        $now = gmdate('Y-m-d H:i:s');
        for ($i = 0; $i < 12; $i++) {
            $code = 'AFF' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 7));
            $exists = $this->db->where('code', $code)->count_all_results('sek_affiliate') > 0;
            if ($exists) continue;
            $this->db->insert('sek_affiliate', array(
                'user_id' => (int) $user_id,
                'code' => $code,
                'commission_percent' => 10.00,
                'active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ));
            return $this->db->where('user_id', (int) $user_id)->limit(1)->get('sek_affiliate')->row_array();
        }
        $this->api_response->error('server_error', 'Kode affiliate gagal dibuat.', 500);
        return NULL;
    }
}
