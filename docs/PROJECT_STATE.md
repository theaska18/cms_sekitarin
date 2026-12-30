# Project State

Terakhir diperbarui: 2026-12-04

Dokumen ini merangkum kondisi repository agar sesi baru tidak kehilangan konteks
penting. Aturan kerja utama tetap ada di [`AGENTS.md`](../AGENTS.md).

## Status saat ini

- Versi aplikasi terakhir yang dirilis: `1.0.52` (`web/application/config/version.php`).
- Jenis bisnis (2026-12-07): `terapis` menjadi **Terapis / Pijat**
  (`self_improvement`) dan tipe baru **Jasa Panggilan** (`jasa_panggilan`,
  `home_repair_service`) ditambahkan lewat
  `20261207170000_sekitar_jasa_panggilan.sql`.
- Katalog barang/jasa (2026-12-07): `sek_service` mendapat `track_stock`,
  `stock_quantity`, `stock_min`, `min_order`, `discount_price`, dan `image_media_id`; media purpose
  `service` dapat diunggah dan dibaca pengguna login. Migration
  `20261207150000_sekitar_service_stock_image.sql` dan
  `20261207160000_sekitar_service_min_stock.sql` dan
  `20261207180000_sekitar_service_discount.sql`.
- Halaman publik **Kontak** (2026-12-07): formulir `/contact` menyimpan pesan ke
  `sek_contact_message` dengan honeypot, rate limit 3 pesan/10 menit per IP,
  captcha slide-puzzle bawaan (PNG dibuat di server, posisi target di sesi, sekali pakai, toleransi 7 px), dan
  Cloudflare Turnstile bila `TURNSTILE_SITE_KEY`/`TURNSTILE_SECRET` diisi. Admin
  membalas lewat menu **Application → Contact messages**
  (`/admin/ops/contact-messages`, kode `sek_contact_messages`); migration
  `20261207090000_sekitar_contact_messages.sql`. Nama web di `sys_property`
  (`web_name`) diubah menjadi **ByDerr**.
- SEO landing (2026-12-07): `/sitemap.xml`, `robots.txt`, canonical, meta
  description unik per halaman, Open Graph/Twitter Card, JSON-LD
  Organization/MobileApplication, dan halaman fitur/tentang ditulis ulang dalam
  Bahasa Indonesia. Verifikasi Search Console bisa lewat
  `GOOGLE_SITE_VERIFICATION` (meta tag di `<head>`).
- Sistem update satu klik sudah tersedia di **System → Update**.
- Migration CI3 lama di `web/application/migrations/` sudah dihapus.
- Baseline schema ada di [`database/schema.sql`](../database/schema.sql).
- Perubahan database rilis memakai `database/migrations/*.sql`.
- Generator rilis ada di [`tools/build_update.py`](../tools/build_update.py).
- Katalog update terakhir: `1.0.52`. Audit lanjutan 2026-11-19 (draft delete,
  concurrency, cancel_pending, cancellation history, fiscal validation,
  integrasi, dan hardening) sudah termasuk dalam rilis 1.0.30.
- Area peta Sekitar (2026-12-04): menu **Application → Area** menggambar
  poligon bangunan/wilayah. Usaha di dalam poligon otomatis masuk
  (`sek_account.area_id`), peta aplikasi menampilkannya sebagai satu ikon
  bangunan dengan daftar usaha, dan area yang bertabrakan ditolak. Migration:
  `20261204000100_sekitar_areas.sql` (tabel `sek_area`, kolom `area_id`,
  `unit_label`, `area_locked`, `area_excluded`). Menu harus di-grant manual
  lewat System → Tenant/Role Menu Access. Area juga menyimpan wilayah
  administratif otomatis (negara, region, kota, distrik) dari reverse geocode
  Photon; migration `20261204000200_sekitar_area_admin_fields.sql`, dan tombol
  **Perbarui wilayah administratif** tersedia di halaman detail area.
  Seeding massal mal/pasar kota besar dari OpenStreetMap memakai
  `tools/import_osm_areas.py` (Overpass + Photon, cek duplikat/overlap); saat ini
  ±298 area aktif untuk 20 kota besar.
- Menu **Lokasi pengguna** (2026-12-05): halaman `/admin/ops/locations`
  menampilkan semua akun personal (akun bisnis tidak ditampilkan) beserta posisi GPS terakhir, sumber, mode lokasi dan
  waktu pembaruannya, dengan tautan Google Maps. Menu `sek_locations` di-seed
  lewat `20261205000100_sekitar_locations_menu.sql`.
- Apache app container (2026-12-05): `docker/apache/mpm_prefork.conf` memakai
  `MaxRequestWorkers 150` (plafon, bukan reservasi) dan
  `MaxConnectionsPerChild 800` agar worker didaur ulang setelah 800 request.
- Ringkasan CMS (2026-12-04): halaman **Overview** punya kartu keuangan —
  saldo Duitku (live dari API disbursement bila kredensial diisi, selain itu
  estimasi `pembayaran lunas - pencairan dibayar`), saldo user siap cair,
  saldo pencairan yang diproses, dan komisi
  (`saldo Duitku - saldo user - saldo pencairan`). Angka dihitung di
  `Admin_ops::finance_summary()`.
- PostgreSQL production (2026-12-04): `cms_sekitarin_pg` (PostGIS 16, 5434)
  melayani `cms_sekitarin_app_pg` (8089) dan WebSocket publik
  `cms_sekitarin_ws` (8090). Push PG: `tools/push_worker_pg.php`; backup PG
  harian: `docker/pg_backup.sh` -> `database_backup/pg/`.
- MySQL lama sudah dihapus (2026-12-05): container `cms_sekitarin_app`,
  `cms_sekitarin_db`, `cms_sekitarin_push` dan service `cms-app`, `cms-db`,
  `sekitar-push` di `docker-compose.yml` dihapus. Dump final
  `database_backup/mysql-final-*.sql.gz` dan volume `cms_sekitarin_db_data`
  disimpan di disk (tidak dikelola Compose) minimal 30 hari. Cron
  `sek_maintenance purge` berjalan di `cms_sekitarin_app_pg`.
  Rollback memerlukan definisi service MySQL dari riwayat Git.
- Uji cutover (2026-12-04, pada salinan restore `cmsdb_sekitarin_qa`): restore
  `pg_restore` 113 tabel + PostGIS OK; register, upload/hapus media, verifikasi
  identitas (kirim/tarik), panggilan langsung (ringing/heartbeat/answer/end),
  chat + reaksi + delivered/read, order chat (buat/tawar/setujui/selesai/rating),
  dan CMS finance (buat akun + export CSV) semuanya berhasil. Dump pasca-cutover:
  `database_backup/pg/sekitarin-postcut-*.dump`.
- **AI verification** (2026-12-04): menu Application → Konfigurasi AI
  (`sek_ai_config`) untuk URL API, kunci terenkripsi, model, dan sakelar
  verifikasi otomatis. Saat aktif, pengajuan identitas diperiksa model
  OpenAI-compatible; hasil yakin langsung disetujui/ditolak, sedangkan error,
  timeout, jawaban tidak jelas, atau nonaktif tetap ke peninjauan manual. Hasil
  AI tersimpan di `sek_verification.ai_*` dan tampil di detail verifikasi CMS.
- **AI job queue** (2026-12-04): `sek_job_queue` + worker `sekitar-ai-pg`
  (`php index.php sek_ai_worker run`). Verifikasi dokumen tidak lagi menunggu
  AI di request; laporan area juga masuk antrian dan AI hanya menerapkan rename
  (confidence ≥0.85) atau archive (≥0.90), sisanya manual. Sebelum menerapkan,
  worker mencocokkan nama ke sumber peta yang dipilih (OSM/Photon+Nominatim,
  Google Places, atau Foursquare).
- Migration terbaru: `20261204000100_sekitar_areas.sql`, `20261126000100_add_finance_revision.sql`,
  `20261125000100_add_notification_feed_indexes.sql`,
  `20261119001600_unique_api_secret.sql`, dan
  `20261119001500_unique_reconciliation_journal_line.sql`.
- Rilis `1.0.31` mencakup DataTable server-side untuk jurnal dashboard
  (tenant-scoped, posted-only, dengan filter tanggal/nomor/deskripsi/nilai/sumber),
  konversi waktu semua DataTable ke zona browser setelah load/pagination,
  penyelarasan tampilan dashboard dengan daftar Finance, dokumentasi klien PHP
  integrasi, dan format timestamp UTC ISO pada contoh API.
- Rilis `1.0.32` menambahkan generator satu tahun fiskal (Januari–Desember)
  beserta 12 periode akuntansi bulanan. Tombol generate disembunyikan untuk
  tahun yang sudah memiliki tahun fiskal. Generator memakai access code baru
  `fin_fiscal_year_generate`, yang tidak diberikan otomatis dan harus
  di-assign lewat System → Tenant/Role Menu Access.
- Rilis `1.0.33` menambahkan import Pelanggan dan Pemasok dengan template
  Excel/CSV. Kode yang sudah ada dilewati dan dilaporkan di pesan hasil.
  Import memakai access code baru `fin_customers_import` dan
  `fin_suppliers_import`, yang harus di-assign lewat System → Tenant/Role
  Menu Access. Rilis ini juga menyembunyikan aksi Jadikan Draft pada data
  integrasi yang sudah dibatalkan.
- Rilis `1.0.34` mengubah filter tanggal pada halaman integrasi faktur
  penjualan dan tagihan pembelian: tidak lagi memakai rentang default 7 hari,
  sehingga dokumen bertanggal maju atau lama tetap terlihat sampai pengguna
  memilih rentang tanggal sendiri.
- Rilis `1.0.35` memperbaiki export/import pajak: export menulis tarif
  maksimal 2 desimal dan import menerima format lama `11.000000`, desimal
  koma `11,00`, serta tanda persen `11%`.
- Rilis `1.0.36` menyembunyikan kolom dan filter Tenant pada daftar Peran
  dan Pengguna jika pengguna tidak memiliki akses `app_role_tenant` /
  `app_user_tenant`, tanpa mengubah tenant scoping di server.
- Rilis `1.0.37` mencakup: filter status integrasi default `received` dan
  Reset mengembalikan ke status tersebut; form Jadikan Draft integrasi memakai
  default pajak yang sama dengan form Faktur Penjualan/Tagihan Pembelian
  (`default_output_tax_id` / `default_input_tax_id`); serta riwayat
  System → Update menampilkan kolom Keterangan berisi changelog rilis.
- Rilis `1.0.38` menambahkan polling feed notifikasi topbar setiap 10 detik.
  Badge dan daftar preview diperbarui tanpa reload halaman; polling berhenti
  saat tab browser tidak aktif dan tidak menumpuk request.
- Rilis `1.0.39` mencakup polling notifikasi 60 detik dengan cursor
  `since_id`, penanda lonceng dan titik merah pada favicon yang langsung
  hilang saat notifikasi dibuka, index `(user_id, notification_id)` dan
  `(user_id, view_flag)` pada `app_notification`, serta kolom Status di
  seluruh daftar Finance dipindahkan tepat setelah kolom Tindakan dengan
  urutan DataTable yang disesuaikan.
- Rilis `1.0.40` membuat semua input autocomplete read-only setelah nilai
  dipilih dan menampilkan tombol close sebelum icon pencarian untuk
  mengosongkan nilai serta hidden target. Form User diselaraskan dengan
  wrapper/icon Finance dan input pencarian karyawan tidak ikut auto-width.
  Panah dropdown select memakai panah kustom pada 0.75rem dari tepi, termasuk
  layout RTL.
- Rilis `1.0.41` menyegarkan tampilan topbar admin: gradient biru ke indigo
  yang lebih terang, highlight tipis di tepi atas, bayangan yang menguat saat
  halaman di-scroll (`assets/js/admin-topbar.js`), dan garis bawah topbar
  dihapus agar menyatu dengan area kerja. Mode gelap memakai gradient navy ke
  indigo yang tetap terbaca.
- Rilis `1.0.42` memperbaiki "Jadikan Draft" pada integrasi faktur penjualan dan
  tagihan pembelian: kode pajak dipilih otomatis dari tarif `tax_percent` pada
  data integrasi (bukan hanya default tenant), sehingga draft tidak lagi gagal
  dengan `total_mismatch` saat default tenant 0% atau tarifnya berbeda. Pesan
  validasi juga menyebut penyebab spesifik (`tax_id_required`, `tax_id_invalid`,
  `total_mismatch`, `document_save_error`, `document_control_account_missing`,
  `document_settings_missing`) di semua bahasa, bukan lagi "Periksa kolom ini."
- Rilis `1.0.43` mengembalikan pemilihan pajak form Jadikan Draft integrasi ke
  default tenant (`default_output_tax_id` / `default_input_tax_id`) dan
  menghapus penolakan `total_mismatch`, sehingga draft tetap tersimpan walau
  totalnya berbeda dari total data integrasi. Validasi kode pajak aktif dan
  label error spesifik dari 1.0.42 tetap berlaku.
- Rilis `1.0.44` menghapus rentang tanggal default 7 hari pada daftar Faktur
  Penjualan dan Tagihan Pembelian. Filter tanggal tampil kosong dan daftar
  menampilkan semua dokumen tenant sampai pengguna memilih rentang, sehingga
  dokumen bertanggal mundur/maju tidak lagi tersembunyi. Preset tanggal list
  lain tidak berubah.
- Rilis `1.0.45` memperbaiki tombol Hapus Draft: JavaScript memakai URL
  `/admin/finance/delete_draft/{slug}/{id}` yang sesuai route, sehingga tidak
  lagi 404, dan status `draft_deleted` kini tampil sebagai "Draft berhasil
  dihapus." pada daftar dokumen, transaksi, jurnal, dan pembayaran. Kolom
  Tindakan pada menu integrasi juga memakai ikon untuk Jadikan Draft, Lihat
  Draft, dan Lihat Dokumen.
