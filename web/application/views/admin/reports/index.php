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
$counts = isset($reports_counts) ? $reports_counts : array('accounts' => 0, 'open' => 0, 'blocked' => 0);
$account_status_labels = array(
    'active' => $t('sek_reports_status_active', 'Active'),
    'suspended' => $t('sek_reports_status_suspended', 'Blocked'),
    'archived' => $t('sek_reports_status_archived', 'Archived'),
);
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-7xl sm:px-6 sm:py-8 lg:px-8">
    <nav aria-label="Breadcrumb" class="mb-5 text-sm text-slate-500"><ol class="flex flex-wrap items-center gap-2"><li><?= html_escape($t('application', 'Application')) ?></li><li aria-hidden="true">/</li><li aria-current="page" class="font-medium text-slate-800"><?= html_escape($t('sek_reports_heading', 'Account reports')) ?></li></ol></nav>
    <header class="mb-6 max-w-3xl"><h1 class="text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl"><?= html_escape($t('sek_reports_heading', 'Account reports')) ?></h1><p class="mt-2 text-base leading-7 text-slate-600"><?= html_escape($t('sek_reports_intro', 'Accounts reported from the app, grouped by account with the number of reports.')) ?></p></header>

    <?php if (!empty($reports_status_key) && isset($status_messages[$reports_status_key])): $message = $status_messages[$reports_status_key]; ?>
        <div role="status" class="mb-5 rounded-xl border p-4 text-sm border-emerald-200 bg-emerald-50 text-emerald-900"><?= html_escape($message[1]) ?></div>
    <?php endif; ?>
    <?php if (empty($reports_ready)): ?><div role="status" class="mb-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950"><?= html_escape($t('sek_reports_unavailable', 'Report tables are not available yet.')) ?></div><?php endif; ?>

    <form method="get" action="<?= html_escape($current_path) ?>" class="mb-5 flex flex-wrap items-end gap-3">
        <div class="flex flex-wrap gap-2">
            <a href="<?= html_escape($current_path) ?>" class="rounded-full border px-3 py-1.5 text-sm font-medium <?= $reports_filter === '' ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-300 text-slate-700 hover:bg-slate-50' ?>"><?= html_escape($t('sek_reports_filter_all', 'All')) ?> (<?= (int) $counts['accounts'] ?>)</a>
            <a href="<?= html_escape($current_path . '?filter=open') ?>" class="rounded-full border px-3 py-1.5 text-sm font-medium <?= $reports_filter === 'open' ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-300 text-slate-700 hover:bg-slate-50' ?>"><?= html_escape($t('sek_reports_filter_open', 'Unresolved')) ?> (<?= (int) $counts['open'] ?>)</a>
            <a href="<?= html_escape($current_path . '?filter=blocked') ?>" class="rounded-full border px-3 py-1.5 text-sm font-medium <?= $reports_filter === 'blocked' ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-300 text-slate-700 hover:bg-slate-50' ?>"><?= html_escape($t('sek_reports_filter_blocked', 'Blocked')) ?> (<?= (int) $counts['blocked'] ?>)</a>
        </div>
        <div class="ml-auto flex items-end gap-2">
            <input type="search" name="search" value="<?= html_escape($reports_search) ?>" placeholder="<?= html_escape($t('sek_reports_search', 'Search name, handle, or email')) ?>" class="min-h-10 w-64 rounded-lg border border-slate-300 px-3 text-sm">
            <?php if ($reports_filter !== ''): ?><input type="hidden" name="filter" value="<?= html_escape($reports_filter) ?>"><?php endif; ?>
            <button type="submit" class="min-h-10 rounded-lg bg-slate-900 px-4 text-sm font-semibold text-white hover:bg-slate-800"><?= html_escape($t('search', 'Search')) ?></button>
        </div>
    </form>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3"><?= html_escape($t('sek_reports_account', 'Account')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_reports_owner', 'Owner')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_reports_total', 'Reports')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_reports_open', 'Unresolved')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_reports_last', 'Last report')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_reports_status', 'Status')) ?></th>
                    <th class="px-4 py-3 text-right"><?= html_escape($t('sek_reports_actions', 'Actions')) ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($reports_rows)): ?>
                    <tr><td colspan="7" class="px-4 py-10 text-center text-slate-500"><?= html_escape($t('sek_reports_empty', 'No reports yet.')) ?></td></tr>
                <?php endif; ?>
                <?php foreach ($reports_rows as $row): ?>
                    <?php $status = (string) $row['account_status']; ?>
                    <tr class="align-top">
                        <td class="px-4 py-3">
                            <div class="font-semibold text-slate-900"><?= html_escape((string) $row['display_name']) ?></div>
                            <div class="text-xs text-slate-500">@<?= html_escape((string) $row['handle']) ?> · <?= html_escape((string) $row['type_code']) ?></div>
                        </td>
                        <td class="px-4 py-3">
                            <div><?= html_escape((string) $row['owner_name']) ?></div>
                            <div class="text-xs text-slate-500"><?= html_escape((string) $row['email']) ?></div>
                        </td>
                        <td class="px-4 py-3 font-semibold"><?= (int) $row['total'] ?></td>
                        <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs font-semibold <?= (int) $row['open_count'] > 0 ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-600' ?>"><?= (int) $row['open_count'] ?></span></td>
                        <td class="px-4 py-3 text-xs text-slate-500"><?= html_escape((string) $row['last_report']) ?> UTC</td>
                        <td class="px-4 py-3"><span class="rounded-full border px-2 py-0.5 text-xs font-semibold <?= $status === 'active' ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-rose-200 bg-rose-50 text-rose-700' ?>"><?= html_escape(isset($account_status_labels[$status]) ? $account_status_labels[$status] : $status) ?></span></td>
                        <td class="px-4 py-3 text-right"><a class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50" href="<?= html_escape($current_path . '/' . (int) $row['target_account_id']) ?>"><?= html_escape($t('sek_reports_view', 'Review')) ?></a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>
