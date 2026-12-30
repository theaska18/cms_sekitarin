<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** 24-hour photo/video stories. */
class Sek_stories extends Sek_api_base
{
    public function index()
    {
        if (!$this->require_method(array('GET', 'POST')) || !$this->require_auth()) {
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        if (strtoupper((string) $this->input->method(TRUE)) === 'GET') {
            $now = gmdate('Y-m-d H:i:s');
            $my_accounts = array();
            foreach ($this->sek_account_model->list_for_user($user_id) as $account) {
                $my_accounts[] = (int) $account['account_id'];
            }
            $following = array();
            if ($my_accounts) {
                $rows = $this->db->select('following_account_id')
                    ->where_in('follower_account_id', $my_accounts)
                    ->get('sek_follow')->result_array();
                foreach ($rows as $row) $following[] = (int) $row['following_account_id'];
            }
            $allowed = array_values(array_unique(array_merge($my_accounts, $following)));
            if (!$allowed) $allowed = array(-1);
            $rows = $this->db->select('s.*, a.display_name, a.handle, a.type_code, a.avatar_media_id, m.mime')
                ->from('sek_story s')
                ->join('sek_account a', 'a.account_id = s.account_id', 'inner')
                ->join('sek_media m', 'm.media_id = s.media_id', 'inner')
                ->where('s.expires_at >', $now)
                ->where_in('s.account_id', $allowed)
                ->order_by('s.created_at', 'ASC')
                ->get()->result_array();
            $viewed = array();
            foreach ($this->db->select('story_id')->where('user_id', $user_id)
                ->get('sek_story_view')->result_array() as $v) {
                $viewed[(int) $v['story_id']] = TRUE;
            }
            $data = array();
            foreach ($rows as $row) {
                $data[] = array(
                    'story_id' => (int) $row['story_id'],
                    'account_id' => (int) $row['account_id'],
                    'user_id' => (int) $row['user_id'],
                    'media_id' => (int) $row['media_id'],
                    'mime' => (string) $row['mime'],
                    'caption' => $row['caption'],
                    'created_at' => $this->utc($row['created_at']),
                    'expires_at' => $this->utc($row['expires_at']),
                    'viewed' => isset($viewed[(int) $row['story_id']]),
                    'is_mine' => (int) $row['user_id'] === $user_id,
                    'account' => array(
                        'account_id' => (int) $row['account_id'],
                        'display_name' => (string) $row['display_name'],
                        'handle' => (string) $row['handle'],
                        'type_code' => (string) $row['type_code'],
                        'avatar_media_id' => $row['avatar_media_id'] !== NULL ? (int) $row['avatar_media_id'] : NULL,
                    ),
                );
            }
            $this->api_response->ok(array('data' => $data));
            return;
        }
        $body = $this->body();
        if ($body === NULL) return;
        $media_id = isset($body['media_id']) ? (int) $body['media_id'] : 0;
        $media = $media_id > 0 ? $this->sek_media_model->find($media_id) : NULL;
        if (!is_array($media) || (int) $media['owner_user_id'] !== $user_id
            || (string) $media['status'] !== 'ready' || (string) $media['purpose'] !== 'story'
            || !preg_match('#^(image|video)/#', (string) $media['mime'])) {
            $this->api_response->error('validation_error', 'media_id tidak valid.', 422);
            return;
        }
        $account = $this->account_context(TRUE);
        if ($account === NULL) return;
        $caption = isset($body['caption']) ? trim((string) $body['caption']) : '';
        if (mb_strlen($caption) > 160) $caption = mb_substr($caption, 0, 160);
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_story', array(
            'user_id' => $user_id,
            'account_id' => (int) $account['account_id'],
            'media_id' => $media_id,
            'caption' => $caption !== '' ? $caption : NULL,
            'created_at' => $now,
            'expires_at' => gmdate('Y-m-d H:i:s', time() + 86400),
        ));
        $story_id = (int) $this->db->insert_id();
        $this->api_response->json(array(
            'story' => array(
                'story_id' => $story_id,
                'account_id' => (int) $account['account_id'],
                'media_id' => $media_id,
                'caption' => $caption !== '' ? $caption : NULL,
                'created_at' => $this->utc($now),
                'expires_at' => $this->utc(gmdate('Y-m-d H:i:s', time() + 86400)),
            ),
        ), 201);
    }

    /** POST /stories/{id}/highlight — save own story into a highlight. */
    public function highlight($story_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $story = $this->db->select('s.*, m.mime')->from('sek_story s')
            ->join('sek_media m', 'm.media_id = s.media_id', 'left')
            ->where('s.story_id', (int) $story_id)->limit(1)->get()->row_array();
        if (!is_array($story)) {
            $this->api_response->error('not_found', 'Story tidak ditemukan.', 404);
            return;
        }
        if ((int) $story['user_id'] !== (int) $this->api_auth->user_id()) {
            $this->api_response->error('forbidden', 'Hanya pembuat story yang dapat menyimpan sorotan.', 403);
            return;
        }
        $body = $this->body();
        $title = is_array($body) && isset($body['title']) ? trim((string) $body['title']) : '';
        if ($title === '') $title = 'Sorotan';
        $title = mb_substr($title, 0, 80);
        $existing = $this->db->where('account_id', (int) $story['account_id'])
            ->where('user_id', (int) $this->api_auth->user_id())
            ->where('title', $title)->limit(1)->get('sek_story_highlight')->row_array();
        if (is_array($existing)) {
            $highlight_id = (int) $existing['highlight_id'];
        } else {
            $now = gmdate('Y-m-d H:i:s');
            $this->db->insert('sek_story_highlight', array(
                'account_id' => (int) $story['account_id'],
                'user_id' => (int) $this->api_auth->user_id(),
                'title' => $title,
                'created_at' => $now,
            ));
            $highlight_id = (int) $this->db->insert_id();
        }
        $exists = $this->db->where('highlight_id', $highlight_id)->where('story_id', (int) $story_id)
            ->count_all_results('sek_story_highlight_item');
        if ($exists === 0) {
            $this->db->insert('sek_story_highlight_item', array(
                'highlight_id' => $highlight_id,
                'story_id' => (int) $story_id,
                'media_id' => (int) $story['media_id'],
                'mime' => (string) ($story['mime'] ?? 'image/jpeg'),
                'caption' => $story['caption'],
                'created_at' => (string) $story['created_at'],
            ));
        }
        $this->api_response->json(array('highlight' => $this->highlight_payload($highlight_id)), 201);
    }

    /** GET /stories/highlights?account_id= — highlight groups with items. */
    public function highlights()
    {
        if (!$this->require_method('GET') || !$this->require_auth()) return;
        $account_id = (int) $this->input->get('account_id', TRUE);
        $ids = array();
        if ($account_id <= 0) {
            foreach ($this->sek_account_model->list_for_user((int) $this->api_auth->user_id()) as $acc) {
                $ids[] = (int) $acc['account_id'];
            }
        }
        $this->db->select('h.*, a.display_name, a.handle, a.type_code, a.avatar_media_id')
            ->from('sek_story_highlight h')
            ->join('sek_account a', 'a.account_id = h.account_id', 'inner');
        if ($account_id > 0) {
            $this->db->where('h.account_id', $account_id);
        } else {
            $this->db->where_in('h.account_id', $ids ? $ids : array(-1));
        }
        $rows = $this->db->order_by('h.created_at', 'DESC')->limit(30)->get()->result_array();
        $data = array();
        foreach ($rows as $row) {
            $data[] = $this->highlight_row($row);
        }
        $this->api_response->ok(array('data' => $data));
    }

    /** DELETE /stories/highlights/{id} — remove own highlight. */
    public function delete_highlight($highlight_id = 0)
    {
        if (!$this->require_method(array('DELETE', 'POST')) || !$this->require_auth()) return;
        $row = $this->db->where('highlight_id', (int) $highlight_id)->limit(1)
            ->get('sek_story_highlight')->row_array();
        if (!is_array($row)) {
            $this->api_response->error('not_found', 'Sorotan tidak ditemukan.', 404);
            return;
        }
        if ((int) $row['user_id'] !== (int) $this->api_auth->user_id()) {
            $this->api_response->error('forbidden', 'Hanya pemilik yang dapat menghapus sorotan.', 403);
            return;
        }
        $this->db->where('highlight_id', (int) $highlight_id)->delete('sek_story_highlight_item');
        $this->db->where('highlight_id', (int) $highlight_id)->delete('sek_story_highlight');
        $this->api_response->ok(array('status' => 'deleted'));
    }

    private function highlight_payload($highlight_id)
    {
        $row = $this->db->select('h.*, a.display_name, a.handle, a.type_code, a.avatar_media_id')
            ->from('sek_story_highlight h')
            ->join('sek_account a', 'a.account_id = h.account_id', 'inner')
            ->where('h.highlight_id', (int) $highlight_id)->get()->row_array();
        return is_array($row) ? $this->highlight_row($row) : NULL;
    }

    private function highlight_row($row)
    {
        $items = $this->db->where('highlight_id', (int) $row['highlight_id'])
            ->order_by('created_at', 'ASC')->get('sek_story_highlight_item')->result_array();
        $list = array();
        foreach ($items as $item) {
            $list[] = array(
                'story_id' => (int) $item['story_id'],
                'media_id' => (int) $item['media_id'],
                'mime' => (string) $item['mime'],
                'caption' => $item['caption'],
                'created_at' => $this->utc($item['created_at']),
            );
        }
        return array(
            'highlight_id' => (int) $row['highlight_id'],
            'account_id' => (int) $row['account_id'],
            'title' => (string) $row['title'],
            'created_at' => $this->utc($row['created_at']),
            'cover_media_id' => $list ? $list[0]['media_id'] : NULL,
            'cover_mime' => $list ? $list[0]['mime'] : NULL,
            'is_mine' => (int) $row['user_id'] === (int) $this->api_auth->user_id(),
            'account' => array(
                'account_id' => (int) $row['account_id'],
                'display_name' => (string) $row['display_name'],
                'handle' => (string) $row['handle'],
                'type_code' => (string) $row['type_code'],
                'avatar_media_id' => $row['avatar_media_id'] !== NULL ? (int) $row['avatar_media_id'] : NULL,
            ),
            'items' => $list,
        );
    }

    public function view_story($story_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $story = $this->db->where('story_id', (int) $story_id)->limit(1)
            ->get('sek_story')->row_array();
        if (!is_array($story) || strtotime((string) $story['expires_at']) <= time()) {
            $this->api_response->error('not_found', 'Story tidak ditemukan.', 404);
            return;
        }
        $user_id = (int) $this->api_auth->user_id();
        if ($this->db->where('story_id', (int) $story_id)->where('user_id', $user_id)
            ->count_all_results('sek_story_view') === 0) {
            $this->db->insert('sek_story_view', array(
                'story_id' => (int) $story_id,
                'user_id' => $user_id,
                'viewed_at' => gmdate('Y-m-d H:i:s'),
            ));
        }
        $this->api_response->ok(array('status' => 'viewed'));
    }

    public function show($story_id = 0)
    {
        if (!$this->require_method('DELETE') || !$this->require_auth()) return;
        $story = $this->db->where('story_id', (int) $story_id)->limit(1)
            ->get('sek_story')->row_array();
        if (!is_array($story)) {
            $this->api_response->error('not_found', 'Story tidak ditemukan.', 404);
            return;
        }
        if ((int) $story['user_id'] !== (int) $this->api_auth->user_id()) {
            $this->api_response->error('forbidden', 'Hanya pembuat story yang dapat menghapus.', 403);
            return;
        }
        $this->db->where('story_id', (int) $story_id)->delete('sek_story_view');
        $this->db->where('story_id', (int) $story_id)->delete('sek_story');
        $this->api_response->ok(array('status' => 'deleted'));
    }
}
