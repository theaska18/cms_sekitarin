<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$t = function ($key, $default) use ($labels) {
    return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $default;
};
$account = isset($business) ? $business : array();
$media = isset($business_media) ? $business_media : array();
$status = (string) ($account['business_verify_status'] ?? 'none');
$status_labels = array(
    'none' => $t('sek_business_verification_none', 'Not submitted'),
    'pending' => $t('sek_business_verification_pending', 'Pending'),
    'approved' => $t('sek_business_verification_approved', 'Approved'),
    'rejected' => $t('sek_business_verification_rejected', 'Rejected'),
);
$images = array(
    'stnk_media_id' => array($t('sek_business_verification_stnk', 'Vehicle registration (STNK)'), 'stnk'),
    'vehicle_photo_media_id' => array($t('sek_business_verification_vehicle', 'Vehicle photo with plate'), 'vehicle'),
    'vehicle_selfie_media_id' => array($t('sek_business_verification_selfie', 'Selfie with the vehicle'), 'selfie'),
);
$can_review = !empty($verification_can_review);
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-7xl sm:px-6 sm:py-8 lg:px-8">
    <nav aria-label="Breadcrumb" class="mb-5 text-sm text-slate-500"><ol class="flex flex-wrap items-center gap-2"><li><?= html_escape($t('application', 'Application')) ?></li><li aria-hidden="true">/</li><li><a class="underline" href="<?= html_escape($current_path) ?>"><?= html_escape($t('sek_business_verification_heading', 'Business verification')) ?></a></li><li aria-hidden="true">/</li><li aria-current="page" class="font-medium text-slate-800"><?= html_escape((string) $account['display_name']) ?></li></ol></nav>

    <header class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl"><?= html_escape((string) $account['display_name']) ?></h1>
            <p class="mt-1 text-sm text-slate-600">@<?= html_escape((string) $account['handle']) ?> · <?= html_escape((string) $account['type_code']) ?> · <?= html_escape((string) ($account['owner_name'] ?? '')) ?></p>
        </div>
        <span class="inline-flex rounded-full border px-3 py-1 text-sm font-semibold <?= $status === 'approved' ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : ($status === 'rejected' ? 'border-rose-200 bg-rose-50 text-rose-800' : 'border-amber-200 bg-amber-50 text-amber-800') ?>"><?= html_escape($status_labels[$status] ?? $status) ?></span>
    </header>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-lg font-semibold text-slate-900"><?= html_escape($t('sek_business_verification_account', 'Business account')) ?></h2>
            <dl class="mt-4 grid grid-cols-1 gap-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-slate-500"><?= html_escape($t('sek_business_verification_plate', 'Plate')) ?></dt><dd class="font-mono font-medium text-slate-900"><?= html_escape((string) ($account['vehicle_plate'] ?? '-')) ?></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500"><?= html_escape($t('sek_business_verification_identity', 'Personal identity')) ?></dt><dd class="font-medium <?= (string) ($account['identity_status'] ?? '') === 'verified' ? 'text-emerald-700' : 'text-rose-700' ?>"><?= html_escape((string) ($account['identity_status'] ?? 'none')) ?></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500"><?= html_escape($t('sek_business_verification_submitted', 'Submitted')) ?></dt><dd class="font-medium text-slate-900"><?= html_escape((string) ($account['business_verify_submitted_at'] ?? '-')) ?></dd></div>
                <?php if (!empty($account['location_suspect'])): ?>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500"><?= html_escape($t('sek_business_verification_gps', 'GPS')) ?></dt><dd class="font-medium text-rose-700"><?= html_escape((string) ($account['location_suspect_reason'] ?? 'suspect')) ?></dd></div>
                <?php endif; ?>
            </dl>
            <?php if (!empty($account['business_verify_note'])): ?>
                <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-900"><?= html_escape((string) $account['business_verify_note']) ?></div>
            <?php endif; ?>
        </section>

        <section class="rounded-xl border border-indigo-200 bg-indigo-50 p-5 text-sm text-indigo-950">
            <h2 class="text-lg font-semibold"><?= html_escape($t('sek_business_verification_ai', 'AI review')) ?></h2>
            <dl class="mt-3 space-y-2">
                <div class="flex justify-between gap-4"><dt class="text-indigo-800"><?= html_escape($t('sek_business_verification_status', 'Status')) ?></dt><dd class="font-semibold"><?= html_escape((string) ($account['business_ai_status'] ?? '-')) ?></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-indigo-800"><?= html_escape($t('sek_verification_ai_score', 'Confidence')) ?></dt><dd class="font-semibold"><?= $account['business_ai_score'] !== NULL ? html_escape(number_format((float) $account['business_ai_score'], 2)) : '-' ?></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-indigo-800"><?= html_escape($t('sek_verification_ai_checked', 'Checked')) ?></dt><dd><?= html_escape((string) ($account['business_ai_checked_at'] ?? '-')) ?></dd></div>
            </dl>
            <?php if (!empty($account['business_ai_reason'])): ?><p class="mt-3 text-indigo-900"><?= html_escape((string) $account['business_ai_reason']) ?></p><?php endif; ?>
        </section>
    </div>

    <section class="mt-6 rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="text-lg font-semibold text-slate-900"><?= html_escape($t('sek_business_verification_documents', 'Documents')) ?></h2>
        <div class="mt-4 grid gap-5 sm:grid-cols-3">
            <?php foreach ($images as $field => $info): ?>
                <figure>
                    <figcaption class="mb-2 text-sm font-medium text-slate-600"><?= html_escape($info[0]) ?></figcaption>
                    <?php if (!empty($media[$field]['media_id'])): ?>
                        <a href="<?= html_escape($current_path . '/' . (int) $account['account_id'] . '/media/' . $info[1]) ?>" target="_blank" rel="noopener"><img class="max-h-72 w-full rounded-lg border border-slate-200 object-contain" src="<?= html_escape($current_path . '/' . (int) $account['account_id'] . '/media/' . $info[1]) ?>" alt="<?= html_escape($info[0]) ?>"></a>
                    <?php else: ?>
                        <p class="rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm text-slate-500"><?= html_escape($t('sek_business_verification_missing', 'Not uploaded.')) ?></p>
                    <?php endif; ?>
                </figure>
            <?php endforeach; ?>
        </div>
    </section>

    <?php if ($status === 'pending' && $can_review): ?>
        <section class="mt-6 grid gap-4 sm:grid-cols-2">
            <form method="post" action="<?= html_escape($current_path . '/' . (int) $account['account_id'] . '/approve') ?>" class="rounded-xl border border-emerald-200 bg-emerald-50 p-5">
                <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
                <h2 class="text-lg font-semibold text-emerald-900"><?= html_escape($t('sek_business_verification_approve', 'Approve business')) ?></h2>
                <p class="mt-1 text-sm text-emerald-800"><?= html_escape($t('sek_business_verification_approve_hint', 'The account gets the green verified badge.')) ?></p>
                <button type="submit" class="mt-4 min-h-10 rounded-lg bg-emerald-600 px-4 text-sm font-semibold text-white hover:bg-emerald-700"><?= html_escape($t('sek_business_verification_approve', 'Approve business')) ?></button>
            </form>
            <form method="post" action="<?= html_escape($current_path . '/' . (int) $account['account_id'] . '/reject') ?>" class="rounded-xl border border-rose-200 bg-rose-50 p-5">
                <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
                <h2 class="text-lg font-semibold text-rose-900"><?= html_escape($t('sek_business_verification_reject', 'Reject')) ?></h2>
                <input type="text" name="reject_reason" maxlength="255" placeholder="<?= html_escape($t('sek_verification_notes', 'Reviewer notes')) ?>" class="mt-3 min-h-10 w-full rounded-lg border border-rose-300 px-3 text-sm">
                <button type="submit" class="mt-4 min-h-10 rounded-lg bg-rose-600 px-4 text-sm font-semibold text-white hover:bg-rose-700"><?= html_escape($t('sek_business_verification_reject', 'Reject')) ?></button>
            </form>
        </section>
    <?php endif; ?>

    <section class="mt-6 rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="text-lg font-semibold text-slate-900"><?= html_escape($t('sek_business_verification_history', 'History')) ?></h2>
        <?php $events = isset($business_events) ? $business_events : array(); ?>
        <?php if (!$events): ?>
            <p class="mt-2 text-sm text-slate-500"><?= html_escape($t('sek_business_verification_no_history', 'No activity yet.')) ?></p>
        <?php else: ?>
            <ol class="mt-3 space-y-2 text-sm">
                <?php foreach ($events as $event): ?>
                    <li class="flex flex-wrap justify-between gap-2 border-b border-slate-100 pb-2 last:border-0">
                        <span class="font-medium text-slate-800"><?= html_escape((string) $event['action']) ?></span>
                        <span class="text-xs text-slate-500"><?= html_escape((string) $event['created_at']) ?> UTC<?= !empty($event['actor_user_id']) ? ' · admin #' . (int) $event['actor_user_id'] : '' ?></span>
                        <?php if (!empty($event['notes'])): ?><span class="w-full text-slate-600"><?= html_escape((string) $event['notes']) ?></span><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>
</main>
