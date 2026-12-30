<?php defined('BASEPATH') OR exit('No direct script access allowed');
$events = isset($ops_events) ? $ops_events : array();
$status_class = array('active' => 'border-emerald-200 bg-emerald-50 text-emerald-800', 'cancelled' => 'border-rose-200 bg-rose-50 text-rose-800');
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-7xl sm:px-6 sm:py-8 lg:px-8">
    <nav class="mb-5 text-sm text-slate-500"><a class="underline" href="/admin/ops/overview">Dashboard</a> / <span class="font-medium text-slate-800">Event &amp; Tiket</span></nav>
    <header class="mb-6"><h1 class="text-3xl font-bold tracking-tight text-slate-950">Event &amp; Tiket</h1><p class="mt-1 text-sm text-slate-600">Monitoring event komunitas, peserta, check-in, dan pendapatan tiket online.</p></header>
    <?php if (!$events): ?><div class="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500">Belum ada event.</div><?php endif; ?>
    <?php if ($events): ?>
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr>
                <th class="px-4 py-3">Event</th><th class="px-4 py-3">Bisnis</th><th class="px-4 py-3">Mulai</th><th class="px-4 py-3">Harga</th><th class="px-4 py-3 text-right">Terdaftar</th><th class="px-4 py-3 text-right">Check-in</th><th class="px-4 py-3 text-right">Lunas</th><th class="px-4 py-3">Status</th>
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
            <?php foreach ($events as $e): ?>
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3"><a class="font-semibold underline" href="/admin/ops/events/<?= (int) $e['event_id'] ?>"><?= html_escape((string) $e['title']) ?></a><div class="text-xs text-slate-500">#<?= (int) $e['event_id'] ?> · <?= html_escape((string) ($e['location_name'] ?? '')) ?></div></td>
                    <td class="px-4 py-3"><?= html_escape((string) ($e['account_name'] ?? '')) ?><div class="text-xs text-slate-500">@<?= html_escape((string) ($e['handle'] ?? '')) ?></div></td>
                    <td class="whitespace-nowrap px-4 py-3 text-xs"><?= html_escape((string) $e['start_at']) ?> UTC</td>
                    <td class="whitespace-nowrap px-4 py-3 text-xs"><?= (float) $e['price'] > 0 ? html_escape((string) $e['currency_code']) . ' ' . number_format((float) $e['price'], 0, ',', '.') : 'Gratis' ?></td>
                    <td class="px-4 py-3 text-right"><?= (int) ($e['registered_count'] ?? 0) ?><?= $e['capacity'] ? '/' . (int) $e['capacity'] : '' ?></td>
                    <td class="px-4 py-3 text-right"><?= (int) ($e['checked_in_count'] ?? 0) ?></td>
                    <td class="px-4 py-3 text-right text-xs"><?= html_escape((string) $e['currency_code']) ?> <?= number_format((float) ($e['paid_total'] ?? 0), 0, ',', '.') ?></td>
                    <td class="px-4 py-3"><span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold <?= html_escape($status_class[(string) $e['status']] ?? 'border-slate-200 bg-slate-50 text-slate-700') ?>"><?= html_escape((string) $e['status']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</main>
