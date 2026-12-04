<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$t = function ($key, $default) use ($labels) {
    return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $default;
};
$base = '/admin/application/areas';
$reasons = array(
    'name' => $t('sek_areas_reason_name', 'Building name is incorrect'),
    'missing' => $t('sek_areas_reason_missing', 'Building no longer exists'),
    'location' => $t('sek_areas_reason_location', 'Area location is wrong'),
    'other' => $t('sek_areas_reason_other', 'Other'),
);
$filter = isset($area_report_filter) ? (string) $area_report_filter : 'open';
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-7xl sm:px-6 sm:py-8 lg:px-8">
    <nav aria-label="Breadcrumb" class="mb-5 text-sm text-slate-500"><ol class="flex flex-wrap items-center gap-2"><li><?= html_escape($t('application', 'Application')) ?></li><li aria-hidden="true">/</li><li><a class="hover:underline" href="<?= html_escape($base) ?>"><?= html_escape($t('sek_areas_heading', 'Areas')) ?></a></li><li aria-hidden="true">/</li><li aria-current="page" class="font-medium text-slate-800"><?= html_escape($t('sek_areas_reports', 'Area reports')) ?></li></ol></nav>
    <header class="mb-6 max-w-3xl">
        <h1 class="text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl"><?= html_escape($t('sek_areas_reports', 'Area reports')) ?></h1>
        <p class="mt-2 text-base leading-7 text-slate-600"><?= html_escape($t('sek_areas_reports_intro', 'Reports sent from the app when an area name changed, the building was demolished, or the location is wrong.')) ?></p>
    </header>

    <?php $flash = $this->session->flashdata('admin_areas_status'); ?>
    <?php if ($flash === 'report_resolved'): ?>
        <div role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900"><?= html_escape($t('sek_areas_report_resolved', 'Area report marked resolved.')) ?></div>
    <?php endif; ?>

    <div class="mb-4 flex flex-wrap gap-2">
        <?php foreach (array('open', 'resolved', 'all') as $key): ?>
            <?php $count = $key === 'open' ? (int) $area_report_open : ($key === 'resolved' ? (int) $area_report_resolved : (int) $area_report_open + (int) $area_report_resolved); ?>
            <a href="<?= html_escape($base . '/reports?filter=' . $key) ?>" class="rounded-full border px-3 py-1.5 text-sm font-medium <?= $filter === $key ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-300 text-slate-700 hover:bg-slate-50' ?>">
                <?= html_escape($t('sek_areas_report_filter_' . $key, ucfirst($key))) ?> (<?= $count ?>)
            </a>
        <?php endforeach; ?>
    </div>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3"><?= html_escape($t('sek_areas_report_area', 'Area')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_areas_report_reason', 'Reason')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_areas_report_note', 'Note')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_areas_report_reporter', 'Reporter')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_areas_report_created', 'When')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_areas_status', 'Status')) ?></th>
                    <th class="px-4 py-3 text-right"><?= html_escape($t('sek_areas_actions', 'Actions')) ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($area_reports)): ?>
                    <tr><td colspan="7" class="px-4 py-10 text-center text-slate-500"><?= html_escape($t('sek_areas_reports_empty', 'No reports.')) ?></td></tr>
                <?php endif; ?>
                <?php foreach ($area_reports as $report): ?>
                    <?php $area_id = (int) $report['area_id']; ?>
                    <tr class="align-top">
                        <td class="px-4 py-3">
                            <a class="font-semibold text-slate-900 underline" href="<?= html_escape($base . '/' . $area_id) ?>"><?= html_escape((string) $report['area_name']) ?></a>
                            <div class="text-xs text-slate-500"><?= html_escape(implode(', ', array_filter(array((string) ($report['city_name'] ?? ''), (string) ($report['country_name'] ?? ''))))) ?></div>
                        </td>
                        <td class="px-4 py-3"><?= html_escape($reasons[$report['reason']] ?? (string) $report['reason']) ?></td>
                        <td class="max-w-xs px-4 py-3 text-slate-600">
                            <?= html_escape((string) ($report['note'] ?? '')) ?>
                            <?php if (!empty($report['ai_status'])): ?>
                                <div class="mt-1 rounded border border-indigo-200 bg-indigo-50 px-2 py-1 text-xs text-indigo-900">
                                    AI: <?= html_escape((string) $report['ai_status']) ?>
                                    <?php if (!empty($report['ai_action'])): ?> · <?= html_escape((string) $report['ai_action']) ?><?php endif; ?>
                                    <?php if ($report['ai_confidence'] !== NULL): ?> · <?= html_escape(number_format((float) $report['ai_confidence'], 2)) ?><?php endif; ?>
                                    <?php if (!empty($report['ai_reason'])): ?><div class="mt-0.5"><?= html_escape((string) $report['ai_reason']) ?></div><?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-slate-800"><?= html_escape((string) $report['reporter_name']) ?></div>
                            <div class="text-xs text-slate-500"><?= html_escape((string) $report['reporter_email']) ?></div>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3"><time data-local-datetime="<?= html_escape(app_utc_iso((string) $report['created_at'])) ?>"><?= html_escape((string) $report['created_at']) ?> UTC</time></td>
                        <td class="px-4 py-3">
                            <span class="inline-flex rounded-full border px-2 py-0.5 text-xs font-semibold <?= $report['status'] === 'open' ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-emerald-200 bg-emerald-50 text-emerald-800' ?>">
                                <?= html_escape($t('sek_areas_report_status_' . $report['status'], ucfirst((string) $report['status']))) ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <?php if ($report['status'] === 'open' && !empty($areas_can_update)): ?>
                                <form method="post" action="<?= html_escape($base . '/reports/' . (int) $report['report_id'] . '/resolve') ?>">
                                    <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
                                    <button type="submit" class="min-h-8 rounded-lg bg-emerald-700 px-3 text-xs font-semibold text-white hover:bg-emerald-800"><?= html_escape($t('sek_areas_report_resolve', 'Mark resolved')) ?></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>
