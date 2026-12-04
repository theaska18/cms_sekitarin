<?php defined('BASEPATH') OR exit('No direct script access allowed');
$ops_heading = 'Pencairan';
$ops_intro = 'Permintaan pencairan saldo driver/kurir. Tandai sudah dibayar setelah transfer manual.';
$ops_top_html = '<a href="/admin/ops/payouts/fee" class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-800 hover:bg-slate-50">Aturan komisi</a>';
$this->load->view('admin/ops/_table', get_defined_vars());
