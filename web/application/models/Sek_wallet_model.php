<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Per-user business wallet (can go negative for cash commissions). */
class Sek_wallet_model extends CI_Model
{
    public function balance($user_id, $currency = 'IDR')
    {
        $row = $this->db->where('user_id', (int) $user_id)
            ->where('currency_code', strtoupper((string) $currency))
            ->get('sek_wallet')->row_array();
        return is_array($row) ? (float) $row['balance'] : 0.0;
    }

    public function debt_limit($currency = 'IDR')
    {
        $row = $this->db->where('currency_code', strtoupper((string) $currency))
            ->where('active', 1)
            ->get('sek_debt_limit')->row_array();
        return is_array($row) ? (float) $row['max_debt'] : 0.0;
    }

    public function has_ref($ref_type, $ref_id, $kind = NULL)
    {
        $this->db->where('ref_type', $ref_type)->where('ref_id', (int) $ref_id);
        if ($kind !== NULL) {
            $this->db->where('kind', $kind);
        }
        return $this->db->count_all_results('sek_wallet_entry') > 0;
    }

    public function post($user_id, $account_id, $currency, $delta, $kind, $ref_type, $ref_id, $memo = '')
    {
        $user_id = (int) $user_id;
        $currency = strtoupper(trim((string) $currency));
        if ($currency === '') {
            $currency = 'IDR';
        }
        $delta = round((float) $delta, 2);
        if ($user_id <= 0 || $delta == 0.0) {
            return $this->balance($user_id, $currency);
        }
        $now = gmdate('Y-m-d H:i:s');
        $row = $this->db->where('user_id', $user_id)
            ->where('currency_code', $currency)->get('sek_wallet')->row_array();
        if (is_array($row)) {
            $this->db->set('balance', 'balance + ' . $delta, FALSE)
                ->set('updated_at', $now)
                ->where('user_id', $user_id)
                ->where('currency_code', $currency)
                ->update('sek_wallet');
        } else {
            $this->db->insert('sek_wallet', array(
                'user_id' => $user_id,
                'currency_code' => $currency,
                'balance' => $delta,
                'updated_at' => $now,
            ));
        }
        $this->db->insert('sek_wallet_entry', array(
            'user_id' => $user_id,
            'account_id' => $account_id !== NULL ? (int) $account_id : NULL,
            'currency_code' => $currency,
            'delta' => $delta,
            'kind' => (string) $kind,
            'ref_type' => $ref_type,
            'ref_id' => $ref_id !== NULL ? (int) $ref_id : NULL,
            'memo' => mb_substr((string) $memo, 0, 255),
            'created_at' => $now,
        ));
        return $this->balance($user_id, $currency);
    }

    /**
     * Ensure exactly one canonical wallet entry for a ref (order/job).
     * Cash = -fee only; transfer = net earning. Balance may go negative (debt).
     */
    public function settle_ref($user_id, $account_id, $currency, $kind, $delta, $ref_type, $ref_id, $memo = '')
    {
        $user_id = (int) $user_id;
        $ref_id = (int) $ref_id;
        if ($user_id <= 0) {
            return 0.0;
        }
        $currency = strtoupper(trim((string) $currency));
        if ($currency === '') {
            $currency = 'IDR';
        }
        $delta = round((float) $delta, 2);
        $existing = $this->db
            ->where('user_id', $user_id)
            ->where('currency_code', $currency)
            ->where('ref_type', $ref_type)
            ->where('ref_id', $ref_id)
            ->get('sek_wallet_entry')->result_array();
        $old_sum = 0.0;
        foreach ($existing as $row) {
            $old_sum += (float) $row['delta'];
        }
        if (count($existing) === 1
            && (string) $existing[0]['kind'] === (string) $kind
            && abs((float) $existing[0]['delta'] - $delta) < 0.005) {
            return $this->balance($user_id, $currency);
        }
        $adjust = round($delta - $old_sum, 2);
        $now = gmdate('Y-m-d H:i:s');
        if (abs($adjust) > 0.004) {
            $row = $this->db->where('user_id', $user_id)
                ->where('currency_code', $currency)
                ->get('sek_wallet')->row_array();
            if (is_array($row)) {
                $this->db->set('balance', 'balance + ' . $adjust, FALSE)
                    ->set('updated_at', $now)
                    ->where('user_id', $user_id)
                    ->where('currency_code', $currency)
                    ->update('sek_wallet');
            } else {
                $this->db->insert('sek_wallet', array(
                    'user_id' => $user_id,
                    'currency_code' => $currency,
                    'balance' => $adjust,
                    'updated_at' => $now,
                ));
            }
        }
        if ($existing) {
            $this->db->where('user_id', $user_id)
                ->where('currency_code', $currency)
                ->where('ref_type', $ref_type)
                ->where('ref_id', $ref_id)
                ->delete('sek_wallet_entry');
        }
        if (abs($delta) > 0.004) {
            $this->db->insert('sek_wallet_entry', array(
                'user_id' => $user_id,
                'account_id' => $account_id !== NULL ? (int) $account_id : NULL,
                'currency_code' => $currency,
                'delta' => $delta,
                'kind' => (string) $kind,
                'ref_type' => $ref_type,
                'ref_id' => $ref_id,
                'memo' => mb_substr((string) $memo, 0, 255),
                'created_at' => $now,
            ));
        }
        return $this->balance($user_id, $currency);
    }

