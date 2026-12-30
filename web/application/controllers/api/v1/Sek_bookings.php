<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Service booking/appointment: settings, slots, customer bookings. */
class Sek_bookings extends Sek_api_base
{
    public function settings($account_id = 0)
    {
        if (!$this->require_method(array('GET', 'PATCH')) || !$this->require_auth()) return;
        $account = $this->sek_account_model->find((int) $account_id);
        if (!is_array($account) || (string) $account['type_code'] === 'personal') {
            $this->api_response->error('not_found', 'Akun usaha tidak ditemukan.', 404);
            return;
        }
        $role = $this->sek_account_model->member_role((int) $account_id, $this->api_auth->user_id());
        if ($role === NULL) {
            $this->api_response->error('forbidden', 'Anda tidak memiliki akses ke akun ini.', 403);
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) === 'GET') {
            $this->api_response->ok(array('settings' => $this->settings_payload($account)));
            return;
        }
        if (!in_array($role, array('owner', 'manager'), TRUE)) {
            $this->api_response->error('forbidden', 'Hanya pemilik atau manajer yang dapat mengatur booking.', 403);
            return;
        }
        $body = $this->body();
        if ($body === NULL) return;
        $update = array('updated_at' => gmdate('Y-m-d H:i:s'));
        if (array_key_exists('booking_enabled', $body)) {
            $update['booking_enabled'] = !empty($body['booking_enabled']) ? 1 : 0;
        }
        if (array_key_exists('booking_slot_minutes', $body)) {
            $slot = (int) $body['booking_slot_minutes'];
            if (!in_array($slot, array(15, 20, 30, 45, 60, 90, 120), TRUE)) {
                $this->api_response->error('validation_error', 'Interval slot tidak valid.', 422);
                return;
            }
            $update['booking_slot_minutes'] = $slot;
        }
        foreach (array('booking_open_time' => 'open', 'booking_close_time' => 'close') as $key => $kind) {
            if (!array_key_exists($key, $body)) continue;
            $time = trim((string) $body[$key]);
            if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) {
                $this->api_response->error('validation_error', 'Format jam HH:MM diperlukan.', 422);
                return;
            }
            $update[$key] = $time;
        }
        $open = isset($update['booking_open_time']) ? $update['booking_open_time'] : (string) ($account['booking_open_time'] ?? '09:00');
        $close = isset($update['booking_close_time']) ? $update['booking_close_time'] : (string) ($account['booking_close_time'] ?? '17:00');
        if ($close <= $open) {
            $this->api_response->error('validation_error', 'Jam tutup harus setelah jam buka.', 422);
            return;
        }
        $this->db->where('account_id', (int) $account_id)->update('sek_account', $update);
        $fresh = $this->sek_account_model->find((int) $account_id);
        $this->api_response->ok(array('settings' => $this->settings_payload($fresh)));
    }

    public function slots($account_id = 0)
    {
        if (!$this->require_method('GET') || !$this->require_auth()) return;
        $account = $this->sek_account_model->find((int) $account_id);
        if (!is_array($account) || (string) $account['type_code'] === 'personal') {
            $this->api_response->error('not_found', 'Akun usaha tidak ditemukan.', 404);
            return;
        }
        $date = trim((string) $this->input->get('date', TRUE));
        if (!$this->valid_date($date)) {
            $this->api_response->error('validation_error', 'date harus YYYY-MM-DD.', 422);
            return;
        }
        $booked = array();
        $rows = $this->db->select('start_time')->where('account_id', (int) $account_id)
            ->where('booking_date', $date)->where_in('status', array('pending', 'confirmed'))
            ->get('sek_booking')->result_array();
        foreach ($rows as $row) $booked[(string) $row['start_time']] = TRUE;
        $this->api_response->ok(array(
            'date' => $date,
            'enabled' => (int) ($account['booking_enabled'] ?? 0) === 1,
            'slot_minutes' => (int) ($account['booking_slot_minutes'] ?? 30),
            'slots' => $this->slot_list($account, $date, $booked),
        ));
    }

    public function index($account_id = 0)
    {
        if (!$this->require_method(array('GET', 'POST')) || !$this->require_auth()) return;
        $account = $this->sek_account_model->find((int) $account_id);
        if (!is_array($account) || (string) $account['type_code'] === 'personal') {
            $this->api_response->error('not_found', 'Akun usaha tidak ditemukan.', 404);
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) === 'GET') {
            $role = $this->sek_account_model->member_role((int) $account_id, $this->api_auth->user_id());
            if ($role === NULL) {
                $this->api_response->error('forbidden', 'Anda tidak memiliki akses ke akun ini.', 403);
                return;
            }
            $rows = $this->db->select('b.*, s.name AS service_name, u.display_name AS customer_display')
                ->from('sek_booking b')
                ->join('sek_service s', 's.service_id = b.service_id', 'left')
                ->join('sek_user u', 'u.user_id = b.user_id', 'left')
                ->where('b.account_id', (int) $account_id)
                ->order_by('b.booking_date', 'DESC')->order_by('b.start_time', 'DESC')->limit(100)
                ->get()->result_array();
            $data = array();
            foreach ($rows as $row) $data[] = $this->payload($row, $account);
            $this->api_response->ok(array('data' => $data));
            return;
        }
        if ((int) ($account['booking_enabled'] ?? 0) !== 1) {
            $this->api_response->error('unprocessable', 'Usaha ini belum membuka booking.', 422);
            return;
        }
        $body = $this->body();
        if ($body === NULL) return;
        $date = trim((string) ($body['booking_date'] ?? ''));
        $time = trim((string) ($body['start_time'] ?? ''));
        if (!$this->valid_date($date) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) {
            $this->api_response->error('validation_error', 'Tanggal atau jam tidak valid.', 422);
            return;
        }
        $today = gmdate('Y-m-d');
        if ($date < $today) {
            $this->api_response->error('unprocessable', 'Tidak dapat booking di tanggal lampau.', 422);
            return;
        }
        if ($date > gmdate('Y-m-d', time() + 60 * 86400)) {
            $this->api_response->error('unprocessable', 'Booking maksimal 60 hari ke depan.', 422);
            return;
        }
        $booked = array();
        foreach ($this->db->select('start_time')->where('account_id', (int) $account_id)
            ->where('booking_date', $date)->where_in('status', array('pending', 'confirmed'))
            ->get('sek_booking')->result_array() as $row) {
            $booked[(string) $row['start_time']] = TRUE;
        }
        $slots = $this->slot_list($account, $date, $booked);
        $chosen = NULL;
        foreach ($slots as $slot) {
            if ($slot['time'] === $time && $slot['available']) { $chosen = $slot; break; }
        }
        if ($chosen === NULL) {
            $this->api_response->error('unprocessable', 'Slot waktu tidak tersedia.', 422);
            return;
        }
        $service_id = isset($body['service_id']) && (int) $body['service_id'] > 0 ? (int) $body['service_id'] : NULL;
        if ($service_id !== NULL) {
            $service = $this->sek_order_model->find_service($service_id);
            if (!is_array($service) || (int) $service['account_id'] !== (int) $account_id) {
                $this->api_response->error('validation_error', 'Layanan tidak valid.', 422);
                return;
            }
        }
        $user = $this->api_auth->user();
        $name = isset($body['customer_name']) ? trim((string) $body['customer_name']) : '';
        if ($name === '') $name = (string) ($user['display_name'] ?? 'Pelanggan');
        $name = mb_substr($name, 0, 120);
        $phone = isset($body['customer_phone']) ? mb_substr(trim((string) $body['customer_phone']), 0, 32) : NULL;
        $notes = isset($body['notes']) ? mb_substr(trim((string) $body['notes']), 0, 500) : NULL;
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_booking', array(
            'account_id' => (int) $account_id,
            'service_id' => $service_id,
            'user_id' => (int) $this->api_auth->user_id(),
            'customer_name' => $name,
            'customer_phone' => $phone !== '' ? $phone : NULL,
            'booking_date' => $date,
            'start_time' => $time,
            'end_time' => $chosen['end_time'],
            'notes' => $notes !== '' ? $notes : NULL,
            'status' => 'pending',
            'created_at' => $now,
            'updated_at' => $now,
        ));
        $booking_id = (int) $this->db->insert_id();
        $row = $this->db->select('b.*, s.name AS service_name, u.display_name AS customer_display')
            ->from('sek_booking b')
            ->join('sek_service s', 's.service_id = b.service_id', 'left')
            ->join('sek_user u', 'u.user_id = b.user_id', 'left')
            ->where('b.booking_id', $booking_id)->get()->row_array();
        $this->load->library('sek_notifier');
        $this->sek_notifier->notify_users(
            array((int) $account['user_id']),
            'booking_new',
            'Booking baru',
            $name . ' · ' . $date . ' ' . $time . ' (' . (string) ($row['service_name'] ?? 'Tanpa layanan') . ')',
            array('booking_id' => $booking_id, 'account_id' => (int) $account_id)
        );
        $this->api_response->json(array('booking' => $this->payload($row, $account)), 201);
    }

    public function mine()
    {
        if (!$this->require_method('GET') || !$this->require_auth()) return;
        $rows = $this->db->select('b.*, s.name AS service_name, a.display_name AS account_name, a.handle AS account_handle, a.type_code AS account_type')
            ->from('sek_booking b')
            ->join('sek_account a', 'a.account_id = b.account_id', 'inner')
            ->join('sek_service s', 's.service_id = b.service_id', 'left')
            ->where('b.user_id', (int) $this->api_auth->user_id())
            ->order_by('b.booking_date', 'DESC')->order_by('b.start_time', 'DESC')->limit(100)
            ->get()->result_array();
        $data = array();
        foreach ($rows as $row) $data[] = $this->payload($row, NULL);
        $this->api_response->ok(array('data' => $data));
    }

    public function show($booking_id = 0)
    {
        if (!$this->require_method(array('PATCH', 'DELETE')) || !$this->require_auth()) return;
        $row = $this->db->select('b.*, s.name AS service_name')->from('sek_booking b')
            ->join('sek_service s', 's.service_id = b.service_id', 'left')
            ->where('b.booking_id', (int) $booking_id)->limit(1)->get()->row_array();
        if (!is_array($row)) {
            $this->api_response->error('not_found', 'Booking tidak ditemukan.', 404);
            return;
        }
        $account = $this->sek_account_model->find((int) $row['account_id']);
        $role = $this->sek_account_model->member_role((int) $row['account_id'], $this->api_auth->user_id());
        $is_provider = in_array($role, array('owner', 'manager', 'staff'), TRUE);
        $is_customer = (int) $row['user_id'] === (int) $this->api_auth->user_id();
        if (!$is_provider && !$is_customer) {
            $this->api_response->error('not_found', 'Booking tidak ditemukan.', 404);
            return;
        }
        $body = $this->body();
        if ($body === NULL) $body = array();
        $action = strtolower(trim((string) ($body['action'] ?? ($this->input->get('action', TRUE) ?: ''))));
        if (strtoupper((string) $this->input->method(TRUE)) === 'DELETE' || $action === 'cancel') {
            if (!in_array((string) $row['status'], array('pending', 'confirmed'), TRUE)) {
                $this->api_response->error('unprocessable', 'Booking tidak dapat dibatalkan.', 422);
                return;
            }
            $action = 'cancelled';
        } elseif ($is_customer) {
            $this->api_response->error('forbidden', 'Hanya usaha yang dapat mengubah status booking.', 403);
            return;
        }
        $allowed = array('confirmed', 'declined', 'completed', 'cancelled');
        if (!in_array($action, $allowed, TRUE)) {
            $this->api_response->error('validation_error', 'Status tidak valid.', 422);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->where('booking_id', (int) $booking_id)->update('sek_booking', array(
            'status' => $action,
            'updated_at' => $now,
        ));
        $fresh = $this->db->select('b.*, s.name AS service_name')->from('sek_booking b')
            ->join('sek_service s', 's.service_id = b.service_id', 'left')
            ->where('b.booking_id', (int) $booking_id)->get()->row_array();
        $this->load->library('sek_notifier');
        if ($action !== 'cancelled' || !$is_customer) {
            $this->sek_notifier->notify_users(
                array((int) $row['user_id']),
                'booking_status',
                'Status booking',
                'Booking ' . (string) $row['booking_date'] . ' ' . (string) $row['start_time'] . ': ' . $action,
                array('booking_id' => (int) $booking_id, 'account_id' => (int) $row['account_id'])
            );
        }
        $this->api_response->ok(array('booking' => $this->payload($fresh, $account)));
    }

    private function settings_payload($account)
    {
        return array(
            'booking_enabled' => (int) ($account['booking_enabled'] ?? 0) === 1,
            'booking_slot_minutes' => (int) ($account['booking_slot_minutes'] ?? 30),
            'booking_open_time' => (string) ($account['booking_open_time'] ?? '09:00'),
            'booking_close_time' => (string) ($account['booking_close_time'] ?? '17:00'),
        );
    }

    private function slot_list($account, $date, $booked)
    {
        $step = max(15, min(240, (int) ($account['booking_slot_minutes'] ?? 30)));
        $open = $this->minutes((string) ($account['booking_open_time'] ?? '09:00'), 540);
        $close = $this->minutes((string) ($account['booking_close_time'] ?? '17:00'), 1020);
        $out = array();
        $now = time();
        $today = gmdate('Y-m-d');
        for ($t = $open; $t + $step <= $close; $t += $step) {
            $time = sprintf('%02d:%02d', intdiv($t, 60), $t % 60);
            $end = sprintf('%02d:%02d', intdiv($t + $step, 60), ($t + $step) % 60);
            $past = FALSE;
            if ($date < $today) $past = TRUE;
            if ($date === $today) {
                $parts = explode(':', $time);
                $slotTs = gmmktime((int) $parts[0], (int) $parts[1], 0, (int) gmdate('m'), (int) gmdate('d'), (int) gmdate('Y'));
                if ($slotTs <= $now) $past = TRUE;
            }
            $out[] = array(
                'time' => $time,
                'end_time' => $end,
                'available' => !$past && !isset($booked[$time]),
            );
        }
        return $out;
    }

    private function minutes($time, $fallback)
    {
        $parts = explode(':', $time);
        if (count($parts) !== 2) return $fallback;
        return ((int) $parts[0]) * 60 + ((int) $parts[1]);
    }

    private function valid_date($date)
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date)) return FALSE;
        $dt = DateTime::createFromFormat('Y-m-d', (string) $date);
        return $dt !== FALSE && $dt->format('Y-m-d') === $date;
    }

    private function payload($row, $account)
    {
        return array(
            'booking_id' => (int) $row['booking_id'],
            'account_id' => (int) $row['account_id'],
            'account_name' => isset($row['account_name']) ? $row['account_name'] : (is_array($account) ? (string) $account['display_name'] : NULL),
            'account_handle' => isset($row['account_handle']) ? $row['account_handle'] : (is_array($account) ? (string) $account['handle'] : NULL),
            'service_id' => $row['service_id'] !== NULL ? (int) $row['service_id'] : NULL,
            'service_name' => isset($row['service_name']) ? $row['service_name'] : NULL,
            'user_id' => (int) $row['user_id'],
            'customer_name' => (string) $row['customer_name'],
            'customer_phone' => $row['customer_phone'],
            'booking_date' => (string) $row['booking_date'],
            'start_time' => (string) $row['start_time'],
            'end_time' => (string) $row['end_time'],
            'notes' => $row['notes'],
            'status' => (string) $row['status'],
            'created_at' => $this->utc($row['created_at']),
            'updated_at' => $this->utc($row['updated_at']),
        );
    }
}
