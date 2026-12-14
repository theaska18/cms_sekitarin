<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$lang['sek_ai_config_heading'] = 'Konfigurasi AI';
$lang['sek_ai_config_description'] = 'Hubungkan penyedia AI yang kompatibel dengan OpenAI agar pengajuan verifikasi identitas baru dapat diperiksa otomatis.';
$lang['sek_ai_config_focus'] = 'URL penyedia, kunci API, model, dan sakelar verifikasi otomatis.';
$lang['ai_intro'] = 'Verifikasi identitas dapat diperiksa AI begitu pengajuan dikirim. Jika AI tidak diaktifkan, belum dikonfigurasi, atau terjadi error, pengajuan tetap masuk antrean peninjauan manual.';
$lang['ai_provider_title'] = 'Penyedia AI';
$lang['ai_provider_hint'] = 'Gunakan endpoint chat completions yang kompatibel dengan OpenAI. Isi URL dasar (misalnya https://api.openai.com/v1) atau URL /chat/completions lengkap.';
$lang['ai_api_url'] = 'URL API';
$lang['ai_api_url_hint'] = 'URL dasar atau endpoint chat completions lengkap.';
$lang['ai_api_key'] = 'Kunci API';
$lang['ai_api_key_hint'] = 'Kunci disimpan terenkripsi dan tidak ditampilkan lagi secara penuh.';
$lang['ai_api_key_keep'] = 'Kosongkan untuk mempertahankan kunci yang tersimpan.';
$lang['ai_api_key_missing'] = 'Belum ada kunci tersimpan.';
$lang['ai_model'] = 'Model';
$lang['ai_model_hint'] = 'Nama model sesuai penyedia (misalnya gpt-4o-mini).';
$lang['ai_model_custom'] = 'Ketik nama model atau pilih saran.';
$lang['ai_verify_toggle'] = 'Verifikasi pengajuan identitas baru dengan AI';
$lang['ai_verify_hint'] = 'Jika dimatikan, semua pengajuan menunggu peninjauan manual.';
$lang['ai_save'] = 'Simpan konfigurasi';
$lang['ai_test'] = 'Tes koneksi';
$lang['ai_test_hint'] = 'Simpan dahulu, lalu tes. Tes memakai kunci yang tersimpan.';
$lang['ai_last_check'] = 'Tes terakhir';
$lang['ai_never'] = 'Belum pernah dites';
$lang['ai_enabled_badge'] = 'Verifikasi AI aktif';
$lang['ai_disabled_badge'] = 'Verifikasi AI nonaktif';
$lang['ai_fallback_note'] = 'Jika permintaan AI gagal, timeout, atau jawabannya tidak jelas, pengajuan dibiarkan menunggu peninjauan manual.';
$lang['ai_status_saved'] = 'Konfigurasi AI disimpan.';
$lang['ai_status_save_failed'] = 'Konfigurasi AI gagal disimpan.';
$lang['ai_status_test_ok'] = 'Tes koneksi berhasil.';
$lang['ai_status_test_failed'] = 'Tes koneksi gagal.';
$lang['ai_error_api_url_invalid'] = 'URL API harus diawali http:// atau https://.';
$lang['ai_error_api_url_required'] = 'URL API wajib diisi saat verifikasi AI diaktifkan.';
$lang['ai_error_model_required'] = 'Model wajib diisi saat verifikasi AI diaktifkan.';
$lang['ai_error_api_key_required'] = 'Kunci API wajib diisi saat verifikasi AI diaktifkan.';
$lang['ai_redirect_note'] = 'Menyimpan atau menguji akan memuat ulang halaman ini.';
$lang['ai_confidence_note'] = 'Pengajuan hanya disetujui otomatis saat model yakin; hasil yang meragukan masuk peninjauan manual.';

$lang['ai_provider_vendor'] = 'Vendor';
$lang['ai_vendor_custom'] = 'Kustom / lainnya';
$lang['ai_vendor_hint'] = 'Pilih vendor agar URL API terisi otomatis. Pilih Kustom untuk memasukkan URL lain yang kompatibel OpenAI.';
$lang['ai_vendor_url_hint'] = 'Terisi otomatis untuk vendor yang dikenal; hanya bisa diedit untuk Kustom atau Ollama.';
$lang['ai_vision_warning'] = 'Verifikasi identitas membutuhkan model yang bisa membaca gambar (image_url). Model teks saja akan gagal dan kembali ke peninjauan manual.';

