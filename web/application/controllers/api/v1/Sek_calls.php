<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/**
 * Voice/video calls.
 *
 * Direct calls ring the callee (WebSocket + push, CallKit-friendly).
 * Group calls never ring: they only expose an "active call" marker on the
 * group conversation so members can join it from the chat.
 */
class Sek_calls extends Sek_api_base
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('sek_livekit');
        $this->load->model('sek_call_model');
    }

    public function index()
    {
        if (!$this->require_method(array('GET', 'POST'))) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) === 'POST') {
            $this->start_direct();
            return;
        }
        $limit = (int) $this->input->get('limit', TRUE);
        $limit = $limit > 0 ? min(100, $limit) : 50;
        $before = (int) $this->input->get('before_id', TRUE);
        $this->expire_call_timeouts();
        $rows = $this->sek_call_model->list_for_user(
            $this->api_auth->user_id(),
            $before,
            $limit
        );
        $has_more = count($rows) > $limit;
        if ($has_more) {
            $rows = array_slice($rows, 0, $limit);
        }
        $data = array();
        foreach ($rows as $row) {
            $data[] = $this->call_payload($row, $this->api_auth->user_id());
        }
        $this->api_response->ok(array('data' => $data, 'has_more' => $has_more));
    }

    public function delete($call_id = 0)
    {
        if (!$this->require_method('DELETE')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $call = $this->sek_call_model->for_user((int) $call_id, $this->api_auth->user_id());
        if (!is_array($call)) {
            $this->api_response->error('not_found', 'Panggilan tidak ditemukan.', 404);
            return;
        }
        $this->sek_call_model->hide((int) $call_id, $this->api_auth->user_id());
        $this->api_response->ok(array('status' => 'hidden'));
    }

    public function clear()
    {
        if (!$this->require_method('POST')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $this->sek_call_model->hide_all($this->api_auth->user_id());
        $this->api_response->ok(array('status' => 'cleared'));
    }

    public function show($call_id = 0)
    {
        if (!$this->require_method(array('GET', 'DELETE'))) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) === 'DELETE') {
            $this->delete($call_id);
            return;
        }
        $call = $this->sek_call_model->for_user((int) $call_id, $this->api_auth->user_id());
        if (!is_array($call)) {
            $this->api_response->error('not_found', 'Panggilan tidak ditemukan.', 404);
            return;
        }
        $this->expire_call_timeouts();
        $call = $this->sek_call_model->find((int) $call_id);
        if ((string) $call['status'] === 'ringing'
            && strtotime((string) $call['created_at']) + Sek_call_model::RING_TIMEOUT < time()) {
            $this->sek_call_model->update((int) $call_id, array(
                'status' => 'missed',
                'ended_at' => gmdate('Y-m-d H:i:s'),
            ));
            $call = $this->sek_call_model->find((int) $call_id);
            $this->post_call_message($call);
        }
        $payload = array(
            'call' => $this->call_payload($call, $this->api_auth->user_id()),
        );
        if ((string) $call['status'] === 'answered') {
            $payload['jitsi'] = $this->jitsi_payload($call, $this->api_auth->user_id());
        }
        $this->api_response->ok($payload);
    }

    public function heartbeat($call_id = 0)
    {
        if (!$this->require_method('POST')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $call = $this->sek_call_model->for_user((int) $call_id, $this->api_auth->user_id());
        if (!is_array($call)) {
            $this->api_response->error('not_found', 'Panggilan tidak ditemukan.', 404);
            return;
        }
        if (in_array((string) $call['status'], array('ringing', 'answered'), TRUE)) {
            $this->sek_call_model->touch((int) $call_id);
        }
        $this->api_response->ok(array(
            'call_id' => (int) $call_id,
            'status' => (string) $call['status'],
        ));
    }

    public function answer($call_id = 0)
    {
        if (!$this->require_method('POST')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $call = $this->sek_call_model->find((int) $call_id);
        if (!is_array($call) || (string) $call['scope'] !== 'direct') {
            $this->api_response->error('not_found', 'Panggilan tidak ditemukan.', 404);
            return;
        }
        if ((int) $call['callee_user_id'] !== (int) $this->api_auth->user_id()) {
            $this->api_response->error('forbidden', 'Hanya penerima yang dapat menjawab.', 403);
            return;
        }
        if ((string) $call['status'] !== 'ringing') {
            $this->api_response->error('unprocessable', 'Panggilan ini tidak lagi berdering.', 422);
            return;
        }
        if (strtotime((string) $call['created_at']) + Sek_call_model::RING_TIMEOUT < time()) {
            $this->sek_call_model->update((int) $call_id, array(
                'status' => 'missed',
                'ended_at' => gmdate('Y-m-d H:i:s'),
            ));
            $this->post_call_message($this->sek_call_model->find((int) $call_id));
            $this->api_response->error('call_expired', 'Panggilan sudah berakhir.', 410);
            return;
        }
        $this->sek_call_model->update((int) $call_id, array(
            'status' => 'answered',
            'answered_at' => gmdate('Y-m-d H:i:s'),
            'last_activity_at' => gmdate('Y-m-d H:i:s'),
        ));
        $call = $this->sek_call_model->find((int) $call_id);
        $payload = $this->call_payload($call, (int) $call['caller_user_id']);
        $this->sek_realtime->publish_user(
            (int) $call['caller_user_id'],
            'call.answered',
            $payload
        );
        $this->api_response->ok(array(
            'call' => $this->call_payload($call, $this->api_auth->user_id()),
            'jitsi' => $this->jitsi_payload($call, $this->api_auth->user_id()),
        ));
    }

    public function decline($call_id = 0)
    {
        if (!$this->require_method('POST')) {
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $ring_token = is_array($body) && isset($body['ring_token'])
            ? trim((string) $body['ring_token']) : '';
        $authed = $this->api_auth->authenticate(FALSE) !== NULL;
        if (!$authed && $ring_token === '') {
            $this->require_auth();
            return;
        }
        $call = $this->sek_call_model->find((int) $call_id);
        if (!is_array($call)) {
            $this->api_response->error('not_found', 'Panggilan tidak ditemukan.', 404);
            return;
        }
        $user_id = $authed ? (int) $this->api_auth->user_id() : (int) $call['callee_user_id'];
        if (!$authed) {
            if (empty($call['ring_token'])
                || !hash_equals(trim((string) $call['ring_token']), $ring_token)) {
                $this->api_response->error('forbidden', 'Token panggilan tidak valid.', 403);
                return;
            }
        } elseif ((string) $call['scope'] === 'direct'
            && (int) $call['callee_user_id'] !== $user_id) {
            $this->api_response->error('forbidden', 'Hanya penerima yang dapat menolak.', 403);
            return;
        }
        if ((string) $call['status'] !== 'ringing') {
            $this->api_response->error('unprocessable', 'Panggilan ini tidak lagi berdering.', 422);
            return;
        }
        $this->sek_call_model->update((int) $call_id, array(
            'status' => 'declined',
            'ended_at' => gmdate('Y-m-d H:i:s'),
        ));
        $call = $this->sek_call_model->find((int) $call_id);
        $this->post_call_message($call);
        $this->sek_realtime->publish_user(
            (int) $call['caller_user_id'],
            'call.ended',
            $this->call_payload($call, (int) $call['caller_user_id'])
        );
        $this->sek_notifier->push_users(
            array((int) $call['caller_user_id']),
            'Panggilan tak terjawab',
            $this->peer_display_name($call, (int) $call['caller_user_id']),
            array(
                'call_event' => 'cancel',
                'call_id' => (int) $call['call_id'],
                'conversation_id' => $call['conversation_id'] !== NULL ? (int) $call['conversation_id'] : 0,
            )
        );
        $this->api_response->ok(array(
            'status' => 'declined',
            'call' => $this->call_payload($call, $user_id),
        ));
    }

    /**
     * Callee device ack: the incoming call UI is ringing. Lets the caller show
     * "Berdering" instead of "Memanggil".
     */
    public function ringing($call_id = 0)
    {
        if (!$this->require_method('POST')) {
            return;
        }
        $call = $this->sek_call_model->find((int) $call_id);
        if (!is_array($call)) {
            $this->api_response->error('not_found', 'Panggilan tidak ditemukan.', 404);
            return;
        }
        $body = $this->body();
        $ring_token = is_array($body) && isset($body['ring_token'])
            ? trim((string) $body['ring_token']) : '';
        $allowed = $ring_token !== ''
            && !empty($call['ring_token'])
            && hash_equals((string) $call['ring_token'], $ring_token);
        if (!$allowed) {
            $user = $this->api_auth->authenticate(FALSE);
            $allowed = is_array($user)
                && (int) $call['callee_user_id'] === (int) $this->api_auth->user_id();
        }
        if (!$allowed) {
            $this->api_response->error('unauthenticated', 'Token akses diperlukan.', 401);
            return;
        }
        if ((string) $call['status'] === 'ringing' && empty($call['delivered_at'])) {
            $now = gmdate('Y-m-d H:i:s');
            $this->sek_call_model->update((int) $call_id, array('delivered_at' => $now));
            $call['delivered_at'] = $now;
        }
        $this->sek_realtime->publish_user(
            (int) $call['caller_user_id'],
            'call.ringing',
            $this->call_payload($call, (int) $call['caller_user_id'])
        );
        $this->api_response->ok(array('status' => 'ringing'));
    }

    public function end($call_id = 0)
    {
        if (!$this->require_method('POST')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $call = $this->sek_call_model->find((int) $call_id);
        if (!is_array($call)) {
            $this->api_response->error('not_found', 'Panggilan tidak ditemukan.', 404);
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        if ((string) $call['scope'] === 'group') {
            $this->end_group_call($call, $user_id);
            return;
        }
        if ((int) $call['caller_user_id'] !== $user_id && (int) $call['callee_user_id'] !== $user_id) {
            $this->api_response->error('forbidden', 'Anda bukan peserta panggilan ini.', 403);
            return;
        }
        if (in_array((string) $call['status'], array('ended', 'missed', 'canceled', 'declined'), TRUE)) {
            $this->post_call_message($call);
            $this->api_response->ok(array(
                'status' => (string) $call['status'],
                'call' => $this->call_payload($call, $user_id),
            ));
            return;
        }
        $was_ringing = (string) $call['status'] === 'ringing';
        $is_caller = (int) $call['caller_user_id'] === $user_id;
        $status = 'ended';
        if ($was_ringing) {
            $status = $is_caller ? 'canceled' : 'declined';
        }
        $fields = array(
            'status' => $status,
            'ended_at' => gmdate('Y-m-d H:i:s'),
        );
        if (!$was_ringing && !empty($call['answered_at'])) {
            $fields['duration_seconds'] = max(
                0,
                strtotime((string) $fields['ended_at']) - strtotime((string) $call['answered_at'])
            );
        }
        $this->sek_call_model->update((int) $call_id, $fields);
        $call = $this->sek_call_model->find((int) $call_id);
        $this->post_call_message($call);
        $other_user_id = $is_caller ? (int) $call['callee_user_id'] : (int) $call['caller_user_id'];
        $this->sek_realtime->publish_user(
            $other_user_id,
            'call.ended',
            $this->call_payload($call, $other_user_id)
        );
        $this->sek_notifier->push_users(
            array($other_user_id),
            $was_ringing ? 'Panggilan tak terjawab' : 'Panggilan berakhir',
            $this->peer_display_name($call, $other_user_id),
            array(
                'call_event' => 'cancel',
                'call_id' => (int) $call_id,
                'conversation_id' => $call['conversation_id'] !== NULL ? (int) $call['conversation_id'] : 0,
            )
        );
        if ($was_ringing && $is_caller) {
            $this->notify_missed($call);
        }
        $this->api_response->ok(array(
            'status' => $status,
            'call' => $this->call_payload($call, $user_id),
        ));
    }

    // ----- Group calls -----------------------------------------------------

    public function group($conversation_id = 0)
    {
        if (!$this->require_method(array('GET', 'POST'))) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $conversation = $this->group_conversation((int) $conversation_id);
        if ($conversation === NULL) {
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) === 'GET') {
            $active = $this->sek_call_model->active_group_call((int) $conversation_id);
            $this->api_response->ok(array(
                'active_call' => is_array($active)
                    ? $this->group_call_payload($active, $this->api_auth->user_id())
                    : NULL,
            ));
            return;
        }

        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $kind = isset($body['kind']) ? strtolower(trim((string) $body['kind'])) : 'voice';
        $kind = $kind === 'video' ? 'video' : 'voice';
        $active = $this->sek_call_model->active_group_call((int) $conversation_id);
        if (!is_array($active)) {
            $call_id = $this->sek_call_model->create(array(
                'scope' => 'group',
                'caller_user_id' => $this->api_auth->user_id(),
                'caller_account_id' => $this->viewer_account_id(),
                'conversation_id' => (int) $conversation_id,
                'room' => $this->livekit_room_name(),
                'kind' => $kind,
                'status' => 'active',
            ));
            $active = $this->sek_call_model->find($call_id);
            $this->sek_realtime->publish(
                (int) $conversation_id,
                'call.started',
                $this->group_call_payload($active, $this->api_auth->user_id())
            );
        }
        $this->sek_call_model->join_participant(
            (int) $active['call_id'],
            $this->api_auth->user_id(),
            $this->viewer_account_id()
        );
        $this->publish_group_state($active);
        $active = $this->sek_call_model->find((int) $active['call_id']);
        $this->api_response->json(array(
            'active_call' => $this->group_call_payload($active, $this->api_auth->user_id()),
            'jitsi' => $this->jitsi_payload($active, $this->api_auth->user_id()),
        ), is_array($active) ? 200 : 404);
    }

    public function join($call_id = 0)
    {
        if (!$this->require_method('POST')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $call = $this->sek_call_model->find((int) $call_id);
        if (!is_array($call) || (string) $call['scope'] !== 'group') {
            $this->api_response->error('not_found', 'Panggilan tidak ditemukan.', 404);
            return;
        }
        if ((string) $call['status'] !== 'active') {
            $this->api_response->error('unprocessable', 'Panggilan grup sudah berakhir.', 422);
            return;
        }
        $conversation = $this->group_conversation((int) $call['conversation_id']);
        if ($conversation === NULL) {
            return;
        }
        $this->sek_call_model->join_participant(
            (int) $call_id,
            $this->api_auth->user_id(),
            $this->viewer_account_id()
        );
        $this->publish_group_state($call);
        $this->api_response->ok(array(
            'active_call' => $this->group_call_payload($call, $this->api_auth->user_id()),
            'jitsi' => $this->jitsi_payload($call, $this->api_auth->user_id()),
        ));
    }

    public function leave($call_id = 0)
    {
        if (!$this->require_method('POST')) {
            return;
        }
        if (!$this->require_auth()) {
            return;
        }
        $call = $this->sek_call_model->find((int) $call_id);
        if (!is_array($call) || (string) $call['scope'] !== 'group') {
            $this->api_response->error('not_found', 'Panggilan tidak ditemukan.', 404);
            return;
        }
        $conversation = $this->group_conversation((int) $call['conversation_id']);
        if ($conversation === NULL) {
            return;
        }
        $this->sek_call_model->leave_participant((int) $call_id, $this->api_auth->user_id());
        $remaining = $this->sek_call_model->active_participant_count((int) $call_id);
        if ((string) $call['status'] !== 'active' || $remaining === 0) {
            if ((string) $call['status'] === 'active') {
                $this->sek_call_model->update((int) $call_id, array(
                    'status' => 'ended',
                    'ended_at' => gmdate('Y-m-d H:i:s'),
                ));
                $call = $this->sek_call_model->find((int) $call_id);
            }
            $this->sek_realtime->publish(
                (int) $call['conversation_id'],
                'call.ended',
                array('conversation_id' => (int) $call['conversation_id'], 'active_call' => NULL)
            );
        } else {
            $this->publish_group_state($call);
        }
        $this->api_response->ok(array('status' => 'left'));
    }

    private function end_group_call($call, $user_id)
    {
        $conversation_id = (int) $call['conversation_id'];
        $membership = $this->sek_chat_model->membership($conversation_id, $user_id);
        if (!is_array($membership)) {
            $this->api_response->error('forbidden', 'Anda bukan anggota grup ini.', 403);
            return;
        }
        $is_starter = (int) $call['caller_user_id'] === $user_id;
        $is_owner = (string) $membership['role'] === 'owner';
        if (!$is_starter && !$is_owner) {
            $this->api_response->error('forbidden', 'Hanya pembuat panggilan atau owner grup yang dapat mengakhirinya.', 403);
            return;
        }
        $this->db->where('call_id', (int) $call['call_id'])
            ->where('left_at IS NULL', NULL, FALSE)
            ->update('sek_call_participant', array('left_at' => gmdate('Y-m-d H:i:s')));
        $this->sek_call_model->update((int) $call['call_id'], array(
            'status' => 'ended',
            'ended_at' => gmdate('Y-m-d H:i:s'),
        ));
        $this->sek_realtime->publish(
            $conversation_id,
            'call.ended',
            array('conversation_id' => $conversation_id, 'active_call' => NULL)
        );
        $this->api_response->ok(array('status' => 'ended'));
    }

    private function publish_group_state($call)
    {
        $this->sek_realtime->publish(
            (int) $call['conversation_id'],
            'call.updated',
            $this->group_call_payload($call, $this->api_auth->user_id())
        );
    }

    // ----- Direct call creation -------------------------------------------

    private function start_direct()
    {
        if (!$this->sek_livekit->configured()) {
            $this->api_response->error(
                'calls_unavailable',
                'Layanan panggilan belum dikonfigurasi.',
                503
            );
            return;
        }
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $callee_account_id = isset($body['account_id']) ? (int) $body['account_id'] : 0;
        if ($callee_account_id <= 0) {
            $this->api_response->error('validation_error', 'account_id wajib.', 422, array('account_id' => 'Wajib diisi.'));
            return;
        }
        $kind = isset($body['kind']) ? strtolower(trim((string) $body['kind'])) : 'voice';
        $kind = $kind === 'video' ? 'video' : 'voice';
        $callee = $this->sek_account_model->find($callee_account_id);
        if (!is_array($callee) || (string) $callee['status'] !== 'active') {
            $this->api_response->error('not_found', 'Akun tujuan tidak ditemukan.', 404);
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        if ((int) $callee['user_id'] === $user_id) {
            $this->api_response->error('validation_error', 'Tidak dapat menelepon diri sendiri.', 422);
            return;
        }
        $caller_account_id = $this->viewer_account_id();
        $caller_account = $caller_account_id !== NULL
            ? $this->sek_account_model->find((int) $caller_account_id)
            : NULL;
        if (!is_array($caller_account)) {
            $caller_account_id = $this->active_account_id();
            $caller_account = $caller_account_id !== NULL
                ? $this->sek_account_model->find((int) $caller_account_id)
                : NULL;
        }
        if (!is_array($caller_account)) {
            $this->api_response->error('unprocessable', 'Akun aktif tidak ditemukan.', 422);
            return;
        }
        if ($this->sek_account_model->blocked_between(
            (int) $caller_account['account_id'],
            $callee_account_id
        )) {
            $this->api_response->error('forbidden', 'Panggilan tidak diizinkan.', 403);
            return;
        }
        if (!$this->may_call($user_id, $callee, $callee_account_id)) {
            $this->api_response->error(
                'forbidden',
                'Simpan kontak atau mulai percakapan terlebih dahulu.',
                403
            );
            return;
        }
        $this->expire_call_timeouts();
        $callee_user_id = (int) $callee['user_id'];
        if ($this->user_is_busy($callee_user_id)) {
            $this->api_response->error(
                'busy',
                'Penerima sedang sibuk (dalam panggilan atau siaran langsung).',
                409
            );
            return;
        }
        if ($this->user_is_busy($user_id)) {
            $this->api_response->error(
                'busy',
                'Anda sedang sibuk (dalam panggilan atau siaran langsung).',
                409
            );
            return;
        }
        if ($this->sek_call_model->recent_by_caller($user_id, 60) >= 5) {
            $this->api_response->error('rate_limited', 'Terlalu banyak panggilan. Coba lagi nanti.', 429);
            return;
        }

        $conversation_id = isset($body['conversation_id']) ? (int) $body['conversation_id'] : 0;
        if ($conversation_id > 0) {
            $existing = $this->sek_chat_model->find($conversation_id);
            if (!is_array($existing)
                || (string) $existing['type'] !== 'direct'
                || !is_array($this->sek_chat_model->membership($conversation_id, $user_id))
                || !is_array($this->sek_chat_model->membership($conversation_id, (int) $callee['user_id']))) {
                $conversation_id = 0;
            }
        }
        if ($conversation_id <= 0) {
            $direct = $this->sek_chat_model->find_direct_accounts(
                (int) $caller_account['account_id'],
                $callee_account_id
            );
            if (!is_array($direct)) {
                $this->sek_chat_model->create_conversation(
                    'direct',
                    $user_id,
                    NULL,
                    array((int) $callee['user_id']),
                    (int) $caller_account['account_id'],
                    $callee_account_id
                );
                $direct = $this->sek_chat_model->find_direct_accounts(
                    (int) $caller_account['account_id'],
                    $callee_account_id
                );
            }
            if (is_array($direct)) {
                $conversation_id = (int) $direct['conversation_id'];
            }
        }
        $call_id = $this->sek_call_model->create(array(
            'scope' => 'direct',
            'caller_user_id' => $user_id,
            'caller_account_id' => (int) $caller_account['account_id'],
            'callee_user_id' => (int) $callee['user_id'],
            'callee_account_id' => $callee_account_id,
            'conversation_id' => $conversation_id > 0 ? $conversation_id : NULL,
            'room' => $this->livekit_room_name(),
            'ring_token' => bin2hex(random_bytes(16)),
            'kind' => $kind,
        ));
        $call = $this->sek_call_model->find($call_id);
        $caller_payload = $this->call_payload($call, $user_id);

        $this->sek_realtime->publish_user(
            (int) $callee['user_id'],
            'call.incoming',
            $this->call_payload($call, (int) $callee['user_id'])
        );
        $callee_token = $this->livekit_token_for_call($call, $callee);
        $this->sek_notifier->push_users(
            array((int) $callee['user_id']),
            $kind === 'video' ? 'Panggilan video masuk' : 'Panggilan suara masuk',
            (string) $caller_account['display_name'],
            array(
                'call_event' => 'incoming',
                'call_id' => (int) $call_id,
                'conversation_id' => $conversation_id,
                'kind' => $kind,
                'room' => (string) $call['room'],
                'server_url' => $this->sek_livekit->url(),
                'token' => (string) $callee_token,
                'caller_user_id' => $user_id,
                'caller_account_id' => (int) $caller_account['account_id'],
                'caller_name' => (string) $caller_account['display_name'],
                'caller_handle' => isset($caller_account['handle']) ? (string) $caller_account['handle'] : '',
                'caller_avatar_media_id' => $caller_account['avatar_media_id'] !== NULL
                    ? (int) $caller_account['avatar_media_id'] : 0,
                'caller_type_code' => (string) $caller_account['type_code'],
                'ring_token' => (string) $call['ring_token'],
                'expires_at' => gmdate('Y-m-d H:i:s', time() + Sek_call_model::RING_TIMEOUT),
                'channel' => 'sekitar_call',
            )
        );

        $this->api_response->json(array(
            'call' => $caller_payload,
            'jitsi' => $this->jitsi_payload($call, $user_id),
        ), 201);
    }

    // ----- Helpers --------------------------------------------------------

    /** Finalize calls whose ring/activity timed out and log them in chat. */
    private function expire_call_timeouts()
    {
        $rows = array_merge(
            (array) $this->sek_call_model->expire_stale(),
            (array) $this->sek_call_model->expire_abandoned()
        );
        foreach ($rows as $row) {
            $fresh = $this->sek_call_model->find((int) $row['call_id']);
            if (is_array($fresh)) {
                $this->post_call_message($fresh);
            }
        }
    }

    /** Finds/creates the direct chat where a finished call is logged. */
    private function ensure_call_conversation($call)
    {
        if (!is_array($call)) {
            return 0;
        }
        $conversation_id = isset($call['conversation_id']) && $call['conversation_id'] !== NULL
            ? (int) $call['conversation_id'] : 0;
        if ($conversation_id > 0) {
            $conversation = $this->sek_chat_model->find($conversation_id);
            if (!is_array($conversation) || (string) $conversation['type'] !== 'direct') {
                $conversation_id = 0;
            }
        }
        if ($conversation_id <= 0) {
            $caller_account_id = $call['caller_account_id'] !== NULL
                ? (int) $call['caller_account_id'] : 0;
            $callee_account_id = $call['callee_account_id'] !== NULL
                ? (int) $call['callee_account_id'] : 0;
            if ($caller_account_id <= 0 || $callee_account_id <= 0) {
                return 0;
            }
            $direct = $this->sek_chat_model->find_direct_accounts($caller_account_id, $callee_account_id);
            if (!is_array($direct)) {
                $this->sek_chat_model->create_conversation(
                    'direct',
                    (int) $call['caller_user_id'],
                    NULL,
                    array((int) $call['callee_user_id']),
                    $caller_account_id,
                    $callee_account_id
                );
                $direct = $this->sek_chat_model->find_direct_accounts($caller_account_id, $callee_account_id);
            }
            if (!is_array($direct)) {
                return 0;
            }
            $conversation_id = (int) $direct['conversation_id'];
            $this->db->where('call_id', (int) $call['call_id'])
                ->update('sek_call', array('conversation_id' => $conversation_id));
        }
        return $conversation_id;
    }

    /** Logs a finished direct call as a chat message (once per call). */
    private function post_call_message($call)
    {
        if (!is_array($call) || (string) ($call['scope'] ?? '') !== 'direct') {
            return NULL;
        }
        $call_id = (int) $call['call_id'];
        $fresh = $this->sek_call_model->find($call_id);
        if (!is_array($fresh) || !empty($fresh['message_id'])) {
            return NULL;
        }
        $status = (string) $fresh['status'];
        if (!in_array($status, array('ended', 'missed', 'declined', 'canceled'), TRUE)) {
            return NULL;
        }
        $conversation_id = $this->ensure_call_conversation($fresh);
        if ($conversation_id <= 0) {
            return NULL;
        }
        $data = array(
            'kind' => 'call',
            'call_id' => $call_id,
            'call_kind' => (string) $fresh['kind'] === 'video' ? 'video' : 'voice',
            'direction' => 'outgoing',
            'status' => $status,
            'duration_seconds' => $status === 'ended'
                ? max(0, (int) $fresh['duration_seconds']) : 0,
        );
        $message_id = $this->sek_chat_model->create_message(
            $conversation_id,
            (int) $fresh['caller_user_id'],
            $fresh['caller_account_id'] !== NULL ? (int) $fresh['caller_account_id'] : NULL,
            array(
                'type' => 'call',
                'body' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            )
        );
        if ($message_id === NULL) {
            return NULL;
        }
        $this->db->where('call_id', $call_id)
            ->where('message_id IS NULL', NULL, FALSE)
            ->update('sek_call', array('message_id' => (int) $message_id));
        if ((int) $this->db->affected_rows() === 0) {
            $this->db->where('message_id', (int) $message_id)->delete('sek_message');
            return NULL;
        }
        $message = $this->sek_chat_model->message((int) $message_id);
        if (is_array($message)) {
            $payload = $this->message_payload($message, array(), (int) $fresh['caller_user_id']);
            $this->sek_realtime->publish($conversation_id, 'message.created', $payload);
        }
        $conversation = $this->sek_chat_model->find($conversation_id);
        if (is_array($conversation) && (string) $conversation['type'] === 'direct') {
            $revived = $this->sek_chat_model->left_member_ids($conversation_id);
            if ($revived) {
                $this->sek_chat_model->reactivate_direct_members($conversation_id);
                foreach ($revived as $revived_user_id) {
                    $this->sek_realtime->publish_user(
                        (int) $revived_user_id,
                        'conversation.revived',
                        array('conversation_id' => (int) $conversation_id)
                    );
                }
            }
        }
        return (int) $message_id;
    }

    private function may_call($user_id, $callee, $callee_account_id)
    {
        if (is_array($this->sek_social_model->contact_exists($user_id, $callee_account_id))) {
            return TRUE;
        }
        foreach ($this->sek_account_model->list_for_user($user_id) as $account) {
            if (is_array($this->sek_chat_model->find_direct_accounts(
                (int) $account['account_id'],
                (int) $callee_account_id
            ))) {
                return TRUE;
            }
        }
        return FALSE;
    }

    private function group_conversation($conversation_id)
    {
        $conversation = $this->sek_chat_model->find((int) $conversation_id);
        if (!is_array($conversation)
            || (string) $conversation['type'] !== 'group'
            || !is_array($this->sek_chat_model->membership((int) $conversation_id, $this->api_auth->user_id()))) {
            $this->api_response->error('not_found', 'Grup tidak ditemukan.', 404);
            return NULL;
        }
        return $conversation;
    }

    private function jitsi_user($account, $call)
    {
        $avatar = '';
        if (isset($account['avatar_media_id']) && $account['avatar_media_id'] !== NULL) {
            $avatar = rtrim(base_url(), '/') . '/api/v1/media/' . (int) $account['avatar_media_id'];
        }
        return array(
            'user_id' => (string) $account['user_id'],
            'display_name' => (string) $account['display_name'],
            'email' => '',
            'avatar_url' => $avatar,
            'moderator' => TRUE,
        );
    }

    /**
     * True when the user is already in any ByDerr call (direct voice/video,
     * ringing or answered, or an active group call) or currently live
     * streaming (host or live guest).
     */
    private function user_is_busy($user_id)
    {
        $user_id = (int) $user_id;
        if ($user_id <= 0) {
            return FALSE;
        }
        if ($this->sek_call_model->active_for_user($user_id)) {
            return TRUE;
        }
        if ($this->sek_call_model->active_group_for_user($user_id)) {
            return TRUE;
        }
        $host = $this->db->select('live_id')
            ->where('host_user_id', $user_id)
            ->where('status', 'live')
            ->limit(1)
            ->get('sek_live')
            ->row_array();
        if (is_array($host)) {
            return TRUE;
        }
        $guest = $this->db->select('g.guest_id')
            ->from('sek_live_guest g')
            ->join('sek_live l', 'l.live_id = g.live_id', 'inner')
            ->where('g.user_id', $user_id)
            ->where('g.status', 'live')
            ->where('l.status', 'live')
            ->where('g.last_seen_at >= ' . db_ago_expr(45, 'SECOND'), NULL, FALSE)
            ->limit(1)
            ->get()
            ->row_array();
        return is_array($guest);
    }

    private function livekit_room_name()
    {
        return 'sekitarin-' . bin2hex(random_bytes(12));
    }

    private function livekit_token_for_call($call, $account)
    {
        if (!is_array($account)) {
            return NULL;
        }
        $user_id = isset($account['user_id']) ? (int) $account['user_id'] : 0;
        $name = trim((string) ($account['display_name'] ?? 'Pengguna'));
        if ($name === '') {
            $name = 'Pengguna';
        }
        $identity = 'call_' . (int) $call['call_id'] . '_' . $user_id;
        return $this->sek_livekit->token(
            (string) $call['room'],
            $identity,
            $name,
            TRUE,
            FALSE,
            7200,
            TRUE
        );
    }

    private function jitsi_payload($call, $user_id)
    {
        if ((string) $call['scope'] === 'group') {
            $account = $this->sek_account_model->find($this->viewer_account_id());
        } else {
            $account = (int) $call['caller_user_id'] === (int) $user_id
                ? $this->account_for_call($call, 'caller')
                : $this->account_for_call($call, 'callee');
        }
        if (!is_array($account)) {
            $account = $this->sek_account_model->find($this->viewer_account_id());
        }
        return array(
            'server_url' => $this->sek_livekit->url(),
            'room' => (string) $call['room'],
            'token' => (string) $this->livekit_token_for_call($call, $account),
            'kind' => (string) $call['kind'],
            'provider' => 'livekit',
        );
    }

    private function account_for_call($call, $side)
    {
        $account_id = $side === 'caller' ? $call['caller_account_id'] : $call['callee_account_id'];
        if ($account_id !== NULL) {
            $account = $this->sek_account_model->find((int) $account_id);
            if (is_array($account)) {
                return $account;
            }
        }
        $user_id = $side === 'caller' ? $call['caller_user_id'] : $call['callee_user_id'];
        if ($user_id !== NULL) {
            return $this->sek_account_model->personal_for_user((int) $user_id);
        }
        return NULL;
    }

    private function account_summary($account)
    {
        if (!is_array($account)) {
            return NULL;
        }
        return array(
            'user_id' => (int) $account['user_id'],
            'account_id' => (int) $account['account_id'],
            'display_name' => (string) $account['display_name'],
            'handle' => $account['handle'],
            'avatar_media_id' => $account['avatar_media_id'] !== NULL
                ? (int) $account['avatar_media_id'] : NULL,
            'is_online' => $this->account_is_online($account),
            'is_active' => $this->account_is_active($account),
            'type_code' => (string) $account['type_code'],
            'type_label' => isset($account['label_id']) ? (string) $account['label_id'] : NULL,
            'verified' => $this->account_verified($account),
        );
    }

    private function call_payload($call, $viewer_user_id)
    {
        $viewer_user_id = (int) $viewer_user_id;
        $caller = $this->account_summary($this->account_for_call($call, 'caller'));
        $callee = $this->account_summary($this->account_for_call($call, 'callee'));
        $direction = (int) $call['caller_user_id'] === $viewer_user_id ? 'outgoing' : 'incoming';
        $peer = $direction === 'outgoing' ? $callee : $caller;
        return array(
            'call_id' => (int) $call['call_id'],
            'scope' => (string) $call['scope'],
            'kind' => (string) $call['kind'],
            'status' => (string) $call['status'],
            'direction' => $direction,
            'room' => (string) $call['room'],
            'server_url' => $this->sek_livekit->url(),
            'conversation_id' => $call['conversation_id'] !== NULL ? (int) $call['conversation_id'] : NULL,
            'caller' => $caller,
            'callee' => $callee,
            'peer' => $peer,
            'created_at' => $this->utc($call['created_at']),
            'answered_at' => $this->utc($call['answered_at']),
            'delivered_at' => isset($call['delivered_at']) ? $this->utc($call['delivered_at']) : NULL,
            'ring_token' => isset($call['ring_token']) ? (string) $call['ring_token'] : NULL,
            'ended_at' => $this->utc($call['ended_at']),
            'duration_seconds' => (int) $call['duration_seconds'],
            'ring_timeout' => Sek_call_model::RING_TIMEOUT,
        );
    }

    private function group_call_payload($call, $viewer_user_id)
    {
        return array(
            'call_id' => (int) $call['call_id'],
            'conversation_id' => (int) $call['conversation_id'],
            'kind' => (string) $call['kind'],
            'status' => (string) $call['status'],
            'room' => (string) $call['room'],
            'server_url' => $this->sek_livekit->url(),
            'started_at' => $this->utc($call['created_at']),
            'participant_count' => $this->sek_call_model->active_participant_count((int) $call['call_id']),
            'joined' => $this->sek_call_model->is_participant((int) $call['call_id'], (int) $viewer_user_id),
        );
    }

    private function peer_display_name($call, $viewer_user_id)
    {
        $account = (int) $call['caller_user_id'] === (int) $viewer_user_id
            ? $this->account_for_call($call, 'callee')
            : $this->account_for_call($call, 'caller');
        return is_array($account) ? (string) $account['display_name'] : 'Panggilan';
    }

    private function notify_missed($call)
    {
        if (empty($call['callee_user_id'])) {
            return;
        }
        $caller = $this->account_for_call($call, 'caller');
        $name = is_array($caller) ? (string) $caller['display_name'] : 'Seseorang';
        $this->sek_notifier->notify_user(
            (int) $call['callee_user_id'],
            'call_missed',
            'Panggilan tak terjawab',
            $name,
            array(
                'call_id' => (int) $call['call_id'],
                'conversation_id' => $call['conversation_id'] !== NULL ? (int) $call['conversation_id'] : 0,
            )
        );
    }
}
