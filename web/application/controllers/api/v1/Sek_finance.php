<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Business finance: monthly P&L, expenses, tax estimate, export data. */
class Sek_finance extends Sek_api_base
{
    public function summary($account_id = 0)
    {
        if (!$this->require_method('GET') || !$this->require_auth()) return;
        $account = $this->manager_account($account_id);
        if ($account === NULL) return;
        $month = trim((string) $this->input->get('month', TRUE));
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) $month = gmdate('Y-m');
        $start = $month . '-01 00:00:00';
        $end = gmdate('Y-m-t 23:59:59', strtotime($month . '-01'));
        $rows = $this->db->where('provider_account_id', (int) $account_id)
            ->where('created_at >=', $start)->where('created_at <=', $end)
            ->order_by('order_id', 'DESC')->get('sek_order')->result_array();
        $revenue = 0.0; $commission = 0.0; $refund = 0.0; $count = 0; $staff_commission = 0.0;
        $orders = array();
        foreach ($rows as $row) {
            $status = (string) $row['status'];
            if ($status === 'cancelled') continue;
            if ((string) ($row['notes'] ?? '') !== '' && strpos((string) $row['notes'], '[POS#') === 0) {
                // include POS
            }
            $total = (float) $row['total'];
            $fee = (float) ($row['platform_fee'] ?? 0);
            $isRefund = (string) $row['payment_status'] === 'refunded';
            if ($isRefund) {
                $refund += $total;
            } else {
                if ($status === 'completed') {
                    $revenue += $total;
                    $count++;
                }
                $commission += $fee;
            }
            $staff_fee = (float) ($row['staff_commission'] ?? 0);
            if (!$isRefund) $staff_commission += $staff_fee;
            $orders[] = array(
                'order_id' => (int) $row['order_id'],
                'code' => (string) $row['code'],
                'status' => $status,
                'payment_method' => (string) $row['payment_method'],
                'payment_status' => (string) $row['payment_status'],
                'total' => round($total, 2),
                'platform_fee' => round($fee, 2),
                'staff_commission' => round($staff_fee, 2),
                'created_at' => $this->utc($row['created_at']),
            );
        }
        $expenses = array();
        $expense_total = 0.0;
        $erows = $this->db->where('account_id', (int) $account_id)
            ->where('expense_date >=', $month . '-01')->where('expense_date <=', gmdate('Y-m-t', strtotime($month . '-01')))
            ->order_by('expense_date', 'DESC')->order_by('expense_id', 'DESC')
            ->get('sek_business_expense')->result_array();
        foreach ($erows as $row) {
            $amount = (float) $row['amount'];
            $expense_total += $amount;
            $expenses[] = array(
                'expense_id' => (int) $row['expense_id'],
                'expense_date' => (string) $row['expense_date'],
                'category' => (string) $row['category'],
                'amount' => round($amount, 2),
                'note' => $row['note'],
                'created_at' => $this->utc($row['created_at']),
            );
        }
        $tax_percent = max(0.0, min(50.0, (float) ($account['tax_percent'] ?? 0)));
        $tax_amount = $tax_percent > 0 ? round($revenue * $tax_percent / (100 + $tax_percent), 2) : 0.0;
        $this->api_response->ok(array(
            'month' => $month,
            'currency' => (string) ($account['currency_code'] ?? 'IDR'),
            'tax_percent' => $tax_percent,
            'summary' => array(
                'gross_revenue' => round($revenue, 2),
                'completed_orders' => $count,
                'avg_order' => $count > 0 ? round($revenue / $count, 2) : 0.0,
                'platform_fee' => round($commission, 2),
                'refund_total' => round($refund, 2),
                'expense_total' => round($expense_total, 2),
                'tax_amount' => $tax_amount,
                'staff_commission_total' => round($staff_commission, 2),
                'net_profit' => round($revenue - $commission - $refund - $expense_total - $staff_commission, 2),
            ),
            'expenses' => $expenses,
            'orders' => array_slice($orders, 0, 200),
        ));
    }

    public function expenses($account_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $account = $this->manager_account($account_id);
        if ($account === NULL) return;
        $body = $this->body();
        if ($body === NULL) return;
        $date = trim((string) ($body['expense_date'] ?? gmdate('Y-m-d')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = gmdate('Y-m-d');
        $amount = round((float) ($body['amount'] ?? 0), 2);
        if ($amount <= 0) {
            $this->api_response->error('validation_error', 'Nominal pengeluaran harus > 0.', 422);
            return;
        }
        $category = trim((string) ($body['category'] ?? 'Umum'));
        if ($category === '') $category = 'Umum';
        $note = isset($body['note']) ? mb_substr(trim((string) $body['note']), 0, 255) : NULL;
        $this->db->insert('sek_business_expense', array(
            'account_id' => (int) $account_id,
            'expense_date' => $date,
            'category' => mb_substr($category, 0, 40),
            'amount' => $amount,
            'note' => $note !== '' ? $note : NULL,
            'created_by' => (int) $this->api_auth->user_id(),
            'created_at' => gmdate('Y-m-d H:i:s'),
        ));
        $id = (int) $this->db->insert_id();
        $row = $this->db->where('expense_id', $id)->get('sek_business_expense')->row_array();
        $this->api_response->json(array('expense' => array(
            'expense_id' => (int) $row['expense_id'],
            'expense_date' => (string) $row['expense_date'],
            'category' => (string) $row['category'],
            'amount' => (float) $row['amount'],
            'note' => $row['note'],
            'created_at' => $this->utc($row['created_at']),
        )), 201);
    }

    public function delete_expense($expense_id = 0)
    {
        if (!$this->require_method(array('DELETE', 'POST')) || !$this->require_auth()) return;
        $row = $this->db->where('expense_id', (int) $expense_id)->limit(1)
            ->get('sek_business_expense')->row_array();
        if (!is_array($row)) {
            $this->api_response->error('not_found', 'Pengeluaran tidak ditemukan.', 404);
            return;
        }
        $account = $this->manager_account((int) $row['account_id']);
        if ($account === NULL) return;
        $this->db->where('expense_id', (int) $expense_id)->delete('sek_business_expense');
        $this->api_response->ok(array('status' => 'deleted'));
    }

    public function tax_settings($account_id = 0)
    {
        if (!$this->require_method(array('GET', 'PATCH')) || !$this->require_auth()) return;
        $account = $this->manager_account($account_id);
        if ($account === NULL) return;
        if (strtoupper((string) $this->input->method(TRUE)) === 'PATCH') {
            $body = $this->body();
            if ($body === NULL) return;
            $tax = round((float) ($body['tax_percent'] ?? 0), 2);
            if ($tax < 0 || $tax > 50) {
                $this->api_response->error('validation_error', 'Persentase pajak 0–50.', 422);
                return;
            }
            $this->db->where('account_id', (int) $account_id)->update('sek_account', array(
                'tax_percent' => $tax,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ));
            $account = $this->sek_account_model->find((int) $account_id);
        }
        $this->api_response->ok(array(
            'tax_percent' => max(0.0, (float) ($account['tax_percent'] ?? 0)),
        ));
    }

    private function manager_account($account_id)
    {
        $account = $this->sek_account_model->find((int) $account_id);
        if (!is_array($account) || (string) $account['type_code'] === 'personal') {
            $this->api_response->error('not_found', 'Akun usaha tidak ditemukan.', 404);
            return NULL;
        }
        $role = $this->sek_account_model->member_role((int) $account_id, $this->api_auth->user_id());
        if (!in_array($role, array('owner', 'manager'), TRUE)
            && !$this->sek_account_model->member_can((int) $account_id, $this->api_auth->user_id(), 'finance')) {
            $this->api_response->error('forbidden', 'Hanya pemilik, manajer, atau staf berizin keuangan yang dapat mengakses keuangan.', 403);
            return NULL;
        }
        return $account;
    }
}
