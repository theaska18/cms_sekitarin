<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'controllers/Admin.php';

/**
 * Operational tools: orders, AI/push queues, calls, reviews, media, releases
 * and broadcasts. List pages use the shared filter panel + server-side
 * DataTables (same layout as the property list).
 */
class Admin_ops extends Admin
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('sek_media_model');
        $this->load->library(array('finance_filter_panel', 'finance_list_table', 'datatable_server'));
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

    private function esc($value)
    {
        return html_escape((string) $value);
    }

    private function dt_csrf_field()
    {
        return '<input type="hidden" name="' . $this->esc($this->security->get_csrf_token_name())
            . '" value="' . $this->esc($this->security->get_csrf_hash()) . '">';
    }

    private function filter_config($target, array $fields, $date = TRUE)
    {
        return $this->finance_filter_panel->config(array(
            'date' => $date,
            'date_preset' => 'none',
            'date_fields' => $date
                ? array(array('key' => 'created', 'label_key' => 'sek_filter_created', 'default' => FALSE))
                : array(),
            'status_preset' => 'none',
            'flag' => FALSE,
            'export' => FALSE,
            'target' => $target,
            'field_filters' => $fields,
        ));
    }

    private function apply_date($filters, $alias, $column = 'created_at')
    {
        $range = isset($filters['date_ranges']['created']) ? $filters['date_ranges']['created'] : NULL;
        if (!is_array($range)) {
            return;
        }
        if (!empty($range['start'])) {
            $this->db->where($alias . $column . ' >=', $range['start'] . ' 00:00:00');
        }
        if (!empty($range['end'])) {
            $this->db->where($alias . $column . ' <=', $range['end'] . ' 23:59:59');
        }
    }

    private function field($filters, $name)
    {
        return isset($filters['fields'][$name]) ? trim((string) $filters['fields'][$name]) : '';
    }

    private function range($filters, $name)
    {
        $value = isset($filters['fields'][$name]) ? $filters['fields'][$name] : array();
        return array(
            'min' => isset($value['min']) ? trim((string) $value['min']) : '',
            'max' => isset($value['max']) ? trim((string) $value['max']) : '',
        );
    }

    private function status_label($value)
    {
        $map = array(
            'mengirim' => 'Mengirim', 'terkirim' => 'Terkirim', 'ditawar' => 'Ditawar',
            'disetujui' => 'Disetujui', 'batal_diminta' => 'Minta batal',
            'dibatalkan' => 'Dibatalkan', 'selesai' => 'Selesai',
            'pending' => 'Pending', 'processing' => 'Processing', 'done' => 'Done',
            'failed' => 'Failed', 'skipped' => 'Skipped', 'sent' => 'Sent',
            'ringing' => 'Ringing', 'answered' => 'Answered', 'declined' => 'Declined',
            'missed' => 'Missed', 'canceled' => 'Canceled', 'ended' => 'Ended',
            'active' => 'Active', 'ready' => 'Ready', 'rejected' => 'Rejected',
        );
        return isset($map[(string) $value]) ? $map[(string) $value] : (string) $value;
    }

    private function badge($value)
    {
        $value = (string) $value;
        $good = array('selesai', 'done', 'sent', 'answered', 'ready', 'ended');
        $bad = array('dibatalkan', 'failed', 'declined', 'missed', 'canceled', 'rejected');
        $warn = array('mengirim', 'terkirim', 'ditawar', 'batal_diminta', 'pending', 'processing', 'ringing', 'active');
        $class = 'border-slate-200 bg-slate-50 text-slate-700';
        if (in_array($value, $good, TRUE)) {
            $class = 'border-emerald-200 bg-emerald-50 text-emerald-800';
        } elseif (in_array($value, $bad, TRUE)) {
            $class = 'border-rose-200 bg-rose-50 text-rose-800';
        } elseif (in_array($value, $warn, TRUE)) {
            $class = 'border-amber-200 bg-amber-50 text-amber-800';
        }
        return '<span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold ' . $class . '">'
            . $this->esc($this->status_label($value)) . '</span>';
    }

    /**
     * Property-style three-dot action menu. Items are ready-made <a>/<button>
     * HTML strings (already escaped by the caller).
     */
    private function action_menu($id, array $items)
    {
        if (!$items) {
            return '<span class="text-xs text-slate-400">—</span>';
        }
        $menuId = 'ops-actions-menu-' . preg_replace('/[^a-z0-9_-]/i', '', (string) $id);
        $dots = '<svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true" class="h-5 w-5"><circle cx="10" cy="4" r="1.6"/><circle cx="10" cy="10" r="1.6"/><circle cx="10" cy="16" r="1.6"/></svg>';
        $html = '<div class="relative inline-flex"><button type="button" data-ops-actions-toggle aria-label="Aksi" aria-haspopup="menu" aria-expanded="false" aria-controls="' . $menuId . '" class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-slate-600 transition hover:bg-slate-100 hover:text-slate-950 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">' . $dots . '</button>';
        $html .= '<div id="' . $menuId . '" data-ops-actions-menu hidden role="menu" class="fixed z-[60] mt-1 w-44 rounded-xl border border-slate-200 bg-white p-1.5 text-left shadow-lg">';
        foreach ($items as $item) {
            $html .= $item;
        }
        $html .= '</div></div>';
        return $html;
    }

    private function action_item($inner, $extraClass = 'text-slate-700 hover:bg-slate-50 focus:bg-slate-50')
    {
        return $inner;
    }

    private function dt_language()
    {
        $labels = $this->lang->language;
        $label = function ($key, $fallback) use ($labels) {
            return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $fallback;
        };
        return array(
            'emptyTable' => $label('property_dt_empty', 'No data'),
            'info' => $label('property_dt_info', 'Showing _START_ to _END_ of _TOTAL_ entries'),
            'infoEmpty' => $label('property_dt_info_empty', 'Showing 0 entries'),
            'infoFiltered' => $label('property_dt_info_filtered', '(filtered from _MAX_ total)'),
            'lengthMenu' => $label('property_dt_length', '_MENU_ per page'),
            'loadingRecords' => $label('property_dt_loading', 'Loading…'),
            'processing' => $label('property_dt_processing', 'Loading…'),
            'search' => $label('property_dt_search', 'Search'),
            'zeroRecords' => $label('property_dt_zero', 'No matching records'),
            'paginate' => array(
                'first' => $label('property_dt_first', 'First'),
                'last' => $label('property_dt_last', 'Last'),
                'next' => $label('property_next', 'Next'),
                'previous' => $label('property_previous', 'Previous'),
            ),
        );
    }

    private function render_list($view, $heading_key, $path, $config, array $headers, array $columns, $ajax, array $extra = array())
    {
        $this->render_admin($view, $heading_key, $path, array_merge(array(
            'ops_filter_config' => $config,
            'ops_headers' => $headers,
            'ops_columns' => $columns,
            'ops_ajax' => $ajax,
            'ops_table_id' => 'ops-data-table',
            'ops_dt_language' => $this->dt_language(),
            'ops_dt_order' => array(0, 'desc'),
        ), $extra));
    }

    // --------------------------------------------------------------- locations

    private function locations_config()
    {
        return $this->filter_config('#ops-data-table', array(
            array('type' => 'select', 'name' => 'located', 'label' => 'Lokasi', 'options' => array(
                '1' => 'Ada', '0' => 'Belum ada',
            )),
            array('type' => 'select', 'name' => 'mode', 'label' => 'Mode lokasi', 'options' => array(
                'fixed' => 'Fixed', 'realtime' => 'Realtime',
            )),
        ), FALSE);
    }

    private function locations_query($filters, $search = '', $length = NULL, $start = 0, $order = 'last_seen', $direction = 'DESC')
    {
        $this->db->select('a.account_id, a.display_name, a.handle, a.type_code, a.location_mode, a.status, '
                . 'u.user_id, u.display_name AS owner_name, u.email, l.source, l.address, l.updated_at, '
                . "COALESCE(l.updated_at, '1970-01-01'::timestamp) AS last_seen, "
                . 'CASE WHEN l.location IS NULL THEN NULL ELSE ST_Y(l.location) END AS lat, '
                . 'CASE WHEN l.location IS NULL THEN NULL ELSE ST_X(l.location) END AS lng', FALSE)
            ->from('sek_account a')
            ->join('sek_user u', 'u.user_id = a.user_id', 'left')
            ->join('sek_account_location l', 'l.account_id = a.account_id', 'left')
            ->where('a.type_code', 'personal');
        $this->apply_date($filters, 'l.', 'updated_at');
        $located = $this->field($filters, 'located');
        if ($located === '1') {
            $this->db->where('l.location IS NOT NULL', NULL, FALSE);
        } elseif ($located === '0') {
            $this->db->where('l.location IS NULL', NULL, FALSE);
        }
        $mode = $this->field($filters, 'mode');
        if ($mode !== '') {
            $this->db->where('a.location_mode', $mode);
        }
        if ($search !== '') {
            $this->db->group_start()
                ->like('a.display_name', $search)->or_like('a.handle', $search)
                ->or_like('u.display_name', $search)->or_like('u.email', $search)
                ->group_end();
        }
        if ($length === NULL) {
            return (int) $this->db->count_all_results();
        }
        return $this->db->order_by($order, $direction)
            ->limit((int) $length, (int) $start)->get()->result_array();
    }

    public function ops_locations()
    {
        if (!$this->access('sek_locations')) {
            return;
        }
        $this->render_list('admin/ops/locations', 'sek_locations_heading', '/admin/ops/locations',
            $this->locations_config(),
            array('Pengguna', 'Koordinat', 'Sumber', 'Terakhir update', ''),
            array(
                array('data' => 'user_html', 'name' => 'a.display_name', 'type' => 'html', 'className' => 'px-3 py-3 text-xs'),
                array('data' => 'coords_html', 'name' => 'last_seen', 'type' => 'html', 'orderable' => FALSE, 'className' => 'px-3 py-3 text-xs'),
                array('data' => 'source', 'name' => 'l.source', 'className' => 'px-3 py-3 text-xs'),
                array('data' => 'updated_html', 'name' => 'last_seen', 'type' => 'html', 'className' => 'whitespace-nowrap px-3 py-3 text-xs'),
                array('data' => 'actions_html', 'name' => 'a.account_id', 'type' => 'html', 'orderable' => FALSE, 'className' => 'px-3 py-3 text-right'),
            ), '/admin/ops/locations/data', array('ops_dt_order' => array(3, 'desc')));
    }

    public function ops_locations_data()
    {
        if (!$this->has_admin_menu_code('sek_locations')) {
            $this->datatable_server->error(403);
            return;
        }
        $filters = $this->finance_filter_panel->filters($this->locations_config());
        $columns = array(0 => 'a.display_name', 2 => 'l.source', 3 => 'last_seen');
        $this->datatable_server->respond(
            $columns,
            function () use ($filters) { return $this->locations_query($filters); },
            function ($search) use ($filters) { return $this->locations_query($filters, $search); },
            function ($search, $length, $start, $order, $direction) use ($filters) {
                $rows = $this->locations_query($filters, $search, $length, $start, $order, $direction);
                $now = time();
                foreach ($rows as &$row) {
                    $row['user_html'] = '<div class="font-medium text-slate-900">' . $this->esc($row['display_name'] ?? '-')
                        . '</div><div class="text-slate-400">@' . $this->esc($row['handle'] ?? '') . ' · '
                        . $this->esc($row['email'] ?? '') . '</div>';
                    if ($row['lat'] === NULL || $row['lng'] === NULL) {
                        $row['coords_html'] = '<span class="text-slate-400">Belum ada lokasi</span>';
                        $row['actions_html'] = '<span class="text-slate-300">—</span>';
                    } else {
                        $lat = (float) $row['lat'];
                        $lng = (float) $row['lng'];
                        $coords = number_format($lat, 5, '.', '') . ', ' . number_format($lng, 5, '.', '');
                        $row['coords_html'] = '<span class="font-mono">' . $this->esc($coords) . '</span>';
                        $row['actions_html'] = '<a class="underline" target="_blank" rel="noopener" '
                            . 'href="https://www.google.com/maps?q=' . $lat . ',' . $lng . '">Buka peta</a>';
                    }
                    if (!empty($row['updated_at'])) {
                        $stamp = strtotime($row['updated_at'] . ' UTC');
                        $mins = $stamp ? max(0, (int) floor(($now - $stamp) / 60)) : 0;
                        $relative = $mins < 1 ? 'baru saja'
                            : ($mins < 60 ? $mins . ' mnt lalu'
                            : ($mins < 1440 ? (int) floor($mins / 60) . ' j lalu'
                            : (int) floor($mins / 1440) . ' h lalu'));
                        $row['updated_html'] = '<div>' . $this->esc($row['updated_at']) . ' UTC</div>'
                            . '<div class="text-slate-400">' . $this->esc($relative) . '</div>';
                    } else {
                        $row['updated_html'] = '<span class="text-slate-400">Belum pernah</span>';
                    }
                }
                unset($row);
                return $rows;
            },
            array('max_length' => 500, 'default_order' => 'last_seen')
        );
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
                    $this->db->where($field, $value);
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
            'ops_finance' => $this->finance_summary(),
        ));
    }

    // ----------------------------------------------------------- finance cards

    /**
     * Cash view: what Duitku holds, what users can still withdraw, what is
     * already queued for payout, and the commission left after both.
     */
    private function finance_summary()
    {
        $summary = array(
            'duitku' => 0,
            'duitku_live' => FALSE,
            'user_available' => 0,
            'payout_processing' => 0,
            'payout_paid' => 0,
            'commission' => 0,
            'ledger_commission' => 0,
        );
        if (!$this->db->table_exists('sek_payment')) {
            return $summary;
        }

        // Money that actually arrived from the payment gateway.
        $row = $this->db->select('COALESCE(SUM(amount),0) AS total', FALSE)
            ->where('status', 'paid')
            ->get('sek_payment')->row_array();
        $received = is_array($row) ? (int) $row['total'] : 0;

        // Money already transferred out; the rest is still at Duitku.
        if ($this->db->table_exists('sek_payout')) {
            $row = $this->db->select(
                "COALESCE(SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END),0) AS paid, "
                . "COALESCE(SUM(CASE WHEN status IN ('pending','processing','requested') THEN amount ELSE 0 END),0) AS processing",
                FALSE
            )->get('sek_payout')->row_array();
            $summary['payout_paid'] = is_array($row) ? (int) $row['paid'] : 0;
            $summary['payout_processing'] = is_array($row) ? (int) $row['processing'] : 0;
        }

        // Driver balance that has not been requested yet.
        if ($this->db->table_exists('sek_chat_order')) {
            $row = $this->db->select(
                'COALESCE(SUM(COALESCE(driver_price,requester_price,0) - platform_fee),0) AS total',
                FALSE
            )->where('status', 'selesai')
                ->where('payment_status', 'paid')
                ->where('payout_status', 'pending')
                ->get('sek_chat_order')->row_array();
            $summary['user_available'] = is_array($row) ? (int) $row['total'] : 0;
        }

        if ($this->db->table_exists('sek_ledger_entry')) {
            $row = $this->db->select(
                'COALESCE(SUM(credit),0) - COALESCE(SUM(debit),0) AS total', FALSE
            )->where('account_code', 'platform_revenue')
                ->get('sek_ledger_entry')->row_array();
            $summary['ledger_commission'] = is_array($row) ? (int) $row['total'] : 0;
        }

        $live = $this->duitku_balance();
        if ($live !== NULL) {
            $summary['duitku'] = (int) round($live);
            $summary['duitku_live'] = TRUE;
        } else {
            // No disbursement credentials: estimate the gateway cash position.
            $summary['duitku'] = $received - $summary['payout_paid'];
        }
        $summary['commission'] = $summary['duitku']
            - $summary['user_available']
            - $summary['payout_processing'];
        return $summary;
    }

    /**
     * Real Duitku balance, only available when the disbursement feature is
     * enabled. Cached for two minutes so the dashboard stays fast.
     */
    private function duitku_balance()
    {
        $user_id = trim((string) getenv('DUITKU_DISBURSEMENT_USER_ID'));
        $email = trim((string) getenv('DUITKU_DISBURSEMENT_EMAIL'));
        $secret = trim((string) getenv('DUITKU_DISBURSEMENT_SECRET_KEY'));
        if ($user_id === '' || $email === '' || $secret === '') {
            return NULL;
        }
        $cache_file = FCPATH . 'data/duitku_balance.json';
        if (is_file($cache_file)) {
            $cached = json_decode((string) @file_get_contents($cache_file), TRUE);
            if (is_array($cached) && isset($cached['at'], $cached['balance'])
                && time() - (int) $cached['at'] < 120) {
                return (float) $cached['balance'];
            }
        }
        $this->config->load('duitku', TRUE);
        $duitku = (array) $this->config->item('duitku');
        $base = ($duitku['duitku_env'] ?? 'sandbox') === 'production'
            ? 'https://passport.duitku.com/webapi/api/disbursement/checkbalance'
            : 'https://sandbox.duitku.com/webapi/api/disbursement/checkbalance';
        $timestamp = (int) round(microtime(true) * 1000);
        $payload = array(
            'userId' => (int) $user_id,
            'email' => $email,
            'timestamp' => $timestamp,
            'signature' => hash('sha256', $email . $timestamp . $secret),
        );
        $handle = curl_init($base);
        curl_setopt_array($handle, array(
            CURLOPT_POST => TRUE,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => array('Content-Type: application/json'),
            CURLOPT_RETURNTRANSFER => TRUE,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 6,
        ));
        $body = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);
        if ($body === FALSE || $status !== 200) {
            return NULL;
        }
        $decoded = json_decode((string) $body, TRUE);
        if (!is_array($decoded) || (string) ($decoded['responseCode'] ?? '') !== '00'
            || !isset($decoded['balance'])) {
            return NULL;
        }
        $balance = (float) $decoded['balance'];
        @file_put_contents($cache_file, json_encode(array(
            'at' => time(),
            'balance' => $balance,
        )));
        return $balance;
    }
    // ------------------------------------------------------------------ orders

    private function orders_config()
    {
        return $this->filter_config('#ops-data-table', array(
            array('type' => 'select', 'name' => 'status', 'label' => 'Status', 'options' => array(
                'mengirim' => 'Mengirim', 'terkirim' => 'Terkirim', 'ditawar' => 'Ditawar',
                'disetujui' => 'Disetujui', 'batal_diminta' => 'Minta batal',
                'dibatalkan' => 'Dibatalkan', 'selesai' => 'Selesai',
            )),
            array('type' => 'select', 'name' => 'mismatch', 'label' => 'Jarak beda', 'options' => array('1' => 'Ya', '0' => 'Tidak')),
            array('type' => 'select', 'name' => 'reported', 'label' => 'Tujuan dilaporkan', 'options' => array('1' => 'Ya', '0' => 'Tidak')),
            array('type' => 'text', 'name' => 'requester', 'label' => 'Pemesan'),
            array('type' => 'text', 'name' => 'driver', 'label' => 'Driver'),
            array('type' => 'text', 'name' => 'destination', 'label' => 'Tujuan'),
            array('type' => 'range', 'name' => 'price', 'label' => 'Harga'),
        ));
    }

    private function orders_query($filters, $search = '', $length = NULL, $start = 0, $order = 'o.order_id', $direction = 'DESC')
    {
        $this->db->select('o.*, ra.display_name AS requester_name, ra.handle AS requester_handle, '
                . 'da.display_name AS driver_name, da.handle AS driver_handle, da.vehicle_plate')
            ->from('sek_chat_order o')
            ->join('sek_account ra', 'ra.account_id = o.requester_account_id', 'left')
            ->join('sek_account da', 'da.account_id = o.driver_account_id', 'left');
        $this->apply_date($filters, 'o.');
        $status = $this->field($filters, 'status');
        if ($status !== '') {
            $this->db->where('o.status', $status);
        }
        $mismatch = $this->field($filters, 'mismatch');
        if ($mismatch !== '') {
            $this->db->where('o.route_mismatch', (int) $mismatch);
        }
        $reported = $this->field($filters, 'reported');
        if ($reported !== '') {
            $this->db->where('o.destination_reported', (int) $reported);
        }
        foreach (array('requester' => array('ra.display_name', 'ra.handle'),
                       'driver' => array('da.display_name', 'da.handle'),
                       'destination' => array('o.end_label'),) as $name => $columns) {
            $value = $this->field($filters, $name);
            if ($value !== '') {
                $this->db->group_start();
                foreach ($columns as $column) {
                    $this->db->or_like($column, $value);
                }
                $this->db->group_end();
            }
        }
        $price = $this->range($filters, 'price');
        if ($price['min'] !== '') {
            $this->db->where('COALESCE(o.driver_price, o.requester_price, 0) >=', (float) $price['min'], FALSE);
        }
        if ($price['max'] !== '') {
            $this->db->where('COALESCE(o.driver_price, o.requester_price, 0) <=', (float) $price['max'], FALSE);
        }
        if ($search !== '') {
            $this->db->group_start()
                ->like('ra.display_name', $search)->or_like('ra.handle', $search)
                ->or_like('da.display_name', $search)->or_like('da.handle', $search)
                ->or_like('o.end_label', $search)
                ->group_end();
        }
        if ($length === NULL) {
            return (int) $this->db->count_all_results();
        }
        return $this->db->order_by($order, $direction)
            ->limit((int) $length, (int) $start)->get()->result_array();
    }

    public function ops_orders()
    {
        if (!$this->access('sek_orders')) {
            return;
        }
        $config = $this->orders_config();
        $this->render_list('admin/ops/orders', 'sek_orders_heading', '/admin/ops/orders', $config,
            array('ID', 'Status', 'Pemesan', 'Driver', 'Rute', 'Jarak', 'Harga', 'Penanda', 'Dibuat', ''),
            array(
                array('data' => 'order_id', 'name' => 'o.order_id', 'className' => 'whitespace-nowrap px-3 py-3 font-mono text-xs'),
                array('data' => 'status_html', 'name' => 'o.status', 'type' => 'html', 'className' => 'whitespace-nowrap px-3 py-3'),
                array('data' => 'requester_html', 'name' => 'ra.display_name', 'type' => 'html', 'className' => 'px-3 py-3 text-xs'),
                array('data' => 'driver_html', 'name' => 'da.display_name', 'type' => 'html', 'className' => 'px-3 py-3 text-xs'),
                array('data' => 'route_html', 'name' => 'o.end_label', 'type' => 'html', 'className' => 'px-3 py-3 text-xs'),
                array('data' => 'distance_m', 'name' => 'o.distance_m', 'type' => 'km', 'className' => 'whitespace-nowrap px-3 py-3 text-xs'),
                array('data' => 'price_value', 'name' => 'COALESCE(o.driver_price, o.requester_price, 0)', 'type' => 'money', 'className' => 'whitespace-nowrap px-3 py-3 text-xs'),
                array('data' => 'flags_html', 'name' => 'o.route_mismatch', 'type' => 'html', 'orderable' => FALSE, 'className' => 'whitespace-nowrap px-3 py-3 text-xs'),
                array('data' => 'created_at', 'name' => 'o.created_at', 'className' => 'whitespace-nowrap px-3 py-3 text-xs'),
                array('data' => 'actions_html', 'name' => 'o.order_id', 'type' => 'html', 'orderable' => FALSE, 'className' => 'px-3 py-3 text-right'),
            ), '/admin/ops/orders/data');
    }

    public function ops_orders_data()
    {
        if (!$this->has_admin_menu_code('sek_orders')) {
            $this->datatable_server->error(403);
            return;
        }
        $config = $this->orders_config();
        $filters = $this->finance_filter_panel->filters($config);
        $columns = array(1 => 'o.order_id', 2 => 'o.status', 3 => 'ra.display_name', 4 => 'da.display_name',
            5 => 'o.end_label', 6 => 'o.distance_m', 7 => 'COALESCE(o.driver_price, o.requester_price, 0)', 9 => 'o.created_at');
        $this->datatable_server->respond(
            $columns,
            function () use ($filters) { return $this->orders_query($filters); },
            function ($search) use ($filters) { return $this->orders_query($filters, $search); },
            function ($search, $length, $start, $order, $direction) use ($filters) {
                $rows = $this->orders_query($filters, $search, $length, $start, $order, $direction);
                foreach ($rows as &$row) {
                    $price = $row['driver_price'] !== NULL ? (int) $row['driver_price'] : (int) ($row['requester_price'] ?? 0);
                    $flags = array();
                    if (!empty($row['route_mismatch'])) $flags[] = '<span class="text-amber-700">jarak</span>';
                    if (!empty($row['destination_reported'])) $flags[] = '<span class="text-rose-700">tujuan</span>';
                    $row['status_html'] = $this->badge($row['status']);
                    $row['requester_html'] = '<div class="font-medium text-slate-900">' . $this->esc($row['requester_name'] ?? '-') . '</div><div class="text-slate-400">@' . $this->esc($row['requester_handle'] ?? '') . '</div>';
                    $row['driver_html'] = '<div class="font-medium text-slate-900">' . $this->esc($row['driver_name'] ?? '-') . '</div><div class="text-slate-400">' . $this->esc($row['vehicle_plate'] ?? '') . '</div>';
                    $row['route_html'] = '<div>' . $this->esc($row['start_label'] ?? '-') . ' → ' . $this->esc($row['end_label'] ?? '-') . '</div>';
                    $row['price_value'] = $price;
                    $row['flags_html'] = $flags ? implode(' · ', $flags) : '<span class="text-slate-300">—</span>';
                    $row['actions_html'] = $this->action_menu('order-' . (int) $row['order_id'], array(
                        '<a href="/admin/ops/orders/' . (int) $row['order_id'] . '" role="menuitem" class="flex min-h-10 items-center gap-2 rounded-lg px-3 text-sm font-medium text-slate-700 hover:bg-slate-50 focus:bg-slate-50 focus:outline-none">Lihat detail</a>',
                    ));
                    unset($row['requester_handle'], $row['driver_handle']);
                }
                unset($row);
                return $rows;
            },
            array('max_length' => 200, 'default_order' => 'o.order_id')
        );
    }

    public function ops_order($order_id = 0)
    {
        if (!$this->access('sek_orders')) {
            return;
        }
        $order = $this->db->select('o.*, ra.display_name AS requester_name, ra.handle AS requester_handle, '
                . 'da.display_name AS driver_name, da.handle AS driver_handle, da.vehicle_plate, da.location_block_until')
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
            $this->sek_notifier->notify_user((int) $order['requester_user_id'], 'order_cancelled',
                'Order dibatalkan admin',
                'Order #' . (int) $order['order_id'] . ' dibatalkan oleh admin.',
                array('kind' => 'chat_order_cancelled', 'order_id' => (int) $order['order_id'],
                      'conversation_id' => (int) $order['conversation_id'], 'status' => 'dibatalkan'));
        }
        $this->session->set_flashdata('admin_ops_status', 'cancelled');
        redirect('/admin/ops/orders/' . (int) $order_id);
    }

    public function ops_disputes()
    {
        if (!$this->access('sek_orders')) return;
        $rows = $this->db->select('d.*, o.code AS order_code, o.total, o.currency, o.provider_account_id, o.customer_user_id, o.payment_method, o.payment_status, pa.display_name AS provider_name, cu.display_name AS customer_name, cu.email AS customer_email')
            ->from('sek_order_dispute d')
            ->join('sek_order o', 'o.order_id = d.order_id', 'inner')
            ->join('sek_account pa', 'pa.account_id = o.provider_account_id', 'left')
            ->join('sek_user cu', 'cu.user_id = o.customer_user_id', 'left')
            ->order_by('d.dispute_id', 'DESC')->limit(200)
            ->get()->result_array();
        $this->render_admin('admin/ops/disputes', 'sek_orders_heading', '/admin/ops/orders', array(
            'ops_disputes' => $rows,
            'ops_can_update' => $this->has_admin_access_code('sek_orders_update'),
            'ops_status' => (string) $this->session->flashdata('admin_ops_status'),
        ));
    }

    public function ops_dispute_resolve($dispute_id = 0)
    {
        if (!$this->access('sek_orders', 'sek_orders_update') || !$this->require_post()) return;
        $dispute = $this->db->where('dispute_id', (int) $dispute_id)->limit(1)
            ->get('sek_order_dispute')->row_array();
        if (!is_array($dispute)) {
            show_404();
            return;
        }
        $action = strtolower(trim((string) $this->input->post('action', TRUE)));
        if (!in_array($action, array('refund', 'reject', 'complete_refund'), TRUE)) {
            redirect('/admin/ops/disputes');
            return;
        }
        $note = trim((string) $this->input->post('note', TRUE));
        $order = $this->db->where('order_id', (int) $dispute['order_id'])->limit(1)
            ->get('sek_order')->row_array();
        if (!is_array($order)) {
            show_404();
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->load->library('sek_notifier');
        if ($action === 'complete_refund') {
            if ((string) ($dispute['refund_status'] ?? '') === 'completed') {
                redirect('/admin/ops/disputes');
                return;
            }
            $ref = trim((string) $this->input->post('refund_reference', TRUE));
            $update = array(
                'refund_status' => 'completed',
                'refunded_at' => $now,
                'updated_at' => $now,
            );
            if ($ref !== '') $update['refund_reference'] = mb_substr($ref, 0, 120);
            if ($note !== '') {
                $update['response_note'] = mb_substr(
                    trim(((string) ($dispute['response_note'] ?? '')) . "\nSelesai: " . $note),
                    0, 500
                );
            }
            $this->db->where('dispute_id', (int) $dispute_id)->update('sek_order_dispute', $update);
            $amount = (float) ($dispute['refund_amount'] ?? $order['total']);
            $msg = 'Refund order ' . (string) $order['code'] . ' sebesar '
                . number_format($amount, 0, ',', '.') . ' ' . (string) $order['currency']
                . ' sudah dikembalikan.';
            $this->sek_notifier->notify_users(
                array((int) $order['customer_user_id']),
                'order_status',
                'Refund selesai',
                $msg,
                array('order_id' => (int) $order['order_id'], 'dispute_id' => (int) $dispute_id)
            );
            $provider = $this->db->select('user_id')->where('account_id', (int) $order['provider_account_id'])
                ->limit(1)->get('sek_account')->row_array();
            if (is_array($provider) && !empty($provider['user_id'])) {
                $this->sek_notifier->notify_users(
                    array((int) $provider['user_id']),
                    'order_status',
                    'Refund selesai',
                    $msg,
                    array('order_id' => (int) $order['order_id'], 'dispute_id' => (int) $dispute_id)
                );
            }
            $this->session->set_flashdata('admin_ops_status', 'refund_completed');
            redirect('/admin/ops/disputes');
            return;
        }
        $update = array(
            'status' => $action === 'refund' ? 'resolved' : 'rejected',
            'response_note' => $note !== '' ? mb_substr($note, 0, 500) : ($action === 'refund' ? 'Refund disetujui admin.' : 'Ditolak admin.'),
            'responded_by_user_id' => $this->user_id(),
            'updated_at' => $now,
        );
        if ($action === 'refund') {
            $order_total = round((float) $order['total'], 2);
            $posted_amount = trim((string) $this->input->post('refund_amount', TRUE));
            $amount = $posted_amount !== '' && is_numeric($posted_amount)
                ? round((float) $posted_amount, 2)
                : (isset($dispute['requested_refund_amount']) && $dispute['requested_refund_amount'] !== NULL
                    ? round((float) $dispute['requested_refund_amount'], 2) : $order_total);
            $amount = max(0.01, min($order_total, $amount));
            $update['refund_amount'] = $amount;
            $method = trim((string) $this->input->post('refund_method', TRUE));
            if (!in_array($method, array('transfer_manual', 'cash_return', 'other'), TRUE)) {
                $method = 'transfer_manual';
            }
            $update['refund_method'] = $method;
            $ref = trim((string) $this->input->post('refund_reference', TRUE));
            $update['refund_reference'] = $ref !== '' ? mb_substr($ref, 0, 120) : NULL;
            $update['refund_status'] = 'pending_transfer';
            $update['refunded_at'] = NULL;
            if ($amount >= $order_total - 0.005
                && (string) $order['payment_method'] === 'transfer'
                && (string) $order['payment_status'] === 'paid') {
                $this->db->where('order_id', (int) $order['order_id'])
                    ->update('sek_order', array('payment_status' => 'refunded', 'updated_at' => $now));
            }
            $this->db->where('order_id', (int) $order['order_id'])->update('sek_order_event', array('note' => 'Refund disetujui admin'));
        }
        $this->db->where('dispute_id', (int) $dispute_id)->update('sek_order_dispute', $update);
        $msg = $action === 'refund'
            ? 'Komplain order ' . (string) $order['code'] . ' disetujui admin. Refund sedang diproses manual.'
            : 'Komplain order ' . (string) $order['code'] . ' ditolak admin.';
        $this->sek_notifier->notify_users(
            array((int) $order['customer_user_id']),
            'order_status',
            'Keputusan komplain',
            $msg,
            array('order_id' => (int) $order['order_id'], 'dispute_id' => (int) $dispute_id)
        );
        $provider = $this->db->select('user_id')->where('account_id', (int) $order['provider_account_id'])
            ->limit(1)->get('sek_account')->row_array();
        if (is_array($provider) && !empty($provider['user_id'])) {
            $this->sek_notifier->notify_users(
                array((int) $provider['user_id']),
                'order_status',
                'Keputusan komplain',
                $msg,
                array('order_id' => (int) $order['order_id'], 'dispute_id' => (int) $dispute_id)
            );
        }
        $this->session->set_flashdata('admin_ops_status', $action === 'refund' ? 'dispute_refunded' : 'dispute_rejected');
        redirect('/admin/ops/disputes');
    }

    public function ops_safety()
    {
        if (!$this->access('sek_orders')) return;
        if (!$this->db->table_exists('sek_safety_alert')) {
            $rows = array();
        } else {
            $rows = $this->db->select('a.*, u.display_name AS user_name, u.email AS user_email, o.code AS order_code')
                ->from('sek_safety_alert a')
                ->join('sek_user u', 'u.user_id = a.user_id', 'left')
                ->join('sek_order o', 'o.order_id = a.order_id', 'left')
                ->order_by('a.alert_id', 'DESC')->limit(200)
                ->get()->result_array();
        }
        $this->render_admin('admin/ops/safety', 'sek_orders_heading', '/admin/ops/orders', array(
            'ops_safety' => $rows,
            'ops_can_update' => $this->has_admin_access_code('sek_orders_update'),
            'ops_status' => (string) $this->session->flashdata('admin_ops_status'),
        ));
    }

    public function ops_safety_resolve($alert_id = 0)
    {
        if (!$this->access('sek_orders', 'sek_orders_update') || !$this->require_post()) return;
        if ($this->db->table_exists('sek_safety_alert')) {
            $this->db->where('alert_id', (int) $alert_id)->update('sek_safety_alert', array(
                'status' => 'resolved',
                'resolved_at' => gmdate('Y-m-d H:i:s'),
            ));
        }
        $this->session->set_flashdata('admin_ops_status', 'safety_resolved');
        redirect('/admin/ops/safety');
    }

    public function ops_support()
    {
        if (!$this->access('sek_orders')) return;
        $rows = array();
        if ($this->db->table_exists('sek_support_ticket')) {
            $rows = $this->db->select('t.*, u.display_name AS user_name, u.email AS user_email')
                ->from('sek_support_ticket t')
                ->join('sek_user u', 'u.user_id = t.user_id', 'left')
                ->order_by('COALESCE(t.last_message_at, t.created_at)', 'DESC', FALSE)
                ->limit(200)->get()->result_array();
        }
        $this->render_admin('admin/ops/support', 'sek_orders_heading', '/admin/ops/orders', array(
            'ops_tickets' => $rows,
        ));
    }

    public function ops_support_ticket($ticket_id = 0)
    {
        if (!$this->access('sek_orders')) return;
        $ticket = $this->db->select('t.*, u.display_name AS user_name, u.email AS user_email')
            ->from('sek_support_ticket t')
            ->join('sek_user u', 'u.user_id = t.user_id', 'left')
            ->where('t.ticket_id', (int) $ticket_id)->limit(1)->get()->row_array();
        if (!is_array($ticket)) {
            show_404();
            return;
        }
        if ($this->require_post() && $this->has_admin_access_code('sek_orders_update')) {
            $action = strtolower(trim((string) $this->input->post('action', TRUE)));
            $note = trim((string) $this->input->post('message', TRUE));
            $now = gmdate('Y-m-d H:i:s');
            if ($action === 'reply' && $note !== '') {
                $this->db->insert('sek_support_message', array(
                    'ticket_id' => (int) $ticket_id,
                    'sender_type' => 'admin',
                    'sender_user_id' => $this->user_id(),
                    'body' => mb_substr($note, 0, 4000),
                    'created_at' => $now,
                ));
                $this->db->where('ticket_id', (int) $ticket_id)->update('sek_support_ticket', array(
                    'status' => 'pending',
                    'last_message_at' => $now,
                    'updated_at' => $now,
                ));
                $this->load->library('sek_notifier');
                $this->sek_notifier->notify_user(
                    (int) $ticket['user_id'],
                    'support_reply',
                    'Balasan bantuan ByDerr',
                    mb_substr($note, 0, 150),
                    array('ticket_id' => (int) $ticket_id)
                );
            } elseif (in_array($action, array('resolved', 'closed', 'open'), TRUE)) {
                $this->db->where('ticket_id', (int) $ticket_id)->update('sek_support_ticket', array(
                    'status' => $action,
                    'updated_at' => $now,
                ));
            }
            redirect('/admin/ops/support/' . (int) $ticket_id);
            return;
        }
        $messages = $this->db->where('ticket_id', (int) $ticket_id)
            ->order_by('message_id', 'ASC')->get('sek_support_message')->result_array();
        $this->render_admin('admin/ops/support_ticket', 'sek_orders_heading', '/admin/ops/orders', array(
            'ticket' => $ticket,
            'messages' => $messages,
            'can_update' => $this->has_admin_access_code('sek_orders_update'),
        ));
    }

    public function ops_moderation()
    {
        if (!$this->access('sek_orders')) return;
        $rows = array();
        if ($this->db->table_exists('sek_moderation_log')) {
            $rows = $this->db->select('m.*, u.display_name AS user_name, u.email AS user_email')
                ->from('sek_moderation_log m')
                ->join('sek_user u', 'u.user_id = m.user_id', 'left')
                ->order_by('m.log_id', 'DESC')->limit(200)
                ->get()->result_array();
        }
        $this->render_admin('admin/ops/moderation', 'sek_orders_heading', '/admin/ops/orders', array(
            'ops_moderation' => $rows,
        ));
    }

    // ---------------------------------------------------------------- payouts

    private function payouts_config_filters()
    {
        return $this->filter_config('#ops-data-table', array(
            array('type' => 'select', 'name' => 'status', 'label' => 'Status', 'options' => array(
                'pending' => 'pending', 'processing' => 'processing', 'paid' => 'paid', 'failed' => 'failed',
            )),
            array('type' => 'text', 'name' => 'account', 'label' => 'Akun'),
            array('type' => 'text', 'name' => 'bank', 'label' => 'Bank'),
        ));
    }

    private function payouts_query($filters, $search = '', $length = NULL, $start = 0, $order = 'p.payout_id', $direction = 'DESC')
    {
        $this->db->select('p.*, a.display_name AS account_name, a.handle, a.type_code, u.display_name AS owner_name, u.email AS owner_email')
            ->from('sek_payout p')
            ->join('sek_account a', 'a.account_id = p.account_id', 'left')
            ->join('sek_user u', 'u.user_id = p.user_id', 'left');
        $this->apply_date($filters, 'p.', 'requested_at');
        $status = $this->field($filters, 'status');
        if ($status !== '') $this->db->where('p.status', $status);
        $account = $this->field($filters, 'account');
        if ($account !== '') {
            $this->db->group_start()->like('a.display_name', $account)->or_like('a.handle', $account)->group_end();
        }
        $bank = $this->field($filters, 'bank');
        if ($bank !== '') $this->db->like('p.bank_name', $bank);
        if ($search !== '') {
            $this->db->group_start()->like('a.display_name', $search)->or_like('a.handle', $search)
                ->or_like('u.email', $search)->or_like('p.account_number', $search)->group_end();
        }
        if ($length === NULL) return (int) $this->db->count_all_results();
        return $this->db->order_by($order, $direction)->limit((int) $length, (int) $start)->get()->result_array();
    }

    public function ops_payouts()
    {
        if (!$this->access('sek_payouts')) return;
        $this->render_list('admin/ops/payouts', 'sek_payouts_heading', '/admin/ops/payouts',
            $this->payouts_config_filters(),
            array('ID', 'Akun', 'Pemilik', 'Nominal', 'Bank', 'Status', 'Diminta', ''),
            array(
                array('data' => 'payout_id', 'name' => 'p.payout_id', 'className' => 'whitespace-nowrap px-3 py-3 font-mono text-xs'),
                array('data' => 'account_html', 'name' => 'a.display_name', 'type' => 'html', 'className' => 'px-3 py-3 text-xs'),
                array('data' => 'owner_html', 'name' => 'u.display_name', 'type' => 'html', 'className' => 'px-3 py-3 text-xs'),
                array('data' => 'amount', 'name' => 'p.amount', 'type' => 'money', 'className' => 'whitespace-nowrap px-3 py-3 text-xs'),
                array('data' => 'bank_html', 'name' => 'p.bank_name', 'type' => 'html', 'className' => 'px-3 py-3 text-xs'),
                array('data' => 'status_html', 'name' => 'p.status', 'type' => 'html', 'className' => 'whitespace-nowrap px-3 py-3'),
                array('data' => 'requested_at', 'name' => 'p.requested_at', 'className' => 'whitespace-nowrap px-3 py-3 text-xs'),
                array('data' => 'actions_html', 'name' => 'p.payout_id', 'type' => 'html', 'orderable' => FALSE, 'className' => 'px-3 py-3 text-right'),
            ), '/admin/ops/payouts/data', array(
                'ops_fee_link' => '/admin/ops/payouts/fee',
            ));
    }

    public function ops_payouts_data()
    {
        if (!$this->has_admin_menu_code('sek_payouts')) { $this->datatable_server->error(403); return; }
        $config = $this->payouts_config_filters();
        $filters = $this->finance_filter_panel->filters($config);
        $this->datatable_server->respond(
            array(1 => 'p.payout_id', 2 => 'a.display_name', 3 => 'u.display_name', 4 => 'p.amount',
                5 => 'p.bank_name', 6 => 'p.status', 7 => 'p.requested_at'),
            function () use ($filters) { return $this->payouts_query($filters); },
            function ($search) use ($filters) { return $this->payouts_query($filters, $search); },
            function ($search, $length, $start, $order, $direction) use ($filters) {
                $rows = $this->payouts_query($filters, $search, $length, $start, $order, $direction);
                foreach ($rows as &$row) {
                    $row['status_html'] = $this->badge($row['status']);
                    $row['account_html'] = '<div class="font-medium text-slate-900">' . $this->esc($row['account_name'] ?? '') . '</div><div class="text-slate-400">@' . $this->esc($row['handle'] ?? '') . ' · ' . $this->esc($row['type_code'] ?? '') . '</div>';
                    $row['owner_html'] = '<div>' . $this->esc($row['owner_name'] ?? '') . '</div><div class="text-slate-400">' . $this->esc($row['owner_email'] ?? '') . '</div>';
                    $row['bank_html'] = '<div>' . $this->esc($row['bank_name'] ?? '') . '</div><div class="font-mono text-slate-400">' . $this->esc($row['account_number'] ?? '') . '</div>';
                    $row['actions_html'] = $this->action_menu('payout-' . (int) $row['payout_id'], array(
                        '<a href="/admin/ops/payouts/' . (int) $row['payout_id'] . '" role="menuitem" class="flex min-h-10 items-center gap-2 rounded-lg px-3 text-sm font-medium text-slate-700 hover:bg-slate-50 focus:bg-slate-50 focus:outline-none">Lihat detail</a>',
                    ));
                }
                unset($row);
                return $rows;
            },
            array('max_length' => 200, 'default_order' => 'p.payout_id')
        );
    }

    public function ops_payout($payout_id = 0)
    {
        if (!$this->access('sek_payouts')) return;
        $payout = $this->db->select('p.*, a.display_name AS account_name, a.handle, a.type_code, u.display_name AS owner_name, u.email AS owner_email')
            ->from('sek_payout p')
            ->join('sek_account a', 'a.account_id = p.account_id', 'left')
            ->join('sek_user u', 'u.user_id = p.user_id', 'left')
            ->where('p.payout_id', (int) $payout_id)->limit(1)->get()->row_array();
        if (!is_array($payout)) { show_404(); return; }
        $items = $this->db->select('i.*, o.end_label, o.finished_at, o.platform_fee')
            ->from('sek_payout_item i')
            ->join('sek_chat_order o', 'o.order_id = i.order_id', 'left')
            ->where('i.payout_id', (int) $payout_id)->get()->result_array();
        $this->render_admin('admin/ops/payout_detail', 'sek_payouts_heading', '/admin/ops/payouts', array(
            'ops_payout' => $payout,
            'ops_items' => $items,
            'ops_can_update' => $this->has_admin_access_code('sek_payouts_update'),
            'ops_status' => (string) $this->session->flashdata('admin_ops_status'),
        ));
    }

    public function ops_payout_paid($payout_id = 0)
    {
        if (!$this->access('sek_payouts', 'sek_payouts_update') || !$this->require_post()) return;
        $payout = $this->db->where('payout_id', (int) $payout_id)->limit(1)
            ->get('sek_payout')->row_array();
        if (!is_array($payout) || (string) $payout['status'] === 'paid') {
            redirect('/admin/ops/payouts/' . (int) $payout_id);
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->load->model('sek_ledger_model');
        $this->db->trans_start();
        $this->db->where('payout_id', (int) $payout_id)->update('sek_payout', array(
            'status' => 'paid',
            'processed_at' => $now,
        ));
        $items = $this->db->where('payout_id', (int) $payout_id)->get('sek_payout_item')->result_array();
        $ids = array();
        foreach ($items as $item) {
            $ids[] = (int) $item['order_id'];
        }
        if ($ids) {
            $this->db->where_in('order_id', $ids)->update('sek_chat_order', array(
                'payout_status' => 'paid',
                'updated_at' => $now,
            ));
        }
        $this->sek_ledger_model->post('payout', (int) $payout_id, array(
            array('account' => 'payout_clearing', 'debit' => (int) $payout['amount'], 'credit' => 0),
            array('account' => 'bank', 'debit' => 0, 'credit' => (int) $payout['amount']),
        ), 'Pencairan #' . (int) $payout_id . ' dibayar admin');
        $this->db->trans_complete();
        $this->session->set_flashdata('admin_ops_status', 'paid');
        redirect('/admin/ops/payouts/' . (int) $payout_id);
    }

    public function ops_payout_fee()
    {
        if (!$this->access('sek_payouts')) return;
        if (strtoupper((string) $this->input->method(TRUE)) === 'POST') {
            if ($this->has_admin_access_code('sek_payouts_update')) {
                $percent = max(0, min(100, (float) $this->input->post('percent', TRUE)));
                $fixed = max(0, (int) $this->input->post('fixed', TRUE));
                $min = max(0, (int) $this->input->post('min_fee', TRUE));
                $max = max(0, (int) $this->input->post('max_fee', TRUE));
                $rule = $this->db->where('scope', 'order')->order_by('rule_id', 'ASC')->limit(1)
                    ->get('sek_fee_rule')->row_array();
                $fields = array(
                    'percent' => $percent, 'fixed' => $fixed,
                    'min_fee' => $min, 'max_fee' => $max,
                    'active' => 1, 'updated_at' => gmdate('Y-m-d H:i:s'),
                );
                if (is_array($rule)) {
                    $this->db->where('rule_id', (int) $rule['rule_id'])->update('sek_fee_rule', $fields);
                } else {
                    $fields['scope'] = 'order';
                    $fields['created_at'] = gmdate('Y-m-d H:i:s');
                    $this->db->insert('sek_fee_rule', $fields);
                }
                $this->session->set_flashdata('admin_ops_status', 'fee_saved');
            }
            redirect('/admin/ops/payouts/fee');
        }
        $rule = $this->db->where('scope', 'order')->order_by('rule_id', 'ASC')->limit(1)
            ->get('sek_fee_rule')->row_array();
        $this->render_admin('admin/ops/payout_fee', 'sek_payouts_heading', '/admin/ops/payouts', array(
            'ops_rule' => is_array($rule) ? $rule : array('percent' => 10, 'fixed' => 0, 'min_fee' => 0, 'max_fee' => 0),
            'ops_can_update' => $this->has_admin_access_code('sek_payouts_update'),
            'ops_status' => (string) $this->session->flashdata('admin_ops_status'),
        ));
    }

    public function ops_payout_debt_limit()
    {
        if (!$this->access('sek_payouts')) return;
        if (strtoupper((string) $this->input->method(TRUE)) === 'POST') {
            if ($this->has_admin_access_code('sek_payouts_update')) {
                $action = (string) $this->input->post('action', TRUE);
                $code = strtoupper(trim((string) $this->input->post('currency_code', TRUE)));
                if ($action === 'delete' && strlen($code) === 3) {
                    $this->db->where('currency_code', $code)->delete('sek_debt_limit');
                } else {
                    if (!preg_match('/^[A-Z]{3}$/', $code)) {
                        $this->session->set_flashdata('admin_ops_status', 'debt_invalid');
                        redirect('/admin/ops/payouts/debt-limit');
                        return;
                    }
                    $max = max(0, (float) $this->input->post('max_debt', TRUE));
                    $active = $this->input->post('active', TRUE) ? 1 : 0;
                    $now = gmdate('Y-m-d H:i:s');
                    $row = $this->db->where('currency_code', $code)->limit(1)
                        ->get('sek_debt_limit')->row_array();
                    $fields = array('max_debt' => $max, 'active' => $active, 'updated_at' => $now);
                    if (is_array($row)) {
                        $this->db->where('currency_code', $code)->update('sek_debt_limit', $fields);
                    } else {
                        $fields['currency_code'] = $code;
                        $this->db->insert('sek_debt_limit', $fields);
                    }
                }
                $this->session->set_flashdata('admin_ops_status', 'debt_saved');
            }
            redirect('/admin/ops/payouts/debt-limit');
        }
        $rows = $this->db->order_by('currency_code', 'ASC')->get('sek_debt_limit')->result_array();
        $this->render_admin('admin/ops/payout_debt_limit', 'sek_payouts_heading', '/admin/ops/payouts', array(
            'ops_limits' => is_array($rows) ? $rows : array(),
            'ops_can_update' => $this->has_admin_access_code('sek_payouts_update'),
            'ops_status' => (string) $this->session->flashdata('admin_ops_status'),
        ));
    }

    // ---------------------------------------------------------------- payments

    private function payments_config_filters()
    {
        return $this->filter_config('#ops-data-table', array(
            array('type' => 'select', 'name' => 'status', 'label' => 'Status', 'options' => array(
                'pending' => 'pending', 'paid' => 'paid', 'failed' => 'failed', 'expired' => 'expired',
            )),
            array('type' => 'text', 'name' => 'channel', 'label' => 'Channel'),
            array('type' => 'text', 'name' => 'order_id', 'label' => 'Order ID'),
        ));
    }

    private function payments_query($filters, $search = '', $length = NULL, $start = 0, $order = 'p.payment_id', $direction = 'DESC')
    {
        $this->db->select('p.*, o.requester_user_id, o.payment_status AS order_payment_status, '
                . 'u.display_name AS requester_name, u.email AS requester_email, '
                . 'et.code AS ticket_code, et.event_id AS ticket_event_id, '
                . 'ev.title AS event_title, eu.display_name AS ticket_user_name, eu.email AS ticket_user_email')
            ->from('sek_payment p')
            ->join('sek_chat_order o', 'o.order_id = p.order_id', 'left')
            ->join('sek_user u', 'u.user_id = o.requester_user_id', 'left')
            ->join('sek_event_ticket et', 'et.ticket_id = p.event_ticket_id', 'left')
            ->join('sek_event ev', 'ev.event_id = et.event_id', 'left')
            ->join('sek_user eu', 'eu.user_id = et.user_id', 'left');
        $this->apply_date($filters, 'p.');
        $status = $this->field($filters, 'status');
        if ($status !== '') $this->db->where('p.status', $status);
        $channel = $this->field($filters, 'channel');
        if ($channel !== '') $this->db->where('p.channel', strtoupper($channel));
        $order_id = $this->field($filters, 'order_id');
        if ($order_id !== '') $this->db->where('p.order_id', (int) $order_id);
        if ($search !== '') {
            $this->db->group_start()
                ->like('p.merchant_order_id', $search)->or_like('p.provider_reference', $search)
                ->or_like('u.display_name', $search)->or_like('u.email', $search)
                ->or_like('et.code', $search)->or_like('ev.title', $search)
                ->or_like('eu.display_name', $search)->or_like('eu.email', $search)
                ->group_end();
        }
        if ($length === NULL) return (int) $this->db->count_all_results();
        return $this->db->order_by($order, $direction)->limit((int) $length, (int) $start)->get()->result_array();
    }

    public function ops_payments()
    {
        if (!$this->access('sek_payments')) return;
        $this->render_list('admin/ops/payments', 'sek_payments_heading', '/admin/ops/payments',
            $this->payments_config_filters(),
            array('ID', 'Order', 'Pemesan', 'Channel', 'Nominal', 'Status', 'Dibuat', ''),
            array(
                array('data' => 'payment_id', 'name' => 'p.payment_id', 'className' => 'whitespace-nowrap px-3 py-3 font-mono text-xs'),
                array('data' => 'order_html', 'name' => 'p.order_id', 'type' => 'html', 'className' => 'whitespace-nowrap px-3 py-3 text-xs'),
                array('data' => 'requester_html', 'name' => 'u.display_name', 'type' => 'html', 'className' => 'px-3 py-3 text-xs'),
                array('data' => 'channel', 'name' => 'p.channel', 'className' => 'whitespace-nowrap px-3 py-3 text-xs'),
                array('data' => 'amount', 'name' => 'p.amount', 'type' => 'money', 'className' => 'whitespace-nowrap px-3 py-3 text-xs'),
                array('data' => 'status_html', 'name' => 'p.status', 'type' => 'html', 'className' => 'whitespace-nowrap px-3 py-3'),
                array('data' => 'created_at', 'name' => 'p.created_at', 'className' => 'whitespace-nowrap px-3 py-3 text-xs'),
                array('data' => 'actions_html', 'name' => 'p.payment_id', 'type' => 'html', 'orderable' => FALSE, 'className' => 'px-3 py-3 text-right'),
            ), '/admin/ops/payments/data');
    }

    public function ops_payments_data()
    {
        if (!$this->has_admin_menu_code('sek_payments')) { $this->datatable_server->error(403); return; }
        $config = $this->payments_config_filters();
        $filters = $this->finance_filter_panel->filters($config);
        $this->datatable_server->respond(
            array(1 => 'p.payment_id', 2 => 'p.order_id', 3 => 'u.display_name', 4 => 'p.channel',
                5 => 'p.amount', 6 => 'p.status', 7 => 'p.created_at'),
            function () use ($filters) { return $this->payments_query($filters); },
            function ($search) use ($filters) { return $this->payments_query($filters, $search); },
            function ($search, $length, $start, $order, $direction) use ($filters) {
                $rows = $this->payments_query($filters, $search, $length, $start, $order, $direction);
                foreach ($rows as &$row) {
                    $row['status_html'] = $this->badge($row['status']);
                    if (!empty($row['event_ticket_id'])) {
                        $row['order_html'] = '<a class="underline" href="/admin/ops/events/' . (int) ($row['ticket_event_id'] ?? 0) . '">Tiket Event #' . (int) $row['event_ticket_id'] . '</a>'
                            . (!empty($row['ticket_code']) ? '<div class="text-slate-400">' . $this->esc($row['ticket_code']) . '</div>' : '');
                        $row['requester_html'] = '<div class="font-medium text-slate-900">' . $this->esc($row['ticket_user_name'] ?? '') . '</div><div class="text-slate-400">' . $this->esc($row['ticket_user_email'] ?? '') . '</div>'
                            . (!empty($row['event_title']) ? '<div class="text-slate-500">' . $this->esc($row['event_title']) . '</div>' : '');
                    } else {
                        $row['order_html'] = $row['order_id'] !== NULL
                            ? '<a class="underline" href="/admin/ops/orders/' . (int) $row['order_id'] . '">#' . (int) $row['order_id'] . '</a>'
                            : '<span class="text-slate-400">—</span>';
                        $row['requester_html'] = '<div class="font-medium text-slate-900">' . $this->esc($row['requester_name'] ?? '') . '</div><div class="text-slate-400">' . $this->esc($row['requester_email'] ?? '') . '</div>';
                    }
                    $row['actions_html'] = $this->action_menu('payment-' . (int) $row['payment_id'], array(
                        '<a href="/admin/ops/payments/' . (int) $row['payment_id'] . '" role="menuitem" class="flex min-h-10 items-center gap-2 rounded-lg px-3 text-sm font-medium text-slate-700 hover:bg-slate-50 focus:bg-slate-50 focus:outline-none">Lihat detail</a>',
                    ));
                }
                unset($row);
                return $rows;
            },
            array('max_length' => 200, 'default_order' => 'p.payment_id')
        );
    }

    public function ops_payment($payment_id = 0)
    {
        if (!$this->access('sek_payments')) return;
        $payment = $this->db->select('p.*, o.requester_user_id, o.status AS order_status, o.payment_status AS order_payment_status, '
                . 'o.driver_account_id, u.display_name AS requester_name, u.email AS requester_email, '
                . 'et.code AS ticket_code, et.event_id AS ticket_event_id, et.quantity AS ticket_quantity, '
                . 'ev.title AS event_title, eu.display_name AS ticket_user_name, eu.email AS ticket_user_email')
            ->from('sek_payment p')
            ->join('sek_chat_order o', 'o.order_id = p.order_id', 'left')
            ->join('sek_user u', 'u.user_id = o.requester_user_id', 'left')
            ->join('sek_event_ticket et', 'et.ticket_id = p.event_ticket_id', 'left')
            ->join('sek_event ev', 'ev.event_id = et.event_id', 'left')
            ->join('sek_user eu', 'eu.user_id = et.user_id', 'left')
            ->where('p.payment_id', (int) $payment_id)
            ->limit(1)->get()->row_array();
        if (!is_array($payment)) { show_404(); return; }
        $events = $this->db->where('merchant_order_id', (string) $payment['merchant_order_id'])
            ->order_by('event_id', 'DESC')->limit(50)->get('sek_payment_event')->result_array();
        $ledger = $this->db->where('ref_type', 'order_payment')
            ->where('ref_id', (int) $payment['order_id'])
            ->order_by('entry_id', 'ASC')->get('sek_ledger_entry')->result_array();
        $this->render_admin('admin/ops/payment_detail', 'sek_payments_heading', '/admin/ops/payments', array(
            'ops_payment' => $payment,
            'ops_events' => $events,
            'ops_ledger' => $ledger,
        ));
    }

    // ---------------------------------------------------------------- AI queue

    private function ai_config_filters()
    {
        return $this->filter_config('#ops-data-table', array(
            array('type' => 'select', 'name' => 'kind', 'label' => 'Jenis', 'options' => array(
                'identity_verification' => 'identity_verification',
                'business_verification' => 'business_verification',
                'area_report' => 'area_report',
            )),
            array('type' => 'select', 'name' => 'status', 'label' => 'Status', 'options' => array(
                'pending' => 'pending', 'processing' => 'processing', 'done' => 'done',
                'failed' => 'failed', 'skipped' => 'skipped',
            )),
            array('type' => 'text', 'name' => 'ref_id', 'label' => 'Ref ID'),
        ));
    }

    private function ai_query($filters, $search = '', $length = NULL, $start = 0, $order = 'job_id', $direction = 'DESC')
    {
        $this->db->from('sek_job_queue');
        $this->apply_date($filters, '');
        $kind = $this->field($filters, 'kind');
        if ($kind !== '') $this->db->where('kind', $kind);
        $status = $this->field($filters, 'status');
        if ($status !== '') $this->db->where('status', $status);
        $ref = $this->field($filters, 'ref_id');
        if ($ref !== '') $this->db->where('ref_id', (int) $ref);
        if ($search !== '') {
            $this->db->group_start()->like('kind', $search)->or_like('last_error', $search)->group_end();
        }
        if ($length === NULL) return (int) $this->db->count_all_results();
        return $this->db->order_by($order, $direction)->limit((int) $length, (int) $start)->get()->result_array();
    }

    public function ops_ai_queue()
    {
        if (!$this->access('sek_ai_queue')) return;
        $this->render_list('admin/ops/ai_queue', 'sek_ai_queue_heading', '/admin/ops/ai-queue',
            $this->ai_config_filters(),
            array('ID', 'Jenis', 'Ref', 'Status', 'Percobaan', 'Error', 'Jadwal', ''),
            array(
                array('data' => 'job_id', 'name' => 'job_id', 'className' => 'whitespace-nowrap px-3 py-3 font-mono text-xs'),
                array('data' => 'kind', 'name' => 'kind', 'className' => 'whitespace-nowrap px-3 py-3 text-xs'),
                array('data' => 'ref_id', 'name' => 'ref_id', 'className' => 'whitespace-nowrap px-3 py-3 text-xs'),
                array('data' => 'status_html', 'name' => 'status', 'type' => 'html', 'className' => 'whitespace-nowrap px-3 py-3'),
                array('data' => 'attempts', 'name' => 'attempts', 'className' => 'whitespace-nowrap px-3 py-3 text-xs'),
                array('data' => 'last_error', 'name' => 'last_error', 'className' => 'px-3 py-3 text-xs text-rose-700'),
                array('data' => 'available_at', 'name' => 'available_at', 'className' => 'whitespace-nowrap px-3 py-3 text-xs'),
                array('data' => 'actions_html', 'name' => 'job_id', 'type' => 'html', 'orderable' => FALSE, 'className' => 'px-3 py-3 text-right'),
            ), '/admin/ops/ai-queue/data');
    }

    public function ops_ai_queue_data()
    {
        if (!$this->has_admin_menu_code('sek_ai_queue')) { $this->datatable_server->error(403); return; }
        $config = $this->ai_config_filters();
        $filters = $this->finance_filter_panel->filters($config);
        $can = $this->has_admin_access_code('sek_ai_queue_update');
        $this->datatable_server->respond(
            array(1 => 'job_id', 2 => 'kind', 3 => 'ref_id', 4 => 'status', 5 => 'attempts', 6 => 'last_error', 7 => 'available_at'),
            function () use ($filters) { return $this->ai_query($filters); },
            function ($search) use ($filters) { return $this->ai_query($filters, $search); },
            function ($search, $length, $start, $order, $direction) use ($filters, $can) {
                $rows = $this->ai_query($filters, $search, $length, $start, $order, $direction);
                foreach ($rows as &$row) {
                    $row['status_html'] = $this->badge($row['status']);
                    $actions = '';
                    $items = array();
                    if ($can && in_array((string) $row['status'], array('failed', 'done', 'skipped'), TRUE)) {
                        $items[] = '<form method="post" action="/admin/ops/ai-queue/' . (int) $row['job_id'] . '/retry" class="contents">'
                            . $this->dt_csrf_field()
                            . '<button type="submit" role="menuitem" class="flex min-h-10 w-full items-center gap-2 rounded-lg px-3 text-sm font-medium text-slate-700 hover:bg-slate-50 focus:bg-slate-50 focus:outline-none">Ulangi</button></form>';
                    }
                    $row['actions_html'] = $this->action_menu('job-' . (int) $row['job_id'], $items);
                }
                unset($row);
                return $rows;
            },
            array('max_length' => 200, 'default_order' => 'job_id')
        );
    }

    public function ops_ai_retry($job_id = 0)
    {
        if (!$this->access('sek_ai_queue', 'sek_ai_queue_update') || !$this->require_post()) return;
        $this->db->where('job_id', (int) $job_id)->update('sek_job_queue', array(
            'status' => 'pending',
            'available_at' => gmdate('Y-m-d H:i:s'),
            'locked_by' => NULL,
            'locked_at' => NULL,
        ));
        redirect('/admin/ops/ai-queue');
    }

    // -------------------------------------------------------------- push queue

    private function push_config_filters()
    {
        return $this->filter_config('#ops-data-table', array(
            array('type' => 'select', 'name' => 'status', 'label' => 'Status', 'options' => array(
                'pending' => 'pending', 'sent' => 'sent', 'failed' => 'failed', 'skipped' => 'skipped',
            )),
            array('type' => 'text', 'name' => 'user', 'label' => 'Pengguna'),
            array('type' => 'text', 'name' => 'title', 'label' => 'Judul'),
        ));
    }

    private function push_query($filters, $search = '', $length = NULL, $start = 0, $order = 'q.queue_id', $direction = 'DESC')
    {
        $this->db->select('q.*, u.display_name, u.email')
            ->from('sek_push_queue q')
            ->join('sek_user u', 'u.user_id = q.user_id', 'left');
        $this->apply_date($filters, 'q.');
        $status = $this->field($filters, 'status');
        if ($status !== '') $this->db->where('q.status', $status);
        $user = $this->field($filters, 'user');
        if ($user !== '') {
            $this->db->group_start()->like('u.display_name', $user)->or_like('u.email', $user)->group_end();
        }
        $title = $this->field($filters, 'title');
        if ($title !== '') $this->db->like('q.title', $title);
        if ($search !== '') {
            $this->db->group_start()->like('q.title', $search)->or_like('q.body', $search)
                ->or_like('u.display_name', $search)->or_like('u.email', $search)->group_end();
        }
        if ($length === NULL) return (int) $this->db->count_all_results();
        return $this->db->order_by($order, $direction)->limit((int) $length, (int) $start)->get()->result_array();
    }

    public function ops_push_queue()
    {
        if (!$this->access('sek_push_queue')) return;
        $this->render_list('admin/ops/push_queue', 'sek_push_queue_heading', '/admin/ops/push-queue',
            $this->push_config_filters(),
            array('ID', 'Pengguna', 'Judul', 'Status', 'Percobaan', 'Error', 'Dibuat', ''),
            array(
                array('data' => 'queue_id', 'name' => 'q.queue_id', 'className' => 'whitespace-nowrap px-3 py-3 font-mono text-xs'),
                array('data' => 'user_html', 'name' => 'u.display_name', 'type' => 'html', 'className' => 'px-3 py-3 text-xs'),
                array('data' => 'message_html', 'name' => 'q.title', 'type' => 'html', 'className' => 'px-3 py-3 text-xs'),
                array('data' => 'status_html', 'name' => 'q.status', 'type' => 'html', 'className' => 'whitespace-nowrap px-3 py-3'),
                array('data' => 'attempts', 'name' => 'q.attempts', 'className' => 'whitespace-nowrap px-3 py-3 text-xs'),
                array('data' => 'last_error', 'name' => 'q.last_error', 'className' => 'px-3 py-3 text-xs text-rose-700'),
                array('data' => 'created_at', 'name' => 'q.created_at', 'className' => 'whitespace-nowrap px-3 py-3 text-xs'),
                array('data' => 'actions_html', 'name' => 'q.queue_id', 'type' => 'html', 'orderable' => FALSE, 'className' => 'px-3 py-3 text-right'),
            ), '/admin/ops/push-queue/data');
    }

    public function ops_push_queue_data()
    {
        if (!$this->has_admin_menu_code('sek_push_queue')) { $this->datatable_server->error(403); return; }
        $config = $this->push_config_filters();
        $filters = $this->finance_filter_panel->filters($config);
        $can = $this->has_admin_access_code('sek_push_queue_update');
        $this->datatable_server->respond(
            array(1 => 'q.queue_id', 2 => 'u.display_name', 3 => 'q.title', 4 => 'q.status', 5 => 'q.attempts', 6 => 'q.last_error', 7 => 'q.created_at'),
            function () use ($filters) { return $this->push_query($filters); },
            function ($search) use ($filters) { return $this->push_query($filters, $search); },
            function ($search, $length, $start, $order, $direction) use ($filters, $can) {
                $rows = $this->push_query($filters, $search, $length, $start, $order, $direction);
                foreach ($rows as &$row) {
                    $row['status_html'] = $this->badge($row['status']);
                    $row['user_html'] = '<div class="font-medium text-slate-900">' . $this->esc($row['display_name'] ?? '') . '</div><div class="text-slate-400">' . $this->esc($row['email'] ?? '') . '</div>';
                    $row['message_html'] = '<div>' . $this->esc(mb_substr((string) $row['title'], 0, 60)) . '</div><div class="text-slate-400">' . $this->esc(mb_substr((string) $row['body'], 0, 90)) . '</div>';
                    $actions = '';
                    $items = array();
                    if ($can && (string) $row['status'] === 'failed') {
                        $items[] = '<form method="post" action="/admin/ops/push-queue/' . (int) $row['queue_id'] . '/retry" class="contents">'
                            . $this->dt_csrf_field()
                            . '<button type="submit" role="menuitem" class="flex min-h-10 w-full items-center gap-2 rounded-lg px-3 text-sm font-medium text-slate-700 hover:bg-slate-50 focus:bg-slate-50 focus:outline-none">Ulangi</button></form>';
                    }
                    $row['actions_html'] = $this->action_menu('push-' . (int) $row['queue_id'], $items);
                }
                unset($row);
                return $rows;
            },
            array('max_length' => 200, 'default_order' => 'q.queue_id')
        );
    }

    public function ops_push_retry($queue_id = 0)
    {
        if (!$this->access('sek_push_queue', 'sek_push_queue_update') || !$this->require_post()) return;
        $this->db->where('queue_id', (int) $queue_id)->update('sek_push_queue', array(
            'status' => 'pending',
            'next_attempt_at' => gmdate('Y-m-d H:i:s'),
            'last_error' => NULL,
        ));
        redirect('/admin/ops/push-queue');
    }

    // ------------------------------------------------------------------- calls

    private function calls_config_filters()
    {
        return $this->filter_config('#ops-data-table', array(
            array('type' => 'select', 'name' => 'status', 'label' => 'Status', 'options' => array(
                'ringing' => 'ringing', 'answered' => 'answered', 'declined' => 'declined',
                'missed' => 'missed', 'canceled' => 'canceled', 'ended' => 'ended', 'active' => 'active',
            )),
            array('type' => 'select', 'name' => 'kind', 'label' => 'Jenis', 'options' => array('voice' => 'Suara', 'video' => 'Video')),
            array('type' => 'text', 'name' => 'caller', 'label' => 'Penelepon'),
            array('type' => 'text', 'name' => 'callee', 'label' => 'Penerima'),
        ));
    }

    private function calls_query($filters, $search = '', $length = NULL, $start = 0, $order = 'c.call_id', $direction = 'DESC')
    {
        $this->db->select('c.*, cu.display_name AS caller_name, du.display_name AS callee_name, cu.email AS caller_email, du.email AS callee_email')
            ->from('sek_call c')
            ->join('sek_user cu', 'cu.user_id = c.caller_user_id', 'left')
            ->join('sek_user du', 'du.user_id = c.callee_user_id', 'left');
        $this->apply_date($filters, 'c.');
        $status = $this->field($filters, 'status');
        if ($status !== '') $this->db->where('c.status', $status);
        $kind = $this->field($filters, 'kind');
        if ($kind !== '') $this->db->where('c.kind', $kind);
        $caller = $this->field($filters, 'caller');
        if ($caller !== '') {
            $this->db->group_start()->like('cu.display_name', $caller)->or_like('cu.email', $caller)->group_end();
        }
        $callee = $this->field($filters, 'callee');
        if ($callee !== '') {
            $this->db->group_start()->like('du.display_name', $callee)->or_like('du.email', $callee)->group_end();
        }
        if ($search !== '') {
            $this->db->group_start()
                ->like('cu.display_name', $search)->or_like('cu.email', $search)
                ->or_like('du.display_name', $search)->or_like('du.email', $search)
                ->group_end();
        }
        if ($length === NULL) return (int) $this->db->count_all_results();
        return $this->db->order_by($order, $direction)->limit((int) $length, (int) $start)->get()->result_array();
    }

    public function ops_calls()
    {
        if (!$this->access('sek_calls')) return;
        $debug_total = (int) $this->db->count_all_results('sek_call_debug');
        $this->render_list('admin/ops/calls', 'sek_calls_heading', '/admin/ops/calls',
            $this->calls_config_filters(),
            array('ID', 'Penelepon', 'Penerima', 'Jenis', 'Status', 'Durasi', 'Dibuat', ''),
            array(
                array('data' => 'call_id', 'name' => 'c.call_id', 'className' => 'whitespace-nowrap px-3 py-3 font-mono text-xs'),
                array('data' => 'caller_html', 'name' => 'cu.display_name', 'type' => 'html', 'className' => 'px-3 py-3 text-xs'),
                array('data' => 'callee_html', 'name' => 'du.display_name', 'type' => 'html', 'className' => 'px-3 py-3 text-xs'),
                array('data' => 'kind', 'name' => 'c.kind', 'className' => 'whitespace-nowrap px-3 py-3 text-xs'),
                array('data' => 'status_html', 'name' => 'c.status', 'type' => 'html', 'className' => 'whitespace-nowrap px-3 py-3'),
                array('data' => 'duration_html', 'name' => 'c.duration_seconds', 'type' => 'html', 'className' => 'whitespace-nowrap px-3 py-3 text-xs'),
                array('data' => 'created_at', 'name' => 'c.created_at', 'className' => 'whitespace-nowrap px-3 py-3 text-xs'),
                array('data' => 'actions_html', 'name' => 'c.call_id', 'type' => 'html', 'orderable' => FALSE, 'className' => 'px-3 py-3 text-right'),
            ), '/admin/ops/calls/data', array(
                'ops_debug_total' => $debug_total,
                'ops_can_update' => $this->has_admin_access_code('sek_calls_update'),
                'ops_page_note' => 'Diagnostik tersedia per panggilan.',
            ));
    }

    public function ops_calls_data()
    {
        if (!$this->has_admin_menu_code('sek_calls')) { $this->datatable_server->error(403); return; }
        $config = $this->calls_config_filters();
        $filters = $this->finance_filter_panel->filters($config);
        $this->datatable_server->respond(
            array(1 => 'c.call_id', 2 => 'cu.display_name', 3 => 'du.display_name', 4 => 'c.kind', 5 => 'c.status', 6 => 'c.duration_seconds', 7 => 'c.created_at'),
            function () use ($filters) { return $this->calls_query($filters); },
            function ($search) use ($filters) { return $this->calls_query($filters, $search); },
            function ($search, $length, $start, $order, $direction) use ($filters) {
                $rows = $this->calls_query($filters, $search, $length, $start, $order, $direction);
                foreach ($rows as &$row) {
                    $row['status_html'] = $this->badge($row['status']);
                    $row['caller_html'] = '<div class="font-medium text-slate-900">' . $this->esc($row['caller_name'] ?? '') . '</div><div class="text-slate-400">' . $this->esc($row['caller_email'] ?? '') . '</div>';
                    $row['callee_html'] = '<div class="font-medium text-slate-900">' . $this->esc($row['callee_name'] ?? '') . '</div><div class="text-slate-400">' . $this->esc($row['callee_email'] ?? '') . '</div>';
                    $row['duration_html'] = (int) $row['duration_seconds'] . 's';
                    $row['actions_html'] = $this->action_menu('call-' . (int) $row['call_id'], array(
                        '<a href="/admin/ops/calls/debug?room=' . rawurlencode((string) $row['room']) . '" role="menuitem" class="flex min-h-10 items-center gap-2 rounded-lg px-3 text-sm font-medium text-slate-700 hover:bg-slate-50 focus:bg-slate-50 focus:outline-none">Diagnostik</a>',
                    ));
                }
                unset($row);
                return $rows;
            },
            array('max_length' => 200, 'default_order' => 'c.call_id')
        );
    }

    public function ops_call_debug()
    {
        if (!$this->access('sek_calls')) return;
        $room = trim((string) $this->input->get('room', TRUE));
        $this->db->from('sek_call_debug');
        if ($room !== '') $this->db->where('room', $room);
        $rows = $this->db->order_by('debug_id', 'DESC')->limit(200)->get()->result_array();
        $this->render_admin('admin/ops/call_debug', 'sek_calls_heading', '/admin/ops/calls', array(
            'ops_rows' => $rows,
            'ops_room' => $room,
            'ops_can_update' => $this->has_admin_access_code('sek_calls_update'),
        ));
    }

    public function ops_call_debug_purge()
    {
        if (!$this->access('sek_calls', 'sek_calls_update') || !$this->require_post()) return;
        $days = max(1, min(90, (int) $this->input->post('days', TRUE)));
        $cutoff = gmdate('Y-m-d H:i:s', time() - ($days * 86400));
        $this->db->where('created_at <', $cutoff)->delete('sek_call_debug');
        redirect('/admin/ops/calls');
    }

    // ----------------------------------------------------------------- reviews

    private function reviews_config_filters()
    {
        return $this->filter_config('#ops-data-table', array(
            array('type' => 'select', 'name' => 'rating', 'label' => 'Rating', 'options' => array(
                '1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5',
            )),
            array('type' => 'select', 'name' => 'hidden', 'label' => 'Disembunyikan', 'options' => array('1' => 'Ya', '0' => 'Tidak')),
            array('type' => 'text', 'name' => 'account', 'label' => 'Bisnis'),
            array('type' => 'text', 'name' => 'author', 'label' => 'Penulis'),
        ));
    }

    private function reviews_query($filters, $search = '', $length = NULL, $start = 0, $order = 'r.review_id', $direction = 'DESC')
    {
        $this->db->select('r.*, a.display_name AS account_name, a.handle AS account_handle, u.display_name AS author_name, u.email AS author_email')
            ->from('sek_review r')
            ->join('sek_account a', 'a.account_id = r.account_id', 'left')
            ->join('sek_user u', 'u.user_id = r.user_id', 'left');
        $this->apply_date($filters, 'r.');
        $rating = $this->field($filters, 'rating');
        if ($rating !== '') $this->db->where('r.rating', (int) $rating);
        $hidden = $this->field($filters, 'hidden');
        if ($hidden === '1') {
            $this->db->where('r.hidden_at IS NOT NULL', NULL, FALSE);
        } elseif ($hidden === '0') {
            $this->db->where('r.hidden_at IS NULL', NULL, FALSE);
        }
        $account = $this->field($filters, 'account');
        if ($account !== '') {
            $this->db->group_start()->like('a.display_name', $account)->or_like('a.handle', $account)->group_end();
        }
        $author = $this->field($filters, 'author');
        if ($author !== '') {
            $this->db->group_start()->like('u.display_name', $author)->or_like('u.email', $author)->group_end();
        }
        if ($search !== '') {
            $this->db->group_start()
                ->like('a.display_name', $search)->or_like('a.handle', $search)
                ->or_like('u.display_name', $search)->or_like('u.email', $search)
                ->or_like('r.body', $search)
                ->group_end();
        }
        if ($length === NULL) return (int) $this->db->count_all_results();
        return $this->db->order_by($order, $direction)->limit((int) $length, (int) $start)->get()->result_array();
    }

    public function ops_reviews()
    {
        if (!$this->access('sek_reviews')) return;
        $this->render_list('admin/ops/reviews', 'sek_reviews_heading', '/admin/ops/reviews',
            $this->reviews_config_filters(),
            array('ID', 'Bisnis', 'Penulis', 'Rating', 'Ulasan', 'Status', 'Dibuat', ''),
            array(
                array('data' => 'review_id', 'name' => 'r.review_id', 'className' => 'whitespace-nowrap px-3 py-3 font-mono text-xs'),
                array('data' => 'account_html', 'name' => 'a.display_name', 'type' => 'html', 'className' => 'px-3 py-3 text-xs'),
                array('data' => 'author_html', 'name' => 'u.display_name', 'type' => 'html', 'className' => 'px-3 py-3 text-xs'),
                array('data' => 'rating', 'name' => 'r.rating', 'className' => 'whitespace-nowrap px-3 py-3 text-xs'),
                array('data' => 'body_html', 'name' => 'r.body', 'type' => 'html', 'orderable' => FALSE, 'className' => 'px-3 py-3 text-xs'),
                array('data' => 'status_html', 'name' => 'r.hidden_at', 'type' => 'html', 'className' => 'whitespace-nowrap px-3 py-3'),
                array('data' => 'created_at', 'name' => 'r.created_at', 'className' => 'whitespace-nowrap px-3 py-3 text-xs'),
                array('data' => 'actions_html', 'name' => 'r.review_id', 'type' => 'html', 'orderable' => FALSE, 'className' => 'px-3 py-3 text-right'),
            ), '/admin/ops/reviews/data');
    }

    public function ops_reviews_data()
    {
        if (!$this->has_admin_menu_code('sek_reviews')) { $this->datatable_server->error(403); return; }
        $config = $this->reviews_config_filters();
        $filters = $this->finance_filter_panel->filters($config);
        $can = $this->has_admin_access_code('sek_reviews_update');
        $this->datatable_server->respond(
            array(1 => 'r.review_id', 2 => 'a.display_name', 3 => 'u.display_name', 4 => 'r.rating', 7 => 'r.created_at'),
            function () use ($filters) { return $this->reviews_query($filters); },
            function ($search) use ($filters) { return $this->reviews_query($filters, $search); },
            function ($search, $length, $start, $order, $direction) use ($filters, $can) {
                $rows = $this->reviews_query($filters, $search, $length, $start, $order, $direction);
                foreach ($rows as &$row) {
                    $hidden = !empty($row['hidden_at']);
                    $row['account_html'] = '<div class="font-medium text-slate-900">' . $this->esc($row['account_name'] ?? '') . '</div><div class="text-slate-400">@' . $this->esc($row['account_handle'] ?? '') . '</div>';
                    $row['author_html'] = '<div class="font-medium text-slate-900">' . $this->esc($row['author_name'] ?? '') . '</div><div class="text-slate-400">' . $this->esc($row['author_email'] ?? '') . '</div>';
                    $body = $this->esc(mb_substr((string) ($row['body'] ?? ''), 0, 120));
                    if (!empty($row['reply_body'])) {
                        $body .= '<div class="mt-1 text-slate-400">↳ ' . $this->esc(mb_substr((string) $row['reply_body'], 0, 80)) . '</div>';
                    }
                    $row['body_html'] = $body;
                    $row['status_html'] = $hidden
                        ? '<span class="inline-flex rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-800">Disembunyikan</span>'
                        : '<span class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">Tampil</span>';
                    $items = array();
                    if ($can) {
                        $items[] = '<form method="post" action="/admin/ops/reviews/' . (int) $row['review_id'] . '/toggle" class="contents">'
                            . $this->dt_csrf_field()
                            . '<button type="submit" role="menuitem" class="flex min-h-10 w-full items-center gap-2 rounded-lg px-3 text-sm font-medium ' . ($hidden ? 'text-emerald-700 hover:bg-emerald-50' : 'text-rose-700 hover:bg-rose-50') . ' focus:bg-slate-50 focus:outline-none">'
                            . ($hidden ? 'Pulihkan' : 'Sembunyikan') . '</button></form>';
                    }
                    $row['actions_html'] = $this->action_menu('review-' . (int) $row['review_id'], $items);
                }
                unset($row);
                return $rows;
            },
            array('max_length' => 200, 'default_order' => 'r.review_id')
        );
    }

    public function ops_review_toggle($review_id = 0)
    {
        if (!$this->access('sek_reviews', 'sek_reviews_update') || !$this->require_post()) return;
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

    private function media_config_filters()
    {
        return $this->filter_config('#ops-data-table', array(
            array('type' => 'select', 'name' => 'purpose', 'label' => 'Tujuan', 'options' => array(
                'avatar' => 'avatar', 'cover' => 'cover', 'post' => 'post', 'chat' => 'chat', 'document' => 'document',
            )),
            array('type' => 'select', 'name' => 'orphan', 'label' => 'Orphan', 'options' => array('1' => 'Ya', '0' => 'Tidak')),
            array('type' => 'text', 'name' => 'owner', 'label' => 'Pemilik'),
            array('type' => 'range', 'name' => 'size', 'label' => 'Ukuran (KB)'),
        ));
    }

    private function media_query($filters, $search = '', $length = NULL, $start = 0, $order = 'm.media_id', $direction = 'DESC')
    {
        $this->db->select('m.*, u.display_name AS owner_name, u.email AS owner_email')
            ->from('sek_media m')
            ->join('sek_user u', 'u.user_id = m.owner_user_id', 'left');
        $this->apply_date($filters, 'm.');
        $purpose = $this->field($filters, 'purpose');
        if ($purpose !== '') $this->db->where('m.purpose', $purpose);
        $orphan = $this->field($filters, 'orphan');
        if ($orphan === '1') {
            $this->db->where('NOT EXISTS (SELECT 1 FROM sek_account a WHERE a.avatar_media_id = m.media_id OR a.cover_media_id = m.media_id)'
                . ' AND NOT EXISTS (SELECT 1 FROM sek_post_media pm WHERE pm.media_id = m.media_id)'
                . ' AND NOT EXISTS (SELECT 1 FROM sek_message msg WHERE msg.media_id = m.media_id)'
                . ' AND NOT EXISTS (SELECT 1 FROM sek_account ba WHERE ba.stnk_media_id = m.media_id'
                . ' OR ba.vehicle_photo_media_id = m.media_id OR ba.vehicle_selfie_media_id = m.media_id)', NULL, FALSE);
        } elseif ($orphan === '0') {
            $this->db->where('(EXISTS (SELECT 1 FROM sek_account a WHERE a.avatar_media_id = m.media_id OR a.cover_media_id = m.media_id)'
                . ' OR EXISTS (SELECT 1 FROM sek_post_media pm WHERE pm.media_id = m.media_id)'
                . ' OR EXISTS (SELECT 1 FROM sek_message msg WHERE msg.media_id = m.media_id)'
                . ' OR EXISTS (SELECT 1 FROM sek_account ba WHERE ba.stnk_media_id = m.media_id'
                . ' OR ba.vehicle_photo_media_id = m.media_id OR ba.vehicle_selfie_media_id = m.media_id))', NULL, FALSE);
        }
        $owner = $this->field($filters, 'owner');
        if ($owner !== '') {
            $this->db->group_start()->like('u.display_name', $owner)->or_like('u.email', $owner)->group_end();
        }
        $size = $this->range($filters, 'size');
        if ($size['min'] !== '') $this->db->where('m.size_bytes >=', ((int) $size['min']) * 1024);
        if ($size['max'] !== '') $this->db->where('m.size_bytes <=', ((int) $size['max']) * 1024);
        if ($search !== '') {
            $this->db->group_start()->like('u.display_name', $search)->or_like('u.email', $search)
                ->or_like('m.path', $search)->group_end();
        }
        if ($length === NULL) return (int) $this->db->count_all_results();
        return $this->db->order_by($order, $direction)->limit((int) $length, (int) $start)->get()->result_array();
    }

    public function ops_media()
    {
        if (!$this->access('sek_media_admin')) return;
        $stats = $this->db->select('COUNT(*) AS total, COALESCE(SUM(size_bytes),0) AS bytes', FALSE)
            ->get('sek_media')->row_array();
        $this->render_list('admin/ops/media', 'sek_media_admin_heading', '/admin/ops/media',
            $this->media_config_filters(),
            array('ID', 'Pemilik', 'Tujuan', 'Ukuran', 'Status', 'Dibuat', ''),
            array(
                array('data' => 'media_id', 'name' => 'm.media_id', 'className' => 'whitespace-nowrap px-3 py-3 font-mono text-xs'),
                array('data' => 'owner_html', 'name' => 'u.display_name', 'type' => 'html', 'className' => 'px-3 py-3 text-xs'),
                array('data' => 'purpose', 'name' => 'm.purpose', 'className' => 'whitespace-nowrap px-3 py-3 text-xs'),
                array('data' => 'size_kb', 'name' => 'm.size_bytes', 'type' => 'kb', 'className' => 'whitespace-nowrap px-3 py-3 text-xs'),
                array('data' => 'status_html', 'name' => 'm.status', 'type' => 'html', 'className' => 'whitespace-nowrap px-3 py-3'),
                array('data' => 'created_at', 'name' => 'm.created_at', 'className' => 'whitespace-nowrap px-3 py-3 text-xs'),
                array('data' => 'actions_html', 'name' => 'm.media_id', 'type' => 'html', 'orderable' => FALSE, 'className' => 'px-3 py-3 text-right'),
            ), '/admin/ops/media/data', array(
                'ops_media_stats' => is_array($stats) ? $stats : array('total' => 0, 'bytes' => 0),
                'ops_can_update' => $this->has_admin_access_code('sek_media_admin_update'),
            ));
    }

    public function ops_media_data()
    {
        if (!$this->has_admin_menu_code('sek_media_admin')) { $this->datatable_server->error(403); return; }
        $config = $this->media_config_filters();
        $filters = $this->finance_filter_panel->filters($config);
        $can = $this->has_admin_access_code('sek_media_admin_update');
        $this->datatable_server->respond(
            array(1 => 'm.media_id', 2 => 'u.display_name', 3 => 'm.purpose', 4 => 'm.size_bytes', 5 => 'm.status', 6 => 'm.created_at'),
            function () use ($filters) { return $this->media_query($filters); },
            function ($search) use ($filters) { return $this->media_query($filters, $search); },
            function ($search, $length, $start, $order, $direction) use ($filters, $can) {
                $rows = $this->media_query($filters, $search, $length, $start, $order, $direction);
                foreach ($rows as &$row) {
                    $row['owner_html'] = '<div class="font-medium text-slate-900">' . $this->esc($row['owner_name'] ?? '') . '</div><div class="text-slate-400">' . $this->esc($row['owner_email'] ?? '') . '</div>';
                    $row['size_kb'] = (int) round(((int) $row['size_bytes']) / 1024);
                    $row['status_html'] = $this->badge($row['status']);
                    $items = array();
                    if ($can) {
                        $items[] = '<form method="post" action="/admin/ops/media/' . (int) $row['media_id'] . '/delete" class="contents" data-web-confirm data-web-confirm-title="Hapus media" data-web-confirm-message="Berkas dihapus dari disk. Media yang masih dipakai dipertahankan." data-web-confirm-accept="Hapus">'
                            . $this->dt_csrf_field()
                            . '<button type="submit" role="menuitem" class="flex min-h-10 w-full items-center gap-2 rounded-lg px-3 text-sm font-medium text-rose-700 hover:bg-rose-50 focus:bg-rose-50 focus:outline-none">Hapus media</button></form>';
                    }
                    $row['actions_html'] = $this->action_menu('media-' . (int) $row['media_id'], $items);
                }
                unset($row);
                return $rows;
            },
            array('max_length' => 200, 'default_order' => 'm.media_id')
        );
    }

    public function ops_media_delete($media_id = 0)
    {
        if (!$this->access('sek_media_admin', 'sek_media_admin_update') || !$this->require_post()) return;
        $media = $this->sek_media_model->find((int) $media_id);
        if (is_array($media) && (int) $this->sek_media_model->referenced_count((int) $media_id) === 0) {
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
        if (!$this->access('sek_app_release')) return;
        $path = FCPATH . 'data/app/latest.json';
        $latest = array();
        if (is_file($path)) {
            $decoded = json_decode((string) file_get_contents($path), TRUE);
            if (is_array($decoded)) $latest = $decoded;
        }
        $this->render_admin('admin/ops/release', 'sek_app_release_heading', '/admin/ops/release', array(
            'ops_latest' => $latest,
            'ops_apk_exists' => is_file(FCPATH . 'data/app/byderr.apk'),
            'ops_apk_size' => is_file(FCPATH . 'data/app/byderr.apk') ? (int) filesize(FCPATH . 'data/app/byderr.apk') : 0,
            'ops_can_update' => $this->has_admin_access_code('sek_app_release_update'),
            'ops_status' => (string) $this->session->flashdata('admin_ops_status'),
            'ops_error' => (string) $this->session->flashdata('admin_ops_error'),
        ));
    }

    public function ops_release_publish()
    {
        if (!$this->access('sek_app_release', 'sek_app_release_update') || !$this->require_post()) return;
        $version = trim((string) $this->input->post('version', TRUE));
        $build = (int) $this->input->post('build', TRUE);
        $notes = trim((string) $this->input->post('notes', TRUE));
        if (!preg_match('/^\d+\.\d+\.\d+$/', $version) || $build <= 0) {
            $this->session->set_flashdata('admin_ops_error', 'invalid_meta');
            redirect('/admin/ops/release');
            return;
        }
        $apk_path = FCPATH . 'data/app/byderr.apk';
        if (!empty($_FILES['apk']['name'])) {
            if ((int) $_FILES['apk']['error'] !== UPLOAD_ERR_OK) {
                $this->session->set_flashdata('admin_ops_error', 'upload_failed');
                redirect('/admin/ops/release');
                return;
            }
            $tmp = (string) $_FILES['apk']['tmp_name'];
            $size = (int) $_FILES['apk']['size'];
            $head = (string) file_get_contents($tmp, FALSE, NULL, 0, 2);
            $name = strtolower((string) $_FILES['apk']['name']);
            if (!str_ends_with($name, '.apk') || $size <= 0 || $size > 120 * 1024 * 1024 || $head !== 'PK') {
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
        if (!$this->access('sek_broadcast')) return;
        $this->render_admin('admin/ops/broadcast', 'sek_broadcast_heading', '/admin/ops/broadcast', array(
            'ops_can_update' => $this->has_admin_access_code('sek_broadcast_update'),
            'ops_status' => (string) $this->session->flashdata('admin_ops_status'),
            'ops_sent' => (int) $this->session->flashdata('admin_ops_sent'),
        ));
    }

    public function ops_broadcast_send()
    {
        if (!$this->access('sek_broadcast', 'sek_broadcast_update') || !$this->require_post()) return;
        $title = trim((string) $this->input->post('title', TRUE));
        $body = trim((string) $this->input->post('body', TRUE));
        $audience = (string) $this->input->post('audience', TRUE);
        if (!in_array($audience, array('all', 'drivers', 'personal'), TRUE)) $audience = 'all';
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

    // ---------------------------------------------------------------- events admin

    public function ops_events()
    {
        if (!$this->access('sek_events_admin')) return;
        $rows = array();
        if ($this->db->table_exists('sek_event')) {
            $rows = $this->db->select("e.*, a.display_name AS account_name, a.handle, u.display_name AS host_name, "
                    . "(SELECT COALESCE(SUM(t.quantity),0) FROM sek_event_ticket t WHERE t.event_id = e.event_id AND t.status = 'registered') AS registered_count, "
                    . "(SELECT COALESCE(SUM(t.quantity),0) FROM sek_event_ticket t WHERE t.event_id = e.event_id AND t.status = 'registered' AND t.checked_in_at IS NOT NULL) AS checked_in_count, "
                    . "(SELECT COALESCE(SUM(t.total),0) FROM sek_event_ticket t WHERE t.event_id = e.event_id AND t.payment_status = 'paid') AS paid_total, "
                    . "(SELECT COUNT(*) FROM sek_event_ticket t WHERE t.event_id = e.event_id AND t.status = 'registered') AS tickets_count", FALSE)
                ->from('sek_event e')
                ->join('sek_account a', 'a.account_id = e.account_id', 'left')
                ->join('sek_user u', 'u.user_id = e.user_id', 'left')
                ->order_by('e.start_at', 'DESC')->limit(300)->get()->result_array();
        }
        $this->render_admin('admin/ops/events', 'sek_events_admin_heading', '/admin/ops/events', array(
            'ops_events' => $rows,
        ));
    }

    public function ops_event($event_id = 0)
    {
        if (!$this->access('sek_events_admin')) return;
        $event = NULL;
        if ($this->db->table_exists('sek_event')) {
            $event = $this->db->select('e.*, a.display_name AS account_name, a.handle, u.display_name AS host_name, u.email AS host_email')
                ->from('sek_event e')
                ->join('sek_account a', 'a.account_id = e.account_id', 'left')
                ->join('sek_user u', 'u.user_id = e.user_id', 'left')
                ->where('e.event_id', (int) $event_id)->limit(1)->get()->row_array();
        }
        if (!is_array($event)) { show_404(); return; }
        $tickets = array();
        if ($this->db->table_exists('sek_event_ticket')) {
            $tickets = $this->db->select('t.*, u.display_name AS user_name, u.email AS user_email')
                ->from('sek_event_ticket t')
                ->join('sek_user u', 'u.user_id = t.user_id', 'left')
                ->where('t.event_id', (int) $event_id)
                ->order_by('t.ticket_id', 'ASC')->limit(500)->get()->result_array();
        }
        $summary = array('tickets' => 0, 'registered' => 0, 'checked_in' => 0, 'paid' => 0, 'paid_total' => 0.0);
        foreach ($tickets as $ticket) {
            if ((string) $ticket['status'] === 'registered') {
                $summary['tickets']++;
                $summary['registered'] += (int) $ticket['quantity'];
                if ($ticket['checked_in_at'] !== NULL) $summary['checked_in'] += (int) $ticket['quantity'];
                if ((string) $ticket['payment_status'] === 'paid') {
                    $summary['paid']++;
                    $summary['paid_total'] += (float) $ticket['total'];
                }
            }
        }
        $this->render_admin('admin/ops/event_detail', 'sek_events_admin_heading', '/admin/ops/events', array(
            'ops_event' => $event,
            'ops_tickets' => $tickets,
            'ops_summary' => $summary,
        ));
    }

    // ---------------------------------------------------------------- integrations admin

    public function ops_integrations()
    {
        if (!$this->access('sek_integrations_admin')) return;
        $webhooks = array();
        $deliveries = array();
        $keys = array();
        if ($this->db->table_exists('sek_webhook')) {
            $webhooks = $this->db->select("w.webhook_id, w.account_id, w.url, w.events, w.active, w.created_at, w.updated_at, a.display_name AS account_name, "
                    . "(SELECT COUNT(*) FROM sek_webhook_delivery d WHERE d.webhook_id = w.webhook_id) AS deliveries_count, "
                    . "(SELECT COUNT(*) FROM sek_webhook_delivery d WHERE d.webhook_id = w.webhook_id AND d.status = 'failed') AS failed_count, "
                    . "(SELECT COUNT(*) FROM sek_webhook_delivery d WHERE d.webhook_id = w.webhook_id AND d.status = 'pending') AS pending_count", FALSE)
                ->from('sek_webhook w')
                ->join('sek_account a', 'a.account_id = w.account_id', 'left')
                ->order_by('w.webhook_id', 'DESC')->limit(200)->get()->result_array();
            if ($this->db->table_exists('sek_webhook_delivery')) {
                $deliveries = $this->db->select('d.delivery_id, d.webhook_id, d.event, d.status, d.attempts, d.response_code, d.created_at, d.delivered_at, w.url, a.display_name AS account_name')
                    ->from('sek_webhook_delivery d')
                    ->join('sek_webhook w', 'w.webhook_id = d.webhook_id', 'left')
                    ->join('sek_account a', 'a.account_id = w.account_id', 'left')
                    ->order_by('d.delivery_id', 'DESC')->limit(100)->get()->result_array();
            }
        }
        if ($this->db->table_exists('sek_api_key')) {
            $keys = $this->db->select('k.key_id, k.account_id, k.name, k.key_prefix, k.scopes, k.active, k.last_used_at, k.created_at, k.revoked_at, a.display_name AS account_name')
                ->from('sek_api_key k')
                ->join('sek_account a', 'a.account_id = k.account_id', 'left')
                ->order_by('k.key_id', 'DESC')->limit(100)->get()->result_array();
        }
        $this->render_admin('admin/ops/integrations', 'sek_integrations_admin_heading', '/admin/ops/integrations', array(
            'ops_webhooks' => $webhooks,
            'ops_deliveries' => $deliveries,
            'ops_api_keys' => $keys,
            'ops_status' => (string) $this->session->flashdata('admin_ops_status'),
        ));
    }

    public function ops_integration_redeliver($delivery_id = 0)
    {
        if (!$this->access('sek_integrations_admin') || !$this->require_post()) return;
        if (!$this->db->table_exists('sek_webhook_delivery')) { redirect('/admin/ops/integrations'); return; }
        $delivery = $this->db->where('delivery_id', (int) $delivery_id)->limit(1)
            ->get('sek_webhook_delivery')->row_array();
        if (!is_array($delivery)) {
            $this->session->set_flashdata('admin_ops_status', 'not_found');
            redirect('/admin/ops/integrations');
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_webhook_delivery', array(
            'webhook_id' => (int) $delivery['webhook_id'],
            'event' => (string) $delivery['event'],
            'payload' => (string) $delivery['payload'],
            'status' => 'pending',
            'attempts' => 0,
            'next_attempt_at' => $now,
            'created_at' => $now,
        ));
        $this->session->set_flashdata('admin_ops_status', 'redelivered');
        redirect('/admin/ops/integrations');
    }
}
