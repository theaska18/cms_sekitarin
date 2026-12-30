<?php defined('BASEPATH') OR exit('No direct script access allowed');
$tickets = isset($ops_tickets) ? $ops_tickets : array();
$status_label = array('open' => 'Menunggu admin', 'pending' => 'Menunggu pengguna', 'resolved' => 'Selesai', 'closed' => 'Ditutup');
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-6xl sm:px-6 sm:py-8 lg:px-8">
    <nav class="mb-5 text-sm text-slate-500"><a class="underline" href="/admin/ops/orders">Pesanan</a> / <span class="font-medium text-slate-800">Bantuan</span></nav>
    <header class="mb-6"><h1 class="text-3xl font-bold text-slate-950">Tiket Bantuan</h1><p class="mt-1 text-sm text-slate-600">Tiket dukungan dari pengguna aplikasi.</p></header>
    <?php if (!$tickets): ?><div class="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500">Belum ada tiket bantuan.</div><?php endif; ?>
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr>
                <th class="px-4 py-3">#</th><th class="px-4 py-3">Subjek</th><th class="px-4 py-3">Pengguna</th><th class="px-4 py-3">Kategori</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Update</th>
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
            <?php foreach ($tickets as $t): ?>
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3"><a class="font-semibold underline" href="/admin/ops/support/<?= (int) $t['ticket_id'] ?>">#<?= (int) $t['ticket_id'] ?></a></td>
                    <td class="px-4 py-3"><?= html_escape((string) $t['subject']) ?></td>
                    <td class="px-4 py-3"><?= html_escape((string) ($t['user_name'] ?? '')) ?><div class="text-xs text-slate-500"><?= html_escape((string) ($t['user_email'] ?? '')) ?></div></td>
                    <td class="px-4 py-3"><?= html_escape((string) $t['category']) ?></td>
                    <td class="px-4 py-3"><?= html_escape($status_label[(string) $t['status']] ?? (string) $t['status']) ?></td>
                    <td class="px-4 py-3 text-xs text-slate-500"><?= html_escape((string) ($t['last_message_at'] ?? $t['updated_at'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>
