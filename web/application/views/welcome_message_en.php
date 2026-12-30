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
$app_description = 'ByDerr is an all-in-one app for chat, voice & video calls, local business maps, ordering, free cashier, and UMKM business management: stock, multi-outlet, staff, reports, tax invoices, live shopping, and identity verification.';
$app_keywords = 'business app, UMKM app, ride hailing app, online stall, free cashier app, offline POS, multi-outlet POS, online selling app, courier app, driver app, local order app, local business map, UMKM bookkeeping, chat and video call app, WhatsApp alternative, live shopping, UMKM tax invoice, ByDerr';
$faqs = array(
    array('Does ByDerr have a free cashier app?', 'Yes. ByDerr gives businesses and UMKM a free offline POS: orders, cart, split bill, held orders, void, shift reports, Bluetooth thermal receipts, stock and pricing, multi-outlet, and sales reports — it keeps working even when the internet drops thanks to the offline queue.'),
    array('Can ByDerr replace WhatsApp?', 'Yes. ByDerr has private, group, and business chats in one list; text, photos, videos, files, voice notes, locations, contacts, stickers, GIFs, and polls; 1:1 and group voice & video calls, real-time group live location, reply/forward, reactions, pin, disappearing messages, scheduled messages, translation, search, archive, plus E2EE Secret Chat with a recovery key.'),
    array('Can ByDerr be used for stalls and UMKM?', 'Absolutely. Stalls, grocery shops, home catering, seblak, juice vendors, service businesses, laundry, pharmacies, and other UMKM can create a free business account inside their personal account, list their catalog on the map, take orders, use the cashier, booking, loyalty, promos/vouchers, and business announcement channels.'),
    array('What business features are available?', 'Catalog for products/services with price, discount, stock, SKU, category, variants, opening hours, photos; multi-outlet pricing & stock, stock transfer, stock opname, and stock movements; staff & roles (owner, manager, cashier, courier), granular permissions, commission, attendance & shifts, activity logs; booking/appointments, loyalty (points/tiers/cashback), promos, vouchers, and business channels.'),
    array('Is ByDerr a ride-hailing and courier app?', 'Yes. Motorcycle/car drivers, food couriers, and parcel couriers can receive nearby order offers, deliver passengers or parcels, use multi-order route planning, and receive payments and customer ratings.'),
    array('Does ByDerr support reports & tax invoices?', 'Yes. Sales, revenue, commission, expenses, estimated tax, net profit reports, business analytics, PDF/CSV export, receipt printing, tax invoices with automatic numbering & tax ID, balance, bank accounts, and payout requests.'),
    array('Does ByDerr have social media & live shopping?', 'Yes. Posts within a 2 km radius, 24-hour Stories + highlights, video posts, Reels + filters, comments & replies, follow, saved posts, global search, referrals, live shopping (real-time comments, pinned products, flash sales, vouchers, guests, comment moderation), and live streaming.'),
    array('Is ByDerr safe for transactions?', 'ByDerr calculates order distance and duration on the server, blocks fake GPS, verifies identities and businesses, encrypts message bodies & local cache, and offers E2EE Secret Chat for text, images, and files.'),
    array('What about payments & server status today?', 'ByDerr is integrated with a payment gateway for VA, QRIS, and e-wallets. Channel integration/activation, fees, and refunds are still being refined, so some flows are handled manually. The current server is sufficient for the early stage and will be upgraded for larger scale.'),
    array('Can ByDerr be opened in a desktop browser?', 'Yes. Open app.byderr.com in a desktop browser (Chrome, Edge, Firefox, Safari), then log in by scanning the QR from the ByDerr Android app. Chat, calls, maps, business, orders, and reports are available on the web. Web & Android are available now; iOS, macOS, Windows, and Linux are in development.'),
);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#04110e">
    <title>ByDerr — Chat, Calls, Local Business Map, Free Cashier &amp; UMKM App</title>
    <meta name="description" content="<?php echo html_escape($app_description); ?>">
    <meta name="keywords" content="<?php echo html_escape($app_keywords); ?>">
    <meta property="og:title" content="ByDerr — Chat, Calls, Local Business Map, Free Cashier &amp; UMKM App">
    <meta property="og:description" content="An all-in-one app for chat &amp; calls, local business maps, ordering, free cashier, and UMKM business management: stock, multi-outlet, reports, tax invoices, live shopping.">
    <meta property="og:type" content="website">
    <link rel="canonical" href="<?php echo html_escape($base_url); ?>/">
    <meta name="robots" content="index,follow">
    <?php $google_verification = trim((string) getenv('GOOGLE_SITE_VERIFICATION')); if ($google_verification !== ''): ?>
    <meta name="google-site-verification" content="<?php echo html_escape($google_verification); ?>">
    <?php endif; ?>
    <link rel="icon" type="image/png" href="/assets/brand_app_icon.png?v=2">
    <meta property="og:locale" content="en_US">
    <meta property="og:site_name" content="ByDerr">
    <meta property="og:url" content="<?php echo html_escape($base_url); ?>/">
    <meta property="og:image" content="<?php echo html_escape($og_image_url); ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="ByDerr — Chat, Calls, Local Business Map, Free Cashier &amp; UMKM App">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="ByDerr — Chat, Calls, Local Business Map, Free Cashier &amp; UMKM App">
    <meta name="twitter:description" content="An all-in-one app for chat &amp; calls, local business maps, ordering, free cashier, and UMKM business management: stock, multi-outlet, reports, tax invoices, live shopping.">
    <meta name="twitter:image" content="<?php echo html_escape($og_image_url); ?>">
    <script type="application/ld+json"><?php echo json_encode(array(
        '@context' => 'https://schema.org',
        '@type' => 'MobileApplication',
        'name' => 'ByDerr',
        'alternateName' => 'ByDerr Business & UMKM App',
        'operatingSystem' => 'Android, iOS, Web, macOS, Windows, Linux',
        'applicationCategory' => 'BusinessApplication',
        'applicationSubCategory' => 'Business, UMKM, Ride Hailing, Stall, Free POS',
        'description' => $app_description,
        'keywords' => 'business app, UMKM app, ride hailing, online stall, free cashier, courier, driver, local shopping, local business map',
        'featureList' => array(
            'Complete chat app and WhatsApp replacement: voice & video calls, group live location, E2EE Secret Chat',
            'Free offline cashier with Bluetooth thermal receipts, split bill, and shift reports',
            'UMKM business menu: catalog, multi-outlet, stock, staff, booking, loyalty, promos, vouchers',
            'Local business map, routes, traffic, offline maps, and voice navigation',
            'Chat-based ordering, auto courier matching, multi-order route plan, delivery proof',
            'Sales, profit, tax reports, tax invoices, and PDF/CSV export',
            '2 km radius posts, Stories, Reels, live shopping, and referrals',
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
        <nav id="primary-navigation" aria-label="Main navigation" class="absolute left-0 right-0 top-full hidden border-b border-white/10 bg-[#04110e] px-4 py-3 shadow-2xl md:static md:block md:border-0 md:bg-transparent md:p-0 md:shadow-none">
            <ul class="flex flex-col gap-1 md:flex-row md:items-center md:gap-0.5">
                <li><a class="nav-link text-emerald-300" href="/">Home</a></li>
                <li><a class="nav-link" href="#cara-order">How to Order</a></li>
                <li><a class="nav-link" href="#aplikasi">App</a></li>
                <li><a class="nav-link" href="#fitur">Features</a></li>
                <li><a class="nav-link" href="#umkm">For UMKM</a></li>
                <li><a class="nav-link" href="#keamanan">Security</a></li>
                <li><a class="nav-link" href="#faq">FAQ</a></li>
                <li><a class="nav-link" href="/contact">Contact</a></li>
            </ul>
        </nav>
        <div class="flex items-center gap-2">
            <a href="https://app.byderr.com" target="_blank" rel="noopener" class="hidden whitespace-nowrap items-center gap-1.5 rounded-full border border-white/20 px-4 py-2 text-xs font-semibold text-slate-100 transition hover:border-emerald-300/60 hover:bg-white/5 md:inline-flex">
                Open Web App
            </a>
            <a href="/api/v1/app/download" class="hidden whitespace-nowrap items-center gap-1.5 rounded-full bg-emerald-500 px-4 py-2 text-xs font-bold text-emerald-950 transition hover:bg-emerald-400 sm:inline-flex">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0 4-4m-4 4-4-4M5 21h14"/></svg>
                Download APK
            </a>
            <button id="menu-toggle" type="button" class="inline-flex items-center justify-center rounded-lg border border-white/15 p-2 text-slate-200 hover:bg-white/10 md:hidden" aria-label="Open navigation" aria-controls="primary-navigation" aria-expanded="false">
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
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span> Business App · UMKM · Ride · Stall · Free Cashier
                </span>
                <h1 class="mt-4 text-4xl font-bold leading-[1.06] tracking-tight text-white sm:text-5xl lg:text-[3.25rem]">Discover what's around you.<br><span class="bg-gradient-to-r from-emerald-300 via-teal-200 to-sky-300 bg-clip-text text-transparent">Trust the people around you.</span></h1>
                <p class="mt-4 text-sm font-semibold text-emerald-200 sm:text-base">ByDerr is a business & UMKM app for stalls, rides, couriers, and services — with a free cashier, nearby business map, ordering, and sales reports.</p>
                <p class="mt-3 text-sm leading-7 text-slate-300 sm:text-base">Chat, voice &amp; video calls, maps, and orders in one app. <strong class="font-semibold text-white">Verified identities and businesses</strong>, server-calculated order distance, and fake location blocked.</p>
                <div class="mt-6 flex flex-col gap-2.5 sm:flex-row">
                    <a href="/api/v1/app/download" class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-full bg-emerald-500 px-6 py-3 text-sm font-bold text-emerald-950 glow transition hover:-translate-y-0.5 hover:bg-emerald-400">
                        Download app
                        <?php if ($app_version !== ''): ?><span class="rounded-full bg-emerald-900/20 px-2 py-0.5 text-[11px] font-bold">v<?php echo html_escape($app_version); ?></span><?php endif; ?>
                    </a>
                    <a href="https://app.byderr.com" target="_blank" rel="noopener" class="inline-flex items-center justify-center rounded-full border border-emerald-400/40 bg-emerald-400/10 px-6 py-3 text-sm font-semibold text-emerald-100 transition hover:border-emerald-300/70 hover:bg-emerald-400/20">Open Web App</a>
                    <a href="#cara-order" class="inline-flex items-center justify-center whitespace-nowrap rounded-full border border-white/15 px-6 py-3 text-sm font-semibold text-slate-200 transition hover:border-white/30 hover:bg-white/5">See how to order</a>
                </div>
                <div class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-1.5 text-xs text-slate-400">
                    <span class="inline-flex items-center gap-1.5"><span class="text-emerald-300">✓</span> Free for users &amp; UMKM</span><span class="inline-flex items-center gap-1.5"><span class="text-emerald-300">✓</span> Safe &amp; verified orders</span><span class="inline-flex items-center gap-1.5"><span class="text-emerald-300">✓</span> Web &amp; Android</span><span class="inline-flex items-center gap-1.5"><span class="text-emerald-300">✓</span> 16 languages</span>
                </div>
            </div>

            <div class="relative mx-auto w-full max-w-[320px]">
                <div class="absolute inset-6 -z-10 rounded-[3rem] bg-emerald-400/25 blur-3xl" aria-hidden="true"></div>
                <div class="relative mx-auto w-[260px] overflow-hidden rounded-[2.4rem] border-[8px] border-slate-800 bg-slate-950 phone-shell">
                    <img src="/assets/app/map.webp?v=3" alt="ByDerr map preview" class="w-full object-cover object-top" style="height:540px" width="720" height="1640" fetchpriority="high">
                </div>
                <div class="absolute -left-2 top-16 hidden rounded-xl border border-emerald-400/25 bg-[#071a16]/95 px-3 py-2 text-xs shadow-xl backdrop-blur sm:block">
                    <p class="font-semibold text-white">Driver 172 m away</p>
                    <p class="text-[10px] text-emerald-300">Ready for pickup</p>
                </div>
                <div class="absolute -right-2 bottom-24 hidden rounded-xl border border-white/10 bg-[#071a16]/95 px-3 py-2 text-xs shadow-xl backdrop-blur sm:block">
                    <p class="font-semibold text-white">Order lands in chat</p>
                    <p class="text-[10px] text-slate-400">Negotiate &amp; pay</p>
                </div>
                <div class="absolute -left-3 bottom-10 hidden rounded-xl border border-white/10 bg-[#071a16]/95 px-3 py-2 text-xs shadow-xl backdrop-blur sm:block">
                    <p class="font-semibold text-white">Free cashier</p>
                    <p class="text-[10px] text-slate-400">Receipts &amp; reports</p>
                </div>
            </div>
        </div>
    </section>

    <section class="border-y border-white/10 bg-white/[.03]" aria-label="Summary">
        <div class="mx-auto grid max-w-6xl gap-3 px-4 py-4 sm:grid-cols-2 sm:px-6 lg:grid-cols-4">
            <?php foreach (array(
                array('Chat + calls — WhatsApp replacement', 'Complete chat, voice/video calls, group live location, E2EE.'),
                array('Maps, routes &amp; nearby orders', 'Find nearby drivers/businesses, calculate routes + ETA, order &amp; track.'),
                array('Free cashier + business tools', 'Offline POS, multi-outlet, stock, staff, booking, loyalty, promos.'),
                array('Safe orders &amp; payments', 'Server-calculated distance, fake GPS blocked, identity verification.'),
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
            <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-300">Who is ByDerr for?</p>
            <h2 id="untuk-siapa-heading" class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">What do you want to do today?</h2>
            <p class="mt-2 text-sm leading-6 text-slate-400">One app to book a ride or courier, shop at nearby stalls, and sell online with a free cashier.</p>
        </div>
        <div class="mt-6 grid gap-4 md:grid-cols-3">
            <article class="soft-card flex flex-col rounded-2xl border border-white/10 p-5 transition hover:border-emerald-400/30">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-400/10 text-emerald-300" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 17h14M7 17a5 5 0 0 1 10 0M12 6v3M4 11l2 1M20 11l-2 1"/></svg>
                </span>
                <h3 class="mt-3 text-lg font-bold text-white">Ride &amp; courier order</h3>
                <p class="mt-1.5 text-sm leading-6 text-slate-400">Pick the nearest driver or courier on the map. Set your destination, review the estimate, then negotiate and pay in chat.</p>
                <ul class="mt-3 grid gap-1.5 text-xs leading-5 text-slate-300"><li class="flex gap-1.5"><span class="mt-0.5 text-emerald-300">✓</span><span>Motorcycle, car, food &amp; parcel couriers</span></li><li class="flex gap-1.5"><span class="mt-0.5 text-emerald-300">✓</span><span>Distance, duration &amp; initial price estimate</span></li><li class="flex gap-1.5"><span class="mt-0.5 text-emerald-300">✓</span><span>Pay via VA, QRIS, or e-wallet</span></li></ul>
                <a href="#cara-order" class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-300 hover:text-emerald-200">See how to order <span aria-hidden="true">→</span></a>
            </article>
            <article class="soft-card flex flex-col rounded-2xl border border-white/10 p-5 transition hover:border-emerald-400/30">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-400/10 text-emerald-300" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16v13H4zM7 7V5a5 5 0 0 1 10 0v2"/></svg>
                </span>
                <h3 class="mt-3 text-lg font-bold text-white">Shop nearby</h3>
                <p class="mt-1.5 text-sm leading-6 text-slate-400">Find stalls, shops, catering, or services on the map. Order, then pick it up yourself or have it delivered.</p>
                <ul class="mt-3 grid gap-1.5 text-xs leading-5 text-slate-300"><li class="flex gap-1.5"><span class="mt-0.5 text-emerald-300">✓</span><span>Local stalls &amp; UMKM around you</span></li><li class="flex gap-1.5"><span class="mt-0.5 text-emerald-300">✓</span><span>Pickup or delivery</span></li><li class="flex gap-1.5"><span class="mt-0.5 text-emerald-300">✓</span><span>Product ratings &amp; reviews</span></li></ul>
                <a href="#aplikasi" class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-300 hover:text-emerald-200">See preview <span aria-hidden="true">→</span></a>
            </article>
            <article class="soft-card flex flex-col rounded-2xl border border-white/10 p-5 transition hover:border-emerald-400/30">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-400/10 text-emerald-300" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19V9l8-5 8 5v10M9 19v-5h6v5"/></svg>
                </span>
                <h3 class="mt-3 text-lg font-bold text-white">Sell &amp; run your business</h3>
                <p class="mt-1.5 text-sm leading-6 text-slate-400">Create a free business account, appear on the map, take orders, and record every transaction with an offline cashier.</p>
                <ul class="mt-3 grid gap-1.5 text-xs leading-5 text-slate-300"><li class="flex gap-1.5"><span class="mt-0.5 text-emerald-300">✓</span><span>Free cashier + thermal receipts</span></li><li class="flex gap-1.5"><span class="mt-0.5 text-emerald-300">✓</span><span>Stock, multi-outlet, staff &amp; shifts</span></li><li class="flex gap-1.5"><span class="mt-0.5 text-emerald-300">✓</span><span>Sales reports &amp; tax invoices</span></li></ul>
                <a href="#umkm" class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-300 hover:text-emerald-200">Explore business features <span aria-hidden="true">→</span></a>
            </article>
        </div>
    </section>

    <section id="cara-order" class="border-y border-white/10 bg-white/[.02] py-10 sm:py-14" aria-labelledby="cara-order-heading">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="max-w-2xl">
                <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-300">Order via Map flow</p>
                <h2 id="cara-order-heading" class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">How to order via map — 8 easy steps.</h2>
                <p class="mt-2 text-sm leading-6 text-slate-400">From finding a driver to paying and rating. Everything is recorded neatly in chat — no app-hopping needed.</p>
            </div>
            <div class="mt-6 grid gap-8 lg:grid-cols-[1.05fr_.95fr] lg:items-start">
                <div>
                    <ol class="grid gap-4 sm:grid-cols-2 lg:grid-cols-1">
                    <li class="flex gap-3">
                        <span class="mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-400/15 text-xs font-bold text-emerald-300">1</span>
                        <div><p class="text-sm font-bold text-white">Open Map &amp; pick a driver</p><p class="mt-0.5 text-xs leading-5 text-slate-400">Tap a nearby driver or business pin on the map, then tap Order.</p></div>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-400/15 text-xs font-bold text-emerald-300">2</span>
                        <div><p class="text-sm font-bold text-white">Set pickup &amp; destination</p><p class="mt-0.5 text-xs leading-5 text-slate-400">Search an address, tap the map, or use your location. Distance &amp; ETA appear instantly.</p></div>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-400/15 text-xs font-bold text-emerald-300">3</span>
                        <div><p class="text-sm font-bold text-white">Review route &amp; estimate</p><p class="mt-0.5 text-xs leading-5 text-slate-400">Check the route, distance, duration, and initial price, then tap Order driver.</p></div>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-400/15 text-xs font-bold text-emerald-300">4</span>
                        <div><p class="text-sm font-bold text-white">Order enters chat</p><p class="mt-0.5 text-xs leading-5 text-slate-400">Your order is recorded neatly in chat — chat with the driver and follow the status.</p></div>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-400/15 text-xs font-bold text-emerald-300">5</span>
                        <div><p class="text-sm font-bold text-white">Negotiate the price</p><p class="mt-0.5 text-xs leading-5 text-slate-400">Accept the driver’s offer or send a counter offer directly from chat.</p></div>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-400/15 text-xs font-bold text-emerald-300">6</span>
                        <div><p class="text-sm font-bold text-white">Driver accepts &amp; drives</p><p class="mt-0.5 text-xs leading-5 text-slate-400">Watch the status update in chat and open Route anytime for the live map.</p></div>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-400/15 text-xs font-bold text-emerald-300">7</span>
                        <div><p class="text-sm font-bold text-white">Pay in the app</p><p class="mt-0.5 text-xs leading-5 text-slate-400">Choose VA, QRIS, or e-wallet. Payment status is confirmed by the server.</p></div>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-400/15 text-xs font-bold text-emerald-300">8</span>
                        <div><p class="text-sm font-bold text-white">Finish &amp; rate the driver</p><p class="mt-0.5 text-xs leading-5 text-slate-400">Payment is recorded in chat, then rate your driver with stars and a review.</p></div>
                    </li>
                    </ol>
                    <div class="mt-6 flex flex-wrap gap-2.5">
                        <a href="/api/v1/app/download" class="inline-flex items-center justify-center rounded-full bg-emerald-500 px-5 py-2.5 text-sm font-bold text-emerald-950 transition hover:bg-emerald-400">Try ordering now</a>
                        <a href="https://app.byderr.com" target="_blank" rel="noopener" class="inline-flex items-center justify-center rounded-full border border-white/20 px-5 py-2.5 text-sm font-semibold text-slate-100 transition hover:border-emerald-300/60 hover:bg-white/5">Open Web App</a>
                    </div>
                </div>
                <div class="relative">
                    <div class="absolute -inset-4 -z-10 rounded-[2rem] bg-emerald-400/10 blur-2xl" aria-hidden="true"></div>
                    <figure class="overflow-hidden rounded-2xl border border-white/10 bg-[#071a16] p-2.5">
                        <img src="/assets/app/how-to-order-en.webp?v=1" alt="How to order via map in ByDerr infographic" class="w-full rounded-xl" style="aspect-ratio:1080/2200" loading="lazy" width="1080" height="2200">
                        <figcaption class="mt-2.5 px-1 pb-1 text-xs text-slate-400">Visual 8-step guide — save or share it with friends who are new to ByDerr.</figcaption>
                    </figure>
                </div>
            </div>
        </div>
    </section>

    <section id="aplikasi" class="mx-auto max-w-6xl scroll-mt-20 px-4 py-10 sm:px-6 sm:py-14">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div class="max-w-2xl">
                <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-300">App preview</p>
                <h2 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">A quick look inside ByDerr.</h2>
                <p class="mt-2 text-sm leading-6 text-slate-400">Maps with business & address search and type filters, chats with call history and voice notes, business orders, compact sales reports with charts and PDF/CSV export, 2 km radius posts, Stories/Reels, and live shopping.</p>
            </div>
        </div>
        <div class="mt-6 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3">
            <?php foreach (array(
                array('/assets/app/map.webp?v=3', 'ByDerr business map', 'Find businesses on the map', 'Search businesses or addresses, filter by business type, save favorites, then open the route.'),
                array('/assets/app/chat.webp?v=3', 'ByDerr chat list and call history', 'Chat &amp; calls', 'Messages, voice notes, photos, files, voice/video calls, and call history in chat.'),
                array('/assets/app/business.webp?v=3', 'ByDerr business orders list', 'Manage business orders', 'Chat &amp; marketplace orders in one list, status filters, and quick Route/Chat actions.'),
                array('/assets/app/report.webp?v=3', 'ByDerr business report', 'Compact business reports', 'Balance, summary, revenue chart, profit, order status, busy hours, top products, PDF/CSV.'),
                array('/assets/app/post.webp?v=3', 'ByDerr 2 km radius posts', 'Posts within 2 km', 'Posts from personal/business accounts reach nearby users; with Stories, video posts, Reels + filters, comments, follow, and saved posts.'),
                array('/assets/app/live.webp?v=4', 'ByDerr live streaming screen', 'Live streaming (host)', 'Host view while live: connection status, viewers, duration, comment moderation, camera/mic controls, real-time comments, pinned products, flash sale, vouchers, guests, and moderation.'),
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
                <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-300">Key features</p>
                <h2 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">Everything your business & neighbors need.</h2>
                <p class="mt-2 text-sm leading-6 text-slate-400">From chat & calls and maps to a free cashier, tax reports, and live shopping — all in one app.</p>
            </div>
            <div class="mt-6 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                <?php
                $features = array(
                    array(
                        'title' => 'Chat, calls &amp; live location — WhatsApp replacement',
                        'span' => 'lg:col-span-2',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 5h16v10H9l-5 4V5Z"/><path stroke-linecap="round" d="M8 9h8M8 12h5"/>',
                        'bullets' => array(
                            'Private, group &amp; business chats: text, photos, videos, files, voice notes, locations, contacts, stickers, GIFs, polls, reply, reactions, pin, edit, delete, archive, search.',
                            '1:1 and group voice &amp; video calls, screen sharing, PiP, scheduled calls + reminders, call recording, and call logs.',
                            'Real-time group live location with countdown, member map, and location details.',
                            'Full E2EE Secret Chat (text, images, files, voice notes) with multi-device recovery key, automatic key restore, security warnings, scheduled messages, translation, and offline queue.',
                        ),
                    ),
                    array(
                        'title' => 'Maps, routes &amp; nearby',
                        'span' => '',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-6 7-12a7 7 0 1 0-14 0c0 6 7 12 7 12Z"/><circle cx="12" cy="9" r="2.5"/>',
                        'text' => 'Every registered business appears on the map. Search businesses/addresses, view areas, favorites, calculate routes + ETA, avoid tolls, add stops/waypoints, check traffic, offline maps &amp; voice navigation.',
                    ),
                    array(
                        'title' => 'Free cashier &amp; business reports',
                        'span' => '',
                        'icon' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path stroke-linecap="round" d="M8 7h8M8 11h8M8 15h4"/>',
                        'text' => 'Offline POS: cart, split bill, held orders, void, shift reports, Bluetooth thermal receipts. Sales report, commission, expenses, tax, net profit, analytics, PDF/CSV export, and tax invoices + tax ID.',
                    ),
                    array(
                        'title' => 'Complete business menu',
                        'span' => 'lg:col-span-2',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16v13H4zM7 7V5a5 5 0 0 1 10 0v2"/>',
                        'bullets' => array(
                            'Product/service catalog: price, discount, stock, SKU, category, variants, opening hours, photos, and service duration.',
                            'Multi-outlet: per-outlet price &amp; stock, stock transfer, stock opname, stock movements.',
                            'Staff &amp; operations: owner/manager/cashier/courier roles, granular permissions, commission, attendance &amp; shifts, activity logs.',
                            'Booking/appointments, loyalty (points, tiers, cashback), promos, vouchers, promo codes, and business announcement channels.',
                            'Table QR self-order + kitchen display, suppliers, purchase orders, recipe/BOM + per-menu COGS, payroll &amp; geofenced attendance, business webhooks + partner API keys, chat auto-replies, affiliates, and stock forecast.',
                            'Local community events &amp; tickets: create events, online paid tickets via VA/QRIS/e-wallet, unique ticket codes, manage attendees, and check in tickets by code, and event reminders.',
                        ),
                    ),
                    array(
                        'title' => 'Orders, couriers &amp; delivery',
                        'span' => '',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 7h12v9H3zM15 10h4l2 3v3h-6z"/><circle cx="7" cy="18" r="2"/><circle cx="18" cy="18" r="2"/>',
                        'text' => 'Order from chat, map, or catalog; price negotiation; pickup, delivery, or internal delivery; delivery fee estimate; auto courier matching to the nearest driver; multi-order route plan; OTP/photo/signature delivery proof; disputes/refunds; ratings &amp; product reviews.',
                    ),
                    array(
                        'title' => 'Social, live shopping &amp; referrals',
                        'span' => '',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16v12H4zM8 10l3 2-3 2v-4Z"/>',
                        'text' => '2 km radius posts, 24-hour Stories + highlights, video posts, Reels + filters, comments, follow, save posts, global search, referrals/invite friends, live shopping (real-time comments, pinned products, flash sales, vouchers, guests, moderation).',
                    ),
                    array(
                        'title' => 'Verification, privacy &amp; security',
                        'span' => 'lg:col-span-2',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 3l8 3v5c0 5-3.5 8-8 10-4.5-2-8-5-8-10V6l8-3Z"/><path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4"/>',
                        'bullets' => array(
                            'Green badge for verified identities &amp; businesses; STNK, vehicle photo, and selfie for drivers/couriers.',
                            'Message bodies in the database and local cache are AES-256-GCM encrypted; E2EE Secret Chat for text, images, and files.',
                            'Refresh tokens rotate; reusing an old token revokes all sessions.',
                            'Order distance &amp; duration calculated on the server; fake GPS blocked for 24 hours; documents audited and auto-deleted.',
                            'App 2FA + backup codes, payout account security OTP, Safety Center (SOS, emergency contacts, trip sharing), automatic content moderation, and in-app support tickets.',
                        ),
                    ),
                    array(
                        'title' => 'Multi-platform &amp; 16 languages',
                        'span' => '',
                        'icon' => '<rect x="3" y="5" width="18" height="12" rx="2"/><path stroke-linecap="round" d="M8 21h8M12 17v4"/>',
                        'text' => 'Available on the web at byderr.com and on Android; development for iOS, macOS, Windows, and Linux continues. Supports 16 languages, light/dark mode, phone &amp; tablet layouts, plus local events &amp; tickets near you.',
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
                <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-300">For UMKM &amp; small businesses</p>
                <h2 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">Stall &amp; UMKM app: sell from anywhere, get discovered by people nearby.</h2>
                <p class="mt-3 text-sm leading-7 text-slate-300">Stalls, street vendors, home catering, service businesses, and small shops — use ByDerr as your business app and free cashier to reach buyers who are actually nearby.</p>
                <ul class="mt-5 grid gap-2.5 text-sm text-slate-300 sm:grid-cols-2">
                    <?php foreach (array(
                        array('Appear on the map', 'Buyers see your business, type, and distance.'),
                        array('Free cashier &amp; receipts', 'Offline POS, split bill, Bluetooth thermal receipts.'),
                        array('Multi-outlet &amp; staff', 'Per-outlet price/stock, stock transfer, opname, staff permissions.'),
                        array('Reports &amp; tax invoices', 'Revenue, profit, tax, PDF/CSV export, tax ID.'),
                        array('Booking, promos &amp; loyalty', 'Appointments, vouchers, points, tiers, cashback.'),
                        array('2 km radius &amp; live', 'Local posts, live shopping, flash sales, referrals.'),
                    ) as $benefit): ?>
                        <li class="flex gap-2"><span class="mt-0.5 font-bold text-emerald-300">✓</span><span><strong class="text-white"><?php echo $benefit[0]; ?>.</strong> <?php echo $benefit[1]; ?></span></li>
                    <?php endforeach; ?>
                </ul>
                <a href="/api/v1/app/download" class="mt-6 inline-flex items-center justify-center rounded-full bg-emerald-500 px-5 py-2.5 text-sm font-bold text-emerald-950 transition hover:bg-emerald-400">Start selling for free</a>
            </div>
            <div class="relative">
                <div class="absolute -inset-4 -z-10 rounded-[2rem] bg-emerald-400/10 blur-2xl" aria-hidden="true"></div>
                <div class="overflow-hidden rounded-2xl border border-white/10 bg-[#071a16] p-2.5">
                    <img src="/assets/app/report.webp?v=3" alt="ByDerr business report" class="w-full rounded-xl object-cover object-top" style="aspect-ratio:9/12" loading="lazy" width="720" height="1640">
                    <div class="mt-2.5 flex items-center justify-between rounded-xl bg-white/[.04] px-3 py-2.5">
                        <div><p class="text-sm font-bold text-white">Business order report</p><p class="text-xs text-slate-400">Balance, summary, revenue chart &amp; PDF/CSV export</p></div>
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
                    <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-300">Trust &amp; security</p>
                    <h2 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">Safe orders, clear identities.</h2>
                    <p class="mt-3 text-sm leading-7 text-slate-300">We don't just show a badge. Every order is calculated on the server, every document is audited, and location or destination abuse can be acted on.</p>
                    <a href="/terms" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-emerald-300 underline decoration-emerald-400/40 underline-offset-4 hover:text-emerald-200">Read Terms &amp; Conditions</a>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <?php foreach (array(
                        array('Server-calculated distance', 'Routes and duration are calculated by the backend, not the app. Mismatched distances are flagged.'),
                        array('Anti fake GPS', 'Mock location or unnatural jumps → driver blocked from taking orders for 24 hours.'),
                        array('Audited documents', 'Every admin view of STNK/ID is logged. Documents are auto-deleted after 90/30/180 days.'),
                        array('Report destination', 'Drivers can reject a mismatched destination; reports are recorded for review.'),
                        array('Encrypted storage', 'Message bodies in the database and local cache on the phone are AES-256-GCM encrypted.'),
                        array('Secure sessions', 'Refresh tokens rotate every time; reusing an old token revokes all sessions.'),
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

    <section class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-12" aria-label="How to start">
        <div class="grid gap-3 sm:grid-cols-3">
            <?php foreach (array(
                array('01', 'Download &amp; sign up', 'Create an account with your email, then complete your profile.'),
                array('02', 'Verify (optional)', 'Identity for a personal badge; STNK & vehicle for a driver business account.'),
                array('03', 'Connect', 'Chat, call, and discover businesses around you.'),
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
            <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-300">Frequently asked questions</p>
            <h2 id="faq-heading" class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">ByDerr FAQ</h2>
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

    <section class="mx-auto max-w-6xl px-4 py-6 sm:px-6" aria-label="Advertisement">
        <div class="rounded-2xl border border-white/10 bg-white/[.02] p-3 sm:p-4">
            <p class="mb-2 text-[10px] font-semibold uppercase tracking-[.16em] text-slate-500">Advertisement</p>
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
                    <h2 class="text-xl font-bold text-white sm:text-2xl">Ready to discover what's around you?</h2>
                    <p class="mt-1 text-sm text-slate-300">Download ByDerr for Android<?php if ($app_version !== ''): ?> · v<?php echo html_escape($app_version); ?><?php endif; ?><?php if ($app_size_label !== ''): ?> · <?php echo html_escape($app_size_label); ?><?php endif; ?>.</p>
                </div>
            </div>
            <div class="flex shrink-0 flex-wrap gap-2.5">
                <a href="https://app.byderr.com" target="_blank" rel="noopener" class="rounded-full border border-white/20 px-6 py-3 text-sm font-semibold text-slate-100 transition hover:border-emerald-300/60 hover:bg-white/5">Open Web App</a>
                <a href="/linux" class="rounded-full border border-white/20 px-6 py-3 text-sm font-semibold text-slate-100 transition hover:border-emerald-300/60 hover:bg-white/5">Linux</a>
                <a href="/api/v1/app/download" class="rounded-full bg-emerald-500 px-6 py-3 text-sm font-bold text-emerald-950 transition hover:bg-emerald-400">Download APK</a>
            </div>
        </div>
    </section>
</main>

<footer class="border-t border-white/10">
    <div class="mx-auto grid max-w-6xl gap-6 px-4 py-7 text-sm text-slate-400 sm:px-6 md:grid-cols-[1.2fr_1fr]">
        <div>
            <div class="flex items-center gap-2"><img src="/assets/brand_app_icon.png?v=2" alt="" class="h-7 w-7 rounded-lg"><span class="brand-wordmark font-semibold text-white">ByDerr</span></div>
            <p class="mt-2 max-w-sm text-xs leading-5 text-slate-500">Chat &amp; calls, local business maps, free cashier, and UMKM business management for people around you. A product of PT. Dreamcaster Technology.</p>
        </div>
        <nav aria-label="Footer" class="md:justify-self-end">
            <ul class="flex flex-wrap gap-x-5 gap-y-2 text-xs">
                <li><a class="transition hover:text-white" href="/">Home</a></li>
                <li><a class="transition hover:text-white" href="https://app.byderr.com" target="_blank" rel="noopener">Web App</a></li>
                <li><a class="transition hover:text-white" href="#aplikasi">App</a></li>
                <li><a class="transition hover:text-white" href="/features">Features</a></li>
                <li><a class="transition hover:text-white" href="/about">About</a></li>
                <li><a class="transition hover:text-white" href="#umkm">UMKM</a></li>
                <li><a class="transition hover:text-white" href="#faq">FAQ</a></li>
                <li><a class="transition hover:text-white" href="/privacy">Privacy Policy</a></li>
            <li><a class="transition hover:text-white" href="/safety">Safety</a></li>
                <li><a class="transition hover:text-white" href="/cookies">Cookie Policy</a></li>
            <li><a class="transition hover:text-white" href="/linux">Linux</a></li>
                <li><a class="transition hover:text-white" href="/terms">Terms &amp; Conditions</a></li>
                <li><a class="transition hover:text-white" href="/refund">Refund Policy</a></li>
                <li><a class="transition hover:text-white" href="/product-policy">Product Policy</a></li>
                <li><a class="transition hover:text-white" href="/contact">Contact</a></li>
            </ul>
        </nav>
        <div class="text-xs text-slate-500 md:col-span-2 md:flex md:items-center md:justify-between">
            <p>© <?php echo date('Y'); ?> <strong class="font-semibold text-slate-300">PT. Dreamcaster Technology</strong>. All rights reserved.</p>
            <p class="mt-1 md:mt-0">ByDerr is a product of PT. Dreamcaster Technology.</p>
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
