<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Scheduled group calls with in-app/push reminders. */
class Sek_call_schedules extends Sek_api_base
{
    public function index($conversation_id = 0)
    {
        if (!$this->require_method('GET') || !$this->require_auth()) return;
        $this->load->model('sek_chat_model');
        $conversation_id = (int) $conversation_id;
        if (!$this->sek_chat_model->membership($conversation_id, $this->api_auth->user_id())) {
            $this->api_response->error('not_found', 'Percakapan tidak ditemukan.', 404);
            return;
        }
        $this->dispatch_reminders($conversation_id, (int) $this->api_auth->user_id());
        $rows = $this->db->query(
            'SELECT cs.*, u.display_name AS creator_name FROM sek_call_schedule cs
             LEFT JOIN sek_user u ON u.user_id = cs.creator_user_id
             WHERE cs.conversation_id = ? AND cs.status = ? AND cs.scheduled_at >= ?
             ORDER BY cs.scheduled_at ASC LIMIT 20',
            array($conversation_id, 'scheduled', gmdate('Y-m-d H:i:s', time() - 3600))
        )->result_array();
        $data = array();
        foreach ($rows as $row) $data[] = $this->payload($row);
        $this->api_response->ok(array('data' => $data));
    }

    public function create($conversation_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $this->load->model('sek_chat_model');
        $conversation_id = (int) $conversation_id;
        $user_id = (int) $this->api_auth->user_id();
        if (!$this->sek_chat_model->membership($conversation_id, $user_id)) {
            $this->api_response->error('not_found', 'Percakapan tidak ditemukan.', 404);
            return;
        }
        $conversation = $this->db->where('conversation_id', $conversation_id)->limit(1)
            ->get('sek_conversation')->row_array();
        if (!is_array($conversation) || (string) $conversation['type'] !== 'group') {
            $this->api_response->error('unprocessable', 'Panggilan terjadwal hanya untuk grup.', 422);
            return;
        }
        $body = $this->body();
        if ($body === NULL) return;
        $title = trim((string) ($body['title'] ?? ''));
        if ($title === '') $title = 'Panggilan grup';
        $title = mb_substr($title, 0, 120);
        $raw = trim((string) ($body['scheduled_at'] ?? ''));
        $ts = $raw !== '' ? strtotime($raw) : FALSE;
        if ($ts === FALSE) {
            $this->api_response->error('validation_error', 'scheduled_at tidak valid.', 422);
            return;
        }
        if ($ts < time() + 10) {
            $this->api_response->error('unprocessable', 'Waktu panggilan harus di masa depan.', 422);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_call_schedule', array(
            'conversation_id' => $conversation_id,
            'creator_user_id' => $user_id,
            'creator_account_id' => $this->viewer_account_id(),
            'title' => $title,
            'scheduled_at' => gmdate('Y-m-d H:i:s', $ts),
            'status' => 'scheduled',
            'created_at' => $now,
        ));
        $schedule_id = (int) $this->db->insert_id();
        $row = $this->db->query(
            'SELECT cs.*, u.display_name AS creator_name FROM sek_call_schedule cs
             LEFT JOIN sek_user u ON u.user_id = cs.creator_user_id
             WHERE cs.schedule_id = ? LIMIT 1', array($schedule_id))->row_array();
        $this->publish_conversation($conversation_id, 'call_schedule.updated', array(
            'conversation_id' => $conversation_id,
            'schedule_id' => $schedule_id,
        ));
        $this->api_response->json(array('schedule' => $this->payload($row)), 201);
    }

    public function delete_schedule($schedule_id = 0)
    {
        if (!$this->require_method(array('DELETE', 'POST')) || !$this->require_auth()) return;
        $row = $this->db->where('schedule_id', (int) $schedule_id)->limit(1)
            ->get('sek_call_schedule')->row_array();
        if (!is_array($row)) {
            $this->api_response->error('not_found', 'Jadwal panggilan tidak ditemukan.', 404);
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        if ((int) $row['creator_user_id'] !== $user_id) {
            $this->api_response->error('forbidden', 'Hanya pembuat jadwal yang dapat membatalkan.', 403);
            return;
        }
        $this->db->where('schedule_id', (int) $schedule_id)->update('sek_call_schedule', array(
            'status' => 'cancelled',
            'cancelled_at' => gmdate('Y-m-d H:i:s'),
        ));
        $this->publish_conversation((int) $row['conversation_id'], 'call_schedule.updated', array(
            'conversation_id' => (int) $row['conversation_id'],
            'schedule_id' => (int) $schedule_id,
        ));
        $this->api_response->ok(array('status' => 'cancelled'));
    }

    private function promise_reminders($conversation_id, $user_id)
    {
        $this->dispatch_reminders($conversation_id, $user_id);
    }

    private function dispatch_reminders($conversation_id, $user_id)
    {
        $now = gmdate('Y-m-d H:i:s');
        $soon = gmdate('Y-m-d H:i:s', time() + 300);
        $rows = $this->db->where('conversation_id', (int) $conversation_id)
            ->where('status', 'scheduled')->where('reminded_at IS NULL', NULL, FALSE)
            ->where('scheduled_at <=', $soon)->where('scheduled_at >=', gmdate('Y-m-d H:i:s', time() - 1800))
            ->get('sek_call_schedule')->result_array();
        if (!$rows) return;
        $this->load->library('sek_notifier');
        foreach ($rows as $row) {
            $this->db->where('schedule_id', (int) $row['schedule_id'])
                ->where('reminded_at IS NULL', NULL, FALSE)
                ->update('sek_call_schedule', array('reminded_at' => $now));
            if ($this->db->affected_rows() < 1) continue;
            $members = $this->db->select('user_id')->where('conversation_id', (int) $conversation_id)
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
                    'conversation_id' => (int) $conversation_id,
                    'schedule_id' => (int) $row['schedule_id'],
                    'scheduled_at' => $this->utc($row['scheduled_at']),
                )
            );
        }
    }

    private function publish_conversation($conversation_id, $event, $data)
    {
        $this->load->library('sek_realtime');
        $this->sek_realtime->publish((int) $conversation_id, $event, $data);
    }

    private function payload($row)
    {
        return array(
            'schedule_id' => (int) $row['schedule_id'],
            'conversation_id' => (int) $row['conversation_id'],
            'title' => (string) $row['title'],
            'scheduled_at' => $this->utc($row['scheduled_at']),
            'status' => (string) $row['status'],
            'creator_user_id' => (int) $row['creator_user_id'],
            'creator_name' => isset($row['creator_name']) ? (string) $row['creator_name'] : '',
            'is_mine' => (int) $row['creator_user_id'] === (int) $this->api_auth->user_id(),
            'created_at' => $this->utc($row['created_at']),
        );
    }
}