- Rilis `1.0.46` melengkapi ikon pada menu Tindakan di daftar Faktur
  Penjualan, Tagihan Pembelian, Pembayaran Pelanggan/Pemasok, dan Rekonsiliasi
  Bank: Ubah, Ajukan persetujuan, Posting, dan Selesai. Hapus Draft dan
  Batalkan sudah berikon sebelumnya.
- Rilis `1.0.47` mengembalikan pengguna ke list integrasi setelah Simpan Draft
  (filter `status=processed` + banner "Draf tersimpan.") alih-alih membuka form
  edit draft. Deep link filter pada list Finance kini juga diterapkan sejak
  load pertama DataTable.
- Rilis `1.0.48` menambahkan revisi setelah posting untuk Faktur Penjualan dan
  Tagihan Pembelian. Aksi **Revisi** mengajukan persetujuan (flow cancel per
  menu); saat disetujui, jurnal asli dibalik, dokumen asli berstatus `revised`,
  dan draft pengganti bernomor baru dibuat dengan `revision_of_id` untuk
  diedit lalu diposting ulang. Status `revision_pending`/`revised`, filter
  status baru, link "Revisi dari/Diganti oleh", dan migration
  `20261126000100_add_finance_revision.sql` termasuk dalam rilis ini.
- Rilis `1.0.49` membuat API integrasi mengikuti rantai revisi: DELETE
  menelusuri `revision_of_id` ke dokumen terbaru, membalas 200 bila rantai
  berakhir `cancelled`, atau 409 dengan status sebenarnya bila pengganti masih
  aktif. Revisi juga mengarahkan inbox ke dokumen pengganti sehingga
  pembatalannya otomatis menandai submission `cancelled` dan persediaan bisa
  unpost Finance.
- Rilis `1.0.50` memperbaiki `cancel_linked_cancelled()` agar memeriksa
  dokumen terbaru pada rantai revisi. Sebelumnya submission dengan dokumen
  asli `revised` dan pengganti `cancelled` dibalas 500 "Unable to cancel
  submission" saat Unpost Finance; sekarang dibalas 200 dan inbox ditandai
  `cancelled`.
- Rilis `1.0.51` menyeragamkan paging DataTable: default 50 baris, opsi
  50/100/200, dan batas server 200. Konstanta ada di `Datatable_server`
  (`DEFAULT_LENGTH`, `MAX_LENGTH`, `page_size_options()`); default client dan
  clamp `preXhr` ada di `admin-datatables.js`; filter baris panel Finance dan
  pilihan per halaman Property/Tenant memakai nilai yang sama.
- Rilis `1.0.52` menghapus rentang tanggal default 7 hari dari seluruh daftar
  Finance (transaksi, jurnal, pembayaran, transfer, rekonsiliasi, faktur,
  tagihan, dan integrasi). Input tanggal tampil kosong sampai pengguna memilih
  rentang. Laporan keuangan tetap memakai periode default.
- Test environment `cms_test` memakai salinan `web/` di `/home/theaska/project/cms_test/app`.
- Dump installer `web/data/cmsdb-latest.sql.gz` sudah diperbarui dan berisi
  `sys_update` serta `sys_update_migration`.
- Installer mendukung dua mode: restore dari backup, atau sambung ke database
  yang sudah ada lalu hanya menulis `web/.env`.

## Sekitar (aplikasi mobile)

- `cms_sekitarin` menjadi backend dan operasional aplikasi **Sekitar** (Flutter,
  iOS/Android). Visi produk dan roadmap ada di [`../AGENTS.md`](../AGENTS.md).
- Fase 0 selesai 2026-11-26: scope MVP (akun, profil, chat, map, post dasar),
  tipe akun usaha, peta OpenStreetMap/MapLibre, login email + password, dan media
  lokal + backup. Order/ride-hailing ditunda.
- Kontrak Fase 1–2 ada di [`SEKITAR_ERD.md`](SEKITAR_ERD.md) dan
  [`SEKITAR_API_V1.md`](SEKITAR_API_V1.md).
- Fase 1–5 sudah diimplementasikan: migrasi identitas, akun, sosial, chat, dan
  post (`20261126000200`–`20261126000600`); API `/api/v1` untuk auth, profil,
  perangkat, consent, tipe akun, akun, media lokal (gambar/video/dokumen), kontak,
  blokir, laporan, jam buka, anggota/staff, percakapan, pesan, read receipt,
  typing, live location grup, lokasi dasar akun, presence realtime, `GET /nearby`
  berbasis spatial index, serta post/feed (kontak + radius 2 km), like, komentar,
  dan grid profil. Gateway WebSocket `sekitar-ws` berjalan di port 8090 dengan
  protokol di [`SEKITAR_REALTIME.md`](SEKITAR_REALTIME.md).
- Notifikasi in-app dan push pipeline tersedia: `sek_notification`,
  `sek_push_queue`, endpoint `/notifications` dan `/me/push-token`, serta worker
  `sekitar-push` (FCM HTTP v1). Kredensial FCM diletakkan di
  `secrets/fcm-service-account.json`; tanpa file itu queue ditandai `skipped`.
  Detail: [`SEKITAR_PUSH.md`](SEKITAR_PUSH.md).
- Fase 6 tersedia: katalog `sek_service` (product/service/ride), order
  makanan/jasa/ride dengan state machine, riwayat `sek_order_event`, pembayaran
  tunai/transfer manual, dan notifikasi order. Detail:
  [`SEKITAR_ORDERS.md`](SEKITAR_ORDERS.md).
- Akses media diperbaiki: foto post dapat dilihat pengguna terautentikasi lain,
  avatar grup dapat dilihat semua anggota percakapan,
  media chat hanya untuk anggota percakapan, dan media yang masih dipakai tidak
  dapat dihapus.
- Akun usaha punya `is_active` + `active_until` (aktif maksimal 24 jam,
  harus diaktifkan ulang dari Setelan) dan
  `location_mode` (`fixed`/`realtime`). `nearby` mengembalikan `is_active`
  sehingga peta dapat menandai usaha yang tutup. Mode realtime
  memperbarui lokasi/presence berkala; peta menandai akun sendiri dengan
  `is_own` dan melakukan polling nearby.
- Post dapat diedit (`PATCH /posts/{id}` caption/media) dan dihapus oleh pembuat
  atau owner/manager akun. Feed menandai `feed_source`
  (`own`/`contact`/`nearby`) + `distance_m`; posisi viewer dipakai hanya
  untuk memfilter radius feed, bukan untuk membagikan lokasi; bila tidak ada
  akun nearby, feed menampilkan post publik 7 hari terakhir (`feed_source`
  `recent`). Peta hanya
  menampilkan akun `fixed` bila consent viewer belum aktif; akun
  realtime/presence muncul setelah “Bagikan lokasi” diaktifkan.
- Fase 7 dimulai: aplikasi Flutter dipisah ke repo sendiri,
  [`../../flutter_sekitarin/`](../../flutter_sekitarin/README.md), dengan auth
  (username publik + konfirmasi password), tambah kontak lewat username, chat
  direct/grup (buat grup, kelola anggota, ganti nama), peta OSM/nearby,
  feed/post, edit profil/ganti password, ganti/buat akun, consent, dan
  notifikasi in-app. `flutter analyze` tanpa error; tes unit lulus. Android/iOS
  memakai HTTP cleartext khusus development.
- Perbaikan feed (2026-11-29): radius dibatasi maksimal 2 km dan fallback
  `recent_public` di luar radius dihapus; feed hanya berisi akun sendiri,
  kontak tersimpan, dan akun dalam radius 2 km.
- Landing page Sekitarin (2026-12-01): desain dirapikan (hero dua kolom,
  screenshot asli di frame HP, kartu fitur dengan ikon SVG, kartu harga UMKM,
  CTA unduh, layout responsif); CSS Tailwind dibangun ulang agar kelas baru ikut.
- Landing page Sekitarin (2026-12-01): memakai **screenshot asli** aplikasi
  (Peta dan layar Verifikasi Identitas) di hero dan bagian "Tampilan
  aplikasi"; kartu posting UMKM tetap ilustrasi karena feed berisi foto
  pribadi.
- Landing page Sekitarin (2026-12-01): tambah bagian **Untuk UMKM &
  pengusaha kecil** — jualan dari mana saja, tampil di peta, posting jualan
  gratis terlihat dalam radius 2 km, cocok dengan kebiasaan masyarakat
  Indonesia yang suka jajan.
- Rilis Flutter `0.12.164+180` (2026-12-01): input **Promo** di layar buat
  post hanya muncul untuk akun bisnis; akun personal tidak melihat toggle
  maupun teks promo, dan API memaksa `is_promo=false`/`promo_text=null`
  untuk post milik akun personal (create maupun update).
- Rilis Flutter `0.12.163+179` (2026-12-01): pencarian alamat memakai
  **negara perangkat** (locale sistem, bukan bahasa aplikasi) untuk
  mengutamakan hasil lokal; hasil negara lain hanya muncul bila tidak ada
  hasil lokal. Parameter `country` (ISO alpha-2) ikut di cache key.
- Rilis Flutter `0.12.167+183` (2026-12-01): label menu "Hapus pesan"
  pada chat diganti **Hapus percakapan**. Untuk chat direct, menghapus
  percakapan hanya menyembunyikannya (riwayat dikosongkan); pesan baru dari
  lawan chat otomatis mengaktifkan kembali keanggotaan
  (`reactivate_direct_members`), memunculkan percakapan di daftar, dan
  mengirim event `conversation.revived` agar daftar chat langsung memuat
  ulang. Grup tetap keluar permanen. Ruang chat juga memakai polling
  pengaman tiap 20 detik meski WebSocket terhubung.
- Hardening keamanan (2026-12-02): `CI_ENV=production` untuk container app
  (error PHP tidak lagi ditampilkan), `expose_php=Off` lewat
  `docker/php/security.ini`, port app & MySQL di-bind ke `127.0.0.1`
  (`8088`, `3308`) agar tidak bisa diakses langsung dari internet, header
  keamanan (HSTS, X-Frame-Options, Referrer-Policy, Permissions-Policy,
  nosniff) ditambahkan di `web/.htaccess` + `a2enmod headers`, dan login CMS
  dibatasi 5 percobaan / 15 menit per IP+username (`sek_rate_limit`).
- Perbaikan feed (2026-12-02): jarak `distance_m` untuk post di sekitar
  tidak lagi dibulatkan menjadi 0 saat dua akun berada di titik yang sama
  (minimum 1 m), sehingga badge "Sekitar" kembali menampilkan angka.
- Fitur **order lewat chat (tahap 2)** (2026-12-02): pemesan dapat
  memberi **rating 1–5 + ulasan** setelah order selesai
  (`POST /chat-orders/{id}/rate`, juga memperbarui `sek_review`), kartu
  order tetap tampil di chat sebagai riwayat. Endpoint
  `GET /me/chat-orders?role=driver|requester` untuk riwayat di tab Bisnis.
  Payload akun/kontak/peta menyertakan `order_busy` sehingga avatar dan
  marker driver berwarna merah selama order aktif. Migrasi
  `20261202000400_sekitar_chat_order_rating.sql`.
- Fitur **order lewat chat (tahap 1)** (2026-12-02): ikon bisnis di kotak
  tulis chat membuka menu bisnis; driver (`driver_*`/`courier`) punya menu
  **Order** dengan peta titik awal/tujuan, rute OSRM driving, dan harga awal
  opsional. Backend menambah tabel `sek_chat_order`, kolom
  `country_code`/`currency_code` di `sek_account`, endpoint
  `conversations/{id}/chat-orders` + `chat-orders/{id}/...`
  (offer/counter/accept/request-cancel/approve-cancel/reject-cancel/
  cancel/finish), guard **driver_busy**, serta event WebSocket
  `chat_order.updated` dan push `order_request`. Kartu order di chat
  menampilkan status, harga, dan aksi sesuai peran.
- Fitur **dashboard bisnis** (2026-12-02): akun bisnis mendapat tab
  tengah **Bisnis** berisi **Pesanan masuk** (reuse layar pesanan mode
  provider) dan **Rating**: rata-rata bintang, daftar ulasan, serta balasan
  pemilik usaha. Backend menambah route `accounts/{id}/reviews` yang
  sebelumnya belum terdaftar (404) dan endpoint `reviews/{id}/reply`
  (owner/manager, maks 500 karakter) dengan kolom `reply_body`,
  `replied_at`, `replied_by` pada `sek_review`
  (`20261202000200_sekitar_review_reply.sql`).
- Fitur **laporan akun** (2026-12-02): aplikasi bisa melaporkan akun dari
  menu chat atau profil (alasan: spam, pelecehan, penipuan, tidak pantas,
  lainnya) lewat `POST /reports`. CMS mendapat menu **Laporan akun**
  (`/admin/application/reports`) berisi daftar akun terlaporkan dengan
  jumlah laporan terbuka/total, detail laporan, tombol **Blokir**
  (men-suspend pemilik + mencabut semua sesi perangkat) dan **Aktifkan
  kembali**, serta **Tandai selesai**. API menolak akun non-aktif
  (`account_inactive` 403). Migrasi
  `20261202000100_sekitar_account_reports.sql`.
- Rilis Flutter `0.12.181+197` (2026-12-02): badge "Sekitar" di sisi
  kanan kartu post dihapus karena jarak sudah tampil di baris meta di bawah
  nama ("438 m dari kamu"); backend kini juga memakai jarak minimum 1 m
  agar angka tidak hilang saat dua akun berada di titik yang sama.
- Rilis Flutter `0.12.180+196` (2026-12-02): mode cari fokus — saat kolom
  filter/pencarian difokuskan, header dan menu bawah disembunyikan (body
  memakai safe area atas) sehingga hanya kolom, chip, dan hasil yang tampil;
  ikon kiri kolom berubah menjadi panah kembali untuk keluar dari mode cari
  (chat, call log, dan peta).
