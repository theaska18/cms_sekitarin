<?php defined('BASEPATH') OR exit('No direct script access allowed');
$disputes = isset($ops_disputes) ? $ops_disputes : array();
$can = !empty($ops_can_update);
$status = isset($ops_status) ? (string) $ops_status : '';
$reasonLabel = function ($code) {
    $map = array('not_received' => 'Pesanan tidak diterima', 'wrong_item' => 'Barang/jasa tidak sesuai', 'damaged' => 'Barang rusak', 'late' => 'Terlambat', 'overcharge' => 'Biaya tidak sesuai', 'other' => 'Lainnya');
    return isset($map[$code]) ? $map[$code] : (string) $code;
};
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-6xl sm:px-6 sm:py-8 lg:px-8">
    <nav class="mb-5 text-sm text-slate-500"><a class="underline" href="/admin/ops/orders">Pesanan</a> / <span class="font-medium text-slate-800">Sengketa</span></nav>
    <header class="mb-6"><h1 class="text-3xl font-bold text-slate-950">Sengketa &amp; Komplain</h1><p class="mt-1 text-sm text-slate-600">Komplain pembeli yang dieskalasi atau ditolak penjual. Admin dapat menyetujui refund atau menolak.</p></header>
    <?php if ($status === 'dispute_refunded'): ?><div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">Refund disetujui.</div><?php endif; ?>
    <?php if ($status === 'dispute_rejected'): ?><div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">Komplain ditolak.</div><?php endif; ?>
    <?php if ($status === 'refund_completed'): ?><div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">Refund ditandai selesai.</div><?php endif; ?>
    <?php if (!$disputes): ?><div class="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500">Belum ada komplain.</div><?php endif; ?>
    <div class="space-y-4">
    <?php foreach ($disputes as $d): ?>
        <?php
        $statusMap = array('open' => 'Menunggu penjual', 'accepted' => 'Diterima penjual', 'rejected' => 'Ditolak penjual', 'escalated' => 'Dieskalasi ke admin', 'resolved' => 'Selesai (refund)');
        $st = (string) $d['status'];
        ?>
        <section class="rounded-xl border border-slate-200 bg-white p-5 text-sm shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <a class="font-semibold underline" href="/admin/ops/orders/<?= (int) $d['order_id'] ?>">Order #<?= (int) $d['order_id'] ?> · <?= html_escape((string) ($d['order_code'] ?? '')) ?></a>
                    <div class="mt-1 text-slate-500"><?= html_escape((string) ($d['customer_name'] ?? '')) ?> (<?= html_escape((string) ($d['customer_email'] ?? '')) ?>) → <?= html_escape((string) ($d['provider_name'] ?? '')) ?></div>
                </div>
                <span class="rounded-full border px-3 py-1 text-xs font-semibold <?= $st === 'escalated' ? 'border-amber-300 bg-amber-50 text-amber-800' : ($st === 'resolved' ? 'border-emerald-300 bg-emerald-50 text-emerald-800' : 'border-slate-200 bg-slate-50 text-slate-700') ?>"><?= html_escape($statusMap[$st] ?? $st) ?></span>
            </div>
            <div class="mt-3 grid gap-2 sm:grid-cols-3">
                <div><span class="text-slate-500">Alasan:</span> <?= html_escape($reasonLabel((string) $d['reason'])) ?></div>
                <div><span class="text-slate-500">Total order:</span> <?= html_escape((string) $d['currency']) ?> <?= number_format((float) $d['total'], 0, ',', '.') ?> · <?= html_escape((string) $d['payment_method']) ?>/<?= html_escape((string) $d['payment_status']) ?></div>
                <div><span class="text-slate-500">Diminta pembeli:</span> <?= $d['requested_refund_amount'] !== NULL ? html_escape((string) $d['currency']) . ' ' . number_format((float) $d['requested_refund_amount'], 0, ',', '.') : '-' ?></div>
            </div>
            <?php if (!empty($d['description'])): ?><p class="mt-2 rounded-lg bg-slate-50 p-3 text-slate-800"><?= html_escape((string) $d['description']) ?></p><?php endif; ?>
            <?php if (!empty($d['evidence_media_id'])): ?><p class="mt-2"><a class="underline text-indigo-700" target="_blank" rel="noopener" href="/api/v1/media/<?= (int) $d['evidence_media_id'] ?>">Lihat foto bukti</a></p><?php endif; ?>
            <?php if (!empty($d['response_note'])): ?><p class="mt-2 text-slate-600">Catatan: <?= html_escape((string) $d['response_note']) ?></p><?php endif; ?>
            <?php if (!empty($d['refund_status'])): ?>
                <div class="mt-3 rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs text-slate-700">
                    <strong>Refund manual:</strong> <?= html_escape((string) ($d['refund_status'] === 'completed' ? 'Selesai' : 'Menunggu transfer manual')) ?>
                    · Metode: <?= html_escape((string) ($d['refund_method'] ?? 'transfer_manual')) ?>
                    · Nominal: <?= html_escape((string) $d['currency']) ?> <?= number_format((float) ($d['refund_amount'] ?? 0), 0, ',', '.') ?>
                    <?php if (!empty($d['refund_reference'])): ?>· Ref: <?= html_escape((string) $d['refund_reference']) ?><?php endif; ?>
                    <?php if (!empty($d['refunded_at'])): ?>· Selesai: <?= html_escape((string) $d['refunded_at']) ?><?php endif; ?>
                </div>
            <?php endif; ?>
            <?php if ($can && in_array($st, array('escalated', 'open', 'rejected'), TRUE)): ?>
                <form method="post" action="/admin/ops/disputes/<?= (int) $d['dispute_id'] ?>/resolve" class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3">
                    <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
                    <input type="text" name="note" maxlength="500" placeholder="Catatan keputusan admin" class="min-h-10 flex-1 rounded-lg border border-slate-300 px-3 text-sm">
                    <input type="number" step="0.01" min="0.01" max="<?= html_escape((string) $d['total']) ?>" name="refund_amount" value="<?= html_escape((string) ($d['requested_refund_amount'] !== NULL ? $d['requested_refund_amount'] : $d['total'])) ?>" placeholder="Nominal refund" class="min-h-10 w-32 rounded-lg border border-slate-300 px-3 text-sm">
                    <select name="refund_method" class="min-h-10 rounded-lg border border-slate-300 px-2 text-sm">
                        <option value="transfer_manual">Transfer manual</option>
                        <option value="cash_return">Kembali tunai</option>
                        <option value="other">Lainnya</option>
                    </select>
                    <input type="text" name="refund_reference" maxlength="120" placeholder="No. referensi transfer (opsional)" class="min-h-10 flex-1 rounded-lg border border-slate-300 px-3 text-sm">
                    <button type="submit" name="action" value="refund" class="min-h-10 rounded-lg bg-emerald-600 px-4 text-sm font-semibold text-white hover:bg-emerald-700">Setujui refund</button>
                    <button type="submit" name="action" value="reject" class="min-h-10 rounded-lg bg-rose-600 px-4 text-sm font-semibold text-white hover:bg-rose-700">Tolak</button>
                </form>
            <?php endif; ?>
            <?php if ($can && ($st === 'resolved') && (($d['refund_status'] ?? '') === 'pending_transfer')): ?>
                <form method="post" action="/admin/ops/disputes/<?= (int) $d['dispute_id'] ?>/resolve" class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3">
                    <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
                    <input type="text" name="refund_reference" maxlength="120" placeholder="No. referensi transfer refund" class="min-h-10 flex-1 rounded-lg border border-slate-300 px-3 text-sm">
                    <input type="text" name="note" maxlength="500" placeholder="Catatan penyelesaian" class="min-h-10 flex-1 rounded-lg border border-slate-300 px-3 text-sm">
                    <button type="submit" name="action" value="complete_refund" class="min-h-10 rounded-lg bg-emerald-700 px-4 text-sm font-semibold text-white hover:bg-emerald-800">Tandai refund selesai</button>
                </form>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
    </div>
</main>
