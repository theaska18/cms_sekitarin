<?php defined('BASEPATH') OR exit('No direct script access allowed');
$t = function ($key, $default) use ($labels) { return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $default; };
$r = isset($ops_rule) ? $ops_rule : array('percent' => 10, 'fixed' => 0, 'min_fee' => 0, 'max_fee' => 0);
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-3xl sm:px-6 sm:py-8 lg:px-8">
    <nav class="mb-5 text-sm text-slate-500"><a class="underline" href="/admin/ops/payouts"><?= html_escape($t('sek_payouts_heading', 'Pencairan')) ?></a> / <span class="font-medium text-slate-800"><?= html_escape($t('sek_payouts_fee', 'Aturan komisi')) ?></span></nav>
    <div class="mb-4 flex flex-wrap gap-2 text-sm"><a class="rounded-lg border border-slate-300 px-3 py-1.5 font-medium text-slate-700" href="/admin/ops/payouts/debt-limit">Limit hutang per mata uang</a></div>
    <header class="mb-6"><h1 class="text-3xl font-bold tracking-tight text-slate-950"><?= html_escape($t('sek_payouts_fee', 'Aturan komisi')) ?></h1><p class="mt-2 text-base leading-7 text-slate-600"><?= html_escape($t('sek_payouts_fee_intro', 'Komisi dipotong dari saldo penjual/driver saat order selesai.')) ?></p></header>
    <?php if ((string) ($ops_status ?? '') === 'fee_saved'): ?><div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900"><?= html_escape($t('sek_payouts_fee_saved', 'Aturan komisi disimpan.')) ?></div><?php endif; ?>
    <form method="post" action="/admin/ops/payouts/fee" class="space-y-4 rounded-t-2xl rounded-b-none border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
        <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
        <div class="grid gap-4 sm:grid-cols-2">
            <label class="block text-sm font-semibold text-slate-800"><?= html_escape($t('sek_payouts_percent', 'Persentase (%)')) ?><input type="number" step="0.01" min="0" max="100" name="percent" value="<?= html_escape((string) $r['percent']) ?>" class="mt-1.5 min-h-12 w-full rounded-lg border border-slate-300 px-3" <?= empty($ops_can_update) ? 'disabled' : '' ?>></label>
            <label class="block text-sm font-semibold text-slate-800"><?= html_escape($t('sek_payouts_fixed', 'Nominal tetap (Rp)')) ?><input type="number" min="0" name="fixed" value="<?= (int) $r['fixed'] ?>" class="mt-1.5 min-h-12 w-full rounded-lg border border-slate-300 px-3" <?= empty($ops_can_update) ? 'disabled' : '' ?>></label>
            <label class="block text-sm font-semibold text-slate-800"><?= html_escape($t('sek_payouts_min', 'Minimum komisi (Rp)')) ?><input type="number" min="0" name="min_fee" value="<?= (int) $r['min_fee'] ?>" class="mt-1.5 min-h-12 w-full rounded-lg border border-slate-300 px-3" <?= empty($ops_can_update) ? 'disabled' : '' ?>></label>
            <label class="block text-sm font-semibold text-slate-800"><?= html_escape($t('sek_payouts_max', 'Maksimum komisi (Rp, 0 = tanpa batas')) ?><input type="number" min="0" name="max_fee" value="<?= (int) $r['max_fee'] ?>" class="mt-1.5 min-h-12 w-full rounded-lg border border-slate-300 px-3" <?= empty($ops_can_update) ? 'disabled' : '' ?>></label>
        </div>
        <button type="submit" class="min-h-11 rounded-lg bg-indigo-600 px-5 text-sm font-semibold text-white" <?= empty($ops_can_update) ? 'disabled' : '' ?>><?= html_escape($t('sek_app_release_save', 'Simpan')) ?></button>
    </form>
</main>
