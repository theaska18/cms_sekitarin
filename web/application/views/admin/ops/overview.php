<?php defined('BASEPATH') OR exit('No direct script access allowed');
$t = function ($key, $default) use ($labels) { return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $default; };
$c = isset($ops_counts) ? $ops_counts : array();
$cards = array(
  array('sek_overview_users', 'Active users', $c['users'] ?? 0),
  array('sek_overview_accounts', 'Active accounts', $c['accounts'] ?? 0),
  array('sek_overview_verified', 'Verified people', $c['identity_verified'] ?? 0),
  array('sek_overview_business', 'Verified businesses', $c['business_approved'] ?? 0),
  array('sek_overview_orders_today', 'Orders today', $c['orders_today'] ?? 0),
  array('sek_overview_active_orders', 'Active orders', $c['orders_active'] ?? 0),
  array('sek_overview_revenue', 'Revenue today', 'IDR ' . number_format((int) ($c['revenue_today'] ?? 0), 0, ',', '.')),
  array('sek_overview_gps', 'GPS blocks', $c['gps_blocks'] ?? 0),
  array('sek_overview_pending', 'Pending reviews', (int) ($c['pending_identity'] ?? 0) + (int) ($c['pending_business'] ?? 0)),
  array('sek_overview_ai', 'AI jobs pending', $c['ai_pending'] ?? 0),
  array('sek_overview_push', 'Failed pushes', $c['push_failed'] ?? 0),
);
$recent = isset($ops_recent_orders) ? $ops_recent_orders : array();
$f = isset($ops_finance) ? $ops_finance : array();
$money = function ($value) { return 'IDR ' . number_format((int) $value, 0, ',', '.'); };
$finance = array(
    array(
        'sek_finance_duitku', 'Duitku balance',
        $money($f['duitku'] ?? 0),
        !empty($f['duitku_live'])
            ? $t('sek_finance_duitku_live', 'Live from Duitku')
            : $t('sek_finance_duitku_estimate', 'Estimate: paid payments − paid payouts'),
        empty($f['duitku_live']),
    ),
    array(
        'sek_finance_user', 'User balance',
        $money($f['user_available'] ?? 0),
        $t('sek_finance_user_hint', 'Finished, paid orders not yet requested'),
        FALSE,
    ),
    array(
        'sek_finance_payout', 'Payouts in process',
        $money($f['payout_processing'] ?? 0),
        $t('sek_finance_payout_hint', 'Requested, not transferred yet'),
        FALSE,
    ),
    array(
        'sek_finance_commission', 'Commission',
        $money($f['commission'] ?? 0),
        $t('sek_finance_commission_hint', 'Duitku − user − payouts'),
        FALSE,
    ),
);
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-7xl sm:px-6 sm:py-8 lg:px-8">
    <nav aria-label="Breadcrumb" class="mb-5 text-sm text-slate-500"><ol class="flex flex-wrap items-center gap-2"><li><?= html_escape($t('operational', 'Operations')) ?></li><li aria-hidden="true">/</li><li aria-current="page" class="font-medium text-slate-800"><?= html_escape($t('sek_overview_heading', 'Overview')) ?></li></ol></nav>
    <header class="mb-8 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between"><div class="max-w-2xl"><h1 class="text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl"><?= html_escape($t('sek_overview_heading', 'Overview')) ?></h1><p class="mt-2 text-base leading-7 text-slate-600"><?= html_escape($t('sek_overview_intro', 'Live health of the Sekitarin app.')) ?></p></div></header>
    <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-col gap-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-semibold text-slate-900"><?= html_escape($t('sek_finance_heading', 'Finance')) ?></h2>
                <span class="<?= !empty($f['duitku_live']) ? 'rounded-full bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-700' : 'rounded-full bg-amber-50 px-2 py-1 text-xs font-semibold text-amber-700' ?>">
                    <?= html_escape(!empty($f['duitku_live']) ? $t('sek_finance_live', 'Live') : $t('sek_finance_estimate', 'Estimate')) ?>
                </span>
            </div>
            <p class="text-sm text-slate-600"><?= html_escape($t('sek_finance_intro', 'Duitku balance, user balance, payouts and commission.')) ?></p>
        </div>
        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <?php foreach ($finance as $card): ?>
                <?php $negative = !$card[4] && strpos((string) $card[2], '-') !== FALSE; ?>
                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="text-xs font-semibold uppercase tracking-wide text-slate-500"><?= html_escape($t($card[0], $card[1])) ?></div>
                    <div class="mt-1 break-words text-2xl font-bold <?= $negative ? 'text-rose-700' : 'text-slate-950' ?>"><?= html_escape((string) $card[2]) ?></div>
                    <div class="mt-1 text-xs text-slate-500"><?= html_escape((string) $card[3]) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
        <p class="mt-4 text-xs text-slate-500">
            <?= html_escape($t('sek_finance_formula', 'Commission = Duitku balance − user balance − payouts in process. A negative number means Duitku does not yet cover what users are owed.')) ?>
            · <?= html_escape($t('sek_finance_paid_out', 'Already paid out')) ?>: <?= html_escape($money($f['payout_paid'] ?? 0)) ?>
        </p>
    </section>
    <section class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <?php foreach ($cards as $card): ?>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-wide text-slate-500"><?= html_escape($t($card[0], $card[1])) ?></div>
                <div class="mt-1 text-2xl font-bold text-slate-950"><?= html_escape((string) $card[2]) ?></div>
            </div>
        <?php endforeach; ?>
    </section>
    <section class="mt-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="text-lg font-semibold text-slate-900"><?= html_escape($t('sek_overview_recent', 'Recent orders')) ?></h2>
        <?php if (!$recent): ?><p class="mt-2 text-sm text-slate-500"><?= html_escape($t('sek_overview_empty', 'No orders yet.')) ?></p><?php else: ?>
        <table class="mt-3 min-w-full divide-y divide-slate-200 text-sm">
            <thead class="text-left text-xs font-semibold uppercase text-slate-500"><tr><th class="py-2">#</th><th class="py-2"><?= html_escape($t('sek_orders_status', 'Status')) ?></th><th class="py-2"><?= html_escape($t('sek_orders_destination', 'Destination')) ?></th><th class="py-2"><?= html_escape($t('sek_orders_distance', 'Distance')) ?></th><th class="py-2"></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            <?php foreach ($recent as $order): ?>
                <tr><td class="py-2 font-mono text-xs"><?= (int) $order['order_id'] ?></td><td class="py-2"><?= html_escape((string) $order['status']) ?></td><td class="py-2"><?= html_escape((string) ($order['end_label'] ?? '-')) ?></td><td class="py-2"><?= html_escape(number_format(((int) $order['distance_m']) / 1000, 1)) ?> km</td><td class="py-2 text-right"><a class="underline" href="/admin/ops/orders/<?= (int) $order['order_id'] ?>"><?= html_escape($t('sek_orders_view', 'View')) ?></a></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </section>
</main>
