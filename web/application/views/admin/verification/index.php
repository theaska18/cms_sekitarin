<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$t = function ($key, $default) use ($labels) {
    return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $default;
};
$status_messages = array(
    'approved' => array('ok', $t('sek_verification_approved', 'Identity approved.')),
    'rejected' => array('ok', $t('sek_verification_rejected', 'Submission rejected.')),
    'revoked' => array('ok', $t('sek_verification_revoked', 'Verification revoked.')),
    'nik_taken' => array('err', $t('sek_verification_nik_taken', 'This NIK is already linked to another user.')),
    'error' => array('err', $t('sek_verification_error', 'The action failed.')),
    'invalid' => array('err', $t('sek_verification_invalid', 'Invalid request.')),
);
$counts = isset($verification_counts) ? $verification_counts : array('pending' => 0, 'approved' => 0, 'rejected' => 0);
$status_labels = array(
    'pending' => $t('sek_verification_filter_pending', 'Pending'),
    'approved' => $t('sek_verification_filter_approved', 'Approved'),
    'rejected' => $t('sek_verification_filter_rejected', 'Rejected'),
);
$status_classes = array(
    'pending' => 'border-amber-200 bg-amber-50 text-amber-800',
    'approved' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
    'rejected' => 'border-rose-200 bg-rose-50 text-rose-800',
);
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-7xl sm:px-6 sm:py-8 lg:px-8">
    <nav aria-label="Breadcrumb" class="mb-5 text-sm text-slate-500"><ol class="flex flex-wrap items-center gap-2"><li><?= html_escape($t('application', 'Application')) ?></li><li aria-hidden="true">/</li><li aria-current="page" class="font-medium text-slate-800"><?= html_escape($t('sek_verification_heading', 'Identity verification')) ?></li></ol></nav>
    <header class="mb-6 flex flex-wrap items-end justify-between gap-3"><div class="max-w-3xl"><h1 class="text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl"><?= html_escape($t('sek_verification_heading', 'Identity verification')) ?></h1><p class="mt-2 text-base leading-7 text-slate-600"><?= html_escape($t('sek_verification_intro', '')) ?></p></div><a class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-800 hover:bg-slate-50" href="/admin/application/verification/business"><?= html_escape($t('sek_business_verification_heading', 'Business verification')) ?></a></header>

    <?php if (!empty($verification_status_key) && isset($status_messages[$verification_status_key])): ?>
        <?php $message = $status_messages[$verification_status_key]; ?>
        <div role="status" class="mb-5 rounded-xl border p-4 text-sm <?= $message[0] === 'ok' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-900' ?>"><?= html_escape($message[1]) ?></div>
    <?php endif; ?>
    <?php if (empty($verification_ready)): ?><div role="status" class="mb-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950"><?= html_escape($t('sek_verification_unavailable', 'Run the migrations.')) ?></div><?php endif; ?>

    <form method="get" action="<?= html_escape($current_path) ?>" class="mb-5 flex flex-wrap items-end gap-3">
        <div class="flex flex-wrap gap-2">
            <a href="<?= html_escape($current_path) ?>" class="rounded-full border px-3 py-1.5 text-sm font-medium <?= $verification_status === '' ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-300 text-slate-700 hover:bg-slate-50' ?>"><?= html_escape($t('sek_verification_filter_all', 'All')) ?> (<?= (int) ($counts['pending'] + $counts['approved'] + $counts['rejected']) ?>)</a>
            <?php foreach (array('pending', 'approved', 'rejected') as $key): ?>
                <a href="<?= html_escape($current_path . '?status=' . $key) ?>" class="rounded-full border px-3 py-1.5 text-sm font-medium <?= $verification_status === $key ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-300 text-slate-700 hover:bg-slate-50' ?>"><?= html_escape($status_labels[$key]) ?> (<?= (int) $counts[$key] ?>)</a>
            <?php endforeach; ?>
        </div>
        <div class="ml-auto flex items-end gap-2">
            <label class="text-sm text-slate-700"><span class="sr-only"><?= html_escape($t('sek_verification_search', 'Search')) ?></span>
                <input type="search" name="search" value="<?= html_escape($verification_search) ?>" placeholder="<?= html_escape($t('sek_verification_search', 'Search name, email, or NIK')) ?>" class="min-h-10 w-64 rounded-lg border border-slate-300 px-3 text-sm">
            </label>
            <?php if ($verification_status !== ''): ?><input type="hidden" name="status" value="<?= html_escape($verification_status) ?>"><?php endif; ?>
            <button type="submit" class="min-h-10 rounded-lg bg-slate-900 px-4 text-sm font-semibold text-white hover:bg-slate-800"><?= html_escape($t('search', 'Search')) ?></button>
        </div>
    </form>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3"><?= html_escape($t('sek_verification_user', 'User')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_verification_full_name', 'Name on e-KTP')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_verification_nik', 'NIK')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_verification_accounts', 'Accounts')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_verification_attempts', 'Attempt')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_verification_submitted', 'Submitted')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_verification_status', 'Status')) ?></th>
                    <th class="px-4 py-3 text-right"><?= html_escape($t('sek_verification_actions', 'Actions')) ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($verification_rows)): ?>
                    <tr><td colspan="8" class="px-4 py-10 text-center text-slate-500"><?= html_escape($t('sek_verification_empty', 'No submissions yet.')) ?></td></tr>
                <?php endif; ?>
                <?php foreach ($verification_rows as $row): ?>
                    <?php $status = (string) $row['status']; ?>
                    <tr class="align-top">
                        <td class="px-4 py-3">
                            <div class="font-semibold text-slate-900"><?= html_escape((string) $row['user_display_name']) ?></div>
                            <div class="text-xs text-slate-500"><?= html_escape((string) $row['email']) ?></div>
                        </td>
                        <td class="px-4 py-3"><?= html_escape((string) $row['full_name']) ?></td>
                        <td class="px-4 py-3 font-mono text-xs"><?= html_escape((string) $row['nik_masked']) ?></td>
                        <td class="px-4 py-3"><?= (int) $row['account_count'] ?></td>
                        <td class="px-4 py-3"><?= (int) $row['attempts'] ?></td>
                        <td class="px-4 py-3 whitespace-nowrap"><?= html_escape((string) $row['submitted_at']) ?> UTC</td>
                        <td class="px-4 py-3"><span class="inline-flex rounded-full border px-2 py-0.5 text-xs font-semibold <?= $status_classes[$status] ?? '' ?>"><?= html_escape($status_labels[$status] ?? $status) ?></span></td>
                        <td class="px-4 py-3 text-right"><a class="font-semibold text-slate-900 underline" href="<?= html_escape($current_path . '/' . (int) $row['verification_id']) ?>"><?= html_escape($t('sek_verification_detail', 'Detail')) ?></a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($verification_page_count > 1): ?>
        <nav class="mt-5 flex items-center justify-between text-sm text-slate-600" aria-label="Pagination">
            <span><?= (int) $verification_total ?> <?= html_escape($t('sek_verification_heading', 'submissions')) ?></span>
            <div class="flex gap-2">
                <?php for ($p = 1; $p <= $verification_page_count; $p++): ?>
                    <?php $query = http_build_query(array_filter(array('status' => $verification_status, 'search' => $verification_search, 'page' => $p))); ?>
                    <a href="<?= html_escape($current_path . ($query !== '' ? '?' . $query : '')) ?>" class="rounded-lg border px-3 py-1.5 <?= $p === $verification_page ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-300 hover:bg-slate-50' ?>"><?= $p ?></a>
                <?php endfor; ?>
            </div>
        </nav>
    <?php endif; ?>
</main>
