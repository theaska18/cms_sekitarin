<?php defined('BASEPATH') OR exit('No direct script access allowed');
$e = isset($ops_event) ? $ops_event : array();
$tickets = isset($ops_tickets) ? $ops_tickets : array();
$s = isset($ops_summary) ? $ops_summary : array();
$pay_class = array('paid' => 'border-emerald-200 bg-emerald-50 text-emerald-800', 'unpaid' => 'border-amber-200 bg-amber-50 text-amber-800', 'failed' => 'border-rose-200 bg-rose-50 text-rose-800');
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-7xl sm:px-6 sm:py-8 lg:px-8">
    <nav class="mb-5 text-sm text-slate-500"><a class="underline" href="/admin/ops/events">Event &amp; Tiket</a> / <span class="font-medium text-slate-800">#<?= (int) $e['event_id'] ?></span></nav>
    <header class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div><h1 class="text-3xl font-bold tracking-tight text-slate-950"><?= html_escape((string) $e['title']) ?></h1><p class="mt-1 text-sm text-slate-600"><?= html_escape((string) ($e['account_name'] ?? '')) ?> · <?= html_escape((string) $e['start_at']) ?> UTC · <?= html_escape((string) ($e['location_name'] ?? '')) ?></p></div>
        <span class="inline-flex w-fit rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-sm font-semibold"><?= html_escape((string) $e['status']) ?></span>
    </header>
    <div class="mb-5 grid gap-3 sm:grid-cols-5">
        <div class="rounded-xl border border-slate-200 bg-white p-4"><div class="text-xs text-slate-500">Tiket terdaftar</div><div class="mt-1 text-xl font-bold"><?= (int) $s['tickets'] ?></div></div>
        <div class="rounded-xl border border-slate-200 bg-white p-4"><div class="text-xs text-slate-500">Total peserta</div><div class="mt-1 text-xl font-bold"><?= (int) $s['registered'] ?><?= $e['capacity'] ? '/' . (int) $e['capacity'] : '' ?></div></div>
        <div class="rounded-xl border border-slate-200 bg-white p-4"><div class="text-xs text-slate-500">Check-in</div><div class="mt-1 text-xl font-bold"><?= (int) $s['checked_in'] ?></div></div>
        <div class="rounded-xl border border-slate-200 bg-white p-4"><div class="text-xs text-slate-500">Tiket lunas</div><div class="mt-1 text-xl font-bold"><?= (int) $s['paid'] ?></div></div>
        <div class="rounded-xl border border-slate-200 bg-white p-4"><div class="text-xs text-slate-500">Pendapatan tiket</div><div class="mt-1 text-lg font-bold"><?= html_escape((string) $e['currency_code']) ?> <?= number_format((float) $s['paid_total'], 0, ',', '.') ?></div></div>
    </div>
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr>
                <th class="px-4 py-3">Kode</th><th class="px-4 py-3">Pemilik</th><th class="px-4 py-3 text-right">Qty</th><th class="px-4 py-3 text-right">Total</th><th class="px-4 py-3">Bayar</th><th class="px-4 py-3">Check-in</th><th class="px-4 py-3">Status</th>
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
            <?php foreach ($tickets as $t): ?>
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 font-mono text-xs"><?= html_escape((string) $t['code']) ?><div class="text-slate-400">#<?= (int) $t['ticket_id'] ?></div></td>
                    <td class="px-4 py-3"><?= html_escape((string) ($t['user_name'] ?? '')) ?><div class="text-xs text-slate-500"><?= html_escape((string) ($t['user_email'] ?? '')) ?></div></td>
                    <td class="px-4 py-3 text-right"><?= (int) $t['quantity'] ?></td>
                    <td class="whitespace-nowrap px-4 py-3 text-right"><?= html_escape((string) $e['currency_code']) ?> <?= number_format((float) $t['total'], 0, ',', '.') ?></td>
                    <td class="px-4 py-3"><span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold <?= html_escape($pay_class[(string) ($t['payment_status'] ?? 'unpaid')] ?? 'border-slate-200 bg-slate-50 text-slate-700') ?>"><?= html_escape((string) ($t['payment_status'] ?? 'unpaid')) ?></span><?php if (!empty($t['payment_channel'])): ?><div class="mt-0.5 text-[11px] text-slate-500"><?= html_escape((string) $t['payment_channel']) ?></div><?php endif; ?></td>
                    <td class="px-4 py-3 text-xs"><?= !empty($t['checked_in_at']) ? html_escape((string) $t['checked_in_at']) . ' UTC' : '—' ?></td>
                    <td class="px-4 py-3 text-xs"><?= html_escape((string) $t['status']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>
