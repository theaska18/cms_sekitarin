<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Local community events published by business accounts + ticket registration. */
class Sek_events extends Sek_api_base
{
    /** GET /events?lat=&lng=&radius= — upcoming active events (nearest first). */
    public function index()
    {
        if (!$this->require_method('GET') || !$this->require_auth()) return;
        $lat = $this->input->get('lat', TRUE);
        $lng = $this->input->get('lng', TRUE);
        $has_pos = is_numeric($lat) && is_numeric($lng);
        $radius = (int) $this->input->get('radius', TRUE);
        $radius = $radius > 0 ? max(500, min(50000, $radius)) : 10000;
        $rows = $this->db->select('e.*, a.display_name, a.handle, a.type_code, a.avatar_media_id')
            ->from('sek_event e')
            ->join('sek_account a', 'a.account_id = e.account_id', 'inner')
            ->where('e.status', 'active')
            ->where('e.start_at >=', gmdate('Y-m-d H:i:s', time() - 6 * 3600))
            ->order_by('e.start_at', 'ASC')->limit(100)->get()->result_array();
        $data = array();
        $reminded_ids = array();
        $reminder_counts = array();
        if ($rows) {
            $ids = array_map(function ($r) { return (int) $r['event_id']; }, $rows);
            $mine = $this->db->select('event_id')->where('user_id', (int) $this->api_auth->user_id())
                ->where_in('event_id', $ids)->get('sek_event_reminder')->result_array();
            foreach ($mine as $m) $reminded_ids[(int) $m['event_id']] = TRUE;
            $counts = $this->db->select('event_id, COUNT(*) AS total', FALSE)
                ->where_in('event_id', $ids)->group_by('event_id')
                ->get('sek_event_reminder')->result_array();
            foreach ($counts as $c) $reminder_counts[(int) $c['event_id']] = (int) $c['total'];
        }
        foreach ($rows as $row) {
            if ($has_pos && $row['lat'] !== NULL && $row['lng'] !== NULL) {
                $d = $this->haversine((float) $lat, (float) $lng, (float) $row['lat'], (float) $row['lng']);
                if ($d > $radius) continue;
                $row['distance_m'] = round($d);
            } else {
                $row['distance_m'] = NULL;
            }
            $row['registered_count'] = $this->registered_count((int) $row['event_id']);
            $payload = $this->payload($row);
            $eid = (int) $row['event_id'];
            $payload['is_reminded'] = isset($reminded_ids[$eid]);
            $payload['reminder_count'] = isset($reminder_counts[$eid]) ? $reminder_counts[$eid] : 0;
            $data[] = $payload;
        }
        if ($has_pos) {
            usort($data, function ($a, $b) {
                if ($a['distance_m'] === NULL) return 1;
                if ($b['distance_m'] === NULL) return -1;
                return $a['distance_m'] <=> $b['distance_m'];
            });
        }
        $this->api_response->ok(array('data' => $data));
    }

    /** GET /events/{id} */
    public function show($event_id = 0)
    {
        if (!$this->require_method('GET') || !$this->require_auth()) return;
        $row = $this->event_row((int) $event_id);
        if ($row === NULL) return;
        $mine = $this->db->where('event_id', (int) $event_id)
            ->where('user_id', (int) $this->api_auth->user_id())
            ->where('status', 'registered')->limit(1)->get('sek_event_ticket')->row_array();
        $payload = $this->payload($row);
        $reminded = $this->db->where('event_id', (int) $event_id)
            ->where('user_id', (int) $this->api_auth->user_id())
            ->count_all_results('sek_event_reminder') > 0;
        $payload['is_reminded'] = $reminded;
        $payload['reminder_count'] = (int) $this->db->where('event_id', (int) $event_id)
            ->count_all_results('sek_event_reminder');
        $payload['my_ticket'] = is_array($mine) ? array(
            'ticket_id' => (int) $mine['ticket_id'],
            'code' => (string) $mine['code'],
            'quantity' => (int) $mine['quantity'],
            'total' => (float) $mine['total'],
            'payment_status' => (string) ($mine['payment_status'] ?? 'unpaid'),
            'payment_channel' => $mine['payment_channel'] ?? NULL,
            'paid_at' => isset($mine['paid_at']) && $mine['paid_at'] !== NULL ? $this->utc($mine['paid_at']) : NULL,
            'checked_in_at' => $mine['checked_in_at'] !== NULL ? $this->utc($mine['checked_in_at']) : NULL,
        ) : NULL;
        $this->api_response->ok(array('event' => $payload));
    }

