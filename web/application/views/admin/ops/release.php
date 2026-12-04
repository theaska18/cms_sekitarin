<?php defined('BASEPATH') OR exit('No direct script access allowed');
$t = function ($key, $default) use ($labels) { return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $default; };
$latest = isset($ops_latest) ? $ops_latest : array();
$status = isset($ops_status) ? (string) $ops_status : '';
$error = isset($ops_error) ? (string) $ops_error : '';
$can = !empty($ops_can_update);
$apk = !empty($ops_apk_exists);
$size = isset($ops_apk_size) ? (int) $ops_apk_size : 0;
$messages = array(
  'published' => array('ok', $t('sek_app_release_published', 'Release published.')),
  'invalid_meta' => array('err', $t('sek_app_release_invalid_meta', 'Version must look like 0.12.255 and build must be a positive number.')),
  'invalid_apk' => array('err', $t('sek_app_release_invalid_apk', 'The uploaded file is not a valid APK (max 120 MB).')),
  'upload_failed' => array('err', $t('sek_app_release_upload_failed', 'Upload failed.')),
  'no_apk' => array('err', $t('sek_app_release_no_apk', 'Upload an APK first.')),
);
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-3xl sm:px-6 sm:py-8 lg:px-8">
    <nav class="mb-5 text-sm text-slate-500"><a class="underline" href="/admin/ops/overview"><?= html_escape($t('operational', 'Operations')) ?></a> / <span class="font-medium text-slate-800"><?= html_escape($t('sek_app_release_heading', 'App release')) ?></span></nav>
    <header class="mb-5"><h1 class="text-3xl font-bold text-slate-950"><?= html_escape($t('sek_app_release_heading', 'App release')) ?></h1><p class="mt-1 text-sm text-slate-600"><?= html_escape($t('sek_app_release_intro', 'Publish the APK and the version manifest served to the app.')) ?></p></header>
    <?php if ($status !== '' && isset($messages[$status])): ?><?php $m = $messages[$status]; ?><div class="mb-4 rounded-xl border p-4 text-sm <?= $m[0] === 'ok' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-900' ?>"><?= html_escape($m[1]) ?></div><?php endif; ?>
    <?php if ($error !== '' && isset($messages[$error])): ?><div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900"><?= html_escape($messages[$error][1]) ?></div><?php endif; ?>
    <section class="mb-5 rounded-xl border border-slate-200 bg-white p-5 text-sm">
        <h2 class="font-semibold text-slate-900"><?= html_escape($t('sek_app_release_current', 'Current release')) ?></h2>
        <dl class="mt-3 space-y-1">
            <div class="flex justify-between"><dt class="text-slate-500"><?= html_escape($t('sek_app_release_version', 'Version')) ?></dt><dd class="font-semibold"><?= html_escape((string) ($latest['version'] ?? '-')) ?>+<?= (int) ($latest['build'] ?? 0) ?></dd></div>
            <div class="flex justify-between"><dt class="text-slate-500"><?= html_escape($t('sek_app_release_published_at', 'Published')) ?></dt><dd><?= html_escape((string) ($latest['published_at'] ?? '-')) ?></dd></div>
            <div class="flex justify-between"><dt class="text-slate-500"><?= html_escape($t('sek_media_admin_size', 'Size')) ?></dt><dd><?= $apk ? number_format($size / 1048576, 1) . ' MB' : '-' ?></dd></div>
            <div class="flex justify-between gap-4"><dt class="text-slate-500">sha256</dt><dd class="break-all font-mono text-xs"><?= html_escape((string) ($latest['sha256'] ?? '-')) ?></dd></div>
        </dl>
    </section>
    <?php if ($can): ?>
    <form method="post" enctype="multipart/form-data" action="/admin/ops/release/publish" class="w-full space-y-6 rounded-t-2xl rounded-b-none border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
        <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="block text-sm font-semibold" for="rel-version"><?= html_escape($t('sek_app_release_version', 'Version')) ?></label><input id="rel-version" name="version" required value="<?= html_escape((string) ($latest['version'] ?? '')) ?>" placeholder="0.12.255" class="mt-1.5 min-h-12 w-full rounded-lg border border-slate-300 px-3 text-base text-slate-900 sm:text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"></div>
            <div><label class="block text-sm font-semibold" for="rel-build"><?= html_escape($t('sek_app_release_build', 'Build')) ?></label><input id="rel-build" name="build" type="number" required value="<?= (int) ($latest['build'] ?? 0) ?>" placeholder="2271" class="mt-1.5 min-h-12 w-full rounded-lg border border-slate-300 px-3 text-base text-slate-900 sm:text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"></div>
        </div>
        <div><label class="block text-sm font-semibold" for="rel-notes"><?= html_escape($t('sek_app_release_notes', 'Release notes')) ?></label><textarea id="rel-notes" name="notes" rows="3" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base text-slate-900 sm:text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"><?= html_escape((string) ($latest['notes'] ?? '')) ?></textarea></div>
        <div><label class="block text-sm font-semibold" for="rel-apk"><?= html_escape($t('sek_app_release_apk', 'APK file (optional if already uploaded)')) ?></label><input id="rel-apk" name="apk" type="file" accept=".apk,application/vnd.android.package-archive" class="mt-1 block w-full text-sm"><p class="mt-1 text-xs text-slate-500"><?= html_escape($t('sek_app_release_apk_hint', 'The sha256 and size are computed on the server and the app verifies them before installing.')) ?></p></div>
        <div class="sticky bottom-0 z-20 -mx-5 -mb-5 mt-8 flex flex-col-reverse gap-3 border-t border-slate-100 bg-white/10 px-5 pb-3 pt-4 backdrop-blur-sm sm:-mx-8 sm:-mb-8 sm:flex-row sm:justify-end sm:px-8"><button type="submit" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-indigo-600 px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"><?= html_escape($t('sek_app_release_publish', 'Publish release')) ?></button></div>
    </form>
    <?php else: ?><p class="text-sm text-slate-500"><?= html_escape($t('sek_app_release_readonly', 'You can view the release but not publish it.')) ?></p><?php endif; ?>
</main>
