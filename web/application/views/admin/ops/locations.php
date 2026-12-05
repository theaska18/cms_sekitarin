<?php defined('BASEPATH') OR exit('No direct script access allowed');
$ops_heading = 'Lokasi pengguna';
$ops_intro = 'Posisi GPS terakhir setiap akun beserta waktu pembaruannya. Kosong berarti akun belum pernah mengirim lokasi.';
$this->load->view('admin/ops/_table', get_defined_vars());
