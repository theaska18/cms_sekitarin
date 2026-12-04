<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Minimal double-entry ledger for order payments and payouts. */
class Sek_ledger_model extends CI_Model
{
    /**
     * Post a balanced set of lines: array(array('account' => 'escrow',
     * 'debit' => 0, 'credit' => 0), ...).
     */
    public function post($ref_type, $ref_id, array $lines, $memo = '')
    {
        $debit = 0;
        $credit = 0;
        foreach ($lines as $line) {
            $debit += (int) ($line['debit'] ?? 0);
            $credit += (int) ($line['credit'] ?? 0);
        }
        if ($debit !== $credit || $debit <= 0) {
            return FALSE;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->trans_start();
        foreach ($lines as $line) {
            $this->db->insert('sek_ledger_entry', array(
                'account_code' => (string) $line['account'],
                'debit' => (int) ($line['debit'] ?? 0),
                'credit' => (int) ($line['credit'] ?? 0),
                'ref_type' => mb_substr((string) $ref_type, 0, 16),
                'ref_id' => $ref_id !== NULL ? (int) $ref_id : NULL,
                'memo' => $memo !== '' ? mb_substr($memo, 0, 255) : NULL,
                'created_at' => $now,
            ));
        }
        $this->db->trans_complete();
        return $this->db->trans_status();
    }

    public function balance($account_code)
    {
        $row = $this->db->select('COALESCE(SUM(debit),0) AS debit, COALESCE(SUM(credit),0) AS credit', FALSE)
            ->where('account_code', (string) $account_code)
            ->get('sek_ledger_entry')->row_array();
        return is_array($row) ? (int) $row['debit'] - (int) $row['credit'] : 0;
    }
}
