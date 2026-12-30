<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Broadcast channels for business accounts. */
class Sek_channels extends Sek_api_base
{
    public function index()
    {
        if (!$this->require_method(array('GET', 'POST')) || !$this->require_auth()) return;
        $user_id = (int) $this->api_auth->user_id();
        if (strtoupper((string) $this->input->method(TRUE)) === 'GET') {
            $q = trim((string) $this->input->get('q', TRUE));
            $this->db->select('c.*, a.display_name AS account_name, a.handle AS account_handle, a.type_code AS account_type, a.avatar_media_id AS account_avatar')
                ->from('sek_channel c')
                ->join('sek_account a', 'a.account_id = c.account_id', 'inner')
                ->where('c.is_active', 1)->where('a.status', 'active');
            if ($q !== '') {
                $this->db->group_start()->like('c.name', $q)->or_like('c.description', $q)
                    ->or_like('a.display_name', $q)->group_end();
            }
            $rows = $this->db->order_by('c.channel_id', 'DESC')->limit(100)->get()->result_array();
            $data = array();
            foreach ($rows as $row) $data[] = $this->channel_payload($row, $user_id);
            $this->api_response->ok(array('data' => $data));
            return;
        }
        $body = $this->body();
        if ($body === NULL) return;
        $account_id = (int) ($body['account_id'] ?? 0);
        $account = $this->sek_account_model->find($account_id);
        if (!is_array($account) || (string) $account['type_code'] === 'personal') {
            $this->api_response->error('not_found', 'Akun usaha tidak ditemukan.', 404);
            return;
        }
        if (!in_array($this->sek_account_model->member_role($account_id, $user_id), array('owner', 'manager'), TRUE)) {
            $this->api_response->error('forbidden', 'Hanya pemilik atau manajer yang dapat membuat saluran.', 403);
            return;
        }
        $name = trim((string) ($body['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 100) {
            $this->api_response->error('validation_error', 'Nama saluran wajib (maks 100 karakter).', 422);
            return;
        }
        $desc = isset($body['description']) ? mb_substr(trim((string) $body['description']), 0, 255) : NULL;
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_channel', array(
            'account_id' => $account_id,
            'name' => $name,
            'description' => $desc !== '' ? $desc : NULL,
            'created_by' => $user_id,
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        $id = (int) $this->db->insert_id();
        $this->db->insert('sek_channel_follower', array(
            'channel_id' => $id,
            'user_id' => $user_id,
            'created_at' => $now,
        ));
        $row = $this->db->select('c.*, a.display_name AS account_name, a.handle AS account_handle, a.type_code AS account_type, a.avatar_media_id AS account_avatar')
            ->from('sek_channel c')->join('sek_account a', 'a.account_id = c.account_id', 'inner')
            ->where('c.channel_id', $id)->get()->row_array();
        $this->api_response->json(array('channel' => $this->channel_payload($row, $user_id)), 201);
    }

    public function show($channel_id = 0)
    {
        if (!$this->require_method(array('GET', 'PATCH', 'DELETE')) || !$this->require_auth()) return;
        $channel = $this->find_channel((int) $channel_id);
        if ($channel === NULL) return;
        $user_id = (int) $this->api_auth->user_id();
        if (strtoupper((string) $this->input->method(TRUE)) === 'GET') {
            $this->api_response->ok(array('channel' => $this->channel_payload($channel, $user_id)));
            return;
        }
        if (!$this->can_manage($channel, $user_id)) {
            $this->api_response->error('forbidden', 'Hanya pengelola usaha yang dapat mengubah saluran.', 403);
            return;
        }
        if (strtoupper((string) $this->input->method(TRUE)) === 'DELETE') {
            $this->db->where('channel_id', (int) $channel_id)->update('sek_channel', array('is_active' => 0, 'updated_at' => gmdate('Y-m-d H:i:s')));
            $this->api_response->ok(array('status' => 'deleted'));
            return;
        }
        $body = $this->body();
        if ($body === NULL) return;
        $update = array('updated_at' => gmdate('Y-m-d H:i:s'));
        if (array_key_exists('name', $body)) {
            $name = trim((string) $body['name']);
            if ($name === '' || mb_strlen($name) > 100) {
                $this->api_response->error('validation_error', 'Nama saluran tidak valid.', 422);
                return;
            }
            $update['name'] = $name;
        }
        if (array_key_exists('description', $body)) {
            $desc = trim((string) $body['description']);
            $update['description'] = $desc === '' ? NULL : mb_substr($desc, 0, 255);
        }
        $this->db->where('channel_id', (int) $channel_id)->update('sek_channel', $update);
        $fresh = $this->find_channel((int) $channel_id);
        $this->api_response->ok(array('channel' => $this->channel_payload($fresh, $user_id)));
    }

    public function follow($channel_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $channel = $this->find_channel((int) $channel_id);
        if ($channel === NULL) return;
        $user_id = (int) $this->api_auth->user_id();
        $exists = $this->db->where('channel_id', (int) $channel_id)->where('user_id', $user_id)
            ->count_all_results('sek_channel_follower') > 0;
        if ($exists) {
            $this->db->where('channel_id', (int) $channel_id)->where('user_id', $user_id)
                ->delete('sek_channel_follower');
        } else {
            $this->db->insert('sek_channel_follower', array(
                'channel_id' => (int) $channel_id,
                'user_id' => $user_id,
                'created_at' => gmdate('Y-m-d H:i:s'),
            ));
        }
        $count = $this->db->where('channel_id', (int) $channel_id)->count_all_results('sek_channel_follower');
        $this->api_response->ok(array('following' => !$exists, 'followers_count' => $count));
    }

    public function posts($channel_id = 0)
    {
        if (!$this->require_method(array('GET', 'POST')) || !$this->require_auth()) return;
        $channel = $this->find_channel((int) $channel_id);
        if ($channel === NULL) return;
        $user_id = (int) $this->api_auth->user_id();
        if (strtoupper((string) $this->input->method(TRUE)) === 'GET') {
            $before = (int) $this->input->get('before_id', TRUE);
            $limit = (int) $this->input->get('limit', TRUE);
            $limit = $limit > 0 ? min(50, $limit) : 20;
            $this->db->select('p.*, u.display_name AS sender_name')->from('sek_channel_post p')
                ->join('sek_user u', 'u.user_id = p.sender_user_id', 'left')
                ->where('p.channel_id', (int) $channel_id);
            if ($before > 0) $this->db->where('p.post_id <', $before);
            $rows = $this->db->order_by('p.post_id', 'DESC')->limit($limit + 1)->get()->result_array();
            $has_more = count($rows) > $limit;
            if ($has_more) $rows = array_slice($rows, 0, $limit);
            $data = array();
            foreach ($rows as $row) $data[] = $this->post_payload($row);
            $this->api_response->ok(array('data' => $data, 'has_more' => $has_more));
            return;
        }
        if (!$this->can_manage($channel, $user_id)) {
            $this->api_response->error('forbidden', 'Hanya pengelola usaha yang dapat mengirim pengumuman.', 403);
            return;
        }
        $body = $this->body();
        if ($body === NULL) return;
        $text = isset($body['body']) ? trim((string) $body['body']) : '';
        $media_id = isset($body['media_id']) ? (int) $body['media_id'] : 0;
        if (mb_strlen($text) > 2000) $text = mb_substr($text, 0, 2000);
        if ($text === '' && $media_id <= 0) {
            $this->api_response->error('validation_error', 'Tulis pesan atau lampirkan media.', 422);
            return;
        }
        if ($media_id > 0) {
            $media = $this->db->where('media_id', $media_id)->limit(1)->get('sek_media')->row_array();
            if (!is_array($media) || (int) $media['owner_user_id'] !== $user_id) {
                $this->api_response->error('validation_error', 'media_id tidak valid.', 422);
                return;
            }
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_channel_post', array(
            'channel_id' => (int) $channel_id,
            'sender_user_id' => $user_id,
            'body' => $text !== '' ? $text : NULL,
            'media_id' => $media_id > 0 ? $media_id : NULL,
            'created_at' => $now,
        ));
        $post_id = (int) $this->db->insert_id();
        $row = $this->db->select('p.*, u.display_name AS sender_name')->from('sek_channel_post p')
            ->join('sek_user u', 'u.user_id = p.sender_user_id', 'left')
            ->where('p.post_id', $post_id)->get()->row_array();
        $followers = $this->db->select('user_id')->where('channel_id', (int) $channel_id)
            ->get('sek_channel_follower')->result_array();
        $ids = array();
        foreach ($followers as $f) {
            $fid = (int) $f['user_id'];
            if ($fid !== $user_id) $ids[] = $fid;
        }
        if ($ids) {
            $this->load->library('sek_notifier');
            $this->sek_notifier->notify_users(
                $ids,
                'channel_post',
                'Pengumuman ' . (string) $channel['name'],
                $text !== '' ? mb_substr($text, 0, 160) : 'Media baru',
                array('channel_id' => (int) $channel_id, 'post_id' => $post_id)
            );
        }
        $this->api_response->json(array('post' => $this->post_payload($row)), 201);
    }

    public function delete_post($channel_id = 0, $post_id = 0)
    {
        if (!$this->require_method(array('DELETE', 'POST')) || !$this->require_auth()) return;
        $channel = $this->find_channel((int) $channel_id);
        if ($channel === NULL) return;
        if (!$this->can_manage($channel, (int) $this->api_auth->user_id())) {
            $this->api_response->error('forbidden', 'Tidak dapat menghapus pengumuman.', 403);
            return;
        }
        $this->db->where('post_id', (int) $post_id)->where('channel_id', (int) $channel_id)->delete('sek_channel_post');
        $this->api_response->ok(array('status' => 'deleted'));
    }

    private function find_channel($channel_id)
    {
        $row = $this->db->select('c.*, a.display_name AS account_name, a.handle AS account_handle, a.type_code AS account_type, a.avatar_media_id AS account_avatar')
            ->from('sek_channel c')->join('sek_account a', 'a.account_id = c.account_id', 'inner')
            ->where('c.channel_id', $channel_id)->where('c.is_active', 1)->limit(1)->get()->row_array();
        if (!is_array($row)) {
            $this->api_response->error('not_found', 'Saluran tidak ditemukan.', 404);
            return NULL;
        }
        return $row;
    }

    private function can_manage($channel, $user_id)
    {
        $role = $this->sek_account_model->member_role((int) $channel['account_id'], (int) $user_id);
        return in_array($role, array('owner', 'manager'), TRUE);
    }

    private function channel_payload($row, $user_id)
    {
        $channel_id = (int) $row['channel_id'];
        $followers = $this->db->where('channel_id', $channel_id)->count_all_results('sek_channel_follower');
        $following = $this->db->where('channel_id', $channel_id)->where('user_id', (int) $user_id)
            ->count_all_results('sek_channel_follower') > 0;
        $last = $this->db->where('channel_id', $channel_id)->order_by('post_id', 'DESC')->limit(1)
            ->get('sek_channel_post')->row_array();
        return array(
            'channel_id' => $channel_id,
            'account_id' => (int) $row['account_id'],
            'name' => (string) $row['name'],
            'description' => $row['description'],
            'followers_count' => (int) $followers,
            'is_following' => $following,
            'is_admin' => $this->can_manage($row, (int) $user_id),
            'latest_post' => is_array($last) ? array(
                'post_id' => (int) $last['post_id'],
                'body' => $last['body'],
                'media_id' => $last['media_id'] !== NULL ? (int) $last['media_id'] : NULL,
                'created_at' => $this->utc($last['created_at']),
            ) : NULL,
            'account' => array(
                'account_id' => (int) $row['account_id'],
                'display_name' => (string) ($row['account_name'] ?? ''),
                'handle' => (string) ($row['account_handle'] ?? ''),
                'type_code' => (string) ($row['account_type'] ?? ''),
                'avatar_media_id' => $row['account_avatar'] !== NULL ? (int) $row['account_avatar'] : NULL,
            ),
            'created_at' => $this->utc($row['created_at']),
        );
    }

    private function post_payload($row)
    {
        return array(
            'post_id' => (int) $row['post_id'],
            'channel_id' => (int) $row['channel_id'],
            'sender_user_id' => (int) $row['sender_user_id'],
            'sender_name' => isset($row['sender_name']) ? $row['sender_name'] : NULL,
            'body' => $row['body'],
            'media_id' => $row['media_id'] !== NULL ? (int) $row['media_id'] : NULL,
            'created_at' => $this->utc($row['created_at']),
        );
    }
}
