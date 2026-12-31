<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Message history, sending, editing, and soft deletion. */
class Sek_messages extends Sek_api_base
{
    public function index($conversation_id = 0)
    {
        if (!$this->require_method(array('GET', 'POST'))) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        if ($this->conversation_membership((int) $conversation_id) === NULL) {
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) === 'POST') {
            $this->send_message((int) $conversation_id);
            return;
        }
        $this->dispatch_due_scheduled((int) $conversation_id);
        $this->list_messages((int) $conversation_id);
    }

    public function show($message_id = 0)
    {
        if (!$this->require_method(array('PATCH', 'DELETE'))) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $message = $this->sek_chat_model->message((int) $message_id);
        if (!is_array($message)) {
            $this->api_response->error('not_found', 'Pesan tidak ditemukan.', 404);
            return;
        }
        if ($this->conversation_membership((int) $message['conversation_id']) === NULL) {
            return;
        }

        if (strtoupper((string) $this->input->method(TRUE)) === 'DELETE') {
            $this->delete_message($message);
            return;
        }
        $this->edit_message($message);
    }

    public function reaction($message_id = 0)
    {
        if (!$this->require_method('POST')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $message = $this->sek_chat_model->message((int) $message_id);
        if (!is_array($message)) {
            $this->api_response->error('not_found', 'Pesan tidak ditemukan.', 404);
            return;
        }
        if ($this->conversation_membership((int) $message['conversation_id']) === NULL) {
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $reaction = isset($body['reaction']) ? trim((string) $body['reaction']) : '';
        $allowed = array('❤️', '👍', '😂', '😮', '😢', '🙏');
        if ($reaction !== '' && !in_array($reaction, $allowed, TRUE)) {
            $this->api_response->error('validation_error', 'Reaction tidak valid.', 422);
            return;
        }
        $this->sek_chat_model->set_reaction(
            (int) $message_id,
            $this->api_auth->user_id(),
            $reaction
        );
        $summary = $this->sek_chat_model->reaction_summary(
            array((int) $message_id),
            $this->api_auth->user_id()
        );
        $reactions = isset($summary[(int) $message_id])
            ? $summary[(int) $message_id]['reactions'] : array();
        $payload = array(
            'message_id' => (int) $message_id,
            'conversation_id' => (int) $message['conversation_id'],
            'user_id' => (int) $this->api_auth->user_id(),
            'reaction' => $reaction !== '' ? $reaction : NULL,
            'reactions' => $reactions,
        );
        $this->sek_realtime->publish((int) $message['conversation_id'], 'message.reaction', $payload);
        $this->api_response->ok(array(
            'status' => $reaction !== '' ? 'reacted' : 'removed',
            'message_id' => (int) $message_id,
            'reactions' => $reactions,
            'my_reaction' => $reaction !== '' ? $reaction : NULL,
        ));
    }

    public function vote($message_id = 0)
    {
        if (!$this->require_method('POST')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $message = $this->sek_chat_model->message((int) $message_id);
        if (!is_array($message)
            || (string) $message['type'] !== 'poll'
            || !empty($message['deleted_at'])) {
            $this->api_response->error('not_found', 'Poll tidak ditemukan.', 404);
            return;
        }
        if ($this->conversation_membership((int) $message['conversation_id']) === NULL) {
            return;
        }
        $data = json_decode((string) $message['body'], TRUE);
        $options = is_array($data) && isset($data['options']) && is_array($data['options'])
            ? $data['options'] : array();
        $multiple = is_array($data) && !empty($data['multiple']);
        if (is_array($data) && (!empty($data['closed']) || (!empty($data['closes_at']) && strtotime((string) $data['closes_at']) <= time()))) {
            $this->api_response->error('unprocessable', 'Poll sudah ditutup.', 422);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $requested = isset($body['options']) && is_array($body['options'])
            ? $body['options'] : array();
        $selection = array();
        foreach ($requested as $index) {
            $index = (int) $index;
            if ($index >= 0 && $index < count($options) && !in_array($index, $selection, TRUE)) {
                $selection[] = $index;
            }
            if (!$multiple) {
                break;
            }
        }
        $userId = (int) $this->api_auth->user_id();
        $this->db->trans_start();
        $this->db->where('message_id', (int) $message_id)
            ->where('user_id', $userId)
            ->delete('sek_poll_vote');
        foreach ($selection as $index) {
            $this->db->insert('sek_poll_vote', array(
                'message_id' => (int) $message_id,
                'user_id' => $userId,
                'option_index' => (int) $index,
                'created_at' => gmdate('Y-m-d H:i:s'),
            ));
        }
        $this->db->trans_complete();
        if (!$this->db->trans_status()) {
            $this->api_response->error('server_error', 'Suara gagal disimpan.', 500);
            return;
        }
        $payload = $this->poll_payload($message, $userId);
        $this->sek_realtime->publish((int) $message['conversation_id'], 'message.poll', array(
            'message_id' => (int) $message_id,
            'conversation_id' => (int) $message['conversation_id'],
            'user_id' => $userId,
            'poll' => $payload,
        ));
        $this->api_response->ok(array('poll' => $payload));
    }

    /** POST /messages/{id}/translate — translate a text message via AI. */
    public function translate($message_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $message = $this->sek_chat_model->message((int) $message_id);
        if (!is_array($message)) {
            $this->api_response->error('not_found', 'Pesan tidak ditemukan.', 404);
            return;
        }
        if ($this->conversation_membership((int) $message['conversation_id']) === NULL) return;
        if (!empty($message['deleted_at']) || (string) $message['type'] !== 'text') {
            $this->api_response->error('unprocessable', 'Hanya pesan teks yang dapat diterjemahkan.', 422);
            return;
        }
        $body_text = (string) ($message['body'] ?? '');
        if (strpos($body_text, 'e2ee:v1:') === 0) {
            $this->api_response->error('unprocessable', 'Pesan terenkripsi tidak dapat diterjemahkan server.', 422);
            return;
        }
        $body = $this->body();
        $lang = is_array($body) && isset($body['lang']) ? preg_replace('/[^A-Za-z-]/', '', (string) $body['lang']) : 'en';
        if ($lang === '') $lang = 'en';
        $this->load->model('sek_ai_model');
        $result = $this->sek_ai_model->translate_text($body_text, $lang);
        if (!is_array($result) || ($result['status'] ?? '') !== 'ok') {
            $this->api_response->error('unprocessable', 'Terjemahan tidak tersedia saat ini.', 422);
            return;
        }
        $this->api_response->ok(array(
            'message_id' => (int) $message_id,
            'lang' => $lang,
            'translation' => (string) $result['translation'],
        ));
    }

    /** POST /conversations/{id}/messages/schedule — schedule a text message. */
    public function schedule($conversation_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        if ($this->conversation_membership((int) $conversation_id) === NULL) return;
        $body = $this->body();
        if ($body === NULL) return;
        $text = isset($body['body']) ? trim((string) $body['body']) : '';
        if ($text === '' || mb_strlen($text) > 4000) {
            $this->api_response->error('validation_error', 'Isi pesan 1–4000 karakter.', 422);
            return;
        }
        $send_at_raw = isset($body['send_at']) ? trim((string) $body['send_at']) : '';
        $ts = $send_at_raw !== '' ? strtotime($send_at_raw) : FALSE;
        if ($ts === FALSE || $ts <= time()) {
            $this->api_response->error('validation_error', 'Waktu kirim harus di masa depan.', 422);
            return;
        }
        if ($ts > time() + 30 * 86400) {
            $this->api_response->error('validation_error', 'Jadwal maksimal 30 hari ke depan.', 422);
            return;
        }
        $reply_to = NULL;
        if (!empty($body['reply_to_message_id'])) {
            $reply = $this->sek_chat_model->message((int) $body['reply_to_message_id']);
            if (!is_array($reply) || (int) $reply['conversation_id'] !== (int) $conversation_id) {
                $this->api_response->error('validation_error', 'reply_to_message_id tidak valid.', 422);
                return;
            }
            $reply_to = (int) $reply['message_id'];
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_scheduled_message', array(
            'conversation_id' => (int) $conversation_id,
            'sender_user_id' => (int) $this->api_auth->user_id(),
            'sender_account_id' => $this->sender_account_id(),
            'body' => $text,
            'reply_to_message_id' => $reply_to,
            'send_at' => gmdate('Y-m-d H:i:s', $ts),
            'status' => 'pending',
            'created_at' => $now,
            'updated_at' => $now,
        ));
        $id = (int) $this->db->insert_id();
        $row = $this->db->where('scheduled_id', $id)->get('sek_scheduled_message')->row_array();
        $this->api_response->json(array('scheduled' => $this->scheduled_payload($row)), 201);
    }

    /** GET /messages/scheduled?conversation_id= — pending scheduled messages. */
    public function scheduled()
    {
        if (!$this->require_method('GET') || !$this->require_auth()) return;
        $this->db->where('sender_user_id', (int) $this->api_auth->user_id())
            ->where('status', 'pending');
        $conv = (int) $this->input->get('conversation_id', TRUE);
        if ($conv > 0) $this->db->where('conversation_id', $conv);
        $rows = $this->db->order_by('send_at', 'ASC')->limit(100)
            ->get('sek_scheduled_message')->result_array();
        $data = array();
        foreach ($rows as $row) $data[] = $this->scheduled_payload($row);
        $this->api_response->ok(array('data' => $data));
    }

    /** POST/DELETE /messages/scheduled/{id} — cancel a pending scheduled message. */
    public function cancel_scheduled($scheduled_id = 0)
    {
        if (!$this->require_method(array('DELETE', 'POST')) || !$this->require_auth()) return;
        $row = $this->db->where('scheduled_id', (int) $scheduled_id)->limit(1)
            ->get('sek_scheduled_message')->row_array();
        if (!is_array($row) || (int) $row['sender_user_id'] !== (int) $this->api_auth->user_id()) {
            $this->api_response->error('not_found', 'Pesan terjadwal tidak ditemukan.', 404);
            return;
        }
        if ((string) $row['status'] !== 'pending') {
            $this->api_response->error('unprocessable', 'Pesan sudah diproses.', 422);
            return;
        }
        $this->db->where('scheduled_id', (int) $scheduled_id)->update('sek_scheduled_message', array(
            'status' => 'cancelled',
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ));
        $this->api_response->ok(array('status' => 'cancelled'));
    }

    private function dispatch_due_scheduled($conversation_id)
    {
        $now = gmdate('Y-m-d H:i:s');
        $rows = $this->db->where('conversation_id', (int) $conversation_id)
            ->where('status', 'pending')->where('send_at <=', $now)
            ->order_by('scheduled_id', 'ASC')->limit(20)
            ->get('sek_scheduled_message')->result_array();
        if (!$rows) return;
        $this->load->library('sek_realtime');
        foreach ($rows as $row) {
            $this->db->where('scheduled_id', (int) $row['scheduled_id'])
                ->where('status', 'pending')->update('sek_scheduled_message', array('status' => 'sending'));
            if ($this->db->affected_rows() < 1) continue;
            $payload = array('type' => 'text', 'body' => (string) $row['body']);
            if (!empty($row['reply_to_message_id'])) $payload['reply_to_message_id'] = (int) $row['reply_to_message_id'];
            $message_id = $this->sek_chat_model->create_message(
                (int) $row['conversation_id'],
                (int) $row['sender_user_id'],
                $row['sender_account_id'] !== NULL ? (int) $row['sender_account_id'] : NULL,
                $payload
            );
            if ($message_id === NULL) continue;
            $this->db->where('scheduled_id', (int) $row['scheduled_id'])->update('sek_scheduled_message', array(
                'status' => 'sent',
                'message_id' => $message_id,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ));
            $message = $this->sek_chat_model->message($message_id);
            if (is_array($message)) {
                $out = $this->message_payload($message, array(), (int) $row['sender_user_id']);
                $this->sek_realtime->publish((int) $row['conversation_id'], 'message.created', $out);
            }
        }
    }

    private function scheduled_payload($row)
    {
        return array(
            'scheduled_id' => (int) $row['scheduled_id'],
            'conversation_id' => (int) $row['conversation_id'],
            'body' => (string) $row['body'],
            'send_at' => $this->utc($row['send_at']),
            'status' => (string) $row['status'],
            'created_at' => $this->utc($row['created_at']),
        );
    }

    /** GET /messages/search?q= — global message search for the current user. */
    public function search()
    {
        if (!$this->require_method('GET') || !$this->require_auth()) {
            return;
        }
        $query = trim((string) $this->input->get('q', TRUE));
        if (mb_strlen($query) < 2) {
            $this->api_response->ok(array('data' => array()));
            return;
        }
        $rows = $this->sek_chat_model->search_messages(
            (int) $this->api_auth->user_id(),
            mb_substr($query, 0, 100),
            80
        );
        $data = array();
        foreach ($rows as $row) {
            $payload = $this->message_payload($row, array(), $this->api_auth->user_id());
            $data[] = $payload;
        }
        $this->api_response->ok(array('data' => $data));
    }

    /** POST /messages/{id}/remove-media — remove the attachment only. */
    public function remove_media($message_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $message = $this->sek_chat_model->message((int) $message_id);
        if (!is_array($message)) {
            $this->api_response->error('not_found', 'Pesan tidak ditemukan.', 404);
            return;
        }
        if ($this->conversation_membership((int) $message['conversation_id']) === NULL) {
            return;
        }
        if ((int) $message['sender_user_id'] !== (int) $this->api_auth->user_id()) {
            $this->api_response->error('forbidden', 'Hanya pengirim yang dapat menghapus media.', 403);
            return;
        }
        if (!in_array((string) $message['type'], array('image', 'file', 'audio'), TRUE)
            || !empty($message['deleted_at'])) {
            $this->api_response->error('unprocessable', 'Pesan ini tidak memiliki media.', 422);
            return;
        }
        $this->sek_chat_model->clear_message_media((int) $message_id);
        $fresh = $this->sek_chat_model->message((int) $message_id);
        $payload = $this->message_payload($fresh, array(), $this->api_auth->user_id());
        $this->sek_realtime->publish((int) $message['conversation_id'], 'message.updated', $payload);
        $this->api_response->ok(array('message' => $payload));
    }

    /** POST /messages/{id}/poll/close — creator closes a poll. */
    public function poll_close($message_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) {
            return;
        }
        $message = $this->sek_chat_model->message((int) $message_id);
        if (!is_array($message) || (string) $message['type'] !== 'poll'
            || !empty($message['deleted_at'])) {
            $this->api_response->error('not_found', 'Poll tidak ditemukan.', 404);
            return;
        }
        if ($this->conversation_membership((int) $message['conversation_id']) === NULL) {
            return;
        }
        if ((int) $message['sender_user_id'] !== (int) $this->api_auth->user_id()) {
            $this->api_response->error('forbidden', 'Hanya pembuat poll yang dapat menutupnya.', 403);
            return;
        }
        $data = json_decode((string) $message['body'], TRUE);
        if (!is_array($data)) {
            $this->api_response->error('unprocessable', 'Poll tidak valid.', 422);
            return;
        }
        $data['closed'] = TRUE;
        $this->sek_chat_model->update_message((int) $message_id, json_encode($data, JSON_UNESCAPED_UNICODE));
        $fresh = $this->sek_chat_model->message((int) $message_id);
        $poll = $this->poll_payload($fresh, (int) $this->api_auth->user_id());
        $this->sek_realtime->publish((int) $message['conversation_id'], 'message.poll', array(
            'message_id' => (int) $message_id,
            'conversation_id' => (int) $message['conversation_id'],
            'user_id' => (int) $this->api_auth->user_id(),
            'poll' => $poll,
        ));
        $this->api_response->ok(array('poll' => $poll));
    }

    private function list_messages($conversation_id)
    {
        $limit = (int) $this->input->get('limit', TRUE);
        $limit = $limit > 0 ? min(100, $limit) : 50;
        $before = $this->input->get('before_id', TRUE);
        $after = $this->input->get('after_id', TRUE);
        $before = $before !== NULL && $before !== '' ? (int) $before : NULL;
        $after = $after !== NULL && $after !== '' ? (int) $after : NULL;

        $membership = $this->sek_chat_model->membership($conversation_id, $this->api_auth->user_id());
        $expired_cutoff = $this->sek_chat_model->disappear_cutoff($conversation_id);
        if ($expired_cutoff !== NULL) {
            $this->sek_chat_model->purge_expired_media($conversation_id, $expired_cutoff);
        }
        $cleared_before = is_array($membership) && $membership['cleared_before_message_id'] !== NULL
            ? (int) $membership['cleared_before_message_id'] : 0;
        $rows = $this->sek_chat_model->messages(
            $conversation_id,
            $limit + 1,
            $before,
            $after,
            $cleared_before,
            $this->api_auth->user_id()
        );
        $has_more = count($rows) > $limit;
        if ($has_more) {
            $rows = $after !== NULL ? array_slice($rows, 0, $limit) : array_slice($rows, 1);
        }
        $ids = array();
        foreach ($rows as $row) {
            $ids[] = (int) $row['message_id'];
        }
        if ($ids) {
            $this->sek_chat_model->mark_delivered($conversation_id, $this->api_auth->user_id(), $ids);
            $this->sek_realtime->publish($conversation_id, 'messages.delivered', array(
                'message_ids' => $ids,
                'user_id' => (int) $this->api_auth->user_id(),
            ), $this->api_auth->user_id());
        }
        $counts = $this->sek_chat_model->receipt_counts($ids);
        $reactions = $this->sek_chat_model->reaction_summary($ids, $this->api_auth->user_id());
        $data = array();
        foreach ($rows as $row) {
            $message_id = (int) $row['message_id'];
            $data[] = $this->message_payload(
                $row,
                $counts,
                $this->api_auth->user_id(),
                isset($reactions[$message_id]) ? $reactions[$message_id] : array()
            );
        }
        $this->api_response->ok(array('data' => $data, 'has_more' => $has_more));
    }

    private function send_message($conversation_id)
    {
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $type = isset($body['type']) ? strtolower(trim((string) $body['type'])) : 'text';
        if (!in_array($type, array('text', 'image', 'file', 'audio', 'location', 'poll'), TRUE)) {
            $this->api_response->error('validation_error', 'Tipe pesan tidak valid.', 422);
            return;
        }

        $payload = array('type' => $type);
        if ($type === 'text') {
            $text = isset($body['body']) ? trim((string) $body['body']) : '';
            if ($text === '' || mb_strlen($text) > 4000) {
                $this->api_response->error('validation_error', 'Isi pesan 1–4000 karakter.', 422, array('body' => 'Wajib diisi.'));
                return;
            }
            $payload['body'] = $text;
        } elseif (in_array($type, array('image', 'file', 'audio'), TRUE)) {
            $media_id = isset($body['media_id']) ? (int) $body['media_id'] : 0;
            $media = $this->sek_media_model->find($media_id);
            if (!is_array($media)
                || (int) $media['owner_user_id'] !== (int) $this->api_auth->user_id()
                || (string) $media['status'] !== 'ready'
                || !in_array((string) $media['purpose'], array('chat', 'document'), TRUE)) {
                $this->api_response->error('validation_error', 'media_id tidak valid.', 422);
                return;
            }
            $payload['media_id'] = $media_id;
            if (isset($body['body'])) {
                $payload['body'] = trim((string) $body['body']);
            }
        } elseif ($type === 'location') {
            if (!$this->valid_lat(isset($body['lat']) ? $body['lat'] : NULL)
                || !$this->valid_lng(isset($body['lng']) ? $body['lng'] : NULL)) {
                $this->api_response->error('validation_error', 'lat/lng tidak valid.', 422);
                return;
            }
            $label = isset($body['label']) ? trim((string) $body['label']) : NULL;
            if ($label !== NULL && mb_strlen($label) > 255) {
                $this->api_response->error('validation_error', 'Label lokasi maksimal 255 karakter.', 422);
                return;
            }
            $payload['latitude'] = (float) $body['lat'];
            $payload['longitude'] = (float) $body['lng'];
            $payload['location_label'] = $label;
        }

        if ($type === 'poll') {
            $question = isset($body['question']) ? trim((string) $body['question']) : '';
            $rawOptions = isset($body['options']) && is_array($body['options']) ? $body['options'] : array();
            $options = array();
            foreach ($rawOptions as $option) {
                $clean = trim((string) $option);
                if ($clean !== '') {
                    $options[] = mb_substr($clean, 0, 80);
                }
            }
            if ($question === '' || mb_strlen($question) > 200 || count($options) < 2 || count($options) > 10) {
                $this->api_response->error('validation_error',
                    'Poll butuh pertanyaan (maks 200) dan 2–10 opsi.', 422);
                return;
            }
            $closes_at = NULL;
            if (!empty($body['closes_at'])) {
                $ts = strtotime((string) $body['closes_at']);
                if ($ts !== FALSE && $ts > time()) {
                    $closes_at = gmdate('Y-m-d H:i:s', $ts);
                }
            }
            $payload['body'] = json_encode(array(
                'question' => $question,
                'options' => array_values($options),
                'multiple' => !empty($body['multiple']),
                'anonymous' => !empty($body['anonymous']),
                'closes_at' => $closes_at,
            ), JSON_UNESCAPED_UNICODE);
        }

        if (!empty($body['reply_to_message_id'])) {
            $reply = $this->sek_chat_model->message((int) $body['reply_to_message_id']);
            if (!is_array($reply) || (int) $reply['conversation_id'] !== $conversation_id) {
                $this->api_response->error('validation_error', 'reply_to_message_id tidak valid.', 422);
                return;
            }
            $payload['reply_to_message_id'] = (int) $body['reply_to_message_id'];
        }

        $sender_account_id = $this->sender_account_id();
        $message_id = $this->sek_chat_model->create_message(
            $conversation_id,
            $this->api_auth->user_id(),
            $sender_account_id,
            $payload
        );
        if ($message_id === NULL) {
            $this->api_response->error('server_error', 'Pesan gagal disimpan.', 500);
            return;
        }
        $message = $this->sek_chat_model->message($message_id);
        $payload_out = $this->message_payload($message, array(), $this->api_auth->user_id());
        $this->sek_realtime->publish($conversation_id, 'message.created', $payload_out);
        if ($type === 'text') {
            $this->maybe_auto_reply($conversation_id, (string) ($payload['body'] ?? ''), $sender_account_id);
        }

        // A direct chat the other side deleted must come back with this
        // message (groups keep their leave semantics).
        $conversation_row = $this->sek_chat_model->find($conversation_id);
        if (is_array($conversation_row)
            && (string) $conversation_row['type'] === 'direct') {
            $revived = $this->sek_chat_model->left_member_ids($conversation_id);
            if ($revived) {
                $this->sek_chat_model->reactivate_direct_members($conversation_id);
                // Tell the recipient's open chat list to reload and subscribe
                // again; otherwise the revived conversation only appears on
                // the next periodic refresh.
                foreach ($revived as $revived_user_id) {
                    $this->sek_realtime->publish_user(
                        $revived_user_id,
                        'conversation.revived',
                        array('conversation_id' => (int) $conversation_id)
                    );
                }
            }
        }

        $member_rows = $this->sek_chat_model->members($conversation_id);
        $mention_user_ids = array();
        if (is_array($conversation_row)
            && (string) ($conversation_row['type'] ?? '') === 'group'
            && $type === 'text') {
            $handles = array();
            if (isset($body['mentions']) && is_array($body['mentions'])) {
                foreach ($body['mentions'] as $raw_handle) {
                    $clean = strtolower(ltrim(trim((string) $raw_handle), '@'));
                    if ($clean !== '') {
                        $handles[$clean] = TRUE;
                    }
                }
            }
            $plain_text = (string) ($payload['body'] ?? '');
            if (strpos($plain_text, 'e2ee:v1:') !== 0
                && preg_match_all('/(?<![A-Za-z0-9._-])@([A-Za-z0-9._-]+)/u', $plain_text, $matches)) {
                foreach ($matches[1] as $raw_handle) {
                    $clean = strtolower((string) $raw_handle);
                    if ($clean !== '') {
                        $handles[$clean] = TRUE;
                    }
                }
            }
            if (!empty($handles)) {
                $mention_all = isset($handles['all']);
                $by_handle = array();
                $sender_user_id = (int) $this->api_auth->user_id();
                foreach ($member_rows as $member) {
                    $uid = (int) $member['user_id'];
                    if (isset($member['personal_handle'])
                        && $member['personal_handle'] !== NULL
                        && trim((string) $member['personal_handle']) !== '') {
                        $by_handle[strtolower(trim((string) $member['personal_handle']))] = $uid;
                    }
                    if ($mention_all && $uid !== $sender_user_id) {
                        $mention_user_ids[$uid] = TRUE;
                    }
                }
                if (!$mention_all) {
                    foreach ($handles as $handle_key => $unused) {
                        if (isset($by_handle[$handle_key])) {
                            $uid = (int) $by_handle[$handle_key];
                            if ($uid !== (int) $this->api_auth->user_id()) {
                                $mention_user_ids[$uid] = TRUE;
                            }
                        }
                    }
                }
            }
        }

        $recipients = array();
        foreach ($member_rows as $member) {
            $uid = (int) $member['user_id'];
            if ($uid === (int) $this->api_auth->user_id()) {
                continue;
            }
            $mentioned = isset($mention_user_ids[$uid]);
            if (!empty($member['muted_at']) && !$mentioned) {
                continue;
            }
            $recipients[] = $uid;
        }
        if ($recipients) {
            $is_e2ee = $type === 'text' && strpos((string) $payload['body'], 'e2ee:v1:') === 0;
            $preview = $type === 'text'
                ? ($is_e2ee ? 'Pesan terenkripsi' : mb_substr((string) $payload['body'], 0, 160))
                : ($type === 'image' ? 'Mengirim gambar'
                    : ($type === 'audio' ? 'Mengirim audio'
                    : ($type === 'location' ? 'Membagikan lokasi'
                    : ($type === 'poll' ? 'Membuat poll' : 'Mengirim file'))));
            $title = (string) $this->api_auth->user()['display_name'];
            if ($sender_account_id !== NULL) {
                $sender_account = $this->sek_account_model->find($sender_account_id);
                if (is_array($sender_account) && trim((string) $sender_account['display_name']) !== '') {
                    $title = (string) $sender_account['display_name'];
                }
            }
            $this->sek_notifier->notify_users(
                $recipients,
                'chat_message',
                $title,
                $preview,
                array('conversation_id' => $conversation_id, 'message_id' => $message_id)
            );
        }
        $this->api_response->json(array('message' => $payload_out), 201);
    }

    /** Reply automatically when a direct chat message hits a business keyword. */
    private function maybe_auto_reply($conversation_id, $text, $sender_account_id)
    {
        $text = trim((string) $text);
        if ($text === '' || strpos($text, 'e2ee:v1:') === 0) return;
        try {
            if (!$this->db->table_exists('sek_auto_reply')) return;
            $conv = $this->sek_chat_model->find((int) $conversation_id);
            if (!is_array($conv) || (string) ($conv['type'] ?? '') !== 'direct') return;
            $a = (int) ($conv['direct_account_a_id'] ?? 0);
            $b = (int) ($conv['direct_account_b_id'] ?? 0);
            $sender = (int) $sender_account_id;
            $other = $sender === $a ? $b : ($sender === $b ? $a : 0);
            if ($other <= 0 || $other === $sender) return;
            $account = $this->sek_account_model->find($other);
            if (!is_array($account) || (string) $account['type_code'] === 'personal') return;
            $rules = $this->db->where('account_id', $other)->where('active', 1)
                ->order_by('reply_id', 'ASC')->get('sek_auto_reply')->result_array();
            if (!$rules) return;
            $lower = mb_strtolower($text);
            $matched = NULL;
            foreach ($rules as $rule) {
                $keyword = mb_strtolower(trim((string) $rule['keyword']));
                if ($keyword === '') continue;
                if ((int) $rule['exact_match'] === 1) {
                    if ($lower === $keyword) { $matched = $rule; break; }
                } elseif (mb_strpos($lower, $keyword) !== FALSE) {
                    $matched = $rule; break;
                }
            }
            if ($matched === NULL) return;
            $owner_user_id = (int) $account['user_id'];
            if ($owner_user_id === (int) $this->api_auth->user_id()) return;
            $message_id = $this->sek_chat_model->create_message(
                (int) $conversation_id,
                $owner_user_id,
                $other,
                array('type' => 'text', 'body' => (string) $matched['reply_text'])
            );
            if ($message_id === NULL) return;
            $reply = $this->sek_chat_model->message($message_id);
            $payload = $this->message_payload($reply, array(), $owner_user_id);
            $payload['auto_reply'] = TRUE;
            $this->sek_realtime->publish((int) $conversation_id, 'message.created', $payload);
        } catch (Exception $e) {
        }
    }

    private function edit_message($message)
    {
        if ((int) $message['sender_user_id'] !== (int) $this->api_auth->user_id()) {
            $this->api_response->error('forbidden', 'Hanya pengirim yang dapat mengubah pesan.', 403);
            return;
        }
        if ((string) $message['type'] !== 'text' || !empty($message['deleted_at'])) {
            $this->api_response->error('unprocessable', 'Pesan ini tidak dapat diubah.', 422);
            return;
        }
        if (strtotime((string) $message['created_at']) + 900 < time()) {
            $this->api_response->error('unprocessable', 'Batas waktu ubah pesan (15 menit) sudah lewat.', 422);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $text = isset($body['body']) ? trim((string) $body['body']) : '';
        if ($text === '' || mb_strlen($text) > 4000) {
            $this->api_response->error('validation_error', 'Isi pesan 1–4000 karakter.', 422);
            return;
        }
        $this->sek_chat_model->update_message((int) $message['message_id'], $text);
        $fresh = $this->sek_chat_model->message((int) $message['message_id']);
        $payload = $this->message_payload($fresh, array(), $this->api_auth->user_id());
        $this->sek_realtime->publish((int) $message['conversation_id'], 'message.updated', $payload);
        $this->api_response->ok(array('message' => $payload));
    }

    private function delete_message($message)
    {
        $for_everyone = $this->api_validation->bool_value(
            $this->input->get('for_everyone', TRUE)
        );
        if (!$for_everyone) {
            $this->sek_chat_model->hide_message(
                (int) $message['message_id'],
                $this->api_auth->user_id()
            );
            $this->api_response->ok(array(
                'status' => 'hidden',
                'message_id' => (int) $message['message_id'],
            ));
            return;
        }
        $is_sender = (int) $message['sender_user_id'] === (int) $this->api_auth->user_id();
        $membership = $this->sek_chat_model->membership((int) $message['conversation_id'], $this->api_auth->user_id());
        $is_owner = is_array($membership) && (string) $membership['role'] === 'owner';
        if (!$is_sender && !$is_owner) {
            $this->api_response->error('forbidden', 'Tidak dapat menghapus pesan ini.', 403);
            return;
        }
        $this->sek_chat_model->delete_message((int) $message['message_id']);
        $payload = array(
            'message_id' => (int) $message['message_id'],
            'conversation_id' => (int) $message['conversation_id'],
            'deleted_at' => $this->utc(gmdate('Y-m-d H:i:s')),
            'body' => NULL,
            'media_id' => NULL,
        );
        $this->sek_realtime->publish((int) $message['conversation_id'], 'message.deleted', $payload);
        $this->api_response->ok(array('status' => 'deleted', 'message' => $payload));
    }

    private function conversation_membership($conversation_id)
    {
        $membership = $this->sek_chat_model->membership($conversation_id, $this->api_auth->user_id());
        if (!is_array($membership)) {
            $this->api_response->error('not_found', 'Percakapan tidak ditemukan.', 404);
            return NULL;
        }
        return $membership;
    }

    private function sender_account_id()
    {
        $raw = trim((string) $this->input->get_request_header('X-Account-Id', TRUE));
        if ($raw !== '' && ctype_digit($raw)
            && $this->sek_account_model->member_role((int) $raw, $this->api_auth->user_id()) !== NULL) {
            return (int) $raw;
        }
        return $this->active_account_id();
    }
}
