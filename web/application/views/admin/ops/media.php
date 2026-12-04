<?php defined('BASEPATH') OR exit('No direct script access allowed');
$stats = isset($ops_media_stats) ? $ops_media_stats : array('total' => 0, 'bytes' => 0);
$ops_heading = 'Media';
$ops_intro = 'Berkas terunggah: ' . (int) $stats['total'] . ' file · ' . number_format(((int) $stats['bytes']) / 1048576, 1) . ' MB. Filter tujuan, pemilik, ukuran, dan orphan.';
$this->load->view('admin/ops/_table', get_defined_vars());
