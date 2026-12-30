<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Posts, carousel media, likes, and comments. */
class Sek_post_model extends CI_Model
{
    public function find($post_id)
    {
        return $this->db->select('p.*, a.type_code, a.handle, a.display_name, a.avatar_media_id, '
                . 'a.status AS account_status, a.verified_at, u.identity_status, t.label_id, '
                . geo_lat_expr('l.location') . ' AS lat, ' . geo_lng_expr('l.location') . ' AS lng')
            ->from('sek_post p')
            ->join('sek_account a', 'a.account_id = p.account_id', 'inner')
            ->join('sek_account_type t', 't.type_code = a.type_code', 'inner')
            ->join('sek_user u', 'u.user_id = a.user_id', 'inner')
            ->join('sek_account_location l', 'l.account_id = a.account_id', 'left')
            ->where('p.post_id', (int) $post_id)
            ->limit(1)
            ->get()
            ->row_array();
    }

    public function create($user_id, $account_id, $caption, $media_ids, $is_promo = FALSE, $promo_text = NULL, $visibility = 'nearby', $filter = 'none')
    {
        $allowed_filters = array('none', 'warm', 'cool', 'mono', 'retro', 'vivid');
        $filter = in_array((string) $filter, $allowed_filters, TRUE) ? (string) $filter : 'none';
        $now = gmdate('Y-m-d H:i:s');
        $this->db->trans_start();
        $this->db->insert('sek_post', array(
            'user_id' => (int) $user_id,
            'account_id' => (int) $account_id,
            'caption' => $caption !== NULL && trim((string) $caption) !== '' ? trim((string) $caption) : NULL,
            'is_promo' => $is_promo ? 1 : 0,
            'promo_text' => $promo_text !== NULL && trim((string) $promo_text) !== '' ? trim((string) $promo_text) : NULL,
            'visibility' => in_array($visibility, array('public', 'nearby', 'contacts'), TRUE)
                ? $visibility : 'nearby',
            'filter' => $filter,
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ));
        $post_id = (int) $this->db->insert_id();
        $order = 0;
        foreach (array_values($media_ids) as $media_id) {
            $this->db->insert('sek_post_media', array(
                'post_id' => $post_id,
                'media_id' => (int) $media_id,
                'sort_order' => $order++,
            ));
        }
        $this->db->trans_complete();
        return $this->db->trans_status() ? $post_id : NULL;
    }

    public function update($post_id, $caption, $media_ids = NULL, $is_promo = NULL, $promo_text = NULL, $visibility = NULL, $filter = NULL)
    {
        $allowed_filters = array('none', 'warm', 'cool', 'mono', 'retro', 'vivid');
        $now = gmdate('Y-m-d H:i:s');
        $this->db->trans_start();
        $fields = array(
            'caption' => $caption !== NULL && trim((string) $caption) !== ''
                ? trim((string) $caption) : NULL,
            'updated_at' => $now,
        );
        if ($is_promo !== NULL) {
            $fields['is_promo'] = $is_promo ? 1 : 0;
            $fields['promo_text'] = $promo_text !== NULL && trim((string) $promo_text) !== ''
                ? trim((string) $promo_text) : NULL;
        }
        if ($visibility !== NULL && in_array($visibility, array('public', 'nearby', 'contacts'), TRUE)) {
            $fields['visibility'] = $visibility;
        }
        if ($filter !== NULL && in_array((string) $filter, $allowed_filters, TRUE)) {
            $fields['filter'] = (string) $filter;
        }
        $this->db->where('post_id', (int) $post_id)->update('sek_post', $fields);
        if (is_array($media_ids)) {
            $this->db->where('post_id', (int) $post_id)->delete('sek_post_media');
            $order = 0;
            foreach (array_values($media_ids) as $media_id) {
                $this->db->insert('sek_post_media', array(
                    'post_id' => (int) $post_id,
                    'media_id' => (int) $media_id,
                    'sort_order' => $order++,
                ));
            }
        }
        $this->db->trans_complete();
        return $this->db->trans_status();
    }

