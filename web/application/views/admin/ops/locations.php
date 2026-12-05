<?php defined('BASEPATH') OR exit('No direct script access allowed');
$ops_heading = 'Lokasi pengguna';
$ops_intro = 'Posisi GPS terakhir setiap pengguna beserta waktu pembaruannya. Akun bisnis tidak ditampilkan.';
$this->load->view('admin/ops/_table', get_defined_vars());
