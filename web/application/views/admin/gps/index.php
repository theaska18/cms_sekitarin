<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$t = function ($key, $default) use ($labels) {
    return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $default;
};
$rows = isset($gps_rows) ? $gps_rows : array();
$filter = isset($gps_filter) ? (string) $gps_filter : 'active';
$search = isset($gps_search) ? (string) $gps_search : '';
$can_update = !empty($gps_can_update);
$status = isset($gps_status) ? (string) $gps_status : '';
function gps_remaining($seconds)
{
    $seconds = (int) $seconds;
    if ($seconds <= 0) {
        return '-';
    }
    $hours = intdiv($seconds, 3600);
    $minutes = intdiv($seconds % 3600, 60);
    if ($hours > 0) {
        return $hours . 'j ' . $minutes . 'm';
    }
    return $minutes . 'm';
}
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-7xl sm:px-6 sm:py-8 lg:px-8">
    <nav aria-label="Breadcrumb" class="mb-5 text-sm text-slate-500"><ol class="flex flex-wrap items-center gap-2"><li><?= html_escape($t('application', 'Application')) ?></li><li aria-hidden="true">/</li><li aria-current="page" class="font-medium text-slate-800"><?= html_escape($t('sek_gps_blocks_heading', 'GPS blocks')) ?></li></ol></nav>
    <header class="mb-6 max-w-3xl">
        <h1 class="text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl"><?= html_escape($t('sek_gps_blocks_heading', 'GPS blocks')) ?></h1>
        <p class="mt-2 text-base leading-7 text-slate-600"><?= html_escape($t('sek_gps_blocks_intro', 'Accounts flagged with a mocked or impossible location. Drivers are blocked from accepting orders for 24 hours; lift the block here when it was a mistake.')) ?></p>
    </header>

    <?php if ($status === 'cleared'): ?>
        <div role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900"><?= html_escape($t('sek_gps_blocks_cleared', 'GPS block cleared.')) ?></div>
    <?php endif; ?>

    <form method="get" action="<?= html_escape($current_path) ?>" class="mb-5 flex flex-wrap items-end gap-3">
        <div class="flex flex-wrap gap-2">
            <?php foreach (array('active', 'expired', 'all') as $key): ?>
                <?php $label = $key === 'all' ? $t('sek_verification_filter_all', 'All') : $t('sek_gps_blocks_filter_' . $key, ucfirst($key)); ?>
                <a href="<?= html_escape($current_path . '?filter=' . $key . ($search !== '' ? '&search=' . rawurlencode($search) : '')) ?>" class="rounded-full border px-3 py-1.5 text-sm font-medium <?= $filter === $key ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-300 text-slate-700 hover:bg-slate-50' ?>"><?= html_escape($label) ?></a>
            <?php endforeach; ?>
        </div>
        <div class="ml-auto flex items-end gap-2">
            <label class="text-sm text-slate-700"><span class="sr-only"><?= html_escape($t('sek_verification_search', 'Search')) ?></span>
                <input type="search" name="search" value="<?= html_escape($search) ?>" placeholder="<?= html_escape($t('sek_gps_blocks_search', 'Search account, handle, or email')) ?>" class="min-h-10 w-64 rounded-lg border border-slate-300 px-3 text-sm">
            </label>
            <input type="hidden" name="filter" value="<?= html_escape($filter) ?>">
            <button type="submit" class="min-h-10 rounded-lg bg-slate-900 px-4 text-sm font-semibold text-white hover:bg-slate-800"><?= html_escape($t('search', 'Search')) ?></button>
        </div>
    </form>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3"><?= html_escape($t('sek_gps_blocks_account', 'Account')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_gps_blocks_owner', 'Owner')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_gps_blocks_plate', 'Plate')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_gps_blocks_reason', 'Reason')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_gps_blocks_until', 'Blocked until')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_gps_blocks_remaining', 'Remaining')) ?></th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (!$rows): ?>
                    <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500"><?= html_escape($t('sek_gps_blocks_empty', 'No accounts match this filter.')) ?></td></tr>
                <?php endif; ?>
                <?php foreach ($rows as $row): ?>
                    <tr class="hover:bg-slate-50 <?= !empty($row['is_blocked']) ? 'bg-rose-50/40' : '' ?>">
                        <td class="px-4 py-3">
                            <div class="font-medium text-slate-900"><?= html_escape((string) $row['display_name']) ?></div>
                            <div class="text-xs text-slate-500">@<?= html_escape((string) $row['handle']) ?> · <?= html_escape((string) $row['type_code']) ?></div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="text-slate-800"><?= html_escape((string) ($row['owner_name'] ?? '')) ?></div>
                            <div class="text-xs text-slate-500"><?= html_escape((string) ($row['owner_email'] ?? '')) ?></div>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs"><?= html_escape((string) ($row['vehicle_plate'] ?? '-')) ?></td>
                        <td class="px-4 py-3 text-xs text-slate-600">
                            <div class="font-semibold text-slate-800"><?= html_escape((string) ($row['location_suspect_reason'] ?? '-')) ?></div>
                            <div class="text-slate-500"><?= html_escape((string) ($row['location_suspect_at'] ?? '')) ?></div>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-600"><?= html_escape((string) ($row['location_block_until'] ?? '-')) ?></td>
                        <td class="px-4 py-3 text-xs font-semibold <?= !empty($row['is_blocked']) ? 'text-rose-700' : 'text-slate-400' ?>"><?= html_escape(gps_remaining($row['remaining_seconds'] ?? 0)) ?></td>
                        <td class="px-4 py-3 text-right">
                            <?php if ($can_update && !empty($row['is_blocked'])): ?>
                                <form method="post" action="<?= html_escape($current_path . '/' . (int) $row['account_id'] . '/clear') ?>" class="flex flex-col items-end gap-1">
                                    <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
                                    <input type="text" name="note" maxlength="255" placeholder="<?= html_escape($t('sek_gps_blocks_note', 'Reason for clearing')) ?>" class="min-h-9 w-48 rounded-lg border border-slate-300 px-2 text-xs">
                                    <button type="submit" class="min-h-9 rounded-lg bg-emerald-600 px-3 text-xs font-semibold text-white hover:bg-emerald-700"><?= html_escape($t('sek_gps_blocks_clear', 'Clear block')) ?></button>
                                </form>
                            <?php elseif (!empty($row['is_blocked'])): ?>
                                <span class="text-xs text-slate-400"><?= html_escape($t('sek_gps_blocks_readonly', 'Read only')) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>