    public function soft_delete($post_id)
    {
        return $this->db->where('post_id', (int) $post_id)
            ->update('sek_post', array(
                'status' => 'deleted',
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ));
    }

    public function feed($account_ids, $before_id, $limit)
    {
        if (!$account_ids) {
            return array();
        }
        $this->db->select('p.*, a.type_code, a.handle, a.display_name, a.avatar_media_id, '
                . 'a.status AS account_status, a.verified_at, u.identity_status, t.label_id, '
                . '(SELECT MAX(b.end_at) FROM sek_post_boost b WHERE b.post_id = p.post_id '
                . "AND b.status = 'active' AND b.end_at > CURRENT_TIMESTAMP) AS boosted_until, "
                . geo_lat_expr('l.location') . ' AS lat, ' . geo_lng_expr('l.location') . ' AS lng')
            ->from('sek_post p')
            ->join('sek_account a', 'a.account_id = p.account_id', 'inner')
            ->join('sek_account_type t', 't.type_code = a.type_code', 'inner')
            ->join('sek_user u', 'u.user_id = a.user_id', 'inner')
            ->join('sek_account_location l', 'l.account_id = a.account_id', 'left')
            ->where('p.status', 'active')
            ->where('a.status', 'active')
            ->where_in('p.account_id', array_map('intval', $account_ids));
        if ($before_id !== NULL && (int) $before_id > 0) {
            $this->db->where('p.post_id <', (int) $before_id);
        }
        $boost_order = "(SELECT MAX(b.end_at) FROM sek_post_boost b WHERE b.post_id = p.post_id AND b.status = 'active' AND b.end_at > CURRENT_TIMESTAMP) DESC NULLS LAST";
        $this->db->order_by($boost_order, '', FALSE)
            ->order_by('p.post_id', 'DESC');
        return $this->db->limit(max(1, min(50, (int) $limit)) + 1)
            ->get()
            ->result_array();
    }

    /** Public/own video posts for the Reels viewer. */
    public function video_feed($account_ids, $before_id, $limit)
    {
        $allowed = array_values(array_map('intval', (array) $account_ids));
        $this->db->select('p.*, a.type_code, a.handle, a.display_name, a.avatar_media_id, '
                . 'a.status AS account_status, a.verified_at, u.identity_status, t.label_id, '
                . geo_lat_expr('l.location') . ' AS lat, ' . geo_lng_expr('l.location') . ' AS lng')
            ->from('sek_post p')
            ->join('sek_account a', 'a.account_id = p.account_id', 'inner')
            ->join('sek_account_type t', 't.type_code = a.type_code', 'inner')
            ->join('sek_user u', 'u.user_id = a.user_id', 'inner')
            ->join('sek_account_location l', 'l.account_id = a.account_id', 'left')
            ->where('p.status', 'active')
            ->where('a.status', 'active')
            ->group_start()
            ->where('p.visibility', 'public')
            ->or_group_start()
            ->where_in('p.account_id', $allowed ? $allowed : array(-1))
            ->where_in('p.visibility', array('public', 'nearby', 'contacts'))
            ->group_end()
            ->group_end()
            ->where("EXISTS (SELECT 1 FROM sek_post_media pm JOIN sek_media m ON m.media_id = pm.media_id WHERE pm.post_id = p.post_id AND m.mime LIKE 'video/%' AND m.status = 'ready')", NULL, FALSE);
        if ($before_id !== NULL && (int) $before_id > 0) {
            $this->db->where('p.post_id <', (int) $before_id);
        }
        return $this->db->order_by('p.post_id', 'DESC')
            ->limit(max(1, min(30, (int) $limit)) + 1)
            ->get()->result_array();
    }

