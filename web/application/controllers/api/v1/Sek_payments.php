<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/**
 * Duitku payment gateway integration.
 *
 * The callback endpoint is public and signature-verified; payment intents are
 * created by the order requester. Money is recorded in the internal ledger as
 * escrow until the order is finished (payout phase comes next).
 */
class Sek_payments extends Sek_api_base
{
    private $duitku = array();

    public function __construct()
    {
        parent::__construct();
        $this->config->load('duitku', TRUE);
        $this->duitku = (array) $this->config->item('duitku');
        $this->load->model('sek_payment_model');
        $this->load->model('sek_ledger_model');
    }

    /** Duitku callback. Public, signature verified, always 200 on valid POST. */
    public function callback()
    {
        if (!$this->require_method('POST')) {
            return;
        }
        $payload = $this->input->post(NULL, TRUE);
        if (!is_array($payload) || !$payload) {
            $decoded = json_decode((string) $this->input->raw_input_stream, TRUE);
            $payload = is_array($decoded) ? $decoded : array();
        }
        $merchant_code = (string) ($payload['merchantCode'] ?? '');
        $amount = (string) ($payload['amount'] ?? '');
        $merchant_order_id = (string) ($payload['merchantOrderId'] ?? '');
        $signature = (string) ($payload['signature'] ?? '');
        $api_key = (string) ($this->duitku['duitku_api_key'] ?? '');

        if ($merchant_code === '' || $amount === '' || $merchant_order_id === '' || $signature === '') {
            $this->api_response->error('validation_error', 'Bad Parameter', 400);
            return;
        }
        if ($api_key === '') {
            $this->api_response->error('not_configured', 'Duitku belum dikonfigurasi.', 503);
            return;
        }

        $reference = (string) ($payload['reference'] ?? '');
        $payment_code = (string) ($payload['paymentCode'] ?? '');
        $result_code = (string) ($payload['resultCode'] ?? '');
        $publisher_order_id = (string) ($payload['publisherOrderId'] ?? '');
        $calc_v2 = hash_hmac('sha256', $merchant_code . $amount . $merchant_order_id
            . $reference . $payment_code . $result_code . $publisher_order_id, $api_key);
        $calc_v1 = hash_hmac('sha256', $merchant_code . $amount . $merchant_order_id, $api_key);
        $signature_ok = hash_equals($calc_v2, $signature) || hash_equals($calc_v1, $signature);

        $payment = $this->sek_payment_model->find_by_merchant_order($merchant_order_id);
        $this->sek_payment_model->add_event(array(
            'payment_id' => is_array($payment) ? (int) $payment['payment_id'] : NULL,
            'merchant_order_id' => mb_substr($merchant_order_id, 0, 50),
            'result_code' => mb_substr($result_code, 0, 8),
            'amount' => (int) $amount,
            'signature_ok' => $signature_ok ? 1 : 0,
            'source_ip' => (string) $this->input->ip_address(),
            'payload_json' => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        ));

        if (!$signature_ok) {
            $this->api_response->error('invalid_signature', 'Bad Signature', 400);
            return;
        }
        if (!is_array($payment)) {
            // Unknown order: acknowledge so Duitku stops retrying, keep the log.
            $this->output->set_status_header(200)->set_content_type('text/plain')->set_output('OK');
            return;
        }

        if ($result_code === '00') {
            if ($this->sek_payment_model->mark_paid((int) $payment['payment_id'], $reference)) {
                $this->settle_paid_order($payment, $reference);
                $this->publish_payment_update($payment, 'paid');
            }
        } elseif (in_array($result_code, array('01', '02'), TRUE)) {
            $this->sek_payment_model->set_status((int) $payment['payment_id'], 'failed');
            $now = gmdate('Y-m-d H:i:s');
            if (!empty($payment['job_id'])) {
                $this->db->where('job_id', (int) $payment['job_id'])
                    ->update('sek_broadcast_job', array(
                        'payment_status' => 'failed',
                        'updated_at' => $now,
                    ));
            } elseif (!empty($payment['market_order_id'])) {
                $this->db->where('order_id', (int) $payment['market_order_id'])
                    ->update('sek_order', array(
                        'payment_status' => 'failed',
                        'updated_at' => $now,
                    ));
            } else {
                $this->db->where('order_id', (int) ($payment['order_id'] ?? 0))
                    ->update('sek_chat_order', array(
                        'payment_status' => 'failed',
                        'updated_at' => $now,
                    ));
            }
            $this->publish_payment_update($payment, 'failed');
        }

        $this->output->set_status_header(200)->set_content_type('text/plain')->set_output('OK');
    }

