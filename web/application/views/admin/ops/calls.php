<?php defined('BASEPATH') OR exit('No direct script access allowed');
$ops_heading = 'Panggilan';
$ops_intro = 'Riwayat panggilan langsung dan grup. Buka diagnostik untuk melihat log WebRTC.';
$ops_crumb = 'Panggilan';
$top = '<a href="/admin/ops/calls/debug" class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-800 hover:bg-slate-50">Diagnostik (' . (int) ($ops_debug_total ?? 0) . ')</a>';
if (!empty($ops_can_update)) {
    $top .= '<form method="post" action="/admin/ops/calls/debug/purge" class="flex items-center gap-2">'
        . '<input type="hidden" name="' . html_escape($csrf_token_name) . '" value="' . html_escape($csrf_hash) . '">'
        . '<input type="number" name="days" min="1" max="90" value="7" class="min-h-10 w-16 rounded-lg border border-slate-300 px-2 text-sm">'
        . '<button class="min-h-10 rounded-lg bg-slate-900 px-3 text-sm font-semibold text-white">Hapus lebih lama</button></form>';
}
$ops_top_html = $top;
$this->load->view('admin/ops/_table', get_defined_vars());
