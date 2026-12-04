<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'controllers/Admin.php';

/**
 * GPS block management: accounts flagged with a fake/impossible location.
 *
 * Drivers are blocked from accepting orders for 24 hours when the app reports
 * a mocked location or a physically impossible jump. Admins can review the
 * flags and lift a block with a note, which is recorded in the trust log.
 */
class Admin_gps_blocks extends Admin
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('sek_trust_model');
    }

    private function access_allowed($access = '')
    {
        if (!$this->has_admin_menu_code('sek_gps_blocks')
            || ($access !== '' && !$this->has_admin_access_code($access))) {
            $this->output->set_status_header(403);
            $this->render_admin('admin/user/access_denied', 'sek_gps_blocks_heading', '/admin/application/gps-blocks', array());
            return FALSE;
        }
        return TRUE;
    }

    public function gps_index()
    {
        if (!$this->access_allowed()) {
            return;
        }
        $filter = (string) $this->input->get('filter', TRUE);
        if (!in_array($filter, array('active', 'expired', 'all'), TRUE)) {
            $filter = 'active';
        }
        $search = trim((string) $this->input->get('search', TRUE));
        if (mb_strlen($search) > 120) {
            $search = mb_substr($search, 0, 120);
        }
        $rows = $this->sek_trust_model->gps_blocks($filter, $search);
        $now = time();
        foreach ($rows as &$row) {
            $until = !empty($row['location_block_until'])
                ? strtotime((string) $row['location_block_until'] . ' UTC') : NULL;
            $row['remaining_seconds'] = $until !== NULL ? max(0, $until - $now) : 0;
            $row['is_blocked'] = $until !== NULL && $until > $now;
        }
        unset($row);
        $this->render_admin('admin/gps/index', 'sek_gps_blocks_heading', '/admin/application/gps-blocks', array(
            'gps_rows' => $rows,
            'gps_filter' => $filter,
            'gps_search' => $search,
            'gps_can_update' => $this->has_admin_access_code('sek_gps_blocks_update'),
            'gps_status' => (string) $this->session->flashdata('admin_gps_status'),
        ));
    }

    private function require_post()
    {
        if (strtoupper((string) $this->input->method(TRUE)) !== 'POST') {
            $this->output->set_status_header(405);
            return FALSE;
        }
        return TRUE;
    }

    public function gps_clear($account_id = 0)
    {
        if (!$this->access_allowed('sek_gps_blocks_update') || !$this->require_post()) {
            return;
        }
        $account = $this->db->where('account_id', (int) $account_id)->limit(1)
            ->get('sek_account')->row_array();
        if (!is_array($account)) {
            show_404();
            return;
        }
        $note = trim((string) $this->input->post('note', TRUE));
        $this->sek_trust_model->clear_gps_block(
            (int) $account_id,
            isset($this->current_user['user_id']) ? (int) $this->current_user['user_id'] : NULL,
            $note !== '' ? $note : 'Blokir GPS dicabut admin.'
        );
        $this->session->set_flashdata('admin_gps_status', 'cleared');
        redirect('/admin/application/gps-blocks');
    }
}
