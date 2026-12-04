<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Sek_review_model extends CI_Model
{
    public function summary($account_id)
    {
        $row = $this->db->select('COUNT(*) AS total, ROUND(AVG(rating), 2) AS average')
            ->where('account_id', (int) $account_id)
            ->where('hidden_at IS NULL', NULL, FALSE)
            ->get('sek_review')
            ->row_array();
        return array(
            'count' => isset($row['total']) ? (int) $row['total'] : 0,
            'average' => isset($row['average']) && $row['average'] !== NULL
                ? round((float) $row['average'], 2) : 0.0,
        );
    }

    public function list_for($account_id, $limit = 50)
    {
        return $this->db->select('r.review_id, r.order_id, r.rating, r.body, r.reply_body, r.replied_at, '
                . 'r.created_at, r.updated_at, u.user_id, u.display_name')
            ->from('sek_review r')
            ->join('sek_user u', 'u.user_id = r.user_id', 'inner')
            ->where('r.account_id', (int) $account_id)
            ->where('r.hidden_at IS NULL', NULL, FALSE)
            ->order_by('r.updated_at', 'DESC')
            ->limit(max(1, min(100, (int) $limit)))
            ->get()
            ->result_array();
    }

    public function find($review_id)
    {
        return $this->db->where('review_id', (int) $review_id)
            ->limit(1)->get('sek_review')->row_array();
    }

    public function reply($review_id, $account_id, $user_id, $body)
    {
        return $this->db->where('review_id', (int) $review_id)
            ->where('account_id', (int) $account_id)
            ->update('sek_review', array(
                'reply_body' => $body,
                'replied_at' => $body === NULL ? NULL : gmdate('Y-m-d H:i:s'),
                'replied_by' => $body === NULL ? NULL : (int) $user_id,
            ));
    }

    public function mine($account_id, $user_id, $order_id = NULL)
    {
        $this->db->where('account_id', (int) $account_id)
            ->where('user_id', (int) $user_id);
        if ($order_id === NULL) {
            $this->db->where('order_id IS NULL', NULL, FALSE);
        } else {
            $this->db->where('order_id', (int) $order_id);
        }
        return $this->db->limit(1)->get('sek_review')->row_array();
    }

    public function save($account_id, $user_id, $rating, $body)
    {
        $now = gmdate('Y-m-d H:i:s');
        $existing = $this->mine($account_id, $user_id);
        if (is_array($existing)) {
            $this->db->where('review_id', (int) $existing['review_id'])->update('sek_review', array(
                'rating' => (int) $rating,
                'body' => $body !== '' ? $body : NULL,
                'updated_at' => $now,
            ));
            return (int) $existing['review_id'];
        }
        $this->db->insert('sek_review', array(
            'account_id' => (int) $account_id,
            'user_id' => (int) $user_id,
            'rating' => (int) $rating,
            'body' => $body !== '' ? $body : NULL,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        return (int) $this->db->insert_id();
    }
    public function summary_for_accounts($account_ids)
    {
        $ids = array_values(array_filter(array_map('intval', (array) $account_ids)));
        if (!$ids) {
            return array('count' => 0, 'average' => 0.0);
        }
        $row = $this->db->select('COUNT(*) AS total, ROUND(AVG(rating), 2) AS average')
            ->where_in('account_id', $ids)
            ->where('hidden_at IS NULL', NULL, FALSE)
            ->get('sek_review')
            ->row_array();
        return array(
            'count' => isset($row['total']) ? (int) $row['total'] : 0,
            'average' => isset($row['average']) && $row['average'] !== NULL
                ? round((float) $row['average'], 2) : 0.0,
        );
    }

    public function list_for_accounts($account_ids, $before_id = 0, $limit = 20)
    {
        $ids = array_values(array_filter(array_map('intval', (array) $account_ids)));
        if (!$ids) {
            return array();
        }
        $this->db->select('r.review_id, r.account_id, r.order_id, r.rating, r.body, '
                . 'r.reply_body, r.replied_at, r.created_at, r.updated_at, '
                . 'u.user_id, u.display_name, a.display_name AS account_name')
            ->from('sek_review r')
            ->join('sek_user u', 'u.user_id = r.user_id', 'inner')
            ->join('sek_account a', 'a.account_id = r.account_id', 'inner')
            ->where_in('r.account_id', $ids)
            ->where('r.hidden_at IS NULL', NULL, FALSE);
        if ((int) $before_id > 0) {
            $this->db->where('r.review_id <', (int) $before_id);
        }
        return $this->db->order_by('r.review_id', 'DESC')
            ->limit(max(1, min(51, (int) $limit)))
            ->get()
            ->result_array();
    }
}