    /** Chat order (driver): transfer = net earning, cash = -fee once completed. */
    public function settle_chat_order($order_id)
    {
        $order_id = (int) $order_id;
        $order = $this->db->where('order_id', $order_id)->limit(1)
            ->get('sek_chat_order')->row_array();
        if (!is_array($order) || (string) ($order['status'] ?? '') !== 'selesai') {
            return 0.0;
        }
        $driver = $this->db->select('user_id')
            ->where('account_id', (int) $order['driver_account_id'])
            ->get('sek_account')->row_array();
        $user_id = is_array($driver) ? (int) $driver['user_id'] : 0;
        if ($user_id <= 0) {
            return 0.0;
        }
        $amount = (float) ($order['driver_price'] ?? 0);
        if ($amount <= 0) {
            $amount = (float) ($order['requester_price'] ?? 0);
        }
        if ($amount <= 0) {
            return 0.0;
        }
        $fee = (float) ($order['platform_fee'] ?? 0);
        $payment = $this->db->where('order_id', $order_id)
            ->where('status', 'paid')
            ->where('channel IS NOT NULL', NULL, FALSE)
            ->order_by('payment_id', 'DESC')->limit(1)
            ->get('sek_payment')->row_array();
        $transfer = is_array($payment);
        $paid = (string) ($order['payment_status'] ?? 'unpaid') === 'paid';
        $kind = 'cash_commission';
        $delta = 0.0;
        if ($transfer) {
            $kind = 'earning';
            $delta = round($amount - $fee, 2);
        } elseif ($paid) {
            $kind = 'cash_commission';
            $delta = -1.0 * round($fee, 2);
        }
        $memo = $kind === 'earning'
            ? 'Pendapatan order #' . $order_id
            : 'Komisi order cash #' . $order_id;
        $result = $this->settle_ref(
            $user_id,
            (int) $order['driver_account_id'],
            'IDR',
            $kind,
            $delta,
            'chat_order',
            $order_id,
            $memo
        );
        $this->award_affiliate((int) ($order['requester_user_id'] ?? 0), $fee, 'IDR', 'chat_order', $order_id);
        return $result;
    }

    /** Broadcast job: transfer = net earning, cash = -fee once completed & paid. */
    public function settle_broadcast_job($job_id)
    {
        $job_id = (int) $job_id;
        $job = $this->db->where('job_id', $job_id)->limit(1)
            ->get('sek_broadcast_job')->row_array();
        if (!is_array($job) || (string) ($job['status'] ?? '') !== 'selesai') {
            return 0.0;
        }
        $user_id = (int) ($job['driver_user_id'] ?? 0);
        if ($user_id <= 0) {
            return 0.0;
        }
        $amount = (float) ($job['price'] ?? 0);
        if ($amount <= 0) {
            return 0.0;
        }
        $fee = (float) ($job['platform_fee'] ?? 0);
        $paid = (string) ($job['payment_status'] ?? 'unpaid') === 'paid';
        $payment = $this->db->where('job_id', $job_id)
            ->where('status', 'paid')
            ->where('channel IS NOT NULL', NULL, FALSE)
            ->order_by('payment_id', 'DESC')->limit(1)
            ->get('sek_payment')->row_array();
        $transfer = is_array($payment)
            || ($paid && (string) ($job['payment_method'] ?? 'cash') === 'transfer');
        $kind = 'cash_commission';
        $delta = 0.0;
        if (!$paid) {
            $kind = 'cash_commission';
            $delta = 0.0;
        } elseif ($transfer) {
            $kind = 'earning';
            $delta = round($amount - $fee, 2);
        } else {
            $kind = 'cash_commission';
            $delta = -1.0 * round($fee, 2);
        }
        $memo = $kind === 'earning'
            ? 'Pendapatan order #' . $job_id
            : 'Komisi order cash #' . $job_id;
        $result = $this->settle_ref(
            $user_id,
            isset($job['driver_account_id']) && $job['driver_account_id'] !== NULL
                ? (int) $job['driver_account_id'] : NULL,
            (string) ($job['currency_code'] ?? 'IDR'),
            $kind,
            $delta,
            'broadcast_job',
            $job_id,
            $memo
        );
        $this->award_affiliate((int) ($job['requester_user_id'] ?? 0), $fee, (string) ($job['currency_code'] ?? 'IDR'), 'broadcast_job', $job_id);
        return $result;
    }

