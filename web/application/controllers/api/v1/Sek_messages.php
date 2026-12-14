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
            $payload['body'] = json_encode(array(
                'question' => $question,
                'options' => array_values($options),
                'multiple' => !empty($body['multiple']),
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

        $recipients = array();
        foreach ($this->sek_chat_model->members($conversation_id) as $member) {
            if ((int) $member['user_id'] === (int) $this->api_auth->user_id()) {
                continue;
            }
            if (!empty($member['muted_at'])) {
                continue;
            }
            $recipients[] = (int) $member['user_id'];
        }
        if ($recipients) {
            $preview = $type === 'text'
                ? mb_substr((string) $payload['body'], 0, 160)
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
