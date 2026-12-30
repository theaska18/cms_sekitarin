<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Business invoice settings and per-order tax invoice documents. */
class Sek_invoices extends Sek_api_base
{
    public function settings($account_id = 0)
    {
        if (!$this->require_method(array('GET', 'PATCH')) || !$this->require_auth()) return;
        $account = $this->sek_account_model->find((int) $account_id);
        if (!is_array($account) || (string) $account['type_code'] === 'personal') {
            $this->api_response->error('not_found', 'Akun usaha tidak ditemukan.', 404);
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        $role = $this->sek_account_model->member_role((int) $account_id, $user_id);
        if ($role === NULL) {
            $this->api_response->error('forbidden', 'Anda tidak memiliki akses ke akun ini.', 403);
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) === 'PATCH') {
            if (!in_array($role, array('owner', 'manager'), TRUE)
                && !$this->sek_account_model->member_can((int) $account_id, $user_id, 'finance')) {
                $this->api_response->error('forbidden', 'Hanya pemilik/manajer atau staf keuangan yang dapat mengubah data faktur.', 403);
                return;
            }
            $body = $this->body();
            if ($body === NULL) return;
            $update = array('updated_at' => gmdate('Y-m-d H:i:s'));
            if (array_key_exists('invoice_prefix', $body)) {
                $prefix = strtoupper(preg_replace('/[^A-Za-z0-9\/\-]/', '', trim((string) $body['invoice_prefix'])));
                if ($prefix === '') $prefix = 'INV';
                $update['invoice_prefix'] = mb_substr($prefix, 0, 20);
            }
            if (array_key_exists('tax_id', $body)) {
                $tax_id = trim((string) $body['tax_id']);
                $update['tax_id'] = $tax_id === '' ? NULL : mb_substr($tax_id, 0, 40);
            }
            $this->db->where('account_id', (int) $account_id)->update('sek_account', $update);
            $account = $this->sek_account_model->find((int) $account_id);
        }
        $this->api_response->ok(array('settings' => $this->settings_payload($account)));
    }

    /** GET /orders/{id}/invoice — printable tax invoice data for one order. */
    public function order_invoice($order_id = 0)
    {
        if (!$this->require_method('GET') || !$this->require_auth()) return;
        $order = $this->sek_order_model->find_order((int) $order_id);
        if (!is_array($order)) {
            $this->api_response->error('not_found', 'Order tidak ditemukan.', 404);
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        $is_customer = (int) $order['customer_user_id'] === $user_id;
        $provider_id = (int) $order['provider_account_id'];
        $role = $this->sek_account_model->member_role($provider_id, $user_id);
        $is_provider = $role !== NULL && (in_array($role, array('owner', 'manager'), TRUE)
            || $this->sek_account_model->member_can($provider_id, $user_id, 'finance'));
        if (!$is_customer && !$is_provider) {
            $this->api_response->error('forbidden', 'Anda tidak dapat melihat faktur order ini.', 403);
            return;
        }
        $seller = $this->sek_account_model->find($provider_id);
        $buyer = NULL;
        if (!empty($order['customer_account_id'])) {
            $buyer = $this->sek_account_model->find((int) $order['customer_account_id']);
        }
        $order_account = $seller;
        $tax_percent = max(0.0, min(50.0, (float) ($order_account['tax_percent'] ?? 0)));
        $total = round((float) $order['total'], 2);
        $tax_amount = $tax_percent > 0 ? round($total * $tax_percent / (100 + $tax_percent), 2) : 0.0;
        $tax_base = round($total - $tax_amount, 2);
        $grouped = $this->sek_order_model->items_for(array((int) $order['order_id']));
        $items = array();
        foreach (isset($grouped[(int) $order['order_id']]) ? $grouped[(int) $order['order_id']] : array() as $item) {
            $items[] = array(
                'name' => (string) $item['name'],
                'quantity' => (int) $item['quantity'],
                'price' => round((float) $item['price'], 2),
                'original_price' => isset($item['original_price']) && $item['original_price'] !== NULL
                    ? round((float) $item['original_price'], 2) : round((float) $item['price'], 2),
                'subtotal' => round((float) $item['price'] * (int) $item['quantity'], 2),
                'options_text' => isset($item['options_text']) ? $item['options_text'] : NULL,
            );
        }
        $created = strtotime((string) $order['created_at'] . ' UTC');
        $prefix = isset($order_account['invoice_prefix']) && trim((string) $order_account['invoice_prefix']) !== ''
            ? strtoupper((string) $order_account['invoice_prefix']) : 'INV';
        $invoice_number = $prefix . '/' . gmdate('Ym', $created) . '/' . str_pad((string) $order['order_id'], 6, '0', STR_PAD_LEFT);
        $this->api_response->ok(array('invoice' => array(
            'invoice_number' => $invoice_number,
            'issued_at' => $this->utc($order['created_at']),
            'order_id' => (int) $order['order_id'],
            'order_code' => (string) $order['code'],
            'status' => (string) $order['status'],
            'payment_method' => (string) $order['payment_method'],
            'payment_status' => (string) $order['payment_status'],
            'currency' => (string) $order['currency'],
            'seller' => array(
                'display_name' => (string) ($seller['display_name'] ?? ''),
                'handle' => (string) ($seller['handle'] ?? ''),
                'address' => isset($seller['address']) ? $seller['address'] : NULL,
                'phone' => isset($seller['phone']) ? $seller['phone'] : NULL,
                'tax_id' => isset($seller['tax_id']) ? $seller['tax_id'] : NULL,
                'tax_percent' => $tax_percent,
            ),
            'buyer' => array(
                'display_name' => (string) ($buyer['display_name'] ?? ''),
                'handle' => (string) ($buyer['handle'] ?? ''),
                'email' => isset($order['customer_email']) ? (string) $order['customer_email'] : NULL,
            ),
            'items' => $items,
            'subtotal' => round((float) $order['subtotal'], 2),
            'discount_total' => round((float) ($order['discount_total'] ?? 0), 2),
            'loyalty_discount' => round((float) ($order['loyalty_discount'] ?? 0), 2),
            'voucher_code' => isset($order['voucher_code']) ? $order['voucher_code'] : NULL,
            'delivery_fee' => round((float) ($order['delivery_fee'] ?? 0), 2),
            'tax_percent' => $tax_percent,
            'tax_base' => $tax_base,
            'tax_amount' => $tax_amount,
            'total' => $total,
            'notes' => isset($order['notes']) ? $order['notes'] : NULL,
        )));
    }

    private function settings_payload($account)
    {
        return array(
            'account_id' => (int) $account['account_id'],
            'display_name' => (string) $account['display_name'],
            'handle' => (string) $account['handle'],
            'address' => isset($account['address']) ? $account['address'] : NULL,
            'phone' => isset($account['phone']) ? $account['phone'] : NULL,
            'invoice_prefix' => isset($account['invoice_prefix']) && trim((string) $account['invoice_prefix']) !== ''
                ? (string) $account['invoice_prefix'] : 'INV',
            'tax_id' => isset($account['tax_id']) ? $account['tax_id'] : NULL,
            'tax_percent' => max(0.0, (float) ($account['tax_percent'] ?? 0)),
        );
    }
}
