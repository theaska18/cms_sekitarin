<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$t = function ($key, $default) use ($labels) {
    return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $default;
};
$base = '/admin/application/areas';
$status_messages = array(
    'locked' => array('ok', $t('sek_areas_status_locked', 'Business locked to this area.')),
    'unlocked' => array('ok', $t('sek_areas_status_unlocked', 'Business returned to automatic assignment.')),
    'excluded' => array('ok', $t('sek_areas_status_excluded', 'Business removed from every area and kept as a separate icon.')),
    'included' => array('ok', $t('sek_areas_status_included', 'Business returned to automatic area assignment.')),
    'deleted' => array('ok', $t('sek_areas_status_deleted', 'Area deleted. Its businesses were released to the map.')),
    'geo_refreshed' => array('ok', $t('sek_areas_status_geo_refreshed', 'Administrative area refreshed from the map centre.')),
    'invalid' => array('err', $t('sek_areas_status_invalid', 'Invalid request.')),
);
$type = (string) $area['type'];
$type_label = $type === 'area' ? $t('sek_areas_type_area', 'Area / zone') : $t('sek_areas_type_building', 'Building');
$type_class = $type === 'area' ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-blue-200 bg-blue-50 text-blue-800';
$color = $type === 'area' ? '#16A34A' : '#2563EB';
$anchor_lat = $area['anchor_lat'] !== NULL ? (float) $area['anchor_lat'] : NULL;
$anchor_lng = $area['anchor_lng'] !== NULL ? (float) $area['anchor_lng'] : NULL;
?>
<link rel="stylesheet" href="/assets/vendor/leaflet/leaflet.css">
<style>
    #area-detail-map { height: 360px; border-radius: 0.75rem; z-index: 0; }
