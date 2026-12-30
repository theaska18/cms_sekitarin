<?php defined('BASEPATH') OR exit('No direct script access allowed');
$t = function ($key, $default) use ($labels) { return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $default; };
$p = isset($ops_payment) ? $ops_payment : array();
$events = isset($ops_events) ? $ops_events : array();
$ledger = isset($ops_ledger) ? $ops_ledger : array();
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-7xl sm:px-6 sm:py-8 lg:px-8">
    <nav class="mb-5 text-sm text-slate-500"><a class="underline" href="/admin/ops/payments"><?= html_escape($t('sek_payments_heading', 'Transaksi')) ?></a> / <span class="font-medium text-slate-800">#<?= (int) $p['payment_id'] ?></span></nav>
    <header class="mb-8 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <div><h1 class="text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl"><?= html_escape($t('sek_payments_detail', 'Detail pembayaran')) ?> #<?= (int) $p['payment_id'] ?></h1><p class="mt-2 text-sm text-slate-600"><?= html_escape((string) $p['created_at']) ?> UTC</p></div>
        <span class="inline-flex rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-sm font-semibold"><?= html_escape((string) $p['status']) ?></span>
    </header>
    <div class="grid gap-4 lg:grid-cols-2">
        <section class="rounded-xl border border-slate-200 bg-white p-5 text-sm shadow-sm">
            <h2 class="font-semibold text-slate-900"><?= html_escape($t('sek_payments_info', 'Informasi pembayaran')) ?></h2>
            <dl class="mt-3 space-y-2">
                <div class="flex justify-between gap-3"><dt class="text-slate-500"><?= html_escape($t('sek_payments_order', 'Order')) ?></dt><dd><?php if (!empty($p['event_ticket_id'])): ?><a class="underline" href="/admin/ops/events/<?= (int) ($p['ticket_event_id'] ?? 0) ?>">Tiket Event #<?= (int) $p['event_ticket_id'] ?></a><div class="text-xs text-slate-400"><?= html_escape((string) ($p['ticket_code'] ?? '')) ?></div><?php elseif (!empty($p['order_id'])): ?><a class="underline" href="/admin/ops/orders/<?= (int) $p['order_id'] ?>">#<?= (int) $p['order_id'] ?></a><?php else: ?>—<?php endif; ?></dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500"><?= html_escape($t('sek_payments_requester', 'Pemesan')) ?></dt><dd class="text-right"><?php $rname = !empty($p['event_ticket_id']) ? ($p['ticket_user_name'] ?? '') : ($p['requester_name'] ?? ''); $remail = !empty($p['event_ticket_id']) ? ($p['ticket_user_email'] ?? '') : ($p['requester_email'] ?? ''); ?><?= html_escape((string) $rname) ?><div class="text-xs text-slate-400"><?= html_escape((string) $remail) ?></div><?php if (!empty($p['event_title'])): ?><div class="text-xs text-slate-500"><?= html_escape((string) $p['event_title']) ?></div><?php endif; ?></dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500"><?= html_escape($t('sek_payments_channel', 'Channel')) ?></dt><dd><?= html_escape((string) ($p['channel'] ?? '—')) ?></dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500"><?= html_escape($t('sek_payments_amount', 'Nominal')) ?></dt><dd class="font-semibold">IDR <?= number_format((int) $p['amount'], 0, ',', '.') ?></dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500"><?= html_escape($t('sek_payments_merchant_order', 'Merchant order')) ?></dt><dd class="font-mono text-xs"><?= html_escape((string) $p['merchant_order_id']) ?></dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500"><?= html_escape($t('sek_payments_provider_ref', 'Reference')) ?></dt><dd class="font-mono text-xs"><?= html_escape((string) ($p['provider_reference'] ?? '—')) ?></dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500"><?= html_escape($t('sek_payments_paid_at', 'Dibayar')) ?></dt><dd><?= html_escape((string) ($p['paid_at'] ?? '—')) ?></dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500"><?= html_escape($t('sek_payments_expires', 'Kedaluwarsa')) ?></dt><dd><?= html_escape((string) ($p['expires_at'] ?? '—')) ?></dd></div>
                <?php if (!empty($p['va_number'])): ?><div class="flex justify-between gap-3"><dt class="text-slate-500">VA</dt><dd class="font-mono"><?= html_escape((string) $p['va_number']) ?></dd></div><?php endif; ?>
                <?php if (!empty($p['payment_url'])): ?><div class="flex justify-between gap-3"><dt class="text-slate-500">URL</dt><dd class="truncate text-right"><a class="underline" href="<?= html_escape((string) $p['payment_url']) ?>" target="_blank" rel="noopener"><?= html_escape((string) $p['payment_url']) ?></a></dd></div><?php endif; ?>
            </dl>
        </section>
        <section class="rounded-xl border border-slate-200 bg-white p-5 text-sm shadow-sm">
            <h2 class="font-semibold text-slate-900"><?= html_escape($t('sek_payments_ledger', 'Ledger')) ?></h2>
            <?php if (!$ledger): ?><p class="mt-2 text-slate-500"><?= html_escape($t('sek_payments_no_ledger', 'Belum ada jurnal untuk pembayaran ini.')) ?></p><?php else: ?>
            <table class="mt-3 min-w-full divide-y divide-slate-100 text-xs">
                <thead class="text-left uppercase text-slate-500"><tr><th class="py-2">Akun</th><th class="py-2 text-right">Debit</th><th class="py-2 text-right">Kredit</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                <?php foreach ($ledger as $line): ?>
                    <tr><td class="py-2 font-mono"><?= html_escape((string) $line['account_code']) ?></td><td class="py-2 text-right"><?= (int) $line['debit'] ? number_format((int) $line['debit'], 0, ',', '.') : '—' ?></td><td class="py-2 text-right"><?= (int) $line['credit'] ? number_format((int) $line['credit'], 0, ',', '.') : '—' ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </section>
    </div>
    <section class="mt-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="text-lg font-semibold text-slate-900"><?= html_escape($t('sek_payments_events', 'Callback log')) ?></h2>
        <?php if (!$events): ?><p class="mt-2 text-sm text-slate-500"><?= html_escape($t('sek_payments_no_events', 'Belum ada callback.')) ?></p><?php else: ?>
        <div class="mt-3 space-y-2">
            <?php foreach ($events as $event): ?>
                <details class="rounded-lg border border-slate-200 p-3 text-xs">
                    <summary class="cursor-pointer font-semibold text-slate-800"><?= html_escape((string) ($event['result_code'] ?? '-')) ?> · <?= !empty($event['signature_ok']) ? 'signature OK' : 'signature BAD' ?> · <?= html_escape((string) $event['created_at']) ?> UTC · <?= html_escape((string) ($event['source_ip'] ?? '')) ?></summary>
                    <pre class="mt-2 max-h-72 overflow-auto rounded bg-slate-950 p-3 text-[11px] text-slate-100"><?= html_escape((string) ($event['payload_json'] ?? '')) ?></pre>
                </details>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>
</main>