- Rilis Flutter `0.12.178+194` (2026-12-02): filter mengambang diberi
  jarak 6 px ke list agar tidak terlalu mepet; navigasi rute mendapat
  **panduan suara** (`flutter_tts`, Bahasa Indonesia) yang membacakan
  manuver saat berubah dan mendekati 200 m / 80 m / 30 m, berhenti saat
  rute dihentikan atau halaman ditutup. Termasuk perbaikan fokus langsung
  saat Mulai (0.12.176–177) dan tinggi filter terukur.
- Rilis Flutter `0.12.174+190` (2026-12-02): jarak di bawah filter chat
  dirapatkan, panel filter Post & Log Telepon dibuat transparan sehingga
  list terlihat di belakangnya, dan posisi peta saat navigasi kembali ke
  tengah pengguna (offset 25% dibatalkan); geser manual tetap mematikan
  auto-follow.
- Rilis Flutter `0.12.173+189` (2026-12-02): filter pencarian chat, call
  log, dan peta memakai komponen yang sama (`AppSearchField`, radius 22,
  font 13). Filter di chat/feed/call log kini mengambang transparan dan list
  tetap terlihat di belakangnya. "Hapus semua" call log pindah ke ikon di
  header. Pencarian alamat berjalan tiap ketikan (debounce 300 ms) dan
  diurutkan **paling dekat** di server. Directions: geser peta tidak lagi
  snap-back (auto-follow berhenti sampai tombol pusatkan ditekan) dan posisi
  pengguna digeser ±25% dari bawah agar jalan di depan terlihat.
- Rilis Flutter `0.12.160+176` (2026-12-01): peta bisa mencari **alamat**
  (autocomplete Photon/OSM lewat backend, cache `sek_geocode_cache`) dan
  menyimpan **titik favorit per pengguna** (`sek_favorite_place`). Mode
  **Pilih tujuan** memakai crosshair presisi + reverse geocode, tekan lama
  peta menaruh pin merah, dan titik itu bisa langsung dirutekan (dengan
  konfirmasi bila sudah ada rute aktif). Migrasi
  `20261201000700_sekitar_geocode_favorites.sql`; endpoint
  `GET /geocode/search`, `GET /geocode/reverse`,
  `GET|POST /me/favorite-places`, `DELETE /me/favorite-places/{id}`.
- Rilis Flutter `0.12.145+161` s/d `0.12.147+163` (2026-12-01): log
  telepon dirapikan — filter Semua/Tidak dijawab/Panggilan masuk/keluar,
  label arah yang jelas, badge terverifikasi, pencarian nama, hapus per
  panggilan (`sek_call_hidden`), Hapus semua, dan empty state.
- Rilis Flutter `0.12.144+160` (2026-12-01): label bisnis di post
  menyesuaikan jenis (Bisnis · Warung/Car driver/...), profil usaha memakai
  judul Menu/Layanan dan tombol Pesan makanan/antar/jasa, plus tombol Rute.
- Rilis Flutter `0.12.143+159` (2026-12-01): post akun bisnis menampilkan
  label **Bisnis** (bukan UMKM) dan tombol **Chat/Rute**; payload post
  menyertakan koordinat lokasi usaha.
- Rilis Flutter `0.12.142+158` (2026-12-01): peta punya pencarian, filter
  kategori, daftar usaha, dan tombol daftar; feed punya filter
  Semua/Sekitar/Kontak; profil usaha menaruh Chat/Pesan di atas; layar
  verifikasi menampilkan panduan 1-2-3.
- Rilis Flutter `0.12.141+157` (2026-12-01): verifikasi identitas jadi item
  pertama di Setelan; nama akun personal terkunci setelah terverifikasi
  (API `identity_locked` 403); landing page CMS dirombak untuk Sekitarin
  (hero, fitur, kelebihan, CTA unduh APK, brand `web_name=Sekitarin`, ikon app).
- Rilis Flutter `0.12.140+156` (2026-12-01): layar tetap menyala saat
  panggilan video (`FLAG_KEEP_SCREEN_ON`); panggilan suara memakai sensor
  proximity hanya di earpiece dan tetap menyala saat speaker aktif.
- Rilis Flutter `0.12.139+155` (2026-12-01): badge jenis bisnis selalu
  biru, hijau bila pemilik terverifikasi, di semua avatar (chat, kontak,
  log telepon, feed, profil, setelan, pesanan, peta). Payload panggilan
  menyertakan `verified`.
- Rilis Flutter `0.12.138+154` (2026-12-01): badge terverifikasi di
  feed (centang hijau di kanan nama akun personal, badge kanan-bawah avatar
  bisnis berwarna hijau) dan marker peta memakai ikon hijau tanpa centang.
  Payload post menyertakan `verified` (dari identitas pemilik).
- Rilis Flutter `0.12.137+153` (2026-12-01): hardening privasi verifikasi:
  NIK dienkripsi AES-256-GCM (`nik_enc`), consent `identity` tercatat dengan
  versi kebijakan + device, penarikan consent menghapus foto/NIK/identitas
  dan badge, retensi otomatis (90/30/180 hari) lewat `sek_maintenance purge`
  (cron host 03:00), audit `media_viewed`, halaman publik `/privacy`, dan
  dokumen `docs/PRIVACY.md` (RoPA, retensi, breach 3x24 jam, DPIA, MFA).
- Rilis Flutter `0.12.136+152` (2026-12-01): verifikasi identitas manual
  (e-KTP + selfie memegang e-KTP) lewat menu CMS "Verifikasi Identitas".
  Satu `sek_identity` per `sek_user` dengan `nik_hash` unik (1 NIK = 1 user);
  persetujuan memverifikasi semua akun pengguna (personal + bisnis, termasuk
  akun baru). Badge hijau di peta, panel bisnis, profil, header chat, kontak,
  dan Setelan. Dokumen bersifat privat (hanya pemilik + admin berizin).
  Migrasi `20261201000100_sekitar_identity_verification.sql`.
- Rilis Flutter `0.12.135+151` (2026-12-01): cluster marker peta
  DIBATALKAN sesuai masukan; peta kembali seperti 0.12.133 (marker
  berdekatan tetap tampil sendiri-sendiri).
- Rilis Flutter `0.12.134+150` (2026-12-01): peta menggabungkan bisnis
  berdekatan (<=52 px layar) menjadi badge jumlah; ketuk badge untuk zoom,
  dan daftar bisnis muncul saat zoom >=17.5. Label disembunyikan bila terlalu
  rapat. Logika di `lib/ui/map/marker_cluster.dart` + unit test.
- Rilis Flutter `0.12.133+149` (2026-12-01): label marker memakai
  `Expanded` agar ikon tetap tepat di koordinat saat nama di kiri; bintang
  akun sendiri dihapus (ditandai ikon abu-abu).
- Rilis Flutter `0.12.132+148` (2026-12-01): ikon marker tepat di
  koordinat (alignment `1 - 2*iconCenter/width`), ikon 20% lebih besar, dan
  akun bisnis sendiri memakai ikon/badge abu-abu.
- Rilis Flutter `0.12.131+147` (2026-12-01): marker peta diperkecil
  setengah, berwarna biru (abu saat nonaktif), badge lebih kecil, dan nama
  bisnis di kiri/kanan ikon sesuai ruang layar.
- Rilis Flutter `0.12.130+146` (2026-12-01): SEMUA layar dilokalkan ke
  16 bahasa (chat 111 kunci, profil 71, pesanan 58, panggilan 55, peta/rute 51,
  feed 37, kontak 29, auth 28, home/setelan/notifikasi 20) plus helper bersama
  (status pesanan, waktu relatif, bulan, jarak, mata uang) dan nama jenis
  bisnis via `businessTypeName()`; total ±456 kunci di tabel `UiText`.
  Backend (pesan error API/push) masih Indonesia — fase berikutnya.
- Rilis Flutter `0.12.129+145` (2026-12-01): halaman Setelan sepenuhnya
  multibahasa (bagian, update, notifikasi, lokasi, usaha, pesanan, badge akun,
  dialog keluar) + judul Profil/Setelan; 27 kunci baru di 16 bahasa.
- Rilis Flutter `0.12.128+144` (2026-12-01): multibahasa 16 locale
  (`id, en, ms, th, es, zh, ar, ja, ko, hi, vi, de, fr, pt, nl, fil`) dengan
  `flutter_localizations` + gen-l10n, `LocaleController` (Ikuti sistem /
  pilih bahasa, fallback Inggris), menu Setelan → Bahasa, dan tes paritas ARB.
- Rilis Flutter `0.12.127+143` (2026-11-30): marker memakai
  `MarkerLayer(rotate: true)` sehingga ikon/badge/nama tetap tegak saat peta
  diputar (navigasi heading-up).
- Rilis Flutter `0.12.126+142` (2026-11-30): marker peta gaya Google Maps
  (ikon asli tanpa lingkaran, badge kecil, nama bisnis di bawah ikon).
- Rilis Flutter `0.12.125+141` (2026-11-30): bisnis aktif tampil di peta
  walau akun personal pemilik offline (`account_business_available` = aktif),
  dan navigasi rute tetap aktif saat halaman dibuka ulang dari header dengan
  peta heading-up.
- Rilis Flutter `0.12.124+140` (2026-11-30): tombol Mulai untuk navigasi
  rute (zoom 18 + ikuti posisi), kartu petunjuk arah belok/bundaran/tiba,
  dan ikon direction beranimasi di header aplikasi selama rute aktif.
- Rilis Flutter `0.12.123+139` (2026-11-30): rute di peta — tombol
  `Rute ke sini` di panel bisnis, halaman rute (garis OSRM, jarak/ETA),
  ikon rute aktif di header, dan hanya satu rute aktif dengan konfirmasi
  sebelum mengganti.
- Rilis Flutter `0.12.122+138` (2026-11-30): login ulang selalu menerbitkan
  `login_key` baru agar akun tersimpan bisa dipakai masuk tanpa password.
- Rilis Flutter `0.12.121+137` (2026-11-30): status `Berdering` hanya setelah
  perangkat penerima meng-ack lewat `ring_token`.
- Rilis Flutter `0.12.120+136` (2026-11-30): status panggilan keluar
  `Memanggil…` → `Berdering` memakai `delivered_at` + event `call.ringing`,
  termasuk endpoint `POST /calls/{id}/ringing`. Migrasi `delivered_at`.
- Rilis Flutter `0.12.119+135` (2026-11-30): Keluar langsung ke halaman
  login, status online log telepon realtime (15 detik) lewat `is_online` di
  ringkasan peer, dan ringkasan panggilan tak terjawab beruntun.
- Rilis Flutter `0.12.118+134` (2026-11-30): sesi lama otomatis mendapat
  `login_key` (`POST /auth/login-key`) agar akun langsung muncul di daftar
  masuk setelah update.
- Rilis Flutter `0.12.117+133` (2026-11-30): banyak akun di satu perangkat
  dengan `login_key` per akun (masuk tanpa password dari daftar), tombol
  Keluar hanya keluar akun, dan satu akun hanya aktif di satu perangkat
  (`auth/switch` + event `auth.revoked`). Migrasi `login_key_hash`.
- Rilis Flutter `0.12.116+132` (2026-11-30): rute speaker/earpiece
  diterapkan ulang setelah audio tersambung dan cadangan URL foto terakhir
  untuk halaman CallKit dari notifikasi.
- Rilis Flutter `0.12.115+131` (2026-11-30): video call default speaker,
  panggilan suara default earpiece; halaman CallKit dari notifikasi ditutup
  paksa lewat `finishIfOpen()` saat panggilan dibatalkan/ditolak.
- Rilis Flutter `0.12.114+130` (2026-11-30): satu m-line audio (sumber
  bridge menggantikan m-line awal) agar audio selalu masuk; plugin CallKit
  di-vendor dengan patch foto profil untuk semua halaman (ikon Person Android
  14 + URL foto per panggilan) dan halaman CallKit ditutup saat panggilan
  dibatalkan.
- Rilis Flutter `0.12.113+129` (2026-11-30): statistik audio diperbaiki
  (menjumlahkan semua receiver + SSRC audio), CallKit ditutup total saat
  panggilan dibatalkan, dan URL avatar CallKit diberi cache-buster.
- Rilis Flutter `0.12.112+128` (2026-11-30): pengawas video tidak lagi
  mengulang negosiasi (penyebab audio+video berhenti), nama peer memakai
  payload panggilan, dan nama/mute dipetakan lewat `stats-id`.
- Rilis Flutter `0.12.111+127` (2026-11-30): nama peer dari payload
  panggilan, foto profil saat kamera mati, jendela mini lebih besar/jelas,
  render tajam di mode PiP, dan log `callkit-avatar` untuk diagnosa foto
  notifikasi.
- Rilis Flutter `0.12.110+126` (2026-11-30): jendela mini memilih video
  lawan bicara atau kamera sendiri + tombol kembali, status mute lewat presence
  dan data channel, pengawas video 6 detik, dan PiP/mini ditutup saat panggilan
  berakhir.
- Rilis Flutter `0.12.109+125` (2026-11-30): menu statistik/diagnostik
  dihapus, inisial 2 huruf saat kamera mati (mute lewat presence), foto profil
  di layar memanggil dan CallKit (avatar publik), garis hijau preview hilang,
  PiP otomatis saat keluar aplikasi, dan panggilan tertutup di kedua sisi saat
  salah satu mengakhiri. Backend: media avatar dapat dibaca tanpa token.
- Rilis Flutter `0.12.108+124` (2026-11-30): UX panggilan — inisial saat
  kamera mati, sensor jarak untuk panggilan suara, foto profil di layar
  memanggil dan CallKit, tombol merah langsung mengakhiri, video tidak
  terpotong dengan latar blur, pratinjau membesar saat kontrol tampil, dan
  jendela mini panggilan di atas halaman chat lewat `CallSession`.
