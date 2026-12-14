<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$lang['sek_delivery_fee_heading'] = 'Ongkos kirim';
$lang['delivery_intro'] = 'Ongkos kirim dihitung sistem dari jarak rute OSRM tanpa AI. Untuk zona khusus, atur "Ongkir khusus zona" di menu Area.';
$lang['delivery_title'] = 'Tarif umum ongkos kirim';
$lang['delivery_formula_note'] = 'Rumus: biaya dasar + (jarak rute dibulatkan ke atas per langkah × tarif per km), lalu dibatasi minimal/maksimal dan dibulatkan.';
$lang['delivery_base_fee'] = 'Biaya dasar';
$lang['delivery_per_km'] = 'Tarif per km';
$lang['delivery_step_km'] = 'Langkah jarak (km)';
$lang['delivery_min_fee'] = 'Minimal ongkir';
$lang['delivery_max_fee'] = 'Maksimal ongkir';
$lang['delivery_round_to'] = 'Bulatkan ke atas ke';
$lang['delivery_rush_multiplier'] = 'Pengali jam sibuk';
$lang['delivery_rush_hint'] = 'Nilai di bawah 1 dianggap nonaktif; di atas 1 mengalikan ongkir pada 06.00–09.00 dan 16.00–19.30 waktu penyedia. Zona khusus tetap memakai tarif tetap.';
$lang['delivery_areas_title'] = 'Zona khusus (Area)';
$lang['delivery_areas_hint'] = 'Area aktif dengan ongkir khusus memakai tarif tetap bila titik tujuan berada di dalam poligonnya.';
$lang['delivery_areas_empty'] = 'Belum ada area dengan ongkir khusus.';
$lang['delivery_area_fee'] = 'Ongkir khusus';
$lang['delivery_manage_areas'] = 'Kelola area';
$lang['delivery_edit'] = 'Ubah';
$lang['delivery_save'] = 'Simpan konfigurasi';
$lang['delivery_saved'] = 'Konfigurasi ongkos kirim disimpan.';
$lang['delivery_save_failed'] = 'Konfigurasi ongkos kirim gagal disimpan.';
$lang['delivery_error_numbers'] = 'Nilai ongkos kirim harus berupa angka positif yang valid.';
$lang['delivery_error_range'] = 'Minimal ongkir tidak boleh lebih besar dari maksimal ongkir.';
$lang['delivery_error_rush'] = 'Pengali jam sibuk harus antara 1 dan 5.';
