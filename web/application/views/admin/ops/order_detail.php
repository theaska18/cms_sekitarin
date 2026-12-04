<?php defined('BASEPATH') OR exit('No direct script access allowed');
$t = function ($key, $default) use ($labels) { return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $default; };
$o = isset($ops_order) ? $ops_order : array();
$status = isset($ops_status) ? (string) $ops_status : '';
$can = !empty($ops_can_update);
$active = !in_array((string) ($o['status'] ?? ''), array('dibatalkan', 'selesai'), TRUE);
$price = $o['driver_price'] ?? $o['requester_price'] ?? 0;
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-5xl sm:px-6 sm:py-8 lg:px-8">
    <nav class="mb-5 text-sm text-slate-500"><a class="underline" href="/admin/ops/orders"><?= html_escape($t('sek_orders_heading', 'Orders')) ?></a> / <span class="font-medium text-slate-800">#<?= (int) $o['order_id'] ?></span></nav>
    <?php if ($status === 'cancelled'): ?><div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900"><?= html_escape($t('sek_orders_cancelled_ok', 'Order cancelled by admin.')) ?></div><?php endif; ?>
    <header class="mb-8 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <div><h1 class="text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl"><?= html_escape($t('sek_orders_detail', 'Order detail')) ?> #<?= (int) $o['order_id'] ?></h1><p class="text-sm text-slate-600"><?= html_escape((string) $o['created_at']) ?> UTC</p></div>
        <span class="rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-sm font-semibold"><?= html_escape((string) $o['status']) ?></span>
    </header>
    <div class="grid gap-4 lg:grid-cols-2">
        <section class="rounded-xl border border-slate-200 bg-white p-5 text-sm shadow-sm">
            <h2 class="font-semibold text-slate-900"><?= html_escape($t('sek_orders_participants', 'Participants')) ?></h2>
            <dl class="mt-3 space-y-2">
                <div class="flex justify-between gap-3"><dt class="text-slate-500"><?= html_escape($t('sek_orders_requester', 'Requester')) ?></dt><dd class="text-right"><?= html_escape((string) ($o['requester_name'] ?? '-')) ?><div class="text-xs text-slate-400">@<?= html_escape((string) ($o['requester_handle'] ?? '')) ?></div></dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500"><?= html_escape($t('sek_orders_driver', 'Driver')) ?></dt><dd class="text-right"><?= html_escape((string) ($o['driver_name'] ?? '-')) ?><div class="text-xs text-slate-400"><?= html_escape((string) ($o['vehicle_plate'] ?? '')) ?></div></dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500"><?= html_escape($t('sek_orders_route', 'Route')) ?></dt><dd class="text-right"><?= html_escape((string) ($o['start_label'] ?? '-')) ?> → <?= html_escape((string) ($o['end_label'] ?? '-')) ?></dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500"><?= html_escape($t('sek_orders_distance', 'Distance')) ?></dt><dd><?= html_escape(number_format(((int) $o['distance_m']) / 1000, 2)) ?> km · <?= (int) round(((int) $o['duration_s']) / 60) ?> mnt</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500"><?= html_escape($t('sek_orders_price', 'Price')) ?></dt><dd class="font-semibold"><?= html_escape((string) $o['currency_code']) ?> <?= number_format((int) $price, 0, ',', '.') ?></dd></div>
            </dl>
        </section>
        <section class="rounded-xl border border-slate-200 bg-white p-5 text-sm shadow-sm">
            <h2 class="font-semibold text-slate-900"><?= html_escape($t('sek_orders_flags', 'Flags')) ?></h2>
            <ul class="mt-3 space-y-2">
                <li class="flex justify-between"><span class="text-slate-500"><?= html_escape($t('sek_orders_mismatch', 'App distance mismatch')) ?></span><span class="<?= !empty($o['route_mismatch']) ? 'font-semibold text-amber-700' : 'text-slate-500' ?>"><?= !empty($o['route_mismatch']) ? 'ya' : 'tidak' ?><?= !empty($o['client_distance_m']) ? ' (' . number_format(((int) $o['client_distance_m']) / 1000, 1) . ' km)' : '' ?></span></li>
                <li class="flex justify-between"><span class="text-slate-500"><?= html_escape($t('sek_orders_destination_flag', 'Destination reported')) ?></span><span class="<?= !empty($o['destination_reported']) ? 'font-semibold text-rose-700' : 'text-slate-500' ?>"><?= !empty($o['destination_reported']) ? 'ya' : 'tidak' ?></span></li>
                <?php if (!empty($o['cancel_reason'])): ?><li class="flex justify-between gap-3"><span class="text-slate-500"><?= html_escape($t('sek_orders_reason', 'Cancel reason')) ?></span><span class="text-right"><?= html_escape((string) $o['cancel_reason']) ?><div class="text-xs text-slate-400"><?= html_escape((string) ($o['cancelled_by'] ?? '')) ?></div></span></li><?php endif; ?>
                <?php if (!empty($o['location_block_until'])): ?><li class="flex justify-between"><span class="text-slate-500"><?= html_escape($t('sek_gps_blocks_heading', 'GPS blocks')) ?></span><span class="text-rose-700"><?= html_escape((string) $o['location_block_until']) ?></span></li><?php endif; ?>
            </ul>
        </section>
    </div>
    <?php if ($can && $active): ?>
        <form method="post" action="<?= html_escape($current_path . '/' . (int) $o['order_id'] . '/cancel') ?>" class="mt-5 rounded-xl border border-rose-200 bg-rose-50 p-5">
            <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
            <h2 class="text-lg font-semibold text-rose-900"><?= html_escape($t('sek_orders_force_cancel', 'Force cancel')) ?></h2>
            <p class="mt-1 text-sm text-rose-800"><?= html_escape($t('sek_orders_force_hint', 'Both sides are notified and the order is closed.')) ?></p>
            <div class="mt-3 flex flex-wrap gap-2">
                <input type="text" name="reason" maxlength="255" placeholder="<?= html_escape($t('sek_orders_reason', 'Reason')) ?>" class="min-h-10 flex-1 rounded-lg border border-rose-300 px-3 text-sm">
                <button type="submit" class="min-h-10 rounded-lg bg-rose-600 px-4 text-sm font-semibold text-white hover:bg-rose-700"><?= html_escape($t('sek_orders_force_cancel', 'Force cancel')) ?></button>
            </div>
        </form>
    <?php endif; ?>
</main>