- Rilis Flutter `0.12.107+123` (2026-11-30): aktivitas `singleTask` + affinity
  bawaan agar menerima panggilan tidak membuka instance/task kedua (sebelumnya
  layar panggilan di satu jendela dan chat di jendela lain).
- Rilis Flutter `0.12.106+122` (2026-11-30): penerima panggilan dari notifikasi
  saat aplikasi di belakang: aktivitas didahulukan dan layar panggilan dibuka
  setelah aplikasi benar-benar aktif.
- Rilis Flutter `0.12.105+121` (2026-11-30): layar panggilan keluar
  di tengah penuh, CallKit ditutup setelah menerima, dan layar panggilan
  dicoba dibuka lagi saat aplikasi kembali ke depan.
- Rilis Flutter `0.12.104+120` (2026-11-30): kegagalan sinyal fatal ditutup
  rapi dengan pesan error, tidak meninggalkan layar panggilan beku.
- Rilis Flutter `0.12.103+119` (2026-11-30): ping XMPP tiap 20 detik agar
  WebSocket tidak ditutup setelah 60 detik (penyebab video freeze), penerima
  panggilan menunggu layar siap, dock responsif, mode grid/spotlight, reaksi
  emoji, dan picture-in-picture lewat tombol back.
- Rilis Flutter `0.12.102+118` (2026-11-30): tampilan panggilan video
  mengikuti InfinityOne Flutter (top bar, PiP, dock, menu, peserta, diagnostik);
  logika media tidak diubah.
- Rilis Flutter `0.12.101+117` (2026-11-30): tiap SSRC source map dapat
  m-line sendiri (`remote-video-N`) dan layar panggilan menampilkan track itu;
  ditambah statistik webrtc berkala untuk diagnosis video.
- Rilis Flutter `0.12.100+116` (2026-11-30): SSRC source map ditempel ke
  m-line audio/video yang ada (pola lib-jitsi processSourceMap) + diagnostik
  source-map/negosiasi/track.
- Rilis Flutter `0.12.99+115` (2026-11-30): perbaikan panggilan tanpa media —
  offer Jingle audio/video `sendrecv`, session-accept mempertahankan audio dan
  video, `focusjid` Jicofo diparse; iOS menambah izin mikrofon dan background
  audio/VoIP.
- Rilis Flutter `0.12.98+114` (2026-11-30): pemisah tanggal chat tidak
  sticky, hanya chip tanggal membulat tanpa panel putih; tidak bertumpuk.
- Rilis Flutter `0.12.97+113` (2026-11-30): `AppNetworkImage` dengan progress
  loading di semua gambar, avatar/foto profil kualitas paling rendah, thumbnail
  feed/profil/chat rendah, viewer resolusi penuh.
- Rilis Flutter `0.12.96+112` (2026-11-30): feed tablet masonry + padding
  samping, gambar kualitas rendah di feed (720 px) dan penuh di viewer,
  placeholder progress saat memuat.
- Rilis Flutter `0.12.95+111` (2026-11-30): sticky tanggal chat tidak lagi
  bertumpuk; hanya panel tanggal solid, area lain transparan.
- Rilis Flutter `0.12.94+110` (2026-11-30): grid post tablet memenuhi lebar
  penuh tanpa padding samping/batas 1240 dp.
- Rilis Flutter `0.12.93+109` (2026-11-30): balasan komentar satu tingkat
  (`parent_comment_id`), like komentar + time-ago, notifikasi sosial agregat
  per target (`… dan N lainnya`), klik notifikasi membuka post & menyorot
  komentar. Migrasi `sek_post_comment.parent_comment_id` dan
  `sek_notification.aggregate_key` diterapkan.
- Rilis Flutter `0.12.92+108` (2026-11-30): badge bisnis di avatar feed,
  zoom foto, carousel multi-foto + paginator, buat post maks 5 foto dengan
  urutan drag, komentar time-ago + like (migrasi `sek_post_comment_like`).
- Rilis Flutter `0.12.91+107` (2026-11-29): profil — nama sejajar tengah
  dengan foto, konten bawah ber-space samping, pemilih akun memakai avatar +
  badge bisnis, viewer foto standar `showPhotoViewer`.
- Rilis Flutter `0.12.90+106` (2026-11-29): profil sendiri — ganti akun di
  header, tanpa teks tipe akun, badge tipe pada foto akun bisnis, panel penuh
  tanpa radius, foto bisa di-zoom dan diganti.
- Rilis Flutter `0.12.89+105` (2026-11-29): feed tablet 2 kolom sejak 520
  dp (3 kolom sejak 1000 dp); panel post diberi border outline.
- Rilis Flutter `0.12.88+104` (2026-11-29): feed tablet dua kolom (sejak
  lebar konten 680 dp, termasuk portrait dengan rail) dan panel post radius 16
  dengan shadow serta konten ter-clip.
- Rilis Flutter `0.12.87+103` (2026-11-29): feed tablet menampilkan jarak
  lagi, tinggi kartu bervariasi, panel berwarna beda dari background; feed
  portrait memakai garis pemisah.
- Rilis Flutter `0.12.86+102` (2026-11-28): scroll chat menempel bawah
  sampai pengguna scroll; background profil mengikuti tema; post sendiri tanpa
  jarak/badge, kontak ikon saja; grid post tablet tinggi seragam, gambar penuh
  tanpa radius dan tanpa label sekitar.
- Rilis Flutter `0.12.85+101` (2026-11-28): pengaturan tema Sistem/Terang/
  Gelap, disimpan di prefs dan diterapkan langsung; peta tetap terang.
- Rilis Flutter `0.12.84+100` (2026-11-28): daftar kontak full-bleed tanpa
  radius/padding samping; feed satu kolom (portrait) full-bleed, gambar
  menempel tepi, padding diperkecil.
- Rilis Flutter `0.12.83+99` (2026-11-28): peta selalu mode terang di kedua
  tema; badge/ikon POI Google tetap disembunyikan.
- Rilis Flutter `0.12.82+98` (2026-11-28): interval cek update otomatis
  dikurangi dari 6 jam ke 15 menit (foreground) dan 1 jam (WorkManager).
- Rilis Flutter `0.12.81+97` (2026-11-28): tile Google memakai
  `apistyle=s.t:2|p.v:off` untuk menyembunyikan badge/ikon POI bawaan Google;
  jalan dan nama jalan tetap tampil.
- Rilis Flutter `0.12.80+96` (2026-11-28): badge update muncul tanpa
  menutup aplikasi — status queued disimpan, dipantau tiap 3 dtk, dan unduhan
  foreground (dengan progres) dimulai setelah ±15 dtk di Wi-Fi bila WorkManager
  tertunda; status disegarkan saat resume.
- Rilis Flutter `0.12.79+95` (2026-11-28): Setelan menampilkan versi/build
  terpasang untuk verifikasi update; tidak ada perubahan logika updater.
- Rilis Flutter `0.12.78+94` (2026-11-28): deteksi update memakai nama versi
  (bukan versionCode yang bergeser +2000 untuk APK arm64 split); manifest build
  2094 agar klien lama tetap melihat update. Termasuk tile Google Maps.
- Rilis Flutter `0.12.77+93` (2026-11-28): semua peta memakai tile Google
  Maps roadmap tanpa API key; mode gelap membalik warna tile.
- Rilis Flutter `0.12.76+92` (2026-11-28): update otomatis background via
  WorkManager (Wi-Fi, tetap jalan saat aplikasi ditutup), verifikasi SHA-256/
  ukuran, badge update di header saat APK siap, izin install-unknown-apps
  sekali, dan `latest.json` kini memuat `size` + `sha256`.
- Rilis Flutter `0.12.75+91` (2026-11-28): pemilih anggota grup, chat baru,
  dan tambah kontak hanya akun personal; teks biasa menyaring kontak, cari
  username wajib `@` dan harus identik (`@aska` ≠ `askam`); reaction tanpa
  border/background.
- Rilis Flutter `0.12.74+90` (2026-11-28): reaction tanpa border/background
  luar; tambah anggota grup lewat daftar kontak + pencarian username (bisa
  non-kontak); sheet Teruskan khusus (chat terakhir, kontak, cari username,
  tanpa Buat grup) dengan ikon gaya WhatsApp.
- Rilis Flutter `0.12.73+89` (2026-11-28): ikon pin biru, bisukan merah,
  badge sejajar menu titik tiga; fitur Teruskan (teks/lokasi/media, media
  diunduh & diunggah ulang) di menu long-press; endpoint
  `POST /conversations/{id}/delivered` menandai pesan diterima begitu tiba via
  WebSocket sehingga centang update langsung; preview daftar chat ikut
  berubah saat pesan terakhir dihapus.
- Rilis Flutter `0.12.72+88` (2026-11-28): posisi awal chat diulang sampai
  konten stabil agar benar-benar di pesan terbaru; reaction menjadi overlay
  di margin bubble (tidak mengubah tinggi baris); header tanggal sticky
  transparan; draft per percakapan tampil di daftar chat sebagai `Draft: …`
  hijau tanpa waktu/centang dan dipulihkan saat chat dibuka lagi.
- Rilis Flutter `0.12.71+87` (2026-11-28): cache pesan di disk (200/chat,
  dibersihkan saat logout) dimuat sebelum frame pertama sehingga chat langsung
  tampil tanpa spinner; posisi awal memakai jumpTo (tanpa animasi gulir);
  auto-scroll hanya saat dekat dasar atau pesan sendiri; pesan lama dimuat
  dengan before_id saat scroll ke atas tanpa menggeser posisi.
- Rilis Flutter `0.12.70+86` (2026-11-28): waktu menempel di kanan pesan
  terakhir dengan pemisah `·`, ikon pin/bisukan sebelum nama, menu titik tiga
  kembali di tengah vertikal.
- Rilis Flutter `0.12.69+85` (2026-11-28): payload percakapan menyertakan
  receipt pesan terakhir sehingga centang di daftar chat sama dengan di dalam
  chat (satu/dua/dua biru); filter di daftar kontak dihapus (tinggal pencarian);
  chip filter chat lebih ringkas dan membulat; baris chat memakai layout custom
  (menu titik tiga sejajar nama di kanan, waktu di ujung kanan preview).
- Rilis Flutter `0.12.68+84` (2026-11-28): preview daftar chat menampilkan
  centang status pesan keluar (satu/dua/dua biru) sebelum teks; event
  message.created/delivered/read memperbarui preview di tempat, sehingga
  daftar tidak reload/berkedip saat mengirim pesan.
- Rilis Flutter `0.12.67+83` (2026-11-28): pencarian nama/username di daftar
  kontak; hasil tambah kontak tampil nama + tombol Tambah di kanan (perbaikan
  minimumSize tombol di dalam Row yang membuat teks tertutup); menu titik tiga
  daftar chat sejajar nama. Perbaikan server: komentar post gagal karena
  `viewer_account_id()` dipanggil di dalam query chain (Unknown column handle);
  kini komentar tersimpan dan pemilik post menerima notifikasi `post_comment`.
- Rilis Flutter `0.12.66+82` (2026-11-28): aksi per kontak (pesan, telepon,
  video, menu hapus kontak) dan filter kontak Semua/Personal/Bisnis/Online;
  daftar chat punya kolom cari nama/isi pesan dan filter Semua/Personal/Grup/
  Bisnis; hasil tambah kontak auto-scroll agar nama + tombol Tambah terlihat;
  chat baru tanpa teks Online (hanya titik hijau).
- Rilis Flutter `0.12.65+81` (2026-11-28): hapus info Server API di
  Setelan; ikon pada menu daftar chat & dalam chat; status online lookup/search
  memakai presence/lokasi + aktivitas device terbaru (bukan hanya presence),
  jadi benar walau tanpa berbagi lokasi; hasil tambah kontak tanpa teks
  Offline/personal dan tombol Tambah di kanan; chat baru hanya menampilkan
  Online saat online.
- Rilis Flutter `0.12.64+80` (2026-11-28): Chat tablet landscape (>=980 dp)
  menjadi dua kolom — daftar percakapan kiri, isi chat kanan, baris terpilih
  ditandai, dan pane kosong sebelum memilih; notifikasi membuka thread di pane
  kanan. Post menjadi grid kolom/baris di tablet.
- Rilis Flutter `0.12.63+79` (2026-11-28): baris Cek update memakai Row khusus
  agar tombol Pasang tidak mendorong teks ke bawah; hasil tambah kontak
  menampilkan nama, status Online/Offline, dan tombol Tambah ke kontak.
- Rilis Flutter `0.12.62+78` (2026-11-28): chat baru bisa mencari username
  siapa pun (bukan hanya kontak) langsung saat mengetik, dengan indikator
  Online/Offline dan tombol panggilan suara/video; panggilan ke non-kontak
  membuat percakapan langsung lebih dulu.
- Rilis Flutter `0.12.61+77` (2026-11-28): menu kiri tablet tanpa logo (logo
  sudah di header); perbaikan pencarian/tambah kontak (keyboard ditutup,
  daftar scroll ke hasil, teks satu baris) dan tinggi sheet chat baru
  mengikuti area terlihat.
- Rilis Flutter `0.12.60+76` (2026-11-28): layout tablet/landscape — layar
  >=700 dp memakai NavigationRail di kiri (logo + label), HP tetap bottom bar;
  daftar chat, feed, log panggilan, dan bubble chat dibatasi lebarnya.
- Rilis Flutter `0.12.59+75` (2026-11-28): logo aplikasi baru (pin peta chat
  mengilap) untuk header/login, ikon launcher Android + adaptive icon, dan semua
  ukuran AppIcon iOS.
- Rilis Flutter `0.12.58+74` (2026-11-28): sesi bertahan ala WhatsApp — refresh
  token 10 tahun dan tidak dirotasi saat refresh (hanya access token 1 jam yang
  diperbarui), klien memakai token hasil refresh untuk retry 401 dalam 15 detik,
  dan refresh token ditulis lebih dulu ke secure storage. Memperbaiki logout
  berulang setelah login yang dipicu request media lama berheader token lama.
