<?php defined('BASEPATH') OR exit('No direct script access allowed');
$t = $ticket; $msgs = isset($messages) ? $messages : array(); $can = !empty($can_update);
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-3xl sm:px-6 sm:py-8">
    <nav class="mb-5 text-sm text-slate-500"><a class="underline" href="/admin/ops/support">Bantuan</a> / <span class="font-medium text-slate-800">#<?= (int) $t['ticket_id'] ?></span></nav>
    <h1 class="text-2xl font-bold text-slate-950"><?= html_escape((string) $t['subject']) ?></h1>
    <p class="mt-1 text-sm text-slate-600"><?= html_escape((string) ($t['user_name'] ?? '')) ?> · <?= html_escape((string) ($t['user_email'] ?? '')) ?> · status: <strong><?= html_escape((string) $t['status']) ?></strong></p>
    <div class="mt-5 space-y-3">
        <?php foreach ($msgs as $m): $admin = (string) $m['sender_type'] === 'admin'; ?>
            <div class="rounded-xl border p-4 text-sm <?= $admin ? 'border-indigo-200 bg-indigo-50' : 'border-slate-200 bg-white' ?>">
                <div class="text-xs font-semibold text-slate-500"><?= $admin ? 'Admin' : 'Pengguna' ?> · <?= html_escape((string) $m['created_at']) ?> UTC</div>
                <div class="mt-1 whitespace-pre-wrap"><?= html_escape((string) $m['body']) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php if ($can): ?>
        <form method="post" class="mt-5 space-y-3 rounded-xl border border-slate-200 bg-white p-4">
            <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
            <textarea name="message" rows="4" maxlength="4000" placeholder="Balas pengguna…" class="w-full rounded-lg border border-slate-300 p-3 text-sm"></textarea>
            <div class="flex flex-wrap gap-2">
                <button name="action" value="reply" class="min-h-10 rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white">Kirim balasan</button>
                <button name="action" value="resolved" class="min-h-10 rounded-lg bg-emerald-600 px-4 text-sm font-semibold text-white">Tandai selesai</button>
                <button name="action" value="closed" class="min-h-10 rounded-lg border border-slate-300 px-4 text-sm font-semibold text-slate-700">Tutup</button>
                <button name="action" value="open" class="min-h-10 rounded-lg border border-slate-300 px-4 text-sm font-semibold text-slate-700">Buka lagi</button>
            </div>
        </form>
    <?php endif; ?>
</main>
