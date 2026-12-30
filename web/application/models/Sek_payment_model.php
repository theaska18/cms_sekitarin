<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Payment intents and provider callbacks (Duitku first). */
class Sek_payment_model extends CI_Model
{
    public function find($payment_id)
    {
        return $this->db->where('payment_id', (int) $payment_id)
            ->limit(1)->get('sek_payment')->row_array();
    }

    public function find_by_merchant_order($merchant_order_id)
    {
        return $this->db->where('merchant_order_id', (string) $merchant_order_id)
            ->limit(1)->get('sek_payment')->row_array();
    }

    public function for_order($order_id)
    {
        return $this->db->where('order_id', (int) $order_id)
            ->order_by('payment_id', 'DESC')->limit(1)
            ->get('sek_payment')->row_array();
    }

    public function for_job($job_id)
    {
        return $this->db->where('job_id', (int) $job_id)
            ->order_by('payment_id', 'DESC')->limit(1)
            ->get('sek_payment')->row_array();
    }

    public function for_market_order($order_id)
    {
        return $this->db->where('market_order_id', (int) $order_id)
            ->order_by('payment_id', 'DESC')->limit(1)
            ->get('sek_payment')->row_array();
    }

    public function for_event_ticket($ticket_id)
    {
        return $this->db->where('event_ticket_id', (int) $ticket_id)
            ->order_by('payment_id', 'DESC')->limit(1)
            ->get('sek_payment')->row_array();
    }

    public function create(array $data)
    {
        $now = gmdate('Y-m-d H:i:s');
        $row = array_merge(array(
            'provider' => 'duitku',
            'order_id' => NULL,
            'event_ticket_id' => NULL,
            'channel' => NULL,
            'amount' => 0,
            'fee' => 0,
            'status' => 'pending',
            'provider_reference' => NULL,
            'payment_url' => NULL,
            'va_number' => NULL,
            'qr_string' => NULL,
            'expires_at' => NULL,
            'paid_at' => NULL,
        ), $data);
        $row['merchant_order_id'] = mb_substr((string) $row['merchant_order_id'], 0, 50);
        $row['created_at'] = $now;
        $row['updated_at'] = $now;
        $this->db->insert('sek_payment', $row);
        return (int) $this->db->insert_id();
    }

    public function mark_paid($payment_id, $reference = NULL)
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->where('payment_id', (int) $payment_id)
            ->where('status <>', 'paid')
            ->update('sek_payment', array(
                'status' => 'paid',
                'provider_reference' => $reference !== NULL ? mb_substr((string) $reference, 0, 64) : NULL,
                'paid_at' => $now,
                'updated_at' => $now,
            ));
        return $this->db->affected_rows() > 0;
    }

    public function set_status($payment_id, $status)
    {
        $this->db->where('payment_id', (int) $payment_id)->update('sek_payment', array(
            'status' => mb_substr((string) $status, 0, 16),
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ));
    }

    public function add_event(array $data)
    {
        $data['created_at'] = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_payment_event', $data);
        return (int) $this->db->insert_id();
    }
}
