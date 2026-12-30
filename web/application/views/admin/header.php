<?php
$notification_count = isset($notification_count) ? max(0, (int) $notification_count) : 0;
$notification_last_id = 0;
foreach ((array) $notification_items as $notification_item) {
    $notification_last_id = max($notification_last_id, (int) $notification_item['id']);
}
$landing_page_enabled = !isset($landing_page_enabled) || $landing_page_enabled;
$notification_relative_time = function ($value) use ($labels) {
    $timestamp = strtotime((string) $value);
    if ($timestamp === FALSE) {
        return '';
    }
    $seconds = max(0, time() - $timestamp);
    if ($seconds < 60) {
        return $labels['notifications_time_just_now'];
    }
    foreach (array(31536000 => 'year', 2592000 => 'month', 604800 => 'week', 86400 => 'day', 3600 => 'hour', 60 => 'minute') as $size => $unit) {
        if ($seconds >= $size) {
            return (int) floor($seconds / $size) . ' ' . $labels['notifications_time_' . $unit] . ' ' . $labels['notifications_time_ago'];
        }
    }
    return $labels['notifications_time_just_now'];
};
$finance_help = NULL;
$finance_help_topics = array(
    'finance' => 'dashboard',
    'finance_transaction' => 'transaction',
    'finance_sales' => 'sales',
    'finance_purchase' => 'purchase',
    'finance_cash_bank' => 'cash_bank',
    'finance_accounting' => 'accounting',
    'finance_report' => 'report',
    'finance_master' => 'master',
    'finance_setting' => 'setting',
);
$normalized_current_path = '/' . trim(isset($current_path) ? (string) $current_path : '', '/');
$admin_detail_aliases = array(
    'profit_loss_detail' => 'profit_loss',
    'cash_flow_detail' => 'cash_flow',
    'balance_sheet_skontro' => 'balance_sheet',
);
$active_current_path = $normalized_current_path;
$current_segments = explode('/', trim($normalized_current_path, '/'));
$current_leaf = end($current_segments);
if (strpos($normalized_current_path, '/admin/finance/') === 0 && isset($admin_detail_aliases[$current_leaf])) {
    $active_current_path = '/admin/finance/' . $admin_detail_aliases[$current_leaf];
}
foreach ($menu_groups as $finance_help_group) {
    if (strpos((string) $finance_help_group['code'], 'finance') !== 0) {
        continue;
    }
    foreach ($finance_help_group['items'] as $finance_help_item) {
        $finance_help_route = rtrim((string) $finance_help_item['route'], '/');
        if ($active_current_path !== $finance_help_route
            && strpos($active_current_path, $finance_help_route . '/') !== 0) {
            continue;
        }
        $finance_help_topic = isset($finance_help_topics[$finance_help_group['code']])
            ? $finance_help_topics[$finance_help_group['code']]
            : 'dashboard';
        $finance_help_description_key = 'finance_info_' . $finance_help_topic;
        $finance_help = array(
            'title' => $finance_help_item['label'],
            'heading' => isset($labels['finance_info_heading']) ? $labels['finance_info_heading'] : 'About this menu',
            'description' => isset($labels[$finance_help_description_key])
                ? $labels[$finance_help_description_key]
                : (isset($labels['finance_info_dashboard']) ? $labels['finance_info_dashboard'] : ''),
            'button' => isset($labels['finance_info_button']) ? $labels['finance_info_button'] : 'More information',
            'rtl' => !empty($is_rtl),
        );
        break 2;
    }
}
$menu_icons = array(
    'dashboard' => '<rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/>',
    'building' => '<rect x="4" y="2" width="16" height="20" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 22v-4h6v4M8 6h.01M12 6h.01M16 6h.01M8 10h.01M12 10h.01M16 10h.01M8 14h.01M12 14h.01M16 14h.01"/>',
    'sliders-horizontal' => '<path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/><circle cx="9" cy="6" r="2"/><circle cx="15" cy="12" r="2"/><circle cx="7" cy="18" r="2"/>',
    'parameter' => '<path stroke-linecap="round" d="M5 5h14M5 12h14M5 19h14"/><path stroke-linecap="round" d="M8 3v4M16 10v4M11 17v4"/>',
    'menu' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 6h11M9 12h11M9 18h11"/><circle cx="4.5" cy="6" r=".8"/><circle cx="4.5" cy="12" r=".8"/><circle cx="4.5" cy="18" r=".8"/>',
    'list-ordered' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 7h12l-3-3m3 3-3 3M20 17H8l3 3m-3-3 3-3"/>',
    'approval' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 4V3h6v1m-6 7 2 2 4-4M9 17h6"/>',
    'download' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 3v11m0 0 4-4m-4 4-4-4M5 17v3h14v-3"/>',
    'hierarchy' => '<rect x="9" y="3" width="6" height="5" rx="1"/><rect x="3" y="16" width="6" height="5" rx="1"/><rect x="15" y="16" width="6" height="5" rx="1"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4M6 12h12M6 12v4M18 12v4"/>',
    'users' => '<circle cx="9" cy="8" r="3"/><path stroke-linecap="round" stroke-linejoin="round" d="M3 20a6 6 0 0 1 12 0M16 11a3 3 0 1 0-1-5.8M17 14a5 5 0 0 1 4 5"/>',
    'workflow' => '<circle cx="5" cy="12" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="19" cy="12" r="2"/><path stroke-linecap="round" stroke-linejoin="round" d="M7 12h3m4 0h3m-2-2 2 2-2 2"/>',
    'finance' => '<rect x="3" y="7" width="18" height="14" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" d="M7 7V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v2M3 12h18m-13 0v2m8-2v2"/>',
    'shield-check' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 3 20 6v5c0 5-3.5 8-8 10-4.5-2-8-5-8-10V6l8-3Z"/><path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4"/>',
    'sparkles' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 3v4m0 10v4M3 12h4m10 0h4M5.6 5.6l2.8 2.8m7.2 7.2 2.8 2.8m0-12.8-2.8 2.8m-7.2 7.2-2.8 2.8"/>',
    'user-round' => '<circle cx="12" cy="8" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="M4 21a8 8 0 0 1 16 0"/>',
    'ticket' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-2a2 2 0 0 0 0-4V8Z"/><path stroke-linecap="round" d="M10 6v12"/>',
    'plug' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 3v5M15 3v5M7 8h10v3a5 5 0 0 1-10 0V8ZM12 16v5"/>',
    'default' => '<circle cx="12" cy="12" r="8"/>',
);
$admin_theme = isset($current_user['theme']) && $current_user['theme'] === 'dark' ? 'dark' : 'light';
?>
<!doctype html>
<html lang="<?php echo html_escape($html_lang); ?>" dir="<?php echo html_escape($text_direction); ?>" data-theme="<?php echo $admin_theme; ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#ffffff">
    <script>window.APP_TIMEZONE = <?= json_encode(date_default_timezone_get()) ?>;</script>
    <script src="/assets/js/app-time.js?v=<?= is_file(FCPATH . 'assets/js/app-time.js') ? filemtime(FCPATH . 'assets/js/app-time.js') : '1' ?>"></script>
    <title><?php echo html_escape($page_title); ?> — <?php echo html_escape($web_name); ?></title>
    <link rel="icon" type="image/png" href="/assets/brand_app_icon.png">
    <style>
        @font-face { font-family: 'ByDerrBrand'; src: url('/assets/fonts/plus-jakarta-sans.ttf') format('truetype'); font-weight: 100 900; font-display: swap; }
        .brand-wordmark { font-family: 'ByDerrBrand', Inter, ui-sans-serif, system-ui, sans-serif; font-weight: 800; letter-spacing: -.035em; color: #0f172a; }
        html[data-theme="dark"] #admin-app-shell .admin-topbar .brand-wordmark { color: #f8fafc; }
    </style>
    <link rel="stylesheet" href="/assets/css/tailwind.css?v=<?= is_file(FCPATH . 'assets/css/tailwind.css') ? filemtime(FCPATH . 'assets/css/tailwind.css') : '1' ?>">
<?php $admin_theme_path = FCPATH . 'assets/css/admin-theme.css'; ?>
    <link rel="stylesheet" href="/assets/css/admin-theme.css?v=<?= is_file($admin_theme_path) ? filemtime($admin_theme_path) + 3 : '1' ?>">
    <link rel="stylesheet" href="/assets/css/admin-topbar-actions.css?v=<?= is_file(FCPATH . 'assets/css/admin-topbar-actions.css') ? filemtime(FCPATH . 'assets/css/admin-topbar-actions.css') + 1 : '1' ?>">
    <?php $ios_controls_path = FCPATH . 'assets/css/ios-form-controls.css'; ?>
    <link rel="stylesheet" href="/assets/css/ios-form-controls.css?v=<?= is_file($ios_controls_path) ? filemtime($ios_controls_path) : '1' ?>">
    <style>
.profile-page{--profile-ink:#172033;--profile-muted:#64748b;--profile-line:#e2e8f0;--profile-surface:#fff;box-sizing:border-box;min-width:0;max-width:none;width:100%;margin:0;padding:36px clamp(22px,4vw,56px) 64px;color:var(--profile-ink);overflow-x:clip}
.profile-page .page-heading{margin-bottom:28px}.profile-page .eyebrow,.profile-kicker{display:inline-flex;align-items:center;gap:8px;color:#5265d8;font-size:.7rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase}.profile-page .eyebrow:before{content:"";width:22px;height:2px;background:#5265d8;border-radius:2px}.profile-page h1{margin:0;font-size:clamp(1.875rem,3vw,2.25rem);font-weight:700;letter-spacing:-.025em;line-height:1.2;color:#020617}.profile-page .page-heading .muted{color:var(--profile-muted);margin:9px 0 0;font-size:.95rem}.profile-page .card{background:var(--profile-surface);border:1px solid var(--profile-line);border-radius:16px;box-shadow:0 1px 2px rgba(15,23,42,.025),0 10px 30px rgba(15,23,42,.035)}
.profile-hero{position:relative;display:flex;align-items:center;gap:24px;padding:28px 18px;margin-bottom:24px;overflow:hidden;background:linear-gradient(110deg,#fff 0%,#fbfcff 62%,#f5f6ff 100%)!important}.profile-hero:after{content:"";position:absolute;right:-60px;top:-110px;width:250px;height:250px;border:1px solid rgba(82,101,216,.09);border-radius:50%;pointer-events:none}.profile-avatar{position:relative;width:88px;height:88px;flex:0 0 88px;z-index:1}.profile-avatar img{width:100%;height:100%;object-fit:cover;border-radius:50%;border:3px solid #fff;box-shadow:0 0 0 1px #dfe4f0,0 5px 18px rgba(15,23,42,.1)}.avatar-status{position:absolute;right:3px;bottom:3px;width:15px;height:15px;border:3px solid #fff;border-radius:50%;background:#18a66a}.profile-identity{flex:1;min-width:0;z-index:1}.profile-identity h2{margin:7px 0 2px;font-size:1.45rem;font-weight:650;letter-spacing:-.035em;line-height:1.2}.profile-identity>p{margin:0;color:var(--profile-muted);font-size:.9rem}.profile-tags{display:flex;flex-wrap:wrap;gap:8px;margin-top:13px}.profile-tag{display:inline-flex;align-items:center;min-height:27px;padding:4px 10px;border:1px solid #e5e9f2;border-radius:999px;background:#fff;color:#596579;font-size:.73rem;font-weight:550}.profile-tag:first-child{border-color:#ccebdc;background:#effaf4;color:#13764a}.photo-form{display:flex;align-items:center;gap:9px;z-index:1}.profile-page .button{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:42px;padding:0 15px;border:1px solid transparent;border-radius:8px;font:inherit;font-size:.84rem;font-weight:600;text-decoration:none;cursor:pointer;transition:background-color .16s,border-color .16s,box-shadow .16s}.profile-page .button:hover{box-shadow:0 3px 9px rgba(15,23,42,.1)}.profile-page .button:focus-visible,.profile-form input:focus-visible{outline:3px solid rgba(82,101,216,.25);outline-offset:2px}.profile-page .button-primary{background:#5265d8;color:#fff}.profile-page .button-primary:hover{background:#4457c4}.profile-page .button-secondary{border-color:#dbe1ec;background:#fff;color:#263248}.profile-page .button-secondary:hover{background:#f8faff;border-color:#c5cee0}
.profile-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:20px}.profile-card{padding:26px 18px}.card-heading{display:flex;justify-content:space-between;align-items:flex-start;gap:14px;margin-bottom:22px;padding-bottom:19px;border-bottom:1px solid #edf0f5}.card-heading h2{margin:6px 0 0;font-size:1.15rem;font-weight:640;letter-spacing:-.025em}.card-heading p{margin-top:6px!important;font-size:.83rem}.section-icon{width:38px;height:38px;display:grid;place-items:center;border:1px solid #e5e9f2;border-radius:10px;background:#f8f9fc;color:#5265d8;font-size:1.25rem}.profile-form{display:grid;gap:8px}.profile-form label{margin-top:6px;font-size:.82rem;font-weight:600;color:#354158}.profile-form input{box-sizing:border-box;width:100%;min-height:44px;padding:10px 12px;border:1px solid #dce2ec;border-radius:8px;background:#fff;color:#202b3f;font:inherit;outline:none;transition:border-color .15s,box-shadow .15s}.profile-form input:hover{border-color:#c5cddd}.profile-form input:focus{border-color:#6879df;box-shadow:0 0 0 3px rgba(82,101,216,.12)}.profile-form small{color:var(--profile-muted);font-size:.76rem;line-height:1.5}.form-actions{display:flex;justify-content:flex-end;margin-top:15px;padding-top:15px;border-top:1px solid #edf0f5}.profile-alert{padding:14px 16px;margin:0 0 18px;border:1px solid transparent;border-radius:10px;font-size:.9rem}.profile-alert.success{border-color:#ccebdc;background:#f0faf4;color:#176b46}.profile-alert.error{border-color:#f1d0d0;background:#fff6f6;color:#982f36}.profile-alert ul{margin:7px 0 0;padding-left:20px}.visually-hidden{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}.photo-form .visually-hidden:focus+.button{outline:3px solid rgba(82,101,216,.25);outline-offset:2px}
html[data-theme="dark"] .profile-page h1,body[data-theme="dark"] .profile-page h1{color:#e2e8f0}html[data-theme="dark"] .profile-page nav[aria-label="Breadcrumb"],body[data-theme="dark"] .profile-page nav[aria-label="Breadcrumb"]{color:#94a3b8}html[data-theme="dark"] .profile-page nav[aria-label="Breadcrumb"] [aria-current="page"],body[data-theme="dark"] .profile-page nav[aria-label="Breadcrumb"] [aria-current="page"]{color:#e2e8f0}
html[data-theme="dark"] .profile-page,body[data-theme="dark"] .profile-page{--profile-ink:#e6eaf2;--profile-muted:#a3afc2;--profile-line:#303a4b;--profile-surface:#151c29;--profile-soft:#1b2433;color:var(--profile-ink)}html[data-theme="dark"] .profile-page .card,body[data-theme="dark"] .profile-page .card{background:var(--profile-surface);border-color:var(--profile-line);box-shadow:0 1px 2px rgba(0,0,0,.15),0 10px 30px rgba(0,0,0,.12)}html[data-theme="dark"] .profile-hero,body[data-theme="dark"] .profile-hero{background:linear-gradient(110deg,#151c29 0%,#171f2e 62%,#1c2236 100%)!important}html[data-theme="dark"] .profile-page .muted,body[data-theme="dark"] .profile-page .muted,html[data-theme="dark"] .profile-identity>p,body[data-theme="dark"] .profile-identity>p,html[data-theme="dark"] .profile-form small,body[data-theme="dark"] .profile-form small{color:var(--profile-muted)}html[data-theme="dark"] .profile-tag,body[data-theme="dark"] .profile-tag{border-color:#354155;background:#1b2433;color:#c1cada}html[data-theme="dark"] .profile-tag:first-child,body[data-theme="dark"] .profile-tag:first-child{border-color:#285841;background:#142c23;color:#9ce0bd}html[data-theme="dark"] .card-heading,body[data-theme="dark"] .card-heading,html[data-theme="dark"] .form-actions,body[data-theme="dark"] .form-actions{border-color:#2b3545}html[data-theme="dark"] .section-icon,body[data-theme="dark"] .section-icon{border-color:#344055;background:#1c2636;color:#9daaff}html[data-theme="dark"] .profile-form label,body[data-theme="dark"] .profile-form label{color:#d5dbea}html[data-theme="dark"] .profile-form input,body[data-theme="dark"] .profile-form input{border-color:#3b4659;background:#101722;color:#eef2f8}html[data-theme="dark"] .profile-page .button-secondary,body[data-theme="dark"] .profile-page .button-secondary{border-color:#3b4659;background:#1b2433;color:#e1e7f2}html[data-theme="dark"] .profile-page .button-secondary:hover,body[data-theme="dark"] .profile-page .button-secondary:hover{background:#253149;border-color:#56637a}html[data-theme="dark"] .profile-alert.success,body[data-theme="dark"] .profile-alert.success{border-color:#285841;background:#142c23;color:#9ce0bd}html[data-theme="dark"] .profile-alert.error,body[data-theme="dark"] .profile-alert.error{border-color:#67333a;background:#301a20;color:#ffc1c4}
@media(max-width:800px){.profile-page{padding:28px 22px 48px}.profile-grid{grid-template-columns:1fr}.profile-hero{padding:24px 18px}.photo-form{flex-wrap:wrap;justify-content:flex-end}}@media(max-width:540px){.profile-page{padding:23px 16px 38px}.profile-page .page-heading{margin-bottom:21px}.profile-hero{gap:15px;padding:19px 14px;align-items:flex-start}.profile-avatar{width:68px;height:68px;flex-basis:68px}.profile-identity h2{font-size:1.2rem}.profile-identity .profile-kicker{font-size:.64rem}.profile-tags{gap:6px;margin-top:10px}.profile-tag{font-size:.68rem}.photo-form{width:calc(100% - 83px);box-sizing:border-box;min-width:0;justify-content:flex-start;margin-left:83px}.profile-card{padding:18px 14px}.profile-grid{gap:14px}.profile-page .button{min-height:41px}.photo-form .button{flex:1}}@media(max-width:390px){.profile-page{padding-inline:12px}.photo-form{margin-left:0}.profile-hero{flex-wrap:wrap}.profile-identity{flex-basis:calc(100% - 84px)}.profile-card{padding:18px 14px}}
</style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased" data-theme="<?php echo $admin_theme; ?>">
<?php if ($finance_help !== NULL): ?>
<script type="application/json" id="admin-finance-menu-help"><?php echo json_encode($finance_help, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?></script>
<?php endif; ?>
<div id="admin-app-shell">
<header class="admin-topbar sticky top-0 z-40 text-blue-50">
    <div class="mx-auto flex min-h-16 max-w-screen-2xl items-center justify-between gap-1 px-4 sm:gap-3 sm:px-6 lg:px-8">
        <div class="flex min-w-0 items-center gap-2">
            <button id="admin-menu-toggle" type="button" class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-slate-50 text-slate-700 shadow-sm hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 focus-visible:ring-offset-white md:hidden" aria-label="<?php echo html_escape($labels['open_navigation']); ?>" aria-controls="admin-sidebar" aria-expanded="false">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" /></svg>
            </button>
            <a href="/admin" class="flex min-w-0 items-center gap-2 rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500" aria-label="<?php echo html_escape($web_name . ' ' . $labels['dashboard']); ?>">
                <img src="/assets/logo_box.png" alt="" aria-hidden="true" class="h-8 w-8 shrink-0 rounded-lg object-contain">
                <span class="brand-wordmark text-base font-extrabold tracking-tight"><?php echo html_escape($web_name); ?></span>
            </a>
        </div>
    <nav aria-label="<?php echo html_escape($labels['topbar_navigation']); ?>" class="admin-quick-actions shrink-0">
                <span class="sr-only"><?php echo html_escape($labels['topbar_navigation']); ?></span>
            <?php if ($landing_page_enabled): ?>
            <a id="admin-home-link" href="/admin" class="admin-home-action" aria-label="Home"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5 12 3l9 7.5M5 9v11h14V9M9 20v-6h6v6"/></svg><span>Home</span></a>
            <?php endif; ?>
            <div class="relative shrink-0">
                <?php $notifications_page_active = isset($current_path) && $current_path === '/admin/notifications'; ?>
                <button id="admin-notifications-toggle" type="button" class="admin-quick-action <?php echo $notifications_page_active ? 'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-100' : ''; ?><?php echo $notification_count > 0 ? ' has-notifications' : ''; ?>" aria-label="<?php $notification_aria_label = $labels['notifications_label']; if ($notification_count > 0) { $notification_aria_label .= ', ' . sprintf($labels['notifications_unread_count'], $notification_count); } echo html_escape($notification_aria_label); ?>" aria-expanded="false" aria-controls="admin-notifications-panel" data-mark-viewed-url="/admin/notifications/mark-viewed" data-notification-feed-url="/admin/notifications/feed" data-notification-interval="60000" data-notification-last-id="<?php echo (int) $notification_last_id; ?>" data-notification-label="<?php echo html_escape($labels['notifications_label']); ?>" data-notification-unread-label="<?php echo html_escape($labels['notifications_unread_count']); ?>" data-notification-empty="<?php echo html_escape($labels['notifications_empty']); ?>" data-notification-unread-text="<?php echo html_escape($labels['notifications_unread']); ?>" data-csrf-name="<?php echo html_escape($csrf_token_name); ?>" data-csrf-hash="<?php echo html_escape($csrf_hash); ?>"<?php echo $notifications_page_active ? ' aria-current="page"' : ''; ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg><?php if ($notification_count > 0): ?><span id="admin-notification-badge" class="admin-action-badge" aria-hidden="true"><?php echo (int) $notification_count; ?></span><?php endif; ?></button>
                <section id="admin-notifications-panel" class="admin-demo-popover" hidden aria-labelledby="admin-notifications-title"><div class="admin-popover-heading"><strong id="admin-notifications-title" class="inline-flex items-center gap-2"><svg class="h-4 w-4 text-indigo-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg><?php echo html_escape($labels['notifications_label']); ?></strong><a href="/admin/notifications"><?php echo html_escape($labels['view_all']); ?></a></div><div id="admin-notifications-items"><?php if (!empty($notification_items)): ?><?php foreach ($notification_items as $notification_item): ?><a class="admin-demo-item admin-demo-item-link" href="/admin/notifications?selected=<?php echo (int) $notification_item['id']; ?>"><div class="admin-demo-copy"><strong><?php echo html_escape($notification_item['title']); ?></strong><?php if ($notification_item['message'] !== ''): ?><p class="notification-message-preview mt-2 block truncate text-xs leading-5 text-slate-600"><?php echo html_escape($notification_item['message']); ?></p><?php endif; ?><?php if ($notification_item['created_at'] !== ''): ?><time class="admin-notification-relative-time" datetime="<?php echo html_escape(app_utc_iso($notification_item['created_at'])); ?>" title="<?php echo html_escape(app_utc_iso($notification_item['created_at'])); ?>"><?php echo html_escape($notification_relative_time($notification_item['created_at'])); ?></time><?php endif; ?></div><?php if (in_array(strtolower((string) $notification_item['read_flag']), array('0', 'false', 'unread', 'no'), TRUE)): ?><span class="admin-demo-dot" aria-label="<?php echo html_escape($labels['notifications_unread']); ?>" title="<?php echo html_escape($labels['notifications_unread']); ?>" role="img"></span><?php endif; ?></a><?php endforeach; ?><?php else: ?><p class="px-5 py-4 text-sm text-slate-500"><?php echo html_escape($labels['notifications_empty']); ?></p><?php endif; ?></div></section>
            </div>
            <?php if (!empty($current_user['chat_flag'])): ?>
            <div class="relative shrink-0">
                <button id="admin-messages-toggle" type="button" class="admin-quick-action" aria-label="Pesan, 1 belum dibaca" aria-expanded="false" aria-controls="admin-messages-panel"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5H7l-4 2v-5a7.5 7.5 0 1 1 17-4.5Z"/><path stroke-linecap="round" d="M8 10h8M8 14h5"/></svg><span class="admin-action-badge" aria-hidden="true">1</span></button>
                <section id="admin-messages-panel" class="admin-demo-popover" hidden aria-labelledby="admin-messages-title"><div class="admin-popover-heading"><strong id="admin-messages-title">Pesan</strong><a href="#" data-demo-action>Lihat semua</a></div><div class="admin-demo-item"><span class="admin-demo-avatar"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="M4 21a8 8 0 0 1 16 0"/></svg></span><div class="admin-demo-copy"><strong>Tim Operasional</strong><p>Mohon tinjau pembaruan jadwal hari ini.</p><time datetime="PT12M">12 menit lalu</time></div><span class="admin-demo-dot" aria-hidden="true"></span></div><div class="admin-demo-item"><span class="admin-demo-avatar"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h8m-4-4v8"/></svg></span><div class="admin-demo-copy"><strong>Admin Sistem</strong><p>Selamat datang di dashboard admin.</p><time datetime="P1D">Kemarin</time></div></div></section>
            </div>
            <?php endif; ?>
            <div class="relative shrink-0">
                <button id="admin-profile-toggle" type="button" class="inline-flex min-h-10 items-center gap-1 rounded-lg px-1 text-sm font-medium text-slate-700 hover:bg-slate-100 hover:text-slate-950 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 sm:min-h-11 sm:gap-2 sm:px-2" aria-label="<?php echo html_escape($current_user['display_name']); ?>" aria-haspopup="menu" aria-expanded="false" aria-controls="admin-profile-menu">
                    <img src="<?php echo html_escape(!empty($current_user['profile_image']) ? $current_user['profile_image'] : '/assets/images/avatar-placeholder.svg'); ?>" alt="" aria-hidden="true" class="h-9 w-9 rounded-full border border-slate-200 bg-slate-100 object-cover">
                    <span class="sr-only sm:not-sr-only sm:text-sm sm:font-semibold sm:text-slate-800"><?php echo html_escape($current_user['display_name']); ?></span>
                </button>
                <div id="admin-profile-menu" role="menu" hidden class="absolute <?php echo $is_rtl ? 'left-0' : 'right-0'; ?> top-full z-50 mt-2 w-48 overflow-hidden rounded-xl border border-slate-200 bg-white py-1 text-slate-700 shadow-xl" aria-labelledby="admin-profile-toggle">
                    <a role="menuitem" href="/admin/setting" class="flex min-h-11 items-center gap-3 px-4 py-3 text-sm font-medium hover:bg-slate-50 focus:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-500"><svg class="h-4 w-4 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z"/><path stroke-linecap="round" stroke-linejoin="round" d="m19.4 15 .1.1a1.7 1.7 0 1 1-2.4 2.4l-.1-.1a1.7 1.7 0 0 0-2.9 1.2v.2a1.7 1.7 0 1 1-3.4 0v-.2a1.7 1.7 0 0 0-2.9-1.2l-.1.1a1.7 1.7 0 1 1-2.4-2.4l.1-.1A1.7 1.7 0 0 0 4.2 12h-.2a1.7 1.7 0 1 1 0-3.4h.2a1.7 1.7 0 0 0 1.2-2.9l-.1-.1a1.7 1.7 0 1 1 2.4-2.4l.1.1a1.7 1.7 0 0 0 2.9-1.2v-.2a1.7 1.7 0 1 1 3.4 0v.2a1.7 1.7 0 0 0 2.9 1.2l.1-.1a1.7 1.7 0 1 1 2.4 2.4l-.1.1a1.7 1.7 0 0 0 1.2 2.9h.2a1.7 1.7 0 1 1 0 3.4h-.2a1.7 1.7 0 0 0-1.2 2.9Z"/></svg><?php echo html_escape($labels['settings']); ?></a>
                    <a role="menuitem" href="/admin/profile" class="flex min-h-11 items-center gap-3 px-4 py-3 text-sm font-medium hover:bg-slate-50 focus:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-500"><svg class="h-4 w-4 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="M4 21a8 8 0 0 1 16 0"/></svg><?php echo html_escape($labels['profile']); ?></a>
                    <form method="post" action="/logout" role="none">
                        <input type="hidden" name="<?php echo html_escape($csrf_token_name); ?>" value="<?php echo html_escape($csrf_hash); ?>">
                        <button role="menuitem" type="submit" class="flex min-h-11 w-full items-center gap-3 px-4 py-3 text-start text-sm font-medium hover:bg-slate-50 focus:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-500"><svg class="h-4 w-4 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10 17l5-5-5-5m5 5H3"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg><?php echo html_escape($labels['logout']); ?></button>
                    </form>
                </div>
            </div>
        </nav>
    </div>
</header>
<button id="admin-sidebar-backdrop" type="button" class="fixed inset-0 z-40 hidden bg-slate-950/40 md:hidden" aria-label="<?php echo html_escape($labels['close_navigation']); ?>"></button>
<div id="admin-content-shell" class="mx-auto flex max-w-screen-2xl gap-6 px-4 py-5 sm:px-6 md:px-0 lg:gap-8">
    <aside id="admin-sidebar" class="fixed inset-y-0 <?php echo $is_rtl ? 'right-0 border-l' : 'left-0 border-r'; ?> z-50 hidden flex w-72 flex-col overflow-hidden border-slate-200 bg-white shadow-xl md:fixed md:inset-y-auto md:z-40 md:flex md:w-60 md:shrink-0 md:rounded-2xl md:border md:shadow-sm lg:w-64" aria-label="<?php echo html_escape($labels['admin_area']); ?>">
        <div role="search" class="shrink-0 bg-white px-3 pb-3 pt-4">
            <div class="admin-sidebar-filter-wrap relative min-w-0">
                <svg class="admin-sidebar-filter-icon pointer-events-none absolute top-1/2 h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" focusable="false"><circle cx="8.5" cy="8.5" r="5.5"/><path stroke-linecap="round" d="m13 13 4 4"/></svg>
                <input id="admin-sidebar-filter" type="search" autocomplete="off" aria-label="<?php echo html_escape($labels['filter_label']); ?>" aria-controls="admin-sidebar-navigation" data-results-template="<?php echo html_escape($labels['filter_results']); ?>" placeholder="<?php echo html_escape($labels['filter_placeholder']); ?>" class="admin-sidebar-filter h-10 min-w-0 w-full rounded-lg border border-slate-300 bg-white pe-12 text-base text-slate-800 placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 md:text-sm">
                <button id="admin-sidebar-close" type="button" class="absolute <?php echo $is_rtl ? 'left-1' : 'right-1'; ?> top-1/2 inline-flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 md:hidden" aria-label="<?php echo html_escape($labels['close_navigation']); ?>"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="m6 6 12 12M18 6 6 18"/></svg></button>
            </div>
        </div>
        <div id="admin-sidebar-scroll-shell" class="relative min-h-0 flex-1">
        <div id="admin-sidebar-scroll-region" class="h-full overflow-x-hidden overflow-y-auto px-3 pb-4">
        <nav id="admin-sidebar-navigation" aria-label="<?php echo html_escape($labels['sidebar_navigation']); ?>" class="flex-none overflow-visible space-y-2">
            <section data-admin-menu-group aria-label="<?php echo html_escape($labels['dashboard']); ?>">
                <ul class="space-y-1">
                    <?php if ($landing_page_enabled): ?>
                    <li><button id="admin-home-link-mobile" type="button" data-menu-label="Home" aria-label="Home" title="Home" class="admin-menu-link flex min-h-9 w-full items-center gap-2.5 rounded-lg px-2.5 text-start text-sm font-medium text-slate-600 transition hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 md:hidden"><svg class="admin-menu-icon h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" focusable="false"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5M5 9v11h14V9M9 20v-6h6v6"/></svg><span class="admin-menu-label">Home</span></button></li>
                    <?php endif; ?>
                    <li data-admin-menu-item><a href="/admin" data-admin-menu-link data-menu-label="<?php echo html_escape($labels['dashboard']); ?>" title="<?php echo html_escape($labels['dashboard']); ?>" class="admin-menu-link flex min-h-9 items-center gap-2.5 rounded-lg px-2.5 text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 <?php echo $current_path === '/admin' ? 'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-100' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'; ?>"<?php echo $current_path === '/admin' ? ' aria-current="page"' : ''; ?>><svg class="admin-menu-icon h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" focusable="false"><?php echo $menu_icons['dashboard']; ?></svg><span class="admin-menu-label"><?php echo html_escape($labels['dashboard']); ?></span></a></li>
                </ul>
            </section>
            <?php foreach ($menu_groups as $group): ?>
                <section data-admin-menu-group aria-label="<?php echo html_escape($group['label']); ?>">
                    <h2 class="px-2.5 text-[.68rem] font-bold uppercase tracking-[.12em] text-slate-400" title="<?php echo html_escape($group['label']); ?>"><?php echo html_escape($group['label']); ?></h2>
                    <ul class="mt-1.5 space-y-0.5">
                        <?php foreach ($group['items'] as $item): ?>
                            <?php
                                $item_base_route = rtrim((string) $item['route'], '/');
                                $current_admin_path = $active_current_path;
                                $is_current = $current_admin_path === $item_base_route
                                    || ($item_base_route !== '' && strpos($current_admin_path, $item_base_route . '/') === 0);
                            ?>
                            <li data-admin-menu-item><a href="<?php echo html_escape($item['route']); ?>" data-admin-menu-link data-menu-label="<?php echo html_escape($item['label']); ?>" title="<?php echo html_escape($item['label']); ?>" class="admin-menu-link flex min-h-9 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 <?php echo $is_current ? 'bg-emerald-50 font-semibold text-emerald-800 ring-1 ring-emerald-100' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'; ?>"<?php echo $is_current ? ' aria-current="page"' : ''; ?>><svg class="admin-menu-icon h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" focusable="false"><?php echo isset($menu_icons[$item['icon']]) ? $menu_icons[$item['icon']] : $menu_icons['default']; ?></svg><span class="admin-menu-label"><?php echo html_escape($item['label']); ?></span></a></li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endforeach; ?>
        </nav>
        <div id="admin-sidebar-filter-empty" hidden class="mt-4 rounded-lg border border-dashed border-slate-300 bg-slate-50 p-3 text-sm text-slate-600" role="status" aria-live="polite">
            <p data-filter-empty-message><?php echo html_escape($labels['filter_empty']); ?></p>
        </div>
        <p id="admin-sidebar-filter-status" class="sr-only" role="status" aria-live="polite" aria-atomic="true"></p>
        </div>
        <div id="admin-sidebar-fade-top" aria-hidden="true"></div>
        <div id="admin-sidebar-fade-bottom" aria-hidden="true"></div>
        </div>
    </aside>
    <main id="admin-main" class="min-w-0 flex-1" tabindex="-1">
        <div id="admin-content-fade" aria-hidden="true"></div>
