<?php defined('BASEPATH') OR exit('No direct script access allowed');
$t = function ($key, $default) use ($labels) { return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $default; };
$rows = isset($ops_rows) ? $ops_rows : array();
$status = isset($ops_status) ? (string) $ops_status : '';
$search = isset($ops_search) ? (string) $ops_search : '';
$page = isset($ops_page) ? (int) $ops_page : 1;
$pages = isset($ops_pages) ? (int) $ops_pages : 1;
$total = isset($ops_total) ? (int) $ops_total : 0;
$statuses = isset($ops_statuses) ? $ops_statuses : array();
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-7xl sm:px-6 sm:py-8 lg:px-8">
    <nav class="mb-5 text-sm text-slate-500"><a class="underline" href="/admin/ops/overview"><?= html_escape($t('operational', 'Operations')) ?></a> / <span class="font-medium text-slate-800"><?= html_escape($t('sek_orders_heading', 'Orders')) ?></span></nav>
    <header class="mb-5 flex flex-wrap items-end justify-between gap-3"><div><h1 class="text-3xl font-bold text-slate-950"><?= html_escape($t('sek_orders_heading', 'Orders')) ?></h1><p class="mt-1 text-sm text-slate-600"><?= html_escape($t('sek_orders_intro', 'Chat orders between requesters and drivers.')) ?> · <?= $total ?></p></div></header>
    <form method="get" class="mb-4 flex flex-wrap items-end gap-2">
        <select name="status" class="min-h-10 rounded-lg border border-slate-300 px-3 text-sm">
            <option value=""><?= html_escape($t('sek_verification_filter_all', 'All')) ?></option>
            <?php foreach ($statuses as $s): ?><option value="<?= html_escape($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= html_escape($s) ?></option><?php endforeach; ?>
        </select>
        <input type="search" name="search" value="<?= html_escape($search) ?>" placeholder="<?= html_escape($t('sek_orders_search', 'Driver, requester, destination')) ?>" class="min-h-10 w-64 rounded-lg border border-slate-300 px-3 text-sm">
        <button class="min-h-10 rounded-lg bg-slate-900 px-4 text-sm font-semibold text-white"><?= html_escape($t('search', 'Search')) ?></button>
    </form>
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500"><tr><th class="px-3 py-3">#</th><th class="px-3 py-3"><?= html_escape($t('sek_orders_status', 'Status')) ?></th><th class="px-3 py-3"><?= html_escape($t('sek_orders_requester', 'Requester')) ?></th><th class="px-3 py-3"><?= html_escape($t('sek_orders_driver', 'Driver')) ?></th><th class="px-3 py-3"><?= html_escape($t('sek_orders_route', 'Route')) ?></th><th class="px-3 py-3"><?= html_escape($t('sek_orders_price', 'Price')) ?></th><th class="px-3 py-3"><?= html_escape($t('sek_orders_flags', 'Flags')) ?></th><th class="px-3 py-3"></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            <?php if (!$rows): ?><tr><td colspan="8" class="px-3 py-8 text-center text-slate-500"><?= html_escape($t('sek_orders_empty', 'No orders match.')) ?></td></tr><?php endif; ?>
            <?php foreach ($rows as $row): ?>
                <tr class="hover:bg-slate-50">
                    <td class="px-3 py-2 font-mono text-xs"><?= (int) $row['order_id'] ?></td>
                    <td class="px-3 py-2"><span class="rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs font-semibold"><?= html_escape((string) $row['status']) ?></span></td>
                    <td class="px-3 py-2 text-xs"><?= html_escape((string) ($row['requester_name'] ?? '-')) ?><div class="text-slate-400">@<?= html_escape((string) ($row['requester_handle'] ?? '')) ?></div></td>
                    <td class="px-3 py-2 text-xs"><?= html_escape((string) ($row['driver_name'] ?? '-')) ?><div class="text-slate-400"><?= html_escape((string) ($row['vehicle_plate'] ?? '')) ?></div></td>
                    <td class="px-3 py-2 text-xs"><?= html_escape((string) ($row['start_label'] ?? '-')) ?> → <?= html_escape((string) ($row['end_label'] ?? '-')) ?><div class="text-slate-400"><?= html_escape(number_format(((int) $row['distance_m']) / 1000, 1)) ?> km</div></td>
                    <td class="px-3 py-2 text-xs"><?= html_escape((string) $row['currency_code']) ?> <?= number_format((int) ($row['driver_price'] ?? $row['requester_price'] ?? 0), 0, ',', '.') ?></td>
                    <td class="px-3 py-2 text-xs">
                        <?php if (!empty($row['route_mismatch'])): ?><span class="text-amber-700">jarak</span><?php endif; ?>
                        <?php if (!empty($row['destination_reported'])): ?><span class="text-rose-700">tujuan</span><?php endif; ?>
                    </td>
                    <td class="px-3 py-2 text-right"><a class="underline text-xs" href="/admin/ops/orders/<?= (int) $row['order_id'] ?>"><?= html_escape($t('sek_orders_view', 'View')) ?></a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pages > 1): ?><div class="mt-4 flex items-center justify-between text-sm"><span><?= html_escape($t('page', 'Page')) ?> <?= $page ?>/<?= $pages ?></span><div class="flex gap-2"><?php if ($page > 1): ?><a class="underline" href="?page=<?= $page - 1 ?>&status=<?= rawurlencode($status) ?>&search=<?= rawurlencode($search) ?>">‹</a><?php endif; ?><?php if ($page < $pages): ?><a class="underline" href="?page=<?= $page + 1 ?>&status=<?= rawurlencode($status) ?>&search=<?= rawurlencode($search) ?>">›</a><?php endif; ?></div></div><?php endif; ?>
</main>