    /** Marketplace order: transfer = net earning, cash = -fee once completed & paid. */
    public function settle_market_order($order_id)
    {
        $order_id = (int) $order_id;
        $order = $this->db->where('order_id', $order_id)->limit(1)
            ->get('sek_order')->row_array();
        if (!is_array($order) || (string) ($order['status'] ?? '') !== 'completed') {
            return 0.0;
        }
        $provider = $this->db->where('account_id', (int) $order['provider_account_id'])
            ->get('sek_account')->row_array();
        $owner = is_array($provider) ? (int) $provider['user_id'] : 0;
        if ($owner <= 0) {
            return 0.0;
        }
        $base = max(0.0, (float) ($order['subtotal'] ?? 0) - (float) ($order['discount_total'] ?? 0));
        if ($base <= 0) {
            return 0.0;
        }
        $fee = (float) ($order['platform_fee'] ?? 0);
        $method = (string) ($order['payment_method'] ?? 'cash');
        $paid = (string) ($order['payment_status'] ?? 'unpaid') === 'paid';
        // Transfer earnings stay in escrow until the buyer confirms receipt
        // (or the auto-release window passes).
        if ($paid && $method !== 'cash' && empty($order['escrow_released_at'])) {
            return 0.0;
        }
        $kind = 'cash_commission';
        $delta = 0.0;
        if ($paid && $method !== 'cash') {
            $kind = 'market_earning';
            $delta = round($base - $fee, 2);
        } elseif ($paid) {
            $kind = 'cash_commission';
            $delta = -1.0 * round($fee, 2);
        }
        $code = (string) ($order['code'] ?? ('#' . $order_id));
        $memo = $kind === 'market_earning'
            ? 'Pendapatan order ' . $code
            : 'Komisi order cash ' . $code;
        $result = $this->settle_ref(
            $owner,
            (int) $order['provider_account_id'],
            (string) ($order['currency'] ?? 'IDR'),
            $kind,
            $delta,
            'market_order',
            $order_id,
            $memo
        );
        $this->award_affiliate((int) ($order['customer_user_id'] ?? 0), $fee, (string) ($order['currency'] ?? 'IDR'), 'market_order', $order_id);
        return $result;
    }

    /** Credits the affiliate who invited this customer (share of platform fee). */
    public function award_affiliate($referred_user_id, $fee, $currency, $ref_type, $ref_id)
    {
        $referred_user_id = (int) $referred_user_id;
        $fee = round((float) $fee, 2);
        if ($referred_user_id <= 0 || $fee <= 0 || !$this->db->table_exists('sek_affiliate_commission')) {
            return 0.0;
        }
        $ref = $this->db->where('referred_user_id', $referred_user_id)
            ->limit(1)->get('sek_affiliate_referral')->row_array();
        if (!is_array($ref)) return 0.0;
        $affiliate = $this->db->where('user_id', (int) $ref['affiliate_user_id'])
            ->where('active', 1)->limit(1)->get('sek_affiliate')->row_array();
        if (!is_array($affiliate)) return 0.0;
        $percent = max(0.0, min(100.0, (float) $affiliate['commission_percent']));
        $commission = round($fee * $percent / 100, 2);
        if ($commission <= 0) return 0.0;
        $exists = $this->db->where('ref_type', (string) $ref_type)
            ->where('ref_id', (int) $ref_id)
            ->count_all_results('sek_affiliate_commission');
        if ($exists > 0) return 0.0;
        $currency = strtoupper(trim((string) $currency));
        if ($currency === '') $currency = 'IDR';
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_affiliate_commission', array(
            'affiliate_user_id' => (int) $affiliate['user_id'],
            'referred_user_id' => $referred_user_id,
            'ref_type' => (string) $ref_type,
            'ref_id' => (int) $ref_id,
            'base_amount' => $fee,
            'commission' => $commission,
            'currency_code' => $currency,
            'created_at' => $now,
        ));
        $commission_id = (int) $this->db->insert_id();
        $this->post(
            (int) $affiliate['user_id'],
            NULL,
            $currency,
            $commission,
            'affiliate_commission',
            'affiliate',
            $commission_id,
            'Komisi affiliate #' . $commission_id
        );
        try {
            $this->CI =& get_instance();
            $this->CI->load->library('sek_notifier');
            $this->CI->sek_notifier->notify_user(
                (int) $affiliate['user_id'],
                'affiliate_commission',
                'Komisi affiliate masuk',
                'Anda mendapat komisi ' . $currency . ' ' . number_format($commission, 0, ',', '.') . '.',
                array('commission_id' => $commission_id)
            );
        } catch (Exception $e) {
        }
        return $commission;
    }

    /** Can a cash order/job with this commission still be accepted within the debt limit? */
    public function can_accept_cash($user_id, $currency, $fee)
    {
        $balance = $this->balance($user_id, $currency);
        $limit = $this->debt_limit($currency);
        return ($balance - (float) $fee) >= (-1.0 * $limit) - 0.0001;
    }

    public function debt_info($user_id, $currency = 'IDR')
    {
        $balance = $this->balance($user_id, $currency);
        $limit = $this->debt_limit($currency);
        return array(
            'currency' => strtoupper((string) $currency),
            'balance' => $balance,
            'debt' => $balance < 0 ? -$balance : 0.0,
            'debt_limit' => $limit,
            'can_accept_cash' => $balance >= (-1.0 * $limit) - 0.0001,
        );
    }
}
