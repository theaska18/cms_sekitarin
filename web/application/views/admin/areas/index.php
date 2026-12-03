<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$t = function ($key, $default) use ($labels) {
    return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $default;
};
$status_messages = array(
    'created' => array('ok', $t('sek_areas_status_created', 'Area created. Businesses inside it were added automatically.')),
    'updated' => array('ok', $t('sek_areas_status_updated', 'Area updated. Membership was recalculated.')),
    'deleted' => array('ok', $t('sek_areas_status_deleted', 'Area deleted. Its businesses were released to the map.')),
    'locked' => array('ok', $t('sek_areas_status_locked', 'Business locked to this area.')),
    'unlocked' => array('ok', $t('sek_areas_status_unlocked', 'Business returned to automatic assignment.')),
    'released' => array('ok', $t('sek_areas_status_released', 'Business released from the area.')),
    'polygon_overlap' => array('err', $t('sek_areas_status_polygon_overlap', 'This polygon overlaps an existing area. Adjust the points.')),
    'polygon_invalid' => array('err', $t('sek_areas_status_polygon_invalid', 'The polygon is invalid. Draw at least three points without crossing lines.')),
    'points' => array('err', $t('sek_areas_points_missing', 'Draw the area on the map first.')),
    'name' => array('err', $t('sek_areas_name_invalid', 'Enter a name (maximum 120 characters).')),
    'anchor' => array('err', $t('sek_areas_anchor_invalid', 'The manual icon point is invalid.')),
    'unavailable' => array('err', $t('sek_areas_status_unavailable', 'The area tables are not available yet. Run the migrations.')),
    'error' => array('err', $t('sek_areas_status_error', 'The action failed.')),
    'invalid' => array('err', $t('sek_areas_status_invalid', 'Invalid request.')),
);
$base = '/admin/application/areas';
$type_labels = array(
    'building' => $t('sek_areas_type_building', 'Building'),
    'area' => $t('sek_areas_type_area', 'Area'),
);
$type_classes = array(
    'building' => 'border-blue-200 bg-blue-50 text-blue-800',
    'area' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
);
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-7xl sm:px-6 sm:py-8 lg:px-8">
    <nav aria-label="Breadcrumb" class="mb-5 text-sm text-slate-500"><ol class="flex flex-wrap items-center gap-2"><li><?= html_escape($t('application', 'Application')) ?></li><li aria-hidden="true">/</li><li aria-current="page" class="font-medium text-slate-800"><?= html_escape($t('sek_areas_heading', 'Areas')) ?></li></ol></nav>
    <header class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div class="max-w-3xl">
            <h1 class="text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl"><?= html_escape($t('sek_areas_heading', 'Areas')) ?></h1>
            <p class="mt-2 text-base leading-7 text-slate-600"><?= html_escape($t('sek_areas_intro', 'Draw a building or non-administrative zone on the map. Every business whose point falls inside joins the area automatically and is shown as one building icon in the app.')) ?></p>
        </div>
        <?php if (!empty($areas_can_add)): ?>
            <a href="<?= html_escape($base . '/new') ?>" class="inline-flex min-h-10 items-center rounded-lg bg-emerald-700 px-4 text-sm font-semibold text-white hover:bg-emerald-800"><?= html_escape($t('sek_areas_add', 'Add area')) ?></a>
        <?php endif; ?>
    </header>

    <?php if (!empty($areas_status_key) && isset($status_messages[$areas_status_key])): ?>
        <?php $message = $status_messages[$areas_status_key]; ?>
        <div role="status" class="mb-5 rounded-xl border p-4 text-sm <?= $message[0] === 'ok' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-900' ?>"><?= html_escape($message[1]) ?></div>
    <?php endif; ?>
    <?php if (empty($areas_ready)): ?><div role="status" class="mb-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950"><?= html_escape($t('sek_areas_status_unavailable', 'The area tables are not available yet. Run the migrations.')) ?></div><?php endif; ?>

    <form method="get" action="<?= html_escape($current_path) ?>" class="mb-5 flex flex-wrap items-end gap-3">
        <div class="flex flex-wrap gap-2">
            <a href="<?= html_escape($current_path) ?>" class="rounded-full border px-3 py-1.5 text-sm font-medium <?= $areas_type === '' ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-300 text-slate-700 hover:bg-slate-50' ?>"><?= html_escape($t('sek_areas_filter_all', 'All')) ?> (<?= (int) $areas_total ?>)</a>
            <?php foreach (array('building', 'area') as $key): ?>
                <a href="<?= html_escape($current_path . '?type=' . $key) ?>" class="rounded-full border px-3 py-1.5 text-sm font-medium <?= $areas_type === $key ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-300 text-slate-700 hover:bg-slate-50' ?>"><?= html_escape($type_labels[$key]) ?></a>
            <?php endforeach; ?>
        </div>
        <div class="ml-auto flex items-end gap-2">
            <label class="text-sm text-slate-700"><span class="sr-only"><?= html_escape($t('sek_areas_search', 'Search area name')) ?></span>
                <input type="search" name="search" value="<?= html_escape($areas_search) ?>" placeholder="<?= html_escape($t('sek_areas_search', 'Search area name')) ?>" class="min-h-10 w-64 rounded-lg border border-slate-300 px-3 text-sm">
            </label>
            <?php if ($areas_type !== ''): ?><input type="hidden" name="type" value="<?= html_escape($areas_type) ?>"><?php endif; ?>
            <button type="submit" class="min-h-10 rounded-lg bg-slate-900 px-4 text-sm font-semibold text-white hover:bg-slate-800"><?= html_escape($t('search', 'Search')) ?></button>
        </div>
    </form>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3"><?= html_escape($t('sek_areas_name', 'Name')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_areas_type', 'Type')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_areas_admin_area', 'Administrative area')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_areas_businesses', 'Businesses')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_areas_status_updated', 'Updated')) ?></th>
                    <th class="px-4 py-3 text-right"><?= html_escape($t('sek_areas_actions', 'Actions')) ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($areas_rows)): ?>
                    <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500"><?= html_escape($t('sek_areas_empty', 'No areas yet. Add one and draw it on the map.')) ?></td></tr>
                <?php endif; ?>
                <?php foreach ($areas_rows as $row): ?>
                    <?php $type = (string) $row['type']; ?>
                    <tr class="align-top">
                        <td class="px-4 py-3">
                            <a class="font-semibold text-slate-900 underline" href="<?= html_escape($base . '/' . (int) $row['area_id']) ?>"><?= html_escape((string) $row['name']) ?></a>
                        </td>
                        <td class="px-4 py-3"><span class="inline-flex rounded-full border px-2 py-0.5 text-xs font-semibold <?= $type_classes[$type] ?? '' ?>"><?= html_escape($type_labels[$type] ?? $type) ?></span></td>
                        <?php
                        $admin_parts = array_filter(array(
                            isset($row['district_name']) ? (string) $row['district_name'] : '',
                            isset($row['city_name']) ? (string) $row['city_name'] : '',
                            isset($row['region_name']) ? (string) $row['region_name'] : '',
                            isset($row['country_name']) ? (string) $row['country_name'] : '',
                        ));
                        ?>
                        <td class="px-4 py-3 text-slate-600"><?= $admin_parts ? html_escape(implode(', ', $admin_parts)) : '—' ?></td>
                        <td class="px-4 py-3"><?= (int) $row['business_count'] ?></td>
                        <td class="px-4 py-3 whitespace-nowrap"><time data-local-datetime="<?= html_escape(app_utc_iso((string) $row['updated_at'])) ?>"><?= html_escape((string) $row['updated_at']) ?> UTC</time></td>
                        <td class="px-4 py-3 text-right">
                            <a class="font-semibold text-slate-900 underline" href="<?= html_escape($base . '/' . (int) $row['area_id']) ?>"><?= html_escape($t('sek_areas_detail', 'Detail')) ?></a>
                            <?php if (!empty($areas_can_update)): ?>
                                <a class="ml-3 font-semibold text-slate-900 underline" href="<?= html_escape($base . '/' . (int) $row['area_id'] . '/edit') ?>"><?= html_escape($t('sek_areas_edit', 'Edit')) ?></a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($areas_page_count > 1): ?>
        <nav class="mt-5 flex items-center justify-between text-sm text-slate-600" aria-label="Pagination">
            <span><?= (int) $areas_total ?> <?= html_escape($t('sek_areas_heading', 'areas')) ?></span>
            <div class="flex gap-2">
                <?php for ($p = 1; $p <= $areas_page_count; $p++): ?>
                    <?php $query = http_build_query(array_filter(array('type' => $areas_type, 'search' => $areas_search, 'page' => $p))); ?>
                    <a href="<?= html_escape($current_path . ($query !== '' ? '?' . $query : '')) ?>" class="rounded-lg border px-3 py-1.5 <?= $p === $areas_page ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-300 hover:bg-slate-50' ?>"><?= $p ?></a>
                <?php endfor; ?>
            </div>
        </nav>
    <?php endif; ?>
</main>