    /** POST /events/{id}/tickets — register for an event. */
    public function register($event_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $body = $this->body();
        if ($body === NULL) return;
        $row = $this->db->where('event_id', (int) $event_id)->limit(1)->get('sek_event')->row_array();
        if (!is_array($row) || (string) $row['status'] !== 'active') {
            $this->api_response->error('not_found', 'Event tidak ditemukan atau dibatalkan.', 404);
            return;
        }
        if (strtotime((string) $row['start_at']) < time() - 6 * 3600) {
            $this->api_response->error('unprocessable', 'Event sudah berlangsung/selesai.', 422);
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        $existing = $this->db->where('event_id', (int) $event_id)->where('user_id', $user_id)
            ->where('status', 'registered')->count_all_results('sek_event_ticket');
        if ($existing > 0) {
            $this->api_response->error('conflict', 'Anda sudah terdaftar di event ini.', 409);
            return;
        }
        $quantity = isset($body['quantity']) ? (int) $body['quantity'] : 1;
        $quantity = max(1, min(10, $quantity));
        if ($row['capacity'] !== NULL && (int) $row['capacity'] > 0) {
            $registered = $this->registered_count((int) $event_id);
            if ($registered + $quantity > (int) $row['capacity']) {
                $this->api_response->error('unprocessable', 'Kuota event sudah penuh.', 422);
                return;
            }
        }
        $now = gmdate('Y-m-d H:i:s');
        $code = 'EVT-' . gmdate('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $total = round((float) $row['price'] * $quantity, 2);
        $this->db->insert('sek_event_ticket', array(
            'event_id' => (int) $event_id,
            'user_id' => $user_id,
            'code' => $code,
            'quantity' => $quantity,
            'total' => $total,
            'status' => 'registered',
            'payment_status' => $total > 0 ? 'unpaid' : 'paid',
            'paid_at' => $total > 0 ? NULL : $now,
            'created_at' => $now,
        ));
        $ticket_id = (int) $this->db->insert_id();
        try {
            $this->sek_notifier->notify_user(
                (int) $row['user_id'],
                'event_ticket',
                'Pendaftar event baru',
                (int) $this->api_auth->user_id() . ' mendaftar ke ' . (string) $row['title'] . '.',
                array('event_id' => (int) $event_id)
            );
        } catch (Exception $e) {
        }
        $this->api_response->json(array('ticket' => array(
            'ticket_id' => $ticket_id,
            'event_id' => (int) $event_id,
            'code' => $code,
            'quantity' => $quantity,
            'total' => $total,
            'currency' => (string) $row['currency_code'],
            'status' => 'registered',
            'payment_status' => $total > 0 ? 'unpaid' : 'paid',
            'payment_channel' => NULL,
            'paid_at' => $total > 0 ? NULL : $this->utc($now),
            'payment_required' => $total > 0,
            'checked_in_at' => NULL,
            'pay_at_venue' => $total > 0,
        )), 201);
    }

    /** POST /events/{id}/tickets/cancel — cancel own registration. */
    public function cancel_ticket($event_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $ticket = $this->db->where('event_id', (int) $event_id)
            ->where('user_id', (int) $this->api_auth->user_id())
            ->where('status', 'registered')->limit(1)->get('sek_event_ticket')->row_array();
        if (!is_array($ticket)) {
            $this->api_response->error('not_found', 'Pendaftaran tidak ditemukan.', 404);
            return;
        }
        $this->db->where('ticket_id', (int) $ticket['ticket_id'])->update('sek_event_ticket', array(
            'status' => 'cancelled',
            'cancelled_at' => gmdate('Y-m-d H:i:s'),
        ));
        $this->api_response->ok(array('status' => 'cancelled'));
    }

    /** GET /me/events — my tickets. */
    public function mine()
    {
        if (!$this->require_method('GET') || !$this->require_auth()) return;
        $rows = $this->db->select('t.*, e.title, e.location_name, e.start_at, e.end_at, e.price, e.currency_code, e.status AS event_status, a.display_name, a.handle')
            ->from('sek_event_ticket t')
            ->join('sek_event e', 'e.event_id = t.event_id', 'inner')
            ->join('sek_account a', 'a.account_id = e.account_id', 'inner')
            ->where('t.user_id', (int) $this->api_auth->user_id())
            ->order_by('e.start_at', 'DESC')->limit(50)->get()->result_array();
        $data = array();
        foreach ($rows as $row) {
            $data[] = array(
                'ticket_id' => (int) $row['ticket_id'],
                'event_id' => (int) $row['event_id'],
                'code' => (string) $row['code'],
                'quantity' => (int) $row['quantity'],
                'total' => (float) $row['total'],
                'currency' => (string) $row['currency_code'],
                'status' => (string) $row['status'],
                'event_title' => (string) $row['title'],
                'location_name' => $row['location_name'],
                'start_at' => $this->utc($row['start_at']),
                'end_at' => $row['end_at'] !== NULL ? $this->utc($row['end_at']) : NULL,
                'event_status' => (string) $row['event_status'],
                'host_name' => (string) $row['display_name'],
                'payment_status' => (string) ($row['payment_status'] ?? 'unpaid'),
                'payment_channel' => $row['payment_channel'] ?? NULL,
                'paid_at' => isset($row['paid_at']) && $row['paid_at'] !== NULL ? $this->utc($row['paid_at']) : NULL,
                'checked_in_at' => $row['checked_in_at'] !== NULL ? $this->utc($row['checked_in_at']) : NULL,
            );
        }
        $this->api_response->ok(array('data' => $data));
    }

    /** GET /events/{id}/attendees — manager lists registered tickets + check-in state. */
    public function attendees($event_id = 0)
    {
        if (!$this->require_method('GET') || !$this->require_auth()) return;
        $event = $this->db->where('event_id', (int) $event_id)->limit(1)->get('sek_event')->row_array();
        if (!is_array($event)) {
            $this->api_response->error('not_found', 'Event tidak ditemukan.', 404);
            return;
        }
        if ($this->manager_account((int) $event['account_id']) === NULL) return;
        $rows = $this->db->select('t.*, u.display_name AS user_name')
            ->from('sek_event_ticket t')
            ->join('sek_user u', 'u.user_id = t.user_id', 'left')
            ->where('t.event_id', (int) $event_id)
            ->order_by('t.ticket_id', 'ASC')->limit(500)->get()->result_array();
        $data = array();
        $checked_in = 0;
        foreach ($rows as $row) {
            if ($row['checked_in_at'] !== NULL) $checked_in += (int) $row['quantity'];
            $data[] = $this->ticket_payload($row);
        }
        $this->api_response->ok(array(
            'data' => $data,
            'summary' => array(
                'tickets' => count($data),
                'registered' => $this->registered_count((int) $event_id),
                'checked_in' => $checked_in,
            ),
        ));
    }

    /** POST /events/{id}/check-in — manager checks in a ticket by code or ticket_id. */
    public function check_in($event_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $event = $this->db->where('event_id', (int) $event_id)->limit(1)->get('sek_event')->row_array();
        if (!is_array($event)) {
            $this->api_response->error('not_found', 'Event tidak ditemukan.', 404);
            return;
        }
        if ($this->manager_account((int) $event['account_id']) === NULL) return;
        $body = $this->body();
        if ($body === NULL) return;
        $ticket = $this->find_ticket((int) $event_id, $body);
        if ($ticket === NULL) return;
        if ((string) $ticket['status'] !== 'registered') {
            $this->api_response->error('unprocessable', 'Tiket tidak aktif.', 422);
            return;
        }
        if ($ticket['checked_in_at'] !== NULL) {
            $this->api_response->error('conflict', 'Tiket sudah check-in.', 409);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->where('ticket_id', (int) $ticket['ticket_id'])->update('sek_event_ticket', array(
            'checked_in_at' => $now,
            'checked_in_by' => (int) $this->api_auth->user_id(),
        ));
        $fresh = $this->db->select('t.*, u.display_name AS user_name')
            ->from('sek_event_ticket t')
            ->join('sek_user u', 'u.user_id = t.user_id', 'left')
            ->where('t.ticket_id', (int) $ticket['ticket_id'])->limit(1)->get()->row_array();
        $this->api_response->ok(array('ticket' => $this->ticket_payload($fresh)));
    }

    /** POST /events/{id}/check-in/undo — undo a check-in. */
    public function undo_check_in($event_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $event = $this->db->where('event_id', (int) $event_id)->limit(1)->get('sek_event')->row_array();
        if (!is_array($event)) {
            $this->api_response->error('not_found', 'Event tidak ditemukan.', 404);
            return;
        }
        if ($this->manager_account((int) $event['account_id']) === NULL) return;
        $body = $this->body();
        if ($body === NULL) return;
        $ticket = $this->find_ticket((int) $event_id, $body);
        if ($ticket === NULL) return;
        $this->db->where('ticket_id', (int) $ticket['ticket_id'])->update('sek_event_ticket', array(
            'checked_in_at' => NULL,
            'checked_in_by' => NULL,
        ));
        $fresh = $this->db->select('t.*, u.display_name AS user_name')
            ->from('sek_event_ticket t')
            ->join('sek_user u', 'u.user_id = t.user_id', 'left')
            ->where('t.ticket_id', (int) $ticket['ticket_id'])->limit(1)->get()->row_array();
        $this->api_response->ok(array('ticket' => $this->ticket_payload($fresh)));
    }

    private function find_ticket($event_id, $body)
    {
        $ticket_id = isset($body['ticket_id']) ? (int) $body['ticket_id'] : 0;
        $code = strtoupper(trim((string) ($body['code'] ?? '')));
        if ($ticket_id <= 0 && $code === '') {
            $this->api_response->error('validation_error', 'Kode tiket atau ticket_id wajib diisi.', 422);
            return NULL;
        }
        $builder = $this->db->where('event_id', (int) $event_id);
        if ($ticket_id > 0) {
            $builder->where('ticket_id', $ticket_id);
        } else {
            $builder->where('code', $code);
        }
        $ticket = $builder->limit(1)->get('sek_event_ticket')->row_array();
        if (!is_array($ticket)) {
            $this->api_response->error('not_found', 'Tiket tidak ditemukan.', 404);
            return NULL;
        }
        return $ticket;
    }

    private function ticket_payload($row)
    {
        return array(
            'ticket_id' => (int) $row['ticket_id'],
            'event_id' => (int) $row['event_id'],
            'user_id' => (int) $row['user_id'],
            'display_name' => isset($row['user_name']) ? (string) $row['user_name'] : NULL,
            'code' => (string) $row['code'],
            'quantity' => (int) $row['quantity'],
            'total' => (float) $row['total'],
            'status' => (string) $row['status'],
            'payment_status' => (string) ($row['payment_status'] ?? 'unpaid'),
            'payment_channel' => $row['payment_channel'] ?? NULL,
            'paid_at' => isset($row['paid_at']) && $row['paid_at'] !== NULL ? $this->utc($row['paid_at']) : NULL,
            'payment_required' => (float) $row['total'] > 0,
            'created_at' => $this->utc($row['created_at']),
            'checked_in_at' => $row['checked_in_at'] !== NULL ? $this->utc($row['checked_in_at']) : NULL,
            'checked_in_by' => $row['checked_in_by'] !== NULL ? (int) $row['checked_in_by'] : NULL,
        );
    }

    /** POST /events/{id}/remind — toggle a start reminder for this event. */
    public function remind($event_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $event = $this->db->where('event_id', (int) $event_id)->limit(1)->get('sek_event')->row_array();
        if (!is_array($event)) {
            $this->api_response->error('not_found', 'Event tidak ditemukan.', 404);
            return;
        }
        if ((string) $event['status'] !== 'active') {
            $this->api_response->error('unprocessable', 'Event tidak aktif.', 422);
            return;
        }
        if (strtotime((string) $event['start_at']) < time() - 6 * 3600) {
            $this->api_response->error('unprocessable', 'Event sudah berlangsung/selesai.', 422);
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        $existing = $this->db->where('event_id', (int) $event_id)
            ->where('user_id', $user_id)->count_all_results('sek_event_reminder') > 0;
        if ($existing) {
            $this->db->where('event_id', (int) $event_id)
                ->where('user_id', $user_id)->delete('sek_event_reminder');
            $reminded = FALSE;
        } else {
            $this->db->insert('sek_event_reminder', array(
                'event_id' => (int) $event_id,
                'user_id' => $user_id,
                'created_at' => gmdate('Y-m-d H:i:s'),
            ));
            $reminded = TRUE;
        }
        $count = (int) $this->db->where('event_id', (int) $event_id)
            ->count_all_results('sek_event_reminder');
        $this->api_response->ok(array('is_reminded' => $reminded, 'reminder_count' => $count));
    }

    /** GET/POST /accounts/{id}/events — event management. */
    public function account_events($account_id = 0)
    {
        if (!$this->require_auth()) return;
        $account = $this->manager_account((int) $account_id);
        if ($account === NULL) return;
        $method = strtoupper((string) $this->input->method(TRUE));
        if ($method === 'GET') {
            $rows = $this->db->where('account_id', (int) $account_id)
                ->order_by('start_at', 'DESC')->limit(100)->get('sek_event')->result_array();
            $data = array();
            foreach ($rows as $row) {
                $row['registered_count'] = $this->registered_count((int) $row['event_id']);
                $data[] = $this->payload($row);
            }
            $this->api_response->ok(array('data' => $data));
            return;
        }
        if ($method !== 'POST') {
            $this->api_response->error('method_not_allowed', 'Metode tidak didukung.', 405);
            return;
        }
        $body = $this->body();
        if ($body === NULL) return;
        $title = trim((string) ($body['title'] ?? ''));
        if (mb_strlen($title) < 3 || mb_strlen($title) > 150) {
            $this->api_response->error('validation_error', 'Judul event 3–150 karakter.', 422);
            return;
        }
        $start = $this->parse_utc($body['start_at'] ?? '');
        if ($start === NULL) {
            $this->api_response->error('validation_error', 'Tanggal mulai tidak valid.', 422);
            return;
        }
        $end = isset($body['end_at']) && trim((string) $body['end_at']) !== ''
            ? $this->parse_utc($body['end_at']) : NULL;
        $price = isset($body['price']) && is_numeric($body['price']) ? max(0.0, round((float) $body['price'], 2)) : 0.0;
        $capacity = isset($body['capacity']) && is_numeric($body['capacity']) && (int) $body['capacity'] > 0
            ? (int) $body['capacity'] : NULL;
        $lat = isset($body['lat']) && is_numeric($body['lat']) ? (float) $body['lat'] : NULL;
        $lng = isset($body['lng']) && is_numeric($body['lng']) ? (float) $body['lng'] : NULL;
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_event', array(
            'account_id' => (int) $account_id,
            'user_id' => (int) $this->api_auth->user_id(),
            'title' => mb_substr($title, 0, 160),
            'description' => trim((string) ($body['description'] ?? '')) !== ''
                ? mb_substr(trim((string) $body['description']), 0, 1000) : NULL,
            'location_name' => trim((string) ($body['location_name'] ?? '')) !== ''
                ? mb_substr(trim((string) $body['location_name']), 0, 200) : NULL,
            'lat' => $lat, 'lng' => $lng,
            'start_at' => $start, 'end_at' => $end,
            'capacity' => $capacity,
            'price' => $price,
            'currency_code' => (string) ($account['currency_code'] ?? 'IDR'),
            'status' => 'active',
            'created_at' => $now, 'updated_at' => $now,
        ));
        $event_id = (int) $this->db->insert_id();
        $row = $this->db->where('event_id', $event_id)->get('sek_event')->row_array();
        $row['registered_count'] = 0;
        $this->api_response->json(array('event' => $this->payload($row)), 201);
    }

    /** POST/DELETE /events/{id} — cancel event as manager. */
    public function manage($event_id = 0)
    {
        if (!$this->require_auth()) return;
        if (strtoupper((string) $this->input->method(TRUE)) === 'GET') {
            $this->show((int) $event_id);
            return;
        }
        $row = $this->db->where('event_id', (int) $event_id)->limit(1)->get('sek_event')->row_array();
        if (!is_array($row)) {
            $this->api_response->error('not_found', 'Event tidak ditemukan.', 404);
            return;
        }
        if ($this->manager_account((int) $row['account_id']) === NULL) return;
        $method = strtoupper((string) $this->input->method(TRUE));
        if ($method === 'POST') {
            $this->db->where('event_id', (int) $event_id)->update('sek_event', array(
                'status' => 'cancelled',
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ));
            $this->db->where('event_id', (int) $event_id)->delete('sek_event_reminder');
            try {
                $tickets = $this->db->select('user_id')->where('event_id', (int) $event_id)
                    ->where('status', 'registered')->get('sek_event_ticket')->result_array();
                $user_ids = array();
                foreach ($tickets as $ticket) $user_ids[] = (int) $ticket['user_id'];
                $user_ids = array_values(array_unique($user_ids));
                if ($user_ids) {
                    $this->sek_notifier->notify_users(
                        $user_ids,
                        'event_cancelled',
                        'Event dibatalkan',
                        'Event ' . (string) $row['title'] . ' telah dibatalkan oleh penyelenggara.',
                        array('event_id' => (int) $event_id)
                    );
                }
            } catch (Exception $e) {
            }
            $this->api_response->ok(array('status' => 'cancelled'));
            return;
        }
        if ($method === 'DELETE') {
            $this->db->where('event_id', (int) $event_id)->delete('sek_event_ticket');
            $this->db->where('event_id', (int) $event_id)->delete('sek_event');
            $this->api_response->ok(array('deleted' => TRUE));
            return;
        }
        $this->api_response->error('method_not_allowed', 'Metode tidak didukung.', 405);
    }

    private function event_row($event_id)
    {
        $row = $this->db->select('e.*, a.display_name, a.handle, a.type_code, a.avatar_media_id')
            ->from('sek_event e')->join('sek_account a', 'a.account_id = e.account_id', 'inner')
            ->where('e.event_id', (int) $event_id)->limit(1)->get()->row_array();
        if (!is_array($row)) {
            $this->api_response->error('not_found', 'Event tidak ditemukan.', 404);
            return NULL;
        }
        $row['registered_count'] = $this->registered_count((int) $event_id);
        return $row;
    }

    private function registered_count($event_id)
    {
        $r = $this->db->select('COALESCE(SUM(quantity),0) AS total', FALSE)
            ->where('event_id', (int) $event_id)->where('status', 'registered')
            ->get('sek_event_ticket')->row_array();
        return is_array($r) ? (int) $r['total'] : 0;
    }

    private function manager_account($account_id)
    {
        $account = $this->sek_account_model->find((int) $account_id);
        $role = is_array($account)
            ? $this->sek_account_model->member_role((int) $account_id, (int) $this->api_auth->user_id())
            : NULL;
        if (!is_array($account) || !in_array($role, array('owner', 'manager'), TRUE)
            || (string) $account['type_code'] === 'personal') {
            $this->api_response->error('forbidden', 'Akses usaha ditolak.', 403);
            return NULL;
        }
        return $account;
    }

    private function payload($row)
    {
        return array(
            'event_id' => (int) $row['event_id'],
            'account_id' => (int) $row['account_id'],
            'title' => (string) $row['title'],
            'description' => isset($row['description']) ? $row['description'] : NULL,
            'location_name' => isset($row['location_name']) ? $row['location_name'] : NULL,
            'lat' => isset($row['lat']) && $row['lat'] !== NULL ? (float) $row['lat'] : NULL,
            'lng' => isset($row['lng']) && $row['lng'] !== NULL ? (float) $row['lng'] : NULL,
            'start_at' => $this->utc($row['start_at']),
            'end_at' => isset($row['end_at']) && $row['end_at'] !== NULL ? $this->utc($row['end_at']) : NULL,
            'capacity' => isset($row['capacity']) && $row['capacity'] !== NULL ? (int) $row['capacity'] : NULL,
            'price' => (float) $row['price'],
            'currency' => (string) ($row['currency_code'] ?? 'IDR'),
            'status' => (string) $row['status'],
            'registered_count' => isset($row['registered_count']) ? (int) $row['registered_count'] : 0,
            'distance_m' => isset($row['distance_m']) ? $row['distance_m'] : NULL,
            'host' => isset($row['display_name']) ? array(
                'display_name' => (string) $row['display_name'],
                'handle' => (string) ($row['handle'] ?? ''),
                'avatar_media_id' => isset($row['avatar_media_id']) && $row['avatar_media_id'] !== NULL
                    ? (int) $row['avatar_media_id'] : NULL,
            ) : NULL,
        );
    }

    private function parse_utc($value)
    {
        $value = trim((string) $value);
        $value = str_replace('T', ' ', $value);
        $value = rtrim($value, 'Z');
        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $value)) {
            $value .= ':00';
        }
        $date = DateTime::createFromFormat('!Y-m-d H:i:s', $value, new DateTimeZone('UTC'));
        return $date !== FALSE ? $date->format('Y-m-d H:i:s') : NULL;
    }

    private function haversine($lat1, $lng1, $lat2, $lng2)
    {
        $r = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1); $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
