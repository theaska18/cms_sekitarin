<?php defined('BASEPATH') OR exit('No direct script access allowed');
$t = function ($key, $default) use ($labels) { return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $default; };
$status = isset($ops_status) ? (string) $ops_status : '';
$sent = isset($ops_sent) ? (int) $ops_sent : 0;
$can = !empty($ops_can_update);
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-3xl sm:px-6 sm:py-8 lg:px-8">
    <nav class="mb-5 text-sm text-slate-500"><a class="underline" href="/admin/ops/overview"><?= html_escape($t('operational', 'Operations')) ?></a> / <span class="font-medium text-slate-800"><?= html_escape($t('sek_broadcast_heading', 'Broadcast')) ?></span></nav>
    <header class="mb-5"><h1 class="text-3xl font-bold text-slate-950"><?= html_escape($t('sek_broadcast_heading', 'Broadcast')) ?></h1><p class="mt-1 text-sm text-slate-600"><?= html_escape($t('sek_broadcast_intro', 'Send an in-app notification and push to a group of users.')) ?></p></header>
    <?php if ($status === 'sent'): ?><div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900"><?= html_escape($t('sek_broadcast_sent', 'Broadcast sent to')) ?> <?= $sent ?> <?= html_escape($t('sek_broadcast_users', 'users')) ?>.</div><?php endif; ?>
    <?php if ($status === 'invalid'): ?><div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900"><?= html_escape($t('sek_broadcast_invalid', 'Title and body are required.')) ?></div><?php endif; ?>
    <?php if ($can): ?>
    <form method="post" action="/admin/ops/broadcast/send" class="space-y-4 rounded-xl border border-slate-200 bg-white p-5">
        <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
        <div><label class="block text-sm font-semibold" for="bc-title"><?= html_escape($t('sek_broadcast_title', 'Title')) ?></label><input id="bc-title" name="title" required maxlength="150" class="mt-1 min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm"></div>
        <div><label class="block text-sm font-semibold" for="bc-body"><?= html_escape($t('sek_broadcast_body', 'Message')) ?></label><textarea id="bc-body" name="body" required maxlength="500" rows="4" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea></div>
        <div><label class="block text-sm font-semibold" for="bc-audience"><?= html_escape($t('sek_broadcast_audience', 'Audience')) ?></label><select id="bc-audience" name="audience" class="mt-1 min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm"><option value="all"><?= html_escape($t('sek_broadcast_all', 'All active users')) ?></option><option value="personal"><?= html_escape($t('sek_broadcast_personal', 'Personal accounts only')) ?></option><option value="drivers"><?= html_escape($t('sek_broadcast_drivers', 'Drivers and couriers')) ?></option></select></div>
        <button type="submit" class="min-h-10 rounded-lg bg-slate-900 px-4 text-sm font-semibold text-white"><?= html_escape($t('sek_broadcast_send', 'Send broadcast')) ?></button>
    </form>
    <?php else: ?><p class="text-sm text-slate-500"><?= html_escape($t('sek_broadcast_readonly', 'You can view this page but not send broadcasts.')) ?></p><?php endif; ?>
</main>
