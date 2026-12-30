<?php defined('BASEPATH') OR exit('No direct script access allowed');
$logs = isset($ops_moderation) ? $ops_moderation : array();
$reason_labels = array('gambling' => 'Perjudian online', 'financial_scam' => 'Penipuan finansial', 'shortlink' => 'Tautan pendek', 'phishing' => 'Phishing / tautan mencurigakan', 'spam_links' => 'Spam tautan');
$context_labels = array('post' => 'Post', 'comment' => 'Komentar', 'live_comment' => 'Komentar Live');
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-6xl sm:px-6 sm:py-8">
    <nav class="mb-5 text-sm text-slate-500"><a class="underline" href="/admin/ops/orders">Pesanan</a> / <span class="font-medium text-slate-800">Moderasi</span></nav>
    <header class="mb-6"><h1 class="text-3xl font-bold text-slate-950">Moderasi Konten Otomatis</h1><p class="mt-1 text-sm text-slate-600">Konten yang otomatis ditolak saat dibuat (perjudian, penipuan, tautan pendek, spam).</p></header>
    <?php if (!$logs): ?><div class="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500">Belum ada konten yang diblokir.</div><?php endif; ?>
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr>
                <th class="px-4 py-3">Waktu</th><th class="px-4 py-3">Pengguna</th><th class="px-4 py-3">Konteks</th><th class="px-4 py-3">Alasan</th><th class="px-4 py-3">Cuplikan</th>
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
            <?php foreach ($logs as $l): ?>
                <tr class="align-top">
                    <td class="px-4 py-3 text-xs text-slate-500"><?= html_escape((string) $l['created_at']) ?> UTC</td>
                    <td class="px-4 py-3"><?= html_escape((string) ($l['user_name'] ?? '')) ?><div class="text-xs text-slate-500"><?= html_escape((string) ($l['user_email'] ?? '')) ?></div></td>
                    <td class="px-4 py-3"><?= html_escape($context_labels[(string) $l['context']] ?? (string) $l['context']) ?></td>
                    <td class="px-4 py-3"><span class="rounded-full border border-rose-200 bg-rose-50 px-2 py-0.5 text-xs font-semibold text-rose-700"><?= html_escape($reason_labels[(string) $l['reason']] ?? (string) $l['reason']) ?></span></td>
                    <td class="max-w-md break-words px-4 py-3 text-slate-700"><?= html_escape((string) ($l['excerpt'] ?? '')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>
