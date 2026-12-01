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
    <meta name="theme-color" content="#062c26">
    <title>Sekitarin — Kenali sekitar Anda, percaya orang di sekitar Anda</title>
    <meta name="description" content="Sekitarin membantu UMKM dan pengusaha kecil berjualan dari mana saja: tampil di peta, posting jualan gratis yang dilihat pengguna dalam radius 2 km, plus chat dan panggilan. Satu orang satu akun, terverifikasi.">
    <meta property="og:title" content="Sekitarin — Aplikasi sekitar Anda">
    <meta property="og:description" content="Chat, panggilan, peta, dan bisnis lokal. Satu orang satu akun, terverifikasi.">
    <meta property="og:type" content="website">
    <meta property="og:image" content="/assets/brand_app_icon.png">
    <?php $tailwind_css_path = FCPATH . 'assets/css/tailwind.css'; $tailwind_css_version = is_file($tailwind_css_path) ? (string) filemtime($tailwind_css_path) : '1'; ?>
    <link rel="stylesheet" href="/assets/css/tailwind.css?v=<?php echo rawurlencode($tailwind_css_version); ?>">
    <style>
        html { scroll-behavior: smooth; }
        body { font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        ::selection { background: rgba(16, 185, 129, .35); color: #fff; }
        .sekitarin-glow { box-shadow: 0 0 80px rgba(16, 185, 129, .28); }
        @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } *, *::before, *::after { animation-duration: .01ms !important; transition-duration: .01ms !important; } }
    </style>
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased">
<header class="sticky top-0 z-50 border-b border-white/10 bg-slate-950/90 backdrop-blur">
    <div class="mx-auto flex max-w-7xl items-center justify-between px-5 py-3 sm:px-8">
        <a href="/" class="flex items-center gap-3 rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400" aria-label="Sekitarin home">
            <img src="/assets/brand_app_icon.png" alt="" class="h-11 w-11 rounded-xl object-contain">
            <span class="text-lg font-bold tracking-tight text-white sm:text-xl">Sekitarin</span>
        </a>
        <button id="menu-toggle" type="button" class="inline-flex items-center justify-center rounded-lg border border-white/15 p-2 text-slate-200 hover:bg-white/10 md:hidden" aria-label="Buka navigasi" aria-controls="primary-navigation" aria-expanded="false">
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" /></svg>
        </button>
        <nav id="primary-navigation" aria-label="Navigasi utama" class="absolute left-0 right-0 top-full hidden border-b border-white/10 bg-slate-950 px-5 py-4 md:static md:block md:border-0 md:bg-transparent md:p-0">
            <ul class="flex flex-col gap-1 md:flex-row md:items-center md:gap-7">
                <li><a class="rounded-lg px-2 py-2 text-sm font-medium text-emerald-300" href="/">Beranda</a></li>
                <li><a class="rounded-lg px-2 py-2 text-sm font-medium text-slate-300 hover:text-white" href="#fitur">Fitur</a></li>
                <li><a class="rounded-lg px-2 py-2 text-sm font-medium text-slate-300 hover:text-white" href="#aplikasi">Aplikasi</a></li>
                <li><a class="rounded-lg px-2 py-2 text-sm font-medium text-slate-300 hover:text-white" href="#umkm">Untuk UMKM</a></li>
                <li><a class="rounded-lg px-2 py-2 text-sm font-medium text-slate-300 hover:text-white" href="#kelebihan">Kelebihan</a></li>
                <li><a class="rounded-lg px-2 py-2 text-sm font-medium text-slate-300 hover:text-white" href="#unduh">Unduh</a></li>
                <li><a class="rounded-full bg-emerald-500 px-4 py-2 text-sm font-semibold text-emerald-950 transition hover:bg-emerald-400" href="<?php echo $admin_user !== NULL ? '/admin' : '/login'; ?>"><?php echo $admin_user !== NULL ? 'Buka CMS' : 'Masuk CMS'; ?></a></li>
            </ul>
        </nav>
    </div>
</header>

