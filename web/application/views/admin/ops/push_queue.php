<?php defined('BASEPATH') OR exit('No direct script access allowed');
$ops_heading = 'Notifikasi push';
$ops_intro = 'Antrean pengiriman FCM. Filter status, pengguna, judul, dan tanggal.';
$this->load->view('admin/ops/_table', get_defined_vars());
