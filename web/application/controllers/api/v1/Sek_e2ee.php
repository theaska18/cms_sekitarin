<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Encrypted E2EE key backup envelopes (server never sees the key). */
class Sek_e2ee extends Sek_api_base
{
    public function backup($conversation_id = 0)
    {
        if (!$this->require_method(array('GET', 'POST', 'DELETE')) || !$this->require_auth()) return;
        $this->load->model('sek_chat_model');
        $conversation_id = (int) $conversation_id;
        $user_id = (int) $this->api_auth->user_id();
        if (!$this->sek_chat_model->membership($conversation_id, $user_id)) {
            $this->api_response->error('not_found', 'Percakapan tidak ditemukan.', 404);
            return;
        }
        $method = strtoupper((string) $this->input->method(TRUE));
        if ($method === 'GET') {
            $row = $this->db->where('conversation_id', $conversation_id)
                ->where('user_id', $user_id)->limit(1)->get('sek_e2ee_backup')->row_array();
            $this->api_response->ok(array(
                'envelope' => is_array($row) ? (string) $row['envelope'] : NULL,
                'updated_at' => is_array($row) ? $this->utc($row['updated_at']) : NULL,
            ));
            return;
        }
        if ($method === 'DELETE') {
            $this->db->where('conversation_id', $conversation_id)
                ->where('user_id', $user_id)->delete('sek_e2ee_backup');
            $this->api_response->ok(array('status' => 'deleted'));
            return;
        }
        $body = $this->body();
        if ($body === NULL) return;
        $envelope = trim((string) ($body['envelope'] ?? ''));
        if ($envelope === '' || strlen($envelope) > 4000) {
            $this->api_response->error('validation_error', 'Envelope kunci tidak valid.', 422);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $existing = $this->db->where('conversation_id', $conversation_id)
            ->where('user_id', $user_id)->count_all_results('sek_e2ee_backup') > 0;
        if ($existing) {
            $this->db->where('conversation_id', $conversation_id)
                ->where('user_id', $user_id)->update('sek_e2ee_backup', array(
                    'envelope' => $envelope,
                    'updated_at' => $now,
                ));
        } else {
            $this->db->insert('sek_e2ee_backup', array(
                'conversation_id' => $conversation_id,
                'user_id' => $user_id,
                'envelope' => $envelope,
                'updated_at' => $now,
            ));
        }
        $this->api_response->ok(array('saved' => TRUE, 'updated_at' => $this->utc($now)));
    }
}