    private function settle_paid_order(array $payment, $reference)
    {
        $job_id = (int) ($payment['job_id'] ?? 0);
        $amount = (int) ($payment['amount'] ?? 0);
        if ($job_id > 0 && $amount > 0) {
            $now = gmdate('Y-m-d H:i:s');
            $this->db->where('job_id', $job_id)->update('sek_broadcast_job', array(
                'payment_method' => 'transfer',
                'payment_status' => 'paid',
                'paid_at' => $now,
                'updated_at' => $now,
            ));
            return;
        }
        $market_order_id = (int) ($payment['market_order_id'] ?? 0);
        if ($market_order_id > 0 && $amount > 0) {
            $now = gmdate('Y-m-d H:i:s');
            $this->db->where('order_id', $market_order_id)->update('sek_order', array(
                'payment_status' => 'paid',
                'paid_at' => $now,
                'updated_at' => $now,
            ));
            return;
        }
        $order_id = (int) ($payment['order_id'] ?? 0);
        if ($order_id <= 0 || $amount <= 0) {
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $order = $this->db->where('order_id', $order_id)->limit(1)
            ->get('sek_chat_order')->row_array();
        $this->db->where('order_id', $order_id)->update('sek_chat_order', array(
            'payment_status' => 'paid',
            'paid_at' => $now,
            'updated_at' => $now,
        ));
        $this->sek_ledger_model->post('order_payment', $order_id, array(
            array('account' => 'escrow', 'debit' => $amount, 'credit' => 0),
            array('account' => 'seller_payable', 'debit' => 0, 'credit' => $amount),
        ), 'Pembayaran order #' . $order_id . ' (' . $reference . ')');
        $this->db->insert('sek_invoice', array(
            'invoice_no' => 'SKT-' . $order_id . '-' . gmdate('ymdHis'),
            'order_id' => $order_id,
            'amount' => $amount,
            'currency' => 'IDR',
            'issued_at' => $now,
        ));
    }

    /** Create a Duitku payment intent for an approved chat order. */
    public function create($order_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $order = $this->db->where('order_id', (int) $order_id)->limit(1)
            ->get('sek_chat_order')->row_array();
        if (!is_array($order)) {
            $this->api_response->error('not_found', 'Order tidak ditemukan.', 404);
            return;
        }
        if ((int) $order['requester_user_id'] !== (int) $this->api_auth->user_id()) {
            $this->api_response->error('forbidden', 'Hanya pemesan yang dapat membayar.', 403);
            return;
        }
        if (!in_array((string) $order['status'], array('disetujui', 'selesai'), TRUE)) {
            $this->api_response->error('unprocessable', 'Order belum dapat dibayar.', 422);
            return;
        }
        $amount = (int) ($order['driver_price'] ?? 0);
        if ($amount <= 0) {
            $amount = (int) ($order['requester_price'] ?? 0);
        }
        if ($amount <= 0) {
            $this->api_response->error('unprocessable', 'Harga order belum ada.', 422);
            return;
        }
        $merchant_code = (string) ($this->duitku['duitku_merchant_code'] ?? '');
        $api_key = (string) ($this->duitku['duitku_api_key'] ?? '');
        if ($merchant_code === '' || $api_key === '') {
            $this->api_response->error('not_configured', 'Duitku merchant code/API key belum diatur.', 503);
            return;
        }
        $body = $this->body();
        $channel = is_array($body) && !empty($body['channel']) ? strtoupper(trim((string) $body['channel'])) : 'DA';
        if (!preg_match('/^[A-Z0-9]{2}$/', $channel)) {
            $channel = 'DA';
        }
        $existing = $this->sek_payment_model->for_order((int) $order_id);
        if (is_array($existing) && (string) $existing['status'] === 'pending') {
            if ($this->payment_expired($existing)) {
                $this->sek_payment_model->set_status((int) $existing['payment_id'], 'expired');
            } elseif (strtoupper((string) $existing['channel']) === $channel
                && $this->payment_has_details($existing)) {
                $this->api_response->ok(array('payment' => $this->payment_payload($existing)));
                return;
            } else {
                // Different channel requested: retire the old pending intent.
                $this->sek_payment_model->set_status((int) $existing['payment_id'], 'cancelled');
            }
        }
        $device = $this->api_auth->device();
        $email = '';
        $user = $this->sek_user_model->find((int) $this->api_auth->user_id());
        if (is_array($user) && !empty($user['email'])) {
            $email = (string) $user['email'];
        }
        $merchant_order_id = 'SKT' . (int) $order_id . gmdate('ymdHis') . substr(bin2hex(random_bytes(2)), 0, 4);
        // Never silently switch the user's chosen channel: if DANA fails, say
        // so and let the user pick another method.
        $candidates = array($channel);
        $response = NULL;
        $last_message = '';
        $chosen = $channel;
        $final_merchant_order_id = $merchant_order_id;
        foreach ($candidates as $index => $candidate) {
            // Each channel attempt needs its own order id: Duitku rejects a
            // repeated attempt while the first one is still processing.
            $attempt_order_id = $index === 0
                ? $merchant_order_id
                : substr($merchant_order_id, 0, 44) . 'X' . $index;
            $signature = hash_hmac('sha256',
                $merchant_code . $attempt_order_id . $amount . $email . $candidate, $api_key);
            $payload = array(
                'merchantCode' => $merchant_code,
                'paymentAmount' => $amount,
                'paymentMethod' => $candidate,
                'merchantOrderId' => $attempt_order_id,
                'productDetails' => 'Order Sekitarin #' . (int) $order_id,
                'email' => $email,
                'customerVaName' => mb_substr((string) ($user['display_name'] ?? 'Sekitarin'), 0, 20),
                'callbackUrl' => (string) $this->duitku['duitku_callback_url'],
                'returnUrl' => (string) $this->duitku['duitku_return_url'],
                'expiryPeriod' => 60,
                'signature' => $signature,
                'signatureVersion' => '2',
            );
            $attempt = $this->http_json((string) $this->duitku['duitku_inquiry_url'], $payload, 10);
            if (is_array($attempt) && (string) ($attempt['statusCode'] ?? '') === '00') {
                $response = $attempt;
                $chosen = $candidate;
                $final_merchant_order_id = $attempt_order_id;
                break;
            }
            if (is_array($attempt)) {
                $last_message = (string) ($attempt['statusMessage'] ?? ($attempt['Message'] ?? ''));
            }
        }
        if (!is_array($response)) {
            if ($last_message === '') {
                $last_message = 'Metode pembayaran ' . $channel
                    . ' tidak tersedia saat ini. Silakan pilih metode lain.';
            }
            $this->api_response->error('gateway_error', $last_message, 502);
            return;
        }
        $channel = $chosen;
        $merchant_order_id = $final_merchant_order_id;
        $payment_id = $this->sek_payment_model->create(array(
            'order_id' => (int) $order_id,
            'merchant_order_id' => $merchant_order_id,
            'channel' => $channel,
            'amount' => $amount,
            'status' => 'pending',
            'provider_reference' => isset($response['reference']) ? (string) $response['reference'] : NULL,
            'payment_url' => isset($response['paymentUrl']) ? (string) $response['paymentUrl'] : NULL,
            'va_number' => isset($response['vaNumber']) ? (string) $response['vaNumber'] : NULL,
            'qr_string' => isset($response['qrString']) ? (string) $response['qrString'] : NULL,
            'expires_at' => gmdate('Y-m-d H:i:s', time() + 3600),
        ));
        $payment = $this->sek_payment_model->find($payment_id);
        $this->api_response->json(array('payment' => $this->payment_payload($payment)), 201);
    }

    /** Create a Duitku payment intent for an accepted broadcast job. */
    public function job($job_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $job = $this->db->where('job_id', (int) $job_id)->limit(1)
            ->get('sek_broadcast_job')->row_array();
        if (!is_array($job)) {
            $this->api_response->error('not_found', 'Order tidak ditemukan.', 404);
            return;
        }
        if ((int) $job['requester_user_id'] !== (int) $this->api_auth->user_id()) {
            $this->api_response->error('forbidden', 'Hanya pemesan yang dapat membayar.', 403);
            return;
        }
        if (!in_array((string) $job['status'], array('ditugaskan', 'menuju_pickup', 'diambil', 'mengantar', 'selesai'), TRUE)) {
            $this->api_response->error('unprocessable', 'Order belum dapat dibayar.', 422);
            return;
        }
        if ((string) $job['payment_status'] === 'paid') {
            $this->api_response->ok(array('payment' => array(
                'job_id' => (int) $job_id,
                'status' => 'paid',
                'amount' => (float) $job['price'],
            )));
            return;
        }
        $amount = (float) $job['price'];
        if ($amount <= 0) {
            $this->api_response->error('unprocessable', 'Harga order belum ada.', 422);
            return;
        }
        $merchant_code = (string) ($this->duitku['duitku_merchant_code'] ?? '');
        $api_key = (string) ($this->duitku['duitku_api_key'] ?? '');
        if ($merchant_code === '' || $api_key === '') {
            $this->api_response->error('not_configured', 'Duitku merchant code/API key belum diatur.', 503);
            return;
        }
        $body = $this->body();
        $channel = is_array($body) && !empty($body['channel']) ? strtoupper(trim((string) $body['channel'])) : 'DA';
        if (!preg_match('/^[A-Z0-9]{2}$/', $channel)) {
            $channel = 'DA';
        }
        $existing = $this->sek_payment_model->for_job((int) $job_id);
        if (is_array($existing) && (string) $existing['status'] === 'pending') {
            if ($this->payment_expired($existing)) {
                $this->sek_payment_model->set_status((int) $existing['payment_id'], 'expired');
            } elseif (strtoupper((string) $existing['channel']) === $channel
                && $this->payment_has_details($existing)) {
                $this->api_response->ok(array('payment' => $this->payment_payload($existing)));
                return;
            } else {
                $this->sek_payment_model->set_status((int) $existing['payment_id'], 'cancelled');
            }
        }
        $user = $this->sek_user_model->find((int) $this->api_auth->user_id());
        $email = '';
        if (is_array($user) && !empty($user['email'])) {
            $email = (string) $user['email'];
        }
        $merchant_order_id = 'SKTJ' . (int) $job_id . gmdate('ymdHis') . substr(bin2hex(random_bytes(2)), 0, 4);
        $signature = hash_hmac('sha256',
            $merchant_code . $merchant_order_id . $amount . $email . $channel, $api_key);
        $payload = array(
            'merchantCode' => $merchant_code,
            'paymentAmount' => $amount,
            'paymentMethod' => $channel,
            'merchantOrderId' => $merchant_order_id,
            'productDetails' => 'Order driver #' . (int) $job_id,
            'email' => $email,
            'customerVaName' => mb_substr((string) ($user['display_name'] ?? 'Sekitarin'), 0, 20),
            'callbackUrl' => (string) $this->duitku['duitku_callback_url'],
            'returnUrl' => (string) $this->duitku['duitku_return_url'],
            'expiryPeriod' => 60,
            'signature' => $signature,
            'signatureVersion' => '2',
        );
        $response = $this->http_json((string) $this->duitku['duitku_inquiry_url'], $payload, 10);
        if (!is_array($response) || (string) ($response['statusCode'] ?? '') !== '00') {
            $message = is_array($response)
                ? (string) ($response['statusMessage'] ?? ($response['Message'] ?? ''))
                : '';
            if ($message === '') {
                $message = 'Metode pembayaran ' . $channel . ' tidak tersedia saat ini. Silakan pilih metode lain.';
            }
            $this->api_response->error('gateway_error', $message, 502);
            return;
        }
        $payment_id = $this->sek_payment_model->create(array(
            'order_id' => NULL,
            'job_id' => (int) $job_id,
            'merchant_order_id' => $merchant_order_id,
            'channel' => $channel,
            'amount' => $amount,
            'status' => 'pending',
            'provider_reference' => isset($response['reference']) ? (string) $response['reference'] : NULL,
            'payment_url' => isset($response['paymentUrl']) ? (string) $response['paymentUrl'] : NULL,
            'va_number' => isset($response['vaNumber']) ? (string) $response['vaNumber'] : NULL,
            'qr_string' => isset($response['qrString']) ? (string) $response['qrString'] : NULL,
            'expires_at' => gmdate('Y-m-d H:i:s', time() + 3600),
        ));
        $payment = $this->sek_payment_model->find($payment_id);
        $this->api_response->json(array('payment' => $this->payment_payload($payment)), 201);
    }

    /** Create a Duitku payment intent for an accepted marketplace order. */
    public function order_pay($order_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $order = $this->db->where('order_id', (int) $order_id)->limit(1)
            ->get('sek_order')->row_array();
        if (!is_array($order)) {
            $this->api_response->error('not_found', 'Order tidak ditemukan.', 404);
            return;
        }
        if ((int) $order['customer_user_id'] !== (int) $this->api_auth->user_id()) {
            $this->api_response->error('forbidden', 'Hanya pemesan yang dapat membayar.', 403);
            return;
        }
        if ((string) $order['payment_method'] !== 'transfer') {
            $this->api_response->error('unprocessable', 'Order ini tidak memakai pembayaran transfer.', 422);
            return;
        }
        if (!in_array((string) $order['status'], array('accepted', 'in_progress'), TRUE)) {
            $this->api_response->error('unprocessable', 'Order belum dapat dibayar.', 422);
            return;
        }
        if ((string) $order['payment_status'] === 'paid') {
            $this->api_response->error('conflict', 'Pembayaran sudah diterima.', 409);
            return;
        }
        $amount = (int) round((float) $order['total']);
        if ($amount <= 0) {
            $this->api_response->error('unprocessable', 'Harga order belum ada.', 422);
            return;
        }
        $merchant_code = (string) ($this->duitku['duitku_merchant_code'] ?? '');
        $api_key = (string) ($this->duitku['duitku_api_key'] ?? '');
        if ($merchant_code === '' || $api_key === '') {
            $this->api_response->error('not_configured', 'Duitku merchant code/API key belum diatur.', 503);
            return;
        }
        $body = $this->body();
        $channel = is_array($body) && !empty($body['channel']) ? strtoupper(trim((string) $body['channel'])) : 'DA';
        if (!preg_match('/^[A-Z0-9]{2}$/', $channel)) {
            $channel = 'DA';
        }
        $existing = $this->sek_payment_model->for_market_order((int) $order_id);
        if (is_array($existing) && (string) $existing['status'] === 'pending') {
            if ($this->payment_expired($existing)) {
                $this->sek_payment_model->set_status((int) $existing['payment_id'], 'expired');
            } elseif (strtoupper((string) $existing['channel']) === $channel
                && $this->payment_has_details($existing)) {
                $this->api_response->ok(array('payment' => $this->payment_payload($existing)));
                return;
            } else {
                $this->sek_payment_model->set_status((int) $existing['payment_id'], 'cancelled');
            }
        }
        $user = $this->sek_user_model->find((int) $this->api_auth->user_id());
        $email = '';
        if (is_array($user) && !empty($user['email'])) {
            $email = (string) $user['email'];
        }
        $merchant_order_id = 'SKM' . (int) $order_id . gmdate('ymdHis') . substr(bin2hex(random_bytes(2)), 0, 4);
        $signature = hash_hmac('sha256',
            $merchant_code . $merchant_order_id . $amount . $email . $channel, $api_key);
        $payload = array(
            'merchantCode' => $merchant_code,
            'paymentAmount' => $amount,
            'paymentMethod' => $channel,
            'merchantOrderId' => $merchant_order_id,
            'productDetails' => 'Order Sekitarin #' . (int) $order_id,
            'email' => $email,
            'customerVaName' => mb_substr((string) ($user['display_name'] ?? 'Sekitarin'), 0, 20),
            'callbackUrl' => (string) $this->duitku['duitku_callback_url'],
            'returnUrl' => (string) $this->duitku['duitku_return_url'],
            'expiryPeriod' => 60,
            'signature' => $signature,
            'signatureVersion' => '2',
        );
        $response = $this->http_json((string) $this->duitku['duitku_inquiry_url'], $payload, 10);
        if (!is_array($response) || (string) ($response['statusCode'] ?? '') !== '00') {
            $message = is_array($response)
                ? (string) ($response['statusMessage'] ?? ($response['Message'] ?? ''))
                : '';
            if ($message === '') {
                $message = 'Metode pembayaran ' . $channel . ' tidak tersedia saat ini. Silakan pilih metode lain.';
            }
            $this->api_response->error('gateway_error', $message, 502);
            return;
        }
        $payment_id = $this->sek_payment_model->create(array(
            'order_id' => NULL,
            'job_id' => NULL,
            'market_order_id' => (int) $order_id,
            'merchant_order_id' => $merchant_order_id,
            'channel' => $channel,
            'amount' => $amount,
            'status' => 'pending',
            'provider_reference' => isset($response['reference']) ? (string) $response['reference'] : NULL,
            'payment_url' => isset($response['paymentUrl']) ? (string) $response['paymentUrl'] : NULL,
            'va_number' => isset($response['vaNumber']) ? (string) $response['vaNumber'] : NULL,
            'qr_string' => isset($response['qrString']) ? (string) $response['qrString'] : NULL,
            'expires_at' => gmdate('Y-m-d H:i:s', time() + 3600),
        ));
        $payment = $this->sek_payment_model->find($payment_id);
        $this->api_response->json(array('payment' => $this->payment_payload($payment)), 201);
    }

    /** Latest active payment for a marketplace order (pending or paid). */
    public function for_market_order($order_id = 0)
    {
        if (!$this->require_method('GET') || !$this->require_auth()) {
            return;
        }
        $order = $this->db->where('order_id', (int) $order_id)->limit(1)
            ->get('sek_order')->row_array();
        if (!is_array($order)) {
            $this->api_response->error('not_found', 'Order tidak ditemukan.', 404);
            return;
        }
        if ((int) $order['customer_user_id'] !== (int) $this->api_auth->user_id()) {
            $this->api_response->error('forbidden', 'Tidak berhak melihat pembayaran ini.', 403);
            return;
        }
        $payment = $this->sek_payment_model->for_market_order((int) $order_id);
        $this->api_response->ok(array('payment' => $this->active_payment_payload($payment)));
    }

    /** Latest active payment for a chat order (pending or paid). */
    public function for_order($order_id = 0)
    {
        if (!$this->require_method('GET') || !$this->require_auth()) {
            return;
        }
        $order = $this->db->where('order_id', (int) $order_id)->limit(1)
            ->get('sek_chat_order')->row_array();
        if (!is_array($order)) {
            $this->api_response->error('not_found', 'Order tidak ditemukan.', 404);
            return;
        }
        if ((int) $order['requester_user_id'] !== (int) $this->api_auth->user_id()) {
            $this->api_response->error('forbidden', 'Tidak berhak melihat pembayaran ini.', 403);
            return;
        }
        $payment = $this->sek_payment_model->for_order((int) $order_id);
        $this->api_response->ok(array('payment' => $this->active_payment_payload($payment)));
    }

    /** Latest active payment for a broadcast job (pending or paid). */
    public function for_job($job_id = 0)
    {
        if (!$this->require_method('GET') || !$this->require_auth()) {
            return;
        }
        $job = $this->db->where('job_id', (int) $job_id)->limit(1)
            ->get('sek_broadcast_job')->row_array();
        if (!is_array($job)) {
            $this->api_response->error('not_found', 'Order tidak ditemukan.', 404);
            return;
        }
        if ((int) $job['requester_user_id'] !== (int) $this->api_auth->user_id()) {
            $this->api_response->error('forbidden', 'Tidak berhak melihat pembayaran ini.', 403);
            return;
        }
        $payment = $this->sek_payment_model->for_job((int) $job_id);
        $this->api_response->ok(array('payment' => $this->active_payment_payload($payment)));
    }

    /** Requester cancels a pending payment intent before switching method. */
    public function cancel($payment_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $payment = $this->sek_payment_model->find((int) $payment_id);
        if (!is_array($payment)) {
            $this->api_response->error('not_found', 'Pembayaran tidak ditemukan.', 404);
            return;
        }
        if (!$this->owns_payment($payment)) {
            $this->api_response->error('forbidden', 'Tidak berhak mengubah pembayaran ini.', 403);
            return;
        }
        $status = (string) $payment['status'];
        if ($status === 'paid') {
            $this->api_response->error('conflict', 'Pembayaran sudah diterima.', 409);
            return;
        }
        if ($status === 'pending') {
            $this->sek_payment_model->set_status((int) $payment['payment_id'], 'cancelled');
            $payment = $this->sek_payment_model->find((int) $payment['payment_id']);
        }
        $this->api_response->ok(array('payment' => $this->payment_payload($payment)));
    }

    private function owns_payment(array $payment)
    {
        $user_id = (int) $this->api_auth->user_id();
        $job_id = (int) ($payment['job_id'] ?? 0);
        if ($job_id > 0) {
            $job = $this->db->where('job_id', $job_id)->limit(1)
                ->get('sek_broadcast_job')->row_array();
            return is_array($job) && (int) $job['requester_user_id'] === $user_id;
        }
        $market_order_id = (int) ($payment['market_order_id'] ?? 0);
        if ($market_order_id > 0) {
            $market_order = $this->db->where('order_id', $market_order_id)->limit(1)
                ->get('sek_order')->row_array();
            return is_array($market_order) && (int) $market_order['customer_user_id'] === $user_id;
        }
        $order_id = (int) ($payment['order_id'] ?? 0);
        if ($order_id <= 0) {
            return false;
        }
        $order = $this->db->where('order_id', $order_id)->limit(1)
            ->get('sek_chat_order')->row_array();
        return is_array($order) && (int) $order['requester_user_id'] === $user_id;
    }

    private function payment_expired(array $payment)
    {
        $expires_at = trim((string) ($payment['expires_at'] ?? ''));
        if ($expires_at === '') {
            return false;
        }
        $ts = strtotime($expires_at . ' UTC');
        return $ts !== false && $ts <= time();
    }

    private function payment_has_details(array $payment)
    {
        return !empty($payment['payment_url'])
            || trim((string) ($payment['va_number'] ?? '')) !== ''
            || trim((string) ($payment['qr_string'] ?? '')) !== '';
    }

    /** Pending (non-expired) or paid payments only; others mean "show picker". */
    private function active_payment_payload($payment)
    {
        if (!is_array($payment)) {
            return NULL;
        }
        $status = (string) ($payment['status'] ?? '');
        if ($status === 'pending' && $this->payment_expired($payment)) {
            $this->sek_payment_model->set_status((int) $payment['payment_id'], 'expired');
            $payment = $this->sek_payment_model->find((int) $payment['payment_id']);
            $status = (string) ($payment['status'] ?? '');
        }
        if (!in_array($status, array('pending', 'paid'), TRUE)) {
            return NULL;
        }
        return $this->payment_payload($payment);
    }

    public function show($payment_id = 0)
    {
        if (!$this->require_method('GET') || !$this->require_auth()) {
            return;
        }
        $payment = $this->sek_payment_model->find((int) $payment_id);
        if (!is_array($payment)) {
            $this->api_response->error('not_found', 'Pembayaran tidak ditemukan.', 404);
            return;
        }
        $job_id = (int) ($payment['job_id'] ?? 0);
        $market_order_id = (int) ($payment['market_order_id'] ?? 0);
        if ($job_id > 0) {
            $job = $this->db->where('job_id', $job_id)->limit(1)
                ->get('sek_broadcast_job')->row_array();
            if (!is_array($job) || (int) $job['requester_user_id'] !== (int) $this->api_auth->user_id()) {
                $this->api_response->error('forbidden', 'Tidak berhak melihat pembayaran ini.', 403);
                return;
            }
        } elseif ($market_order_id > 0) {
            $market_order = $this->db->where('order_id', $market_order_id)->limit(1)
                ->get('sek_order')->row_array();
            if (!is_array($market_order)
                || (int) $market_order['customer_user_id'] !== (int) $this->api_auth->user_id()) {
                $this->api_response->error('forbidden', 'Tidak berhak melihat pembayaran ini.', 403);
                return;
            }
        } else {
            $order = $this->db->where('order_id', (int) ($payment['order_id'] ?? 0))->limit(1)
                ->get('sek_chat_order')->row_array();
            if (!is_array($order) || (int) $order['requester_user_id'] !== (int) $this->api_auth->user_id()) {
                $this->api_response->error('forbidden', 'Tidak berhak melihat pembayaran ini.', 403);
                return;
            }
        }
        $this->api_response->ok(array('payment' => $this->payment_payload($payment)));
    }

    /** Active channels for the merchant project (falls back to a safe list). */
    public function methods()
    {
        if (!$this->require_method('GET') || !$this->require_auth()) {
            return;
        }
        $fallback = array(
            array('code' => 'DA', 'name' => 'DANA', 'fee' => 0),
            array('code' => 'OV', 'name' => 'OVO', 'fee' => 0),
            array('code' => 'SP', 'name' => 'ShopeePay QRIS', 'fee' => 0),
        );
        $merchant_code = (string) ($this->duitku['duitku_merchant_code'] ?? '');
        $api_key = (string) ($this->duitku['duitku_api_key'] ?? '');
        if ($merchant_code === '' || $api_key === '') {
            $this->api_response->ok(array('data' => $fallback));
            return;
        }
        $amount = 10000;
        $datetime = gmdate('Y-m-d H:i:s');
        $signature = hash_hmac('sha256', $merchant_code . $amount . $datetime, $api_key);
        $response = $this->http_json((string) $this->duitku['duitku_methods_url'], array(
            'merchantcode' => $merchant_code,
            'amount' => $amount,
            'datetime' => $datetime,
            'signature' => $signature,
        ));
        $data = array();
        if (is_array($response) && isset($response['paymentFee']) && is_array($response['paymentFee'])) {
            foreach ($response['paymentFee'] as $method) {
                $code = strtoupper((string) ($method['paymentMethod'] ?? ''));
                if ($code === '') continue;
                $data[] = array(
                    'code' => $code,
                    'name' => (string) ($method['paymentName'] ?? $code),
                    'fee' => (int) ($method['totalFee'] ?? 0),
                );
            }
        }
        $this->api_response->ok(array('data' => $data ?: $fallback));
    }

    /** Tell both sides and refresh open lists when a payment changes. */
    private function publish_payment_update(array $payment, $status)
    {
        $market_order_id = (int) ($payment['market_order_id'] ?? 0);
        if ($market_order_id > 0) {
            $order = $this->db->where('order_id', $market_order_id)->limit(1)
                ->get('sek_order')->row_array();
            if (!is_array($order)) {
                return;
            }
            $this->load->model('sek_account_model');
            $this->load->library('sek_realtime');
            $this->load->library('sek_notifier');
            $payload = array(
                'order_id' => $market_order_id,
                'code' => (string) $order['code'],
                'status' => (string) $order['status'],
                'type' => (string) $order['type'],
                'payment_method' => 'transfer',
                'payment_status' => $status,
                'payment_channel' => isset($payment['channel']) ? (string) $payment['channel'] : NULL,
                'paid_at' => $status === 'paid' ? gmdate('Y-m-d\TH:i:s\Z') : NULL,
            );
            $customer_id = (int) $order['customer_user_id'];
            $members = $this->sek_account_model->members((int) $order['provider_account_id']);
            $this->sek_realtime->publish_user($customer_id, 'order.updated', $payload);
            foreach ($members as $member) {
                $member_id = (int) $member['user_id'];
                if ($member_id > 0) {
                    $this->sek_realtime->publish_user($member_id, 'order.updated', $payload);
                }
            }
            if ($status === 'paid') {
                $order['provider_name'] = '';
                $provider = $this->sek_account_model->find((int) $order['provider_account_id']);
                if (is_array($provider)) {
                    $order['provider_name'] = (string) $provider['display_name'];
                }
                $this->dispatch_market_delivery($order, $market_order_id);
                foreach ($members as $member) {
                    $member_id = (int) $member['user_id'];
                    if ($member_id <= 0) continue;
                    $this->sek_notifier->notify_user(
                        $member_id,
                        'order_payment',
                        'Pembayaran diterima',
                        'Pembayaran order ' . (string) $order['code'] . ' via transfer berhasil.',
                        array(
                            'kind' => 'marketplace_order_payment',
                            'order_id' => $market_order_id,
                            'status' => 'paid',
                        )
                    );
                }
            }
            return;
        }
        $job_id = (int) ($payment['job_id'] ?? 0);
        if ($job_id > 0) {
            $job = $this->db->where('job_id', $job_id)->limit(1)
                ->get('sek_broadcast_job')->row_array();
            if (!is_array($job)) {
                return;
            }
            $payload = array(
                'job_id' => $job_id,
                'status' => (string) $job['status'],
                'payment_method' => 'transfer',
                'payment_status' => $status,
                'payment_channel' => isset($payment['channel']) ? $payment['channel'] : NULL,
                'paid_at' => $status === 'paid' ? gmdate('Y-m-d\TH:i:s\Z') : NULL,
            );
            $this->load->library('sek_realtime');
            $this->sek_realtime->publish_user((int) $job['requester_user_id'], 'broadcast.updated', $payload);
            if (!empty($job['driver_user_id'])) {
                $this->sek_realtime->publish_user((int) $job['driver_user_id'], 'broadcast.updated', $payload);
            }
            return;
        }
        $order_id = (int) ($payment['order_id'] ?? 0);
        if ($order_id <= 0) {
            return;
        }
        $order = $this->db->where('order_id', $order_id)->limit(1)
            ->get('sek_chat_order')->row_array();
        if (!is_array($order)) {
            return;
        }
        $payload = array(
            'order_id' => $order_id,
            'conversation_id' => (int) $order['conversation_id'],
            'requester_user_id' => (int) $order['requester_user_id'],
            'driver_account_id' => (int) $order['driver_account_id'],
            'status' => (string) $order['status'],
            'payment_status' => $status,
            'payment_channel' => isset($payment['channel']) ? $payment['channel'] : NULL,
            'paid_at' => $status === 'paid' ? gmdate('Y-m-d\TH:i:s\Z') : NULL,
        );
        $this->load->library('sek_realtime');
        $this->sek_realtime->publish((int) $order['conversation_id'], 'chat_order.updated', $payload);
        $recipients = array((int) $order['requester_user_id']);
        $driver = $this->sek_account_model->find((int) $order['driver_account_id']);
        if (is_array($driver)) {
            $recipients[] = (int) $driver['user_id'];
        }
        $recipients = array_values(array_unique(array_filter($recipients)));
        foreach ($recipients as $user_id) {
            $this->sek_realtime->publish_user($user_id, 'chat_order.updated', $payload);
        }
        $this->load->library('sek_notifier');
        $methods = array(
            'BC' => 'BCA VA', 'OV' => 'OVO', 'DA' => 'DANA', 'SP' => 'ShopeePay',
            'LA' => 'LinkAja', 'NQ' => 'Nobu QRIS',
        );
        $code = isset($payment['channel']) ? strtoupper((string) $payment['channel']) : '';
        $method = isset($methods[$code]) ? $methods[$code] : ($code !== '' ? $code : 'pembayaran');
        $title = $status === 'paid' ? 'Pembayaran diterima' : 'Pembayaran gagal';
        $body = $status === 'paid'
            ? 'Pembayaran order #' . $order_id . ' via ' . $method . ' berhasil.'
            : 'Pembayaran order #' . $order_id . ' via ' . $method . ' gagal. Silakan coba lagi.';
        foreach ($recipients as $user_id) {
            $this->sek_notifier->notify_user($user_id, 'order_payment', $title, $body, array(
                'kind' => 'chat_order_payment',
                'order_id' => $order_id,
                'status' => $status,
            ));
        }
    }

    /** Create the courier offer once an external delivery order is paid. */
    private function dispatch_market_delivery(array $order, $order_id)
    {
        if ($order['delivery_lat'] === NULL || $order['delivery_lng'] === NULL) {
            return;
        }
        if ((string) ($order['delivery_mode'] ?? 'external') === 'internal') {
            return;
        }
        if (!in_array((string) $order['status'], array('accepted', 'in_progress'), TRUE)) {
            return;
        }
        $this->load->model('sek_broadcast_model');
        if ($this->sek_broadcast_model->active_order_courier_count((int) $order_id) > 0) {
            return;
        }
        $provider_id = (int) $order['provider_account_id'];
        $account = $this->sek_account_model->find($provider_id);
        $order['provider_name'] = is_array($account) ? (string) $account['display_name'] : '';
        $created = $this->sek_broadcast_model->create_order_courier(
            $order,
            is_array($account) ? (int) $account['user_id'] : (int) $order['customer_user_id']
        );
        if (isset($created['error'])) {
            return;
        }
        $job = $this->db->where('job_id', (int) $created['job_id'])->limit(1)
            ->get('sek_broadcast_job')->row_array();
        if (is_array($job)) {
            $this->sek_broadcast_model->fan_out($job);
        }
    }

    private function payment_payload($payment)
    {
        if (!is_array($payment)) {
            return NULL;
        }
        return array(
            'payment_id' => (int) $payment['payment_id'],
            'order_id' => $payment['order_id'] !== NULL ? (int) $payment['order_id'] : NULL,
            'job_id' => isset($payment['job_id']) && $payment['job_id'] !== NULL ? (int) $payment['job_id'] : NULL,
            'market_order_id' => isset($payment['market_order_id']) && $payment['market_order_id'] !== NULL
                ? (int) $payment['market_order_id'] : NULL,
            'provider' => (string) $payment['provider'],
            'channel' => $payment['channel'] !== NULL ? (string) $payment['channel'] : NULL,
            'amount' => (float) $payment['amount'],
            'status' => (string) $payment['status'],
            'payment_url' => $payment['payment_url'] !== NULL ? (string) $payment['payment_url'] : NULL,
            'va_number' => $payment['va_number'] !== NULL ? (string) $payment['va_number'] : NULL,
            'qr_string' => $payment['qr_string'] !== NULL ? (string) $payment['qr_string'] : NULL,
            'expires_at' => $this->utc($payment['expires_at']),
            'paid_at' => $this->utc($payment['paid_at']),
        );
    }

    private function available_channels()
    {
        $merchant_code = (string) ($this->duitku['duitku_merchant_code'] ?? '');
        $api_key = (string) ($this->duitku['duitku_api_key'] ?? '');
        if ($merchant_code === '' || $api_key === '') {
            return array('OV', 'DA', 'SP');
        }
        $amount = 10000;
        $datetime = gmdate('Y-m-d H:i:s');
        $signature = hash_hmac('sha256', $merchant_code . $amount . $datetime, $api_key);
        $response = $this->http_json((string) $this->duitku['duitku_methods_url'], array(
            'merchantcode' => $merchant_code,
            'amount' => $amount,
            'datetime' => $datetime,
            'signature' => $signature,
        ), 8);
        $codes = array();
        if (is_array($response) && isset($response['paymentFee']) && is_array($response['paymentFee'])) {
            foreach ($response['paymentFee'] as $method) {
                $code = strtoupper((string) ($method['paymentMethod'] ?? ''));
                if ($code !== '') $codes[] = $code;
            }
        }
        return $codes ?: array('OV', 'DA', 'SP');
    }

    private function http_json($url, array $payload, $timeout = 20)
    {
        $body = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (!function_exists('curl_init')) {
            return NULL;
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => TRUE,
            CURLOPT_POST => TRUE,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => array('Content-Type: application/json', 'Content-Length: ' . strlen($body)),
            CURLOPT_CONNECTTIMEOUT => min(8, (int) $timeout),
            CURLOPT_TIMEOUT => (int) $timeout,
        ));
        $response = curl_exec($ch);
        curl_close($ch);
        if ($response === FALSE) {
            return NULL;
        }
        $decoded = json_decode((string) $response, TRUE);
        return is_array($decoded) ? $decoded : NULL;
    }
}
