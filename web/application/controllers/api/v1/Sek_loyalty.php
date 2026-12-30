<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Customer loyalty/points configuration and balances per business account. */
class Sek_loyalty extends Sek_api_base
{
    public function index($account_id = 0)
    {
        if (!$this->require_method(array('GET', 'PATCH')) || !$this->require_auth()) {
            return;
        }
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
            $top = $this->db->select('l.user_id, l.points, u.display_name, u.email')
                ->from('sek_loyalty l')
                ->join('sek_user u', 'u.user_id = l.user_id', 'inner')
                ->where('l.account_id', (int) $account_id)
                ->order_by('l.points', 'DESC')->limit(50)
                ->get()->result_array();
            $members = array();
            foreach ($top as $row) {
                $members[] = array(
                    'user_id' => (int) $row['user_id'],
                    'display_name' => (string) $row['display_name'],
                    'email' => (string) $row['email'],
                    'points' => (int) $row['points'],
                );
            }
            $this->api_response->ok(array(
                'config' => array(
                    'loyalty_enabled' => (int) ($account['loyalty_enabled'] ?? 0) === 1,
                    'loyalty_points_per_100' => max(0, (int) ($account['loyalty_points_per_100'] ?? 1)),
                    'loyalty_cashback_percent' => round(max(0.0, (float) ($account['loyalty_cashback_percent'] ?? 0)), 2),
                ),
                'tiers' => $this->tiers(),
                'customers' => $members,
            ));
            return;
        }
        if (!in_array($role, array('owner', 'manager'), TRUE)) {
            $this->api_response->error('forbidden', 'Hanya pemilik atau manajer yang dapat mengatur loyalty.', 403);
            return;
        }
        $body = $this->body();
        if ($body === NULL) return;
        $update = array();
        if (array_key_exists('loyalty_enabled', $body)) {
            $update['loyalty_enabled'] = !empty($body['loyalty_enabled']) ? 1 : 0;
        }
        if (array_key_exists('loyalty_points_per_100', $body)) {
            $rate = (int) $body['loyalty_points_per_100'];
            if ($rate < 0 || $rate > 100) {
                $this->api_response->error('validation_error', 'Poin per 100 harus 0–100.', 422);
                return;
            }
            $update['loyalty_points_per_100'] = $rate;
        }
        if (array_key_exists('loyalty_cashback_percent', $body)) {
            $cashback = round((float) $body['loyalty_cashback_percent'], 2);
            if ($cashback < 0 || $cashback > 50) {
                $this->api_response->error('validation_error', 'Cashback harus 0–50%.', 422);
                return;
            }
            $update['loyalty_cashback_percent'] = $cashback;
        }
        if ($update) {
            $update['updated_at'] = gmdate('Y-m-d H:i:s');
            $this->db->where('account_id', (int) $account_id)->update('sek_account', $update);
        }
        $fresh = $this->sek_account_model->find((int) $account_id);
        $this->api_response->ok(array(
            'config' => array(
                'loyalty_enabled' => (int) ($fresh['loyalty_enabled'] ?? 0) === 1,
                'loyalty_points_per_100' => max(0, (int) ($fresh['loyalty_points_per_100'] ?? 1)),
                'loyalty_cashback_percent' => round(max(0.0, (float) ($fresh['loyalty_cashback_percent'] ?? 0)), 2),
            ),
            'tiers' => $this->tiers(),
        ));
    }

    /** GET/POST /accounts/{id}/loyalty/rewards — reward catalog. */
    public function rewards($account_id = 0)
    {
        if (!$this->require_method(array('GET', 'POST')) || !$this->require_auth()) return;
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
            $rows = $this->db->where('account_id', (int) $account_id)
                ->order_by('is_active', 'DESC')->order_by('reward_id', 'DESC')
                ->get('sek_loyalty_reward')->result_array();
            $data = array();
            foreach ($rows as $row) $data[] = $this->reward_payload($row);
            $this->api_response->ok(array('data' => $data));
            return;
        }
        if (!in_array($role, array('owner', 'manager'), TRUE)) {
            $this->api_response->error('forbidden', 'Hanya pemilik atau manajer yang dapat mengelola hadiah.', 403);
            return;
        }
        $body = $this->body();
        if ($body === NULL) return;
        $name = trim((string) ($body['name'] ?? ''));
        $cost = (int) ($body['points_cost'] ?? 0);
        if ($name === '' || mb_strlen($name) > 100 || $cost <= 0) {
            $this->api_response->error('validation_error', 'Nama hadiah dan poin wajib valid.', 422);
            return;
        }
        $stock = isset($body['stock']) && $body['stock'] !== '' && $body['stock'] !== NULL && (int) $body['stock'] >= 0
            ? (int) $body['stock'] : NULL;
        $now = gmdate('Y-m-d H:i:s');
        $row = array(
            'account_id' => (int) $account_id,
            'name' => mb_substr($name, 0, 100),
            'description' => isset($body['description']) && trim((string) $body['description']) !== ''
                ? mb_substr(trim((string) $body['description']), 0, 255) : NULL,
            'points_cost' => $cost,
            'stock' => $stock,
            'is_active' => array_key_exists('is_active', $body) ? (!empty($body['is_active']) ? 1 : 0) : 1,
            'created_at' => $now,
            'updated_at' => $now,
        );
        $this->db->insert('sek_loyalty_reward', $row);
        $row['reward_id'] = (int) $this->db->insert_id();
        $this->api_response->json(array('reward' => $this->reward_payload($row)), 201);
    }

    public function reward($account_id = 0, $reward_id = 0)
    {
        if (!$this->require_method(array('PATCH', 'DELETE')) || !$this->require_auth()) return;
        $role = $this->sek_account_model->member_role((int) $account_id, $this->api_auth->user_id());
        if (!in_array($role, array('owner', 'manager'), TRUE)) {
            $this->api_response->error('forbidden', 'Hanya pemilik atau manajer yang dapat mengelola hadiah.', 403);
            return;
        }
        $reward = $this->db->where('reward_id', (int) $reward_id)->where('account_id', (int) $account_id)
            ->limit(1)->get('sek_loyalty_reward')->row_array();
        if (!is_array($reward)) {
            $this->api_response->error('not_found', 'Hadiah tidak ditemukan.', 404);
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) === 'DELETE') {
            $this->db->where('reward_id', (int) $reward_id)->update('sek_loyalty_reward', array(
                'is_active' => 0,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ));
            $this->api_response->ok(array('status' => 'archived'));
            return;
        }
        $body = $this->body();
        if ($body === NULL) return;
        $update = array('updated_at' => gmdate('Y-m-d H:i:s'));
        if (array_key_exists('name', $body)) {
            $name = trim((string) $body['name']);
            if ($name === '' || mb_strlen($name) > 100) {
                $this->api_response->error('validation_error', 'Nama hadiah tidak valid.', 422);
                return;
            }
            $update['name'] = $name;
        }
        if (array_key_exists('description', $body)) {
            $desc = trim((string) $body['description']);
            $update['description'] = $desc === '' ? NULL : mb_substr($desc, 0, 255);
        }
        if (array_key_exists('points_cost', $body)) {
            $cost = (int) $body['points_cost'];
            if ($cost <= 0) {
                $this->api_response->error('validation_error', 'Poin hadiah harus > 0.', 422);
                return;
            }
            $update['points_cost'] = $cost;
        }
        if (array_key_exists('stock', $body)) {
            $update['stock'] = ($body['stock'] === NULL || $body['stock'] === '' || (int) $body['stock'] < 0)
                ? NULL : (int) $body['stock'];
        }
        if (array_key_exists('is_active', $body)) {
            $update['is_active'] = !empty($body['is_active']) ? 1 : 0;
        }
        $this->db->where('reward_id', (int) $reward_id)->update('sek_loyalty_reward', $update);
        $fresh = $this->db->where('reward_id', (int) $reward_id)->get('sek_loyalty_reward')->row_array();
        $this->api_response->ok(array('reward' => $this->reward_payload($fresh)));
    }

    /** GET /me/loyalty/rewards?account_id= — active rewards for customers. */
    public function my_rewards()
    {
        if (!$this->require_method('GET') || !$this->require_auth()) return;
        $account_id = (int) $this->input->get('account_id', TRUE);
        $rows = $this->db->where('account_id', $account_id)->where('is_active', 1)
            ->order_by('points_cost', 'ASC')->get('sek_loyalty_reward')->result_array();
        $data = array();
        foreach ($rows as $row) $data[] = $this->reward_payload($row);
        $user_id = (int) $this->api_auth->user_id();
        $redemptions = $this->db->where('account_id', $account_id)->where('user_id', $user_id)
            ->order_by('redemption_id', 'DESC')->limit(30)->get('sek_loyalty_redemption')->result_array();
        $mine = array();
        foreach ($redemptions as $row) $mine[] = $this->redemption_payload($row);
        $balance = $this->db->select('points')->where('account_id', $account_id)->where('user_id', $user_id)
            ->limit(1)->get('sek_loyalty')->row_array();
        $this->api_response->ok(array(
            'balance' => is_array($balance) ? max(0, (int) $balance['points']) : 0,
            'rewards' => $data,
            'redemptions' => $mine,
        ));
    }

    /** POST /me/loyalty/redeem — exchange points for a reward voucher code. */
    public function redeem()
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $body = $this->body();
        if ($body === NULL) return;
        $account_id = (int) ($body['account_id'] ?? 0);
        $reward_id = (int) ($body['reward_id'] ?? 0);
        $user_id = (int) $this->api_auth->user_id();
        $account = $this->sek_account_model->find($account_id);
        if (!is_array($account) || (string) $account['type_code'] === 'personal') {
            $this->api_response->error('not_found', 'Akun usaha tidak ditemukan.', 404);
            return;
        }
        $reward = $this->db->where('reward_id', $reward_id)->where('account_id', $account_id)
            ->where('is_active', 1)->limit(1)->get('sek_loyalty_reward')->row_array();
        if (!is_array($reward)) {
            $this->api_response->error('not_found', 'Hadiah tidak tersedia.', 404);
            return;
        }
        if ($reward['stock'] !== NULL && (int) $reward['stock'] <= 0) {
            $this->api_response->error('unprocessable', 'Stok hadiah habis.', 422);
            return;
        }
        $cost = (int) $reward['points_cost'];
        $balance_row = $this->db->select('points')->where('account_id', $account_id)->where('user_id', $user_id)
            ->limit(1)->get('sek_loyalty')->row_array();
        $balance = is_array($balance_row) ? max(0, (int) $balance_row['points']) : 0;
        if ($balance < $cost) {
            $this->api_response->error('unprocessable', 'Poin tidak cukup.', 422);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $code = 'RWD-' . strtoupper(bin2hex(random_bytes(3)));
        $this->db->trans_start();
        $this->db->set('points', 'points - ' . $cost, FALSE)->set('updated_at', $now)
            ->where('account_id', $account_id)->where('user_id', $user_id)->update('sek_loyalty');
        $this->db->insert('sek_loyalty_entry', array(
            'account_id' => $account_id,
            'user_id' => $user_id,
            'order_id' => NULL,
            'delta' => -$cost,
            'note' => 'Tukar hadiah: ' . (string) $reward['name'],
            'created_at' => $now,
        ));
        if ($reward['stock'] !== NULL) {
            $this->db->set('stock', 'stock - 1', FALSE)
                ->where('reward_id', $reward_id)->update('sek_loyalty_reward');
        }
        $this->db->insert('sek_loyalty_redemption', array(
            'reward_id' => $reward_id,
            'account_id' => $account_id,
            'user_id' => $user_id,
            'reward_name' => (string) $reward['name'],
            'points' => $cost,
            'code' => $code,
            'status' => 'active',
            'created_at' => $now,
        ));
        $redemption_id = (int) $this->db->insert_id();
        $this->db->trans_complete();
        if (!$this->db->trans_status()) {
            $this->api_response->error('server_error', 'Gagal menukar hadiah.', 500);
            return;
        }
        $row = $this->db->where('redemption_id', $redemption_id)->get('sek_loyalty_redemption')->row_array();
        $this->api_response->json(array(
            'redemption' => $this->redemption_payload($row),
            'balance' => $balance - $cost,
        ), 201);
    }

    /** GET /accounts/{id}/loyalty/redemptions — owner/manager sees redemptions. */
    public function redemptions($account_id = 0)
    {
        if (!$this->require_method('GET') || !$this->require_auth()) return;
        $role = $this->sek_account_model->member_role((int) $account_id, $this->api_auth->user_id());
        if (!in_array($role, array('owner', 'manager'), TRUE)) {
            $this->api_response->error('forbidden', 'Hanya pemilik atau manajer yang dapat melihat penukaran.', 403);
            return;
        }
        $rows = $this->db->select('r.*, u.display_name AS customer_name, u.email AS customer_email')
            ->from('sek_loyalty_redemption r')
            ->join('sek_user u', 'u.user_id = r.user_id', 'left')
            ->where('r.account_id', (int) $account_id)
            ->order_by('r.redemption_id', 'DESC')->limit(100)->get()->result_array();
        $data = array();
        foreach ($rows as $row) {
            $entry = $this->redemption_payload($row);
            $entry['customer_name'] = (string) ($row['customer_name'] ?? '');
            $entry['customer_email'] = (string) ($row['customer_email'] ?? '');
            $data[] = $entry;
        }
        $this->api_response->ok(array('data' => $data));
    }

    private function reward_payload($row)
    {
        return array(
            'reward_id' => (int) $row['reward_id'],
            'account_id' => (int) $row['account_id'],
            'name' => (string) $row['name'],
            'description' => $row['description'],
            'points_cost' => (int) $row['points_cost'],
            'stock' => $row['stock'] !== NULL ? (int) $row['stock'] : NULL,
            'is_active' => (int) $row['is_active'] === 1,
        );
    }

    private function redemption_payload($row)
    {
        return array(
            'redemption_id' => (int) $row['redemption_id'],
            'reward_id' => (int) $row['reward_id'],
            'account_id' => (int) $row['account_id'],
            'reward_name' => (string) $row['reward_name'],
            'points' => (int) $row['points'],
            'code' => (string) $row['code'],
            'status' => (string) $row['status'],
            'created_at' => $this->utc($row['created_at']),
            'used_at' => isset($row['used_at']) && $row['used_at'] !== NULL ? $this->utc($row['used_at']) : NULL,
        );
    }

    private function tiers()
    {
        return array(
            array('name' => 'Bronze', 'min_points' => 0, 'bonus_percent' => 0),
            array('name' => 'Silver', 'min_points' => 500, 'bonus_percent' => 2),
            array('name' => 'Gold', 'min_points' => 2000, 'bonus_percent' => 5),
        );
    }

    private function tier_for($points)
    {
        $tiers = $this->tiers();
        $current = $tiers[0];
        $next = NULL;
        foreach ($tiers as $tier) {
            if ($points >= $tier['min_points']) {
                $current = $tier;
            } elseif ($next === NULL) {
                $next = $tier;
            }
        }
        return array($current, $next);
    }

    /** GET /me/loyalty?account_id= — customer balance + history for an account. */
    public function mine()
    {
        if (!$this->require_method('GET') || !$this->require_auth()) {
            return;
        }
        $account_id = (int) $this->input->get('account_id', TRUE);
        $account = $this->sek_account_model->find($account_id);
        if (!is_array($account) || (string) $account['type_code'] === 'personal') {
            $this->api_response->error('not_found', 'Akun usaha tidak ditemukan.', 404);
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        $balance = $this->db->select('points')->where('account_id', $account_id)
            ->where('user_id', $user_id)->limit(1)->get('sek_loyalty')->row_array();
        $entries = $this->db->select('delta, note, order_id, created_at')
            ->where('account_id', $account_id)->where('user_id', $user_id)
            ->order_by('entry_id', 'DESC')->limit(50)->get('sek_loyalty_entry')->result_array();
        $history = array();
        foreach ($entries as $entry) {
            $history[] = array(
                'delta' => (int) $entry['delta'],
                'note' => $entry['note'],
                'order_id' => $entry['order_id'] !== NULL ? (int) $entry['order_id'] : NULL,
                'created_at' => $this->utc($entry['created_at']),
            );
        }
        $points = is_array($balance) ? max(0, (int) $balance['points']) : 0;
        list($tier, $next) = $this->tier_for($points);
        $this->api_response->ok(array(
            'enabled' => (int) ($account['loyalty_enabled'] ?? 0) === 1,
            'points_per_100' => max(0, (int) ($account['loyalty_points_per_100'] ?? 1)),
            'cashback_percent' => round(max(0.0, (float) ($account['loyalty_cashback_percent'] ?? 0)), 2),
            'balance' => $points,
            'tier' => $tier['name'],
            'tier_bonus_percent' => $tier['bonus_percent'],
            'next_tier' => $next !== NULL ? $next['name'] : NULL,
            'points_to_next' => $next !== NULL ? max(0, $next['min_points'] - $points) : 0,
            'history' => $history,
        ));
    }
}
