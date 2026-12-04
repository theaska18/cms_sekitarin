<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'controllers/Admin.php';

/**
 * Account reports from the mobile app, grouped per account so repeated
 * complaints are visible, with block / reactivate / resolve actions.
 */
class Admin_reports extends Admin
{
    public function __construct()
    {
        parent::__construct();
    }

    private function require_reports_access($access = '')
    {
        if (!$this->has_admin_menu_code('sek_reports')
            || ($access !== '' && !$this->has_admin_access_code($access))) {
            $this->output->set_status_header(403);
            $this->render_admin('admin/user/access_denied', 'sek_reports_heading', '/admin/application/reports', array());
            return FALSE;
        }
        return TRUE;
    }

    private function ready()
    {
        return $this->db->table_exists('sek_report')
            && $this->db->table_exists('sek_account')
            && $this->db->table_exists('sek_user');
    }

    public function reports_index()
    {
        if (!$this->require_reports_access()) {
            return;
        }
        $filter = (string) $this->input->get('filter', TRUE);
        if (!in_array($filter, array('', 'open', 'blocked'), TRUE)) {
            $filter = '';
        }
        $search = trim((string) $this->input->get('search', TRUE));
        if (mb_strlen($search) > 120) {
            $search = mb_substr($search, 0, 120);
        }
        $rows = array();
        $counts = array('accounts' => 0, 'open' => 0, 'blocked' => 0);
        if ($this->ready()) {
            $this->db->select(
                'r.target_account_id, COUNT(*) AS total, '
                . 'SUM(CASE WHEN r.status = \'open\' THEN 1 ELSE 0 END) AS open_count, '
                . 'MAX(r.created_at) AS last_report, '
                . 'a.display_name, a.handle, a.type_code, a.status AS account_status, '
                . 'u.user_id, u.display_name AS owner_name, u.email, u.status AS user_status',
                FALSE
            )->from('sek_report r')
                ->join('sek_account a', 'a.account_id = r.target_account_id', 'inner')
                ->join('sek_user u', 'u.user_id = a.user_id', 'inner')
                ->group_by('r.target_account_id, a.display_name, a.handle, a.type_code, a.status, u.user_id, u.display_name, u.email, u.status', FALSE)
                ->order_by('open_count', 'DESC', FALSE)
                ->order_by('last_report', 'DESC', FALSE);
            if ($search !== '') {
                $this->db->group_start()
                    ->like('a.display_name', $search)
                    ->or_like('a.handle', $search)
                    ->or_like('u.email', $search)
                    ->or_like('u.display_name', $search)
                    ->group_end();
            }
            $all = $this->db->get()->result_array();
            foreach ($all as $row) {
                $counts['accounts']++;
                $counts['open'] += (int) $row['open_count'];
                if ((string) $row['account_status'] !== 'active') {
                    $counts['blocked']++;
                }
                if ($filter === 'open' && (int) $row['open_count'] <= 0) {
                    continue;
                }
                if ($filter === 'blocked' && (string) $row['account_status'] === 'active') {
                    continue;
                }
                $rows[] = $row;
            }
        }
        $flash = $this->session->flashdata('admin_reports_status');
        $this->render_admin('admin/reports/index', 'sek_reports_heading', '/admin/application/reports', array(
            'reports_rows' => $rows,
            'reports_filter' => $filter,
            'reports_search' => $search,
            'reports_counts' => $counts,
            'reports_ready' => $this->ready(),
            'reports_status_key' => is_string($flash) ? $flash : '',
        ));
    }

    public function reports_detail($account_id = 0)
    {
        if (!$this->require_reports_access()) {
            return;
        }
        $account_id = (int) $account_id;
        $account = $this->db->select('a.*, u.user_id, u.display_name AS owner_name, u.email, u.status AS user_status')
            ->from('sek_account a')
            ->join('sek_user u', 'u.user_id = a.user_id', 'inner')
            ->where('a.account_id', $account_id)
            ->limit(1)
            ->get()
            ->row_array();
        if (!is_array($account)) {
            show_404();
            return;
        }
        $reports = $this->db->select('r.*, u.display_name AS reporter_name, u.email AS reporter_email')
            ->from('sek_report r')
            ->join('sek_user u', 'u.user_id = r.reporter_user_id', 'left')
            ->where('r.target_account_id', $account_id)
            ->order_by('r.created_at', 'DESC')
            ->limit(200)
            ->get()
            ->result_array();
        $flash = $this->session->flashdata('admin_reports_status');
        $this->render_admin('admin/reports/detail', 'sek_reports_heading', '/admin/application/reports', array(
            'reports_account' => $account,
            'reports_items' => $reports,
            'reports_status_key' => is_string($flash) ? $flash : '',
            'reports_can_update' => $this->has_admin_access_code('sek_reports_update'),
        ));
    }

    public function reports_block($account_id = 0)
    {
        if (!$this->require_reports_access('sek_reports_update')) {
            return;
        }
        $this->change_status((int) $account_id, 'suspended');
    }

    public function reports_activate($account_id = 0)
    {
        if (!$this->require_reports_access('sek_reports_update')) {
            return;
        }
        $this->change_status((int) $account_id, 'active');
    }

    public function reports_resolve($account_id = 0)
    {
        if (!$this->require_reports_access('sek_reports_update')) {
            return;
        }
        $account_id = (int) $account_id;
        $this->db->where('target_account_id', $account_id)
            ->where('status', 'open')
            ->update('sek_report', array(
                'status' => 'resolved',
                'reviewed_at' => gmdate('Y-m-d H:i:s'),
                'reviewed_by' => isset($this->current_user['user_id'])
                    ? (int) $this->current_user['user_id'] : NULL,
            ));
        $this->session->set_flashdata('admin_reports_status', 'resolved');
        redirect('/admin/application/reports/' . $account_id);
    }

    private function change_status($account_id, $status)
    {
        $account = $this->db->where('account_id', (int) $account_id)
            ->limit(1)->get('sek_account')->row_array();
        if (!is_array($account)) {
            show_404();
            return;
        }
        $this->db->where('account_id', (int) $account_id)
            ->update('sek_account', array('status' => $status));
        // Blocking the owner stops the reported account from acting anywhere
        // (login and every account owned by that user) until reactivated.
        $owner_id = (int) $account['user_id'];
        $this->db->where('user_id', $owner_id)
            ->update('sek_user', array('status' => $status));
        if ($status !== 'active') {
            $this->db->where('user_id', $owner_id)
                ->update('sek_device', array('revoked_at' => gmdate('Y-m-d H:i:s')));
        }
        $this->session->set_flashdata(
            'admin_reports_status',
            $status === 'active' ? 'activated' : 'blocked'
        );
        redirect('/admin/application/reports/' . (int) $account_id);
    }
}