- Rilis Flutter `0.12.57+73` (2026-11-28): `ReceiverVideoConstraints` dikirim
  pada setiap event track remote (audio dan video), bukan hanya sekali per
  track video.
- Rilis Flutter `0.12.56+72` (2026-11-28): `ReceiverVideoConstraints`
  menyasar source peserta (`<endpoint>-v0`) seperti `sendSourceVideoTypeMessage`
  ISP-2194, dan dikirim ulang saat media tersambung, peserta masuk, track video
  diterima, dan setelah negosiasi source map (retry 2,5 dtk/4,5 dtk).
- Rilis Flutter `0.12.55+71` (2026-11-28): perbaikan video menyeluruh — mid data
  ikut BUNDLE (sebelumnya m=application ditambahkan setelah remote SDP dibuat,
  sehingga libwebrtc membuat transport DTLS terpisah yang tidak pernah selesai
  di JVB dan data channel/SCTP tidak terbuka); video track tanpa MediaStream
  tetap dirender; kamera tersedia sejak awal panggilan suara agar tombol kamera
  tidak perlu renegosiasi; event CallKit ACTION_CALL_ENDED saat menutup layar
  masuk diabaikan sampai media panggilan siap (sebelumnya memutus panggilan
  yang baru dijawab setelah ~1 detik).
- Rilis Flutter `0.12.54+70` (2026-11-27): kembali ke data channel Colibri
  auxiliary `custom` dari ISP-2194 karena channel browser JVB tidak
  menghasilkan VideoSourcesMap di klien native; minta bridge source dan
  participant sources serta tampilkan diagnostik channel.
- Rilis Flutter `0.12.53+69` (2026-11-27): pakai data channel Colibri
  standar dan minta source video bridge/participant secara eksplisit.
- Rilis Flutter `0.12.52+68` (2026-11-27): Jingle video recvonly
  dipertahankan; race CallKit accept/end dan notifikasi ganda diperbaiki.
- Rilis Flutter `0.12.51+67` (2026-11-27): Jingle session-accept
  mempertahankan video recvonly, memakai senders=initiator dan ICE
  credentials per media line; menambahkan tes regresi video.
- Rilis Flutter `0.12.35+51` (2026-11-27): keluar dari Jitsi mengakhiri
  panggilan untuk kedua pihak dan menutup layar lawan.
- Rilis Flutter `0.12.34+50` (2026-11-27): token Jitsi dikirim lewat query
  dan hash agar WebView tidak kena "Authentication required".
- Rilis Flutter `0.12.33+49` (2026-11-27): panggilan Jitsi lewat WebView
  (SDK native dilepas karena tidak cocok dengan versi server), izin
  mikrofon/kamera, dan fallback buka browser.
- Rilis Flutter `0.12.32+48` (2026-11-27): heartbeat panggilan,
  auto-akhir panggilan tanpa heartbeat (3 menit), pembersihan UI CallKit
  lama, dan Jitsi ditutup saat lawan mengakhiri panggilan.
- Rilis Flutter `0.12.31+47` (2026-11-27): perbaikan mulai panggilan
  (push queue `notification_id` nullable), layar Jitsi tidak blank,
  dan token Jitsi memakai `sub=jitsi.ckamal.com`.
- Rilis Flutter `0.12.30+46` (2026-11-27): notifikasi panggilan keluar
  ditandai tersambung selama di Jitsi dan ditutup saat panggilan selesai.
- Rilis Flutter `0.12.29+45` (2026-11-27): panggilan suara/video Jitsi 1:1
  (ring + CallKit), panggilan grup tanpa dering dengan banner gabung, log
  telepon. Backend: tabel `sek_call`/`sek_call_participant`, endpoint
  `/calls`, JWT Jitsi, event WS per pengguna, dan push panggilan.
- Rilis Flutter `0.12.28+44` (2026-11-27): menu chat lengkap, mute grup,
  logout keluar aplikasi, dan toggle password.
- Rilis Flutter `0.12.27+43` (2026-11-27): pin chat, status bisnis butuh
  owner online, filter peta, dan pause polling background.
- Rilis Flutter `0.12.26+42` (2026-11-27): read per percakapan, refresh saat
  resume, dan status online personal.
- Rilis Flutter `0.12.25+41` (2026-11-27): reaction, hapus pesan, preview
  grup, titik online, dan badge chat.
- Rilis Flutter `0.12.24+40` (2026-11-27): build release, suara notifikasi,
  status pesan, animasi, cache, dan hapus pesan per pengguna.
- Rilis Flutter `0.12.23+39` (2026-11-27): perbaikan bug login akibat
  payload device berupa Future.
- Rilis Flutter `0.12.22+38` (2026-11-27): diagnostik koneksi login dan
  pesan error jaringan terperinci.
- Rilis Flutter `0.12.21+37` (2026-11-27): reset token FCM dari Setelan
  untuk mengganti token invalid.
- Rilis Flutter `0.12.20+36` (2026-11-27): diagnosa push token, versi
  aplikasi nyata, dan retry pendaftaran token.
- Rilis Flutter `0.12.19+35` (2026-11-27): package Android baru
  `com.kamal.sekitarin`, FCM push, dan WebSocket auto-reconnect.
- Rilis Flutter `0.12.18+34` (2026-11-27): satu daftar chat semua akun dengan
  tampilan akun bisnis < pengirim, dan edit profil hanya personal.
- Rilis Flutter `0.12.17+33` (2026-11-27): lampiran foto/file di chat, chat
  direct per akun (semua tipe), avatar grup real-time, peta gelap tanpa key,
  marker skala zoom, dan jarak post sekitar.
- Rilis Flutter `0.12.16+32` (2026-11-27): refresh token single-flight dan
  rotasi backend kondisional untuk mencegah logout acak.
- Rilis Flutter `0.12.15+31` (2026-11-27): marker driver tanpa lingkaran,
  avatar akun aktif + badge tipe di header, dan jarak untuk post own/kontak.
- Rilis Flutter `0.12.14+30` (2026-11-27): profil akun milik sendiri membuka
  halaman Profil (berpindah akun bila perlu).
- Rilis Flutter `0.12.13+29` (2026-11-27): ikon lokasi sendiri di peta,
  tombol panggilan (belum aktif), dan profil akun dengan grid post dari
  feed/komentar.
- Rilis Flutter `0.12.12+28` (2026-11-27): peta kembali ke tile OSM terang
  sementara (CARTO dark butuh API key).
- Rilis Flutter `0.12.11+27` (2026-11-27): foto grup terlihat oleh semua
  anggota (akses media avatar grup) dan peta mengikuti tema gelap/terang.
- Rilis Flutter `0.12.10+26` (2026-11-27): progres update inline di Setelan,
  cache APK untuk pasang ulang, navigasi 4 tab, profil via header, dan tab
  log telepon placeholder.
- Rilis Flutter `0.12.9+25` (2026-11-27): info jarak pada post sekitar di
  feed dan detail post.
- Rilis Flutter `0.12.8+24` (2026-11-27): akun personal mengirim lokasi saat
  consent aktif, fallback feed publik 7 hari berlabel Terbaru, dan indikator
  mengetik di daftar chat.
- Rilis Flutter `0.12.7+23` (2026-11-27): feed selalu memakai posisi viewer
  dengan radius 2 km; consent tidak lagi memblokir post sekitar.
- Rilis Flutter `0.12.6+22` (2026-11-27): peta grup terpusat di lokasi
  pengguna, tombol recenter, share 1 jam, dan wordmark header dihapus.
- Rilis Flutter `0.12.5+21` (2026-11-27): foto percakapan sebelum nama di
  header chat dan badge ikon grup pada avatar grup.
- Rilis Flutter `0.12.4+20` (2026-11-27): avatar pembuat post/lawan chat,
  halaman Kontak, tambah kontak dari chat personal, dan bubble gelap.
- Rilis Flutter `0.12.3+19` (2026-11-27): dialog progres unduhan update APK
  dan logo aplikasi biru di header/login.
- Rilis Flutter `0.12.2+18` (2026-11-27): share lokasi per grup, foto grup
  oleh semua anggota, tombol kembali + avatar grup di kanan atas, logo
  Sekitarin, badge chat dibersihkan server-side, dan penanda chat belum dibaca.
- Rilis Flutter `0.12.1+17` (2026-11-27): daftar chat memakai waktu relatif,
  header tanggal sticky di chat, dan jam pesan relatif hingga 60 menit.
- Rilis Flutter `0.12.0+16` (2026-11-27): peta lokasi anggota grup
  (consent-gated), penanda mengetik direct/grup, info grup lewat ketuk nama,
  foto grup, edit foto/nama/username akun usaha, komentar dengan avatar + profil
  komentator, notifikasi chat dipisah ke tab Chat, tema terang/gelap mengikuti
  sistem, layar “tidak dapat terhubung ke server”, dan cek update APK in-app.
- Username kini unik per scope (`personal`/`business`) lewat kolom
  `sek_account.handle_scope`; username bisnis tidak dapat dipakai login.
  Komentar menyimpan `account_id` agar avatar/profil komentator tampil.
- Update APK in-app: `GET /api/v1/app/latest` + `GET /api/v1/app/download`,
  artefak di `web/data/app/sekitar.apk` dan `web/data/app/latest.json`. Aturan
  rilis ada di [`../AGENTS.md`](../AGENTS.md).
- Kontrak tes backend: `tests/test_sekitar_api_contract.py`; tes Flutter ada di
  repo `flutter_sekitarin`.
- Belum diimplementasikan: panel admin moderasi laporan, payment gateway/komisi
  platform/integrasi Finance, matching driver otomatis, dan push notification di
  Flutter (konfigurasi Firebase). Layar katalog/order/ride sudah ada di repo
  Flutter.
- Provider email transaksional belum dipilih; token development ditulis ke
  `application/logs/sekitar-mail.log` di container (`app_logs` volume) dan
  dikembalikan sebagai field `dev_*` saat environment bukan production.

## Sistem update

Komponen utama:

```text
web/application/config/version.php
web/application/controllers/Admin_update.php
web/application/controllers/Update_api.php
web/application/libraries/Update_store.php
web/application/views/admin/system/update/index.php
web/updates/latest.json
tools/build_update.py
```

Database:

```text
sys_update
sys_update_migration
```

Alur:

1. Client memanggil `GET /api/update/check?version=...`.
2. API membaca `web/updates/latest.json`.
3. Jika ada versi lebih baru, client menjalankan update.
4. Runner membackup database dan file, mengganti file, menjalankan SQL migration,
   menulis `version.php`, lalu mencatat hasilnya.
5. Migration dicatat berdasarkan nama + checksum agar tidak dijalankan ulang.

Dokumentasi lengkap: [`web/updates/README.md`](../web/updates/README.md).

## Aturan waktu

- Penyimpanan timestamp selalu UTC melalui `App_time`/`app_now()`.
- Tampilan timestamp selalu dikonversi ke timezone browser melalui `app-time.js`
  atau `<time data-local-datetime>`.
- Input datetime dari browser dikonversi ke timezone server sebelum disimpan.
- Tanggal kalender tidak digeser timezone.
- Export waktu memakai `client_timezone` browser.
- Detail aturan ada di `AGENTS.md` bagian **Time zone rule (absolute)**.
- Tidak ada konfigurasi `TIME_ZONE` terpisah; storage dikunci ke UTC.

## Database

- Jangan membuat migration baru di `web/application/migrations/`.
- Buat file SQL baru di `database/migrations/`:
  ```text
  database/migrations/<14 digit timestamp>_<deskripsi>.sql
  ```
- Migration yang sudah dirilis tidak boleh diubah atau dihapus.
- `DROP`, `TRUNCATE`, dan `DELETE` memerlukan `--allow-destructive`.
- `migration_enabled` tetap `FALSE`; jangan jalankan CI3 migration.
- Tabel `migrations` lama masih ada di database, tetapi tidak dipakai runtime.
- Baseline schema: [`database/schema.sql`](../database/schema.sql).
- Panduan database: [`database/README.md`](../database/README.md).

## Generator rilis

```bash
python3 tools/build_update.py \
  --version 1.0.1 \
  --from v1.0.0 \
  --changelog "Deskripsi rilis." \
  --publish web/updates \
  --commit-and-tag
```

Setelah build sukses, generator juga menulis `version.php`. Dengan
`--commit-and-tag`, generator membuat commit `Release <versi>` dan tag
beranotasi `v<versi>`. Opsi ini memerlukan working tree bersih, tidak boleh
dipakai bersama `--allow-dirty` atau `--no-write-version`, dan tidak melakukan
push ke remote. Tanpa opsi tersebut, commit dan tag dilakukan manual.

## Status tes

Seluruh kontrak Finance lulus:

```text
173 tests OK  (python3 -m unittest discover -s tests -p 'test_finance_*.py')
```

Suite penuh saat ini:

```text
605 tests
43 failure
6 error
```

Kegagalan tersisa seluruhnya berada di kontrak UI/admin lama dan tidak terkait
Finance:

- kontrak routing lama yang mengharapkan route eksplisit untuk halaman module
  generik;
- kontrak parameter/role/profile/tenant-menu yang sudah berbeda dari kode;
- access code manifest lama seperti `app_sequence_add` dan `sys_approval_add/update`;
- ekspektasi desain sidebar/header/dialog yang belum diselaraskan.

Kegagalan tersebut bukan error runtime aplikasi. Kontrak bahasa Finance,
mobile Finance, import, pembayaran, pembatalan, integrasi, dan schema sudah
hijau.

## Environment uji

`cms_test`:

```text
/home/theaska/project/cms_test
app  : /home/theaska/project/cms_test/app
port : 8087
DB   : cms_test_db / cmsdb_test
```

