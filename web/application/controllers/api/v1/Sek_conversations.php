<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Chat conversations, membership, read state, typing, and live location. */
class Sek_conversations extends Sek_api_base
{
    public function index()
    {
        if (!$this->require_method(array('GET', 'POST'))) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) === 'POST') {
            $this->create_conversation();
            return;
        }

        $this->dispatch_due_scheduled((int) $this->api_auth->user_id());
        $this->dispatch_call_reminders((int) $this->api_auth->user_id());
        $data = array();
        foreach ($this->sek_chat_model->list_conversations(
            $this->api_auth->user_id()
        ) as $row) {
            $data[] = $this->conversation_payload($row, $this->api_auth->user_id(), FALSE);
        }
        $this->api_response->ok(array('data' => $data));
    }

    /** Sends reminders for upcoming scheduled group calls in this user's chats. */
    private function dispatch_call_reminders($user_id)
    {
        if (!$this->db->table_exists('sek_call_schedule')) return;
        $now = gmdate('Y-m-d H:i:s');
        $soon = gmdate('Y-m-d H:i:s', time() + 300);
        $rows = $this->db->query(
            'SELECT cs.* FROM sek_call_schedule cs
             INNER JOIN sek_conversation_member cm ON cm.conversation_id = cs.conversation_id
             WHERE cs.status = ? AND cs.reminded_at IS NULL AND cs.scheduled_at <= ?
               AND cs.scheduled_at >= ? AND cm.user_id = ?
             ORDER BY cs.scheduled_at ASC LIMIT 20',
            array('scheduled', $soon, gmdate('Y-m-d H:i:s', time() - 1800), (int) $user_id)
        )->result_array();
        if (!$rows) return;
        $this->load->library('sek_notifier');
        foreach ($rows as $row) {
            $this->db->where('schedule_id', (int) $row['schedule_id'])
                ->where('reminded_at IS NULL', NULL, FALSE)
                ->update('sek_call_schedule', array('reminded_at' => $now));
            if ($this->db->affected_rows() < 1) continue;
            $members = $this->db->select('user_id')->where('conversation_id', (int) $row['conversation_id'])
                ->get('sek_conversation_member')->result_array();
            $ids = array();
            foreach ($members as $member) $ids[] = (int) $member['user_id'];
            if (!$ids) continue;
            $this->sek_notifier->notify_users(
                $ids,
                'call_schedule',
                'Panggilan grup terjadwal',
                (string) $row['title'] . ' segera dimulai.',
                array(
                    'conversation_id' => (int) $row['conversation_id'],
                    'schedule_id' => (int) $row['schedule_id'],
                    'scheduled_at' => $this->utc($row['scheduled_at']),
                )
            );
        }
    }

    /** Delivers due scheduled messages for any conversation of this user. */
    private function dispatch_due_scheduled($user_id)
    {
        $now = gmdate('Y-m-d H:i:s');
        $rows = $this->db->query(
            'SELECT sm.* FROM sek_scheduled_message sm
             INNER JOIN sek_conversation_member cm ON cm.conversation_id = sm.conversation_id
             WHERE sm.status = ? AND sm.send_at <= ? AND cm.user_id = ?
             ORDER BY sm.scheduled_id ASC LIMIT 30',
            array('pending', $now, (int) $user_id)
        )->result_array();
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

    public function show($conversation_id = 0)
    {
        if (!$this->require_method(array('GET', 'PATCH', 'DELETE'))) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) === 'PATCH') {
            $this->update($conversation_id);
            return;
        }
        $conversation = $this->conversation_for((int) $conversation_id);
        if ($conversation === NULL) {
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) === 'DELETE') {
            $is_direct = (string) $conversation['type'] === 'direct';
            if ($is_direct) {
                // Deleting a direct chat only hides it for this user and keeps
                // the history cleared; an incoming message reopens it.
                $last_id = $this->sek_chat_model->max_message_id((int) $conversation_id);
                $this->sek_chat_model->clear_history(
                    (int) $conversation_id,
                    $this->api_auth->user_id(),
                    $last_id
                );
            }
            $this->sek_chat_model->leave((int) $conversation_id, $this->api_auth->user_id());
            $this->api_response->ok(array('status' => 'left'));
            return;
        }
        $this->api_response->ok(array(
            'conversation' => $this->conversation_payload($conversation, $this->api_auth->user_id(), TRUE),
        ));
    }

    public function update($conversation_id = 0)
    {
        if (!$this->require_method('PATCH')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $conversation = $this->conversation_for((int) $conversation_id);
        if ($conversation === NULL) {
            return;
        }
        if ((string) $conversation['type'] !== 'group') {
            $this->api_response->error('unprocessable', 'Hanya grup yang dapat diubah.', 422);
            return;
        }
        $membership = $this->sek_chat_model->membership((int) $conversation_id, $this->api_auth->user_id());
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $fields = array();
        if (array_key_exists('title', $body)) {
            if ((string) $membership['role'] !== 'owner') {
                $this->api_response->error('forbidden', 'Hanya owner grup yang dapat mengubah nama grup.', 403);
                return;
            }
            $title = trim((string) $body['title']);
            if ($title === '' || mb_strlen($title) > 120) {
                $this->api_response->error('validation_error', 'Judul grup wajib (maks 120 karakter).', 422);
                return;
            }
            $fields['title'] = $title;
        }
        if (array_key_exists('avatar_media_id', $body)) {
            $media_id = (int) $body['avatar_media_id'];
            if ($media_id > 0 && !$this->sek_account_model->media_belongs_to($media_id, $this->api_auth->user_id())) {
                $this->api_response->error('validation_error', 'avatar_media_id tidak valid.', 422);
                return;
            }
            $fields['avatar_media_id'] = $media_id > 0 ? $media_id : NULL;
        }
        if (!$fields) {
            $this->api_response->error('validation_error', 'Tidak ada perubahan.', 422);
            return;
        }
        $this->sek_chat_model->update_conversation((int) $conversation_id, $fields);
        $fresh = $this->sek_chat_model->find((int) $conversation_id);
        $this->sek_realtime->publish((int) $conversation_id, 'conversation.updated', array(
            'conversation_id' => (int) $conversation_id,
            'title' => $fresh['title'],
            'avatar_media_id' => $fresh['avatar_media_id'] !== NULL ? (int) $fresh['avatar_media_id'] : NULL,
        ));
        $this->api_response->ok(array(
            'conversation' => $this->conversation_payload($fresh, $this->api_auth->user_id(), TRUE),
        ));
    }

    public function pin($conversation_id = 0)
    {
        if (!$this->require_method('POST')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $conversation = $this->conversation_for((int) $conversation_id);
        if ($conversation === NULL) {
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $pinned = $this->api_validation->bool_value(
            array_key_exists('pinned', $body) ? $body['pinned'] : TRUE
        );
        $this->sek_chat_model->set_pinned(
            (int) $conversation_id,
            $this->api_auth->user_id(),
            $pinned
        );
        $this->api_response->ok(array(
            'status' => $pinned ? 'pinned' : 'unpinned',
            'conversation_id' => (int) $conversation_id,
            'pinned' => $pinned,
        ));
    }

    public function pin_message($conversation_id = 0)
    {
        if (!$this->require_method(array('POST'))) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        $conversation = $this->conversation_for($conversation_id);
        if ($conversation === NULL
            || $this->sek_chat_model->membership($conversation_id, $user_id) === NULL) {
            $this->api_response->error('not_found', 'Percakapan tidak ditemukan.', 404);
            return;
        }
        $body = $this->body();
        $message_id = isset($body['message_id']) && $body['message_id'] !== NULL
            ? (int) $body['message_id'] : 0;
        if ($message_id <= 0) {
            $this->sek_chat_model->unpin_all_messages($conversation_id);
        } elseif (array_key_exists('pinned', $body) && !$body['pinned']) {
            $this->sek_chat_model->unpin_message($conversation_id, $message_id);
        } else {
            $message = $this->sek_chat_model->message($message_id);
            if (!is_array($message)
                || (int) $message['conversation_id'] !== (int) $conversation_id
                || !empty($message['deleted_at'])) {
                $this->api_response->error('not_found', 'Pesan tidak ditemukan.', 404);
                return;
            }
            $this->sek_chat_model->pin_message($conversation_id, $message_id, $user_id);
        }
        $membership = $this->sek_chat_model->membership($conversation_id, $user_id);
        $cleared_before = is_array($membership) && $membership['cleared_before_message_id'] !== NULL
            ? (int) $membership['cleared_before_message_id'] : 0;
        $fresh = $this->sek_chat_model->find($conversation_id);
        $pinned_list = is_array($fresh)
            ? $this->pinned_messages_for($fresh, $user_id, $cleared_before)
            : array();
        $payload = array(
            'conversation_id' => (int) $conversation_id,
            'pinned_message' => $pinned_list ? $pinned_list[0] : NULL,
            'pinned_messages' => $pinned_list,
        );
        $this->sek_realtime->publish((int) $conversation_id, 'pinned.message', $payload);
        $this->api_response->ok($payload);
    }

    public function disappear($conversation_id = 0)
    {
        if (!$this->require_method(array('POST'))) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        $conversation = $this->conversation_for($conversation_id);
        if ($conversation === NULL
            || $this->sek_chat_model->membership($conversation_id, $user_id) === NULL) {
            $this->api_response->error('not_found', 'Percakapan tidak ditemukan.', 404);
            return;
        }
        $body = $this->body();
        $seconds = isset($body['seconds']) ? (int) $body['seconds'] : 0;
        if (!in_array($seconds, array(0, 3600, 86400, 604800), TRUE)) {
            $this->api_response->error('validation_error', 'Nilai tidak valid.', 422);
            return;
        }
        $this->sek_chat_model->set_disappear_seconds($conversation_id, $seconds);
        if ($seconds > 0) {
            $cutoff = $this->sek_chat_model->disappear_cutoff($conversation_id);
            $this->sek_chat_model->purge_expired_media($conversation_id, $cutoff);
        }
        $this->sek_realtime->publish((int) $conversation_id, 'conversation.disappear', array(
            'conversation_id' => (int) $conversation_id,
            'disappear_seconds' => $seconds,
        ));
        $this->api_response->ok(array('disappear_seconds' => $seconds));
    }

    public function mute($conversation_id = 0)
    {
        if (!$this->require_method('POST')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $conversation = $this->conversation_for((int) $conversation_id);
        if ($conversation === NULL) {
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $muted = $this->api_validation->bool_value(
            array_key_exists('muted', $body) ? $body['muted'] : TRUE
        );
        $this->sek_chat_model->set_muted(
            (int) $conversation_id,
            $this->api_auth->user_id(),
            $muted
        );
        $this->api_response->ok(array(
            'status' => $muted ? 'muted' : 'unmuted',
            'conversation_id' => (int) $conversation_id,
            'muted' => $muted,
        ));
    }

    public function clear($conversation_id = 0)
    {
        if (!$this->require_method('POST')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $conversation = $this->conversation_for((int) $conversation_id);
        if ($conversation === NULL) {
            return;
        }
        $last_id = $this->sek_chat_model->max_message_id((int) $conversation_id);
        $this->sek_chat_model->clear_history(
            (int) $conversation_id,
            $this->api_auth->user_id(),
            $last_id
        );
        $this->api_response->ok(array(
            'status' => 'cleared',
            'conversation_id' => (int) $conversation_id,
            'cleared_before_message_id' => $last_id,
        ));
    }

    public function members($conversation_id = 0)
    {
        if (!$this->require_method(array('GET', 'POST'))) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $conversation = $this->conversation_for((int) $conversation_id);
        if ($conversation === NULL) {
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) === 'GET') {
            $data = array();
            foreach ($this->sek_chat_model->members((int) $conversation_id) as $member) {
                $data[] = $this->member_payload($member);
            }
            $this->api_response->ok(array('data' => $data));
            return;
        }
        $this->add_member($conversation);
    }

    public function remove_member($conversation_id = 0, $user_id = 0)
    {
        if (!$this->require_method('DELETE')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $conversation = $this->conversation_for((int) $conversation_id);
        if ($conversation === NULL) {
            return;
        }
        $membership = $this->sek_chat_model->membership((int) $conversation_id, $this->api_auth->user_id());
        if ((string) $conversation['type'] !== 'group' || (string) $membership['role'] !== 'owner') {
            $this->api_response->error('forbidden', 'Hanya owner grup yang dapat menghapus anggota.', 403);
            return;
        }
        if ((int) $user_id === (int) $this->api_auth->user_id()) {
            $this->api_response->error('unprocessable', 'Gunakan endpoint keluar grup untuk diri sendiri.', 422);
            return;
        }
        $this->sek_chat_model->leave((int) $conversation_id, (int) $user_id);
        $this->sek_realtime->publish((int) $conversation_id, 'member.removed', array('user_id' => (int) $user_id));
        $this->api_response->ok(array('status' => 'removed', 'user_id' => (int) $user_id));
    }

    public function read($conversation_id = 0)
    {
        if (!$this->require_method('POST')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $conversation = $this->conversation_for((int) $conversation_id);
        if ($conversation === NULL) {
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $message_id = isset($body['message_id']) ? (int) $body['message_id'] : 0;
        $message = $this->sek_chat_model->message($message_id);
        if (!is_array($message) || (int) $message['conversation_id'] !== (int) $conversation_id) {
            $this->api_response->error('validation_error', 'message_id tidak valid untuk percakapan ini.', 422);
            return;
        }
        $this->sek_chat_model->mark_read((int) $conversation_id, $this->api_auth->user_id(), $message_id);
        $this->sek_realtime->publish((int) $conversation_id, 'read.updated', array(
            'user_id' => (int) $this->api_auth->user_id(),
            'message_id' => $message_id,
        ), $this->api_auth->user_id());
        $this->api_response->ok(array('status' => 'read', 'message_id' => $message_id, 'unread_count' => 0));
    }

    public function delivered($conversation_id = 0)
    {
        if (!$this->require_method('POST')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $conversation = $this->conversation_for((int) $conversation_id);
        if ($conversation === NULL) {
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $ids = isset($body['message_ids']) && is_array($body['message_ids'])
            ? array_values(array_filter(array_map('intval', $body['message_ids'])))
            : array();
        if (!$ids) {
            $this->api_response->error('validation_error', 'message_ids wajib.', 422);
            return;
        }
        $this->sek_chat_model->mark_delivered(
            (int) $conversation_id,
            $this->api_auth->user_id(),
            $ids
        );
        $this->sek_realtime->publish((int) $conversation_id, 'messages.delivered', array(
            'message_ids' => $ids,
            'user_id' => (int) $this->api_auth->user_id(),
        ), $this->api_auth->user_id());
        $this->api_response->ok(array('status' => 'delivered'));
    }

    public function typing($conversation_id = 0)
    {
        if (!$this->require_method('POST')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $conversation = $this->conversation_for((int) $conversation_id);
        if ($conversation === NULL) {
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $typing = !array_key_exists('is_typing', $body) || $this->api_validation->bool_value($body['is_typing']);
        $this->sek_realtime->publish((int) $conversation_id, 'typing', array(
            'user_id' => (int) $this->api_auth->user_id(),
            'display_name' => (string) $this->api_auth->user()['display_name'],
            'is_typing' => $typing,
        ), $this->api_auth->user_id());
        $this->api_response->json(array('status' => 'ok'), 202);
    }

    public function live_location($conversation_id = 0)
    {
        if (!$this->require_method(array('GET', 'PUT', 'DELETE'))) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $conversation = $this->conversation_for((int) $conversation_id);
        if ($conversation === NULL) {
            return;
        }
        $method = strtoupper((string) $this->input->method(TRUE));
        if ($method === 'GET') {
            $data = array();
            foreach ($this->sek_chat_model->live_locations((int) $conversation_id) as $row) {
                $data[] = array(
                    'user_id' => (int) $row['user_id'],
                    'display_name' => (string) $row['display_name'],
                    'avatar_media_id' => isset($row['avatar_media_id']) && $row['avatar_media_id'] !== NULL
                        ? (int) $row['avatar_media_id'] : NULL,
                    'handle' => isset($row['handle']) ? (string) $row['handle'] : NULL,
                    'lat' => (float) $row['lat'],
                    'lng' => (float) $row['lng'],
                    'accuracy_m' => $row['accuracy_m'] !== NULL ? (int) $row['accuracy_m'] : NULL,
                    'expires_at' => $this->utc($row['expires_at']),
                    'updated_at' => $this->utc($row['updated_at']),
                );
            }
            $this->api_response->ok(array('data' => $data));
            return;
        }
        if ($method === 'DELETE') {
            $this->sek_chat_model->delete_live_location((int) $conversation_id, $this->api_auth->user_id());
            $this->sek_realtime->publish((int) $conversation_id, 'live_location.stopped', array(
                'user_id' => (int) $this->api_auth->user_id(),
            ));
            $this->api_response->ok(array('status' => 'stopped'));
            return;
        }

        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        if (!$this->location_consent_granted()) {
            $this->api_response->error('forbidden', 'Persetujuan lokasi belum diberikan.', 403);
            return;
        }
        if (!$this->valid_lat(isset($body['lat']) ? $body['lat'] : NULL)
            || !$this->valid_lng(isset($body['lng']) ? $body['lng'] : NULL)) {
            $this->api_response->error('validation_error', 'lat/lng tidak valid.', 422);
            return;
        }
        $expires_in = isset($body['expires_in']) ? (int) $body['expires_in'] : 300;
        $expires_in = max(60, min(28800, $expires_in));
        $expires_at = gmdate('Y-m-d H:i:s', time() + $expires_in);
        $accuracy = isset($body['accuracy_m']) ? (int) $body['accuracy_m'] : NULL;
        $this->sek_chat_model->live_location_upsert(
            (int) $conversation_id,
            $this->api_auth->user_id(),
            (float) $body['lat'],
            (float) $body['lng'],
            $accuracy,
            $expires_at
        );
        $payload = array(
            'user_id' => (int) $this->api_auth->user_id(),
            'lat' => (float) $body['lat'],
            'lng' => (float) $body['lng'],
            'accuracy_m' => $accuracy,
            'expires_at' => $this->utc($expires_at),
        );
        $this->sek_realtime->publish((int) $conversation_id, 'live_location.updated', $payload);
        $this->api_response->ok(array('live_location' => $payload));
    }

    private function create_conversation()
    {
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $type = isset($body['type']) ? strtolower(trim((string) $body['type'])) : '';
        if (!in_array($type, array('direct', 'group'), TRUE)) {
            $this->api_response->error('validation_error', 'type harus direct atau group.', 422);
            return;
        }

        if ($type === 'direct') {
            $target_user_id = 0;
            $target_account_id = isset($body['account_id']) ? (int) $body['account_id'] : 0;
            if ($target_account_id > 0) {
                $target_account = $this->sek_account_model->find($target_account_id);
                if (!is_array($target_account) || (string) $target_account['status'] !== 'active') {
                    $this->api_response->error('not_found', 'Akun tidak ditemukan.', 404);
                    return;
                }
                $target_user_id = (int) $target_account['user_id'];
            } elseif (isset($body['user_id'])) {
                $target_user_id = (int) $body['user_id'];
                $target_user = $this->sek_user_model->find($target_user_id);
                if (!is_array($target_user) || (string) $target_user['status'] !== 'active') {
                    $this->api_response->error('not_found', 'Pengguna tidak ditemukan.', 404);
                    return;
                }
                $target_account_id = $this->sek_account_model->primary_account($target_user_id);
                $target_account = $target_account_id !== NULL
                    ? $this->sek_account_model->find($target_account_id)
                    : NULL;
            }
            if ($target_user_id <= 0
                || $target_account_id === NULL || !is_array($target_account)) {
                $this->api_response->error('validation_error', 'Tujuan percakapan tidak valid.', 422);
                return;
            }
            $requested_sender = isset($body['my_account_id']) ? (int) $body['my_account_id'] : 0;
            $sender_account_id = NULL;
            if ($requested_sender > 0) {
                $sender_account = $this->sek_account_model->find($requested_sender);
                if (!is_array($sender_account)
                    || (string) $sender_account['type_code'] !== 'personal'
                    || $this->sek_account_model->member_role($requested_sender, $this->api_auth->user_id()) === NULL) {
                    $this->api_response->error('validation_error', 'Akun pengirim harus akun personal Anda.', 422);
                    return;
                }
                $sender_account_id = $requested_sender;
            }
            if ($sender_account_id === NULL) {
                $sender_account_id = $this->viewer_account_id();
            }
            if ($sender_account_id === NULL) {
                $sender_account_id = $this->sek_account_model->primary_account($this->api_auth->user_id());
            }
            if ($sender_account_id === NULL) {
                $this->api_response->error('validation_error', 'Akun pengirim tidak valid.', 422);
                return;
            }
            if ((int) $sender_account_id === (int) $target_account_id) {
                $this->api_response->error('validation_error', 'Tujuan percakapan tidak valid.', 422);
                return;
            }
            if ($target_user_id === (int) $this->api_auth->user_id()) {
                $sender_account = $this->sek_account_model->find($sender_account_id);
                if (!is_array($sender_account) || (string) $sender_account['type_code'] === 'personal') {
                    $this->api_response->error('validation_error', 'Tujuan percakapan tidak valid.', 422);
                    return;
                }
            }
            if ($this->sek_account_model->blocked_between($sender_account_id, $target_account_id)) {
                $this->api_response->error('forbidden', 'Akun ini diblokir.', 403);
                return;
            }
            // Each account pair gets its own direct conversation, so a driver
            // account and a personal account never share one thread.
            $existing = $this->sek_chat_model->find_direct_accounts(
                $sender_account_id,
                $target_account_id
            );
            if (is_array($existing)) {
                $this->sek_chat_model->add_member((int) $existing['conversation_id'], $this->api_auth->user_id());
                $this->api_response->ok(array(
                    'conversation' => $this->conversation_payload($existing, $this->api_auth->user_id(), TRUE),
                    'created' => FALSE,
                ));
                return;
            }
            $conversation_id = $this->sek_chat_model->create_conversation(
                'direct',
                $this->api_auth->user_id(),
                NULL,
                array($target_user_id),
                $sender_account_id,
                $target_account_id
            );
            if ($conversation_id === NULL) {
                $this->api_response->error('conflict', 'Percakapan gagal dibuat.', 409);
                return;
            }
            $conversation = $this->sek_chat_model->find($conversation_id);
            $this->api_response->json(array(
                'conversation' => $this->conversation_payload($conversation, $this->api_auth->user_id(), TRUE),
                'created' => TRUE,
            ), 201);
            return;
        }

        $title = isset($body['title']) ? trim((string) $body['title']) : '';
        if ($title === '' || mb_strlen($title) > 120) {
            $this->api_response->error('validation_error', 'title grup wajib (maks 120 karakter).', 422);
            return;
        }
        $member_ids = isset($body['member_user_ids']) && is_array($body['member_user_ids'])
            ? array_values(array_unique(array_map('intval', $body['member_user_ids'])))
            : array();
        $member_ids = array_values(array_filter($member_ids, function ($id) {
            return $id > 0;
        }));
        if (isset($body['member_account_ids']) && is_array($body['member_account_ids'])) {
            foreach (array_unique(array_map('intval', $body['member_account_ids'])) as $member_account_id) {
                if ($member_account_id <= 0) {
                    continue;
                }
                $member_account = $this->sek_account_model->find($member_account_id);
                if (!is_array($member_account) || (string) $member_account['status'] !== 'active') {
                    $this->api_response->error('validation_error', 'Akun anggota tidak valid.', 422);
                    return;
                }
                $member_ids[] = (int) $member_account['user_id'];
            }
            $member_ids = array_values(array_unique($member_ids));
        }
        if (!$member_ids || count($member_ids) > 99) {
            $this->api_response->error('validation_error', 'Pilih 1–99 anggota grup.', 422);
            return;
        }
        foreach ($member_ids as $member_id) {
            $member = $this->sek_user_model->find($member_id);
            if (!is_array($member) || (string) $member['status'] !== 'active') {
                $this->api_response->error('validation_error', 'Anggota ' . $member_id . ' tidak valid.', 422);
                return;
            }
        }
        $conversation_id = $this->sek_chat_model->create_conversation('group', $this->api_auth->user_id(), $title, $member_ids);
        if ($conversation_id === NULL) {
            $this->api_response->error('conflict', 'Grup gagal dibuat.', 409);
            return;
        }
        $conversation = $this->sek_chat_model->find($conversation_id);
        $this->api_response->json(array(
            'conversation' => $this->conversation_payload($conversation, $this->api_auth->user_id(), TRUE),
            'created' => TRUE,
        ), 201);
    }

    private function add_member($conversation)
    {
        if ((string) $conversation['type'] !== 'group') {
            $this->api_response->error('unprocessable', 'Hanya grup yang memiliki anggota tambahan.', 422);
            return;
        }
        $membership = $this->sek_chat_model->membership((int) $conversation['conversation_id'], $this->api_auth->user_id());
        if ((string) $membership['role'] !== 'owner') {
            $this->api_response->error('forbidden', 'Hanya owner grup yang dapat menambah anggota.', 403);
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $user = NULL;
        if (isset($body['user_id'])) {
            $user = $this->sek_user_model->find((int) $body['user_id']);
        } elseif (isset($body['email'])) {
            $user = $this->sek_user_model->find_by_email((string) $body['email']);
        } elseif (isset($body['username']) || isset($body['handle'])) {
            $handle = $this->sek_account_model->normalize_handle(
                isset($body['username']) ? (string) $body['username'] : (string) $body['handle']
            );
            $account = $this->sek_account_model->find_by_handle($handle);
            if (is_array($account) && (string) $account['status'] === 'active') {
                $user = $this->sek_user_model->find((int) $account['user_id']);
            }
        }
        if (!is_array($user) || (string) $user['status'] !== 'active') {
            $this->api_response->error('not_found', 'Pengguna tidak ditemukan.', 404);
            return;
        }
        $active_members = $this->sek_chat_model->members((int) $conversation['conversation_id']);
        if (count($active_members) >= 100) {
            $this->api_response->error('unprocessable', 'Batas anggota grup tercapai.', 422);
            return;
        }
        $this->sek_chat_model->add_member((int) $conversation['conversation_id'], (int) $user['user_id']);
        $this->sek_realtime->publish((int) $conversation['conversation_id'], 'member.added', array(
            'user_id' => (int) $user['user_id'],
            'display_name' => (string) $user['display_name'],
        ));
        $member = $this->sek_chat_model->member_detail((int) $conversation['conversation_id'], (int) $user['user_id']);
        $this->api_response->json(array('member' => $this->member_payload($member)), 201);
    }

    private function conversation_for($conversation_id)
    {
        $conversation = $this->sek_chat_model->find($conversation_id);
        if (!is_array($conversation) || !is_array($this->sek_chat_model->membership($conversation_id, $this->api_auth->user_id()))) {
            $this->api_response->error('not_found', 'Percakapan tidak ditemukan.', 404);
            return NULL;
        }
        return $conversation;
    }

    private function conversation_payload($conversation, $user_id, $with_members)
    {
        $conversation_id = (int) $conversation['conversation_id'];
        $members = $this->sek_chat_model->members($conversation_id);
        $member_list = array();
        $peer = NULL;
        $my_account_id = NULL;
        $my_account = NULL;
        $is_direct = (string) $conversation['type'] === 'direct';
        $account_a = isset($conversation['direct_account_a_id']) && $conversation['direct_account_a_id'] !== NULL
            ? (int) $conversation['direct_account_a_id'] : NULL;
        $account_b = isset($conversation['direct_account_b_id']) && $conversation['direct_account_b_id'] !== NULL
            ? (int) $conversation['direct_account_b_id'] : NULL;
        foreach ($members as $member) {
            if ($with_members) {
                $member_list[] = $this->member_payload($member);
            }
        }
        if ($is_direct && $account_a !== NULL && $account_b !== NULL) {
            $preferred_account = $this->viewer_account_id();
            $other_account = NULL;
            if ($preferred_account !== NULL && (int) $preferred_account === (int) $account_a) {
                $other_account = $account_b;
            } elseif ($preferred_account !== NULL && (int) $preferred_account === (int) $account_b) {
                $other_account = $account_a;
            }
            foreach (array($account_a, $account_b) as $account_id) {
                $account = $this->sek_account_model->find($account_id);
                if (!is_array($account)) {
                    continue;
                }
                $is_me = $other_account !== NULL
                    ? ((int) $account_id !== (int) $other_account)
                    : ((int) $account['user_id'] === (int) $user_id && $my_account_id === NULL);
                if ($is_me) {
                    $my_account_id = $account_id;
                    $my_account = $this->account_summary($account);
                } else {
                    $peer = array(
                        'user_id' => (int) $account['user_id'],
                        'account_id' => $account_id,
                        'display_name' => (string) $account['display_name'],
                        'handle' => $account['handle'],
                        'avatar_media_id' => $account['avatar_media_id'] !== NULL
                            ? (int) $account['avatar_media_id'] : NULL,
                        'type_code' => (string) $account['type_code'],
                        'type_label' => (string) $account['label_id'],
                        'is_active' => $this->account_business_available($account),
                        'is_online' => $this->account_is_online($account),
                        'order_busy' => $this->order_busy_for((int) $account_id),
                        'verified' => $this->account_verified($account),
                    );
                }
            }
        } elseif ($is_direct) {
            // Legacy direct chats without an account pair.
            foreach ($members as $member) {
                if ((int) $member['user_id'] !== (int) $user_id && $peer === NULL) {
                    $peer = array(
                        'user_id' => (int) $member['user_id'],
                        'account_id' => isset($member['personal_account_id']) && $member['personal_account_id'] !== NULL
                            ? (int) $member['personal_account_id'] : NULL,
                        'display_name' => (string) $member['display_name'],
                        'handle' => isset($member['personal_handle']) ? $member['personal_handle'] : NULL,
                        'avatar_media_id' => isset($member['personal_avatar_media_id']) && $member['personal_avatar_media_id'] !== NULL
                            ? (int) $member['personal_avatar_media_id'] : NULL,
                    );
                }
            }
        }
        $membership = $this->sek_chat_model->membership($conversation_id, $user_id);
        $active_call = NULL;
        if (!$is_direct) {
            $call = $this->sek_call_model->active_group_call($conversation_id);
            if (is_array($call)) {
                $active_call = array(
                    'call_id' => (int) $call['call_id'],
                    'kind' => (string) $call['kind'],
                    'status' => (string) $call['status'],
                    'started_at' => $this->utc($call['created_at']),
                    'participant_count' => $this->sek_call_model->active_participant_count((int) $call['call_id']),
                    'joined' => $this->sek_call_model->is_participant((int) $call['call_id'], (int) $user_id),
                );
            }
        }
        $live = $this->sek_chat_model->live_location_summary($conversation_id, $user_id);
        $cleared_before = $membership !== NULL && $membership['cleared_before_message_id'] !== NULL
            ? (int) $membership['cleared_before_message_id'] : 0;
        $last = $this->sek_chat_model->last_message($conversation_id, $cleared_before, $user_id);
        // Include the delivery/read receipts of the preview message, otherwise
        // the chat list always showed a single check while the room (which
        // loads receipts) showed two/blue.
        $last_counts = is_array($last)
            ? $this->sek_chat_model->receipt_counts(array((int) $last['message_id']))
            : array();
        $unread = $membership !== NULL
            ? $this->sek_chat_model->unread_count(
                $conversation_id,
                $user_id,
                (int) $membership['last_read_message_id'],
                $cleared_before
            )
            : 0;

        $pinned_list = $this->pinned_messages_for($conversation, $user_id, $cleared_before);
        $last_order = NULL;
        if ($is_direct && $account_a !== NULL && $account_b !== NULL) {
            $last_order = $this->last_order_card($account_a, $account_b);
        }
        return array(
            'conversation_id' => $conversation_id,
            'type' => (string) $conversation['type'],
            'title' => $conversation['title'],
            'avatar_media_id' => $conversation['avatar_media_id'] !== NULL ? (int) $conversation['avatar_media_id'] : NULL,
            'my_account_id' => $my_account_id,
            'my_account' => $my_account,
            'peer' => $peer,
            'member_count' => count($members),
            'members' => $with_members ? $member_list : NULL,
            'last_message' => is_array($last) ? $this->message_payload($last, $last_counts, $user_id) : NULL,
            'last_order' => $last_order,
            'unread_count' => $unread,
            'active_call' => $active_call,
            'live_location_count' => (int) $live['total'],
            'live_location_mine_expires_at' => $live['mine_expires_at'] !== NULL
                ? $this->utc($live['mine_expires_at']) : NULL,
            'pinned' => $membership !== NULL && $membership['pinned_at'] !== NULL,
            'pinned_message' => $pinned_list ? $pinned_list[0] : NULL,
            'pinned_messages' => $pinned_list,
            'disappear_seconds' => isset($conversation['disappear_seconds']) && $conversation['disappear_seconds'] !== NULL
                ? (int) $conversation['disappear_seconds'] : 0,
            'muted' => $membership !== NULL && $membership['muted_at'] !== NULL,
            'last_message_at' => $this->utc($conversation['last_message_at']),
            'created_at' => $this->utc($conversation['created_at']),
            'updated_at' => $this->utc($conversation['updated_at']),
        );
    }

    /** Latest order/job card tied to a direct account pair, for chat list preview. */
    private function last_order_card($a, $b)
    {
        $a = (int) $a;
        $b = (int) $b;
        $cards = array();
        $order = $this->db->select('order_id, code, status, total, currency, created_at')
            ->from('sek_order')
            ->where("(customer_account_id = $a AND provider_account_id = $b) OR (customer_account_id = $b AND provider_account_id = $a)", NULL, FALSE)
            ->order_by('created_at', 'DESC')->order_by('order_id', 'DESC')->limit(1)
            ->get()->row_array();
        if (is_array($order)) {
            $cards[] = array(
                'kind' => 'market',
                'id' => (int) $order['order_id'],
                'code' => (string) $order['code'],
                'label' => (string) $order['code'],
                'status' => (string) $order['status'],
                'amount' => (float) $order['total'],
                'currency' => (string) $order['currency'],
                'created_at_raw' => (string) $order['created_at'],
                'active' => in_array((string) $order['status'], array('pending', 'accepted', 'in_progress', 'delivering'), TRUE),
            );
        }
        $chat = $this->db->select('order_id, status, end_label, COALESCE(driver_price, requester_price, 0) AS amount, created_at')
            ->from('sek_chat_order')
            ->where("(requester_account_id = $a AND driver_account_id = $b) OR (requester_account_id = $b AND driver_account_id = $a)", NULL, FALSE)
            ->order_by('created_at', 'DESC')->order_by('order_id', 'DESC')->limit(1)
            ->get()->row_array();
        if (is_array($chat)) {
            $cards[] = array(
                'kind' => 'chat',
                'id' => (int) $chat['order_id'],
                'code' => '',
                'label' => (string) ($chat['end_label'] ?? ''),
                'status' => (string) $chat['status'],
                'amount' => (float) $chat['amount'],
                'currency' => 'IDR',
                'created_at_raw' => (string) $chat['created_at'],
                'active' => in_array((string) $chat['status'], array('mengirim', 'terkirim', 'ditawar', 'disetujui'), TRUE),
            );
        }
        $job = $this->db->select('job_id, kind, status, drop_label, price, currency_code, created_at')
            ->from('sek_broadcast_job')
            ->where("(requester_account_id = $a AND driver_account_id = $b) OR (requester_account_id = $b AND driver_account_id = $a)", NULL, FALSE)
            ->order_by('created_at', 'DESC')->order_by('job_id', 'DESC')->limit(1)
            ->get()->row_array();
        if (is_array($job)) {
            $cards[] = array(
                'kind' => 'broadcast',
                'job_kind' => (string) $job['kind'],
                'id' => (int) $job['job_id'],
                'code' => '',
                'label' => (string) ($job['drop_label'] ?? ''),
                'status' => (string) $job['status'],
                'amount' => $job['price'] !== NULL ? (float) $job['price'] : 0.0,
                'currency' => (string) $job['currency_code'],
                'created_at_raw' => (string) $job['created_at'],
                'active' => in_array((string) $job['status'], array('ditugaskan', 'menuju_pickup', 'diambil', 'mengantar'), TRUE),
            );
        }
        if (!$cards) {
            return NULL;
        }
        usort($cards, function ($x, $y) {
            return strcmp((string) $y['created_at_raw'], (string) $x['created_at_raw']);
        });
        $best = $cards[0];
        $raw = $best['created_at_raw'];
        unset($best['created_at_raw']);
        $best['created_at'] = $this->utc($raw);
        return $best;
    }

    private function pinned_messages_for($conversation, $user_id, $cleared_before)
    {
        $conversation_id = (int) $conversation['conversation_id'];
        $cutoff = $this->sek_chat_model->disappear_cutoff($conversation_id);
        $ids = $this->sek_chat_model->pinned_message_ids($conversation_id, $cutoff);
        $out = array();
        foreach ($ids as $pinned_id) {
            if ($pinned_id <= (int) $cleared_before) {
                continue;
            }
            $message = $this->sek_chat_model->message($pinned_id);
            if (!is_array($message)
                || !empty($message['deleted_at'])
                || (int) $message['conversation_id'] !== $conversation_id) {
                continue;
            }
            $out[] = $this->message_payload(
                $message,
                $this->sek_chat_model->receipt_counts(array($pinned_id)),
                $user_id
            );
        }
        return $out;
    }

    private function order_busy_for($account_id)
    {
        $busy = $this->sek_account_model->busy_order_account_ids(array((int) $account_id));
        return isset($busy[(int) $account_id]);
    }

    private function account_summary($account)
    {
        return array(
            'account_id' => (int) $account['account_id'],
            'user_id' => (int) $account['user_id'],
            'display_name' => (string) $account['display_name'],
            'handle' => $account['handle'],
            'avatar_media_id' => $account['avatar_media_id'] !== NULL
                ? (int) $account['avatar_media_id'] : NULL,
            'type_code' => (string) $account['type_code'],
            'type_label' => isset($account['label_id']) ? (string) $account['label_id'] : NULL,
            'is_active' => $this->account_business_available($account),
            'is_online' => $this->account_is_online($account),
            'verified' => $this->account_verified($account),
        );
    }

    private function member_payload($member)
    {
        return array(
            'user_id' => (int) $member['user_id'],
            'account_id' => isset($member['personal_account_id']) && $member['personal_account_id'] !== NULL
                ? (int) $member['personal_account_id'] : NULL,
            'display_name' => (string) $member['display_name'],
            'handle' => isset($member['personal_handle']) ? $member['personal_handle'] : NULL,
            'avatar_media_id' => isset($member['personal_avatar_media_id']) && $member['personal_avatar_media_id'] !== NULL
                ? (int) $member['personal_avatar_media_id'] : NULL,
            'role' => (string) $member['role'],
            'is_online' => $this->account_is_online(array(
                'is_online' => isset($member['personal_is_online']) ? $member['personal_is_online'] : NULL,
                'presence_updated_at' => isset($member['personal_presence_updated_at'])
                    ? $member['personal_presence_updated_at'] : NULL,
                'location_updated_at' => isset($member['personal_location_updated_at'])
                    ? $member['personal_location_updated_at'] : NULL,
                'device_seen_at' => isset($member['personal_device_seen_at'])
                    ? $member['personal_device_seen_at'] : NULL,
            )),
            'last_read_message_id' => $member['last_read_message_id'] !== NULL ? (int) $member['last_read_message_id'] : NULL,
            'joined_at' => $this->utc($member['joined_at']),
        );
    }

    private function location_consent_granted()
    {
        $row = $this->db->where('user_id', $this->api_auth->user_id())
            ->where('scope', 'location')
            ->order_by('created_at', 'DESC')
            ->limit(1)
            ->get('sek_consent')
            ->row_array();
        return is_array($row) && (int) $row['granted'] === 1;
    }
}
