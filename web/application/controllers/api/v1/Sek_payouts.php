<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Driver/courier earnings and payout requests (manual admin transfer first). */
class Sek_payouts extends Sek_api_base
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('sek_ledger_model');
    }

    private function account_for($account_id)
    {
        $account = $this->sek_account_model->find((int) $account_id);
        if (!is_array($account) || (string) $account['status'] === 'archived') {
            $this->api_response->error('not_found', 'Akun tidak ditemukan.', 404);
            return NULL;
        }
        if ($this->sek_account_model->member_role((int) $account_id, (int) $this->api_auth->user_id()) === NULL) {
            $this->api_response->error('forbidden', 'Tidak berhak pada akun ini.', 403);
            return NULL;
        }
        return $account;
    }

    public function earnings($account_id = 0)
    {
        if (!$this->require_method('GET') || !$this->require_auth()) {
            return;
        }
        $account = $this->account_for($account_id);
        if ($account === NULL) {
            return;
        }
        $row = $this->db->query(
            "SELECT COALESCE(SUM(CASE WHEN payout_status = 'pending' THEN COALESCE(driver_price,requester_price,0) - platform_fee ELSE 0 END),0) AS available, "
            . "COALESCE(SUM(CASE WHEN payout_status = 'requested' THEN COALESCE(driver_price,requester_price,0) - platform_fee ELSE 0 END),0) AS processing, "
            . "COALESCE(SUM(CASE WHEN payout_status = 'paid' THEN COALESCE(driver_price,requester_price,0) - platform_fee ELSE 0 END),0) AS paid "
            . "FROM sek_chat_order WHERE driver_account_id = ? AND status = 'selesai' AND payment_status = 'paid'",
            array((int) $account_id)
        )->row_array();
        $summary = array(
            'available' => is_array($row) ? (int) $row['available'] : 0,
            'processing' => is_array($row) ? (int) $row['processing'] : 0,
            'paid' => is_array($row) ? (int) $row['paid'] : 0,
        );
        $orders = $this->db->select('o.order_id, o.end_label, o.distance_m, o.finished_at, o.payout_status, '
                . 'COALESCE(o.driver_price,o.requester_price,0) AS amount, o.platform_fee')
            ->from('sek_chat_order o')
            ->where('o.driver_account_id', (int) $account_id)
            ->where('o.status', 'selesai')->where('o.payment_status', 'paid')
            ->order_by('o.order_id', 'DESC')->limit(20)
            ->get()->result_array();
        $payouts = $this->db->where('account_id', (int) $account_id)
            ->order_by('payout_id', 'DESC')->limit(20)
            ->get('sek_payout')->result_array();
        $bank = $this->db->where('user_id', (int) $this->api_auth->user_id())->limit(1)
            ->get('sek_payout_account')->row_array();
        $this->api_response->ok(array(
            'summary' => $summary,
            'orders' => $this->order_rows($orders),
            'payouts' => $this->payout_rows($payouts),
            'bank' => is_array($bank) ? array(
                'bank_code' => (string) $bank['bank_code'],
                'bank_name' => (string) $bank['bank_name'],
                'account_number' => (string) $bank['account_number'],
                'account_name' => (string) $bank['account_name'],
            ) : NULL,
            'min_payout' => 10000,
        ));
    }

    public function payouts($account_id = 0)
    {
        if (!$this->require_method(array('GET', 'POST')) || !$this->require_auth()) {
            return;
        }
        $account = $this->account_for($account_id);
        if ($account === NULL) {
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) === 'GET') {
            $payouts = $this->db->where('account_id', (int) $account_id)
                ->order_by('payout_id', 'DESC')->limit(50)
                ->get('sek_payout')->result_array();
            $this->api_response->ok(array('data' => $this->payout_rows($payouts)));
            return;
        }
        $this->create_payout($account);
    }

    private function create_payout($account)
    {
        $body = $this->body();
        if (!is_array($body)) {
            return;
        }
        $bank_code = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', (string) ($body['bank_code'] ?? '')), 0, 16));
        $bank_name = trim((string) ($body['bank_name'] ?? ''));
        $number = preg_replace('/\s+/', '', (string) ($body['account_number'] ?? ''));
        $name = trim((string) ($body['account_name'] ?? ''));
        if ($bank_code === '' || $bank_name === '' || !preg_match('/^[0-9]{6,40}$/', $number) || mb_strlen($name) < 2) {
            $this->api_response->error('validation_error', 'Data rekening tidak valid.', 422);
            return;
        }
        $rows = $this->db->query(
            "SELECT o.order_id, COALESCE(o.driver_price,o.requester_price,0) AS amount, o.platform_fee "
            . "FROM sek_chat_order o "
            . "WHERE o.driver_account_id = ? AND o.status = 'selesai' AND o.payment_status = 'paid' "
            . "AND o.payout_status = 'pending' FOR UPDATE",
            array((int) $account['account_id'])
        )->result_array();
        $available = 0;
        foreach ($rows as $row) {
            $available += (int) $row['amount'] - (int) $row['platform_fee'];
        }
        if ($available < 10000) {
            $this->api_response->error('unprocessable', 'Saldo siap cair minimal Rp10.000.', 422);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->trans_start();
        $bank = $this->db->where('user_id', (int) $this->api_auth->user_id())->limit(1)
            ->get('sek_payout_account')->row_array();
        $bank_row = array(
            'user_id' => (int) $this->api_auth->user_id(),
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
        $this->db->insert('sek_payout', array(
            'user_id' => (int) $this->api_auth->user_id(),
            'account_id' => (int) $account['account_id'],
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
        $ids = array();
        foreach ($rows as $row) {
            $amount = (int) $row['amount'] - (int) $row['platform_fee'];
            $this->db->insert('sek_payout_item', array(
                'payout_id' => $payout_id,
                'order_id' => (int) $row['order_id'],
                'amount' => $amount,
            ));
            $ids[] = (int) $row['order_id'];
        }
        if ($ids) {
            $this->db->where_in('order_id', $ids)->update('sek_chat_order', array(
                'payout_status' => 'requested',
                'updated_at' => $now,
            ));
        }
        $this->sek_ledger_model->post('payout', $payout_id, array(
            array('account' => 'seller_payable', 'debit' => $available, 'credit' => 0),
            array('account' => 'payout_clearing', 'debit' => 0, 'credit' => $available),
        ), 'Pencairan akun #' . (int) $account['account_id']);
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
                'distance_m' => (int) $row['distance_m'],
                'finished_at' => $this->utc($row['finished_at']),
                'payout_status' => (string) $row['payout_status'],
                'amount' => (int) $row['amount'],
                'platform_fee' => (int) $row['platform_fee'],
                'net' => (int) $row['amount'] - (int) $row['platform_fee'],
            );
        }
        return $data;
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
            'amount' => (int) $row['amount'],
            'status' => (string) $row['status'],
            'bank_name' => (string) ($row['bank_name'] ?? ''),
            'account_number' => (string) ($row['account_number'] ?? ''),
            'account_name' => (string) ($row['account_name'] ?? ''),
            'requested_at' => $this->utc($row['requested_at']),
            'processed_at' => $this->utc($row['processed_at']),
        );
    }
}