Saat menyalin ulang dari repo utama, kirim hanya `web/`, kecuali:

```text
web/.env
web/data/
```

Lalu hapus `application/migrations` di sisi `cms_test` jika masih ada, dan
kembalikan permission cache/log ke `www-data`.

## Hal yang belum selesai

- Rapikan kegagalan kontrak lama pada suite penuh.
- Publikasikan rilis update pertama setelah perubahan stabil.
- Buat rilis berikutnya dari tag baseline menggunakan generator.

- Katalog: update layanan gagal diam-diam bila payload mengirim `unit` kosong
  (kolom `unit` NOT NULL). Validasi kini menyimpan `item` untuk unit kosong dan
  controller mengembalikan 500 bila update gagal.

- Notifikasi mengikuti bahasa pengguna: `sek_user.locale` diisi dari header
  `Accept-Language` saat register/login dan setiap `/me`; `Sek_i18n` menerjemahkan
  judul/body notifikasi (id/en, bahasa lain jatuh ke Inggris) dan agregasi sosial
  (“dan N lainnya” / “and N others”). Push queue memakai teks yang sama.

- Notifikasi penolakan verifikasi memakai `reject_code` (blurry/mismatch/not_owner/
  duplicate/ai_rejected/consent_withdrawn/revoked/vehicle_missing/plate_unreadable/
  selfie_mismatch/other): `Sek_i18n::reason()` menerjemahkannya (id/en) untuk
  notifikasi dan payload `status_payload` verifikasi.

- Broadcast job (`sek_broadcast_job`): pemesan menyebarkan order ride/delivery
  dengan harga tetap; driver menahan tawaran 60 detik (swipe kanan) lalu
  `Lanjut ambil` atau `Lepas`. Status `mencari → ditahan → ditugaskan →
  menuju_pickup → diambil → mengantar → selesai`. Endpoint di
  `Sek_broadcast` (`/broadcast/nearby|mine|{id}/hold|release|accept|status`),
  WS `broadcast.created`/`broadcast.updated` + push ke kandidat driver.

- Order katalog: item memakai `discount_price` bila valid, stok dicek dan
  dikurangi saat order dibuat, serta dikembalikan saat order dibatalkan
  (`Sek_orders`).

- Order marketplace `pending` kedaluwarsa otomatis setelah **3 menit**
  (`Sek_orders::expire_pending_orders`): status `cancelled`, event “Tidak
  dikonfirmasi dalam 3 menit.”, stok dikembalikan, dan notifikasi ke pemesan.

- **Live shopping WebRTC (delay ~1–2 detik)**: `Sek_live` (`/api/v1/live`,
  `/live/{id}`, `/live/{id}/comment|pin|end|whep`) + tabel `sek_live`,
  `sek_live_product`, `sek_live_comment`, `sek_live_viewer` (migrasi
  `20261215070000_sekitar_live_shopping.sql`) dan kolom `sek_order.live_id`
  untuk atribusi order dari live. Host akun bisnis mempublikasikan RTMP ke
  MediaMTX (`rtmp://103.119.63.137:1936/live/<stream_key>`; env
  `SEK_LIVE_RTMP_URL`). Service `mediamtx` (`bluenviron/mediamtx:1-ffmpeg`,
  konfigurasi `docker/mediamtx.yml`) berjalan di compose sebagai berikut:
  RTMP ingest di port **1936**, RTSP internal di **8554**, WebRTC/WHEP HTTP di
  **8889** (hanya internal) dan UDP ICE di **8189**. Hook
  `runOnAvailable` menyalin H.264 dan mentranscode audio AAC→Opus ke path
  internal `/rtc/live/<stream_key>` (WebRTC tidak mendukung AAC). Penonton memutar
  lewat `POST /api/v1/live/{id}/whep` (diproxy ke
  `http://mediamtx:8889/rtc/live/<stream_key>/whep`, env `SEK_LIVE_WHEP_URL`)
  memakai WebRTC; `hls_url` lama tetap dikirim di payload sebagai cadangan.
  Router meneruskan TCP **1936** dan UDP **8189** ke `192.168.1.2`; host
  `webrtcAdditionalHosts` diisi IP publik `103.119.63.137`. HLS lama di
  `project/webcasting` tetap tersedia untuk aplikasi webcasting.

- **Live engagement & moderasi**: migrasi
  `20261216020000_sekitar_live_engagement.sql` menambah
  `sek_live.peak_viewer_count` dan `sek_live.like_count` serta index
  `sek_order.live_id`. Payload live kini menyertakan `peak_viewer_count`,
  `like_count`, `duration_seconds`, `order_count`, `gmv`, `currency`, dan
  `recent_orders` (5 order terakhir dari live). Endpoint baru:
  `POST /live/{id}/like`, `POST /live/{id}/comment/{comment_id}/delete`
  (host/manager saja, soft delete), dan `POST /live/{id}/pin` dengan
  `service_id: 0` untuk melepas sematan. `GET /live/{id}` memperbarui
  `peak_viewer_count` bila jumlah penonton naik.

- **Jadwal live, flash sale & voucher**: migrasi
  `20261216030000_sekitar_live_promotions_schedule.sql` menambah
  `sek_live.status='scheduled'`, `scheduled_at`, `reminder_sent_at`, tabel
  `sek_live_reminder`, `sek_live_flash_sale`, `sek_live_voucher`,
  `sek_live_voucher_claim`, serta kolom `sek_order.discount_total/voucher_code`
  dan `sek_order_item.flash_sale_id`. Endpoint live: `POST /live/{id}/start`
  (mulai live terjadwal + notifikasi `live_started` ke pengingat),
  `POST /live/{id}/remind` (toggle pengingat), `POST /live/{id}/flash-sale` /
  `DELETE /live/{id}/flash-sale/{service_id}`, `GET/POST /live/{id}/vouchers` /
  `voucher`, `DELETE /live/{id}/voucher/{id}`, `POST /live/{id}/voucher/{id}/claim`.
  Payload live memuat `scheduled_at`, `is_reminded`, `reminder_count`,
  `flash_sales`, `vouchers`. `GET /live` mengembalikan `data` (live) dan
  `upcoming` (scheduled). Worker push (`tools/push_worker_pg.php`) memproses
  jadwal yang tiba dan mengirim notifikasi `live_reminder` ke host.
  `POST /orders` memakai harga flash sale aktif dan voucher yang sudah
  diklaim (validasi kuota, min. belanja, sekali pakai), mencatat
  `discount_total`/`voucher_code` dan menambah `flash_sale.sold_count`.

- **Opsi setup live**: migrasi
  `20261216040000_sekitar_live_setup_options.sql` menambah
  `sek_live.cover_media_id`, `comments_enabled`, dan `visibility`
  (`public`/`contacts`). `POST /live` & `POST /live/{id}/update` menerima
  opsi tersebut; `POST /live/{id}/cancel` membatalkan live terjadwal.
  Komentar ditolak (`422`) saat `comments_enabled=0`; daftar live
  menyembunyikan live `contacts` dari non-kontak (relasi `sek_contact`
  dua arah) dan `GET /live/{id}`/`whep` mengembalikan 403 untuk non-kontak.

- Modul CMS produksi: `Admin_property`, `Admin_user`, `Admin_tenant`,
  `Admin_role`, `Admin_parameter`, dan `Admin_employee` tidak lagi dibatasi
  `ENVIRONMENT === 'development'`; data dan form tersedia di produksi selama
  menu/access code dan CSRF lolos. Menu baru **Ongkos kirim** (route
  `/admin/application/delivery`, controller `Admin_delivery`, view
  `admin/delivery/index`) memisahkan konfigurasi tarif umum ongkir dari
  halaman AI; daftar zona khusus (Area dengan `delivery_fee`) tampil di
  halaman itu berisi CRUD aturan negara/provinsi/kota pada tabel
  `sek_delivery_zone`. Menu perlu diberikan lewat System → Tenant/Role Menu
  Access pada instalasi baru (di DB lokal sudah diberikan ke tenant/role).

- Order delivery memakai ongkir **sistem tanpa AI** lewat
  `Sek_orders::delivery_quote`: tujuan di-reverse-geocode (Photon, cache 30
  hari) untuk mendapat `country_code`, provinsi/state (`region_name`) dan kota
  (`city_name`), lalu dicocokkan ke tabel **`sek_delivery_zone`** dengan
  prioritas paling spesifik: **kota → provinsi → default negara**. Setiap rule
  punya `base_fee`, `per_km`, `step_km`, `min_fee`, `max_fee`, `round_to`,
  `rush_multiplier` (dihitung dari jarak rute OSRM). Jika negara tidak punya
  rule, dipakai default sistem (Rp5.000 + Rp2.500/km). Rule dikelola lewat
  menu CMS **Ongkos kirim** (`/admin/application/delivery`, controller
  `Admin_delivery`): halaman utama menampilkan **daftar negara + mata uang**
  (30 negara besar di-seed migrasi `20261215060000_sekitar_delivery_countries.sql`
  dengan nilai default masing-masing, termasuk ID/IDR Rp5.000 + Rp2.500/km);
  klik negara membuka halaman negara (`/admin/application/delivery/country/XX`)
  berisi ringkasan tarif default negara dan CRUD **zona khusus provinsi/kota**
  di dalam negara itu. Tabel `sek_delivery_zone` dari migrasi
  `20261215050000_sekitar_delivery_zones.sql` menyimpan `country_name` dan
  `currency_code`. Total order = subtotal +
  ongkir. Checkout memanggil `POST /orders/delivery-estimate` untuk pratinjau
  ongkir (label "Zona: Sumedang, Jawa Barat" / nama negara / "Tarif umum").
  Warung memanggil kurir lewat `POST /orders/{id}/courier` yang membuat
  `sek_broadcast_job` (kind `delivery`, `order_id`, harga = ongkir) lalu
  fan-out WS/push ke driver; halaman Tawaran menampilkan ongkir itu sebagai
  harga tawaran. Payload order menyertakan `courier` (status, driver, harga).
  `Sek_route_model::estimate()`/`base_url()` dipulihkan (sebelumnya hilang dan
  membuat estimasi rute/ongkir 500).

- Provider dapat menolak order `pending` lewat `POST /orders/{id}/reject`
  dengan `reason_code` (`out_of_stock`, `closed`, `busy`, `too_far`, `other`):
  status `cancelled`, `cancel_code` disimpan, stok dikembalikan, dan pemesan
  menerima notifikasi `order_cancelled` yang diterjemahkan dari kode.

- Order antar **tanpa COD**: `payment_method` wajib `transfer` saat ada titik
  antar (`prepaid_required`), dan `accept` ditolak dengan `payment_required`
  sampai warung menandai pembayaran `paid`. Pickup tetap boleh tunai.

- Item order marketplace dapat diubah selama `pending`/`accepted`/`in_progress`
  lewat `POST /orders/{id}/items` (tambah/kurangi/hapus): stok direkonsiliasi
  berdasarkan selisih, harga diskon dipakai, subtotal & total dihitung ulang,
  event dicatat, dan `order.updated` dipancarkan.

- Broadcast ride menyimpan `vehicle` (`motor`/`mobil`/`kurir`); estimasi AI
  menerima `vehicle` saat tanpa driver sehingga harga awal mengikuti kendaraan.

- Broadcast dibatasi satu penahan dan satu order aktif per driver lewat unique
  partial index; tawaran diurutkan jarak dan dikirim ke driver dalam 15 km
  (fallback semua bila kosong). Pemesan melihat status lewat
  `GET /broadcast/requester`.

- **Follow akun & feed/radius**: migrasi
  `20261216050000_sekitar_follows.sql` (MySQL + Postgres) membuat tabel
  `sek_follow` (`follower_account_id`, `following_account_id`, unik per
  pasangan). Endpoint `POST/DELETE /api/v1/accounts/{id}/follow` memakai akun
  aktif (`X-Account-Id`; akun personal maupun bisnis) dan menolak mengikuti
  akun sendiri/terblokir; respons berisi `is_following`, `followers_count`,
  `following_count`. Payload akun di `GET /me`, `GET /accounts`,
  `GET /accounts/{id}`, dan `activate` menyertakan `followers_count`,
  `following_count`, `is_following`, `is_self`. Feed `GET /feed` memasukkan
  akun yang diikuti pengguna (`feed_source='following'`, visibilitas
  `public`/`nearby`) di samping kontak dan radius 2 km. `GET /live` menerima
  `lat`/`lng` untuk menghitung `distance_m` (radius 2 km) dan payload live
  menyertakan `is_following`; live `contacts` juga terlihat oleh pengikut host. Daftar pengikut/mengikuti tersedia lewat `GET /accounts/{id}/followers` dan `GET /accounts/{id}/following` (`limit` maks 100, `offset`, `has_more`, `next_offset` untuk pagination, dan `q` untuk filter nama/handle).

## Safety & anti-fraud package (2026-12-29)

- Migrasi `database/postgres/migrations/20261229090000_sekitar_safety_security.sql`:
  tabel `sek_security_otp`, `sek_emergency_contact`, `sek_safety_alert`,
  `sek_trip_share` (sudah diterapkan ke Postgres lokal).
- **OTP email untuk aksi sensitif**: `POST /api/v1/me/security/otp`
  (`purpose`: `payout_account`, `payout`, `delete_account`), kode 6 digit
  berlaku 10 menit, hash password, rate-limit 4/15 menit; email lewat
  `Sek_mailer::send_otp` (Brevo/SMTP, fallback log).
- **Perlindungan pencairan**: ubah rekening (`POST /me/payout-account`) dan
  ajukan pencairan (`POST /me/payouts`) wajib OTP; setelah rekening diubah ada
  cooling period 24 jam (`cooling_until` pada `me/earnings` & payout-account).