    /** Search posts/reels by caption or promo text within visible accounts. */
    public function search_posts($query, $limit, $reels_only, $allowed_accounts)
    {
        $allowed = array_values(array_filter(array_map('intval', (array) $allowed_accounts)));
        if (!$allowed) $allowed = array(-1);
        $this->db->select('p.*, a.type_code, a.handle, a.display_name, a.avatar_media_id, '
                . 'a.status AS account_status, a.verified_at, u.identity_status, t.label_id, '
                . geo_lat_expr('l.location') . ' AS lat, ' . geo_lng_expr('l.location') . ' AS lng')
            ->from('sek_post p')
            ->join('sek_account a', 'a.account_id = p.account_id', 'inner')
            ->join('sek_account_type t', 't.type_code = a.type_code', 'inner')
            ->join('sek_user u', 'u.user_id = a.user_id', 'inner')
            ->join('sek_account_location l', 'l.account_id = a.account_id', 'left')
            ->where('p.status', 'active')
            ->where('a.status', 'active')
            ->group_start()
            ->like('p.caption', $query)
            ->or_like('p.promo_text', $query)
            ->or_like('a.display_name', $query)
            ->or_like('a.handle', $query)
            ->group_end()
            ->group_start()
            ->where('p.visibility', 'public')
            ->or_where_in('p.account_id', $allowed)
            ->group_end();
        if ($reels_only) {
            $this->db->where("EXISTS (SELECT 1 FROM sek_post_media pm JOIN sek_media m ON m.media_id = pm.media_id WHERE pm.post_id = p.post_id AND m.mime LIKE 'video/%' AND m.status = 'ready')", NULL, FALSE);
        }
        return $this->db->order_by('p.post_id', 'DESC')
            ->limit(max(1, min(30, (int) $limit)))->get()->result_array();
    }

    public function public_account_ids($limit = 500)
    {
        $rows = $this->db
            ->select('p.account_id')
            ->distinct()
            ->from('sek_post p')
            ->join('sek_account a', 'a.account_id = p.account_id', 'inner')
            ->where('p.status', 'active')
            ->where('p.visibility', 'public')
            ->where('a.status', 'active')
            ->limit(max(1, (int) $limit))
            ->get()
            ->result_array();
        return array_map(static function ($row) { return (int) $row['account_id']; }, $rows);
    }

    public function recent_public($exclude_account_ids, $limit, $days = 7)
    {
        $this->db->select('p.*, a.type_code, a.handle, a.display_name, a.avatar_media_id, '
                . 'a.status AS account_status, a.verified_at, u.identity_status, t.label_id, '
                . geo_lat_expr('l.location') . ' AS lat, ' . geo_lng_expr('l.location') . ' AS lng')
            ->from('sek_post p')
            ->join('sek_account a', 'a.account_id = p.account_id', 'inner')
            ->join('sek_account_type t', 't.type_code = a.type_code', 'inner')
            ->join('sek_user u', 'u.user_id = a.user_id', 'inner')
            ->join('sek_account_location l', 'l.account_id = a.account_id', 'left')
            ->where('p.status', 'active')
            ->where('a.status', 'active')
            ->where('p.created_at >=', gmdate('Y-m-d H:i:s', time() - max(1, (int) $days) * 86400));
        $exclude = array_values(array_filter(array_map('intval', (array) $exclude_account_ids)));
        if ($exclude) {
            $this->db->where_not_in('p.account_id', $exclude);
        }
        return $this->db->order_by('p.post_id', 'DESC')
            ->limit(max(1, min(50, (int) $limit)))
            ->get()
            ->result_array();
    }

    public function profile_post_count($account_id)
    {
        return (int) $this->db->from('sek_post p')
            ->join('sek_account a', 'a.account_id = p.account_id', 'inner')
            ->where('p.status', 'active')
            ->where('p.account_id', (int) $account_id)
            ->where('a.status', 'active')
            ->count_all_results();
    }

