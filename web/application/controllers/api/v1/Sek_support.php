<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** In-app customer support tickets (threaded with admin replies). */
class Sek_support extends Sek_api_base
{
    private function categories()
    {
        return array('order', 'payment', 'account', 'driver', 'safety', 'other');
    }

    /** GET/POST /support/tickets */
    public function tickets()
    {
        if (!$this->require_auth()) {
            return;
        }
        $method = strtoupper((string) $this->input->method(TRUE));
        $user_id = (int) $this->api_auth->user_id();
        if ($method === 'GET') {
            $rows = $this->db->where('user_id', $user_id)
                ->order_by('COALESCE(last_message_at, created_at)', 'DESC', FALSE)
                ->limit(100)->get('sek_support_ticket')->result_array();
            $data = array();
            foreach ($rows as $row) {
                $data[] = $this->ticket_payload($row);
            }
            $this->api_response->ok(array('data' => $data));
            return;
        }
        if ($method !== 'POST') {
            $this->api_response->error('method_not_allowed', 'Metode tidak didukung.', 405);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $subject = trim((string) ($body['subject'] ?? ''));
        $message = trim((string) ($body['message'] ?? ''));
        $category = strtolower(trim((string) ($body['category'] ?? 'other')));
        if (!in_array($category, $this->categories(), TRUE)) {
            $category = 'other';
        }
        if (mb_strlen($subject) < 3 || mb_strlen($subject) > 150) {
            $this->api_response->error('validation_error', 'Subjek minimal 3 karakter.', 422);
            return;
        }
        if (mb_strlen($message) < 5 || mb_strlen($message) > 4000) {
            $this->api_response->error('validation_error', 'Pesan minimal 5 karakter.', 422);
            return;
        }
        $media_id = $this->valid_media($body['media_id'] ?? NULL);
        $now = gmdate('Y-m-d H:i:s');
        $this->db->trans_start();
        $this->db->insert('sek_support_ticket', array(
            'user_id' => $user_id,
            'subject' => mb_substr($subject, 0, 160),
            'category' => $category,
            'status' => 'open',
            'last_message_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        $ticket_id = (int) $this->db->insert_id();
        $this->db->insert('sek_support_message', array(
            'ticket_id' => $ticket_id,
            'sender_type' => 'user',
            'sender_user_id' => $user_id,
            'body' => $message,
            'media_id' => $media_id,
            'created_at' => $now,
        ));
        $this->db->trans_complete();
        if (!$this->db->trans_status()) {
            $this->api_response->error('server_error', 'Tiket gagal dibuat.', 500);
            return;
        }
        $row = $this->db->where('ticket_id', $ticket_id)->get('sek_support_ticket')->row_array();
        $this->api_response->json(array('ticket' => $this->ticket_payload($row)), 201);
    }

    /** GET /support/tickets/{id} */
    public function show($ticket_id = 0)
    {
        if (!$this->require_method('GET') || !$this->require_auth()) {
            return;
        }
        $ticket = $this->owned_ticket((int) $ticket_id);
        if ($ticket === NULL) {
            return;
        }
        $rows = $this->db->where('ticket_id', (int) $ticket_id)
            ->order_by('message_id', 'ASC')->get('sek_support_message')->result_array();
        $messages = array();
        foreach ($rows as $row) {
            $messages[] = array(
                'message_id' => (int) $row['message_id'],
                'sender_type' => (string) $row['sender_type'],
                'body' => (string) $row['body'],
                'media_id' => $row['media_id'] !== NULL ? (int) $row['media_id'] : NULL,
                'created_at' => $this->utc($row['created_at']),
            );
        }
        $this->api_response->ok(array(
            'ticket' => $this->ticket_payload($ticket),
            'messages' => $messages,
        ));
    }

    /** POST /support/tickets/{id}/messages — user reply. */
    public function reply($ticket_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $ticket = $this->owned_ticket((int) $ticket_id);
        if ($ticket === NULL) {
            return;
        }
        if ((string) $ticket['status'] === 'closed') {
            $this->api_response->error('unprocessable', 'Tiket sudah ditutup.', 422);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $message = trim((string) ($body['message'] ?? ''));
        if (mb_strlen($message) < 1 || mb_strlen($message) > 4000) {
            $this->api_response->error('validation_error', 'Pesan 1–4000 karakter.', 422);
            return;
        }
        $media_id = $this->valid_media($body['media_id'] ?? NULL);
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_support_message', array(
            'ticket_id' => (int) $ticket['ticket_id'],
            'sender_type' => 'user',
            'sender_user_id' => (int) $this->api_auth->user_id(),
            'body' => $message,
            'media_id' => $media_id,
            'created_at' => $now,
        ));
        $this->db->where('ticket_id', (int) $ticket['ticket_id'])->update('sek_support_ticket', array(
            'status' => 'open',
            'last_message_at' => $now,
            'updated_at' => $now,
        ));
        $this->api_response->json(array('status' => 'sent'), 201);
    }

    /** POST /support/tickets/{id}/close */
    public function close($ticket_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $ticket = $this->owned_ticket((int) $ticket_id);
        if ($ticket === NULL) {
            return;
        }
        $this->db->where('ticket_id', (int) $ticket['ticket_id'])->update('sek_support_ticket', array(
            'status' => 'closed',
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ));
        $this->api_response->ok(array('status' => 'closed'));
    }

    private function owned_ticket($ticket_id)
    {
        $row = $this->db->where('ticket_id', $ticket_id)
            ->where('user_id', (int) $this->api_auth->user_id())
            ->limit(1)->get('sek_support_ticket')->row_array();
        if (!is_array($row)) {
            $this->api_response->error('not_found', 'Tiket bantuan tidak ditemukan.', 404);
            return NULL;
        }
        return $row;
    }

    private function valid_media($value)
    {
        $media_id = $value !== NULL ? (int) $value : 0;
        if ($media_id <= 0) {
            return NULL;
        }
        $media = $this->db->where('media_id', $media_id)->limit(1)->get('sek_media')->row_array();
        if (!is_array($media) || (int) $media['owner_user_id'] !== (int) $this->api_auth->user_id()) {
            return NULL;
        }
        return $media_id;
    }

    private function ticket_payload($row)
    {
        return array(
            'ticket_id' => (int) $row['ticket_id'],
            'subject' => (string) $row['subject'],
            'category' => (string) $row['category'],
            'status' => (string) $row['status'],
            'created_at' => $this->utc($row['created_at']),
            'updated_at' => $this->utc($row['updated_at']),
            'last_message_at' => $row['last_message_at'] !== NULL ? $this->utc($row['last_message_at']) : NULL,
        );
    }
}