- **Sekitar Safety**: `GET/POST/DELETE /api/v1/safety/contacts` (maks 5),
  `POST /api/v1/safety/sos` (menyimpan alert + koordinat, memicu notifikasi
  dalam aplikasi), `POST /api/v1/safety/trip-share` + `GET
  /api/v1/safety/trip/{token}` publik + halaman `/trip/{token}`; admin melihat
  alert di `/admin/ops/safety`.
- **Scam shield chat**: `message_payload` menyertakan `safety_flags`
  (`link`, `credentials`, `offplatform`) untuk pesan teks non-E2EE; aplikasi
  menampilkan banner peringatan yang bisa ditutup di ruang chat.
- **Halaman publik `/safety`** (ID/EN) berisi panduan transaksi aman, tautan di
  footer landing dan halaman publik.
- Flutter: layar **Setelan → Keselamatan & darurat** (kontak darurat, SOS +
  SMS/telepon, panduan), tombol **Bagikan perjalanan** di detail order, dialog
  OTP pada ubah rekening & tarik saldo, banner peringatan penipuan di chat.
  String baru dilokalkan 16 bahasa (`safety_strings.dart`).

## Second safety batch: support, risk limits, admin 2FA (2026-12-29)

- Migrasi `20261229100000_sekitar_support_tickets.sql`: tabel
  `sek_support_ticket` + `sek_support_message`; API `/api/v1/support/tickets`
  (list/buat), `/support/tickets/{id}` (detail), `/{id}/messages` (balas),
  `/{id}/close`. Aplikasi: **Setelan → Bantuan** sekarang membuka layar tiket
  bantuan (daftar, buat tiket, percakapan dengan admin, tutup tiket, tombol
  email). Admin: `/admin/ops/support` + `/admin/ops/support/{id}` (balas,
  tandai selesai, buka/tutup; balasan memicu notifikasi `support_reply`).
- **Anti-fraud velocity limit** di `Sek_api_base::order_risk_blocked()`:
  akun berumur <24 jam maksimal 3 order/24 jam (dan 2/jam); akun lain maksimal
  15 order/jam dan 30 order/24 jam, berlaku untuk order marketplace, chat
  order, dan broadcast (`risk_limit`, HTTP 429).
- Migrasi `20261229110000_sekitar_admin_totp.sql`: kolom `totp_secret` dan
  `totp_enabled` di `app_user`. Library `Totp.php` (RFC 6238 SHA-1, 30 detik,
  6 digit, window ±1). Login admin meminta kode TOTP bila diaktifkan
  (`Admin_identity::authenticate` + `complete_two_factor`, sesi pending 10
  menit). Aktivasi/nonaktifkan 2FA dari **Admin → Profile → Two-factor
  authentication** (tampilkan secret + URI `otpauth://`, konfirmasi kode).

## Escrow buyer confirmation (2026-12-29)

- Migrasi `20261229120000_sekitar_escrow_release.sql`: kolom
  `sek_order.escrow_released_at` (backfill order selesai lama).
- `Sek_wallet_model::settle_market_order` menahan pendapatan transfer sampai
  `escrow_released_at` terisi (order cash tetap settle saat selesai).
- Endpoint `POST /api/v1/orders/{id}/confirm-receipt` (hanya pemesan, order
  selesai + transfer lunas): mengisi `escrow_released_at`, memanggil
  `settle_market_order`, mencatat event `escrow_release`, dan memberi tahu
  penjual. Payload order memuat `escrow_pending` + `escrow_released_at`.
- Auto-release 3 hari: dicek saat order dibuka (`show`) dan lewat
  `php index.php sek_maintenance release_escrow` untuk cron.
- Aplikasi: tombol **Konfirmasi pesanan diterima** + dialog penjelasan escrow
  di Detail Order untuk pemesan saat `escrow_pending` (teks 16 bahasa).

## Automatic content moderation (2026-12-29)

- Migrasi `20261229130000_sekitar_moderation.sql`: tabel `sek_moderation_log`.
- `Sek_api_base::moderation_reason()` + `moderation_block()`: deteksi perjudian
  online, penipuan finansial (pinjol/investasi bodong), tautan pendek
  (bit.ly/tinyurl/s.id/linktr.ee), phishing/ajakan klik link hadiah, dan spam
  >3 tautan. Konten ditolak `422 moderation_blocked` dan dicatat ke log.
- Diterapkan pada pembuatan/ubah caption post, komentar post, dan komentar
  live. Admin dapat melihat daftar di `/admin/ops/moderation`.

## Supplier, purchase order & COGS (2026-12-29)

- Migrasi `20261229140000_sekitar_suppliers_purchases.sql`: tabel
  `sek_supplier`, `sek_purchase`, `sek_purchase_item`, dan kolom
  `sek_service.cost_price`.
- API: `GET/POST /api/v1/accounts/{id}/suppliers`,
  `DELETE /api/v1/accounts/{id}/suppliers/{supplier_id}`,
  `GET/POST /api/v1/accounts/{id}/purchases`, `GET/DELETE
  /api/v1/purchases/{id}`, `POST /api/v1/purchases/{id}/receive`.
- Terima barang (`receive`): status PO menjadi `received`, stok layanan
  ditambah sesuai item yang terhubung ke `service_id`, `cost_price` diperbarui
  dari harga satuan, `sek_stock_movement` dicatat (`type=purchase`), dan total
  pembelian dicatat ke `sek_business_expense` (kategori `purchase`).
- Aplikasi: layar **Supplier & pembelian** (tab Supplier + Pembelian; tambah/
  hapus supplier, buat PO, terima barang, catat pengeluaran) di menu
  **Kelola bisnis → Supplier & pembelian**; teks 16 bahasa.

## Self-order QR + Kitchen Display (KDS) (2026-12-29)

- Migrasi `20261229150000_sekitar_self_order.sql`: kolom
  `sek_account.self_order_token` + `self_order_enabled`, tabel
  `sek_self_order` + `sek_self_order_item`.
- API manajemen: `GET/POST /api/v1/accounts/{id}/self-order` (toggle + URL/QR),
  `GET /api/v1/accounts/{id}/self-orders` (antrean KDS), `POST
  /api/v1/self-orders/{id}/status` (`preparing`/`ready`/`done`/`cancelled`,
  cancel mengembalikan stok).
- API publik: `GET /api/v1/self-order/{token}` (menu aktif + harga diskon),
  `POST /api/v1/self-order/{token}/orders` (guest order: meja/nama/catatan,
  validasi stok, kurangi stok + mutasi `sale`, notifikasi ke pemilik
  `self_order_new`, rate limit 120/jam/akun).
- Halaman publik `/order/{token}` (ID/EN) untuk pelanggan memilih menu,
  mengisi meja/nama, catatan, lalu mengirim pesanan dan melihat kode pesanan.
- Aplikasi: layar **Self-order QR & KDS** di menu Kelola bisnis — toggle aktif,
  tampilkan QR + tautan (salin/bagikan), antrean pesanan real-time tiap 8 detik
  dengan tombol Proses → Siap → Selesai / Batalkan. Teks 16 bahasa.

## Affiliate program (2026-12-29)

- Migrasi `20261229160000_sekitar_affiliate.sql`: tabel `sek_affiliate`,
  `sek_affiliate_referral`, `sek_affiliate_commission` (unik per
  `ref_type`+`ref_id`).
- API: `GET /api/v1/affiliate` (kode sendiri, persentase komisi default 10%
  dari platform fee, tautan `?aff=CODE`, statistik + daftar referral +
  commission) dan `POST /api/v1/affiliate/apply` (pasang kode orang lain;
  tolak kode sendiri/duplikat).
- Komisi otomatis saat order/broadcast selesai & lunas: di
  `Sek_wallet_model::settle_*` dipanggil `award_affiliate()` — kredit ke
  wallet affiliate (`kind=affiliate_commission`) dan notifikasi
  `affiliate_commission`.
- Aplikasi: layar **Program affiliate** di menu Profil (kode + salin,
  bagikan tautan, pakai kode affiliate, ringkasan diundang/order/total komisi,
  daftar pengguna bergabung). Teks 16 bahasa.

## Geofenced attendance & staff payroll (2026-12-29)

- Migrasi `20261229170000_sekitar_payroll_geofence.sql`: kolom geofence di
  `sek_account` (`attendance_lat/lng/radius_m`), kolom lokasi/jarak di
  `sek_staff_shift`, dan tabel `sek_payroll`.
- API: `GET/POST /api/v1/accounts/{id}/attendance-settings`,
  `GET/POST /api/v1/accounts/{id}/payroll`, `POST /api/v1/payroll/{id}/pay`.
- Absen masuk/pulang (`POST /accounts/{id}/shifts`) menerima `lat`/`lng`;
  jika geofence aktif, di luar radius ditolak `422 outside_geofence`; jarak &
  status dalam area disimpan di shift.
- Payroll menghitung jam kerja dari shift pada periode + total
  `staff_commission` order selesai periode itu × upah per jam + bonus -
  potongan; status `paid` mencatat pengeluaran `payroll` di
  `sek_business_expense`.
- Aplikasi: layar **Payroll & absensi** di menu Kelola bisnis (pengaturan
  geofence + gunakan lokasi saya, daftar payroll, buat payroll, tandai
  dibayar); StaffShiftScreen mengirim lokasi saat absen. Teks 16 bahasa.

## Partial refunds on disputes (2026-12-29)

- Migrasi `20261229180000_sekitar_partial_refund.sql`: kolom
  `sek_order_dispute.requested_refund_amount`.
- `POST /orders/{id}/disputes` menerima `requested_refund_amount`
  (0 < nilai <= total order); payload dispute memuatnya.
- Provider `accept` dan admin `resolve` memakai nominal parsial (input
  `refund_amount` di form admin, default permintaan pembeli/total); status
  pembayaran order menjadi `refunded` hanya jika refund penuh.
- Aplikasi: dialog komplain punya field **Jumlah refund yang diminta** dan
  kartu sengketa menampilkannya (16 bahasa).

## Business webhooks / integrations (2026-12-29)

- Migrasi `20261229190000_sekitar_webhooks.sql`: tabel `sek_webhook` dan
  `sek_webhook_delivery`.
- API: `GET/POST /api/v1/accounts/{id}/webhooks`, `POST
  /api/v1/webhooks/{id}` (aktif/nonaktif), `DELETE /api/v1/webhooks/{id}`,
  `POST /api/v1/webhooks/{id}/test`; validasi URL http/https dan blokir host
  localhost/private IP; secret `whsec_...` per webhook.
- Event: `order.created`, `order.updated`, `order.completed`, `payment.paid`,
  `self_order.created`, `test` — dipancarkan otomatis ke antrean delivery.
- Worker `php index.php sek_maintenance deliver_webhooks` mengirim POST JSON
  dengan header `X-ByDerr-Event`, `X-ByDerr-Delivery`,
  `X-ByDerr-Signature: sha256=HMAC(payload, secret)`, retry bertahap
  (6 percobaan) dan mencatat kode respons.
- Aplikasi: layar **Integrasi & webhook** di menu Kelola bisnis (tambah URL +
  pilih event, tampilkan secret + salin, uji webhook, hapus). Teks 16 bahasa.

## Business auto-replies (2026-12-29)

- Migrasi `20261229200000_sekitar_auto_replies.sql`: tabel `sek_auto_reply`
  (keyword, reply_text, exact_match, active, maks 30 per akun).
- API: `GET/POST /api/v1/accounts/{id}/auto-replies`, `GET/POST/DELETE
  /api/v1/auto-replies/{id}` (aktif/nonaktif, ubah, hapus).
- Hook di `Sek_messages::send_message`: pada chat direct, jika pesan teks
  masuk ke akun bisnis dan cocok keyword (contains atau exact), akun bisnis
  otomatis membalas sekali lewat `create_message` + publish `message.created`
  (`auto_reply=true`); pesan E2EE dilewati.
- Aplikasi: layar **Balasan otomatis** di menu Kelola bisnis (tambah kata
  kunci + balasan, mode harus sama persis, toggle aktif, hapus). Teks 16 bahasa.

## 2FA TOTP for app users + backup codes (2026-12-29)

- Migrasi `20261229210000_sekitar_user_totp.sql`: kolom `totp_secret`,
  `totp_enabled`, `totp_backup_codes` di `sek_user`.
- API: `GET /me/security/totp` (status + sisa backup), `POST
  /me/security/totp/setup` (secret + `otpauth://`), `POST
  /me/security/totp/confirm` (verifikasi kode 6 digit -> aktif + 8 backup code
  sekali tampil, disimpan sebagai hash), `POST /me/security/totp/disable`
  (verifikasi kode TOTP atau backup code).
- Login (`POST /auth/login`) menerima field `totp` (kode 6 digit atau backup
  code sekali pakai); tanpa kode saat 2FA aktif → `401 totp_required`, kode
  salah → `401 totp_invalid`; backup code yang dipakai dihapus.
- Aplikasi: layar **Setelan → Autentikasi dua faktor (2FA)** (aktifkan, tampil
  secret + URI, konfirmasi, tampilkan backup code, matikan) dan field **Kode
  autentikator 2FA** muncul di layar login saat diminta. Teks 16 bahasa.

## Low-stock forecast + payroll PDF slip (2026-12-29)

- API `GET /api/v1/accounts/{id}/stock-forecast`: menghitung rata-rata
  penjualan harian dari order `completed` 7/14 hari terakhir per layanan
  ber-stok, sisa hari (`days_left`), status `out`/`critical`/`low`/`ok`,
  dan saran jumlah restok (`reorder_qty`) + ringkasan jumlah per status.
- Aplikasi: layar **Prakiraan stok** di menu Kelola bisnis (ringkasan status,
  daftar produk dengan stok, terjual 7 hari, rata-rata/hari, sisa hari, saran
  restok). Teks 16 bahasa.
- Payroll: tombol **Slip PDF** pada setiap baris payroll membuat PDF A5
  (`sharePayrollSlipPdf` di `receipt_pdf.dart`) berisi nama, periode, jam
  kerja, upah/jam, komisi, bonus, potongan, total, status, catatan.

