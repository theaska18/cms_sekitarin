<?php defined('BASEPATH') OR exit('No direct script access allowed');
$alerts = isset($ops_safety) ? $ops_safety : array();
$can = !empty($ops_can_update);
$status = isset($ops_status) ? (string) $ops_status : '';
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-6xl sm:px-6 sm:py-8 lg:px-8">
    <nav class="mb-5 text-sm text-slate-500"><a class="underline" href="/admin/ops/orders">Pesanan</a> / <span class="font-medium text-slate-800">Sinyal Darurat</span></nav>
    <header class="mb-6"><h1 class="text-3xl font-bold text-slate-950">Sinyal Darurat (SOS)</h1><p class="mt-1 text-sm text-slate-600">Alerts sent from the app. Follow up with the user and resolve when handled.</p></header>
    <?php if ($status === 'safety_resolved'): ?><div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">Alert ditandai selesai.</div><?php endif; ?>
    <?php if (!$alerts): ?><div class="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500">Belum ada sinyal darurat.</div><?php endif; ?>
    <div class="space-y-4">
    <?php foreach ($alerts as $a): $active = (string) $a['status'] === 'active'; ?>
        <section class="rounded-xl border p-5 text-sm shadow-sm <?= $active ? 'border-rose-200 bg-rose-50' : 'border-slate-200 bg-white' ?>">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <strong><?= html_escape((string) ($a['user_name'] ?? 'User')) ?></strong> · <?= html_escape((string) ($a['user_email'] ?? '')) ?>
                    <?php if (!empty($a['order_code'])): ?> · <a class="underline" href="/admin/ops/orders/<?= (int) $a['order_id'] ?>"><?= html_escape((string) $a['order_code']) ?></a><?php endif; ?>
                </div>
                <span class="rounded-full border px-3 py-1 text-xs font-semibold <?= $active ? 'border-rose-300 bg-rose-100 text-rose-800' : 'border-slate-200 bg-slate-50 text-slate-600' ?>"><?= $active ? 'ACTIVE' : 'RESOLVED' ?></span>
            </div>
            <div class="mt-2 text-slate-600"><?= html_escape((string) $a['created_at']) ?> UTC<?php if ($a['lat'] !== NULL && $a['lng'] !== NULL): ?> · <a class="underline" target="_blank" rel="noopener" href="https://www.google.com/maps?q=<?= rawurlencode((string) $a['lat'] . ',' . (string) $a['lng']) ?>">Open location</a><?php endif; ?></div>
            <?php if (!empty($a['note'])): ?><p class="mt-2 rounded-lg bg-white p-3"><?= html_escape((string) $a['note']) ?></p><?php endif; ?>
            <?php if ($can && $active): ?>
                <form method="post" action="/admin/ops/safety/<?= (int) $a['alert_id'] ?>/resolve" class="mt-3">
                    <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
                    <button class="min-h-10 rounded-lg bg-slate-900 px-4 text-sm font-semibold text-white">Tandai selesai</button>
                </form>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
    </div>
</main>