$lang['ai_load_models'] = 'Muat model dari API';
$lang['ai_models_loading'] = 'Memuat model…';
$lang['ai_models_loaded_suffix'] = 'model ditemukan.';
$lang['ai_models_error'] = 'Gagal memuat model.';

$lang['ai_model_select_placeholder'] = 'Pilih model';
$lang['ai_model_custom_option'] = 'Lainnya / ketik manual…';

$lang['ai_price_title'] = 'Harga awal order dengan AI';
$lang['ai_price_toggle'] = 'Biarkan AI menyarankan harga awal order';
$lang['ai_price_hint'] = 'Saat pemesan menekan Berikutnya, AI mengisi harga awal berdasarkan jarak, durasi, medan, kota, dan negara. Pemesan tetap bisa mengubahnya.';
$lang['ai_price_note'] = 'Memakai penyedia dan model yang sama di atas. Jika AI nonaktif atau gagal, aplikasi memakai perkiraan jarak dasar.';

$lang['ai_route_title'] = 'Jarak dan durasi rute';
$lang['ai_route_hint'] = 'Order menghitung jarak dan durasi di server, jadi aplikasi tidak bisa memalsukan perjalanan pendek. Kosongkan untuk memakai server OSRM publik.';
$lang['ai_route_url'] = 'Server rute (URL dasar OSRM)';
$lang['ai_route_note'] = 'OSRM mandiri menghindari batas server publik. Jika server rute tidak dapat dihubungi, backend memakai estimasi garis lurus.';

$lang['ai_place_title'] = 'Verifikasi nama area';
$lang['ai_place_hint'] = 'Sebelum AI mengganti nama atau mengarsipkan area, worker mengecek nama ke sumber peta.';
$lang['ai_place_provider'] = 'Sumber peta';
$lang['ai_place_osm'] = 'OpenStreetMap (Photon/Nominatim)';
$lang['ai_place_google'] = 'Google Places';
$lang['ai_place_foursquare'] = 'Foursquare';
$lang['ai_place_key'] = 'Kunci API peta (Google/Foursquare)';
$lang['ai_place_key_hint'] = 'Kosongkan untuk mempertahankan kunci. OSM tidak butuh kunci.';
$lang['ai_delivery_title'] = 'Ongkos kirim (sistem, tanpa AI)';
$lang['ai_delivery_hint'] = 'Tarif umum dari jarak rute: biaya dasar + (jarak dibulatkan ke atas per langkah × tarif per km), dengan minimal/maksimal dan pembulatan. Tidak memakai AI. Zona khusus memakai kolom "Ongkir khusus" di menu Area.';
$lang['ai_delivery_base_fee'] = 'Biaya dasar';
$lang['ai_delivery_per_km'] = 'Tarif per km';
$lang['ai_delivery_step_km'] = 'Langkah jarak (km)';
$lang['ai_delivery_min_fee'] = 'Minimal ongkir';
$lang['ai_delivery_max_fee'] = 'Maksimal ongkir';
$lang['ai_delivery_round_to'] = 'Bulatkan ke atas ke';
$lang['ai_delivery_rush_multiplier'] = 'Pengali jam sibuk';
$lang['ai_delivery_rush_hint'] = 'Nilai di bawah 1 dianggap nonaktif; di atas 1 mengalikan ongkir pada 06.00–09.00 dan 16.00–19.30 waktu penyedia. Zona khusus tetap memakai tarif tetap.';
$lang['ai_error_delivery_numbers'] = 'Nilai ongkir harus berupa angka positif yang valid.';
$lang['ai_error_delivery_range'] = 'Minimal ongkir tidak boleh lebih besar dari maksimal ongkir.';
$lang['ai_error_delivery_rush'] = 'Pengali jam sibuk harus antara 1 dan 5.';
