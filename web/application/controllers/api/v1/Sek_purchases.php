<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Suppliers, purchase orders, stock receiving, and COGS cost updates. */
class Sek_purchases extends Sek_api_base
{
    /** GET/POST /accounts/{id}/suppliers */
    public function suppliers($account_id = 0)
    {
        if (!$this->require_auth()) return;
        $account = $this->manager_account((int) $account_id);
        if ($account === NULL) return;
        $method = strtoupper((string) $this->input->method(TRUE));
        if ($method === 'GET') {
            $rows = $this->db->where('account_id', (int) $account_id)
                ->order_by('name', 'ASC')->get('sek_supplier')->result_array();
            $data = array();
            foreach ($rows as $row) {
                $data[] = $this->supplier_payload($row);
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
        $name = trim((string) ($body['name'] ?? ''));
        if (mb_strlen($name) < 1 || mb_strlen($name) > 150) {
            $this->api_response->error('validation_error', 'Nama supplier wajib diisi.', 422);
            return;
        }
        $phone = trim((string) ($body['phone'] ?? ''));
        $notes = trim((string) ($body['notes'] ?? ''));
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_supplier', array(
            'account_id' => (int) $account_id,
            'name' => $name,
            'phone' => $phone !== '' ? mb_substr($phone, 0, 40) : NULL,
            'notes' => $notes !== '' ? mb_substr($notes, 0, 300) : NULL,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        $id = (int) $this->db->insert_id();
        $row = $this->db->where('supplier_id', $id)->get('sek_supplier')->row_array();
        $this->api_response->json(array('supplier' => $this->supplier_payload($row)), 201);
    }

    /** DELETE /accounts/{id}/suppliers/{supplier_id} */
    public function supplier($account_id = 0, $supplier_id = 0)
    {
        if (!$this->require_method('DELETE') || !$this->require_auth()) return;
        $account = $this->manager_account((int) $account_id);
        if ($account === NULL) return;
        $this->db->where('supplier_id', (int) $supplier_id)
            ->where('account_id', (int) $account_id)->delete('sek_supplier');
        $this->api_response->ok(array('deleted' => $this->db->affected_rows() > 0));
    }

    /** GET/POST /accounts/{id}/purchases */
    public function purchases($account_id = 0)
    {
        if (!$this->require_auth()) return;
        $account = $this->manager_account((int) $account_id);
        if ($account === NULL) return;
        $method = strtoupper((string) $this->input->method(TRUE));
        if ($method === 'GET') {
            $rows = $this->db->select('p.*, s.name AS supplier_name')
                ->from('sek_purchase p')
                ->join('sek_supplier s', 's.supplier_id = p.supplier_id', 'left')
                ->where('p.account_id', (int) $account_id)
                ->order_by('p.purchase_id', 'DESC')->limit(100)
                ->get()->result_array();
            $data = array();
            foreach ($rows as $row) {
                $data[] = $this->purchase_payload($row);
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
        $supplier_id = isset($body['supplier_id']) && (int) $body['supplier_id'] > 0
            ? (int) $body['supplier_id'] : NULL;
        if ($supplier_id !== NULL) {
            $supplier = $this->db->where('supplier_id', $supplier_id)
                ->where('account_id', (int) $account_id)->limit(1)->get('sek_supplier')->row_array();
            if (!is_array($supplier)) {
                $this->api_response->error('validation_error', 'Supplier tidak valid.', 422);
                return;
            }
        }
        $raw_items = isset($body['items']) && is_array($body['items']) ? $body['items'] : array();
        if (!$raw_items || count($raw_items) > 50) {
            $this->api_response->error('validation_error', 'Item pembelian wajib (1–50).', 422);
            return;
        }
        $items = array();
        $total = 0.0;
        foreach ($raw_items as $index => $raw) {
            $service_id = isset($raw['service_id']) && (int) $raw['service_id'] > 0
                ? (int) $raw['service_id'] : NULL;
            $service = NULL;
            if ($service_id !== NULL) {
                $service = $this->db->where('service_id', $service_id)
                    ->where('account_id', (int) $account_id)->limit(1)->get('sek_service')->row_array();
                if (!is_array($service)) {
                    $this->api_response->error('validation_error', 'Produk ke-' . ($index + 1) . ' tidak valid.', 422);
                    return;
                }
            }
            $name = trim((string) ($raw['name'] ?? ''));
            if ($name === '' && is_array($service)) $name = (string) $service['name'];
            if ($name === '') {
                $this->api_response->error('validation_error', 'Nama item wajib diisi.', 422);
                return;
            }
            $quantity = isset($raw['quantity']) && is_numeric($raw['quantity']) ? (float) $raw['quantity'] : 0;
            $unit_cost = isset($raw['unit_cost']) && is_numeric($raw['unit_cost']) ? (float) $raw['unit_cost'] : -1;
            if ($quantity <= 0 || $quantity > 100000 || $unit_cost < 0) {
                $this->api_response->error('validation_error', 'Jumlah/harga item tidak valid.', 422);
                return;
            }
            $subtotal = round($quantity * $unit_cost, 2);
            $items[] = array(
                'service_id' => $service_id,
                'name' => mb_substr($name, 0, 150),
                'quantity' => $quantity,
                'unit_cost' => round($unit_cost, 2),
                'subtotal' => $subtotal,
            );
            $total += $subtotal;
        }
        $now = gmdate('Y-m-d H:i:s');
        $code = 'PO-' . gmdate('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $note = trim((string) ($body['note'] ?? ''));
        $this->db->trans_start();
        $this->db->insert('sek_purchase', array(
            'account_id' => (int) $account_id,
            'supplier_id' => $supplier_id,
            'code' => $code,
            'status' => 'draft',
            'total' => round($total, 2),
            'note' => $note !== '' ? mb_substr($note, 0, 300) : NULL,
            'created_by_user_id' => (int) $this->api_auth->user_id(),
            'created_at' => $now,
        ));
        $purchase_id = (int) $this->db->insert_id();
        foreach ($items as $item) {
            $this->db->insert('sek_purchase_item', array(
                'purchase_id' => $purchase_id,
                'service_id' => $item['service_id'],
                'name' => $item['name'],
                'quantity' => $item['quantity'],
                'unit_cost' => $item['unit_cost'],
                'subtotal' => $item['subtotal'],
            ));
        }
        $this->db->trans_complete();
        if (!$this->db->trans_status()) {
            $this->api_response->error('server_error', 'Purchase order gagal dibuat.', 500);
            return;
        }
        $purchase = $this->db->where('purchase_id', $purchase_id)->get('sek_purchase')->row_array();
        $this->api_response->json(array('purchase' => $this->purchase_payload($purchase, TRUE)), 201);
    }

    /** GET/DELETE /purchases/{id} */
    public function show($purchase_id = 0)
    {
        if (!$this->require_auth()) return;
        $purchase = $this->owned_purchase((int) $purchase_id);
        if ($purchase === NULL) return;
        $method = strtoupper((string) $this->input->method(TRUE));
        if ($method === 'DELETE') {
            if ((string) $purchase['status'] !== 'draft') {
                $this->api_response->error('unprocessable', 'Hanya PO draft yang dapat dihapus.', 422);
                return;
            }
            $this->db->where('purchase_id', (int) $purchase_id)->delete('sek_purchase_item');
            $this->db->where('purchase_id', (int) $purchase_id)->delete('sek_purchase');
            $this->api_response->ok(array('deleted' => TRUE));
            return;
        }
        if ($method !== 'GET') {
            $this->api_response->error('method_not_allowed', 'Metode tidak didukung.', 405);
            return;
        }
        $items = $this->db->where('purchase_id', (int) $purchase_id)
            ->order_by('item_id', 'ASC')->get('sek_purchase_item')->result_array();
        $payload = $this->purchase_payload($purchase, TRUE);
        $this->api_response->ok(array('purchase' => $payload, 'items' => $this->item_payloads($items)));
    }

    /** POST /purchases/{id}/receive — mark received, add stock, record expense & COGS. */
    public function receive($purchase_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $purchase = $this->owned_purchase((int) $purchase_id);
        if ($purchase === NULL) return;
        if ((string) $purchase['status'] !== 'draft') {
            $this->api_response->error('unprocessable', 'PO sudah diproses.', 422);
            return;
        }
        $items = $this->db->where('purchase_id', (int) $purchase_id)
            ->get('sek_purchase_item')->result_array();
        $now = gmdate('Y-m-d H:i:s');
        $this->db->trans_start();
        foreach ($items as $item) {
            $service_id = $item['service_id'] !== NULL ? (int) $item['service_id'] : 0;
            if ($service_id <= 0) continue;
            $service = $this->db->where('service_id', $service_id)
                ->where('account_id', (int) $purchase['account_id'])->limit(1)->get('sek_service')->row_array();
            if (!is_array($service)) continue;
            $qty = (float) $item['quantity'];
            $new_stock = (float) ($service['stock_quantity'] ?? 0) + $qty;
            $this->db->where('service_id', $service_id)->update('sek_service', array(
                'stock_quantity' => $new_stock,
                'cost_price' => round((float) $item['unit_cost'], 2),
            ));
            $this->db->insert('sek_stock_movement', array(
                'account_id' => (int) $purchase['account_id'],
                'service_id' => $service_id,
                'delta' => $qty,
                'type' => 'purchase',
                'note' => 'Pembelian ' . (string) $purchase['code'],
                'actor_user_id' => (int) $this->api_auth->user_id(),
                'created_at' => $now,
            ));
        }
        if ((float) $purchase['total'] > 0) {
            $this->db->insert('sek_business_expense', array(
                'account_id' => (int) $purchase['account_id'],
                'expense_date' => gmdate('Y-m-d'),
                'category' => 'purchase',
                'amount' => round((float) $purchase['total'], 2),
                'note' => 'Pembelian ' . (string) $purchase['code'],
                'created_by' => (int) $this->api_auth->user_id(),
                'created_at' => $now,
            ));
        }
        $this->db->where('purchase_id', (int) $purchase_id)->update('sek_purchase', array(
            'status' => 'received',
            'received_at' => $now,
        ));
        $this->db->trans_complete();
        if (!$this->db->trans_status()) {
            $this->api_response->error('server_error', 'PO gagal diterima.', 500);
            return;
        }
        $fresh = $this->db->where('purchase_id', (int) $purchase_id)->get('sek_purchase')->row_array();
        $this->api_response->ok(array('purchase' => $this->purchase_payload($fresh, TRUE)));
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

    private function owned_purchase($purchase_id)
    {
        $row = $this->db->where('purchase_id', $purchase_id)->limit(1)->get('sek_purchase')->row_array();
        if (!is_array($row)) {
            $this->api_response->error('not_found', 'Purchase order tidak ditemukan.', 404);
            return NULL;
        }
        if ($this->manager_account((int) $row['account_id']) === NULL) return NULL;
        return $row;
    }

    private function supplier_payload($row)
    {
        return array(
            'supplier_id' => (int) $row['supplier_id'],
            'name' => (string) $row['name'],
            'phone' => isset($row['phone']) ? $row['phone'] : NULL,
            'notes' => isset($row['notes']) ? $row['notes'] : NULL,
        );
    }

    private function purchase_payload($row, $with_items = FALSE)
    {
        $payload = array(
            'purchase_id' => (int) $row['purchase_id'],
            'code' => (string) $row['code'],
            'status' => (string) $row['status'],
            'supplier_id' => $row['supplier_id'] !== NULL ? (int) $row['supplier_id'] : NULL,
            'supplier_name' => isset($row['supplier_name']) ? $row['supplier_name'] : NULL,
            'total' => (float) $row['total'],
            'note' => isset($row['note']) ? $row['note'] : NULL,
            'created_at' => $this->utc($row['created_at']),
            'received_at' => isset($row['received_at']) && $row['received_at'] !== NULL
                ? $this->utc($row['received_at']) : NULL,
        );
        if ($with_items) {
            $items = $this->db->where('purchase_id', (int) $row['purchase_id'])
                ->order_by('item_id', 'ASC')->get('sek_purchase_item')->result_array();
            $payload['items'] = $this->item_payloads($items);
        }
        return $payload;
    }

    private function item_payloads($rows)
    {
        $data = array();
        foreach ($rows as $row) {
            $data[] = array(
                'item_id' => (int) $row['item_id'],
                'service_id' => $row['service_id'] !== NULL ? (int) $row['service_id'] : NULL,
                'name' => (string) $row['name'],
                'quantity' => (float) $row['quantity'],
                'unit_cost' => (float) $row['unit_cost'],
                'subtotal' => (float) $row['subtotal'],
            );
        }
        return $data;
    }
}