<main>
    <section class="relative isolate overflow-hidden">
        <div class="pointer-events-none absolute -left-40 top-0 -z-10 h-96 w-96 rounded-full bg-emerald-500/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -right-40 top-24 -z-10 h-96 w-96 rounded-full bg-sky-500/10 blur-3xl"></div>
        <div class="mx-auto grid max-w-7xl items-center gap-14 px-5 py-20 sm:px-8 sm:py-28 lg:grid-cols-[1.1fr_.9fr] lg:py-32">
            <div>
                <div class="mb-7 inline-flex items-center gap-2 rounded-full border border-emerald-400/30 bg-emerald-400/10 px-4 py-2 text-xs font-semibold uppercase tracking-[.18em] text-emerald-200">
                    <span class="h-2 w-2 rounded-full bg-emerald-400"></span> Aplikasi warga sekitar
                </div>
                <h1 class="max-w-3xl text-4xl font-bold leading-tight tracking-tight text-white sm:text-5xl lg:text-6xl">Kenali sekitar Anda.<br><span class="bg-gradient-to-r from-emerald-300 via-teal-300 to-sky-300 bg-clip-text text-transparent">Percaya orang di sekitar Anda.</span></h1>
                <p class="mt-6 max-w-xl text-base leading-7 text-slate-300 sm:text-lg">Sekitarin menyatukan chat, panggilan suara &amp; video, peta, dan bisnis lokal dalam satu aplikasi. <strong class="text-white">UMKM dan pengusaha kecil bisa berjualan dari mana saja</strong> — tampil di peta dan posting jualan gratis yang dilihat orang dalam radius 2 km.</p>
                <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                    <a href="/api/v1/app/download" class="inline-flex items-center justify-center gap-2 rounded-full bg-emerald-500 px-6 py-3 font-semibold text-emerald-950 sekitarin-glow transition hover:-translate-y-0.5 hover:bg-emerald-400">
                        Unduh aplikasi <?php if ($app_version !== ''): ?><span class="text-xs font-bold opacity-70">v<?php echo html_escape($app_version); ?></span><?php endif; ?>
                    </a>
                    <a href="#fitur" class="inline-flex items-center justify-center rounded-full border border-white/15 px-6 py-3 font-semibold text-slate-200 transition hover:border-white/30 hover:bg-white/5">Lihat fitur</a>
                </div>
                <p class="mt-6 text-sm text-slate-400">Gratis untuk pengguna dan UMKM. Verifikasi identitas opsional untuk badge hijau.</p>
            </div>
            <div class="relative mx-auto w-full max-w-md">
                <div class="absolute inset-10 -z-10 rounded-[3rem] bg-emerald-400/20 blur-3xl"></div>
                <div class="mx-auto w-[290px] rounded-[2.4rem] border-[7px] border-slate-800 bg-slate-950 shadow-2xl">
                    <div class="relative overflow-hidden rounded-[1.9rem]">
                        <div class="flex items-center justify-between bg-slate-900 px-4 pb-2 pt-3 text-[10px] text-slate-400">
                            <span>09.41</span><span class="h-1.5 w-16 rounded-full bg-slate-700"></span><span>▮▮▮</span>
                        </div>
                        <div class="relative h-64 overflow-hidden" style="background: radial-gradient(circle at 30% 20%, #164e63 0, #0f2f3a 38%, #0b1f26 100%);">
                            <div class="absolute -left-6 top-16 h-2 w-[130%] rotate-[-12deg] bg-emerald-200/15"></div>
                            <div class="absolute -left-10 top-40 h-2 w-[130%] rotate-[8deg] bg-emerald-200/10"></div>
                            <div class="absolute left-16 top-0 h-[120%] w-2 rotate-[18deg] bg-sky-200/10"></div>
                            <div class="absolute right-14 top-0 h-[120%] w-2 rotate-[-14deg] bg-sky-200/10"></div>
                            <div class="absolute left-5 top-8 rounded-lg bg-slate-950/80 px-2 py-1 text-[9px] text-emerald-300 shadow">🏪 Warung Bu Siti</div>
                            <div class="absolute right-3 top-28 rounded-lg bg-slate-950/80 px-2 py-1 text-[9px] text-emerald-300 shadow">☕ Kopi Senja</div>
                            <div class="absolute left-10 top-44 rounded-lg bg-slate-950/80 px-2 py-1 text-[9px] text-emerald-300 shadow">🛵 Kurir Makanan</div>
                            <span class="absolute left-1/2 top-1/2 flex h-8 w-8 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full border-2 border-white bg-sky-500 text-xs text-white shadow-lg">●</span>
                            <div class="absolute bottom-3 left-3 right-3 rounded-xl bg-slate-950/90 p-3 text-[10px] text-slate-300">
                                <div class="flex items-center justify-between"><span class="font-semibold text-white">3 UMKM di sekitar</span><span class="text-emerald-300">2 km</span></div>
                                <p class="mt-1 text-slate-400">Ketuk untuk lihat menu &amp; rute</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-3 gap-2 bg-slate-900 p-3 text-center text-[9px] text-slate-400">
                            <div class="rounded-lg bg-slate-800 py-2 text-emerald-300">Peta</div>
                            <div class="rounded-lg py-2">Post</div>
                            <div class="rounded-lg py-2">Chat</div>
                        </div>
                    </div>
                </div>
                <div class="mx-auto mt-4 flex max-w-xs items-center gap-3 rounded-2xl border border-emerald-400/20 bg-slate-950/80 p-3 shadow-xl">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-emerald-500/15 text-emerald-300">✓</span>
                    <div><p class="text-sm font-semibold text-white">Identitas terverifikasi</p><p class="text-xs text-slate-400">Badge hijau di peta, profil, dan chat.</p></div>
                </div>
            </div>
        </div>
    </section>

    <section class="border-y border-white/10 bg-white/[.03]" aria-label="Ringkasan">
        <div class="mx-auto grid max-w-7xl gap-6 px-5 py-10 sm:grid-cols-3 sm:px-8">
            <div><p class="text-2xl font-bold text-white">1 orang, 1 akun</p><p class="mt-1 text-sm text-slate-400">NIK unik menjaga kepercayaan dan mencegah akun ganda.</p></div>
            <div><p class="text-2xl font-bold text-white">Peta &amp; rute</p><p class="mt-1 text-sm text-slate-400">Temukan bisnis aktif di sekitar dan langsung menuju lokasi.</p></div>
            <div><p class="text-2xl font-bold text-white">Chat + panggilan</p><p class="mt-1 text-sm text-slate-400">Pesan, panggilan suara, dan video dalam satu percakapan.</p></div>
        </div>
    </section>

    <section id="aplikasi" class="mx-auto max-w-7xl scroll-mt-24 px-5 py-16 sm:px-8 sm:py-20">
        <div class="max-w-2xl">
            <p class="text-sm font-semibold uppercase tracking-[.2em] text-emerald-300">Tampilan aplikasi</p>
            <h2 class="mt-3 text-3xl font-bold tracking-tight text-white sm:text-4xl">Sekilas di dalam Sekitarin.</h2>
            <p class="mt-4 text-slate-400">Peta usaha di sekitar, posting jualan radius 2 km, dan chat dengan badge terverifikasi.</p>
        </div>
        <div class="mt-10 grid gap-6 sm:grid-cols-3">
            <article class="rounded-3xl border border-white/10 bg-white/[.04] p-4">
                <div class="overflow-hidden rounded-2xl border border-white/10 bg-slate-900">
                    <div class="flex items-center justify-between bg-slate-950 px-3 py-2 text-[9px] text-slate-500"><span>Peta</span><span>2 km</span></div>
                    <div class="relative h-64" style="background: radial-gradient(circle at 35% 25%, #164e63 0, #0f2f3a 45%, #0b1f26 100%);">
                        <div class="absolute -left-6 top-20 h-2 w-[130%] rotate-[-10deg] bg-emerald-200/15"></div>
                        <div class="absolute left-20 top-0 h-[120%] w-2 rotate-[16deg] bg-sky-200/10"></div>
                        <div class="absolute left-4 top-6 rounded-lg bg-slate-950/85 px-2 py-1 text-[9px] text-emerald-300">🏪 Warung Bu Siti</div>
                        <div class="absolute right-3 top-24 rounded-lg bg-slate-950/85 px-2 py-1 text-[9px] text-emerald-300">🍜 Bakso Pak Andi</div>
                        <div class="absolute left-8 top-40 rounded-lg bg-slate-950/85 px-2 py-1 text-[9px] text-emerald-300">🛵 Kurir</div>
                        <span class="absolute left-1/2 top-1/2 flex h-7 w-7 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full border-2 border-white bg-sky-500 text-[10px]">●</span>
                    </div>
                </div>
                <h3 class="mt-4 text-base font-semibold text-white">Temukan usaha di peta</h3>
                <p class="mt-1 text-sm text-slate-400">Lihat jenis usaha, jarak, dan langsung buka rute.</p>
            </article>
            <article class="rounded-3xl border border-white/10 bg-white/[.04] p-4">
                <div class="overflow-hidden rounded-2xl border border-white/10 bg-slate-900 p-3">
                    <div class="flex items-center gap-2">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-400/15 text-sm">🏪</span>
                        <div><p class="text-[11px] font-semibold text-white">Warung Bu Siti <span class="text-emerald-300">✓</span></p><p class="text-[9px] text-slate-500">450 m · baru saja</p></div>
                    </div>
                    <div class="mt-3 h-28 rounded-xl bg-gradient-to-br from-amber-400/30 via-orange-500/20 to-slate-800"></div>
                    <p class="mt-2 text-[11px] leading-5 text-slate-300">“Nasi uduk + ayam geprek Rp15.000. Buka sampai 21.00, bisa pesan antar sekitar sini.”</p>
                    <div class="mt-2 flex gap-2 text-[9px] text-slate-500"><span>♥ 24</span><span>💬 6</span><span class="ml-auto text-emerald-300">2 km</span></div>
                </div>
                <h3 class="mt-4 text-base font-semibold text-white">Posting jualan gratis</h3>
                <p class="mt-1 text-sm text-slate-400">Dilihat pengguna dalam radius 2 km tanpa biaya iklan.</p>
            </article>
            <article class="rounded-3xl border border-white/10 bg-white/[.04] p-4">
                <div class="overflow-hidden rounded-2xl border border-white/10 bg-slate-900 p-3">
                    <div class="flex items-center gap-2 border-b border-white/10 pb-2">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-700 text-xs">A</span>
                        <div><p class="text-[11px] font-semibold text-white">Asep <span class="text-emerald-300">✓</span></p><p class="text-[9px] text-emerald-300">online</p></div>
                    </div>
                    <div class="mt-3 space-y-2 text-[10px]">
                        <div class="ml-auto w-3/4 rounded-2xl rounded-br-sm bg-emerald-500 px-3 py-2 text-emerald-950">Halo, masih buka?</div>
                        <div class="w-4/5 rounded-2xl rounded-bl-sm bg-slate-800 px-3 py-2 text-slate-200">Buka! Mau pesan apa?</div>
                        <div class="ml-auto w-2/3 rounded-2xl rounded-br-sm bg-emerald-500 px-3 py-2 text-emerald-950">2 nasi uduk ya</div>
                    </div>
                    <div class="mt-3 rounded-xl border border-white/10 bg-slate-950 px-3 py-2 text-[9px] text-slate-500">Tulis pesan…</div>
                </div>
                <h3 class="mt-4 text-base font-semibold text-white">Chat &amp; panggilan</h3>
                <p class="mt-1 text-sm text-slate-400">Tanya stok atau hubungi penjual langsung dari aplikasi.</p>
            </article>
        </div>
    </section>

    <section id="fitur" class="mx-auto max-w-7xl scroll-mt-24 px-5 py-16 sm:px-8 sm:py-24">
        <div class="max-w-2xl">
            <p class="text-sm font-semibold uppercase tracking-[.2em] text-emerald-300">Fitur utama</p>
            <h2 class="mt-3 text-3xl font-bold tracking-tight text-white sm:text-4xl">Semua yang Anda butuhkan untuk tetap terhubung.</h2>
            <p class="mt-4 text-slate-400">Dibuat untuk kehidupan sehari-hari: ngobrol, cari sekitar, dan percaya orang yang Anda temui.</p>
        </div>
        <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <?php
            $features = array(
                array('💬', 'Chat &amp; panggilan', 'Pesan teks, foto, file, panggilan suara, dan video dengan pengguna terverifikasi.'),
                array('🗺️', 'Peta &amp; rute', 'Lihat bisnis aktif di sekitar, jarak, dan langsung buka rute menuju lokasi.'),
                array('📍', 'Post sekitar 2 km', 'UMKM posting jualan, pengguna sekitar melihatnya dalam radius 2 km — promosi gratis tanpa biaya iklan.'),
                array('🏪', 'Akun bisnis', 'Warung, restoran, driver, kurir, dan jasa tampil di peta dengan jenis usahanya.'),
                array('✅', 'Verifikasi identitas', 'Satu NIK untuk satu orang. Badge hijau menandakan akun yang sudah diverifikasi.'),
                array('🔒', 'Privasi terkendali', 'Kontrol lokasi, consent, dan data identitas. Dokumen verifikasi bersifat privat.'),
            );
            foreach ($features as $feature): ?>
                <article class="rounded-2xl border border-white/10 bg-white/[.04] p-6 transition hover:border-emerald-400/30 hover:bg-white/[.06]">
                    <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-400/10 text-xl" aria-hidden="true"><?php echo $feature[0]; ?></span>
                    <h3 class="mt-5 text-lg font-semibold text-white"><?php echo $feature[1]; ?></h3>
                    <p class="mt-2 text-sm leading-6 text-slate-400"><?php echo $feature[2]; ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section id="umkm" class="scroll-mt-24 border-y border-emerald-400/15 bg-emerald-500/[.04]">
        <div class="mx-auto grid max-w-7xl gap-12 px-5 py-16 sm:px-8 sm:py-24 lg:grid-cols-[1fr_.9fr] lg:items-center">
            <div>
                <p class="text-sm font-semibold uppercase tracking-[.2em] text-emerald-300">Untuk UMKM &amp; pengusaha kecil</p>
                <h2 class="mt-3 text-3xl font-bold tracking-tight text-white sm:text-4xl">Jualan dari mana saja. Ditemukan orang di sekitar.</h2>
                <p class="mt-4 text-slate-300">Warung, pedagang keliling, katering rumahan, jasa servis, hingga toko online kecil — semua bisa memakai Sekitarin untuk menjangkau pembeli yang benar-benar berada di dekat mereka.</p>
                <ul class="mt-8 space-y-4 text-sm text-slate-300">
                    <li class="flex gap-3"><span class="mt-0.5 text-emerald-300">📍</span><span><strong class="text-white">Tampil di peta.</strong> Calon pembeli melihat usaha Anda beserta jenis usaha dan jaraknya.</span></li>
                    <li class="flex gap-3"><span class="mt-0.5 text-emerald-300">📣</span><span><strong class="text-white">Posting jualan gratis.</strong> Bagikan menu, promo, atau stok terbaru tanpa biaya iklan.</span></li>
                    <li class="flex gap-3"><span class="mt-0.5 text-emerald-300">📏</span><span><strong class="text-white">Radius 2 km.</strong> Postingan Anda dilihat pengguna di sekitar — bukan audiens acak yang jauh.</span></li>
                    <li class="flex gap-3"><span class="mt-0.5 text-emerald-300">💬</span><span><strong class="text-white">Langsung terhubung.</strong> Pembeli bisa chat atau menelepon sebelum datang.</span></li>
                    <li class="flex gap-3"><span class="mt-0.5 text-emerald-300">🇮🇩</span><span><strong class="text-white">Cocok dengan kebiasaan kita.</strong> Masyarakat Indonesia suka jajan dan mencari yang dekat — Sekitarin mempertemukan keduanya.</span></li>
                </ul>
                <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                    <a href="/api/v1/app/download" class="inline-flex items-center justify-center rounded-full bg-emerald-500 px-6 py-3 font-semibold text-emerald-950 transition hover:bg-emerald-400">Mulai jualan gratis</a>
                    <a href="#fitur" class="inline-flex items-center justify-center rounded-full border border-white/15 px-6 py-3 font-semibold text-slate-200 transition hover:bg-white/5">Lihat cara kerjanya</a>
                </div>
            </div>
            <div class="rounded-3xl border border-emerald-400/20 bg-slate-950/60 p-5 shadow-2xl">
                <div class="rounded-2xl bg-white/[.04] p-4">
                    <div class="flex items-center gap-3">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-emerald-400/15 text-lg">🏪</span>
                        <div><p class="text-sm font-semibold text-white">Warung Bu Siti</p><p class="text-xs text-emerald-300">Warung · 450 m dari Anda</p></div>
                        <span class="ml-auto rounded-full bg-emerald-400/15 px-2 py-1 text-[10px] font-bold text-emerald-300">VERIFIED</span>
                    </div>
                    <div class="mt-4 rounded-xl bg-slate-900 p-4">
                        <p class="text-sm text-slate-200">“Siang! Nasi uduk + ayam geprek cuma Rp15.000. Buka sampai jam 21.00, bisa pesan antar sekitar sini.”</p>
                        <div class="mt-3 flex items-center justify-between text-xs text-slate-500"><span>📍 Dilihat pengguna dalam 2 km</span><span>Baru saja</span></div>
                    </div>
                    <div class="mt-3 grid grid-cols-2 gap-2 text-xs">
                        <div class="rounded-lg bg-white/[.04] p-3"><p class="font-semibold text-white">Gratis</p><p class="text-slate-400">Posting jualan</p></div>
                        <div class="rounded-lg bg-white/[.04] p-3"><p class="font-semibold text-white">2 km</p><p class="text-slate-400">Jangkauan sekitar</p></div>
                    </div>
                </div>
                <p class="mt-3 text-center text-xs text-slate-500">Ilustrasi: promosi UMKM yang dilihat calon pembeli di sekitar.</p>
            </div>
        </div>
    </section>

    <section id="kelebihan" class="scroll-mt-24 border-y border-white/10 bg-gradient-to-br from-emerald-950/40 via-slate-950 to-slate-950">
        <div class="mx-auto grid max-w-7xl gap-12 px-5 py-16 sm:px-8 sm:py-24 lg:grid-cols-2 lg:items-center">
            <div>
                <p class="text-sm font-semibold uppercase tracking-[.2em] text-emerald-300">Kenapa Sekitarin</p>
                <h2 class="mt-3 text-3xl font-bold tracking-tight text-white sm:text-4xl">Dibangun untuk kepercayaan, bukan sekadar koneksi.</h2>
                <p class="mt-4 text-slate-300">Kami percaya interaksi di sekitar harus terasa aman. Karena itu identitas, bisnis, dan reputasi menjadi bagian dari pengalaman.</p>
                <ul class="mt-8 space-y-4 text-sm text-slate-300">
                    <li class="flex gap-3"><span class="mt-0.5 text-emerald-300">✓</span><span><strong class="text-white">Satu orang satu akun.</strong> NIK hanya boleh terhubung ke satu pengguna.</span></li>
                    <li class="flex gap-3"><span class="mt-0.5 text-emerald-300">✓</span><span><strong class="text-white">Badge hijau.</strong> Akun dan seluruh akun bisnis pemiliknya ikut terverifikasi.</span></li>
                    <li class="flex gap-3"><span class="mt-0.5 text-emerald-300">✓</span><span><strong class="text-white">Akun bisnis terpisah.</strong> Kelola usaha tanpa mencampur identitas pribadi.</span></li>
                    <li class="flex gap-3"><span class="mt-0.5 text-emerald-300">✓</span><span><strong class="text-white">Data terkendali.</strong> Persetujuan jelas, bisa ditarik, dan dokumen dihapus sesuai retensi.</span></li>
                    <li class="flex gap-3"><span class="mt-0.5 text-emerald-300">✓</span><span><strong class="text-white">Tanpa biaya untuk pengguna.</strong> Nikmati fitur dasar tanpa langganan.</span></li>
                </ul>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-2xl border border-emerald-400/20 bg-emerald-400/5 p-6"><p class="text-3xl font-bold text-emerald-300">16</p><p class="mt-2 text-sm text-slate-300">Bahasa antarmuka, termasuk Indonesia dan Inggris.</p></div>
                <div class="rounded-2xl border border-white/10 bg-white/[.04] p-6"><p class="text-3xl font-bold text-white">Real-time</p><p class="mt-2 text-sm text-slate-300">Chat, panggilan, dan lokasi bisnis yang aktif.</p></div>
                <div class="rounded-2xl border border-white/10 bg-white/[.04] p-6"><p class="text-3xl font-bold text-white">Privat</p><p class="mt-2 text-sm text-slate-300">Dokumen KTP dan selfie hanya dilihat admin berwenang.</p></div>
                <div class="rounded-2xl border border-sky-400/20 bg-sky-400/5 p-6"><p class="text-3xl font-bold text-sky-300">Lokal</p><p class="mt-2 text-sm text-slate-300">Fokus pada bisnis dan komunitas di sekitar Anda.</p></div>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-24">
        <div class="grid gap-8 sm:grid-cols-3">
            <div><p class="text-sm font-semibold text-emerald-300">01</p><h3 class="mt-2 text-lg font-semibold text-white">Unduh &amp; daftar</h3><p class="mt-2 text-sm text-slate-400">Buat akun dengan email, lalu lengkapi profil Anda.</p></div>
            <div><p class="text-sm font-semibold text-emerald-300">02</p><h3 class="mt-2 text-lg font-semibold text-white">Verifikasi (opsional)</h3><p class="mt-2 text-sm text-slate-400">Kirim e-KTP dan selfie untuk mendapatkan badge hijau.</p></div>
            <div><p class="text-sm font-semibold text-emerald-300">03</p><h3 class="mt-2 text-lg font-semibold text-white">Terhubung</h3><p class="mt-2 text-sm text-slate-400">Chat, panggil, dan temukan bisnis di sekitar Anda.</p></div>
        </div>
    </section>

    <section id="unduh" class="scroll-mt-24 px-5 pb-20 sm:px-8">
        <div class="mx-auto flex max-w-7xl flex-col gap-6 rounded-3xl border border-emerald-400/25 bg-gradient-to-br from-emerald-500/15 via-slate-900 to-slate-950 p-8 sm:flex-row sm:items-center sm:justify-between sm:p-12">
            <div>
                <h2 class="text-2xl font-bold text-white sm:text-3xl">Siap mengenal sekitar Anda?</h2>
                <p class="mt-2 max-w-xl text-slate-300">Unduh Sekitarin untuk Android.<?php if ($app_version !== ''): ?> Versi terbaru <strong class="text-white"><?php echo html_escape($app_version); ?></strong><?php endif; ?><?php if ($app_size_label !== ''): ?> · <?php echo html_escape($app_size_label); ?><?php endif; ?>.</p>
            </div>
            <a href="/api/v1/app/download" class="shrink-0 rounded-full bg-emerald-500 px-7 py-3 text-center font-semibold text-emerald-950 transition hover:bg-emerald-400">Unduh APK</a>
        </div>
    </section>
</main>

<footer class="border-t border-white/10">
    <div class="mx-auto flex max-w-7xl flex-col gap-6 px-5 py-8 text-sm text-slate-400 sm:px-8 md:flex-row md:items-center md:justify-between">
        <div class="flex items-center gap-2"><img src="/assets/brand_app_icon.png" alt="" class="h-7 w-7 rounded-lg"><span class="font-semibold text-white">Sekitarin</span></div>
        <nav aria-label="Footer"><ul class="flex flex-wrap gap-x-6 gap-y-3">
            <li><a class="hover:text-white" href="/">Beranda</a></li>
            <li><a class="hover:text-white" href="#fitur">Fitur</a></li>
            <li><a class="hover:text-white" href="#kelebihan">Kelebihan</a></li>
            <li><a class="hover:text-white" href="/privacy">Kebijakan privasi</a></li>
            <li><a class="hover:text-white" href="/contact">Kontak</a></li>
        </ul></nav>
        <p>© <?php echo date('Y'); ?> Sekitarin</p>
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