    public function profile_posts($account_id, $before_id, $limit)
    {
        $this->db->select('p.*, a.type_code, a.handle, a.display_name, a.avatar_media_id, '
                . 'a.status AS account_status, a.verified_at, u.identity_status, t.label_id, '
                . geo_lat_expr('l.location') . ' AS lat, ' . geo_lng_expr('l.location') . ' AS lng')
            ->from('sek_post p')
            ->join('sek_account a', 'a.account_id = p.account_id', 'inner')
            ->join('sek_account_type t', 't.type_code = a.type_code', 'inner')
            ->join('sek_user u', 'u.user_id = a.user_id', 'inner')
            ->join('sek_account_location l', 'l.account_id = a.account_id', 'left')
            ->where('p.status', 'active')
            ->where('p.account_id', (int) $account_id)
            ->where('a.status', 'active');
        if ($before_id !== NULL && (int) $before_id > 0) {
            $this->db->where('p.post_id <', (int) $before_id);
        }
        return $this->db->order_by('p.post_id', 'DESC')
            ->limit(max(1, min(50, (int) $limit)) + 1)
            ->get()
            ->result_array();
    }

    public function media_for($post_ids)
    {
        if (!$post_ids) {
            return array();
        }
        $rows = $this->db->select('pm.post_id, pm.sort_order, m.media_id, m.purpose, m.mime, m.size_bytes, '
                . 'm.width, m.height, m.status')
            ->from('sek_post_media pm')
            ->join('sek_media m', 'm.media_id = pm.media_id', 'inner')
            ->where_in('pm.post_id', array_map('intval', $post_ids))
            ->order_by('pm.post_id', 'ASC')
            ->order_by('pm.sort_order', 'ASC')
            ->get()
            ->result_array();
        $grouped = array();
        foreach ($rows as $row) {
            $grouped[(int) $row['post_id']][] = $row;
        }
        return $grouped;
    }

    public function counts($post_ids, $viewer_user_id)
    {
        if (!$post_ids) {
            return array();
        }
        $post_ids = array_map('intval', $post_ids);
        $result = array();
        foreach ($post_ids as $post_id) {
            $result[$post_id] = array('like_count' => 0, 'comment_count' => 0, 'liked' => FALSE);
        }

        $likes = $this->db->select('post_id, COUNT(*) AS total')
            ->where_in('post_id', $post_ids)
            ->group_by('post_id')
            ->get('sek_post_like')
            ->result_array();
        foreach ($likes as $row) {
            $result[(int) $row['post_id']]['like_count'] = (int) $row['total'];
        }

        $comments = $this->db->select('post_id, COUNT(*) AS total')
            ->where_in('post_id', $post_ids)
            ->where('deleted_at IS NULL', NULL, FALSE)
            ->group_by('post_id')
            ->get('sek_post_comment')
            ->result_array();
        foreach ($comments as $row) {
            $result[(int) $row['post_id']]['comment_count'] = (int) $row['total'];
        }

        $liked = $this->db->select('post_id')
            ->where_in('post_id', $post_ids)
            ->where('user_id', (int) $viewer_user_id)
            ->get('sek_post_like')
            ->result_array();
        foreach ($liked as $row) {
            $result[(int) $row['post_id']]['liked'] = TRUE;
        }
        return $result;
    }

    public function like($post_id, $user_id)
    {
        $existing = $this->db->where('post_id', (int) $post_id)
            ->where('user_id', (int) $user_id)
            ->count_all_results('sek_post_like');
        if ($existing > 0) {
            return TRUE;
        }
        return $this->db->insert('sek_post_like', array(
            'post_id' => (int) $post_id,
            'user_id' => (int) $user_id,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ));
    }

    public function unlike($post_id, $user_id)
    {
        return $this->db->where('post_id', (int) $post_id)
            ->where('user_id', (int) $user_id)
            ->delete('sek_post_like');
    }

