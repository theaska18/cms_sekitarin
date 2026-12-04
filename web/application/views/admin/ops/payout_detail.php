<?php defined('BASEPATH') OR exit('No direct script access allowed');
$t = function ($key, $default) use ($labels) { return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $default; };
$p = isset($ops_payout) ? $ops_payout : array();
$items = isset($ops_items) ? $ops_items : array();
$status = isset($ops_status) ? (string) $ops_status : '';
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-5xl sm:px-6 sm:py-8 lg:px-8">
    <nav class="mb-5 text-sm text-slate-500"><a class="underline" href="/admin/ops/payouts"><?= html_escape($t('sek_payouts_heading', 'Pencairan')) ?></a> / <span class="font-medium text-slate-800">#<?= (int) $p['payout_id'] ?></span></nav>
    <?php if ($status === 'paid'): ?><div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900"><?= html_escape($t('sek_payouts_paid_ok', 'Pencairan ditandai sudah dibayar.')) ?></div><?php endif; ?>
    <header class="mb-8 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <div><h1 class="text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl"><?= html_escape($t('sek_payouts_detail', 'Detail pencairan')) ?> #<?= (int) $p['payout_id'] ?></h1><p class="mt-2 text-sm text-slate-600"><?= html_escape((string) $p['requested_at']) ?> UTC</p></div>
        <span class="inline-flex rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-sm font-semibold"><?= html_escape((string) $p['status']) ?></span>
    </header>
    <div class="grid gap-4 lg:grid-cols-2">
        <section class="rounded-xl border border-slate-200 bg-white p-5 text-sm shadow-sm">
            <h2 class="font-semibold text-slate-900"><?= html_escape($t('sek_payouts_info', 'Informasi pencairan')) ?></h2>
            <dl class="mt-3 space-y-2">
                <div class="flex justify-between gap-3"><dt class="text-slate-500"><?= html_escape($t('sek_payouts_account', 'Akun')) ?></dt><dd class="text-right"><?= html_escape((string) ($p['account_name'] ?? '')) ?><div class="text-xs text-slate-400">@<?= html_escape((string) ($p['handle'] ?? '')) ?></div></dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500"><?= html_escape($t('sek_payouts_owner', 'Pemilik')) ?></dt><dd class="text-right"><?= html_escape((string) ($p['owner_name'] ?? '')) ?><div class="text-xs text-slate-400"><?= html_escape((string) ($p['owner_email'] ?? '')) ?></div></dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500"><?= html_escape($t('sek_payouts_amount', 'Nominal')) ?></dt><dd class="font-semibold">IDR <?= number_format((int) $p['amount'], 0, ',', '.') ?></dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500"><?= html_escape($t('sek_payouts_bank', 'Bank')) ?></dt><dd class="text-right"><?= html_escape((string) $p['bank_name']) ?><div class="font-mono text-xs"><?= html_escape((string) $p['account_number']) ?></div><div class="text-xs text-slate-400"><?= html_escape((string) $p['account_name']) ?></div></dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500"><?= html_escape($t('sek_payouts_processed', 'Diproses')) ?></dt><dd><?= html_escape((string) ($p['processed_at'] ?? '—')) ?></dd></div>
            </dl>
        </section>
        <section class="rounded-xl border border-slate-200 bg-white p-5 text-sm shadow-sm">
            <h2 class="font-semibold text-slate-900"><?= html_escape($t('sek_payouts_items', 'Order yang dicairkan')) ?></h2>
            <?php if (!$items): ?><p class="mt-2 text-slate-500">—</p><?php else: ?>
            <table class="mt-3 min-w-full divide-y divide-slate-100 text-xs">
                <thead class="text-left uppercase text-slate-500"><tr><th class="py-2">Order</th><th class="py-2">Tujuan</th><th class="py-2 text-right">Net</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                <?php foreach ($items as $item): ?>
                    <tr><td class="py-2"><a class="underline" href="/admin/ops/orders/<?= (int) $item['order_id'] ?>">#<?= (int) $item['order_id'] ?></a></td><td class="py-2"><?= html_escape((string) ($item['end_label'] ?? '')) ?></td><td class="py-2 text-right"><?= number_format((int) $item['amount'], 0, ',', '.') ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </section>
    </div>
    <?php if (!empty($ops_can_update) && (string) $p['status'] !== 'paid'): ?>
    <form method="post" action="/admin/ops/payouts/<?= (int) $p['payout_id'] ?>/paid" class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 p-5">
        <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
        <h2 class="text-lg font-semibold text-emerald-900"><?= html_escape($t('sek_payouts_mark_paid', 'Tandai sudah dibayar')) ?></h2>
        <p class="mt-1 text-sm text-emerald-800"><?= html_escape($t('sek_payouts_mark_hint', 'Pastikan transfer manual sudah dilakukan sebelum menandai lunas.')) ?></p>
        <button type="submit" class="mt-4 min-h-10 rounded-lg bg-emerald-600 px-4 text-sm font-semibold text-white"><?= html_escape($t('sek_payouts_mark_paid', 'Tandai sudah dibayar')) ?></button>
    </form>
    <?php endif; ?>
</main>