</style>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-7xl sm:px-6 sm:py-8 lg:px-8">
    <nav aria-label="Breadcrumb" class="mb-5 text-sm text-slate-500"><ol class="flex flex-wrap items-center gap-2"><li><?= html_escape($t('application', 'Application')) ?></li><li aria-hidden="true">/</li><li><a class="hover:underline" href="<?= html_escape($base) ?>"><?= html_escape($t('sek_areas_heading', 'Areas')) ?></a></li><li aria-hidden="true">/</li><li aria-current="page" class="font-medium text-slate-800"><?= html_escape((string) $area['name']) ?></li></ol></nav>
    <header class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-slate-950"><?= html_escape((string) $area['name']) ?></h1>
            <p class="mt-1 flex flex-wrap items-center gap-2 text-sm text-slate-600">
                <span class="inline-flex rounded-full border px-2 py-0.5 text-xs font-semibold <?= $type_class ?>"><?= html_escape($type_label) ?></span>
                <span><?= (int) $area['business_count'] ?> <?= html_escape($t('sek_areas_businesses', 'businesses')) ?></span>
                <span>·</span>
                <span><?= html_escape($t('sek_areas_anchor', 'Map icon point')) ?>: <?= html_escape($area['anchor_mode'] === 'manual' ? $t('sek_areas_anchor_manual_short', 'manual') : $t('sek_areas_anchor_auto_short', 'automatic')) ?></span>
                <?php if (isset($area['delivery_fee']) && $area['delivery_fee'] !== NULL && (float) $area['delivery_fee'] > 0): ?>
                    <span>·</span>
                    <span class="font-semibold text-emerald-700"><?= html_escape($t('sek_areas_delivery_fee', 'Special delivery fee (optional)')) ?>: <?= html_escape(number_format((float) $area['delivery_fee'], 0, '.', ',')) ?></span>
                <?php endif; ?>
            </p>
            <?php
            $admin_parts = array_filter(array(
                isset($area['district_name']) ? (string) $area['district_name'] : '',
                isset($area['city_name']) ? (string) $area['city_name'] : '',
                isset($area['region_name']) ? (string) $area['region_name'] : '',
                isset($area['country_name']) ? (string) $area['country_name'] : '',
            ));
            ?>
            <?php if ($admin_parts): ?>
                <p class="mt-1 text-sm text-slate-500"><?= html_escape($t('sek_areas_admin_area', 'Administrative area')) ?>: <?= html_escape(implode(', ', $admin_parts)) ?></p>
            <?php endif; ?>
        </div>
        <div class="flex flex-wrap gap-2">
            <?php if (!empty($areas_can_update)): ?>
                <form method="post" action="<?= html_escape($base . '/' . (int) $area['area_id'] . '/refresh-geo') ?>">
                    <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
                    <button type="submit" class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50"><?= html_escape($t('sek_areas_refresh_geo', 'Refresh administrative area')) ?></button>
                </form>
                <a href="<?= html_escape($base . '/' . (int) $area['area_id'] . '/edit') ?>" class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50"><?= html_escape($t('sek_areas_edit', 'Edit')) ?></a>
            <?php endif; ?>
            <?php if (!empty($areas_can_delete)): ?>
                <form method="post" action="<?= html_escape($base . '/' . (int) $area['area_id'] . '/delete') ?>" data-web-confirm data-web-confirm-title="<?= html_escape($t('sek_areas_delete', 'Delete area')) ?>" data-web-confirm-message="<?= html_escape($t('sek_areas_delete_confirm', 'Delete this area? Its businesses are not deleted; they go back to individual map icons.')) ?>" data-web-confirm-accept="<?= html_escape($t('sek_areas_delete', 'Delete area')) ?>">
                    <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
                    <button type="submit" class="min-h-10 rounded-lg bg-rose-600 px-4 text-sm font-semibold text-white hover:bg-rose-700"><?= html_escape($t('sek_areas_delete', 'Delete area')) ?></button>
                </form>
            <?php endif; ?>
        </div>
    </header>

    <?php if (!empty($areas_status_key) && isset($status_messages[$areas_status_key])): ?>
        <?php $message = $status_messages[$areas_status_key]; ?>
        <div role="status" class="mb-5 rounded-xl border p-4 text-sm <?= $message[0] === 'ok' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-900' ?>"><?= html_escape($message[1]) ?></div>
    <?php endif; ?>

    <section class="mb-6 overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div id="area-detail-map"></div>
    </section>

    <form method="get" action="<?= html_escape($base . '/' . (int) $area['area_id']) ?>" class="mb-4 flex flex-wrap items-center gap-2">
        <input type="search" name="search" value="<?= html_escape($area_business_search) ?>" placeholder="<?= html_escape($t('sek_areas_search_business', 'Search business, handle, or unit')) ?>" class="min-h-10 w-72 rounded-lg border border-slate-300 px-3 text-sm">
        <button type="submit" class="min-h-10 rounded-lg bg-slate-900 px-4 text-sm font-semibold text-white hover:bg-slate-800"><?= html_escape($t('search', 'Search')) ?></button>
        <span class="ml-auto text-sm text-slate-600"><?= (int) $area_business_total ?> <?= html_escape($t('sek_areas_businesses', 'businesses')) ?></span>
    </form>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3"><?= html_escape($t('sek_areas_business', 'Business')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_areas_unit', 'Unit')) ?></th>
                    <th class="px-4 py-3"><?= html_escape($t('sek_areas_status', 'Status')) ?></th>
                    <th class="px-4 py-3 text-right"><?= html_escape($t('sek_areas_actions', 'Actions')) ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($area_businesses)): ?>
                    <tr><td colspan="4" class="px-4 py-10 text-center text-slate-500"><?= html_escape($t('sek_areas_no_business', 'No businesses inside this area yet. Businesses with a point inside the polygon join automatically.')) ?></td></tr>
                <?php endif; ?>
                <?php foreach ($area_businesses as $business): ?>
                    <?php
                    $locked = (int) $business['area_locked'] === 1;
                    $excluded = (int) $business['area_excluded'] === 1;
                    ?>
                    <tr class="align-top">
                        <td class="px-4 py-3">
                            <div class="font-semibold text-slate-900"><?= html_escape((string) $business['display_name']) ?></div>
                            <div class="text-xs text-slate-500">@<?= html_escape((string) $business['handle']) ?> · <?= html_escape((string) $business['type_code']) ?></div>
                        </td>
                        <td class="px-4 py-3"><?= html_escape((string) ($business['unit_label'] ?? '')) ?: '<span class="text-slate-400">—</span>' ?></td>
                        <td class="px-4 py-3">
                            <?php if ($locked): ?>
                                <span class="inline-flex rounded-full border border-blue-200 bg-blue-50 px-2 py-0.5 text-xs font-semibold text-blue-800"><?= html_escape($t('sek_areas_locked_badge', 'Locked')) ?></span>
                            <?php elseif ($excluded): ?>
                                <span class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-800"><?= html_escape($t('sek_areas_excluded_badge', 'Separate icon')) ?></span>
                            <?php else: ?>
                                <span class="inline-flex rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs font-semibold text-slate-700"><?= html_escape($t('sek_areas_auto_badge', 'Automatic')) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3">
                            <?php if (!empty($areas_can_assign)): ?>
                                <div class="flex flex-wrap justify-end gap-2">
                                    <?php if (!$locked): ?>
                                        <form method="post" action="<?= html_escape($base . '/' . (int) $area['area_id'] . '/assign') ?>">
                                            <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
                                            <input type="hidden" name="account_id" value="<?= (int) $business['account_id'] ?>">
                                            <input type="hidden" name="action" value="lock">
                                            <button type="submit" class="min-h-8 rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"><?= html_escape($t('sek_areas_lock', 'Lock here')) ?></button>
                                        </form>
                                    <?php else: ?>
                                        <form method="post" action="<?= html_escape($base . '/' . (int) $area['area_id'] . '/assign') ?>">
                                            <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
                                            <input type="hidden" name="account_id" value="<?= (int) $business['account_id'] ?>">
                                            <input type="hidden" name="action" value="unlock">
                                            <button type="submit" class="min-h-8 rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"><?= html_escape($t('sek_areas_unlock', 'Automatic')) ?></button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if (!$excluded): ?>
                                        <form method="post" action="<?= html_escape($base . '/' . (int) $area['area_id'] . '/assign') ?>">
                                            <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
                                            <input type="hidden" name="account_id" value="<?= (int) $business['account_id'] ?>">
                                            <input type="hidden" name="action" value="exclude">
                                            <button type="submit" class="min-h-8 rounded-lg border border-amber-300 bg-amber-50 px-2.5 text-xs font-semibold text-amber-900 hover:bg-amber-100"><?= html_escape($t('sek_areas_exclude', 'Separate icon')) ?></button>
                                        </form>
                                    <?php else: ?>
                                        <form method="post" action="<?= html_escape($base . '/' . (int) $area['area_id'] . '/assign') ?>">
                                            <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
                                            <input type="hidden" name="account_id" value="<?= (int) $business['account_id'] ?>">
                                            <input type="hidden" name="action" value="include">
                                            <button type="submit" class="min-h-8 rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"><?= html_escape($t('sek_areas_include', 'Include again')) ?></button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($area_page_count > 1): ?>
        <nav class="mt-5 flex items-center justify-between text-sm text-slate-600" aria-label="Pagination">
            <span><?= (int) $area_business_total ?> <?= html_escape($t('sek_areas_businesses', 'businesses')) ?></span>
            <div class="flex gap-2">
                <?php for ($p = 1; $p <= $area_page_count; $p++): ?>
                    <?php $query = http_build_query(array_filter(array('search' => $area_business_search, 'page' => $p))); ?>
                    <a href="<?= html_escape($base . '/' . (int) $area['area_id'] . ($query !== '' ? '?' . $query : '')) ?>" class="rounded-lg border px-3 py-1.5 <?= $p === $area_page ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-300 hover:bg-slate-50' ?>"><?= $p ?></a>
                <?php endfor; ?>
            </div>
        </nav>
    <?php endif; ?>

    <section class="mt-8">
        <h2 class="text-xl font-bold tracking-tight text-slate-950"><?= html_escape($t('sek_areas_reports', 'Area reports')) ?></h2>
        <p class="mt-1 text-sm text-slate-600"><?= html_escape($t('sek_areas_reports_intro', 'Reports sent from the app when an area name changed, the building was demolished, or the location is wrong.')) ?></p>
        <?php
        $reason_labels = array(
            'name' => $t('sek_areas_reason_name', 'Building name is incorrect'),
            'missing' => $t('sek_areas_reason_missing', 'Building no longer exists'),
            'location' => $t('sek_areas_reason_location', 'Area location is wrong'),
            'other' => $t('sek_areas_reason_other', 'Other'),
        );
        $area_reports = isset($area_reports) ? $area_reports : array();
        ?>
        <div class="mt-3 overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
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
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500"><?= html_escape($t('sek_areas_reports_empty', 'No reports.')) ?></td></tr>
                    <?php endif; ?>
                    <?php foreach ($area_reports as $report): ?>
                        <tr class="align-top">
                            <td class="px-4 py-3"><?= html_escape($reason_labels[$report['reason']] ?? (string) $report['reason']) ?></td>
                            <td class="max-w-xs px-4 py-3 text-slate-600"><?= html_escape((string) ($report['note'] ?? '')) ?></td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-800"><?= html_escape((string) $report['reporter_name']) ?></div>
                                <div class="text-xs text-slate-500"><?= html_escape((string) $report['reporter_email']) ?></div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3"><time data-local-datetime="<?= html_escape(app_utc_iso((string) $report['created_at'])) ?>"><?= html_escape((string) $report['created_at']) ?> UTC</time></td>
                            <td class="px-4 py-3"><span class="inline-flex rounded-full border px-2 py-0.5 text-xs font-semibold <?= $report['status'] === 'open' ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-emerald-200 bg-emerald-50 text-emerald-800' ?>"><?= html_escape($t('sek_areas_report_status_' . $report['status'], ucfirst((string) $report['status']))) ?></span></td>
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
    </section>
