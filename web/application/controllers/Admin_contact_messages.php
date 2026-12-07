<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'controllers/Admin.php';

/** Contact messages submitted from the public landing page. */
class Admin_contact_messages extends Admin
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('sek_contact_model');
    }

    private function access_allowed($access = '')
    {
        if (!$this->has_admin_menu_code('sek_contact_messages')
            || ($access !== '' && !$this->has_admin_access_code($access))) {
            $this->output->set_status_header(403);
            $this->render_admin('admin/user/access_denied', 'sek_contact_messages_heading', '/admin/ops/contact-messages', array());
            return FALSE;
        }
        return TRUE;
    }

    public function index()
    {
        if (!$this->access_allowed()) {
            return;
        }
        $status = (string) $this->input->get('filter', TRUE);
        if (!in_array($status, array('all', 'new', 'read', 'replied'), TRUE)) {
            $status = 'all';
        }
        $search = trim((string) $this->input->get('search', TRUE));
        if (mb_strlen($search) > 120) {
            $search = mb_substr($search, 0, 120);
        }
        $page = max(1, (int) $this->input->get('page'));
        $limit = 30;
        $offset = ($page - 1) * $limit;
        $total = $this->sek_contact_model->total($status, $search);
        $rows = $this->sek_contact_model->paginate($status, $search, $limit, $offset);

        $this->render_admin('admin/contact/index', 'sek_contact_messages_heading', '/admin/ops/contact-messages', array(
            'contact_rows' => $rows,
            'contact_filter' => $status,
            'contact_search' => $search,
            'contact_total' => $total,
            'contact_page' => $page,
            'contact_pages' => max(1, (int) ceil($total / $limit)),
            'contact_can_update' => $this->has_admin_access_code('sek_contact_messages_update'),
            'contact_status' => (string) $this->session->flashdata('admin_contact_status'),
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

    public function status($message_id = 0)
    {
        if (!$this->access_allowed('sek_contact_messages_update') || !$this->require_post()) {
            return;
        }
        $row = $this->sek_contact_model->find($message_id);
        if ($row === NULL) {
            show_404();
            return;
        }
        $status = (string) $this->input->post('status', TRUE);
        $this->sek_contact_model->set_status((int) $message_id, $status);
        $this->session->set_flashdata('admin_contact_status', 'updated');
        redirect('/admin/ops/contact-messages');
    }

    public function delete($message_id = 0)
    {
        if (!$this->access_allowed('sek_contact_messages_update') || !$this->require_post()) {
            return;
        }
        $row = $this->sek_contact_model->find($message_id);
        if ($row === NULL) {
            show_404();
            return;
        }
        $this->sek_contact_model->delete((int) $message_id);
        $this->session->set_flashdata('admin_contact_status', 'deleted');
        redirect('/admin/ops/contact-messages');
    }
}
