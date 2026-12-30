<?php
$lang = isset($lang) && $lang === 'en' ? 'en' : 'id';
$is_en = $lang === 'en';
$nav_items = array(
    array('label' => $is_en ? 'Home' : 'Beranda', 'url' => '/', 'page' => 'home'),
    array('label' => 'Web App', 'url' => 'https://app.byderr.com', 'page' => ''),
    array('label' => $is_en ? 'App' : 'Aplikasi', 'url' => '/#aplikasi', 'page' => ''),
    array('label' => $is_en ? 'Features' : 'Fitur', 'url' => '/features', 'page' => 'features'),
    array('label' => $is_en ? 'For UMKM' : 'Untuk UMKM', 'url' => '/#umkm', 'page' => ''),
    array('label' => $is_en ? 'Security' : 'Keamanan', 'url' => '/#keamanan', 'page' => ''),
    array('label' => $is_en ? 'Contact' : 'Kontak', 'url' => '/contact', 'page' => 'contact'),
);
?>
<!doctype html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#080d1b">
    <title><?php echo html_escape($page_title); ?> — <?php echo html_escape($web_name); ?></title>
    <?php
    $seo_description = isset($page_description) ? (string) $page_description : '';
    $seo_canonical = isset($page_canonical) ? (string) $page_canonical : rtrim((string) config_item('base_url'), '/') . '/';
    $seo_image = isset($page_image) ? (string) $page_image : rtrim((string) config_item('base_url'), '/') . '/assets/og-image.jpg?v=1';
    $seo_logo = rtrim((string) config_item('base_url'), '/') . '/assets/brand_app_icon.png?v=2';
    $seo_robots = isset($page_robots) ? (string) $page_robots : 'index,follow';
    $seo_keywords = isset($page_keywords) ? (string) $page_keywords : '';
    $seo_org = array(
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => $web_name,
        'url' => rtrim((string) config_item('base_url'), '/') . '/',
        'logo' => $seo_logo,
        'description' => 'ByDerr menghubungkan warga sekitar lewat chat, panggilan, peta, dan order aman.',
    );
    ?>
    <meta name="description" content="<?php echo html_escape($seo_description); ?>">
    <?php if ($seo_keywords !== ''): ?><meta name="keywords" content="<?php echo html_escape($seo_keywords); ?>"><?php endif; ?>
    <meta name="robots" content="<?php echo html_escape($seo_robots); ?>">
    <?php $google_verification = trim((string) getenv('GOOGLE_SITE_VERIFICATION')); if ($google_verification !== ''): ?>
    <meta name="google-site-verification" content="<?php echo html_escape($google_verification); ?>">
    <?php endif; ?>
    <meta name="author" content="<?php echo html_escape($web_name); ?>">
    <link rel="canonical" href="<?php echo html_escape($seo_canonical); ?>">
    <link rel="icon" type="image/png" href="/assets/brand_app_icon.png?v=2">
    <meta property="og:locale" content="<?php echo $is_en ? 'en_US' : 'id_ID'; ?>">
    <meta property="og:site_name" content="<?php echo html_escape($web_name); ?>">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?php echo html_escape($page_title . ' — ' . $web_name); ?>">
    <meta property="og:description" content="<?php echo html_escape($seo_description); ?>">
    <meta property="og:url" content="<?php echo html_escape($seo_canonical); ?>">
    <meta property="og:image" content="<?php echo html_escape($seo_image); ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo html_escape($page_title . ' — ' . $web_name); ?>">
    <meta name="twitter:description" content="<?php echo html_escape($seo_description); ?>">
    <meta name="twitter:image" content="<?php echo html_escape($seo_image); ?>">
    <script type="application/ld+json"><?php echo json_encode($seo_org, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?></script>
    <?php if (isset($current_page) && $current_page === 'home'): ?>
    <script type="application/ld+json"><?php echo json_encode(array(
        '@context' => 'https://schema.org',
        '@type' => 'MobileApplication',
        'name' => $web_name,
        'operatingSystem' => 'Android, iOS, Web',
        'applicationCategory' => 'SocialNetworkingApplication',
        'description' => $seo_description,
        'offers' => array('@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'IDR'),
        'downloadUrl' => rtrim((string) config_item('base_url'), '/') . '/api/v1/app/download',
    ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?></script>
    <?php endif; ?>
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
        body { font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        ::selection { background: rgba(16, 185, 129, .35); color: #fff; }
        @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } *, *::before, *::after { animation-duration: .01ms !important; transition-duration: .01ms !important; } }
    </style>
    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-5680796902898091" crossorigin="anonymous"></script>
</head>
<body class="min-h-screen bg-[#04110e] text-slate-100 antialiased">
<header class="sticky top-0 z-50 border-b border-white/10 bg-[#04110e]/85 backdrop-blur-xl">
    <div class="mx-auto flex max-w-6xl items-center justify-between px-5 py-3 sm:px-8">
        <a href="/" class="flex items-center gap-3 rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400" aria-label="<?php echo html_escape($web_name); ?> home">
            <img src="/assets/brand_app_icon.png?v=2" alt="" class="h-10 w-10 rounded-xl object-contain">
            <span class="brand-wordmark text-lg tracking-tight text-white"><?php echo html_escape($web_name); ?></span>
        </a>
        <button id="menu-toggle" type="button" class="inline-flex items-center justify-center rounded-lg border border-white/15 p-2 text-slate-200 hover:bg-white/10 md:hidden" aria-label="<?php echo $is_en ? 'Open navigation' : 'Buka navigasi'; ?>" aria-controls="primary-navigation" aria-expanded="false">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" /></svg>
        </button>
        <nav id="primary-navigation" aria-label="<?php echo $is_en ? 'Main navigation' : 'Navigasi utama'; ?>" class="absolute left-0 right-0 top-full hidden border-b border-white/10 bg-[#04110e] px-5 py-4 md:static md:block md:border-0 md:bg-transparent md:p-0">
            <ul class="flex flex-col gap-1 text-sm md:flex-row md:items-center md:gap-1">
                <?php foreach ($nav_items as $item): ?>
                    <?php $is_current = $current_page === $item['page']; ?>
                    <li><a class="block rounded-lg px-3 py-2 font-medium transition <?php echo $is_current ? 'bg-white/10 text-emerald-300' : 'text-slate-300 hover:bg-white/5 hover:text-white'; ?>" href="<?php echo html_escape($item['url']); ?>"<?php echo $is_current ? ' aria-current="page"' : ''; ?>><?php echo html_escape($item['label']); ?></a></li>
                <?php endforeach; ?>
            </ul>
        </nav>
    </div>
</header>
