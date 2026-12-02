<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$t = function ($key, $default) use ($labels) {
    return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $default;
};
$status_messages = array(
    'blocked' => array('ok', $t('sek_reports_blocked', 'Account blocked.')),
    'activated' => array('ok', $t('sek_reports_activated', 'Account reactivated.')),
    'resolved' => array('ok', $t('sek_reports_resolved', 'Reports marked as resolved.')),
);
$a = $reports_account;
$status = (string) $a['status'];
$active = $status === 'active';
$base = '/admin/application/reports/' . (int) $a['account_id'];
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-5xl sm:px-6 sm:py-8 lg:px-8">
    <nav aria-label="Breadcrumb" class="mb-5 text-sm text-slate-500"><ol class="flex flex-wrap items-center gap-2"><li><a class="hover:underline" href="/admin/application/reports"><?= html_escape($t('sek_reports_heading', 'Account reports')) ?></a></li><li aria-hidden="true">/</li><li aria-current="page" class="font-medium text-slate-800"><?= html_escape((string) $a['display_name']) ?></li></ol></nav>

    <?php if (!empty($reports_status_key) && isset($status_messages[$reports_status_key])): $message = $status_messages[$reports_status_key]; ?>
        <div role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900"><?= html_escape($message[1]) ?></div>
    <?php endif; ?>

    <header class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-slate-950"><?= html_escape((string) $a['display_name']) ?></h1>
            <p class="mt-1 text-sm text-slate-600">@<?= html_escape((string) $a['handle']) ?> · <?= html_escape((string) $a['type_code']) ?> · <?= html_escape((string) $a['owner_name']) ?> (<?= html_escape((string) $a['email']) ?>)</p>
        </div>
        <span class="rounded-full border px-3 py-1 text-sm font-semibold <?= $active ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-rose-200 bg-rose-50 text-rose-700' ?>"><?= html_escape($active ? $t('sek_reports_status_active', 'Active') : $t('sek_reports_status_suspended', 'Blocked')) ?></span>
    </header>

    <?php if (!empty($reports_can_update)): ?>
        <section class="mb-6 flex flex-wrap gap-3">
            <form method="post" action="<?= html_escape($base . '/resolve') ?>">
                <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
                <button type="submit" class="min-h-10 rounded-lg bg-slate-900 px-4 text-sm font-semibold text-white hover:bg-slate-800"><?= html_escape($t('sek_reports_resolve', 'Mark reports resolved')) ?></button>
            </form>
            <?php if ($active): ?>
                <form method="post" action="<?= html_escape($base . '/block') ?>" data-web-confirm data-web-confirm-title="<?= html_escape($t('sek_reports_block', 'Block account')) ?>" data-web-confirm-message="<?= html_escape($t('sek_reports_block_confirm', 'Block this account? It will disappear from the app until reactivated.')) ?>" data-web-confirm-accept="<?= html_escape($t('sek_reports_block', 'Block account')) ?>">
                    <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
                    <button type="submit" class="min-h-10 rounded-lg bg-rose-600 px-4 text-sm font-semibold text-white hover:bg-rose-700"><?= html_escape($t('sek_reports_block', 'Block account')) ?></button>
                </form>
            <?php else: ?>
                <form method="post" action="<?= html_escape($base . '/activate') ?>">
                    <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
                    <button type="submit" class="min-h-10 rounded-lg bg-emerald-600 px-4 text-sm font-semibold text-white hover:bg-emerald-700"><?= html_escape($t('sek_reports_activate', 'Reactivate account')) ?></button>
                </form>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3"><?= html_escape($t('sek_reports_reporter', 'Reporter')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_reports_category', 'Reason')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_reports_note', 'Details')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_reports_created', 'When')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_reports_status', 'Status')) ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($reports_items)): ?>
                    <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500"><?= html_escape($t('sek_reports_empty', 'No reports yet.')) ?></td></tr>
                <?php endif; ?>
                <?php foreach ($reports_items as $r): ?>
                    <tr class="align-top">
                        <td class="px-4 py-3">
                            <div><?= html_escape((string) ($r['reporter_name'] ?? '-')) ?></div>
                            <div class="text-xs text-slate-500"><?= html_escape((string) ($r['reporter_email'] ?? '')) ?></div>
                        </td>
                        <td class="px-4 py-3"><span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700"><?= html_escape((string) $r['category']) ?></span></td>
                        <td class="px-4 py-3 text-slate-700"><?= nl2br(html_escape((string) ($r['description'] ?? ''))) ?></td>
                        <td class="px-4 py-3 text-xs text-slate-500"><?= html_escape((string) $r['created_at']) ?> UTC</td>
                        <td class="px-4 py-3"><span class="rounded-full border px-2 py-0.5 text-xs font-semibold <?= (string) $r['status'] === 'open' ? 'border-amber-200 bg-amber-50 text-amber-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700' ?>"><?= html_escape((string) $r['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>
