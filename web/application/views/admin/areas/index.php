<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$t = function ($key, $default) use ($labels) {
    return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $default;
};
$status_messages = array(
    'created' => array('ok', $t('sek_areas_status_created', 'Area created. Businesses inside it were added automatically.')),
    'updated' => array('ok', $t('sek_areas_status_updated', 'Area updated. Membership was recalculated.')),
    'deleted' => array('ok', $t('sek_areas_status_deleted', 'Area deleted. Its businesses were released to the map.')),
    'report_resolved' => array('ok', $t('sek_areas_report_resolved', 'Area report marked resolved.')),
    'locked' => array('ok', $t('sek_areas_status_locked', 'Business locked to this area.')),
    'unlocked' => array('ok', $t('sek_areas_status_unlocked', 'Business returned to automatic assignment.')),
    'excluded' => array('ok', $t('sek_areas_status_excluded', 'Business removed from every area and kept as a separate icon.')),
    'included' => array('ok', $t('sek_areas_status_included', 'Business returned to automatic area assignment.')),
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
$report_counts = isset($areas_report_counts) ? $areas_report_counts : array();
$open_reports = isset($areas_open_reports) ? (int) $areas_open_reports : 0;
?>
<link rel="stylesheet" href="/assets/css/vendor/datatables.min.css?v=<?= filemtime(FCPATH . 'assets/css/vendor/datatables.min.css') ?>">
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-7xl sm:px-6 sm:py-8 lg:px-8">
    <nav aria-label="Breadcrumb" class="mb-5 text-sm text-slate-500"><ol class="flex flex-wrap items-center gap-2"><li><?= html_escape($t('application', 'Application')) ?></li><li aria-hidden="true">/</li><li aria-current="page" class="font-medium text-slate-800"><?= html_escape($t('sek_areas_heading', 'Areas')) ?></li></ol></nav>
    <header class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div class="max-w-3xl">
            <h1 class="text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl"><?= html_escape($t('sek_areas_heading', 'Areas')) ?></h1>
            <p class="mt-2 text-base leading-7 text-slate-600"><?= html_escape($t('sek_areas_intro', 'Draw a building or non-administrative zone on the map. Every business whose point falls inside joins the area automatically and is shown as one building icon in the app.')) ?></p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="<?= html_escape($base . '/reports') ?>" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                <?= html_escape($t('sek_areas_reports', 'Area reports')) ?>
                <?php if ($open_reports > 0): ?>
                    <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-rose-600 px-1.5 text-[11px] font-bold text-white"><?= $open_reports ?></span>
                <?php endif; ?>
            </a>
            <?php if (!empty($areas_can_add)): ?>
                <a href="<?= html_escape($base . '/new') ?>" class="inline-flex min-h-10 items-center rounded-lg bg-emerald-700 px-4 text-sm font-semibold text-white hover:bg-emerald-800"><?= html_escape($t('sek_areas_add', 'Add area')) ?></a>
            <?php endif; ?>
        </div>
    </header>

    <?php if (!empty($areas_status_key) && isset($status_messages[$areas_status_key])): ?>
        <?php $message = $status_messages[$areas_status_key]; ?>
        <div role="status" class="mb-5 rounded-xl border p-4 text-sm <?= $message[0] === 'ok' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-900' ?>"><?= html_escape($message[1]) ?></div>
    <?php endif; ?>
    <?php if (empty($areas_ready)): ?><div role="status" class="mb-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950"><?= html_escape($t('sek_areas_status_unavailable', 'The area tables are not available yet. Run the migrations.')) ?></div><?php endif; ?>

    <?= $this->finance_list_table->open('areas-data-table') ?>
        <thead>
            <tr>
                <?= $this->finance_list_table->action_header($t('sek_areas_actions', 'Actions'), 'w-12 px-1 py-3.5 sm:px-3') ?>
                <th scope="col" class="min-w-[10rem] px-2 py-3.5 sm:px-6"><?= html_escape($t('sek_areas_name', 'Name')) ?></th>
                <th scope="col" class="whitespace-nowrap px-2 py-3.5 sm:px-6"><?= html_escape($t('sek_areas_type', 'Type')) ?></th>
                <th scope="col" class="min-w-[12rem] px-2 py-3.5 sm:px-6"><?= html_escape($t('sek_areas_admin_area', 'Administrative area')) ?></th>
                <th scope="col" class="whitespace-nowrap px-2 py-3.5 sm:px-6"><?= html_escape($t('sek_areas_businesses', 'Businesses')) ?></th>
                <th scope="col" class="whitespace-nowrap px-2 py-3.5 sm:px-6"><?= html_escape($t('sek_areas_updated', 'Updated')) ?></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            <?php if (empty($areas_rows)): ?>
                <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500"><?= html_escape($t('sek_areas_empty', 'No areas yet. Add one and draw it on the map.')) ?></td></tr>
            <?php endif; ?>
            <?php foreach ($areas_rows as $row): ?>
                <?php
                $type = (string) $row['type'];
                $admin_parts = array_filter(array(
                    isset($row['district_name']) ? (string) $row['district_name'] : '',
                    isset($row['city_name']) ? (string) $row['city_name'] : '',
                    isset($row['region_name']) ? (string) $row['region_name'] : '',
                    isset($row['country_name']) ? (string) $row['country_name'] : '',
                ));
                $area_id = (int) $row['area_id'];
                $reports = isset($report_counts[$area_id]) ? (int) $report_counts[$area_id] : 0;
                ?>
                <tr class="transition hover:bg-slate-50/80">
                    <td class="whitespace-nowrap px-1 py-3 text-left sm:px-3 sm:py-4">
                        <div class="relative inline-flex">
                            <button type="button" data-area-actions-toggle aria-label="<?= html_escape($t('sek_areas_actions', 'Actions')) ?>" aria-haspopup="menu" aria-expanded="false" aria-controls="area-actions-menu-<?= $area_id ?>" class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-slate-600 transition hover:bg-slate-100 hover:text-slate-950 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true" class="h-5 w-5"><circle cx="10" cy="4" r="1.6"/><circle cx="10" cy="10" r="1.6"/><circle cx="10" cy="16" r="1.6"/></svg>
                            </button>
                            <div id="area-actions-menu-<?= $area_id ?>" data-area-actions-menu hidden role="menu" class="fixed z-[60] mt-1 w-44 rounded-xl border border-slate-200 bg-white p-1.5 text-left shadow-lg">
                                <a href="<?= html_escape($base . '/' . $area_id) ?>" role="menuitem" class="flex min-h-10 items-center gap-2 rounded-lg px-3 text-sm font-medium text-slate-700 hover:bg-slate-50"><?= html_escape($t('sek_areas_detail', 'Detail')) ?></a>
                                <?php if (!empty($areas_can_update)): ?>
                                    <a href="<?= html_escape($base . '/' . $area_id . '/edit') ?>" role="menuitem" class="flex min-h-10 items-center gap-2 rounded-lg px-3 text-sm font-medium text-slate-700 hover:bg-slate-50"><?= html_escape($t('sek_areas_edit', 'Edit')) ?></a>
                                <?php endif; ?>
                                <a href="<?= html_escape($base . '/reports?filter=all') ?>" role="menuitem" class="flex min-h-10 items-center gap-2 rounded-lg px-3 text-sm font-medium text-slate-700 hover:bg-slate-50"><?= html_escape($t('sek_areas_reports', 'Area reports')) ?><?= $reports > 0 ? ' (' . $reports . ')' : '' ?></a>
                            </div>
                        </div>
                    </td>
                    <td class="px-2 py-3 font-medium text-slate-900 sm:px-6 sm:py-4"><a class="underline" href="<?= html_escape($base . '/' . $area_id) ?>"><?= html_escape((string) $row['name']) ?></a></td>
                    <td class="px-2 py-3 sm:px-6 sm:py-4"><span class="inline-flex rounded-full border px-2 py-0.5 text-xs font-semibold <?= $type_classes[$type] ?? '' ?>"><?= html_escape($type_labels[$type] ?? $type) ?></span></td>
                    <td class="px-2 py-3 text-slate-600 sm:px-6 sm:py-4"><?= $admin_parts ? html_escape(implode(', ', $admin_parts)) : '—' ?></td>
                    <td class="px-2 py-3 sm:px-6 sm:py-4"><?= (int) $row['business_count'] ?></td>
                    <td class="whitespace-nowrap px-2 py-3 sm:px-6 sm:py-4"><time data-local-datetime="<?= html_escape(app_utc_iso((string) $row['updated_at'])) ?>"><?= html_escape((string) $row['updated_at']) ?> UTC</time></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    <?= $this->finance_list_table->close() ?>
</main>
<script src="/assets/js/vendor/jquery.min.js?v=<?= filemtime(FCPATH . 'assets/js/vendor/jquery.min.js') ?>"></script>
<script src="/assets/js/vendor/datatables.min.js?v=<?= filemtime(FCPATH . 'assets/js/vendor/datatables.min.js') ?>"></script>
<script src="/assets/js/admin-datatables.js?v=<?= is_file(FCPATH . 'assets/js/admin-datatables.js') ? filemtime(FCPATH . 'assets/js/admin-datatables.js') : '1' ?>"></script>
<script>
(function () {
    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (character) {
            return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[character];
        });
    }
    var table = $('#areas-data-table');
    var typeLabels = <?= json_encode($type_labels, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var typeClasses = {building: 'border-blue-200 bg-blue-50 text-blue-800', area: 'border-emerald-200 bg-emerald-50 text-emerald-800'};
    var canUpdate = <?= !empty($areas_can_update) ? 'true' : 'false' ?>;
    var labels = {
        actions: <?= json_encode($t('sek_areas_actions', 'Actions'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        detail: <?= json_encode($t('sek_areas_detail', 'Detail'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        edit: <?= json_encode($t('sek_areas_edit', 'Edit'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        reports: <?= json_encode($t('sek_areas_reports', 'Area reports'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
    };
    var lang = <?= json_encode(array(
        'emptyTable' => $t('sek_areas_empty', 'No areas yet.'),
        'info' => $t('sek_areas_dt_info', 'Showing _START_ to _END_ of _TOTAL_ areas'),
        'infoEmpty' => $t('sek_areas_dt_info_empty', 'Showing 0 areas'),
        'infoFiltered' => $t('sek_areas_dt_info_filtered', '(filtered from _MAX_ total)'),
        'lengthMenu' => $t('sek_areas_dt_length', 'Show _MENU_ rows'),
        'loadingRecords' => $t('sek_areas_dt_loading', 'Loading…'),
        'processing' => $t('sek_areas_dt_processing', 'Processing…'),
        'search' => $t('sek_areas_dt_search', 'Search areas'),
        'zeroRecords' => $t('sek_areas_dt_zero', 'No matching areas'),
        'paginate' => array(
            'first' => $t('sek_areas_dt_first', 'First'),
            'last' => $t('sek_areas_dt_last', 'Last'),
            'next' => $t('sek_areas_next', 'Next'),
            'previous' => $t('sek_areas_previous', 'Previous'),
        ),
    ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var pagingLabels = lang.paginate;
    lang.paginate = {
        first: '<svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="m11.5 4.5-5.5 5.5 5.5 5.5M17 4.5 11.5 10l5.5 5.5"/></svg>',
        previous: '<svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="m12.5 4.5-5.5 5.5 5.5 5.5"/></svg>',
        next: '<svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="m7.5 4.5 5.5 5.5-5.5 5.5"/></svg>',
        last: '<svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="m8.5 4.5 5.5 5.5-5.5 5.5M3 4.5 8.5 10 3 15.5"/></svg>'
    };
    lang.aria = {paginate: pagingLabels};

    function actionMenu(row, meta) {
        if (!canUpdate) {
            return '<a href="/admin/application/areas/' + row.area_id + '" class="font-semibold text-slate-900 underline">' + escapeHtml(labels.detail) + '</a>';
        }
        var menuId = 'area-actions-menu-' + meta.row;
        var items = '<a href="/admin/application/areas/' + row.area_id + '" role="menuitem" class="flex min-h-10 items-center gap-2 rounded-lg px-3 text-sm font-medium text-slate-700 hover:bg-slate-50">' + escapeHtml(labels.detail) + '</a>';
        items += '<a href="/admin/application/areas/' + row.area_id + '/edit" role="menuitem" class="flex min-h-10 items-center gap-2 rounded-lg px-3 text-sm font-medium text-slate-700 hover:bg-slate-50">' + escapeHtml(labels.edit) + '</a>';
        items += '<a href="/admin/application/areas/reports?filter=all" role="menuitem" class="flex min-h-10 items-center gap-2 rounded-lg px-3 text-sm font-medium text-slate-700 hover:bg-slate-50">' + escapeHtml(labels.reports) + '</a>';
        return '<div class="relative inline-flex"><button type="button" data-area-actions-toggle aria-label="' + escapeHtml(labels.actions) + '" aria-haspopup="menu" aria-expanded="false" aria-controls="' + menuId + '" class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-slate-600 transition hover:bg-slate-100 hover:text-slate-950 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"><svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true" class="h-5 w-5"><circle cx="10" cy="4" r="1.6"/><circle cx="10" cy="10" r="1.6"/><circle cx="10" cy="16" r="1.6"/></svg></button><div id="' + menuId + '" data-area-actions-menu hidden role="menu" class="fixed z-[60] mt-1 w-44 rounded-xl border border-slate-200 bg-white p-1.5 text-left shadow-lg">' + items + '</div></div>';
    }

    if (table.length && <?= !empty($areas_ready) ? 'true' : 'false' ?>) {
        table.DataTable({
            processing: true,
            serverSide: true,
            deferRender: true,
            autoWidth: false,
            pageLength: 50,
            lengthMenu: [[50, 100, 200], [50, 100, 200]],
            order: [[5, 'desc']],
            language: lang,
            ajax: {url: '/admin/application/areas/data', type: 'GET', dataSrc: 'data'},
            columns: [
                {data: null, orderable: false, searchable: false, className: 'w-12 px-1 py-3 text-left sm:px-3', render: function (data, type, row, meta) { return type === 'display' ? actionMenu(row, meta) : ''; }},
                {data: 'name', name: 'name', className: 'px-2 py-3 font-medium text-slate-900 sm:px-6', render: function (data, type, row) { return type === 'display' ? '<a class="underline" href="/admin/application/areas/' + row.area_id + '">' + escapeHtml(data) + '</a>' : data; }},
                {data: 'type', name: 'type', className: 'whitespace-nowrap px-2 py-3 sm:px-6', render: function (data, type) { if (type !== 'display') return data; var cls = typeClasses[data] || ''; return '<span class="inline-flex rounded-full border px-2 py-0.5 text-xs font-semibold ' + cls + '">' + escapeHtml(typeLabels[data] || data) + '</span>'; }},
                {data: null, name: 'city_name', orderable: false, className: 'px-2 py-3 text-slate-600 sm:px-6', render: function (data, type, row) { if (type !== 'display') return ''; var parts = [row.district_name, row.city_name, row.region_name, row.country_name].filter(function (v) { return v; }); return parts.length ? escapeHtml(parts.join(', ')) : '—'; }},
                {data: 'business_count', name: 'business_count', className: 'px-2 py-3 sm:px-6', render: function (data) { return Number(data || 0); }},
                {data: 'updated_at', name: 'updated_at', className: 'whitespace-nowrap px-2 py-3 sm:px-6', render: function (data, type) { return type === 'display' ? escapeHtml(String(data || '')) + ' UTC' : data; }}
            ]
        });
    }

    function closeMenus() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-area-actions-menu]'), function (menu) {
            menu.hidden = true;
            var toggle = document.querySelector('[aria-controls="' + menu.id + '"][data-area-actions-toggle]');
            if (toggle) { toggle.setAttribute('aria-expanded', 'false'); }
        });
    }
    document.addEventListener('click', function (event) {
        var toggle = event.target.closest('[data-area-actions-toggle]');
        if (toggle) {
            var menu = document.getElementById(toggle.getAttribute('aria-controls'));
            if (menu && menu.hidden) {
                closeMenus();
                menu.hidden = false;
                toggle.setAttribute('aria-expanded', 'true');
                var rect = toggle.getBoundingClientRect();
                var menuRect = menu.getBoundingClientRect();
                menu.style.top = Math.max(8, Math.min(rect.bottom + 4, window.innerHeight - menuRect.height - 8)) + 'px';
                menu.style.left = Math.max(8, Math.min(rect.right - menuRect.width, window.innerWidth - menuRect.width - 8)) + 'px';
                var first = menu.querySelector('[role="menuitem"]');
                if (first) { first.focus(); }
            } else {
                closeMenus();
            }
            return;
        }
        if (!event.target.closest('[data-area-actions-menu]')) { closeMenus(); }
    });
})();
</script>
