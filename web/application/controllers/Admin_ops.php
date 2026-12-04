<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'controllers/Admin.php';

/**
 * Operational tools for the Sekitarin app: orders, AI queue, push queue,
 * calls/diagnostics, reviews, media, app releases and broadcasts.
 */
class Admin_ops extends Admin
{
    private $per_page = 30;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('sek_media_model');
    }

    private function access($menu, $access = '')
    {
        if (!$this->has_admin_menu_code($menu)
            || ($access !== '' && !$this->has_admin_access_code($access))) {
            $this->output->set_status_header(403);
            $this->render_admin('admin/user/access_denied', $menu . '_heading', '/admin/ops/overview', array());
            return FALSE;
        }
        return TRUE;
    }

    private function require_post()
    {
        if (strtoupper((string) $this->input->method(TRUE)) !== 'POST') {
            $this->output->set_status_header(405);
            return FALSE;
        }
        return TRUE;
    }

    private function user_id()
    {
        return isset($this->current_user['user_id']) ? (int) $this->current_user['user_id'] : NULL;
    }

    private function page()
    {
        return max(1, (int) $this->input->get('page', TRUE));
    }

    private function search()
    {
        $search = trim((string) $this->input->get('search', TRUE));
        return mb_strlen($search) > 120 ? mb_substr($search, 0, 120) : $search;
    }

    // ---------------------------------------------------------------- overview

    public function ops_overview()
    {
        if (!$this->access('sek_overview')) {
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $today = gmdate('Y-m-d') . ' 00:00:00';
        $count = function ($table, $where = NULL) {
            if (!$this->db->table_exists($table)) {
                return 0;
            }
            if (is_array($where)) {
                foreach ($where as $field => $value) {
                    if ($value === NULL) {
                        $this->db->where($field . ' IS NULL', NULL, FALSE);
                    } else {
                        $this->db->where($field, $value);
                    }
                }
            }
            return (int) $this->db->count_all_results($table);
        };
        $revenue = 0;
        if ($this->db->table_exists('sek_chat_order')) {
            $row = $this->db->select('COALESCE(SUM(COALESCE(driver_price, requester_price, 0)),0) AS total', FALSE)
                ->where('status', 'selesai')
                ->where('finished_at >=', $today)
                ->get('sek_chat_order')->row_array();
            $revenue = is_array($row) ? (int) $row['total'] : 0;
        }
        $recent = $this->db->table_exists('sek_chat_order')
            ? $this->db->order_by('order_id', 'DESC')->limit(8)->get('sek_chat_order')->result_array()
            : array();
        $this->render_admin('admin/ops/overview', 'sek_overview_heading', '/admin/ops/overview', array(
            'ops_counts' => array(
                'users' => $count('sek_user', array('status' => 'active')),
                'accounts' => $count('sek_account', array('status' => 'active')),
                'identity_verified' => $count('sek_user', array('identity_status' => 'verified')),
                'business_approved' => $count('sek_account', array('business_verify_status' => 'approved')),
                'pending_identity' => $count('sek_verification', array('status' => 'pending')),
                'pending_business' => $count('sek_account', array('business_verify_status' => 'pending')),
                'orders_today' => $this->db->where('created_at >=', $today)->count_all_results('sek_chat_order'),
                'orders_active' => $this->db->where_in('status', array('mengirim', 'terkirim', 'ditawar', 'disetujui', 'batal_diminta'))
                    ->count_all_results('sek_chat_order'),
                'revenue_today' => $revenue,
                'gps_blocks' => $this->db->where('location_block_until >', $now)->count_all_results('sek_account'),
                'ai_pending' => $count('sek_job_queue', array('status' => 'pending')),
                'push_failed' => $count('sek_push_queue', array('status' => 'failed')),
            ),
            'ops_recent_orders' => $recent,
        ));
    }

    // ------------------------------------------------------------------ orders

    public function ops_orders()
    {
        if (!$this->access('sek_orders')) {
            return;
        }
        $status = (string) $this->input->get('status', TRUE);
        $allowed = array('', 'mengirim', 'terkirim', 'ditawar', 'disetujui', 'batal_diminta', 'dibatalkan', 'selesai');
        if (!in_array($status, $allowed, TRUE)) {
            $status = '';
        }
        $search = $this->search();
        $page = $this->page();
        $this->db->select('o.*, ra.display_name AS requester_name, ra.handle AS requester_handle, '
                . 'da.display_name AS driver_name, da.handle AS driver_handle, da.vehicle_plate')
            ->from('sek_chat_order o')
            ->join('sek_account ra', 'ra.account_id = o.requester_account_id', 'left')
            ->join('sek_account da', 'da.account_id = o.driver_account_id', 'left');
        if ($status !== '') {
            $this->db->where('o.status', $status);
        }
        if ($search !== '') {
            $this->db->group_start()
                ->like('ra.display_name', $search)
                ->or_like('ra.handle', $search)
                ->or_like('da.display_name', $search)
                ->or_like('da.handle', $search)
                ->or_like('o.end_label', $search)
                ->group_end();
        }
        $total = (int) $this->db->count_all_results('', FALSE);
        $rows = $this->db->order_by('o.order_id', 'DESC')
            ->limit($this->per_page, max(0, ($page - 1) * $this->per_page))
            ->get()->result_array();
        $this->render_admin('admin/ops/orders', 'sek_orders_heading', '/admin/ops/orders', array(
            'ops_rows' => $rows,
            'ops_status' => $status,
            'ops_search' => $search,
            'ops_total' => $total,
            'ops_page' => $page,
            'ops_pages' => max(1, (int) ceil($total / $this->per_page)),
            'ops_statuses' => array('mengirim', 'terkirim', 'ditawar', 'disetujui', 'batal_diminta', 'dibatalkan', 'selesai'),
        ));
    }

    public function ops_order($order_id = 0)
    {
        if (!$this->access('sek_orders')) {
            return;
        }
        $order = $this->db->select('o.*, ra.display_name AS requester_name, ra.handle AS requester_handle, ra.user_id AS requester_user_id, '
                . 'da.display_name AS driver_name, da.handle AS driver_handle, da.user_id AS driver_user_id, da.vehicle_plate, '
                . 'da.location_block_until')
            ->from('sek_chat_order o')
            ->join('sek_account ra', 'ra.account_id = o.requester_account_id', 'left')
            ->join('sek_account da', 'da.account_id = o.driver_account_id', 'left')
            ->where('o.order_id', (int) $order_id)
            ->limit(1)->get()->row_array();
        if (!is_array($order)) {
            show_404();
            return;
        }
        $this->render_admin('admin/ops/order_detail', 'sek_orders_heading', '/admin/ops/orders', array(
            'ops_order' => $order,
            'ops_can_update' => $this->has_admin_access_code('sek_orders_update'),
            'ops_status' => (string) $this->session->flashdata('admin_ops_status'),
        ));
    }

    public function ops_order_cancel($order_id = 0)
    {
        if (!$this->access('sek_orders', 'sek_orders_update') || !$this->require_post()) {
            return;
        }
        $order = $this->db->where('order_id', (int) $order_id)->limit(1)
            ->get('sek_chat_order')->row_array();
        if (!is_array($order)) {
            show_404();
            return;
        }
        if (!in_array((string) $order['status'], array('dibatalkan', 'selesai'), TRUE)) {
            $reason = trim((string) $this->input->post('reason', TRUE));
            $this->db->where('order_id', (int) $order['order_id'])->update('sek_chat_order', array(
                'status' => 'dibatalkan',
                'cancelled_by' => 'system',
                'cancel_reason' => $reason !== '' ? mb_substr($reason, 0, 255) : 'Dibatalkan admin',
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ));
            $this->load->library('sek_notifier');
            foreach (array_unique(array((int) $order['requester_user_id'])) as $user_id) {
                $this->sek_notifier->notify_user($user_id, 'order_cancelled', 'Order dibatalkan admin',
                    'Order #' . (int) $order['order_id'] . ' dibatalkan oleh admin.',
                    array('kind' => 'chat_order_cancelled', 'order_id' => (int) $order['order_id'],
                          'conversation_id' => (int) $order['conversation_id'], 'status' => 'dibatalkan'));
            }
        }
        $this->session->set_flashdata('admin_ops_status', 'cancelled');
        redirect('/admin/ops/orders/' . (int) $order_id);
    }

    // ---------------------------------------------------------------- AI queue

    public function ops_ai_queue()
    {
        if (!$this->access('sek_ai_queue')) {
            return;
        }
        $status = (string) $this->input->get('status', TRUE);
        if (!in_array($status, array('', 'pending', 'processing', 'done', 'failed', 'skipped'), TRUE)) {
            $status = '';
        }
        $page = $this->page();
        $this->db->from('sek_job_queue');
        if ($status !== '') {
            $this->db->where('status', $status);
        }
        $total = (int) $this->db->count_all_results('', FALSE);
        $rows = $this->db->order_by('job_id', 'DESC')
            ->limit($this->per_page, max(0, ($page - 1) * $this->per_page))
            ->get()->result_array();
        $this->render_admin('admin/ops/ai_queue', 'sek_ai_queue_heading', '/admin/ops/ai-queue', array(
            'ops_rows' => $rows,
            'ops_status' => $status,
            'ops_total' => $total,
            'ops_page' => $page,
            'ops_pages' => max(1, (int) ceil($total / $this->per_page)),
            'ops_can_update' => $this->has_admin_access_code('sek_ai_queue_update'),
        ));
    }

    public function ops_ai_retry($job_id = 0)
    {
        if (!$this->access('sek_ai_queue', 'sek_ai_queue_update') || !$this->require_post()) {
            return;
        }
        $this->db->where('job_id', (int) $job_id)->update('sek_job_queue', array(
            'status' => 'pending',
            'available_at' => gmdate('Y-m-d H:i:s'),
            'locked_by' => NULL,
            'locked_at' => NULL,
        ));
        redirect('/admin/ops/ai-queue');
    }

    // -------------------------------------------------------------- push queue

    public function ops_push_queue()
    {
        if (!$this->access('sek_push_queue')) {
            return;
        }
        $status = (string) $this->input->get('status', TRUE);
        if (!in_array($status, array('', 'pending', 'sent', 'failed', 'skipped'), TRUE)) {
            $status = '';
        }
        $page = $this->page();
        $this->db->select('q.*, u.display_name, u.email')
            ->from('sek_push_queue q')
            ->join('sek_user u', 'u.user_id = q.user_id', 'left');
        if ($status !== '') {
            $this->db->where('q.status', $status);
        }
        $total = (int) $this->db->count_all_results('', FALSE);
        $rows = $this->db->order_by('q.queue_id', 'DESC')
            ->limit($this->per_page, max(0, ($page - 1) * $this->per_page))
            ->get()->result_array();
        $this->render_admin('admin/ops/push_queue', 'sek_push_queue_heading', '/admin/ops/push-queue', array(
            'ops_rows' => $rows,
            'ops_status' => $status,
            'ops_total' => $total,
            'ops_page' => $page,
            'ops_pages' => max(1, (int) ceil($total / $this->per_page)),
            'ops_can_update' => $this->has_admin_access_code('sek_push_queue_update'),
        ));
    }

    public function ops_push_retry($queue_id = 0)
    {
        if (!$this->access('sek_push_queue', 'sek_push_queue_update') || !$this->require_post()) {
            return;
        }
        $this->db->where('queue_id', (int) $queue_id)->update('sek_push_queue', array(
            'status' => 'pending',
            'next_attempt_at' => gmdate('Y-m-d H:i:s'),
            'last_error' => NULL,
        ));
        redirect('/admin/ops/push-queue');
    }

    // ------------------------------------------------------------------- calls

    public function ops_calls()
    {
        if (!$this->access('sek_calls')) {
            return;
        }
        $status = (string) $this->input->get('status', TRUE);
        if (!in_array($status, array('', 'ringing', 'answered', 'declined', 'missed', 'canceled', 'ended', 'active'), TRUE)) {
            $status = '';
        }
        $page = $this->page();
        $this->db->select('c.*, cu.display_name AS caller_name, du.display_name AS callee_name, cu.email AS caller_email, du.email AS callee_email')
            ->from('sek_call c')
            ->join('sek_user cu', 'cu.user_id = c.caller_user_id', 'left')
            ->join('sek_user du', 'du.user_id = c.callee_user_id', 'left');
        if ($status !== '') {
            $this->db->where('c.status', $status);
        }
        $total = (int) $this->db->count_all_results('', FALSE);
        $rows = $this->db->order_by('c.call_id', 'DESC')
            ->limit($this->per_page, max(0, ($page - 1) * $this->per_page))
            ->get()->result_array();
        $debug_total = $this->db->count_all_results('sek_call_debug');
        $this->render_admin('admin/ops/calls', 'sek_calls_heading', '/admin/ops/calls', array(
            'ops_rows' => $rows,
            'ops_status' => $status,
            'ops_total' => $total,
            'ops_page' => $page,
            'ops_pages' => max(1, (int) ceil($total / $this->per_page)),
            'ops_debug_total' => $debug_total,
            'ops_can_update' => $this->has_admin_access_code('sek_calls_update'),
        ));
    }

    public function ops_call_debug()
    {
        if (!$this->access('sek_calls')) {
            return;
        }
        $room = trim((string) $this->input->get('room', TRUE));
        $this->db->from('sek_call_debug');
        if ($room !== '') {
            $this->db->where('room', $room);
        }
        $rows = $this->db->order_by('debug_id', 'DESC')->limit(200)->get()->result_array();
        $this->render_admin('admin/ops/call_debug', 'sek_calls_heading', '/admin/ops/calls', array(
            'ops_rows' => $rows,
            'ops_room' => $room,
        ));
    }

    public function ops_call_debug_purge()
    {
        if (!$this->access('sek_calls', 'sek_calls_update') || !$this->require_post()) {
            return;
        }
        $days = max(1, min(90, (int) $this->input->post('days', TRUE)));
        $cutoff = gmdate('Y-m-d H:i:s', time() - ($days * 86400));
        $this->db->where('created_at <', $cutoff)->delete('sek_call_debug');
        redirect('/admin/ops/calls');
    }

    // ----------------------------------------------------------------- reviews

    public function ops_reviews()
    {
        if (!$this->access('sek_reviews')) {
            return;
        }
        $filter = (string) $this->input->get('filter', TRUE);
        if (!in_array($filter, array('', 'visible', 'hidden'), TRUE)) {
            $filter = '';
        }
        $page = $this->page();
        $this->db->select('r.*, a.display_name AS account_name, a.handle AS account_handle, u.display_name AS author_name, u.email AS author_email')
            ->from('sek_review r')
            ->join('sek_account a', 'a.account_id = r.account_id', 'left')
            ->join('sek_user u', 'u.user_id = r.user_id', 'left');
        if ($filter === 'visible') {
            $this->db->where('r.hidden_at IS NULL', NULL, FALSE);
        } elseif ($filter === 'hidden') {
            $this->db->where('r.hidden_at IS NOT NULL', NULL, FALSE);
        }
        $total = (int) $this->db->count_all_results('', FALSE);
        $rows = $this->db->order_by('r.review_id', 'DESC')
            ->limit($this->per_page, max(0, ($page - 1) * $this->per_page))
            ->get()->result_array();
        $this->render_admin('admin/ops/reviews', 'sek_reviews_heading', '/admin/ops/reviews', array(
            'ops_rows' => $rows,
            'ops_status' => $filter,
            'ops_total' => $total,
            'ops_page' => $page,
            'ops_pages' => max(1, (int) ceil($total / $this->per_page)),
            'ops_can_update' => $this->has_admin_access_code('sek_reviews_update'),
        ));
    }

    public function ops_review_toggle($review_id = 0)
    {
        if (!$this->access('sek_reviews', 'sek_reviews_update') || !$this->require_post()) {
            return;
        }
        $review = $this->db->where('review_id', (int) $review_id)->limit(1)
            ->get('sek_review')->row_array();
        if (is_array($review)) {
            $hide = empty($review['hidden_at']);
            $this->db->where('review_id', (int) $review_id)->update('sek_review', array(
                'hidden_at' => $hide ? gmdate('Y-m-d H:i:s') : NULL,
                'hidden_by' => $hide ? $this->user_id() : NULL,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ));
        }
        redirect('/admin/ops/reviews');
    }

    // ------------------------------------------------------------------- media

    public function ops_media()
    {
        if (!$this->access('sek_media_admin')) {
            return;
        }
        $purpose = (string) $this->input->get('purpose', TRUE);
        if (!in_array($purpose, array('', 'avatar', 'cover', 'post', 'chat', 'document'), TRUE)) {
            $purpose = '';
        }
        $orphans = $this->input->get('orphan', TRUE) === '1';
        $page = $this->page();
        $this->db->select('m.*, u.display_name AS owner_name, u.email AS owner_email')
            ->from('sek_media m')
            ->join('sek_user u', 'u.user_id = m.owner_user_id', 'left');
        if ($purpose !== '') {
            $this->db->where('m.purpose', $purpose);
        }
        if ($orphans) {
            $this->db->where('NOT EXISTS (SELECT 1 FROM sek_account a WHERE a.avatar_media_id = m.media_id OR a.cover_media_id = m.media_id)'
                . ' AND NOT EXISTS (SELECT 1 FROM sek_post_media pm WHERE pm.media_id = m.media_id)'
                . ' AND NOT EXISTS (SELECT 1 FROM sek_message msg WHERE msg.media_id = m.media_id)'
                . ' AND NOT EXISTS (SELECT 1 FROM sek_account ba WHERE ba.stnk_media_id = m.media_id'
                . ' OR ba.vehicle_photo_media_id = m.media_id OR ba.vehicle_selfie_media_id = m.media_id)', NULL, FALSE);
        }
        $total = (int) $this->db->count_all_results('', FALSE);
        $rows = $this->db->order_by('m.media_id', 'DESC')
            ->limit($this->per_page, max(0, ($page - 1) * $this->per_page))
            ->get()->result_array();
        $stats = $this->db->select('COUNT(*) AS total, COALESCE(SUM(size_bytes),0) AS bytes', FALSE)
            ->get('sek_media')->row_array();
        $this->render_admin('admin/ops/media', 'sek_media_admin_heading', '/admin/ops/media', array(
            'ops_rows' => $rows,
            'ops_status' => $purpose,
            'ops_orphans' => $orphans,
            'ops_total' => $total,
            'ops_page' => $page,
            'ops_pages' => max(1, (int) ceil($total / $this->per_page)),
            'ops_stats' => is_array($stats) ? $stats : array('total' => 0, 'bytes' => 0),
            'ops_can_update' => $this->has_admin_access_code('sek_media_admin_update'),
        ));
    }

    public function ops_media_delete($media_id = 0)
    {
        if (!$this->access('sek_media_admin', 'sek_media_admin_update') || !$this->require_post()) {
            return;
        }
        $media = $this->sek_media_model->find((int) $media_id);
        if (is_array($media)
            && (int) $this->sek_media_model->referenced_count((int) $media_id) === 0) {
            $root = realpath(FCPATH . 'data/sekitar-media');
            $file = realpath(FCPATH . (string) $media['path']);
            if ($root !== FALSE && $file !== FALSE
                && strpos($file, $root . DIRECTORY_SEPARATOR) === 0 && is_file($file)) {
                @unlink($file);
            }
            $this->sek_media_model->delete((int) $media_id);
        }
        redirect('/admin/ops/media');
    }

    // --------------------------------------------------------------- app release

    public function ops_release()
    {
        if (!$this->access('sek_app_release')) {
            return;
        }
        $path = FCPATH . 'data/app/latest.json';
        $latest = array();
        if (is_file($path)) {
            $decoded = json_decode((string) file_get_contents($path), TRUE);
            if (is_array($decoded)) {
                $latest = $decoded;
            }
        }
        $this->render_admin('admin/ops/release', 'sek_app_release_heading', '/admin/ops/release', array(
            'ops_latest' => $latest,
            'ops_apk_exists' => is_file(FCPATH . 'data/app/sekitar.apk'),
            'ops_apk_size' => is_file(FCPATH . 'data/app/sekitar.apk') ? (int) filesize(FCPATH . 'data/app/sekitar.apk') : 0,
            'ops_can_update' => $this->has_admin_access_code('sek_app_release_update'),
            'ops_status' => (string) $this->session->flashdata('admin_ops_status'),
            'ops_error' => (string) $this->session->flashdata('admin_ops_error'),
        ));
    }

    public function ops_release_publish()
    {
        if (!$this->access('sek_app_release', 'sek_app_release_update') || !$this->require_post()) {
            return;
        }
        $version = trim((string) $this->input->post('version', TRUE));
        $build = (int) $this->input->post('build', TRUE);
        $notes = trim((string) $this->input->post('notes', TRUE));
        if (!preg_match('/^\d+\.\d+\.\d+$/', $version) || $build <= 0) {
            $this->session->set_flashdata('admin_ops_error', 'invalid_meta');
            redirect('/admin/ops/release');
            return;
        }
        $apk_path = FCPATH . 'data/app/sekitar.apk';
        if (!empty($_FILES['apk']['name'])) {
            if ((int) $_FILES['apk']['error'] !== UPLOAD_ERR_OK) {
                $this->session->set_flashdata('admin_ops_error', 'upload_failed');
                redirect('/admin/ops/release');
                return;
            }
            $tmp = (string) $_FILES['apk']['tmp_name'];
            $size = (int) $_FILES['apk']['size'];
            $head = (string) file_get_contents($tmp, FALSE, NULL, 0, 2);
            if (strtolower((string) $_FILES['apk']['name']) === ''
                || !str_ends_with(strtolower((string) $_FILES['apk']['name']), '.apk')
                || $size <= 0 || $size > 120 * 1024 * 1024 || $head !== 'PK') {
                $this->session->set_flashdata('admin_ops_error', 'invalid_apk');
                redirect('/admin/ops/release');
                return;
            }
            @unlink($apk_path);
            if (!move_uploaded_file($tmp, $apk_path)) {
                $this->session->set_flashdata('admin_ops_error', 'upload_failed');
                redirect('/admin/ops/release');
                return;
            }
            @chmod($apk_path, 0644);
        }
        if (!is_file($apk_path)) {
            $this->session->set_flashdata('admin_ops_error', 'no_apk');
            redirect('/admin/ops/release');
            return;
        }
        $manifest = array(
            'version' => $version,
            'build' => $build,
            'notes' => mb_substr($notes, 0, 1000),
            'url' => '/api/v1/app/download',
            'published_at' => gmdate('Y-m-d\TH:i:s\Z'),
            'size' => (int) filesize($apk_path),
            'sha256' => hash_file('sha256', $apk_path),
        );
        $latest_path = FCPATH . 'data/app/latest.json';
        @unlink($latest_path);
        file_put_contents($latest_path, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        @chmod($latest_path, 0644);
        $this->session->set_flashdata('admin_ops_status', 'published');
        redirect('/admin/ops/release');
    }

    // --------------------------------------------------------------- broadcast

    public function ops_broadcast()
    {
        if (!$this->access('sek_broadcast')) {
            return;
        }
        $this->render_admin('admin/ops/broadcast', 'sek_broadcast_heading', '/admin/ops/broadcast', array(
            'ops_can_update' => $this->has_admin_access_code('sek_broadcast_update'),
            'ops_status' => (string) $this->session->flashdata('admin_ops_status'),
            'ops_sent' => (int) $this->session->flashdata('admin_ops_sent'),
        ));
    }

    public function ops_broadcast_send()
    {
        if (!$this->access('sek_broadcast', 'sek_broadcast_update') || !$this->require_post()) {
            return;
        }
        $title = trim((string) $this->input->post('title', TRUE));
        $body = trim((string) $this->input->post('body', TRUE));
        $audience = (string) $this->input->post('audience', TRUE);
        if (!in_array($audience, array('all', 'drivers', 'personal'), TRUE)) {
            $audience = 'all';
        }
        if ($title === '' || $body === '') {
            $this->session->set_flashdata('admin_ops_status', 'invalid');
            redirect('/admin/ops/broadcast');
            return;
        }
        $this->db->select('u.user_id')->from('sek_user u')->where('u.status', 'active');
        if ($audience === 'drivers') {
            $this->db->where("EXISTS (SELECT 1 FROM sek_account a WHERE a.user_id = u.user_id AND (a.type_code LIKE 'driver_%' OR a.type_code = 'courier') AND a.status = 'active')", NULL, FALSE);
        } elseif ($audience === 'personal') {
            $this->db->where("EXISTS (SELECT 1 FROM sek_account a WHERE a.user_id = u.user_id AND a.type_code = 'personal' AND a.status = 'active')", NULL, FALSE);
        }
        $users = $this->db->limit(1000)->get()->result_array();
        $this->load->library('sek_notifier');
        foreach ($users as $row) {
            $this->sek_notifier->notify_user((int) $row['user_id'], 'broadcast',
                mb_substr($title, 0, 150), mb_substr($body, 0, 500), array('kind' => 'broadcast'));
        }
        $this->session->set_flashdata('admin_ops_status', 'sent');
        $this->session->set_flashdata('admin_ops_sent', count($users));
        redirect('/admin/ops/broadcast');
    }
}
