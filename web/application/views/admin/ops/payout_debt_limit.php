<?php defined('BASEPATH') OR exit('No direct script access allowed');
$t = function ($key, $default) use ($labels) { return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $default; };
$limits = isset($ops_limits) && is_array($ops_limits) ? $ops_limits : array();
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-3xl sm:px-6 sm:py-8 lg:px-8">
    <nav class="mb-5 text-sm text-slate-500"><a class="underline" href="/admin/ops/payouts"><?= html_escape($t('sek_payouts_heading', 'Pencairan')) ?></a> / <span class="font-medium text-slate-800">Limit hutang</span></nav>
    <header class="mb-6"><h1 class="text-3xl font-bold tracking-tight text-slate-950">Limit hutang (saldo minus)</h1><p class="mt-2 text-base leading-7 text-slate-600">Batas saldo minus per mata uang untuk order cash. Jika hutang mencapai limit, bisnis wajib melunasi hutang sebelum menerima order cash lagi.</p></header>
    <?php if ((string) ($ops_status ?? '') === 'debt_saved'): ?><div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">Limit hutang disimpan.</div><?php endif; ?>
    <?php if ((string) ($ops_status ?? '') === 'debt_invalid'): ?><div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900">Kode mata uang harus 3 huruf (contoh: IDR, USD).</div><?php endif; ?>
    <div class="mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr><th class="px-4 py-3">Mata uang</th><th class="px-4 py-3">Batas hutang (minus)</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            <?php foreach ($limits as $row): ?>
                <tr>
                    <td class="px-4 py-3 font-semibold text-slate-900"><?= html_escape((string) $row['currency_code']) ?></td>
                    <td class="px-4 py-3 text-slate-700"><?= html_escape(number_format((float) $row['max_debt'], 0, ',', '.')) ?></td>
                    <td class="px-4 py-3"><?= ((int) $row['active'] === 1) ? 'Aktif' : 'Nonaktif' ?></td>
                    <td class="px-4 py-3">
                        <details>
                            <summary class="cursor-pointer font-semibold text-indigo-600">Ubah</summary>
                            <form method="post" action="/admin/ops/payouts/debt-limit" class="mt-3 flex flex-wrap items-end gap-2">
                                <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
                                <input type="hidden" name="action" value="save">
                                <input type="hidden" name="currency_code" value="<?= html_escape((string) $row['currency_code']) ?>">
                                <label class="text-xs font-semibold text-slate-700">Batas (nominal)<input type="number" min="0" step="1" name="max_debt" value="<?= (int) $row['max_debt'] ?>" class="mt-1 block min-h-10 w-40 rounded-lg border border-slate-300 px-2" <?= empty($ops_can_update) ? 'disabled' : '' ?>></label>
                                <label class="flex items-center gap-2 pb-2 text-xs font-semibold text-slate-700"><input type="checkbox" name="active" value="1" <?= ((int) $row['active'] === 1) ? 'checked' : '' ?> <?= empty($ops_can_update) ? 'disabled' : '' ?>> Aktif</label>
                                <button type="submit" class="min-h-10 rounded-lg bg-indigo-600 px-4 text-xs font-semibold text-white" <?= empty($ops_can_update) ? 'disabled' : '' ?>>Simpan</button>
                            </form>
                            <form method="post" action="/admin/ops/payouts/debt-limit" class="mt-2">
                                <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="currency_code" value="<?= html_escape((string) $row['currency_code']) ?>">
                                <button type="submit" class="text-xs font-semibold text-rose-600" <?= empty($ops_can_update) ? 'disabled' : '' ?>>Hapus</button>
                            </form>
                        </details>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$limits): ?><tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Belum ada limit hutang.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <form method="post" action="/admin/ops/payouts/debt-limit" class="space-y-4 rounded-t-2xl rounded-b-none border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
        <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
        <input type="hidden" name="action" value="save">
        <h2 class="text-lg font-bold text-slate-900">Tambah / ubah mata uang</h2>
        <div class="grid gap-4 sm:grid-cols-3">
            <label class="block text-sm font-semibold text-slate-800">Kode mata uang (3 huruf)<input type="text" maxlength="3" name="currency_code" placeholder="IDR" class="mt-1.5 min-h-12 w-full rounded-lg border border-slate-300 px-3 uppercase" <?= empty($ops_can_update) ? 'disabled' : '' ?>></label>
            <label class="block text-sm font-semibold text-slate-800">Batas hutang (nominal)<input type="number" min="0" step="1" name="max_debt" placeholder="100000" class="mt-1.5 min-h-12 w-full rounded-lg border border-slate-300 px-3" <?= empty($ops_can_update) ? 'disabled' : '' ?>></label>
            <label class="flex items-center gap-2 pt-7 text-sm font-semibold text-slate-800"><input type="checkbox" name="active" value="1" checked <?= empty($ops_can_update) ? 'disabled' : '' ?>> Aktif</label>
        </div>
        <button type="submit" class="min-h-11 rounded-lg bg-indigo-600 px-5 text-sm font-semibold text-white" <?= empty($ops_can_update) ? 'disabled' : '' ?>>Simpan</button>
    </form>
</main>