## Local paid post boost (2026-12-29)

- Migrasi `20261229220000_sekitar_post_boost.sql`: tabel `sek_post_boost`
  (post, account, user, budget, currency, days, status, start/end).
- API `POST /api/v1/posts/{id}/boost` (pemilik/pengelola akun post; budget
  minimal Rp5.000 IDR; days 1–30): memotong saldo wallet akun pemilik
  (`kind=post_boost`), mencatat ledger `platform_revenue`, boost aktif
  `days` hari.
- Feed (`Sek_post_model::feed`) mengurutkan post ber-boost aktif lebih dulu;
  payload post memuat `is_boosted` + `boosted_until`.
- Aplikasi: menu post sendiri di Detail Post → **Promosikan (boost)** (dialog
  durasi & anggaran). Teks 16 bahasa.

## E2EE multi-device + local events & tickets + landing update (2026-12-29)

- E2EE multi-device: recovery code is persisted in secure storage per
  conversation (reused across devices), key restore saves both the chat key and
  recovery code, backup is synced automatically after enabling. Chat banner
  **“Chat ini terenkripsi di perangkat lain.”** with **Pulihkan kunci** appears
  when another device has a backup. Voice notes, images, and files are encrypted
  with `e2ee-media:v1:` (decrypted on playback/open); locations, calls, and
  order cards stay unencrypted.
- Events & tickets: migrasi `20261229230000_sekitar_events.sql` (`sek_event`,
  `sek_event_ticket`), controller `Sek_events.php`, routes `GET /events`,
  `GET /events/{id}`, `POST /events/{id}/tickets`,
  `POST /events/{id}/tickets/cancel`, `GET /me/events`,
  `GET/POST /accounts/{id}/events`, `POST/DELETE /events/{id}`.
  Aplikasi: layar **Event sekitar** (Profil → menu, tab Event/Tiket saya,
  daftar event, daftar tiket + kode, batalkan, daftar) dan **Event & tiket**
  (Kelola bisnis → menu, buat event judul/deskripsi/lokasi/jadwal/kuota/harga,
  batalkan event). Teks 16 bahasa.
- Landing page (`welcome_message.php`, `welcome_message_en.php`,
  `pages/features.php`, `features_en.php`): menambahkan fitur E2EE penuh
  multi-perangkat, self-order QR/KDS, supplier/PO/COGS, payroll & absensi,
  webhook, auto-reply, affiliate, forecast stok, event & tiket lokal, 2FA +
  backup code, OTP payout, pusat keselamatan, moderasi otomatis, dan tiket
  dukungan.
- Order kasir (POS) tidak lagi memunculkan dialog rating: payload `is_pos`
  ditambahkan ke `order_payload` dan `publish_order`, `POST /orders/{id}/rate`
  menolak order POS, dan aplikasi melewati order POS di semua jalur prompt
  rating (detail order juga menyembunyikan tombol Beri penilaian).

## Public API docs for webhooks & integrations (2026-12-29)

- Dokumentasi publik: `docs/SEKITAR_WEBHOOKS.md` (autentikasi, manajemen
  webhook, katalog event, envelope, verifikasi signature HMAC-SHA256, retry,
  contoh Node/PHP/Python, keamanan) dan spesifikasi OpenAPI 3.1
  `docs/SEKITAR_WEBHOOKS_OPENAPI.yaml` (valid via Redocly CLI).
- Halaman publik `/developers` (ID/EN, `Pages::developers` +
  `pages/developers.php` / `developers_en.php`) berisi ringkasan API, tabel
  endpoint webhook, katalog event, header & contoh verifikasi signature,
  endpoint bisnis pendukung, serta tautan ke `/assets/docs/webhooks.md` dan
  `/assets/docs/webhooks-openapi.yaml`. Footer menautkan **Developer**;
  sitemap menambahkan `/developers`.
- Konsistensi event: `order.updated` sekarang dipicu juga saat accept, reject,
  edit item, pembayaran tunai, void kasir, kedaluwarsa otomatis, dan konfirmasi
  escrow; `order.created`/`order.completed` juga untuk penjualan kasir (POS);
  `payment.paid` untuk pembayaran tunai manual pada order marketplace,
  broadcast, dan chat order (plus `code` pada chat order); payload event uji
  `test` memakai envelope `id`.

## Event check-in + webhook rotation/redeliver (2026-12-29)

- Migrasi `database/postgres/migrations/20261229234000_sekitar_event_checkin.sql`:
  kolom `sek_event_ticket.checked_in_at`, `checked_in_by`, index check-in.
- Events API: `Sek_events::attendees` (`GET /events/{id}/attendees`, pengelola),
  `check_in` (`POST /events/{id}/check-in` via `code`/`ticket_id`; 409 bila
  sudah check-in), `undo_check_in` (`POST /events/{id}/check-in/undo`);
  `me/events`, `events/{id}` dan respons daftar memuat `checked_in_at`.
  Route baru ditambahkan di `config/routes.php`; `parse_utc` ditambahkan ke
  `Sek_events`.
- Aplikasi: `EventAttendeesScreen` (daftar peserta + ringkasan terdaftar /
  check-in, input kode tiket + tombol Check-in, check-in per baris & undo);
  kartu event di **Event & tiket** membuka daftar peserta; **Tiket saya**
  menampilkan status **Sudah check-in**. Teks 16 bahasa.
- Webhooks API: `POST /webhooks/{id}/rotate-secret` mengganti secret
  `whsec_…`; `POST /webhooks/{id}/deliveries/{delivery_id}/redeliver`
  mengantrekan salinan delivery. Aplikasi: tombol rotasi secret (ikon kunci),
  bottom sheet **Riwayat pengiriman** dengan status/attempt/HTTP code dan
  tombol **Kirim ulang**; dokumentasi `SEKITAR_WEBHOOKS.md` + OpenAPI 3.1
  diperbarui (lint valid).

## Partner API keys + scoped partner API (2026-12-29)

- Migrasi `20261229235000_sekitar_api_keys.sql`: tabel `sek_api_key`
  (account, nama, prefix, hash SHA-256, scopes `read`/`write`, active,
  last_used_at, revoked_at).
- Controller `Sek_partner.php` + route:
  - Manajemen (bearer user, owner/manager): `GET/POST
    /accounts/{id}/api-keys` (key `sk_live_…` hanya dikembalikan sekali saat
    dibuat), `DELETE /api-keys/{id}` (cabut).
  - Partner (header `X-Api-Key` atau `Authorization: Bearer sk_live_…`):
    `GET /partner/me`, `GET /partner/orders`, `GET /partner/events`,
    `GET /partner/events/{id}/attendees`,
    `POST /partner/events/{id}/check-in`,
    `POST /partner/events/{id}/check-in/undo` (scope `write`).
- Aplikasi: layar **API key partner** (`lib/ui/business/api_keys_screen.dart`)
  dari ikon kunci di AppBar **Integrasi & webhook**: daftar key, buat key
  (nama + scope baca / baca+tulis), dialog key sekali tampil + salin, cabut.
  Teks baru 16 bahasa.
- Dokumentasi: `docs/SEKITAR_PARTNER_API.md` + publik
  `/assets/docs/partner-api.md`; halaman `/developers` (ID/EN), landing page,
  `docs/SEKITAR_WEBHOOKS.md` diperbarui; Tailwind CSS dibangun ulang.

## Recipe/BOM per menu + admin 2FA backup codes (2026-12-29)

- Resep/BOM: migrasi `20261229237000_sekitar_service_recipes.sql` (`sek_service_recipe`).
  API `GET/PUT /api/v1/services/{id}/recipe` (owner/manager/catalog):
  daftar bahan + jumlah, `HPP` otomatis dari `cost_price` bahan, margin & persen,
  kandidat bahan; `PUT` mengganti resep dan memperbarui `sek_service.cost_price`
  menu. Payload service kini memuat `cost_price`.
- Aplikasi: layar `RecipeScreen` (ringkasan Harga jual / HPP / Margin, tambah
  bahan dengan pencarian, ubah jumlah, hapus bahan, simpan resep) di menu item
  katalog **Resep & HPP**; teks 16 bahasa.
- Admin CMS 2FA backup codes: migrasi
  `20261229236000_sekitar_admin_backup_codes.sql` (`app_user.totp_backup_codes`);
  `Admin_identity` menerima TOTP atau backup code saat login/verifikasi 2FA
  (kode dipakai sekali), `Admin::profile` membuat 8 backup code saat 2FA
  diaktifkan, menampilkan sekali, menampilkan sisa kode, dan aksi
  **Regenerate backup codes** (verifikasi password); form login menerima kode
  alfanumerik 6–12 karakter.

## Online event ticket payment via Duitku (2026-12-29)

- Migrasi `20261229238000_sekitar_event_ticket_payments.sql`:
  `sek_event_ticket.payment_status/payment_channel/paid_at`,
  `sek_payment.event_ticket_id` + index.
- API: `POST /payments/event-ticket/{ticket_id}` (buat intent Duitku via
  VA/QRIS/e-wallet), `GET /payments/for-event-ticket/{ticket_id}` (restore
  pembayaran aktif). Callback Duitku menandai tiket lunas (`payment_status=paid`,
  `paid_at`, `payment_channel`), notifikasi ke pemilik tiket, dan webhook
  `event.ticket_paid` ke akun penyelenggara; kegagalan menandai `failed`.
  Putaran tiket gratis otomatis `paid`. Payload tiket (`me/events`,
  `events/{id}`, attendees) memuat status pembayaran.
- Aplikasi: `OrderPaymentScreen(kind: 'event')` mendukung metode, VA/QRIS/URL,
  polling, ganti metode, dan restore pembayaran; **Tiket saya** menampilkan
  **Belum dibayar/Lunas** + tombol **Bayar**; dialog setelah daftar menawarkan
  **Bayar** langsung. Teks baru 16 bahasa.
- Dokumentasi webhook/OpenAPI/landing/developers diperbarui
  (`event.ticket_paid`).
- Diuji end-to-end dengan Duitku sandbox: buat intent `201 pending`, restore
  `200`, callback `00` menandai tiket `paid` + `paid_at`; data uji dibersihkan.

## Event reminders + cancellation notifications (2026-12-29)

- Migrasi `20261229239000_sekitar_event_reminders.sql`:
  `sek_event_reminder` (event_id, user_id, created_at) + `sek_event.reminder_sent_at`.
- API `POST /events/{id}/remind` (toggle pengingat; mengembalikan `is_reminded`
  dan `reminder_count`); payload daftar & detail event memuat `is_reminded` dan
  `reminder_count`.
- Worker `php index.php sek_maintenance event_reminders` (cron tiap menit)
  mengirim notifikasi `event_starting` ke pengguna yang meminta pengingat saat
  `start_at` tiba, lalu menandai `reminder_sent_at` agar tidak dobel. Pembatalan
  event oleh pengelola menghapus pengingat dan mengirim notifikasi
  `event_cancelled` ke seluruh pemegang tiket terdaftar.
- Aplikasi: tombol ikon pengingat (lonceng) di kartu **Event sekitar**
  (`Ingatkan saya`/`Diingatkan`), state langsung diperbarui.

## CMS menus + ByDerr branding (2026-12-29)

- Migrasi `20261229240000_sekitar_cms_menus.sql`: menu `sek_events_admin`
  dan `sek_integrations_admin` untuk semua tenant & role; entri `ops.xml`
  (**Events & Tickets**, **Integrations & Webhooks**) + ikon menu.
- Halaman CMS baru:
  - `/admin/ops/events` + `/admin/ops/events/{id}`: daftar event, bisnis,
    harga, peserta, check-in, tiket lunas, pendapatan tiket, detail peserta.
  - `/admin/ops/integrations`: daftar webhook (tanpa secret), delivery terbaru
    dengan aksi **Kirim ulang** (`POST /admin/ops/integrations/deliveries/{id}/redeliver`),
    dan metadata API key partner (tanpa secret/hash).
  - Halaman **Transaksi** diperbarui: pembayaran tiket event tampil sebagai
    **Tiket Event #id** + kode tiket, pemesan tiket, judul event, dan link ke
    detail event; pencarian ikut mencakup kode tiket/event/pemesan.
- Branding CMS: seluruh teks **CMSNivo** di aplikasi, bahasa admin (9 bahasa),
  halaman login, installer, README/AGENTS, test kontrak, dan user-agent updater
  diganti menjadi **ByDerr**; `logo_box.png`, `logo_text.png`, dan
  `logo_banner.png` diganti memakai ikon ByDerr; header admin memakai ikon
  ByDerr + wordmark Plus Jakarta Sans; favicon memakai `brand_app_icon.png`.

## GIF picker fix + search proxy (2026-12-29)

- Masalah: saat memilih/mengirim GIF di chat, muncul assertion Flutter
  `_dependents.isEmpty` (framework.dart) karena `TextEditingController` dan
  `StateSetter` bottom sheet GIF dibuang/diakses saat route masih animasi tutup;
  API Giphy lama (`dc6zaTOxFJmzC`) juga mengembalikan `403 BANNED` sehingga
  daftar GIF selalu kosong.
- Backend: endpoint baru `GET /api/v1/gifs/search?q=` (`Sek_gifs.php`, butuh
  auth + rate limit 180/jam) mem-proxy pencarian halaman publik Giphy dan
  mengembalikan `{data:[{preview, url}]}` (maks 24).
- Flutter: bottom sheet GIF dipisah menjadi `_GifPickerSheet` (StatefulWidget)
  dengan lifecycle controller sendiri, live search debounce 350 ms, penjaga
  `mounted` + sequence agar respons lama tidak menimpa pencarian baru.
- Diverifikasi di HP: cari `cat` menampilkan hasil, pilih GIF mengirim pesan
  tanpa error, layar Event sekitar kembali terbuka normal.