    public function comments($post_id, $before_id, $limit)
    {
        $this->db->select('c.*, u.display_name AS user_name, '
                . 'COALESCE(a.display_name, pa.display_name, u.display_name) AS display_name, '
                . 'COALESCE(a.avatar_media_id, pa.avatar_media_id) AS avatar_media_id, '
                . 'COALESCE(a.handle, pa.handle) AS handle, '
                . 'COALESCE(a.account_id, pa.account_id) AS account_id, '
                . 'COALESCE(a.type_code, pa.type_code, \'personal\') AS type_code, '
                . 'COALESCE(a.handle_scope, pa.handle_scope, \'personal\') AS handle_scope')
            ->from('sek_post_comment c')
            ->join('sek_user u', 'u.user_id = c.user_id', 'inner')
            ->join('sek_account a', 'a.account_id = c.account_id', 'left')
            ->join('sek_account pa', 'pa.user_id = c.user_id AND pa.type_code = \'personal\'', 'left')
            ->where('c.post_id', (int) $post_id)
            ->where('c.deleted_at IS NULL', NULL, FALSE);
        if ($before_id !== NULL && (int) $before_id > 0) {
            $this->db->where('c.comment_id <', (int) $before_id);
        }
        return $this->db->order_by('c.comment_id', 'DESC')
            ->limit(max(1, min(100, (int) $limit)) + 1)
            ->get()
            ->result_array();
    }

    public function comment_like_counts($comment_ids, $user_id = 0)
    {
        $ids = array_values(array_filter(array_map('intval', (array) $comment_ids)));
        if (!$ids) {
            return array();
        }
        $rows = $this->db->select('comment_id, COUNT(*) AS like_count')
            ->where_in('comment_id', $ids)
            ->group_by('comment_id')
            ->get('sek_post_comment_like')
            ->result_array();
        $counts = array();
        foreach ($rows as $row) {
            $counts[(int) $row['comment_id']] = array(
                'like_count' => (int) $row['like_count'],
                'liked' => FALSE,
            );
        }
        if ((int) $user_id > 0) {
            $liked = $this->db->select('comment_id')
                ->where_in('comment_id', $ids)
                ->where('user_id', (int) $user_id)
                ->get('sek_post_comment_like')
                ->result_array();
            foreach ($liked as $row) {
                $id = (int) $row['comment_id'];
                if (!isset($counts[$id])) {
                    $counts[$id] = array('like_count' => 0, 'liked' => FALSE);
                }
                $counts[$id]['liked'] = TRUE;
            }
        }
        return $counts;
    }

    public function toggle_comment_like($comment_id, $user_id)
    {
        $where = array('comment_id' => (int) $comment_id, 'user_id' => (int) $user_id);
        $row = $this->db->where($where)->limit(1)->get('sek_post_comment_like')->row_array();
        if (is_array($row)) {
            $this->db->where($where)->delete('sek_post_comment_like');
            $liked = FALSE;
        } else {
            $this->db->insert('sek_post_comment_like', array_merge($where, array(
                'created_at' => gmdate('Y-m-d H:i:s'),
            )));
            $liked = TRUE;
        }
        $count = $this->db->where('comment_id', (int) $comment_id)
            ->count_all_results('sek_post_comment_like');
        return array('liked' => $liked, 'like_count' => (int) $count);
    }

    public function comment($comment_id)
    {
        return $this->db->where('comment_id', (int) $comment_id)
            ->limit(1)
            ->get('sek_post_comment')
            ->row_array();
    }

    public function add_comment($post_id, $user_id, $body, $account_id = NULL, $parent_comment_id = NULL)
    {
        $this->db->insert('sek_post_comment', array(
            'post_id' => (int) $post_id,
            'user_id' => (int) $user_id,
            'account_id' => $account_id !== NULL ? (int) $account_id : NULL,
            'parent_comment_id' => $parent_comment_id !== NULL ? (int) $parent_comment_id : NULL,
            'body' => (string) $body,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ));
        return (int) $this->db->insert_id();
    }

    public function delete_comment($comment_id)
    {
        return $this->db->where('comment_id', (int) $comment_id)
            ->update('sek_post_comment', array('deleted_at' => gmdate('Y-m-d H:i:s')));
    }
}
