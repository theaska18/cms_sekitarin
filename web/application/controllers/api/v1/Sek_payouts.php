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

    private function driver_account_ids($user_id)
    {
        $rows = $this->db->select('account_id')
            ->where('user_id', (int) $user_id)
            ->where('status', 'active')
            ->group_start()
                ->like('type_code', 'driver_', 'after')
                ->or_where('type_code', 'courier')
            ->group_end()
            ->get('sek_account')->result_array();
        $ids = array();
        foreach ($rows as $row) {
            $ids[] = (int) $row['account_id'];
        }
        return $ids;
    }

    public function earnings()
    {
        if (!$this->require_method('GET') || !$this->require_auth()) {
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        $ids = $this->driver_account_ids($user_id);
        if (!$ids) {
            $this->api_response->ok(array(
                'summary' => array('available' => 0, 'processing' => 0, 'paid' => 0),
                'accounts' => array(),
                'orders' => array(),
                'payouts' => array(),
                'bank' => NULL,
                'min_payout' => 10000,
            ));
            return;
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $row = $this->db->query(
            "SELECT COALESCE(SUM(CASE WHEN payout_status = 'pending' THEN COALESCE(driver_price,requester_price,0) - platform_fee ELSE 0 END),0) AS available, "
            . "COALESCE(SUM(CASE WHEN payout_status = 'requested' THEN COALESCE(driver_price,requester_price,0) - platform_fee ELSE 0 END),0) AS processing, "
            . "COALESCE(SUM(CASE WHEN payout_status = 'paid' THEN COALESCE(driver_price,requester_price,0) - platform_fee ELSE 0 END),0) AS paid "
            . "FROM sek_chat_order WHERE driver_account_id IN ($in) AND status = 'selesai' AND payment_status = 'paid'",
            $ids
        )->row_array();
        $summary = array(
            'available' => is_array($row) ? (float) $row['available'] : 0,
            'processing' => is_array($row) ? (float) $row['processing'] : 0,
            'paid' => is_array($row) ? (float) $row['paid'] : 0,
        );
        $brow = $this->db->query(
            "SELECT COALESCE(SUM(CASE WHEN payout_status = 'pending' THEN price - platform_fee ELSE 0 END),0) AS available, "
            . "COALESCE(SUM(CASE WHEN payout_status = 'requested' THEN price - platform_fee ELSE 0 END),0) AS processing, "
            . "COALESCE(SUM(CASE WHEN payout_status = 'paid' THEN price - platform_fee ELSE 0 END),0) AS paid "
            . "FROM sek_broadcast_job WHERE driver_account_id IN ($in) AND status = 'selesai' AND payment_status = 'paid'",
            $ids
        )->row_array();
        if (is_array($brow)) {
            $summary['available'] += (float) $brow['available'];
            $summary['processing'] += (float) $brow['processing'];
            $summary['paid'] += (float) $brow['paid'];
        }
        $account_rows = $this->db->query(
            "SELECT a.account_id, a.display_name, "
            . "COALESCE(SUM(CASE WHEN o.payout_status = 'pending' THEN COALESCE(o.driver_price,o.requester_price,0) - o.platform_fee ELSE 0 END),0) AS available "
            . "FROM sek_account a LEFT JOIN sek_chat_order o ON o.driver_account_id = a.account_id "
            . "AND o.status = 'selesai' AND o.payment_status = 'paid' "
            . "WHERE a.account_id IN ($in) GROUP BY a.account_id, a.display_name ORDER BY available DESC",
            $ids
        )->result_array();
        $broadcast_accounts = $this->db->query(
            "SELECT driver_account_id AS account_id, COALESCE(SUM(price - platform_fee),0) AS available "
            . "FROM sek_broadcast_job WHERE driver_account_id IN ($in) AND status = 'selesai' "
            . "AND payment_status = 'paid' AND payout_status = 'pending' GROUP BY driver_account_id",
            $ids
        )->result_array();
        $account_index = array();
        foreach ($account_rows as $index => $arow) {
            $account_index[(int) $arow['account_id']] = $index;
        }
        foreach ($broadcast_accounts as $bacc) {
            $aid = (int) $bacc['account_id'];
            if (isset($account_index[$aid])) {
                $account_rows[$account_index[$aid]]['available'] =
                    (int) $account_rows[$account_index[$aid]]['available'] + (float) $bacc['available'];
            }
        }
        $orders = $this->db->select('o.order_id, o.end_label, o.distance_m, o.finished_at, o.payout_status, '
                . 'COALESCE(o.driver_price,o.requester_price,0) AS amount, o.platform_fee, a.display_name AS account_name')
            ->from('sek_chat_order o')
            ->join('sek_account a', 'a.account_id = o.driver_account_id', 'left')
            ->where_in('o.driver_account_id', $ids)
            ->where('o.status', 'selesai')->where('o.payment_status', 'paid')
            ->order_by('o.order_id', 'DESC')->limit(20)
            ->get()->result_array();
        $borders = $this->db->query(
            "SELECT j.job_id AS order_id, j.drop_label AS end_label, j.distance_m, "
            . "j.completed_at AS finished_at, j.payout_status, j.price AS amount, j.platform_fee, "
            . "a.display_name AS account_name "
            . "FROM sek_broadcast_job j LEFT JOIN sek_account a ON a.account_id = j.driver_account_id "
            . "WHERE j.driver_account_id IN ($in) AND j.status = 'selesai' AND j.payment_status = 'paid' "
            . "ORDER BY j.job_id DESC LIMIT 20",
            $ids
        )->result_array();
        foreach ($orders as &$orow) {
            $orow['kind'] = 'chat';
        }
        unset($orow);
        foreach ($borders as &$brow) {
            $brow['kind'] = 'broadcast';
        }
        unset($brow);
        $orders = array_merge($orders, $borders);
        usort($orders, function ($a, $b) {
            return strcmp((string) ($b['finished_at'] ?? ''), (string) ($a['finished_at'] ?? ''));
        });
        $orders = array_slice($orders, 0, 20);
        $payouts = $this->db->where('user_id', $user_id)
            ->order_by('payout_id', 'DESC')->limit(20)
            ->get('sek_payout')->result_array();
        $bank = $this->db->where('user_id', $user_id)->limit(1)
            ->get('sek_payout_account')->row_array();
        $this->api_response->ok(array(
            'summary' => $summary,
            'accounts' => array_map(function ($row) {
                return array(
                    'account_id' => (int) $row['account_id'],
                    'display_name' => (string) $row['display_name'],
                    'available' => (float) $row['available'],
                );
            }, $account_rows),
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
        $user_id = (int) $this->api_auth->user_id();
        $ids = $this->driver_account_ids($user_id);
        if (!$ids) {
            $this->api_response->error('unprocessable', 'Tidak ada akun driver/kurir.', 422);
            return;
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $rows = $this->db->query(
            "SELECT o.order_id, o.driver_account_id, COALESCE(o.driver_price,o.requester_price,0) AS amount, o.platform_fee "
            . "FROM sek_chat_order o WHERE o.driver_account_id IN ($in) AND o.status = 'selesai' "
            . "AND o.payment_status = 'paid' AND o.payout_status = 'pending' FOR UPDATE",
            $ids
        )->result_array();
        $broadcast_rows = $this->db->query(
            "SELECT job_id, driver_account_id, price AS amount, platform_fee "
            . "FROM sek_broadcast_job WHERE driver_account_id IN ($in) AND status = 'selesai' "
            . "AND payment_status = 'paid' AND payout_status = 'pending' FOR UPDATE",
            $ids
        )->result_array();
        $available = 0;
        foreach ($rows as $row) {
            $available += (float) $row['amount'] - (float) $row['platform_fee'];
        }
        foreach ($broadcast_rows as $row) {
            $available += (float) $row['amount'] - (float) $row['platform_fee'];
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
        $first_account = (int) (isset($rows[0])
            ? $rows[0]['driver_account_id']
            : (isset($broadcast_rows[0]) ? $broadcast_rows[0]['driver_account_id'] : $ids[0]));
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
        $order_ids = array();
        foreach ($rows as $row) {
            $amount = (float) $row['amount'] - (float) $row['platform_fee'];
            $this->db->insert('sek_payout_item', array(
                'payout_id' => $payout_id,
                'order_id' => (int) $row['order_id'],
                'amount' => $amount,
            ));
            $order_ids[] = (int) $row['order_id'];
        }
        if ($order_ids) {
            $this->db->where_in('order_id', $order_ids)->update('sek_chat_order', array(
                'payout_status' => 'requested',
                'updated_at' => $now,
            ));
        }
        $job_ids = array();
        foreach ($broadcast_rows as $row) {
            $amount = (float) $row['amount'] - (float) $row['platform_fee'];
            $this->db->insert('sek_payout_item', array(
                'payout_id' => $payout_id,
                'order_id' => -(int) $row['job_id'],
                'amount' => $amount,
            ));
            $job_ids[] = (int) $row['job_id'];
        }
        if ($job_ids) {
            $this->db->where_in('job_id', $job_ids)->update('sek_broadcast_job', array(
                'payout_status' => 'requested',
                'updated_at' => $now,
            ));
        }
        $this->sek_ledger_model->post('payout', $payout_id, array(
            array('account' => 'seller_payable', 'debit' => $available, 'credit' => 0),
            array('account' => 'payout_clearing', 'debit' => 0, 'credit' => $available),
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
            $this->api_response->ok(array('bank' => is_array($bank) ? array(
                'bank_code' => (string) $bank['bank_code'],
                'bank_name' => (string) $bank['bank_name'],
                'account_number' => (string) $bank['account_number'],
                'account_name' => (string) $bank['account_name'],
            ) : NULL));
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
        $this->api_response->ok(array('bank' => array(
            'bank_code' => $bank_code,
            'bank_name' => $banks[$bank_code],
            'account_number' => $number,
            'account_name' => $name,
        )));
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
