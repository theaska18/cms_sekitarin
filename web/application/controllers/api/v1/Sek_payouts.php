<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/**
 * User-level earnings and payout requests.
 *
 * Earnings from every driver/courier business account owned by the signed-in
 * user are aggregated into one balance, and a payout covers all of them.
 */
class Sek_payouts extends Sek_api_base
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('sek_ledger_model');
        $this->load->model('sek_security_model');
    }

    /** Supported payout banks (code => display name). */
    public function banks()
    {
        if (!$this->require_method('GET') || !$this->require_auth()) {
            return;
        }
        $data = array();
        foreach ($this->bank_list() as $code => $name) {
            $data[] = array('code' => $code, 'name' => $name);
        }
        $this->api_response->ok(array('data' => $data));
    }

    private function bank_list()
    {
        return array(
            'BCA' => 'Bank Central Asia (BCA)',
            'BNI' => 'Bank Negara Indonesia (BNI)',
            'BRI' => 'Bank Rakyat Indonesia (BRI)',
            'MANDIRI' => 'Bank Mandiri',
            'BSI' => 'Bank Syariah Indonesia (BSI)',
            'BTN' => 'Bank Tabungan Negara (BTN)',
            'CIMB' => 'CIMB Niaga',
            'PERMATA' => 'Bank Permata',
            'DANAMON' => 'Bank Danamon',
            'MAYBANK' => 'Maybank Indonesia',
            'OCBC' => 'OCBC NISP',
            'PANIN' => 'Panin Bank',
            'MEGA' => 'Bank Mega',
            'BJB' => 'Bank BJB',
            'DKI' => 'Bank DKI',
            'JATIM' => 'Bank Jatim',
            'BTPN' => 'BTPN',
            'JAGO' => 'Bank Jago',
            'SEABANK' => 'SeaBank',
            'NEO' => 'Bank Neo Commerce',
            'BLU' => 'Blu by BCA Digital',
            'UOB' => 'UOB Indonesia',
            'DANA' => 'DANA (e-wallet)',
            'OVO' => 'OVO (e-wallet)',
            'SHOPEEPAY' => 'ShopeePay (e-wallet)',
            'GOPAY' => 'GoPay (e-wallet)',
            'LINKAJA' => 'LinkAja (e-wallet)',
        );
    }

    private function business_accounts($user_id)
    {
        $rows = $this->db->select('account_id, display_name, currency_code, type_code')
            ->where('user_id', (int) $user_id)
            ->where('status', 'active')
            ->where('type_code !=', 'personal')
            ->order_by('account_id', 'ASC')
            ->get('sek_account')->result_array();
        return is_array($rows) ? $rows : array();
    }

    private function driver_account_ids($user_id)
    {
        $ids = array();
        foreach ($this->business_accounts($user_id) as $row) {
            $ids[] = (int) $row['account_id'];
        }
        return $ids;
    }

    private function primary_currency($accounts)
    {
        foreach ($accounts as $row) {
            if (strtoupper((string) ($row['currency_code'] ?? 'IDR')) === 'IDR') {
                return 'IDR';
            }
        }
        return $accounts ? strtoupper((string) ($accounts[0]['currency_code'] ?? 'IDR')) : 'IDR';
    }

    public function earnings()
    {
        if (!$this->require_method('GET') || !$this->require_auth()) {
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        $this->load->model('sek_wallet_model');
        $accounts = $this->business_accounts($user_id);
        $ids = array();
        foreach ($accounts as $row) {
            $ids[] = (int) $row['account_id'];
        }
        $currency = $this->primary_currency($accounts);
        $balance = $this->sek_wallet_model->balance($user_id, $currency);
        $limit = $this->sek_wallet_model->debt_limit($currency);
        $pending_row = $this->db->select('COALESCE(SUM(amount),0) AS total')
            ->where('user_id', $user_id)->where('status', 'pending')
            ->get('sek_payout')->row_array();
        $paid_row = $this->db->select('COALESCE(SUM(amount),0) AS total')
            ->where('user_id', $user_id)->where('status', 'paid')
            ->get('sek_payout')->row_array();
        $summary = array(
            'available' => $balance,
            'processing' => is_array($pending_row) ? (float) $pending_row['total'] : 0,
            'paid' => is_array($paid_row) ? (float) $paid_row['total'] : 0,
            'currency' => $currency,
            'debt' => $balance < 0 ? -$balance : 0.0,
            'debt_limit' => $limit,
            'can_accept_cash' => $balance >= (-1.0 * $limit) - 0.0001,
        );
        // Per-account contribution from wallet entries in primary currency.
        $account_rows = array();
        foreach ($accounts as $acc) {
            $sum = $this->db->select('COALESCE(SUM(delta),0) AS total')
                ->where('user_id', $user_id)
                ->where('account_id', (int) $acc['account_id'])
                ->where('currency_code', $currency)
                ->get('sek_wallet_entry')->row_array();
            $account_rows[] = array(
                'account_id' => (int) $acc['account_id'],
                'display_name' => (string) $acc['display_name'],
                'currency_code' => (string) ($acc['currency_code'] ?? 'IDR'),
                'available' => is_array($sum) ? (float) $sum['total'] : 0.0,
            );
        }
        // Balance history only shows entries still covered by the current
        // balance: once a payout is pending/paid, older entries are settled and
        // cleared from the history until new transactions arrive.
        $last_payout = $this->db->select('e.entry_id')
            ->from('sek_wallet_entry e')
            ->join('sek_payout p', 'p.payout_id = e.ref_id')
            ->where('e.user_id', $user_id)
            ->where('e.currency_code', $currency)
            ->where('e.kind', 'payout')
            ->where_in('p.status', array('pending', 'paid'))
            ->order_by('e.entry_id', 'DESC')->limit(1)
            ->get()->row_array();
        $boundary = is_array($last_payout) ? (int) $last_payout['entry_id'] : 0;
        $this->db->select('e.entry_id, e.account_id, e.delta, e.kind, e.ref_type, e.ref_id, e.memo, e.created_at, a.display_name AS account_name')
            ->from('sek_wallet_entry e')
            ->join('sek_account a', 'a.account_id = e.account_id', 'left')
            ->where('e.user_id', $user_id)
            ->where('e.currency_code', $currency)
            ->where_not_in('e.kind', array('payout', 'payout_cancel'));
        if ($boundary > 0) {
            $this->db->where('e.entry_id >', $boundary);
        }
        $entries = $this->db->order_by('e.entry_id', 'DESC')->limit(30)
            ->get()->result_array();
        $orders = array();
        foreach ($entries as $entry) {
            $delta = (float) $entry['delta'];
            $orders[] = array(
                'order_id' => (int) $entry['entry_id'],
                'label' => (string) ($entry['memo'] ?? ''),
                'kind' => (string) $entry['kind'],
                'account_name' => (string) ($entry['account_name'] ?? ''),
                'distance_m' => 0,
                'finished_at' => $this->utc($entry['created_at']),
                'payout_status' => (string) $entry['kind'],
                'amount' => $delta,
                'platform_fee' => 0,
                'net' => $delta,
            );
        }
        $payouts = $this->db->where('user_id', $user_id)
            ->order_by('payout_id', 'DESC')->limit(20)
            ->get('sek_payout')->result_array();
        $bank = $this->db->where('user_id', $user_id)->limit(1)
            ->get('sek_payout_account')->row_array();
        $this->api_response->ok(array(
            'summary' => $summary,
            'accounts' => $account_rows,
            'orders' => $orders,
            'payouts' => $this->payout_rows($payouts),
            'bank' => is_array($bank) ? array(
                'bank_code' => (string) $bank['bank_code'],
                'bank_name' => (string) $bank['bank_name'],
                'account_number' => (string) $bank['account_number'],
                'account_name' => (string) $bank['account_name'],
            ) : NULL,
            'cooling_until' => ($cooling = $this->sek_security_model->payout_cooling_until($user_id)) !== NULL ? $this->utc($cooling) : NULL,
            'min_payout' => 10000,
        ));
    }

    public function payouts()
    {
        if (!$this->require_method(array('GET', 'POST')) || !$this->require_auth()) {
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) === 'GET') {
            $payouts = $this->db->where('user_id', (int) $this->api_auth->user_id())
                ->order_by('payout_id', 'DESC')->limit(50)
                ->get('sek_payout')->result_array();
            $this->api_response->ok(array('data' => $this->payout_rows($payouts)));
            return;
        }
        $this->create_payout();
    }

    private function create_payout()
    {
        $body = $this->body();
        if (!is_array($body)) {
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        $otp = isset($body['otp']) ? trim((string) $body['otp']) : '';
        if ($otp === '' || !$this->sek_security_model->verify_otp($user_id, 'payout', $otp)) {
            $this->api_response->error('otp_required', 'Masukkan kode verifikasi email yang benar untuk mencairkan saldo.', 422);
            return;
        }
        $cooling_until = $this->sek_security_model->payout_cooling_until($user_id);
        if ($cooling_until !== NULL) {
            $this->api_response->error('payout_cooling', 'Rekening baru diubah. Pencairan dapat dilakukan 24 jam setelah perubahan terakhir.', 422);
            return;
        }
        $bank_code = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', (string) ($body['bank_code'] ?? '')), 0, 16));
        $banks = $this->bank_list();
        if (!isset($banks[$bank_code])) {
            $this->api_response->error('validation_error', 'Bank/e-wallet tidak valid.', 422);
            return;
        }
        $bank_name = $banks[$bank_code];
        $number = preg_replace('/\s+/', '', (string) ($body['account_number'] ?? ''));
        $name = trim((string) ($body['account_name'] ?? ''));
        if (!preg_match('/^[0-9]{6,40}$/', $number) || mb_strlen($name) < 2) {
            $this->api_response->error('validation_error', 'Data rekening tidak valid.', 422);
            return;
        }
        $accounts = $this->business_accounts($user_id);
        if (!$accounts) {
            $this->api_response->error('unprocessable', 'Tidak ada akun bisnis.', 422);
            return;
        }
        $currency = $this->primary_currency($accounts);
        $this->load->model('sek_wallet_model');
        $available = $this->sek_wallet_model->balance($user_id, $currency);
        if ($available <= 0) {
            $debt = $available < 0 ? -$available : 0;
            $msg = $debt > 0
                ? 'Saldo minus/hutang harus dilunasi terlebih dahulu.'
                : 'Saldo siap cair minimal Rp10.000.';
            $this->api_response->error('unprocessable', $msg, 422);
            return;
        }
        if ($available < 10000) {
            $this->api_response->error('unprocessable', 'Saldo siap cair minimal Rp10.000.', 422);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->trans_start();
        $bank = $this->db->where('user_id', $user_id)->limit(1)
            ->get('sek_payout_account')->row_array();
        $bank_row = array(
            'user_id' => $user_id,
            'bank_code' => $bank_code,
            'bank_name' => mb_substr($bank_name, 0, 80),
            'account_number' => $number,
            'account_name' => mb_substr($name, 0, 120),
            'updated_at' => $now,
        );
        if (is_array($bank)) {
            $this->db->where('payout_account_id', (int) $bank['payout_account_id'])->update('sek_payout_account', $bank_row);
        } else {
            $bank_row['created_at'] = $now;
            $this->db->insert('sek_payout_account', $bank_row);
        }
        $first_account = (int) $accounts[0]['account_id'];
        $this->db->insert('sek_payout', array(
            'user_id' => $user_id,
            'account_id' => $first_account,
            'amount' => $available,
            'fee' => 0,
            'status' => 'pending',
            'bank_code' => $bank_code,
            'bank_name' => mb_substr($bank_name, 0, 80),
            'account_number' => $number,
            'account_name' => mb_substr($name, 0, 120),
            'requested_at' => $now,
        ));
        $payout_id = (int) $this->db->insert_id();
        $this->sek_wallet_model->post(
            $user_id, $first_account, $currency, -1.0 * $available,
            'payout', 'payout', $payout_id, 'Pencairan #' . $payout_id
        );
        $this->sek_ledger_model->post('payout', $payout_id, array(
            array('account' => 'seller_payable', 'debit' => (int) round($available), 'credit' => 0),
            array('account' => 'payout_clearing', 'debit' => 0, 'credit' => (int) round($available)),
        ), 'Pencairan user #' . $user_id);
        $this->db->trans_complete();
        if (!$this->db->trans_status()) {
            $this->api_response->error('server_error', 'Gagal membuat pencairan.', 500);
            return;
        }
        $payout = $this->db->where('payout_id', $payout_id)->limit(1)->get('sek_payout')->row_array();
        $this->api_response->json(array('payout' => $this->payout_row($payout)), 201);
    }

    private function order_rows($rows)
    {
        $data = array();
        foreach ($rows as $row) {
            $data[] = array(
                'order_id' => (int) $row['order_id'],
                'label' => (string) ($row['end_label'] ?? ''),
                'kind' => (string) ($row['kind'] ?? 'chat'),
                'account_name' => (string) ($row['account_name'] ?? ''),
                'distance_m' => (int) $row['distance_m'],
                'finished_at' => $this->utc($row['finished_at']),
                'payout_status' => (string) $row['payout_status'],
                'amount' => (float) $row['amount'],
                'platform_fee' => (float) $row['platform_fee'],
                'net' => (float) $row['amount'] - (float) $row['platform_fee'],
            );
        }
        return $data;
    }

    /** Read/save/delete the saved payout bank without creating a payout. */
    public function payout_account()
    {
        if (!$this->require_auth()) {
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        $method = strtoupper((string) $this->input->method(TRUE));
        if ($method === 'GET') {
            $bank = $this->db->where('user_id', $user_id)->limit(1)
                ->get('sek_payout_account')->row_array();
            $cooling = $this->sek_security_model->payout_cooling_until($user_id);
            $this->api_response->ok(array(
                'bank' => is_array($bank) ? array(
                    'bank_code' => (string) $bank['bank_code'],
                    'bank_name' => (string) $bank['bank_name'],
                    'account_number' => (string) $bank['account_number'],
                    'account_name' => (string) $bank['account_name'],
                ) : NULL,
                'cooling_until' => $cooling !== NULL ? $this->utc($cooling) : NULL,
            ));
            return;
        }
        if ($method === 'DELETE') {
            $this->db->where('user_id', $user_id)->delete('sek_payout_account');
            $this->api_response->ok(array('deleted' => TRUE));
            return;
        }
        if ($method !== 'POST') {
            $this->api_response->error('method_not_allowed', 'Metode tidak didukung.', 405);
            return;
        }
        $body = $this->body();
        if (!is_array($body)) {
            return;
        }
        $otp = isset($body['otp']) ? trim((string) $body['otp']) : '';
        if ($otp === '' || !$this->sek_security_model->verify_otp($user_id, 'payout_account', $otp)) {
            $this->api_response->error('otp_required', 'Masukkan kode verifikasi email yang benar untuk mengubah rekening.', 422);
            return;
        }
        $bank_code = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', (string) ($body['bank_code'] ?? '')), 0, 16));
        $banks = $this->bank_list();
        if (!isset($banks[$bank_code])) {
            $this->api_response->error('validation_error', 'Bank/e-wallet tidak valid.', 422);
            return;
        }
        $number = preg_replace('/\s+/', '', (string) ($body['account_number'] ?? ''));
        $name = trim((string) ($body['account_name'] ?? ''));
        if (!preg_match('/^[0-9]{6,40}$/', $number) || mb_strlen($name) < 2) {
            $this->api_response->error('validation_error', 'Data rekening tidak valid.', 422);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $bank_row = array(
            'user_id' => $user_id,
            'bank_code' => $bank_code,
            'bank_name' => mb_substr($banks[$bank_code], 0, 80),
            'account_number' => $number,
            'account_name' => mb_substr($name, 0, 120),
            'updated_at' => $now,
        );
        $bank = $this->db->where('user_id', $user_id)->limit(1)
            ->get('sek_payout_account')->row_array();
        if (is_array($bank)) {
            $this->db->where('payout_account_id', (int) $bank['payout_account_id'])
                ->update('sek_payout_account', $bank_row);
        } else {
            $bank_row['created_at'] = $now;
            $this->db->insert('sek_payout_account', $bank_row);
        }
        $cooling = $this->sek_security_model->payout_cooling_until($user_id);
        $this->api_response->ok(array(
            'bank' => array(
                'bank_code' => $bank_code,
                'bank_name' => $banks[$bank_code],
                'account_number' => $number,
                'account_name' => $name,
            ),
            'cooling_until' => $cooling !== NULL ? $this->utc($cooling) : NULL,
        ));
    }

    /** Cancel a payout that is still waiting for admin processing. */
    public function cancel_payout($payout_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        $payout = $this->db->where('payout_id', (int) $payout_id)
            ->where('user_id', $user_id)->limit(1)->get('sek_payout')->row_array();
        if (!is_array($payout)) {
            $this->api_response->error('not_found', 'Pencairan tidak ditemukan.', 404);
            return;
        }
        if ((string) $payout['status'] !== 'pending') {
            $this->api_response->error('unprocessable', 'Pencairan sudah diproses.', 422);
            return;
        }
        $items = $this->db->where('payout_id', (int) $payout_id)
            ->get('sek_payout_item')->result_array();
        $now = gmdate('Y-m-d H:i:s');
        $this->db->trans_start();
        $chat_ids = array();
        $job_ids = array();
        foreach ($items as $item) {
            $order_id = (int) $item['order_id'];
            if ($order_id < 0) {
                $job_ids[] = abs($order_id);
            } else {
                $chat_ids[] = $order_id;
            }
        }
        if ($chat_ids) {
            $this->db->where_in('order_id', $chat_ids)->update('sek_chat_order', array(
                'payout_status' => 'pending',
                'updated_at' => $now,
            ));
        }
        if ($job_ids) {
            $this->db->where_in('job_id', $job_ids)->update('sek_broadcast_job', array(
                'payout_status' => 'pending',
            ));
        }
        $this->db->where('payout_id', (int) $payout_id)->delete('sek_payout_item');
        $this->db->where('payout_id', (int) $payout_id)->update('sek_payout', array(
            'status' => 'cancelled',
            'processed_at' => $now,
            'notes' => 'Dibatalkan pengguna',
        ));
        $accounts = $this->business_accounts($user_id);
        $currency = $this->primary_currency($accounts);
        $this->load->model('sek_wallet_model');
        $this->sek_wallet_model->post(
            $user_id,
            isset($payout['account_id']) ? (int) $payout['account_id'] : NULL,
            $currency,
            (float) $payout['amount'],
            'payout_cancel', 'payout_cancel', (int) $payout_id,
            'Pembatalan pencairan #' . (int) $payout_id
        );
        $this->db->trans_complete();
        $this->api_response->ok(array('payout_id' => (int) $payout_id, 'status' => 'cancelled'));
    }

    private function payout_rows($rows)
    {
        $data = array();
        foreach ($rows as $row) {
            $data[] = $this->payout_row($row);
        }
        return $data;
    }

    private function payout_row($row)
    {
        if (!is_array($row)) {
            return NULL;
        }
        return array(
            'payout_id' => (int) $row['payout_id'],
            'amount' => (float) $row['amount'],
            'fee' => (int) ($row['fee'] ?? 0),
            'status' => (string) $row['status'],
            'bank_name' => (string) ($row['bank_name'] ?? ''),
            'account_number' => (string) ($row['account_number'] ?? ''),
            'account_name' => (string) ($row['account_name'] ?? ''),
            'requested_at' => $this->utc($row['requested_at']),
            'processed_at' => $this->utc($row['processed_at']),
        );
    }
}
