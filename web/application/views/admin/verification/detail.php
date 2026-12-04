<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$t = function ($key, $default) use ($labels) {
    return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $default;
};
$v = $verification;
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
$status_messages = array(
    'approved' => array('ok', $t('sek_verification_approved', 'Identity approved.')),
    'rejected' => array('ok', $t('sek_verification_rejected', 'Submission rejected.')),
    'revoked' => array('ok', $t('sek_verification_revoked', 'Verification revoked.')),
    'nik_taken' => array('err', $t('sek_verification_nik_taken', 'This NIK is already linked to another user.')),
    'error' => array('err', $t('sek_verification_error', 'The action failed.')),
    'ai_error' => array('err', $t('sek_verification_ai_error', 'AI review failed. The submission stays pending for manual review.')),
    'ai_unavailable' => array('err', $t('sek_verification_ai_unavailable', 'AI verification is not configured or disabled.')),
    'ai_manual' => array('err', $t('sek_verification_ai_manual', 'AI is unsure about the photo or face. The submission is left for manual review.')),
    'ai_queued' => array('ok', $t('sek_verification_ai_queued', 'AI review queued. The worker will update this submission shortly.')),
);
$status = (string) $v['status'];
$identity_verified = !empty($verification_identity);
$nik_full = isset($verification_full_nik) ? $verification_full_nik : NULL;
$reasons = array(
    'blurry' => $t('sek_verification_reason_blurry', 'Photos are unclear'),
    'mismatch' => $t('sek_verification_reason_mismatch', 'NIK and name do not match'),
    'not_owner' => $t('sek_verification_reason_not_owner', 'Not the owner of the e-KTP'),
    'duplicate' => $t('sek_verification_reason_duplicate', 'Duplicate account'),
    'other' => $t('sek_verification_reason_other', 'Other'),
);
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-6xl sm:px-6 sm:py-8 lg:px-8">
    <nav aria-label="Breadcrumb" class="mb-5 text-sm text-slate-500"><ol class="flex flex-wrap items-center gap-2"><li><a class="underline" href="<?= html_escape($current_path) ?>"><?= html_escape($t('sek_verification_heading', 'Identity verification')) ?></a></li><li aria-hidden="true">/</li><li aria-current="page" class="font-medium text-slate-800">#<?= (int) $v['verification_id'] ?></li></ol></nav>

    <?php if (!empty($verification_status_key) && isset($status_messages[$verification_status_key])): ?>
        <?php $message = $status_messages[$verification_status_key]; ?>
        <div role="status" class="mb-5 rounded-xl border p-4 text-sm <?= $message[0] === 'ok' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-900' ?>"><?= html_escape($message[1]) ?></div>
    <?php endif; ?>

    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-slate-950"><?= html_escape((string) $v['full_name']) ?></h1>
            <p class="mt-1 text-sm text-slate-600"><?= html_escape((string) $v['email']) ?> · <?= html_escape((string) $v['user_display_name']) ?></p>
        </div>
        <div class="flex items-center gap-3">
            <span class="inline-flex rounded-full border px-3 py-1 text-sm font-semibold <?= $status_classes[$status] ?? '' ?>"><?= html_escape($status_labels[$status] ?? $status) ?></span>
            <?php if ($identity_verified): ?><span class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-sm font-semibold text-emerald-800">✓ <?= html_escape($t('sek_verification_verified', 'Verified')) ?></span><?php endif; ?>
            <a href="<?= html_escape($current_path) ?>" class="text-sm font-semibold text-slate-700 underline"><?= html_escape($t('sek_verification_back', 'Back to list')) ?></a>
        </div>
    </div>

    <?php if (!empty($v['ai_status'])): ?>
        <?php $ai_status = (string) $v['ai_status']; ?>
        <section class="mb-6 rounded-xl border border-indigo-200 bg-indigo-50 p-5 text-sm text-indigo-950">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-base font-semibold"><?= html_escape($t('sek_verification_ai', 'AI review')) ?></h2>
                <span class="inline-flex rounded-full border border-indigo-300 bg-white px-2.5 py-0.5 text-xs font-semibold"><?= html_escape($t('sek_verification_ai_status', 'AI status')) ?>: <?= html_escape($ai_status) ?></span>
                <?php if ($v['ai_score'] !== NULL): ?><span class="text-xs"><?= html_escape($t('sek_verification_ai_score', 'Confidence')) ?>: <?= html_escape(number_format((float) $v['ai_score'], 2)) ?></span><?php endif; ?>
                <?php if (!empty($v['ai_model'])): ?><span class="text-xs"><?= html_escape($t('sek_verification_ai_model', 'Model')) ?>: <?= html_escape((string) $v['ai_model']) ?></span><?php endif; ?>
            </div>
            <?php if (!empty($v['ai_reason'])): ?><p class="mt-2"><?= html_escape($t('sek_verification_ai_reason', 'Reason')) ?>: <?= html_escape((string) $v['ai_reason']) ?></p><?php endif; ?>
            <?php if (!empty($v['ai_checked_at'])): ?><p class="mt-1 text-xs text-indigo-800"><?= html_escape($t('sek_verification_ai_checked', 'Checked')) ?>: <?= html_escape((string) $v['ai_checked_at']) ?></p><?php endif; ?>
        </section>
    <?php endif; ?>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-lg font-semibold text-slate-900"><?= html_escape($t('sek_verification_identity', 'Identity')) ?></h2>
            <dl class="mt-4 grid grid-cols-1 gap-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-slate-500"><?= html_escape($t('sek_verification_document', 'Document')) ?></dt><dd class="font-medium text-slate-900"><?= html_escape((isset($v['document_type']) && $v['document_type'] === 'sim') ? 'SIM' : 'e-KTP') ?></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500"><?= html_escape($t('sek_verification_full_name', 'Name on document')) ?></dt><dd class="font-medium text-slate-900"><?= html_escape((string) $v['full_name']) ?></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500"><?= html_escape($t('sek_verification_nik', 'NIK')) ?></dt><dd class="font-mono"><span id="nik-masked"><?= html_escape((string) $v['nik_masked']) ?></span><span id="nik-full" class="hidden"><?= html_escape($nik_full !== NULL && $nik_full !== '' ? (string) $nik_full : '-') ?></span></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500"><?= html_escape($t('sek_verification_submitted', 'Submitted')) ?></dt><dd class="font-medium text-slate-900"><?= html_escape((string) $v['submitted_at']) ?> UTC</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500"><?= html_escape($t('sek_verification_attempts', 'Attempt')) ?></dt><dd class="font-medium text-slate-900"><?= (int) $v['attempts'] ?></dd></div>
                <?php if (!empty($v['reviewed_at'])): ?><div class="flex justify-between gap-4"><dt class="text-slate-500"><?= html_escape($t('sek_verification_history', 'History')) ?></dt><dd class="font-medium text-slate-900"><?= html_escape((string) $v['reviewed_at']) ?> UTC</dd></div><?php endif; ?>
            </dl>
            <?php if ($nik_full !== NULL && $nik_full !== ''): ?>
                <button type="button" id="nik-toggle" class="mt-4 text-sm font-semibold text-slate-900 underline"><?= html_escape($t('sek_verification_show_nik', 'Show full NIK')) ?></button>
            <?php else: ?>
                <p class="mt-4 text-xs text-slate-500"><?= html_escape($t('sek_verification_nik_purged', 'Full NIK has been deleted after retention.')) ?></p>
            <?php endif; ?>
            <?php if (!empty($v['documents_purged_at'])): ?>
                <p class="mt-1 text-xs text-amber-700"><?= html_escape($t('sek_verification_documents_purged', 'Documents were deleted on')) ?> <?= html_escape((string) $v['documents_purged_at']) ?> UTC.</p>
            <?php endif; ?>
            <?php if (!empty($v['note'])): ?>
                <div class="mt-5 rounded-lg bg-slate-50 p-3 text-sm"><div class="text-xs font-semibold uppercase text-slate-500"><?= html_escape($t('sek_verification_user_note', 'User note')) ?></div><p class="mt-1 text-slate-800"><?= html_escape((string) $v['note']) ?></p></div>
            <?php endif; ?>
            <?php if (!empty($v['reject_reason'])): ?>
                <div class="mt-5 rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-900"><div class="text-xs font-semibold uppercase"><?= html_escape($t('sek_verification_notes', 'Reviewer notes')) ?></div><p class="mt-1"><?= html_escape((string) $v['reject_reason']) ?></p></div>
            <?php endif; ?>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-lg font-semibold text-slate-900"><?= html_escape($t('sek_verification_accounts', 'Accounts')) ?></h2>
            <p class="mt-1 text-xs text-slate-500"><?= html_escape($t('sek_verification_accounts_hint', 'Approving verifies every account below.')) ?></p>
            <ul class="mt-3 divide-y divide-slate-100 text-sm">
                <?php foreach ($verification_accounts as $account): ?>
                    <li class="flex items-center justify-between gap-3 py-2">
                        <div><div class="font-medium text-slate-900"><?= html_escape((string) $account['display_name']) ?></div><div class="text-xs text-slate-500">@<?= html_escape((string) $account['handle']) ?> · <?= html_escape((string) $account['label_id']) ?></div></div>
                        <span class="text-xs font-semibold <?= $identity_verified || !empty($account['verified_at']) ? 'text-emerald-700' : 'text-slate-400' ?>"><?= $identity_verified || !empty($account['verified_at']) ? '✓ ' . html_escape($t('sek_verification_verified', 'Verified')) : html_escape($t('sek_verification_unverified', 'Not verified')) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>

    <section class="mt-6 rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="text-lg font-semibold text-slate-900"><?= html_escape($t('sek_verification_documents', 'Documents')) ?></h2>
        <div class="mt-4 grid gap-5 sm:grid-cols-2">
            <figure>
                <figcaption class="mb-2 text-sm font-medium text-slate-600"><?= html_escape($t('sek_verification_ktp', 'e-KTP photo')) ?></figcaption>
                <?php if (!empty($v['ktp_path'])): ?>
                    <a href="<?= html_escape($current_path . '/' . (int) $v['verification_id'] . '/media/ktp') ?>" target="_blank" rel="noopener"><img class="max-h-72 w-full rounded-lg border border-slate-200 object-contain" src="<?= html_escape($current_path . '/' . (int) $v['verification_id'] . '/media/ktp') ?>" alt="e-KTP"></a>
                <?php else: ?>
                    <p class="rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm text-slate-500"><?= html_escape($t('sek_verification_documents_purged', 'Documents deleted.')) ?></p>
                <?php endif; ?>
            </figure>
            <figure>
                <figcaption class="mb-2 text-sm font-medium text-slate-600"><?= html_escape($t('sek_verification_selfie', 'Selfie holding e-KTP')) ?></figcaption>
                <?php if (!empty($v['selfie_path'])): ?>
                    <a href="<?= html_escape($current_path . '/' . (int) $v['verification_id'] . '/media/selfie') ?>" target="_blank" rel="noopener"><img class="max-h-72 w-full rounded-lg border border-slate-200 object-contain" src="<?= html_escape($current_path . '/' . (int) $v['verification_id'] . '/media/selfie') ?>" alt="Selfie"></a>
                <?php else: ?>
                    <p class="rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm text-slate-500"><?= html_escape($t('sek_verification_documents_purged', 'Documents deleted.')) ?></p>
                <?php endif; ?>
            </figure>
        </div>
    </section>

    <?php if ($status === 'pending' && !empty($verification_can_review)
        && in_array((string) ($v['ai_status'] ?? ''), array('', 'error', 'skipped', 'manual'), TRUE)): ?>
        <section class="mt-6 rounded-xl border border-indigo-200 bg-indigo-50 p-5">
            <h2 class="text-lg font-semibold text-indigo-950"><?= html_escape($t('sek_verification_ai_review', 'Review again with AI')) ?></h2>
            <p class="mt-1 text-sm text-indigo-900"><?= html_escape($t('sek_verification_ai_review_hint', 'Run the configured AI reviewer again. If it still fails, the submission remains pending for manual review.')) ?></p>
            <form method="post" action="<?= html_escape($current_path . '/' . (int) $v['verification_id'] . '/ai-review') ?>" class="mt-3">
                <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
                <button type="submit" class="min-h-10 rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white hover:bg-indigo-700"><?= html_escape($t('sek_verification_ai_review', 'Review again with AI')) ?></button>
            </form>
        </section>
    <?php endif; ?>

    <?php if ($status === 'pending' && !empty($verification_can_review)): ?>
        <section class="mt-6 grid gap-4 sm:grid-cols-2">
            <form method="post" action="<?= html_escape($current_path . '/' . (int) $v['verification_id'] . '/approve') ?>" class="rounded-xl border border-emerald-200 bg-emerald-50 p-5">
                <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
                <h2 class="text-lg font-semibold text-emerald-900"><?= html_escape($t('sek_verification_approve', 'Approve identity')) ?></h2>
                <p class="mt-1 text-sm text-emerald-800"><?= html_escape($t('sek_verification_accounts_hint', '')) ?></p>
                <button type="submit" class="mt-4 min-h-10 rounded-lg bg-emerald-600 px-4 text-sm font-semibold text-white hover:bg-emerald-700"><?= html_escape($t('sek_verification_approve', 'Approve identity')) ?></button>
            </form>
            <form method="post" action="<?= html_escape($current_path . '/' . (int) $v['verification_id'] . '/reject') ?>" class="rounded-xl border border-rose-200 bg-rose-50 p-5">
                <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
                <h2 class="text-lg font-semibold text-rose-900"><?= html_escape($t('sek_verification_reject', 'Reject')) ?></h2>
                <label class="mt-3 block text-sm font-medium text-rose-900"><?= html_escape($t('sek_verification_reject_reason', 'Reason')) ?>
                    <select name="reject_code" class="mt-1 min-h-10 w-full rounded-lg border border-rose-300 px-3">
                        <?php foreach ($reasons as $code => $label): ?><option value="<?= html_escape($code) ?>"><?= html_escape($label) ?></option><?php endforeach; ?>
                    </select>
                </label>
                <input type="text" name="reject_reason" maxlength="255" placeholder="<?= html_escape($t('sek_verification_notes', 'Reviewer notes')) ?>" class="mt-2 min-h-10 w-full rounded-lg border border-rose-300 px-3 text-sm">
                <button type="submit" class="mt-4 min-h-10 rounded-lg bg-rose-600 px-4 text-sm font-semibold text-white hover:bg-rose-700"><?= html_escape($t('sek_verification_reject', 'Reject')) ?></button>
            </form>
        </section>
    <?php endif; ?>

    <?php if ($identity_verified && !empty($verification_can_revoke)): ?>
        <section class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-5">
            <h2 class="text-lg font-semibold text-amber-900"><?= html_escape($t('sek_verification_revoke', 'Revoke verification')) ?></h2>
            <p class="mt-1 text-sm text-amber-800"><?= html_escape($t('sek_verification_revoke_confirm', 'Revoke this identity? Every account of this user loses the verified badge.')) ?></p>
            <form method="post" action="<?= html_escape($current_path . '/' . (int) $v['verification_id'] . '/revoke') ?>" class="mt-3 flex flex-wrap gap-2" data-web-confirm data-web-confirm-title="<?= html_escape($t('sek_verification_revoke', 'Revoke verification')) ?>" data-web-confirm-message="<?= html_escape($t('sek_verification_revoke_confirm', 'Revoke this identity?')) ?>" data-web-confirm-accept="<?= html_escape($t('sek_verification_revoke', 'Revoke')) ?>">
                <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
                <input type="text" name="reject_reason" maxlength="255" placeholder="<?= html_escape($t('sek_verification_notes', 'Reviewer notes')) ?>" class="min-h-10 flex-1 rounded-lg border border-amber-300 px-3 text-sm">
                <button type="submit" class="min-h-10 rounded-lg bg-amber-600 px-4 text-sm font-semibold text-white hover:bg-amber-700"><?= html_escape($t('sek_verification_revoke', 'Revoke')) ?></button>
            </form>
        </section>
    <?php endif; ?>

    <section class="mt-6 rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="text-lg font-semibold text-slate-900"><?= html_escape($t('sek_verification_history', 'History')) ?></h2>
        <ol class="mt-3 space-y-2 text-sm">
            <?php foreach ($verification_events as $event): ?>
                <li class="flex flex-wrap justify-between gap-2 border-b border-slate-100 pb-2 last:border-0">
                    <span class="font-medium text-slate-800"><?= html_escape((string) $event['action']) ?></span>
                    <span class="text-xs text-slate-500"><?= html_escape((string) $event['created_at']) ?> UTC<?= !empty($event['actor_user_id']) ? ' · admin #' . (int) $event['actor_user_id'] : '' ?></span>
                    <?php if (!empty($event['notes'])): ?><span class="w-full text-slate-600"><?= html_escape((string) $event['notes']) ?></span><?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    </section>
</main>
<script>
(function () {
    var toggle = document.getElementById('nik-toggle');
    var masked = document.getElementById('nik-masked');
    var full = document.getElementById('nik-full');
    if (!toggle || !masked || !full) return;
    toggle.addEventListener('click', function () {
        var showFull = full.classList.contains('hidden');
        full.classList.toggle('hidden', !showFull);
        masked.classList.toggle('hidden', showFull);
        toggle.textContent = showFull
            ? <?= json_encode($t('sek_verification_hide_nik', 'Hide NIK')) ?>
            : <?= json_encode($t('sek_verification_show_nik', 'Show full NIK')) ?>;
    });
})();
</script>
