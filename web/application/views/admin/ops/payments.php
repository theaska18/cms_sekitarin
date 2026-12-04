<?php defined('BASEPATH') OR exit('No direct script access allowed');
$ops_heading = 'Transaksi';
$ops_intro = 'Pembayaran order via Duitku. Filter status, channel, order, dan tanggal.';
$this->load->view('admin/ops/_table', get_defined_vars());
