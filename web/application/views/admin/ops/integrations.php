<?php defined('BASEPATH') OR exit('No direct script access allowed');
$webhooks = isset($ops_webhooks) ? $ops_webhooks : array();
$deliveries = isset($ops_deliveries) ? $ops_deliveries : array();
$keys = isset($ops_api_keys) ? $ops_api_keys : array();
$status = isset($ops_status) ? (string) $ops_status : '';
$dt = $this->security->get_csrf_token_name();
$dh = $this->security->get_csrf_hash();
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-7xl sm:px-6 sm:py-8 lg:px-8">
    <nav class="mb-5 text-sm text-slate-500"><a class="underline" href="/admin/ops/overview">Dashboard</a> / <span class="font-medium text-slate-800">Integrasi &amp; Webhook</span></nav>
    <header class="mb-6"><h1 class="text-3xl font-bold tracking-tight text-slate-950">Integrasi &amp; Webhook</h1><p class="mt-1 text-sm text-slate-600">Monitoring webhook bisnis, antrean delivery, dan API key partner. Secret tidak ditampilkan.</p></header>
    <?php if ($status !== ''): ?><div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"><?= html_escape($status === 'redelivered' ? 'Delivery masuk antrean ulang.' : ($status === 'not_found' ? 'Delivery tidak ditemukan.' : $status)) ?></div><?php endif; ?>
    <section class="mb-8">
        <h2 class="mb-3 text-lg font-semibold text-slate-900">Webhook bisnis (<?= count($webhooks) ?>)</h2>
        <?php if (!$webhooks): ?><div class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-500">Belum ada webhook.</div><?php endif; ?>
        <?php if ($webhooks): ?>
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">Bisnis</th><th class="px-4 py-3">URL</th><th class="px-4 py-3">Event</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Delivery</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                <?php foreach ($webhooks as $w): ?>
                    <tr><td class="px-4 py-3"><?= html_escape((string) ($w['account_name'] ?? '')) ?><div class="text-xs text-slate-500">#<?= (int) $w['account_id'] ?></div></td><td class="max-w-md break-all px-4 py-3 text-xs"><?= html_escape((string) $w['url']) ?></td><td class="max-w-xs break-words px-4 py-3 text-xs text-slate-600"><?= html_escape((string) $w['events']) ?></td><td class="px-4 py-3 text-xs"><?= (int) $w['active'] === 1 ? 'Aktif' : 'Nonaktif' ?></td><td class="whitespace-nowrap px-4 py-3 text-right text-xs"><?= (int) $w['deliveries_count'] ?> total<div class="text-amber-700"><?= (int) $w['pending_count'] ?> pending</div><div class="text-rose-700"><?= (int) $w['failed_count'] ?> gagal</div></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </section>
    <section class="mb-8">
        <h2 class="mb-3 text-lg font-semibold text-slate-900">Delivery terbaru</h2>
        <?php if (!$deliveries): ?><div class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-500">Belum ada delivery.</div><?php endif; ?>
        <?php if ($deliveries): ?>
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">ID</th><th class="px-4 py-3">Bisnis / URL</th><th class="px-4 py-3">Event</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Percobaan</th><th class="px-4 py-3">Dibuat</th><th class="px-4 py-3 text-right">Aksi</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                <?php foreach ($deliveries as $d): ?>
                    <tr><td class="px-4 py-3 font-mono text-xs">#<?= (int) $d['delivery_id'] ?></td><td class="max-w-md break-all px-4 py-3 text-xs"><?= html_escape((string) ($d['account_name'] ?? '')) ?><div class="text-slate-500"><?= html_escape((string) ($d['url'] ?? '')) ?></div></td><td class="px-4 py-3 font-mono text-xs"><?= html_escape((string) $d['event']) ?></td><td class="px-4 py-3 text-xs"><?= html_escape((string) $d['status']) ?><?= $d['response_code'] !== NULL ? ' · HTTP ' . (int) $d['response_code'] : '' ?></td><td class="px-4 py-3 text-xs"><?= (int) $d['attempts'] ?>x</td><td class="whitespace-nowrap px-4 py-3 text-xs text-slate-500"><?= html_escape((string) $d['created_at']) ?> UTC</td><td class="px-4 py-3 text-right"><form method="post" action="/admin/ops/integrations/deliveries/<?= (int) $d['delivery_id'] ?>/redeliver" class="inline"><input type="hidden" name="<?= html_escape($dt) ?>" value="<?= html_escape($dh) ?>"><button type="submit" class="inline-flex min-h-9 items-center rounded-lg border border-slate-300 px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">Kirim ulang</button></form></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </section>
    <section>
        <h2 class="mb-3 text-lg font-semibold text-slate-900">API key partner (<?= count($keys) ?>)</h2>
        <?php if (!$keys): ?><div class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-500">Belum ada API key.</div><?php endif; ?>
        <?php if ($keys): ?>
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">Bisnis</th><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Prefix</th><th class="px-4 py-3">Scope</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Terakhir dipakai</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                <?php foreach ($keys as $k): ?>
                    <tr><td class="px-4 py-3"><?= html_escape((string) ($k['account_name'] ?? '')) ?><div class="text-xs text-slate-500">#<?= (int) $k['account_id'] ?></div></td><td class="px-4 py-3"><?= html_escape((string) $k['name']) ?></td><td class="px-4 py-3 font-mono text-xs"><?= html_escape((string) $k['key_prefix']) ?>…</td><td class="px-4 py-3 text-xs"><?= html_escape((string) $k['scopes']) ?></td><td class="px-4 py-3 text-xs"><?= !empty($k['active']) && empty($k['revoked_at']) ? 'Aktif' : 'Dicabut' ?></td><td class="px-4 py-3 text-xs text-slate-500"><?= html_escape((string) ($k['last_used_at'] ?? '—')) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </section>
</main>