</main>
<script src="/assets/vendor/leaflet/leaflet.js"></script>
<script>
(function () {
    var el = document.getElementById('area-detail-map');
    if (!el || !window.L) return;
    var points = <?= json_encode(array_values($area_points)) ?> || [];
    var color = <?= json_encode($color) ?>;
    var anchor = <?= json_encode($anchor_lat !== NULL && $anchor_lng !== NULL ? array('lat' => $anchor_lat, 'lng' => $anchor_lng) : NULL) ?>;
    var businesses = <?= json_encode(array_map(function ($row) {
        return array(
            'name' => (string) $row['display_name'],
            'lat' => (float) $row['lat'],
            'lng' => (float) $row['lng'],
        );
    }, $area_businesses)) ?>;
    var map = L.map(el);
    L.tileLayer('https://mt{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}&hl=id&apistyle=s.t%3A2%7Cp.v%3Aoff', {
        subdomains: '0123', maxZoom: 20, attribution: '© Google'
    }).addTo(map);
    if (points.length >= 3) {
        L.polygon(points.map(function (p) { return [p.lat, p.lng]; }), {
            color: color, weight: 2, fillColor: color, fillOpacity: 0.2
        }).addTo(map);
        map.fitBounds(L.latLngBounds(points.map(function (p) { return [p.lat, p.lng]; })), { padding: [30, 30], maxZoom: 18 });
    } else if (anchor) {
        map.setView([anchor.lat, anchor.lng], 16);
    } else {
        map.setView([-6.2, 106.816], 11);
    }
    if (anchor) {
        L.circleMarker([anchor.lat, anchor.lng], {
            radius: 8, color: '#fff', weight: 2, fillColor: '#f59e0b', fillOpacity: 1
        }).addTo(map);
    }
    businesses.forEach(function (business) {
        L.circleMarker([business.lat, business.lng], {
            radius: 5, color: '#fff', weight: 1.5, fillColor: '#0f172a', fillOpacity: 0.85
        }).addTo(map).bindTooltip(business.name, { direction: 'top' });
    });
    setTimeout(function () { map.invalidateSize(); }, 200);
})();
</script>
