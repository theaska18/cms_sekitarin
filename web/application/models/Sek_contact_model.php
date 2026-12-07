<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Public contact messages submitted from the landing page. */
class Sek_contact_model extends CI_Model
{
    public function create(array $data)
    {
        $now = gmdate('Y-m-d H:i:s');
        $row = array(
            'name' => (string) $data['name'],
            'email' => (string) $data['email'],
            'subject' => (string) $data['subject'],
            'message' => (string) $data['message'],
            'status' => 'new',
            'ip_address' => isset($data['ip_address']) ? (string) $data['ip_address'] : NULL,
            'user_agent' => isset($data['user_agent']) ? mb_substr((string) $data['user_agent'], 0, 255) : NULL,
            'created_at' => $now,
            'updated_at' => $now,
        );
        $this->db->insert('sek_contact_message', $row);
        return (int) $this->db->insert_id();
    }

    /** Rate limit: messages from the same IP within the last [minutes]. */
    public function recent_count_by_ip($ip, $minutes = 10)
    {
        $since = gmdate('Y-m-d H:i:s', time() - ((int) $minutes * 60));
        return (int) $this->db->where('ip_address', (string) $ip)
            ->where('created_at >=', $since)
            ->count_all_results('sek_contact_message');
    }

    public function paginate($status = 'all', $search = '', $limit = 50, $offset = 0)
    {
        $this->apply_filters($status, $search);
        $rows = $this->db->order_by('created_at', 'DESC')
            ->limit((int) $limit, (int) $offset)
            ->get('sek_contact_message')->result_array();
        return is_array($rows) ? $rows : array();
    }

    public function total($status = 'all', $search = '')
    {
        $this->apply_filters($status, $search);
        return (int) $this->db->count_all_results('sek_contact_message');
    }

    private function apply_filters($status, $search)
    {
        if (in_array($status, array('new', 'read', 'replied'), TRUE)) {
            $this->db->where('status', $status);
        }
        $search = trim((string) $search);
        if ($search !== '') {
            $this->db->group_start()
                ->like('name', $search)
                ->or_like('email', $search)
                ->or_like('subject', $search)
                ->group_end();
        }
    }

    public function find($message_id)
    {
        $row = $this->db->where('message_id', (int) $message_id)->limit(1)
            ->get('sek_contact_message')->row_array();
        return is_array($row) ? $row : NULL;
    }

    public function set_status($message_id, $status)
    {
        if (!in_array($status, array('new', 'read', 'replied'), TRUE)) {
            return FALSE;
        }
        return $this->db->where('message_id', (int) $message_id)
            ->update('sek_contact_message', array(
                'status' => $status,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ));
    }

    public function delete($message_id)
    {
        return $this->db->where('message_id', (int) $message_id)
            ->delete('sek_contact_message');
    }
}
