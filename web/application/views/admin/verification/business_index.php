<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$t = function ($key, $default) use ($labels) {
    return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $default;
};
$status_labels = array(
    'none' => $t('sek_business_verification_none', 'Not submitted'),
    'pending' => $t('sek_business_verification_pending', 'Pending'),
    'approved' => $t('sek_business_verification_approved', 'Approved'),
    'rejected' => $t('sek_business_verification_rejected', 'Rejected'),
);
$status_classes = array(
    'none' => 'border-slate-200 bg-slate-50 text-slate-600',
    'pending' => 'border-amber-200 bg-amber-50 text-amber-800',
    'approved' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
    'rejected' => 'border-rose-200 bg-rose-50 text-rose-800',
);
$status = isset($business_status) ? (string) $business_status : 'pending';
$rows = isset($business_rows) ? $business_rows : array();
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-7xl sm:px-6 sm:py-8 lg:px-8">
    <nav aria-label="Breadcrumb" class="mb-5 text-sm text-slate-500"><ol class="flex flex-wrap items-center gap-2"><li><?= html_escape($t('application', 'Application')) ?></li><li aria-hidden="true">/</li><li><a class="underline" href="/admin/application/verification"><?= html_escape($t('sek_verification_heading', 'Identity verification')) ?></a></li><li aria-hidden="true">/</li><li aria-current="page" class="font-medium text-slate-800"><?= html_escape($t('sek_business_verification_heading', 'Business verification')) ?></li></ol></nav>
    <header class="mb-6 max-w-3xl">
        <h1 class="text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl"><?= html_escape($t('sek_business_verification_heading', 'Business verification')) ?></h1>
        <p class="mt-2 text-base leading-7 text-slate-600"><?= html_escape($t('sek_business_verification_intro', 'Drivers and couriers upload their vehicle registration (STNK), a photo of the vehicle with the plate visible, and a selfie with the vehicle. The registered plate must match the account plate and the face must match the verified identity.')) ?></p>
    </header>

    <?php if (!empty($verification_status_key)): ?>
        <?php
        $ok = in_array($verification_status_key, array('approved', 'rejected'), TRUE);
        $message = $ok
            ? $t('sek_business_verification_saved', 'Review saved.')
            : $t('sek_business_verification_error', 'The action failed.');
        ?>
        <div role="status" class="mb-5 rounded-xl border p-4 text-sm <?= $ok ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-900' ?>"><?= html_escape($message) ?></div>
    <?php endif; ?>

    <div class="mb-5 flex flex-wrap gap-2">
        <?php foreach (array('pending', 'approved', 'rejected', 'all') as $key): ?>
            <?php $label = $key === 'all' ? $t('sek_verification_filter_all', 'All') : (isset($status_labels[$key]) ? $status_labels[$key] : $key); ?>
            <a href="<?= html_escape($current_path . '?status=' . $key) ?>" class="rounded-full border px-3 py-1.5 text-sm font-medium <?= $status === $key ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-300 text-slate-700 hover:bg-slate-50' ?>"><?= html_escape($label) ?></a>
        <?php endforeach; ?>
    </div>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3"><?= html_escape($t('sek_business_verification_account', 'Business account')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_business_verification_owner', 'Owner')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_business_verification_plate', 'Plate')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_business_verification_status', 'Status')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_business_verification_ai', 'AI')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_business_verification_submitted', 'Submitted')) ?></th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (!$rows): ?>
                    <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500"><?= html_escape($t('sek_business_verification_empty', 'No submissions yet.')) ?></td></tr>
                <?php endif; ?>
                <?php foreach ($rows as $row): ?>
                    <?php $row_status = (string) ($row['business_verify_status'] ?? 'none'); ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <div class="font-medium text-slate-900"><?= html_escape((string) $row['display_name']) ?></div>
                            <div class="text-xs text-slate-500">@<?= html_escape((string) $row['handle']) ?> · <?= html_escape((string) $row['type_code']) ?></div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="text-slate-800"><?= html_escape((string) ($row['owner_name'] ?? '')) ?></div>
                            <div class="text-xs text-slate-500"><?= html_escape((string) ($row['owner_email'] ?? '')) ?></div>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs"><?= html_escape((string) ($row['vehicle_plate'] ?? '-')) ?></td>
                        <td class="px-4 py-3"><span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold <?= $status_classes[$row_status] ?? $status_classes['none'] ?>"><?= html_escape($status_labels[$row_status] ?? $row_status) ?></span></td>
                        <td class="px-4 py-3 text-xs text-slate-600">
                            <?php if (!empty($row['business_ai_status'])): ?>
                                <div class="font-semibold"><?= html_escape((string) $row['business_ai_status']) ?><?= $row['business_ai_score'] !== NULL ? ' · ' . html_escape(number_format((float) $row['business_ai_score'], 2)) : '' ?></div>
                                <?php if (!empty($row['business_ai_reason'])): ?><div class="mt-0.5 max-w-xs text-slate-500"><?= html_escape((string) $row['business_ai_reason']) ?></div><?php endif; ?>
                            <?php else: ?><span class="text-slate-400">—</span><?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-500"><?= html_escape((string) ($row['business_verify_submitted_at'] ?? '-')) ?></td>
                        <td class="px-4 py-3 text-right"><a class="font-semibold text-slate-900 underline" href="<?= html_escape($current_path . '/' . (int) $row['account_id']) ?>"><?= html_escape($t('sek_business_verification_review', 'Review')) ?></a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>
