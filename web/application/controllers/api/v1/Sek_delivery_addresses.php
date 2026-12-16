<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Per-user delivery address history (separate from map favourite points). */
class Sek_delivery_addresses extends Sek_api_base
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
            $this->create();
            return;
        }
        $rows = $this->db->where('user_id', (int) $this->api_auth->user_id())
            ->order_by('used_at', 'DESC')
            ->order_by('address_id', 'DESC')
            ->limit(20)
            ->get('sek_delivery_address')
            ->result_array();
        $data = array();
        foreach ($rows as $row) {
            $data[] = $this->payload($row);
        }
        $this->api_response->ok(array('data' => $data));
    }

    public function delete($address_id = 0)
    {
        if (!$this->require_method('DELETE') || !$this->require_auth()) {
            return;
        }
        $row = $this->db->where('address_id', (int) $address_id)
            ->where('user_id', (int) $this->api_auth->user_id())
            ->limit(1)
            ->get('sek_delivery_address')->row_array();
        if (!is_array($row)) {
            $this->api_response->error('not_found', 'Alamat tidak ditemukan.', 404);
            return;
        }
        $this->db->where('address_id', (int) $address_id)
            ->where('user_id', (int) $this->api_auth->user_id())
            ->delete('sek_delivery_address');
        $this->api_response->ok(array('status' => 'deleted'));
    }

    private function create()
    {
        $body = $this->body();
        if ($body === NULL) {
            return;
        }
        $address = trim((string) ($body['address'] ?? ''));
        $lat = $body['lat'] ?? NULL;
        $lng = $body['lng'] ?? NULL;
        if ($address === '' || mb_strlen($address) > 255) {
            $this->api_response->error('validation_error', 'Alamat wajib diisi (maks 255).', 422);
            return;
        }
        if (!$this->valid_lat($lat) || !$this->valid_lng($lng)) {
            $this->api_response->error('validation_error', 'lat/lng tidak valid.', 422);
            return;
        }
        $label = trim((string) ($body['label'] ?? ''));
        if (mb_strlen($label) > 120) {
            $label = mb_substr($label, 0, 120);
        }
        $user_id = (int) $this->api_auth->user_id();
        $now = gmdate('Y-m-d H:i:s');
        $existing = NULL;
        $rows = $this->db->where('user_id', $user_id)
            ->order_by('address_id', 'DESC')->limit(20)
            ->get('sek_delivery_address')->result_array();
        foreach ($rows as $row) {
            $same_address = strtolower(trim((string) $row['address'])) === strtolower($address);
            $near = abs((float) $row['lat'] - (float) $lat) < 0.00025
                && abs((float) $row['lng'] - (float) $lng) < 0.00025;
            if ($same_address || $near) {
                $existing = $row;
                break;
            }
        }
        if (is_array($existing)) {
            $this->db->where('address_id', (int) $existing['address_id'])
                ->where('user_id', $user_id)
                ->update('sek_delivery_address', array(
                    'label' => $label !== '' ? $label : ($existing['label'] !== NULL ? $existing['label'] : NULL),
                    'address' => $address,
                    'lat' => (float) $lat,
                    'lng' => (float) $lng,
                    'used_at' => $now,
                ));
            $address_id = (int) $existing['address_id'];
        } else {
            $this->db->insert('sek_delivery_address', array(
                'user_id' => $user_id,
                'label' => $label !== '' ? $label : NULL,
                'address' => $address,
                'lat' => (float) $lat,
                'lng' => (float) $lng,
                'used_at' => $now,
                'created_at' => $now,
            ));
            $address_id = (int) $this->db->insert_id();
            // Keep the 20 most recently used addresses per user.
            $old = $this->db->select('address_id')
                ->where('user_id', $user_id)
                ->order_by('used_at', 'DESC')
                ->order_by('address_id', 'DESC')
                ->limit(100, 20)
                ->get('sek_delivery_address')->result_array();
            if ($old) {
                $this->db->where_in('address_id', array_map(function ($r) {
                    return (int) $r['address_id'];
                }, $old))->delete('sek_delivery_address');
            }
        }
        $row = $this->db->where('address_id', $address_id)
            ->where('user_id', $user_id)->limit(1)
            ->get('sek_delivery_address')->row_array();
        $this->api_response->json(array('address' => $this->payload($row)), 201);
    }

    private function payload($row)
    {
        if (!is_array($row)) {
            return NULL;
        }
        return array(
            'address_id' => (int) $row['address_id'],
            'label' => $row['label'] !== NULL ? (string) $row['label'] : NULL,
            'address' => (string) $row['address'],
            'lat' => (float) $row['lat'],
            'lng' => (float) $row['lng'],
            'used_at' => $this->utc($row['used_at']),
        );
    }
}
