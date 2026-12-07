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
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#04110e">
    <title>ByDerr — Kenali sekitar Anda, percaya orang di sekitar Anda</title>
    <meta name="description" content="ByDerr menghubungkan warga sekitar: chat, panggilan, peta, order aman dengan jarak dihitung server, serta verifikasi identitas dan bisnis untuk kepercayaan.">
    <meta property="og:title" content="ByDerr — Aplikasi sekitar Anda">
    <meta property="og:description" content="Chat, panggilan, peta, order aman, dan verifikasi identitas serta bisnis.">
    <meta property="og:type" content="website">
    <link rel="canonical" href="<?php echo html_escape(rtrim((string) config_item('base_url'), '/')); ?>/">
    <meta name="robots" content="index,follow">
    <?php $google_verification = trim((string) getenv('GOOGLE_SITE_VERIFICATION')); if ($google_verification !== ''): ?>
    <meta name="google-site-verification" content="<?php echo html_escape($google_verification); ?>">
    <?php endif; ?>
    <link rel="icon" type="image/png" href="/assets/brand_app_icon.png?v=2">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="ByDerr">
    <meta property="og:url" content="<?php echo html_escape(rtrim((string) config_item('base_url'), '/')); ?>/">
    <meta property="og:image" content="<?php echo html_escape(rtrim((string) config_item('base_url'), '/')); ?>/assets/brand_app_icon.png?v=2">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="ByDerr — Aplikasi sekitar Anda">
    <meta name="twitter:description" content="Chat, panggilan, peta, order aman, dan verifikasi identitas serta bisnis.">
    <meta name="twitter:image" content="<?php echo html_escape(rtrim((string) config_item('base_url'), '/')); ?>/assets/brand_app_icon.png?v=2">
    <script type="application/ld+json"><?php echo json_encode(array(
        '@context' => 'https://schema.org',
        '@type' => 'MobileApplication',
        'name' => 'ByDerr',
        'operatingSystem' => 'Android, iOS',
        'applicationCategory' => 'SocialNetworkingApplication',
        'description' => 'ByDerr menghubungkan warga sekitar lewat chat, panggilan, peta, dan order aman dengan jarak yang dihitung server.',
        'url' => rtrim((string) config_item('base_url'), '/') . '/',
        'image' => rtrim((string) config_item('base_url'), '/') . '/assets/brand_app_icon.png?v=2',
        'offers' => array('@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'IDR'),
        'downloadUrl' => rtrim((string) config_item('base_url'), '/') . '/api/v1/app/download',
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
                linear-gradient(rgba(148, 163, 184, .06) 1px, transparent 1px),
                linear-gradient(90deg, rgba(148, 163, 184, .06) 1px, transparent 1px);
            background-size: 56px 56px;
            mask-image: radial-gradient(ellipse at 50% 0%, #000 30%, transparent 78%);
        }
        .glow { box-shadow: 0 24px 80px -24px rgba(16, 185, 129, .55); }
        .phone-shell { box-shadow: 0 40px 90px -30px rgba(0, 0, 0, .9), 0 0 0 1px rgba(255,255,255,.06) inset; }
        .soft-card { background: linear-gradient(180deg, rgba(255,255,255,.055), rgba(255,255,255,.025)); }
        @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } *, *::before, *::after { animation-duration: .01ms !important; transition-duration: .01ms !important; } }
    </style>
</head>
<body class="min-h-screen text-slate-100 antialiased">
<header class="sticky top-0 z-50 border-b border-white/10 bg-[#04110e]/85 backdrop-blur-xl">
    <div class="mx-auto flex max-w-6xl items-center justify-between px-5 py-3 sm:px-8">
        <a href="/" class="flex items-center gap-3 rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400" aria-label="ByDerr home">
            <img src="/assets/brand_app_icon.png?v=2" alt="" class="h-10 w-10 rounded-xl object-contain">
            <span class="brand-wordmark text-lg tracking-tight text-white">ByDerr</span>
        </a>
        <button id="menu-toggle" type="button" class="inline-flex items-center justify-center rounded-lg border border-white/15 p-2 text-slate-200 hover:bg-white/10 md:hidden" aria-label="Buka navigasi" aria-controls="primary-navigation" aria-expanded="false">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" /></svg>
        </button>
        <nav id="primary-navigation" aria-label="Navigasi utama" class="absolute left-0 right-0 top-full hidden border-b border-white/10 bg-[#04110e] px-5 py-4 md:static md:block md:border-0 md:bg-transparent md:p-0">
            <ul class="flex flex-col gap-1 text-sm md:flex-row md:items-center md:gap-1">
                <li><a class="block rounded-lg px-3 py-2 font-medium text-emerald-300" href="/">Beranda</a></li>
                <li><a class="block rounded-lg px-3 py-2 font-medium text-slate-300 transition hover:bg-white/5 hover:text-white" href="#aplikasi">Aplikasi</a></li>
                <li><a class="block rounded-lg px-3 py-2 font-medium text-slate-300 transition hover:bg-white/5 hover:text-white" href="/features">Fitur</a></li>
                <li><a class="block rounded-lg px-3 py-2 font-medium text-slate-300 transition hover:bg-white/5 hover:text-white" href="#umkm">Untuk UMKM</a></li>
                <li><a class="block rounded-lg px-3 py-2 font-medium text-slate-300 transition hover:bg-white/5 hover:text-white" href="#keamanan">Keamanan</a></li>
                <li><a class="block rounded-lg px-3 py-2 font-medium text-slate-300 transition hover:bg-white/5 hover:text-white" href="/contact">Kontak</a></li>
            </ul>
        </nav>
    </div>
</header>

<main>
    <section class="relative isolate overflow-hidden">
        <div class="hero-grid absolute inset-0 -z-10" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -left-32 top-10 -z-10 h-[26rem] w-[26rem] rounded-full bg-emerald-500/20 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -right-24 top-40 -z-10 h-[22rem] w-[22rem] rounded-full bg-sky-500/10 blur-3xl" aria-hidden="true"></div>

        <div class="mx-auto grid max-w-6xl items-center gap-14 px-5 pb-16 pt-14 sm:px-8 sm:pb-24 sm:pt-20 lg:grid-cols-[1.05fr_.95fr] lg:gap-10 lg:pb-28">
            <div class="max-w-xl">
                <span class="inline-flex items-center gap-2 rounded-full border border-emerald-400/25 bg-emerald-400/10 px-3.5 py-1.5 text-[11px] font-bold uppercase tracking-[.16em] text-emerald-200">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span> Aplikasi warga sekitar
                </span>
                <h1 class="mt-6 text-4xl font-bold leading-[1.08] tracking-tight text-white sm:text-5xl lg:text-[3.4rem]">Kenali sekitar Anda.<br><span class="bg-gradient-to-r from-emerald-300 via-teal-200 to-sky-300 bg-clip-text text-transparent">Percaya orang di sekitar Anda.</span></h1>
                <p class="mt-6 text-base leading-7 text-slate-300 sm:text-lg">Chat, panggilan suara &amp; video, peta, dan order dalam satu aplikasi. <strong class="font-semibold text-white">Identitas dan bisnis terverifikasi</strong>, jarak order dihitung server, dan lokasi palsu diblokir. UMKM bisa berjualan dari mana saja — tampil di peta dan menjangkau pembeli di sekitar.</p>
                <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                    <a href="/api/v1/app/download" class="inline-flex items-center justify-center gap-2 rounded-full bg-emerald-500 px-6 py-3.5 text-sm font-bold text-emerald-950 glow transition hover:-translate-y-0.5 hover:bg-emerald-400">
                        Unduh aplikasi
                        <?php if ($app_version !== ''): ?><span class="rounded-full bg-emerald-900/20 px-2 py-0.5 text-[11px] font-bold">v<?php echo html_escape($app_version); ?></span><?php endif; ?>
                    </a>
                    <a href="#aplikasi" class="inline-flex items-center justify-center rounded-full border border-white/15 px-6 py-3.5 text-sm font-semibold text-slate-200 transition hover:border-white/30 hover:bg-white/5">Lihat tampilan</a>
                </div>
                <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-2 text-xs text-slate-400">
                    <span class="inline-flex items-center gap-1.5"><span class="text-emerald-300">✓</span> Gratis untuk pengguna &amp; UMKM</span>
                    <span class="inline-flex items-center gap-1.5"><span class="text-emerald-300">✓</span> Order aman &amp; terverifikasi</span>
                    <span class="inline-flex items-center gap-1.5"><span class="text-emerald-300">✓</span> Android</span>
                    <span class="inline-flex items-center gap-1.5"><span class="text-emerald-300">✓</span> 16 bahasa</span>
                </div>
            </div>

            <div class="relative mx-auto w-full max-w-[340px]">
                <div class="absolute inset-6 -z-10 rounded-[3rem] bg-emerald-400/25 blur-3xl" aria-hidden="true"></div>
                <div class="relative mx-auto w-[286px] overflow-hidden rounded-[2.5rem] border-[9px] border-slate-800 bg-slate-950 phone-shell">
                    <img src="/assets/app/map.png?v=6" alt="Tampilan peta ByDerr" class="w-full object-cover object-top" style="height:600px">
                </div>
                <div class="absolute -left-4 top-16 hidden rounded-2xl border border-emerald-400/25 bg-[#071a16]/95 px-3 py-2 text-xs shadow-xl backdrop-blur sm:block">
                    <p class="font-semibold text-white">Badge hijau</p>
                    <p class="text-[10px] text-emerald-300">Identitas &amp; bisnis</p>
                </div>
                <div class="absolute -right-3 bottom-20 hidden rounded-2xl border border-white/10 bg-[#071a16]/95 px-3 py-2 text-xs shadow-xl backdrop-blur sm:block">
                    <p class="font-semibold text-white">2 km</p>
                    <p class="text-[10px] text-slate-400">Jangkauan sekitar</p>
                </div>
            </div>
        </div>
    </section>

    <section class="border-y border-white/10 bg-white/[.03]" aria-label="Ringkasan">
        <div class="mx-auto grid max-w-6xl gap-4 px-5 py-6 sm:grid-cols-2 sm:px-8 lg:grid-cols-4">
            <?php foreach (array(
                array('Identitas & bisnis terverifikasi', 'Badge hijau untuk akun yang lolos verifikasi.'),
                array('Order aman', 'Jarak dihitung server; GPS palsu diblokir.'),
                array('Peta & rute', 'Temukan bisnis aktif dan navigasi suara.'),
                array('Chat + panggilan', 'Pesan, suara, dan video.'),
            ) as $stat): ?>
                <div class="flex items-start gap-3 rounded-xl px-2 py-2">
                    <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-400"></span>
                    <div><p class="text-sm font-bold text-white"><?php echo $stat[0]; ?></p><p class="mt-0.5 text-xs leading-5 text-slate-400"><?php echo $stat[1]; ?></p></div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section id="aplikasi" class="mx-auto max-w-6xl scroll-mt-24 px-5 py-16 sm:px-8 sm:py-20">
        <div class="max-w-2xl">
            <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-300">Tampilan aplikasi</p>
            <h2 class="mt-3 text-3xl font-bold tracking-tight text-white sm:text-4xl">Sekilas di dalam ByDerr.</h2>
            <p class="mt-3 text-sm leading-6 text-slate-400 sm:text-base">Peta dengan pencarian usaha &amp; alamat, pilih titik tujuan presisi, simpan favorit, posting jualan radius 2 km, promo, rating, order chat dengan negosiasi harga, serta verifikasi identitas dan verifikasi bisnis untuk driver/kurir.</p>
        </div>
        <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            <article class="soft-card rounded-3xl border border-white/10 p-4 transition hover:border-emerald-400/25">
                <div class="overflow-hidden rounded-[1.6rem] border-4 border-slate-800 bg-slate-950">
                    <img src="/assets/app/map.png?v=6" alt="Peta UMKM di ByDerr" class="w-full object-cover object-top" style="aspect-ratio:9/18">
                </div>
                <div class="mt-4 flex items-center justify-between gap-2">
                    <h3 class="text-sm font-bold text-white">Temukan usaha di peta</h3>
                    <span class="rounded-full bg-emerald-400/10 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-emerald-300">Asli</span>
                </div>
                <p class="mt-1 text-xs leading-5 text-slate-400">Cari alamat, pilih titik tujuan, simpan favorit, lalu buka rute.</p>
            </article>
            <article class="soft-card rounded-3xl border border-white/10 p-4 transition hover:border-emerald-400/25">
                <div class="overflow-hidden rounded-[1.6rem] border-4 border-slate-800 bg-slate-950">
                    <img src="/assets/app/business.png?v=2" alt="Daftar order bisnis di ByDerr" class="w-full object-cover object-top" style="aspect-ratio:9/18">
                </div>
                <div class="mt-4 flex items-center justify-between gap-2">
                    <h3 class="text-sm font-bold text-white">Kelola order bisnis</h3>
                    <span class="rounded-full bg-emerald-400/10 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-emerald-300">Asli</span>
                </div>
                <p class="mt-1 text-xs leading-5 text-slate-400">Order chat &amp; marketplace dalam satu daftar, filter status, dan badge order aktif.</p>
            </article>
            <article class="soft-card rounded-3xl border border-white/10 p-4 transition hover:border-emerald-400/25">
                <div class="overflow-hidden rounded-[1.6rem] border-4 border-slate-800 bg-slate-950">
                    <img src="/assets/app/business_verification.png?v=1" alt="Verifikasi bisnis driver di ByDerr" class="w-full object-cover object-top" style="aspect-ratio:9/18">
                </div>
                <div class="mt-4 flex items-center justify-between gap-2">
                    <h3 class="text-sm font-bold text-white">Verifikasi bisnis driver</h3>
                    <span class="rounded-full bg-emerald-400/10 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-emerald-300">Baru</span>
                </div>
                <p class="mt-1 text-xs leading-5 text-slate-400">STNK, foto kendaraan dengan plat, dan selfie — dengan persetujuan dokumen.</p>
            </article>
            <article class="soft-card rounded-3xl border border-white/10 p-4 transition hover:border-emerald-400/25">
                <div class="overflow-hidden rounded-[1.6rem] border-4 border-slate-800 bg-slate-950">
                    <img src="/assets/app/verification.png?v=3" alt="Layar verifikasi identitas ByDerr" class="w-full object-cover object-top" style="aspect-ratio:9/18">
                </div>
                <div class="mt-4 flex items-center justify-between gap-2">
                    <h3 class="text-sm font-bold text-white">Identitas terverifikasi</h3>
                    <span class="rounded-full bg-emerald-400/10 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-emerald-300">Asli</span>
                </div>
                <p class="mt-1 text-xs leading-5 text-slate-400">Verifikasi dokumen resmi; akun bisnis diverifikasi terpisah.</p>
            </article>
        </div>
    </section>

    <section id="fitur" class="border-y border-white/10 bg-white/[.02] py-16 sm:py-20">
        <div class="mx-auto max-w-6xl px-5 sm:px-8">
            <div class="max-w-2xl">
                <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-300">Fitur utama</p>
                <h2 class="mt-3 text-3xl font-bold tracking-tight text-white sm:text-4xl">Semua yang dibutuhkan untuk tetap terhubung.</h2>
            </div>
            <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <?php foreach (array(
                    array('<path stroke-linecap="round" stroke-linejoin="round" d="M4 5h16v10H9l-5 4V5Z"/><path stroke-linecap="round" d="M8 9h8M8 12h5"/>', 'Chat & panggilan', 'Pesan teks, foto, file, panggilan suara, dan video.'),
                    array('<path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-6 7-12a7 7 0 1 0-14 0c0 6 7 12 7 12Z"/><circle cx="12" cy="9" r="2.5"/>', 'Peta & rute', 'Lihat bisnis aktif di sekitar beserta jarak dan rutenya.'),
                    array('<rect x="4" y="5" width="16" height="14" rx="2"/><path stroke-linecap="round" d="M8 10h8M8 14h5"/>', 'Post sekitar 2 km', 'Bagikan momen dan temukan postingan dari sekitar Anda.'),
                    array('<path stroke-linecap="round" stroke-linejoin="round" d="M4 9h16l-1-4H5L4 9Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 9v11h14V9M10 20v-5h4v5"/>', 'Akun bisnis', 'Warung, restoran, driver, kurir, dan jasa tampil di peta.'),
                    array('<path stroke-linecap="round" stroke-linejoin="round" d="M12 3l8 3v5c0 5-3.5 8-8 10-4.5-2-8-5-8-10V6l8-3Z"/><path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4"/>', 'Verifikasi identitas', 'Satu NIK untuk satu orang, badge hijau untuk kepercayaan.'),
                    array('<rect x="5" y="10" width="14" height="10" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" d="M8 10V7a4 4 0 0 1 8 0v3"/>', 'Privasi terkendali', 'Kontrol lokasi, consent, dan data identitas Anda.'),
                    array('<path stroke-linecap="round" stroke-linejoin="round" d="m12 3 2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.4l-5.2 2.7 1-5.8-4.3-4.1 5.9-.9L12 3Z"/>', 'Rating & ulasan', 'Pembeli melihat bintang dan ulasan sebelum datang ke usaha.'),
                    array('<path stroke-linecap="round" stroke-linejoin="round" d="M4 5h16v11H9l-5 4V5Z"/><path stroke-linecap="round" d="M8 9h8M8 12h5"/>', 'Promo & galeri', 'Posting promo dengan badge khusus dan galeri foto usaha.'),
                    array('<path stroke-linecap="round" stroke-linejoin="round" d="M6 4h12v16l-6-4-6 4V4Z"/>', 'Simpan & bagikan', 'Simpan post favorit dan bagikan ke teman atau keluarga.'),
                    array('<path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16v10H8l-4 3V6Z"/><path stroke-linecap="round" d="M8 10h8M8 13h5"/>', 'Verifikasi bisnis', 'Driver/kurir unggah STNK, foto kendaraan berplat, dan selfie.'),
                    array('<path stroke-linecap="round" stroke-linejoin="round" d="M12 3v18M5 8h14M7 16h10"/><circle cx="12" cy="12" r="9"/>', 'Order aman', 'Jarak dihitung server, selisih jarak ditandai, tujuan bisa dilaporkan.'),
                    array('<path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-6 7-12a7 7 0 1 0-14 0c0 6 7 12 7 12Z"/><path stroke-linecap="round" d="m9 9 2 2 4-4"/>', 'Anti GPS palsu', 'Lokasi mock terdeteksi; driver diblokir 24 jam dari order.'),
                    array('<rect x="3" y="4" width="8" height="8" rx="1"/><rect x="13" y="4" width="8" height="8" rx="1"/><rect x="3" y="14" width="8" height="6" rx="1"/><rect x="13" y="14" width="8" height="6" rx="1"/>', 'Area & gedung', 'Usaha dalam satu gedung/wilayah dikelompokkan di peta.'),
                ) as $feature): ?>
                    <article class="rounded-2xl border border-white/10 bg-[#071a16] p-5 transition hover:border-emerald-400/30 hover:bg-[#08201b]">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-400/10 text-emerald-300" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5"><?php echo $feature[0]; ?></svg>
                        </span>
                        <h3 class="mt-4 text-base font-bold text-white"><?php echo $feature[1]; ?></h3>
                        <p class="mt-2 text-sm leading-6 text-slate-400"><?php echo $feature[2]; ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section id="keamanan" class="mx-auto max-w-6xl scroll-mt-24 px-5 py-16 sm:px-8 sm:py-20">
        <div class="grid gap-8 lg:grid-cols-[.9fr_1.1fr] lg:items-center">
            <div>
                <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-300">Kepercayaan &amp; keamanan</p>
                <h2 class="mt-3 text-3xl font-bold tracking-tight text-white sm:text-4xl">Order aman, identitas jelas.</h2>
                <p class="mt-4 text-sm leading-7 text-slate-300 sm:text-base">Kami tidak hanya menampilkan badge. Setiap order dihitung servernya, setiap dokumen diaudit, dan penyalahgunaan lokasi atau tujuan dapat ditindak.</p>
                <a href="/terms" class="mt-6 inline-flex items-center gap-2 text-sm font-semibold text-emerald-300 underline decoration-emerald-400/40 underline-offset-4 hover:text-emerald-200">Baca Syarat &amp; Ketentuan</a>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <?php foreach (array(
                    array('Jarak dihitung server', 'Rute dan durasi dihitung backend, bukan dari aplikasi. Jarak yang menyimpang ditandai.'),
                    array('Anti GPS palsu', 'Mock location atau lompatan tidak wajar → driver diblokir menerima order 24 jam.'),
                    array('Dokumen diaudit', 'Setiap pembukaan STNK/KTP oleh admin tercatat. Dokumen dihapus otomatis 90/30/180 hari.'),
                    array('Laporkan tujuan', 'Driver dapat menolak tujuan yang tidak sesuai; laporan tercatat untuk peninjauan.'),
                ) as $item): ?>
                    <div class="rounded-2xl border border-white/10 bg-[#071a16] p-5">
                        <h3 class="text-sm font-bold text-white"><?php echo $item[0]; ?></h3>
                        <p class="mt-2 text-sm leading-6 text-slate-400"><?php echo $item[1]; ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section id="umkm" class="mx-auto max-w-6xl scroll-mt-24 px-5 py-16 sm:px-8 sm:py-20">
        <div class="grid gap-10 lg:grid-cols-[1fr_.9fr] lg:items-center">
            <div>
                <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-300">Untuk UMKM &amp; pengusaha kecil</p>
                <h2 class="mt-3 text-3xl font-bold tracking-tight text-white sm:text-4xl">Jualan dari mana saja. Ditemukan orang di sekitar.</h2>
                <p class="mt-4 text-sm leading-7 text-slate-300 sm:text-base">Warung, pedagang keliling, katering rumahan, jasa servis, hingga toko kecil — jangkau pembeli yang benar-benar berada di dekat Anda.</p>
                <ul class="mt-7 space-y-3.5 text-sm text-slate-300">
                    <?php foreach (array(
                        array('Tampil di peta', 'Calon pembeli melihat usaha, jenis, dan jaraknya.'),
                        array('Posting jualan gratis', 'Bagikan menu, promo, atau stok tanpa biaya iklan.'),
                        array('Radius 2 km', 'Postingan dilihat pengguna di sekitar, bukan audiens acak.'),
                        array('Langsung terhubung', 'Pembeli bisa chat atau menelepon sebelum datang.'),
                        array('Rating & ulasan', 'Ulasan bintang membangun kepercayaan pembeli.'),
                        array('Menu, jam buka, galeri', 'Profil usaha lengkap sebelum pembeli memutuskan datang.'),
                        array('Cocok dengan kebiasaan kita', 'Masyarakat Indonesia suka jajan dan mencari yang dekat.'),
                        array('Driver &amp; kurir terverifikasi', 'Kendaraan dan plat dicek agar layanan antar lebih dipercaya.'),
                    ) as $benefit): ?>
                        <li class="flex gap-3"><span class="mt-0.5 font-bold text-emerald-300">✓</span><span><strong class="text-white"><?php echo $benefit[0]; ?>.</strong> <?php echo $benefit[1]; ?></span></li>
                    <?php endforeach; ?>
                </ul>
                <a href="/api/v1/app/download" class="mt-8 inline-flex items-center justify-center rounded-full bg-emerald-500 px-6 py-3 text-sm font-bold text-emerald-950 transition hover:bg-emerald-400">Mulai jualan gratis</a>
            </div>
            <div class="relative">
                <div class="absolute -inset-4 -z-10 rounded-[2rem] bg-emerald-400/10 blur-2xl" aria-hidden="true"></div>
                <div class="overflow-hidden rounded-3xl border border-white/10 bg-[#071a16] p-3">
                    <img src="/assets/app/report.png?v=1" alt="Laporan bisnis ByDerr" class="w-full rounded-2xl object-cover object-top" style="aspect-ratio:9/12">
                    <div class="mt-3 flex items-center justify-between rounded-xl bg-white/[.04] px-4 py-3">
                        <div><p class="text-sm font-bold text-white">Laporan order bisnis</p><p class="text-xs text-slate-400">Pendapatan harian, rating &amp; 7 hari terakhir</p></div>
                        <span class="rounded-full bg-emerald-400/15 px-3 py-1 text-xs font-bold text-emerald-300">PDF</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="border-y border-white/10 bg-white/[.02] py-16 sm:py-20">
        <div class="mx-auto grid max-w-6xl gap-8 px-5 sm:grid-cols-3 sm:px-8">
            <?php foreach (array(
                array('01', 'Unduh & daftar', 'Buat akun dengan email, lalu lengkapi profil.'),
                array('02', 'Verifikasi (opsional)', 'Identitas untuk badge pribadi; STNK & kendaraan untuk akun bisnis driver.'),
                array('03', 'Terhubung', 'Chat, panggil, dan temukan bisnis di sekitar.'),
            ) as $step): ?>
                <div class="rounded-2xl border border-white/10 bg-[#071a16] p-5">
                    <p class="text-xs font-bold text-emerald-300"><?php echo $step[0]; ?></p>
                    <h3 class="mt-2 text-base font-bold text-white"><?php echo $step[1]; ?></h3>
                    <p class="mt-1 text-sm leading-6 text-slate-400"><?php echo $step[2]; ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section id="unduh" class="scroll-mt-24 px-5 py-16 sm:px-8 sm:py-20">
        <div class="mx-auto flex max-w-6xl flex-col items-start gap-6 rounded-3xl border border-emerald-400/25 bg-gradient-to-br from-emerald-500/15 via-[#071a16] to-[#04110e] p-7 sm:flex-row sm:items-center sm:justify-between sm:p-10">
            <div class="flex items-center gap-4">
                <img src="/assets/brand_app_icon.png?v=2" alt="" class="h-14 w-14 rounded-2xl">
                <div>
                    <h2 class="text-xl font-bold text-white sm:text-2xl">Siap mengenal sekitar Anda?</h2>
                    <p class="mt-1 text-sm text-slate-300">Unduh ByDerr untuk Android<?php if ($app_version !== ''): ?> · v<?php echo html_escape($app_version); ?><?php endif; ?><?php if ($app_size_label !== ''): ?> · <?php echo html_escape($app_size_label); ?><?php endif; ?>.</p>
                </div>
            </div>
            <a href="/api/v1/app/download" class="shrink-0 rounded-full bg-emerald-500 px-6 py-3 text-sm font-bold text-emerald-950 transition hover:bg-emerald-400">Unduh APK</a>
        </div>
    </section>
</main>

<footer class="border-t border-white/10">
    <div class="mx-auto flex max-w-6xl flex-col gap-5 px-5 py-7 text-sm text-slate-400 sm:px-8 md:flex-row md:items-center md:justify-between">
        <div class="flex items-center gap-2"><img src="/assets/brand_app_icon.png?v=2" alt="" class="h-7 w-7 rounded-lg"><span class="brand-wordmark font-semibold text-white">ByDerr</span></div>
        <nav aria-label="Footer"><ul class="flex flex-wrap gap-x-6 gap-y-2">
            <li><a class="transition hover:text-white" href="/">Beranda</a></li>
            <li><a class="transition hover:text-white" href="#aplikasi">Aplikasi</a></li>
            <li><a class="transition hover:text-white" href="/features">Fitur</a></li>
            <li><a class="transition hover:text-white" href="/about">Tentang</a></li>
            <li><a class="transition hover:text-white" href="#umkm">UMKM</a></li>
            <li><a class="transition hover:text-white" href="/privacy">Kebijakan privasi</a></li>
            <li><a class="transition hover:text-white" href="/terms">Syarat &amp; Ketentuan</a></li>
            <li><a class="transition hover:text-white" href="/refund">Pengembalian dana</a></li>
            <li><a class="transition hover:text-white" href="/product-policy">Kebijakan produk</a></li>
            <li><a class="transition hover:text-white" href="/contact">Kontak</a></li>
        </ul></nav>
        <div class="md:text-right"><p>© <?php echo date('Y'); ?> <strong class="font-semibold text-white">PT Sekitarin Digital</strong>. Seluruh hak cipta dilindungi.</p><p class="mt-1 text-xs text-slate-500">ByDerr adalah produk PT Sekitarin Digital.</p></div>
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
    }());
</script>
</body>
</html>
