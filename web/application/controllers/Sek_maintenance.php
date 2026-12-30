<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Scheduled privacy maintenance. Run from the host:
 *   docker exec cms_sekitarin_app php /var/www/html/index.php sek_maintenance purge
 */
class Sek_maintenance extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (PHP_SAPI !== 'cli') {
            show_404();
        }
        $this->load->database();
    }

    public function purge()
    {
        $this->load->model('sek_identity_model');
        $count = (int) $this->sek_identity_model->purge_documents();
        $this->load->model('sek_trust_model');
        $business = (int) $this->sek_trust_model->purge_business_documents();
        echo 'purged=' . $count . ' business_purged=' . $business . "\n";
    }

    /** Auto-release escrow funds for completed transfer orders after 3 days. */
    public function release_escrow()
    {
        $this->load->model('sek_wallet_model');
        $rows = $this->db->where('status', 'completed')
            ->where('payment_method !=', 'cash')
            ->where('payment_status', 'paid')
            ->where('escrow_released_at IS NULL', NULL, FALSE)
            ->where('COALESCE(completed_at, updated_at) <=', gmdate('Y-m-d H:i:s', time() - 3 * 86400))
            ->get('sek_order')->result_array();
        $released = 0;
        foreach ($rows as $row) {
            $now = gmdate('Y-m-d H:i:s');
            $this->db->where('order_id', (int) $row['order_id'])->update('sek_order', array(
                'escrow_released_at' => $now,
                'updated_at' => $now,
            ));
            $this->sek_wallet_model->settle_market_order((int) $row['order_id']);
            $released++;
        }
        echo 'released=' . $released . "\n";
    }

    /** Send start reminders to users who asked to be reminded of upcoming events. */
    public function event_reminders()
    {
        $now = gmdate('Y-m-d H:i:s');
        $rows = $this->db->where('status', 'active')
            ->where('reminder_sent_at IS NULL', NULL, FALSE)
            ->where('start_at <=', $now)
            ->where('start_at >=', gmdate('Y-m-d H:i:s', time() - 86400))
            ->order_by('start_at', 'ASC')->limit(50)->get('sek_event')->result_array();
        $sent = 0;
        if ($rows) {
            $this->load->library('sek_notifier');
        }
        foreach ($rows as $row) {
            $event_id = (int) $row['event_id'];
            $this->db->where('event_id', $event_id)
                ->where('reminder_sent_at IS NULL', NULL, FALSE)
                ->update('sek_event', array('reminder_sent_at' => $now));
            if ($this->db->affected_rows() < 1) continue;
            $reminders = $this->db->select('user_id')->where('event_id', $event_id)
                ->get('sek_event_reminder')->result_array();
            $user_ids = array();
            foreach ($reminders as $reminder) $user_ids[] = (int) $reminder['user_id'];
            $user_ids = array_values(array_diff(array_unique($user_ids), array((int) $row['user_id'])));
            if (!$user_ids) continue;
            $place = trim((string) ($row['location_name'] ?? ''));
            $body = (string) $row['title'] . ($place !== '' ? ' · ' . $place : '') . ' sedang berlangsung.';
            $this->sek_notifier->notify_users(
                $user_ids,
                'event_starting',
                'Event dimulai',
                $body,
                array('event_id' => $event_id, 'kind' => 'event')
            );
            $sent++;
        }
        echo 'reminders=' . $sent . "\n";
    }

    /** Deliver pending business webhooks (HMAC-SHA256 signed). */
    public function deliver_webhooks()
    {
        $now = time();
        $due = gmdate('Y-m-d H:i:s', $now);
        $rows = $this->db->select('d.*, w.url, w.secret, w.active')
            ->from('sek_webhook_delivery d')
            ->join('sek_webhook w', 'w.webhook_id = d.webhook_id', 'inner')
            ->where('d.status', 'pending')
            ->where('d.next_attempt_at <=', $due)
            ->order_by('d.delivery_id', 'ASC')->limit(20)
            ->get()->result_array();
        $delivered = 0; $failed = 0;
        foreach ($rows as $row) {
            if ((int) $row['active'] !== 1) {
                $this->db->where('delivery_id', (int) $row['delivery_id'])
                    ->update('sek_webhook_delivery', array('status' => 'failed'));
                $failed++;
                continue;
            }
            $signature = 'sha256=' . hash_hmac('sha256', (string) $row['payload'], (string) $row['secret']);
            $ch = curl_init((string) $row['url']);
            curl_setopt_array($ch, array(
                CURLOPT_POST => TRUE,
                CURLOPT_POSTFIELDS => (string) $row['payload'],
                CURLOPT_RETURNTRANSFER => TRUE,
                CURLOPT_TIMEOUT => 8,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_HTTPHEADER => array(
                    'Content-Type: application/json',
                    'User-Agent: ByDerr-Webhook/1.0',
                    'X-ByDerr-Event: ' . (string) $row['event'],
                    'X-ByDerr-Delivery: ' . (string) $row['delivery_id'],
                    'X-ByDerr-Signature: ' . $signature,
                ),
            ));
            curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $attempts = (int) $row['attempts'] + 1;
            if ($code >= 200 && $code < 300) {
                $this->db->where('delivery_id', (int) $row['delivery_id'])->update('sek_webhook_delivery', array(
                    'status' => 'delivered',
                    'attempts' => $attempts,
                    'response_code' => $code,
                    'delivered_at' => gmdate('Y-m-d H:i:s'),
                ));
                $delivered++;
            } else {
                $retry_delays = array(60, 300, 900, 3600, 7200);
                $done = $attempts >= 6;
                $delay = $retry_delays[min($attempts - 1, count($retry_delays) - 1)];
                $this->db->where('delivery_id', (int) $row['delivery_id'])->update('sek_webhook_delivery', array(
                    'status' => $done ? 'failed' : 'pending',
                    'attempts' => $attempts,
                    'response_code' => $code > 0 ? $code : NULL,
                    'next_attempt_at' => gmdate('Y-m-d H:i:s', time() + $delay),
                ));
                $failed++;
            }
        }
        echo 'delivered=' . $delivered . ' failed=' . $failed . "\n";
    }
}
