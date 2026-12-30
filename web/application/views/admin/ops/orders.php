<?php defined('BASEPATH') OR exit('No direct script access allowed');
$ops_heading = 'Pesanan';
$ops_intro = 'Order chat antara pemesan dan driver. Gunakan filter untuk menyaring status, penanda, harga, dan tanggal.';
$ops_top_html = '<a href="/admin/ops/disputes" class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Sengketa</a>';
$this->load->view('admin/ops/_table', get_defined_vars());
