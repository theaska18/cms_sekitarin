<?php defined('BASEPATH') OR exit('No direct script access allowed');
$latest = array();
$latest_path = FCPATH . 'data/app/latest.json';
if (is_file($latest_path)) {
    $decoded = json_decode((string) @file_get_contents($latest_path), TRUE);
    if (is_array($decoded)) {
        $latest = $decoded;
    }
}
$app_version = isset($latest['version']) ? (string) $latest['version'] : '';
$app_size = isset($latest['size']) ? (int) $latest['size'] : 0;
$app_size_label = $app_size > 0 ? number_format($app_size / 1048576, 1, ',', '.') . ' MB' : '';
$base_url = rtrim((string) config_item('base_url'), '/');
$icon_url = $base_url . '/assets/brand_app_icon.png?v=2';
$og_image_url = $base_url . '/assets/og-image.jpg?v=1';
$app_description = 'ByDerr adalah aplikasi serba ada untuk chat, panggilan suara & video, peta usaha, order, kasir gratis, dan kelola bisnis UMKM: stok, multi-outlet, staf, laporan, faktur pajak, live shopping, dan verifikasi identitas.';
$app_keywords = 'aplikasi usaha, aplikasi UMKM, aplikasi ojek, aplikasi warung, aplikasi kasir gratis, aplikasi kasir offline, aplikasi kasir UMKM, aplikasi kasir multi-outlet, aplikasi jualan online, toko online UMKM, aplikasi kurir, aplikasi driver, aplikasi order online sekitar, aplikasi peta UMKM, aplikasi pembukuan UMKM, aplikasi chat panggilan video, pengganti WhatsApp, live shopping, faktur pajak UMKM, ByDerr';
$faqs = array(
    array('Apakah ByDerr punya aplikasi kasir gratis?', 'Ya. Kasir ByDerr gratis dipakai untuk usaha dan UMKM: catat order, keranjang, split bill, tahan order, void, laporan shift, cetak struk thermal Bluetooth, kelola stok dan harga, multi-outlet, serta pantau laporan penjualan — tetap jalan walau internet sedang bermasalah karena ada antrean offline.'),
    array('Apakah ByDerr bisa menggantikan WhatsApp?', 'Bisa. ByDerr punya chat pribadi, grup, dan akun bisnis dalam satu daftar; kirim teks, foto, video, file, voice note, lokasi, kontak, stiker, GIF, dan poll; ada panggilan suara & video 1:1 maupun grup, share lokasi grup real-time, balas/teruskan, reaksi, pin, pesan sementara, pesan terjadwal, terjemahan, pencarian, arsip, serta Chat Rahasia E2EE dengan kunci pemulihan.'),
    array('Apakah ByDerr bisa dipakai untuk warung dan UMKM?', 'Bisa. Warung, toko kelontong, katering rumahan, seblak, tukang jus, jasa service, laundry, apotek, dan UMKM lain bisa membuat akun usaha gratis di dalam akun personal, menampilkan katalog di peta, menerima order, memakai kasir, booking, loyalitas, promo/voucher, dan channel pengumuman bisnis.'),
    array('Fitur bisnis apa saja yang tersedia?', 'Katalog barang/jasa dengan harga, diskon, stok, SKU, kategori, varian, jadwal buka, dan foto; multi-outlet dengan harga & stok per outlet, transfer stok, opname, dan mutasi stok; staf & peran (pemilik, manajer, kasir, kurir), izin akses granular, komisi, absensi & shift, log aktivitas; booking, loyalitas (poin/tier/cashback), promo, voucher, dan channel bisnis.'),
    array('Apakah ByDerr aplikasi ojek dan kurir?', 'Ya. Driver ojek motor/mobil, kurir makanan, dan kurir barang dapat menerima tawaran order di sekitar, mengantar penumpang atau barang, memakai rencana rute multi-order, serta menerima pembayaran dan penilaian pelanggan.'),
    array('Apakah ByDerr mendukung laporan & faktur pajak?', 'Ya. Tersedia laporan penjualan, pendapatan, komisi, pengeluaran, estimasi pajak, laba bersih, analitik bisnis, ekspor PDF/CSV, cetak struk, faktur pajak dengan nomor otomatis & NPWP, saldo, rekening, dan pengajuan pencairan.'),
    array('Apakah ByDerr punya media sosial & live shopping?', 'Ada. Post yang menjangkau radius 2 km, Stories 24 jam + sorotan, video post, Reels + filter, komentar & balasan, follow, simpan post, pencarian global, referral, live shopping (komentar real-time, produk disematkan, flash sale, voucher, tamu, moderasi komentar), serta siaran langsung.'),
    array('Apakah ByDerr aman untuk transaksi?', 'ByDerr menghitung jarak dan durasi order di server, memblokir lokasi palsu, memverifikasi identitas dan bisnis, mengenkripsi isi pesan & cache lokal, serta menyediakan Chat Rahasia E2EE untuk teks, gambar, dan file.'),
    array('Bagaimana status pembayaran & server saat ini?', 'ByDerr sudah terintegrasi payment gateway untuk VA, QRIS, dan e-wallet. Integrasi/aktivasi channel, biaya, dan refund masih terus disempurnakan sehingga beberapa alur masih dibantu manual. Server saat ini masih cukup untuk tahap awal, dan akan ditingkatkan untuk skala yang lebih besar.'),
    array('Apakah ByDerr bisa dibuka di browser komputer?', 'Bisa. Buka app.byderr.com di browser desktop (Chrome, Edge, Firefox, Safari), lalu login dengan memindai QR dari aplikasi ByDerr di HP. Fitur chat, panggilan, peta, bisnis, order, dan laporan tersedia di web. Saat ini tersedia web & Android; pengembangan iOS, macOS, Windows, dan Linux terus berjalan.'),
);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#04110e">
    <title>ByDerr — Aplikasi Usaha, UMKM, Ojek, Warung &amp; Kasir Gratis</title>
    <meta name="description" content="<?php echo html_escape($app_description); ?>">
    <meta name="keywords" content="<?php echo html_escape($app_keywords); ?>">
    <meta property="og:title" content="ByDerr — Aplikasi Usaha, UMKM, Ojek, Warung &amp; Kasir Gratis">
    <meta property="og:description" content="Aplikasi serba ada untuk chat &amp; panggilan, peta usaha, order, kasir gratis, dan kelola bisnis UMKM: stok, multi-outlet, laporan, faktur pajak, live shopping.">
    <meta property="og:type" content="website">
    <link rel="canonical" href="<?php echo html_escape($base_url); ?>/">
    <meta name="robots" content="index,follow">
    <?php $google_verification = trim((string) getenv('GOOGLE_SITE_VERIFICATION')); if ($google_verification !== ''): ?>
    <meta name="google-site-verification" content="<?php echo html_escape($google_verification); ?>">
    <?php endif; ?>
    <link rel="icon" type="image/png" href="/assets/brand_app_icon.png?v=2">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="ByDerr">
    <meta property="og:url" content="<?php echo html_escape($base_url); ?>/">
    <meta property="og:image" content="<?php echo html_escape($og_image_url); ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="ByDerr — Aplikasi Usaha, UMKM, Ojek, Warung &amp; Kasir Gratis">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="ByDerr — Aplikasi Usaha, UMKM, Ojek, Warung &amp; Kasir Gratis">
    <meta name="twitter:description" content="Aplikasi serba ada untuk chat &amp; panggilan, peta usaha, order, kasir gratis, dan kelola bisnis UMKM: stok, multi-outlet, laporan, faktur pajak, live shopping.">
    <meta name="twitter:image" content="<?php echo html_escape($og_image_url); ?>">
    <script type="application/ld+json"><?php echo json_encode(array(
        '@context' => 'https://schema.org',
        '@type' => 'MobileApplication',
        'name' => 'ByDerr',
        'alternateName' => 'Aplikasi Usaha & UMKM ByDerr',
        'operatingSystem' => 'Android, iOS, Web',
        'applicationCategory' => 'BusinessApplication',
        'applicationSubCategory' => 'Aplikasi Usaha, UMKM, Ojek, Warung, Kasir',
        'description' => $app_description,
        'keywords' => 'aplikasi usaha, aplikasi UMKM, aplikasi ojek, aplikasi warung, aplikasi kasir gratis, aplikasi kurir, aplikasi driver, aplikasi jualan online, peta UMKM',
        'featureList' => array(
            'Aplikasi chat lengkap pengganti WhatsApp: panggilan suara & video, share lokasi grup, Chat Rahasia E2EE',
            'Aplikasi kasir gratis offline dengan struk thermal Bluetooth, split bill, dan laporan shift',
            'Menu bisnis UMKM: katalog, multi-outlet, stok, staf, booking, loyalitas, promo, voucher',
            'Peta UMKM, rute, lalu lintas, peta offline, dan navigasi suara',
            'Order via chat, kurir otomatis, rencana rute multi-order, bukti pengantaran',
            'Laporan penjualan, laba, pajak, faktur pajak, dan ekspor PDF/CSV',
            'Post radius 2 km, Stories, Reels, live shopping, dan referral',
        ),
        'url' => $base_url . '/',
        'image' => $og_image_url,
        'offers' => array('@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'IDR'),
        'downloadUrl' => $base_url . '/api/v1/app/download',
    ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?></script>
    <script type="application/ld+json"><?php echo json_encode(array(
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(function ($faq) {
            return array(
                '@type' => 'Question',
                'name' => $faq[0],
                'acceptedAnswer' => array('@type' => 'Answer', 'text' => $faq[1]),
            );
        }, $faqs),
    ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?></script>
    <?php $tailwind_css_path = FCPATH . 'assets/css/tailwind.css'; $tailwind_css_version = is_file($tailwind_css_path) ? (string) filemtime($tailwind_css_path) : '1'; ?>
    <link rel="preload" href="/assets/fonts/plus-jakarta-sans.ttf" as="font" type="font/ttf" crossorigin>
    <link rel="stylesheet" href="/assets/css/tailwind.css?v=<?php echo rawurlencode($tailwind_css_version); ?>">
    <style>
        @font-face {
            font-family: 'ByDerrBrand';
            src: url('/assets/fonts/plus-jakarta-sans.ttf') format('truetype');
            font-weight: 100 900;
            font-display: swap;
        }
        .brand-wordmark {
            font-family: 'ByDerrBrand', Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            font-weight: 800;
            letter-spacing: -0.035em;
        }
        html { scroll-behavior: smooth; }
        body { font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; background: #04110e; }
        ::selection { background: rgba(16, 185, 129, .35); color: #fff; }
        .hero-grid {
            background-image:
                linear-gradient(rgba(148, 163, 184, .055) 1px, transparent 1px),
                linear-gradient(90deg, rgba(148, 163, 184, .055) 1px, transparent 1px);
            background-size: 52px 52px;
            mask-image: radial-gradient(ellipse at 50% 0%, #000 30%, transparent 78%);
        }
        .glow { box-shadow: 0 20px 60px -22px rgba(16, 185, 129, .55); }
        .phone-shell { box-shadow: 0 36px 80px -28px rgba(0, 0, 0, .92), 0 0 0 1px rgba(255,255,255,.07) inset; }
        .soft-card { background: linear-gradient(180deg, rgba(255,255,255,.055), rgba(255,255,255,.025)); }
        .nav-link { display: inline-flex; min-height: 40px; align-items: center; white-space: nowrap; border-radius: 999px; padding: 0 .65rem; font-size: .8125rem; font-weight: 500; color: #cbd5e1; transition: background-color 160ms ease, color 160ms ease; }
        .nav-link:hover { background: rgba(255,255,255,.07); color: #fff; }
        .nav-link:focus-visible, a:focus-visible, button:focus-visible { outline: 2px solid #6ee7b7; outline-offset: 3px; }
        @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } *, *::before, *::after { animation-duration: .01ms !important; transition-duration: .01ms !important; } }
    </style>
    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-5680796902898091" crossorigin="anonymous"></script>
</head>
<body class="min-h-screen text-slate-100 antialiased">
<header class="sticky top-0 z-50 border-b border-white/10 bg-[#04110e]/90 backdrop-blur-xl">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-2.5 sm:px-6">
        <a href="/" class="flex items-center gap-2.5 rounded-xl focus:outline-none" aria-label="ByDerr home">
            <img src="/assets/brand_app_icon.png?v=2" alt="" class="h-9 w-9 rounded-xl object-contain">
            <span class="brand-wordmark text-lg tracking-tight text-white">ByDerr</span>
            <span class="rounded-full bg-amber-400/15 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-amber-300">Beta</span>
        </a>
        <nav id="primary-navigation" aria-label="Navigasi utama" class="absolute left-0 right-0 top-full hidden border-b border-white/10 bg-[#04110e] px-4 py-3 shadow-2xl md:static md:block md:border-0 md:bg-transparent md:p-0 md:shadow-none">
            <ul class="flex flex-col gap-1 md:flex-row md:items-center md:gap-0.5">
                <li><a class="nav-link text-emerald-300" href="/">Beranda</a></li>
                <li><a class="nav-link" href="#cara-order">Cara Order</a></li>
                <li><a class="nav-link" href="#aplikasi">Tampilan</a></li>
                <li><a class="nav-link" href="#fitur">Fitur</a></li>
                <li><a class="nav-link" href="#umkm">UMKM</a></li>
                <li><a class="nav-link" href="#keamanan">Keamanan</a></li>
                <li><a class="nav-link" href="#faq">FAQ</a></li>
                <li><a class="nav-link" href="/contact">Kontak</a></li>
            </ul>
        </nav>
        <div class="flex items-center gap-2">
            <a href="https://app.byderr.com" target="_blank" rel="noopener" class="hidden whitespace-nowrap items-center gap-1.5 rounded-full border border-white/20 px-4 py-2 text-xs font-semibold text-slate-100 transition hover:border-emerald-300/60 hover:bg-white/5 md:inline-flex">
                Buka Web App
            </a>
            <a href="/api/v1/app/download" class="hidden whitespace-nowrap items-center gap-1.5 rounded-full bg-emerald-500 px-4 py-2 text-xs font-bold text-emerald-950 transition hover:bg-emerald-400 sm:inline-flex">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0 4-4m-4 4-4-4M5 21h14"/></svg>
                Unduh APK
            </a>
            <button id="menu-toggle" type="button" class="inline-flex items-center justify-center rounded-lg border border-white/15 p-2 text-slate-200 hover:bg-white/10 md:hidden" aria-label="Buka navigasi" aria-controls="primary-navigation" aria-expanded="false">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>
    </div>
</header>

<main>
    <section class="relative isolate overflow-hidden">
        <div class="hero-grid absolute inset-0 -z-10" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -left-32 top-8 -z-10 h-[24rem] w-[24rem] rounded-full bg-emerald-500/20 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -right-24 top-36 -z-10 h-[20rem] w-[20rem] rounded-full bg-sky-500/10 blur-3xl" aria-hidden="true"></div>

        <div class="mx-auto grid max-w-6xl items-center gap-8 px-4 pb-12 pt-10 sm:px-6 sm:pb-16 sm:pt-14 lg:grid-cols-[1.05fr_.95fr] lg:gap-8">
            <div class="max-w-xl">
                <span class="inline-flex items-center gap-2 rounded-full border border-emerald-400/25 bg-emerald-400/10 px-3 py-1 text-[10px] font-bold uppercase tracking-[.14em] text-emerald-200">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span> Aplikasi Usaha · UMKM · Ojek · Warung · Kasir Gratis
                </span>
                <h1 class="mt-4 text-4xl font-bold leading-[1.06] tracking-tight text-white sm:text-5xl lg:text-[3.25rem]">Kenali sekitar Anda.<br><span class="bg-gradient-to-r from-emerald-300 via-teal-200 to-sky-300 bg-clip-text text-transparent">Percaya orang di sekitar Anda.</span></h1>
                <p class="mt-4 text-sm font-semibold text-emerald-200 sm:text-base">ByDerr adalah aplikasi usaha dan UMKM untuk warung, ojek, kurir, dan jasa — lengkap dengan kasir gratis, peta bisnis sekitar, order, dan laporan penjualan.</p>
                <p class="mt-3 text-sm leading-7 text-slate-300 sm:text-base">Chat, panggilan suara &amp; video, peta, dan order dalam satu aplikasi. <strong class="font-semibold text-white">Identitas dan bisnis terverifikasi</strong>, jarak order dihitung server, dan lokasi palsu diblokir.</p>
                <div class="mt-6 flex flex-col gap-2.5 sm:flex-row">
                    <a href="/api/v1/app/download" class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-full bg-emerald-500 px-6 py-3 text-sm font-bold text-emerald-950 glow transition hover:-translate-y-0.5 hover:bg-emerald-400">
                        Unduh aplikasi
                        <?php if ($app_version !== ''): ?><span class="rounded-full bg-emerald-900/20 px-2 py-0.5 text-[11px] font-bold">v<?php echo html_escape($app_version); ?></span><?php endif; ?>
                    </a>
                    <a href="https://app.byderr.com" target="_blank" rel="noopener" class="inline-flex items-center justify-center rounded-full border border-emerald-400/40 bg-emerald-400/10 px-6 py-3 text-sm font-semibold text-emerald-100 transition hover:border-emerald-300/70 hover:bg-emerald-400/20">Buka Web App</a>
                    <a href="#cara-order" class="inline-flex items-center justify-center whitespace-nowrap rounded-full border border-white/15 px-6 py-3 text-sm font-semibold text-slate-200 transition hover:border-white/30 hover:bg-white/5">Lihat cara order</a>
                </div>
                <div class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-1.5 text-xs text-slate-400">
                    <span class="inline-flex items-center gap-1.5"><span class="text-emerald-300">✓</span> Gratis untuk pengguna &amp; UMKM</span><span class="inline-flex items-center gap-1.5"><span class="text-emerald-300">✓</span> Order aman &amp; terverifikasi</span><span class="inline-flex items-center gap-1.5"><span class="text-emerald-300">✓</span> Web &amp; Android</span><span class="inline-flex items-center gap-1.5"><span class="text-emerald-300">✓</span> 16 bahasa</span>
                </div>
            </div>

            <div class="relative mx-auto w-full max-w-[320px]">
                <div class="absolute inset-6 -z-10 rounded-[3rem] bg-emerald-400/25 blur-3xl" aria-hidden="true"></div>
                <div class="relative mx-auto w-[260px] overflow-hidden rounded-[2.4rem] border-[8px] border-slate-800 bg-slate-950 phone-shell">
                    <img src="/assets/app/map.webp?v=3" alt="Tampilan peta ByDerr" class="w-full object-cover object-top" style="height:540px" width="720" height="1640" fetchpriority="high">
                </div>
                <div class="absolute -left-2 top-16 hidden rounded-xl border border-emerald-400/25 bg-[#071a16]/95 px-3 py-2 text-xs shadow-xl backdrop-blur sm:block">
                    <p class="font-semibold text-white">Driver 172 m</p>
                    <p class="text-[10px] text-emerald-300">Siap dijemput</p>
                </div>
                <div class="absolute -right-2 bottom-24 hidden rounded-xl border border-white/10 bg-[#071a16]/95 px-3 py-2 text-xs shadow-xl backdrop-blur sm:block">
                    <p class="font-semibold text-white">Order masuk chat</p>
                    <p class="text-[10px] text-slate-400">Negosiasi &amp; bayar</p>
                </div>
                <div class="absolute -left-3 bottom-10 hidden rounded-xl border border-white/10 bg-[#071a16]/95 px-3 py-2 text-xs shadow-xl backdrop-blur sm:block">
                    <p class="font-semibold text-white">Kasir gratis</p>
                    <p class="text-[10px] text-slate-400">Struk &amp; laporan</p>
                </div>
            </div>
        </div>
    </section>

    <section class="border-y border-white/10 bg-white/[.03]" aria-label="Ringkasan">
        <div class="mx-auto grid max-w-6xl gap-3 px-4 py-4 sm:grid-cols-2 sm:px-6 lg:grid-cols-4">
            <?php foreach (array(
                array('Chat + panggilan — pengganti WhatsApp', 'Chat lengkap, panggilan suara/video, share lokasi grup, E2EE.'),
                array('Peta, rute &amp; order sekitar', 'Temukan driver/bisnis terdekat, hitung rute + ETA, order &amp; lacak.'),
                array('Kasir gratis + kelola bisnis', 'POS offline, multi-outlet, stok, staf, booking, loyalitas, promo.'),
                array('Order &amp; pembayaran aman', 'Jarak dihitung server, GPS palsu diblokir, verifikasi identitas.'),
            ) as $stat): ?>
                <div class="flex items-start gap-2.5 rounded-xl px-1.5 py-1">
                    <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-400"></span>
                    <div><p class="text-sm font-bold text-white"><?php echo $stat[0]; ?></p><p class="mt-0.5 text-xs leading-5 text-slate-400"><?php echo $stat[1]; ?></p></div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section id="untuk-siapa" class="mx-auto max-w-6xl scroll-mt-20 px-4 py-10 sm:px-6 sm:py-14" aria-labelledby="untuk-siapa-heading">
        <div class="max-w-2xl">
            <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-300">Untuk siapa ByDerr?</p>
            <h2 id="untuk-siapa-heading" class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">Mau apa hari ini?</h2>
            <p class="mt-2 text-sm leading-6 text-slate-400">Satu aplikasi untuk order ojek &amp; kurir, belanja di warung sekitar, dan jualan online dengan kasir gratis.</p>
        </div>
        <div class="mt-6 grid gap-4 md:grid-cols-3">
            <article class="soft-card flex flex-col rounded-2xl border border-white/10 p-5 transition hover:border-emerald-400/30">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-400/10 text-emerald-300" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 17h14M7 17a5 5 0 0 1 10 0M12 6v3M4 11l2 1M20 11l-2 1"/></svg>
                </span>
                <h3 class="mt-3 text-lg font-bold text-white">Order ojek &amp; kurir</h3>
                <p class="mt-1.5 text-sm leading-6 text-slate-400">Pilih driver atau kurir terdekat di peta. Tetapkan tujuan, lihat estimasi, lalu negosiasi dan bayar di chat.</p>
                <ul class="mt-3 grid gap-1.5 text-xs leading-5 text-slate-300"><li class="flex gap-1.5"><span class="mt-0.5 text-emerald-300">✓</span><span>Driver motor, mobil, kurir makanan &amp; barang</span></li><li class="flex gap-1.5"><span class="mt-0.5 text-emerald-300">✓</span><span>Estimasi jarak, durasi, dan harga awal</span></li><li class="flex gap-1.5"><span class="mt-0.5 text-emerald-300">✓</span><span>Bayar VA, QRIS, atau e-wallet</span></li></ul>
                <a href="#cara-order" class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-300 hover:text-emerald-200">Lihat cara order <span aria-hidden="true">→</span></a>
            </article>
            <article class="soft-card flex flex-col rounded-2xl border border-white/10 p-5 transition hover:border-emerald-400/30">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-400/10 text-emerald-300" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16v13H4zM7 7V5a5 5 0 0 1 10 0v2"/></svg>
                </span>
                <h3 class="mt-3 text-lg font-bold text-white">Belanja di sekitar</h3>
                <p class="mt-1.5 text-sm leading-6 text-slate-400">Temukan warung, toko, katering, atau jasa di peta. Pesan, lalu ambil sendiri atau minta diantar.</p>
                <ul class="mt-3 grid gap-1.5 text-xs leading-5 text-slate-300"><li class="flex gap-1.5"><span class="mt-0.5 text-emerald-300">✓</span><span>Warung &amp; UMKM di sekitar Anda</span></li><li class="flex gap-1.5"><span class="mt-0.5 text-emerald-300">✓</span><span>Ambil di tempat atau diantar</span></li><li class="flex gap-1.5"><span class="mt-0.5 text-emerald-300">✓</span><span>Rating &amp; ulasan produk</span></li></ul>
                <a href="#aplikasi" class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-300 hover:text-emerald-200">Lihat tampilan <span aria-hidden="true">→</span></a>
            </article>
            <article class="soft-card flex flex-col rounded-2xl border border-white/10 p-5 transition hover:border-emerald-400/30">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-400/10 text-emerald-300" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19V9l8-5 8 5v10M9 19v-5h6v5"/></svg>
                </span>
                <h3 class="mt-3 text-lg font-bold text-white">Jualan &amp; kelola usaha</h3>
                <p class="mt-1.5 text-sm leading-6 text-slate-400">Buat akun usaha gratis, tampil di peta, terima order, dan catat semua transaksi dengan kasir offline.</p>
                <ul class="mt-3 grid gap-1.5 text-xs leading-5 text-slate-300"><li class="flex gap-1.5"><span class="mt-0.5 text-emerald-300">✓</span><span>Kasir gratis + struk thermal</span></li><li class="flex gap-1.5"><span class="mt-0.5 text-emerald-300">✓</span><span>Stok, multi-outlet, staf &amp; shift</span></li><li class="flex gap-1.5"><span class="mt-0.5 text-emerald-300">✓</span><span>Laporan penjualan &amp; faktur pajak</span></li></ul>
                <a href="#umkm" class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-300 hover:text-emerald-200">Pelajari fitur usaha <span aria-hidden="true">→</span></a>
            </article>
        </div>
    </section>

    <section id="cara-order" class="border-y border-white/10 bg-white/[.02] py-10 sm:py-14" aria-labelledby="cara-order-heading">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="max-w-2xl">
                <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-300">Cara order lewat Map</p>
                <h2 id="cara-order-heading" class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">Cara order lewat peta — 8 langkah mudah.</h2>
                <p class="mt-2 text-sm leading-6 text-slate-400">Dari mencari driver sampai membayar dan memberi rating. Semua tercatat rapi di chat, tanpa pindah aplikasi.</p>
            </div>
            <div class="mt-6 grid gap-8 lg:grid-cols-[1.05fr_.95fr] lg:items-start">
                <div>
                    <ol class="grid gap-4 sm:grid-cols-2 lg:grid-cols-1">
                    <li class="flex gap-3">
                        <span class="mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-400/15 text-xs font-bold text-emerald-300">1</span>
                        <div><p class="text-sm font-bold text-white">Buka Peta &amp; pilih driver</p><p class="mt-0.5 text-xs leading-5 text-slate-400">Ketuk pin driver atau usaha terdekat di peta, lalu tekan Order.</p></div>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-400/15 text-xs font-bold text-emerald-300">2</span>
                        <div><p class="text-sm font-bold text-white">Tentukan jemput &amp; tujuan</p><p class="mt-0.5 text-xs leading-5 text-slate-400">Cari alamat, ketuk peta, atau pakai lokasi saya. Jarak &amp; ETA langsung terlihat.</p></div>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-400/15 text-xs font-bold text-emerald-300">3</span>
                        <div><p class="text-sm font-bold text-white">Review rute &amp; estimasi</p><p class="mt-0.5 text-xs leading-5 text-slate-400">Cek rute, jarak, durasi, dan estimasi harga awal, lalu tekan Order driver.</p></div>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-400/15 text-xs font-bold text-emerald-300">4</span>
                        <div><p class="text-sm font-bold text-white">Order masuk ke chat</p><p class="mt-0.5 text-xs leading-5 text-slate-400">Order tercatat rapi di chat — ngobrol dengan driver dan ikuti statusnya.</p></div>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-400/15 text-xs font-bold text-emerald-300">5</span>
                        <div><p class="text-sm font-bold text-white">Negosiasi harga</p><p class="mt-0.5 text-xs leading-5 text-slate-400">Terima penawaran driver atau kirim penawaran balik langsung dari chat.</p></div>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-400/15 text-xs font-bold text-emerald-300">6</span>
                        <div><p class="text-sm font-bold text-white">Driver terima &amp; jalan</p><p class="mt-0.5 text-xs leading-5 text-slate-400">Ikuti update status di chat dan buka Route kapan saja untuk peta live.</p></div>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-400/15 text-xs font-bold text-emerald-300">7</span>
                        <div><p class="text-sm font-bold text-white">Bayar di aplikasi</p><p class="mt-0.5 text-xs leading-5 text-slate-400">Pilih VA, QRIS, atau e-wallet. Status pembayaran dikonfirmasi server.</p></div>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-400/15 text-xs font-bold text-emerald-300">8</span>
                        <div><p class="text-sm font-bold text-white">Selesai &amp; beri rating</p><p class="mt-0.5 text-xs leading-5 text-slate-400">Pembayaran tercatat di chat, lalu nilai driver dengan bintang &amp; ulasan.</p></div>
                    </li>
                    </ol>
                    <div class="mt-6 flex flex-wrap gap-2.5">
                        <a href="/api/v1/app/download" class="inline-flex items-center justify-center rounded-full bg-emerald-500 px-5 py-2.5 text-sm font-bold text-emerald-950 transition hover:bg-emerald-400">Coba order sekarang</a>
                        <a href="https://app.byderr.com" target="_blank" rel="noopener" class="inline-flex items-center justify-center rounded-full border border-white/20 px-5 py-2.5 text-sm font-semibold text-slate-100 transition hover:border-emerald-300/60 hover:bg-white/5">Buka Web App</a>
                    </div>
                </div>
                <div class="relative">
                    <div class="absolute -inset-4 -z-10 rounded-[2rem] bg-emerald-400/10 blur-2xl" aria-hidden="true"></div>
                    <figure class="overflow-hidden rounded-2xl border border-white/10 bg-[#071a16] p-2.5">
                        <img src="/assets/app/how-to-order-id.webp?v=1" alt="Infografis cara order lewat peta di ByDerr" class="w-full rounded-xl" style="aspect-ratio:1080/2200" loading="lazy" width="1080" height="2200">
                        <figcaption class="mt-2.5 px-1 pb-1 text-xs text-slate-400">Panduan visual 8 langkah — simpan atau bagikan ke teman yang belum tahu cara order.</figcaption>
                    </figure>
                </div>
            </div>
        </div>
    </section>

    <section id="aplikasi" class="mx-auto max-w-6xl scroll-mt-20 px-4 py-10 sm:px-6 sm:py-14">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div class="max-w-2xl">
                <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-300">Tampilan aplikasi</p>
                <h2 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">Sekilas di dalam ByDerr.</h2>
                <p class="mt-2 text-sm leading-6 text-slate-400">Peta dengan pencarian usaha &amp; alamat serta filter jenis, chat dengan riwayat panggilan dan voice note, pesanan bisnis, laporan penjualan ringkas dengan grafik dan ekspor PDF/CSV, post radius 2 km, Stories/Reels, dan live shopping.</p>
            </div>
        </div>
        <div class="mt-6 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3">
            <?php foreach (array(
                array('/assets/app/map.webp?v=3', 'Peta UMKM di ByDerr', 'Temukan usaha di peta', 'Cari bisnis atau alamat, filter jenis usaha, simpan favorit, lalu buka rute.'),
                array('/assets/app/chat.webp?v=3', 'Daftar chat dan riwayat panggilan di ByDerr', 'Chat &amp; panggilan', 'Pesan, voice note, foto, file, panggilan suara/video, dan riwayat panggilan di chat.'),
                array('/assets/app/business.webp?v=3', 'Daftar order bisnis di ByDerr', 'Kelola order bisnis', 'Order chat &amp; marketplace dalam satu daftar, filter status, dan aksi cepat Rute/Chat.'),
                array('/assets/app/report.webp?v=3', 'Laporan bisnis ByDerr', 'Laporan bisnis padat', 'Saldo, ringkasan, grafik pendapatan, laba, status order, jam sibuk, produk terlaris, PDF/CSV.'),
                array('/assets/app/post.webp?v=3', 'Post sekitar radius 2 km di ByDerr', 'Post sekitar 2 km', 'Post dari akun pribadi/bisnis muncul ke pengguna sekitar; lengkap dengan Stories, video post, Reels + filter, komentar, follow, dan simpan post.'),
                array('/assets/app/live.webp?v=4', 'Tampilan siaran langsung ByDerr', 'Siaran langsung (Live)', 'Layar host saat live: status koneksi, jumlah penonton, durasi, moderasi komentar, ganti kamera/mic, komentar real-time, produk disematkan, flash sale, voucher, tamu, dan moderasi.'),
            ) as $shot): ?>
                <article class="soft-card rounded-2xl border border-white/10 p-2.5 transition hover:border-emerald-400/25">
                    <div class="overflow-hidden rounded-[1.2rem] border-2 border-slate-800 bg-slate-950">
                        <img src="<?php echo $shot[0]; ?>" alt="<?php echo $shot[1]; ?>" class="w-full object-cover object-top" style="aspect-ratio:9/18" loading="lazy" width="720" height="1640">
                    </div>
                    <div class="mt-2.5 px-1 pb-1">
                        <h3 class="text-sm font-bold text-white"><?php echo $shot[2]; ?></h3>
                        <p class="mt-1 text-xs leading-5 text-slate-400"><?php echo $shot[3]; ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section id="fitur" class="border-y border-white/10 bg-white/[.02] py-10 sm:py-14">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="max-w-2xl">
                <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-300">Fitur utama</p>
                <h2 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">Semua yang dibutuhkan usaha &amp; warga sekitar.</h2>
                <p class="mt-2 text-sm leading-6 text-slate-400">Dari chat &amp; panggilan, peta, kasir gratis, sampai laporan pajak dan live shopping — semuanya dalam satu aplikasi.</p>
            </div>
            <div class="mt-6 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                <?php
                $features = array(
                    array(
                        'title' => 'Chat, panggilan &amp; share lokasi — pengganti WhatsApp',
                        'span' => 'lg:col-span-2',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 5h16v10H9l-5 4V5Z"/><path stroke-linecap="round" d="M8 9h8M8 12h5"/>',
                        'bullets' => array(
                            'Chat pribadi, grup &amp; akun bisnis: teks, foto, video, file, voice note, lokasi, kontak, stiker, GIF, poll, balas, reaksi, pin, edit, hapus, arsip, cari pesan.',
                            'Panggilan suara &amp; video 1:1 dan grup, berbagi layar, PiP, jadwalkan panggilan + pengingat, rekam panggilan, dan log panggilan.',
                            'Share lokasi grup real-time dengan hitungan waktu, peta anggota, dan rincian lokasi.',
                            'Chat Rahasia E2EE penuh (teks, gambar, file, voice note) dengan kunci pemulihan multi-perangkat, pemulihan kunci otomatis, peringatan keamanan, pesan terjadwal, terjemahan, dan antrean offline.',
                        ),
                    ),
                    array(
                        'title' => 'Peta, rute &amp; sekitar',
                        'span' => '',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-6 7-12a7 7 0 1 0-14 0c0 6 7 12 7 12Z"/><circle cx="12" cy="9" r="2.5"/>',
                        'text' => 'Semua usaha terdaftar muncul di peta. Cari usaha/alamat, lihat area, favorit, hitung rute + ETA, hindari tol, tambah mampir/waypoint, cek lalu lintas, peta offline &amp; navigasi suara.',
                    ),
                    array(
                        'title' => 'Kasir gratis &amp; laporan bisnis',
                        'span' => '',
                        'icon' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path stroke-linecap="round" d="M8 7h8M8 11h8M8 15h4"/>',
                        'text' => 'POS offline: keranjang, split bill, tahan order, void, laporan shift, cetak struk thermal Bluetooth. Laporan penjualan, komisi, pengeluaran, pajak, laba bersih, analitik, ekspor PDF/CSV, dan faktur pajak + NPWP.',
                    ),
                    array(
                        'title' => 'Menu bisnis lengkap',
                        'span' => 'lg:col-span-2',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16v13H4zM7 7V5a5 5 0 0 1 10 0v2"/>',
                        'bullets' => array(
                            'Katalog barang/jasa: harga, diskon, stok, SKU, kategori, varian, jadwal buka, foto, dan durasi layanan.',
                            'Multi-outlet: harga &amp; stok per outlet, transfer stok, stok opname, mutasi stok.',
                            'Staf &amp; operasional: peran pemilik/manajer/kasir/kurir, izin akses granular, komisi, absensi &amp; shift, log aktivitas.',
                            'Booking/janji temu, loyalitas (poin, tier, cashback), promo, voucher, kode promo, dan channel pengumuman bisnis.',
                            'Self-order QR meja + KDS dapur, supplier, purchase order, resep/BOM + HPP per menu, payroll &amp; absensi geofence, webhook bisnis + API key partner, auto-reply chat, affiliate, dan forecast stok.',
                            'Event &amp; tiket komunitas lokal: buat event, tiket berbayar online via VA/QRIS/e-wallet, kode tiket unik, kelola pendaftar, dan check-in tiket via kode.',
                        ),
                    ),
                    array(
                        'title' => 'Order, kurir &amp; pengantaran',
                        'span' => '',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 7h12v9H3zM15 10h4l2 3v3h-6z"/><circle cx="7" cy="18" r="2"/><circle cx="18" cy="18" r="2"/>',
                        'text' => 'Order dari chat, peta, atau katalog; nego harga; ambil di tempat, diantar, atau kirim internal; estimasi ongkir; cari kurir otomatis ke driver terdekat; rencana rute multi-order; bukti pengantaran OTP/foto/tanda tangan; komplain/refund; rating &amp; ulasan produk.',
                    ),
                    array(
                        'title' => 'Sosial, live shopping &amp; referral',
                        'span' => '',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16v12H4zM8 10l3 2-3 2v-4Z"/>',
                        'text' => 'Post radius 2 km, Stories 24 jam + sorotan, video post, Reels + filter, komentar, follow, simpan post, pencarian global, referral/undang teman, live shopping (komentar real-time, produk disematkan, flash sale, voucher, tamu, moderasi).',
                    ),
                    array(
                        'title' => 'Verifikasi, privasi &amp; keamanan',
                        'span' => 'lg:col-span-2',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 3l8 3v5c0 5-3.5 8-8 10-4.5-2-8-5-8-10V6l8-3Z"/><path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4"/>',
                        'bullets' => array(
                            'Badge hijau untuk identitas &amp; bisnis terverifikasi; STNK, foto kendaraan, dan selfie untuk driver/kurir.',
                            'Isi pesan di database dan cache lokal dienkripsi AES-256-GCM; Chat Rahasia E2EE untuk teks, gambar, dan file.',
                            'Token refresh berputar; pemakaian ulang token lama mencabut semua sesi.',
                            'Jarak &amp; durasi order dihitung server; GPS palsu diblokir 24 jam; dokumen diaudit dan dihapus otomatis.',
                            '2FA aplikasi + backup code, OTP keamanan akun payout, pusat keselamatan (SOS, kontak darurat, bagikan perjalanan), moderasi konten otomatis, dan tiket dukungan dalam aplikasi.',
                        ),
                    ),
                    array(
                        'title' => 'Multi-platform &amp; 16 bahasa',
                        'span' => '',
                        'icon' => '<rect x="3" y="5" width="18" height="12" rx="2"/><path stroke-linecap="round" d="M8 21h8M12 17v4"/>',
                        'text' => 'Tersedia via web di byderr.com dan aplikasi Android; pengembangan iOS, macOS, Windows, dan Linux terus berjalan. Mendukung 16 bahasa, mode terang/gelap, tampilan HP &amp; tablet, serta event &amp; tiket lokal di sekitar pengguna.',
                    ),
                );
                foreach ($features as $f): ?>
                    <article class="rounded-2xl border border-white/10 bg-[#071a16] p-5 transition hover:border-emerald-400/30 <?php echo $f['span']; ?>">
                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-400/10 text-emerald-300" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5"><?php echo $f['icon']; ?></svg>
                            </span>
                            <h3 class="text-base font-bold text-white"><?php echo $f['title']; ?></h3>
                        </div>
                        <?php if (!empty($f['bullets'])): ?>
                            <ul class="mt-3 grid gap-2 text-sm leading-6 text-slate-300 sm:grid-cols-2">
                                <?php foreach ($f['bullets'] as $b): ?><li><?php echo $b; ?></li><?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p class="mt-3 text-sm leading-6 text-slate-400"><?php echo $f['text']; ?></p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section id="umkm" class="mx-auto max-w-6xl scroll-mt-20 px-4 py-10 sm:px-6 sm:py-14">
        <div class="grid gap-8 lg:grid-cols-[1fr_.9fr] lg:items-center">
            <div>
                <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-300">Untuk UMKM &amp; pengusaha kecil</p>
                <h2 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">Aplikasi warung &amp; UMKM: jualan dari mana saja, ditemukan orang di sekitar.</h2>
                <p class="mt-3 text-sm leading-7 text-slate-300">Warung, pedagang keliling, katering rumahan, jasa servis, hingga toko kecil — pakai ByDerr sebagai aplikasi usaha dan kasir gratis untuk menjangkau pembeli yang benar-benar berada di dekat Anda.</p>
                <ul class="mt-5 grid gap-2.5 text-sm text-slate-300 sm:grid-cols-2">
                    <?php foreach (array(
                        array('Tampil di peta', 'Calon pembeli melihat usaha, jenis, dan jaraknya.'),
                        array('Kasir gratis &amp; struk', 'POS offline, split bill, struk thermal Bluetooth.'),
                        array('Multi-outlet &amp; staf', 'Harga/stok per outlet, transfer stok, opname, izin staf.'),
                        array('Laporan &amp; faktur pajak', 'Pendapatan, laba, pajak, ekspor PDF/CSV, NPWP.'),
                        array('Booking, promo &amp; loyalitas', 'Janji temu, voucher, poin, tier, cashback.'),
                        array('Radius 2 km &amp; live', 'Posting sekitar, live shopping, flash sale, referral.'),
                    ) as $benefit): ?>
                        <li class="flex gap-2"><span class="mt-0.5 font-bold text-emerald-300">✓</span><span><strong class="text-white"><?php echo $benefit[0]; ?>.</strong> <?php echo $benefit[1]; ?></span></li>
                    <?php endforeach; ?>
                </ul>
                <a href="/api/v1/app/download" class="mt-6 inline-flex items-center justify-center rounded-full bg-emerald-500 px-5 py-2.5 text-sm font-bold text-emerald-950 transition hover:bg-emerald-400">Mulai jualan gratis</a>
            </div>
            <div class="relative">
                <div class="absolute -inset-4 -z-10 rounded-[2rem] bg-emerald-400/10 blur-2xl" aria-hidden="true"></div>
                <div class="overflow-hidden rounded-2xl border border-white/10 bg-[#071a16] p-2.5">
                    <img src="/assets/app/report.webp?v=3" alt="Laporan bisnis ByDerr" class="w-full rounded-xl object-cover object-top" style="aspect-ratio:9/12" loading="lazy" width="720" height="1640">
                    <div class="mt-2.5 flex items-center justify-between rounded-xl bg-white/[.04] px-3 py-2.5">
                        <div><p class="text-sm font-bold text-white">Laporan order bisnis</p><p class="text-xs text-slate-400">Saldo, ringkasan, grafik pendapatan &amp; ekspor PDF/CSV</p></div>
                        <span class="rounded-full bg-emerald-400/15 px-2.5 py-1 text-xs font-bold text-emerald-300">PDF</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="keamanan" class="border-y border-white/10 bg-white/[.02] py-10 sm:py-14">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="grid gap-6 lg:grid-cols-[.9fr_1.1fr] lg:items-center">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-300">Kepercayaan &amp; keamanan</p>
                    <h2 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">Order aman, identitas jelas.</h2>
                    <p class="mt-3 text-sm leading-7 text-slate-300">Kami tidak hanya menampilkan badge. Setiap order dihitung servernya, setiap dokumen diaudit, dan penyalahgunaan lokasi atau tujuan dapat ditindak.</p>
                    <a href="/terms" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-emerald-300 underline decoration-emerald-400/40 underline-offset-4 hover:text-emerald-200">Baca Syarat &amp; Ketentuan</a>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <?php foreach (array(
                        array('Jarak dihitung server', 'Rute dan durasi dihitung backend, bukan dari aplikasi. Jarak yang menyimpang ditandai.'),
                        array('Anti GPS palsu', 'Mock location atau lompatan tidak wajar → driver diblokir menerima order 24 jam.'),
                        array('Dokumen diaudit', 'Setiap pembukaan STNK/KTP oleh admin tercatat. Dokumen dihapus otomatis 90/30/180 hari.'),
                        array('Laporkan tujuan', 'Driver dapat menolak tujuan yang tidak sesuai; laporan tercatat untuk peninjauan.'),
                        array('Penyimpanan terenkripsi', 'Isi pesan di database dan cache lokal di HP dienkripsi AES-256-GCM.'),
                        array('Sesi aman', 'Token refresh berputar tiap kali; pemakaian ulang token lama mencabut semua sesi.'),
                    ) as $item): ?>
                        <div class="rounded-2xl border border-white/10 bg-[#071a16] p-4">
                            <h3 class="text-sm font-bold text-white"><?php echo $item[0]; ?></h3>
                            <p class="mt-1.5 text-xs leading-5 text-slate-400"><?php echo $item[1]; ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-12" aria-label="Cara mulai">
        <div class="grid gap-3 sm:grid-cols-3">
            <?php foreach (array(
                array('01', 'Unduh &amp; daftar', 'Buat akun dengan email, lalu lengkapi profil.'),
                array('02', 'Verifikasi (opsional)', 'Identitas untuk badge pribadi; STNK &amp; kendaraan untuk akun bisnis driver.'),
                array('03', 'Terhubung', 'Chat, panggil, dan temukan bisnis di sekitar.'),
            ) as $step): ?>
                <div class="flex gap-3 rounded-2xl border border-white/10 bg-[#071a16] p-4">
                    <span class="text-xs font-bold text-emerald-300"><?php echo $step[0]; ?></span>
                    <div>
                        <h3 class="text-sm font-bold text-white"><?php echo $step[1]; ?></h3>
                        <p class="mt-1 text-xs leading-5 text-slate-400"><?php echo $step[2]; ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section id="faq" class="border-y border-white/10 bg-white/[.02] py-10 sm:py-14" aria-labelledby="faq-heading">
        <div class="mx-auto max-w-4xl px-4 sm:px-6">
            <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-300">Pertanyaan umum</p>
            <h2 id="faq-heading" class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">FAQ ByDerr</h2>
            <div class="mt-6 grid gap-2.5">
                <?php foreach ($faqs as $faq): ?>
                    <details class="group rounded-2xl border border-white/10 bg-[#071a16] px-4 py-3 transition open:border-emerald-400/30">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 text-sm font-bold text-white">
                            <span><?php echo $faq[0]; ?></span>
                            <span class="shrink-0 text-emerald-300 transition group-open:rotate-45" aria-hidden="true">+</span>
                        </summary>
                        <p class="mt-2.5 text-xs leading-6 text-slate-400"><?php echo $faq[1]; ?></p>
                    </details>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-6 sm:px-6" aria-label="Iklan">
        <div class="rounded-2xl border border-white/10 bg-white/[.02] p-3 sm:p-4">
            <p class="mb-2 text-[10px] font-semibold uppercase tracking-[.16em] text-slate-500">Iklan</p>
            <!-- Landing Banner -->
            <ins class="adsbygoogle"
                 style="display:block"
                 data-ad-client="ca-pub-5680796902898091"
                 data-ad-slot="9355430939"
                 data-ad-format="auto"
                 data-full-width-responsive="true"></ins>
            <script>
                 (adsbygoogle = window.adsbygoogle || []).push({});
            </script>
        </div>
    </section>

    <section id="unduh" class="scroll-mt-20 px-4 py-10 sm:px-6 sm:py-14">
        <div class="mx-auto flex max-w-6xl flex-col items-start gap-5 rounded-2xl border border-emerald-400/25 bg-gradient-to-br from-emerald-500/15 via-[#071a16] to-[#04110e] p-6 sm:flex-row sm:items-center sm:justify-between sm:p-8">
            <div class="flex items-center gap-4">
                <img src="/assets/brand_app_icon.png?v=2" alt="" class="h-12 w-12 rounded-2xl">
                <div>
                    <h2 class="text-xl font-bold text-white sm:text-2xl">Siap mengenal sekitar Anda?</h2>
                    <p class="mt-1 text-sm text-slate-300">Unduh ByDerr untuk Android<?php if ($app_version !== ''): ?> · v<?php echo html_escape($app_version); ?><?php endif; ?><?php if ($app_size_label !== ''): ?> · <?php echo html_escape($app_size_label); ?><?php endif; ?>.</p>
                </div>
            </div>
            <div class="flex shrink-0 flex-wrap gap-2.5">
                <a href="https://app.byderr.com" target="_blank" rel="noopener" class="rounded-full border border-white/20 px-6 py-3 text-sm font-semibold text-slate-100 transition hover:border-emerald-300/60 hover:bg-white/5">Buka Web App</a>
                <a href="/linux" class="rounded-full border border-white/20 px-6 py-3 text-sm font-semibold text-slate-100 transition hover:border-emerald-300/60 hover:bg-white/5">Linux</a>
                <a href="/api/v1/app/download" class="rounded-full bg-emerald-500 px-6 py-3 text-sm font-bold text-emerald-950 transition hover:bg-emerald-400">Unduh APK</a>
            </div>
        </div>
    </section>
</main>

<footer class="border-t border-white/10">
    <div class="mx-auto grid max-w-6xl gap-6 px-4 py-7 text-sm text-slate-400 sm:px-6 md:grid-cols-[1.2fr_1fr]">
        <div>
            <div class="flex items-center gap-2"><img src="/assets/brand_app_icon.png?v=2" alt="" class="h-7 w-7 rounded-lg"><span class="brand-wordmark font-semibold text-white">ByDerr</span></div>
            <p class="mt-2 max-w-sm text-xs leading-5 text-slate-500">Aplikasi chat &amp; panggilan, peta usaha, kasir gratis, dan kelola bisnis UMKM untuk warga sekitar. Produk PT. Dreamcaster Technology.</p>
        </div>
        <nav aria-label="Footer" class="md:justify-self-end">
            <ul class="flex flex-wrap gap-x-5 gap-y-2 text-xs">
                <li><a class="transition hover:text-white" href="/">Beranda</a></li>
                <li><a class="transition hover:text-white" href="https://app.byderr.com" target="_blank" rel="noopener">Web App</a></li>
                <li><a class="transition hover:text-white" href="#aplikasi">Aplikasi</a></li>
                <li><a class="transition hover:text-white" href="/features">Fitur</a></li>
                <li><a class="transition hover:text-white" href="/about">Tentang</a></li>
                <li><a class="transition hover:text-white" href="#umkm">UMKM</a></li>
                <li><a class="transition hover:text-white" href="#faq">FAQ</a></li>
                <li><a class="transition hover:text-white" href="/privacy">Kebijakan privasi</a></li>
            <li><a class="transition hover:text-white" href="/safety">Keselamatan</a></li>
                <li><a class="transition hover:text-white" href="/cookies">Kebijakan cookie</a></li>
            <li><a class="transition hover:text-white" href="/linux">Linux</a></li>
                <li><a class="transition hover:text-white" href="/terms">Syarat &amp; Ketentuan</a></li>
                <li><a class="transition hover:text-white" href="/refund">Pengembalian dana</a></li>
                <li><a class="transition hover:text-white" href="/product-policy">Kebijakan produk</a></li>
                <li><a class="transition hover:text-white" href="/contact">Kontak</a></li>
            </ul>
        </nav>
        <div class="text-xs text-slate-500 md:col-span-2 md:flex md:items-center md:justify-between">
            <p>© <?php echo date('Y'); ?> <strong class="font-semibold text-slate-300">PT. Dreamcaster Technology</strong>. Seluruh hak cipta dilindungi.</p>
            <p class="mt-1 md:mt-0">ByDerr adalah produk PT. Dreamcaster Technology.</p>
        </div>
    </div>
</footer>
<script>
    (function () {
        var toggle = document.getElementById('menu-toggle');
        var navigation = document.getElementById('primary-navigation');
        if (!toggle || !navigation) return;
        toggle.addEventListener('click', function () {
            var expanded = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', String(!expanded));
            navigation.classList.toggle('hidden', expanded);
        });
        navigation.addEventListener('click', function (event) {
            if (event.target && event.target.tagName === 'A' && window.innerWidth < 768) {
                toggle.setAttribute('aria-expanded', 'false');
                navigation.classList.add('hidden');
            }
        });
    }());
</script>
</body>
</html>
