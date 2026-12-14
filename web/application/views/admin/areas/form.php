<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$t = function ($key, $default) use ($labels) {
    return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $default;
};
$base = '/admin/application/areas';
$is_edit = (int) $area_id > 0;
$status_messages = array(
    'polygon_overlap' => array('err', $t('sek_areas_status_polygon_overlap', 'This polygon overlaps an existing area. Adjust the points.')),
    'polygon_invalid' => array('err', $t('sek_areas_status_polygon_invalid', 'The polygon is invalid. Draw at least three points without crossing lines.')),
    'points' => array('err', $t('sek_areas_points_missing', 'Draw the area on the map first.')),
    'name' => array('err', $t('sek_areas_name_invalid', 'Enter a name (maximum 120 characters).')),
    'anchor' => array('err', $t('sek_areas_anchor_invalid', 'The manual icon point is invalid.')),
    'delivery_fee' => array('err', $t('sek_areas_delivery_fee_invalid', 'The special delivery fee must be a positive number.')),
    'error' => array('err', $t('sek_areas_status_error', 'The action failed.')),
);
$area_type = is_array($area) ? (string) $area['type'] : 'building';
$anchor_mode = is_array($area) ? (string) $area['anchor_mode'] : 'auto';
$anchor_lat = is_array($area) && $area['anchor_lat'] !== NULL ? (float) $area['anchor_lat'] : NULL;
$anchor_lng = is_array($area) && $area['anchor_lng'] !== NULL ? (float) $area['anchor_lng'] : NULL;
$area_name = is_array($area) ? (string) $area['name'] : '';
$area_delivery_fee = is_array($area) && isset($area['delivery_fee']) && $area['delivery_fee'] !== NULL
    ? (string) (float) $area['delivery_fee'] : '';
?>
<link rel="stylesheet" href="/assets/vendor/leaflet/leaflet.css">
<style>
    #area-map { height: 68vh; min-height: 460px; max-height: 760px; border-radius: 0.75rem; z-index: 0; }
    #area-map .leaflet-container { font: inherit; }
    .area-vertex { background: #fff; border: 2px solid #0f172a; border-radius: 9999px; box-sizing: border-box; }
    .area-anchor { background: #f59e0b; border: 2px solid #fff; border-radius: 9999px; box-shadow: 0 1px 6px rgba(15,23,42,.45); box-sizing: border-box; }
</style>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-7xl sm:px-6 sm:py-8 lg:px-8">
    <nav aria-label="Breadcrumb" class="mb-5 text-sm text-slate-500"><ol class="flex flex-wrap items-center gap-2"><li><?= html_escape($t('application', 'Application')) ?></li><li aria-hidden="true">/</li><li><a class="hover:underline" href="<?= html_escape($base) ?>"><?= html_escape($t('sek_areas_heading', 'Areas')) ?></a></li><li aria-hidden="true">/</li><li aria-current="page" class="font-medium text-slate-800"><?= html_escape($is_edit ? $t('sek_areas_edit_heading', 'Edit area') : $t('sek_areas_new_heading', 'New area')) ?></li></ol></nav>
    <header class="mb-6 max-w-3xl">
        <h1 class="text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl"><?= html_escape($is_edit ? $t('sek_areas_edit_heading', 'Edit area') : $t('sek_areas_new_heading', 'New area')) ?></h1>
        <p class="mt-2 text-base leading-7 text-slate-600"><?= html_escape($t('sek_areas_form_intro', 'Click the map to add points around the building. Businesses already inside are added automatically and stay grouped as one map icon.')) ?></p>
    </header>

    <?php if (!empty($areas_status_key) && isset($status_messages[$areas_status_key])): ?>
        <?php $message = $status_messages[$areas_status_key]; ?>
        <div role="status" class="mb-5 rounded-xl border p-4 text-sm <?= $message[0] === 'ok' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-900' ?>"><?= html_escape($message[1]) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= html_escape($is_edit ? $base . '/' . (int) $area_id . '/save' : $base . '/save') ?>" id="area-form" class="space-y-6">
        <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
        <input type="hidden" name="points" id="area-points" value="[]">
        <input type="hidden" name="anchor_lat" id="area-anchor-lat" value="<?= $anchor_lat !== NULL ? html_escape((string) $anchor_lat) : '' ?>">
        <input type="hidden" name="anchor_lng" id="area-anchor-lng" value="<?= $anchor_lng !== NULL ? html_escape((string) $anchor_lng) : '' ?>">

        <section>
            <div class="mb-3 flex flex-wrap items-center gap-2">
                <button type="button" id="area-undo" class="min-h-9 rounded-lg border border-slate-300 bg-white px-3 text-sm font-semibold text-slate-700 hover:bg-slate-50"><?= html_escape($t('sek_areas_undo', 'Undo point')) ?></button>
                <button type="button" id="area-clear" class="min-h-9 rounded-lg border border-slate-300 bg-white px-3 text-sm font-semibold text-slate-700 hover:bg-slate-50"><?= html_escape($t('sek_areas_clear', 'Clear')) ?></button>
                <span id="area-point-count" class="text-sm text-slate-500">0 <?= html_escape($t('sek_areas_points', 'points')) ?></span>
                <div class="ml-auto flex items-center gap-2">
                    <input type="search" id="area-search" placeholder="<?= html_escape($t('sek_areas_find_place', 'Find a place…')) ?>" class="min-h-9 w-48 rounded-lg border border-slate-300 px-3 text-sm">
                    <button type="button" id="area-search-go" class="min-h-9 rounded-lg bg-slate-900 px-3 text-sm font-semibold text-white hover:bg-slate-800"><?= html_escape($t('search', 'Search')) ?></button>
                </div>
            </div>
            <div id="area-search-results" class="mb-2 hidden overflow-hidden rounded-lg border border-slate-200 bg-white text-sm shadow-sm"></div>
            <div id="area-map" class="border border-slate-200 bg-slate-100"></div>
            <p class="mt-2 text-sm text-slate-500"><?= html_escape($t('sek_areas_draw_hint', 'Click to add a corner, drag a white point to move it. At least three points are required.')) ?></p>
            <div id="area-preview" class="mt-3 rounded-xl border border-slate-200 bg-white p-4 text-sm">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-semibold text-slate-900"><?= html_escape($t('sek_areas_preview', 'Preview')) ?>:</span>
                    <span id="area-preview-count" class="text-slate-600"><?= html_escape($t('sek_areas_preview_empty', 'draw a polygon to count businesses')) ?></span>
                </div>
                <p id="area-preview-names" class="mt-2 text-slate-500"></p>
                <p id="area-preview-conflict" class="mt-2 hidden font-semibold text-rose-700"></p>
            </div>
        </section>

        <section class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <div class="space-y-4">
            <label class="block text-sm font-semibold text-slate-800"><?= html_escape($t('sek_areas_name', 'Name')) ?>
                <input type="text" name="name" value="<?= html_escape($area_name) ?>" maxlength="120" required class="mt-1 min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm font-normal">
            </label>
            <label class="block text-sm font-semibold text-slate-800"><?= html_escape($t('sek_areas_type', 'Type')) ?>
                <select name="type" id="area-type" class="mt-1 min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm font-normal">
                    <option value="building" <?= $area_type === 'building' ? 'selected' : '' ?>><?= html_escape($t('sek_areas_type_building', 'Building')) ?></option>
                    <option value="area" <?= $area_type === 'area' ? 'selected' : '' ?>><?= html_escape($t('sek_areas_type_area', 'Area / zone')) ?></option>
                </select>
                <span class="mt-1 block text-xs font-normal text-slate-500"><?= html_escape($t('sek_areas_type_hint', 'Buildings are blue, areas are green. Administrative regions are not allowed.')) ?></span>
            </label>
            <label class="block text-sm font-semibold text-slate-800"><?= html_escape($t('sek_areas_delivery_fee', 'Special delivery fee (optional)')) ?>
                <input type="number" name="delivery_fee" min="0" step="0.01" value="<?= html_escape($area_delivery_fee) ?>" placeholder="<?= html_escape($t('sek_areas_delivery_fee_placeholder', 'Empty = general tariff')) ?>" class="mt-1 min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm font-normal">
                <span class="mt-1 block text-xs font-normal text-slate-500"><?= html_escape($t('sek_areas_delivery_fee_hint', 'Flat delivery fee when the destination is inside this area; empty/0 uses the general per-km tariff from Delivery fee configuration.')) ?></span>
            </label>
            <?php
            $admin_parts = is_array($area) ? array_filter(array(
                isset($area['district_name']) ? (string) $area['district_name'] : '',
                isset($area['city_name']) ? (string) $area['city_name'] : '',
                isset($area['region_name']) ? (string) $area['region_name'] : '',
                isset($area['country_name']) ? (string) $area['country_name'] : '',
            )) : array();
            ?>
            <?php if ($admin_parts): ?>
                <p class="text-xs text-slate-500 lg:col-span-3"><?= html_escape($t('sek_areas_admin_area', 'Administrative area')) ?>: <?= html_escape(implode(', ', $admin_parts)) ?> · <?= html_escape($t('sek_areas_admin_auto', 'Filled automatically from the area centre.')) ?></p>
            <?php endif; ?>
            </div>

            <fieldset class="rounded-xl border border-slate-200 bg-white p-4 lg:col-span-2">
                <legend class="px-1 text-sm font-semibold text-slate-800"><?= html_escape($t('sek_areas_anchor', 'Map icon point')) ?></legend>
                <label class="mt-2 flex items-center gap-2 text-sm"><input type="radio" name="anchor_mode" value="auto" <?= $anchor_mode === 'auto' ? 'checked' : '' ?>><?= html_escape($t('sek_areas_anchor_auto', 'Automatic (polygon center)')) ?></label>
                <label class="mt-2 flex items-center gap-2 text-sm"><input type="radio" name="anchor_mode" value="manual" <?= $anchor_mode === 'manual' ? 'checked' : '' ?>><?= html_escape($t('sek_areas_anchor_manual', 'Manual (drag the amber point)')) ?></label>
                <button type="button" id="area-anchor-center" class="mt-3 min-h-9 rounded-lg border border-slate-300 bg-white px-3 text-sm font-semibold text-slate-700 hover:bg-slate-50"><?= html_escape($t('sek_areas_anchor_use_center', 'Use polygon center')) ?></button>
            </fieldset>

        </section>

        <section class="flex flex-wrap items-center gap-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <p class="min-w-[240px] flex-1"><?= html_escape($t('sek_areas_overlap_rule', 'Areas may not overlap. If the polygon crosses another area, the save is rejected and the conflicting area is named.')) ?></p>
            <div class="flex flex-wrap gap-3">
                <button type="submit" class="min-h-10 rounded-lg bg-emerald-700 px-4 text-sm font-semibold text-white hover:bg-emerald-800"><?= html_escape($t('sek_areas_save', 'Save area')) ?></button>
                <a href="<?= html_escape($is_edit ? $base . '/' . (int) $area_id : $base) ?>" class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50"><?= html_escape($t('cancel', 'Cancel')) ?></a>
            </div>
        </section>
    </form>
</main>
<script src="/assets/vendor/leaflet/leaflet.js"></script>
<script>
(function () {
    var el = document.getElementById('area-map');
    if (!el || !window.L) return;
    var points = <?= json_encode(array_values($area_points)) ?> || [];
    var isEdit = <?= $is_edit ? 'true' : 'false' ?>;
    var excludeId = <?= (int) $area_id ?>;
    var typeEl = document.getElementById('area-type');
    var pointsInput = document.getElementById('area-points');
    var anchorLat = document.getElementById('area-anchor-lat');
    var anchorLng = document.getElementById('area-anchor-lng');
    var countEl = document.getElementById('area-point-count');
    var previewCount = document.getElementById('area-preview-count');
    var previewNames = document.getElementById('area-preview-names');
    var previewConflict = document.getElementById('area-preview-conflict');
    var colors = { building: '#2563EB', area: '#16A34A' };

    var map = L.map(el, { zoomControl: true, preferCanvas: false });
    L.tileLayer('https://mt{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}&hl=id&apistyle=s.t%3A2%7Cp.v%3Aoff', {
        subdomains: '0123', maxZoom: 20, attribution: '© Google'
    }).addTo(map);
    if (points.length) {
        map.fitBounds(L.latLngBounds(points.map(function (p) { return [p.lat, p.lng]; })), { padding: [30, 30], maxZoom: 18 });
    } else {
        map.setView([-6.2, 106.816], 11);
    }

    var shapeLayer = L.layerGroup().addTo(map);
    var anchorMarker = null;
    var vertexIcon = L.divIcon({ className: '', html: '<div class="area-vertex" style="width:13px;height:13px"></div>', iconSize: [13, 13], iconAnchor: [6.5, 6.5] });
    var anchorIcon = L.divIcon({ className: '', html: '<div class="area-anchor" style="width:16px;height:16px"></div>', iconSize: [16, 16], iconAnchor: [8, 8] });

    function color() { return colors[typeEl.value] || colors.building; }

    function centroid() {
        if (!points.length) return null;
        var lat = 0, lng = 0;
        points.forEach(function (p) { lat += p.lat; lng += p.lng; });
        return { lat: lat / points.length, lng: lng / points.length };
    }

    function anchorMode() {
        var checked = document.querySelector('input[name="anchor_mode"]:checked');
        return checked ? checked.value : 'auto';
    }

    function anchorPoint() {
        if (anchorMode() === 'manual' && anchorLat.value !== '' && anchorLng.value !== '') {
            return { lat: parseFloat(anchorLat.value), lng: parseFloat(anchorLng.value) };
        }
        return centroid();
    }

    function schedulePreview() {
        if (previewTimer) clearTimeout(previewTimer);
        previewTimer = setTimeout(fetchPreview, 550);
    }
    var previewTimer = null;

    function fetchPreview() {
        if (points.length < 3) {
            previewCount.textContent = '<?= html_escape($t('sek_areas_preview_empty', 'draw a polygon to count businesses')) ?>';
            previewNames.textContent = '';
            previewConflict.classList.add('hidden');
            return;
        }
        previewCount.textContent = '…';
        var url = '<?= html_escape($base) ?>/preview?exclude=' + encodeURIComponent(excludeId) + '&points=' + encodeURIComponent(JSON.stringify(points));
        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(function (response) { return response.json(); })
            .then(function (data) {
                if (!data || !data.ok) {
                    previewCount.textContent = '<?= html_escape($t('sek_areas_preview_failed', 'could not count businesses')) ?>';
                    return;
                }
                previewCount.textContent = data.count + ' <?= html_escape($t('sek_areas_preview_count', 'businesses will join this area')) ?>';
                previewNames.textContent = data.names && data.names.length ? data.names.join(' · ') : '';
                if (data.conflicts && data.conflicts.length) {
                    previewConflict.textContent = '<?= html_escape($t('sek_areas_conflict_with', 'Overlaps with')) ?>: ' + data.conflicts.join(', ');
                    previewConflict.classList.remove('hidden');
                } else {
                    previewConflict.classList.add('hidden');
                }
            })
            .catch(function () {
                previewCount.textContent = '<?= html_escape($t('sek_areas_preview_failed', 'could not count businesses')) ?>';
            });
    }

    function redraw(fit) {
        shapeLayer.clearLayers();
        var latlngs = points.map(function (p) { return [p.lat, p.lng]; });
        if (latlngs.length >= 2) {
            L.polyline(latlngs.concat(latlngs.length >= 3 ? [latlngs[0]] : []), {
                color: color(), weight: 2, dashArray: latlngs.length >= 3 ? null : '5 6'
            }).addTo(shapeLayer);
        }
        if (latlngs.length >= 3) {
            L.polygon(latlngs, { color: color(), weight: 2, fillColor: color(), fillOpacity: 0.18 }).addTo(shapeLayer);
        }
        points.forEach(function (p, index) {
            var marker = L.marker([p.lat, p.lng], { icon: vertexIcon, draggable: true, keyboard: false }).addTo(shapeLayer);
            marker.on('drag', function (event) {
                var ll = event.target.getLatLng();
                points[index] = { lat: ll.lat, lng: ll.lng };
            });
            marker.on('dragend', function () {
                syncHidden();
                redraw(false);
                schedulePreview();
            });
        });
        var anchor = anchorPoint();
        if (anchor) {
            anchorMarker = L.marker([anchor.lat, anchor.lng], {
                icon: anchorIcon,
                draggable: anchorMode() === 'manual',
                keyboard: false
            }).addTo(shapeLayer);
            anchorMarker.on('drag', function (event) {
                var ll = event.target.getLatLng();
                anchorLat.value = ll.lat.toFixed(7);
                anchorLng.value = ll.lng.toFixed(7);
            });
            anchorMarker.on('dragend', function () {
                if (anchorMode() !== 'manual') return;
            });
        }
        countEl.textContent = points.length + ' <?= html_escape($t('sek_areas_points', 'points')) ?>';
        if (fit && latlngs.length >= 3) {
            map.fitBounds(L.latLngBounds(latlngs), { padding: [30, 30], maxZoom: 18 });
        }
    }

    function syncHidden() {
        pointsInput.value = JSON.stringify(points);
    }

    map.on('click', function (event) {
        points.push({ lat: event.latlng.lat, lng: event.latlng.lng });
        syncHidden();
        redraw(false);
        schedulePreview();
    });

    document.getElementById('area-undo').addEventListener('click', function () {
        points.pop();
        syncHidden();
        redraw(false);
        schedulePreview();
    });
    document.getElementById('area-clear').addEventListener('click', function () {
        points = [];
        syncHidden();
        redraw(false);
        schedulePreview();
    });
    typeEl.addEventListener('change', function () { redraw(false); });

    document.querySelectorAll('input[name="anchor_mode"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            if (anchorMode() === 'manual') {
                var center = centroid();
                if (center) {
                    anchorLat.value = center.lat.toFixed(7);
                    anchorLng.value = center.lng.toFixed(7);
                }
            }
            redraw(false);
        });
    });
    document.getElementById('area-anchor-center').addEventListener('click', function () {
        var center = centroid();
        if (!center) return;
        anchorLat.value = center.lat.toFixed(7);
        anchorLng.value = center.lng.toFixed(7);
        var manual = document.querySelector('input[name="anchor_mode"][value="manual"]');
        if (manual) manual.checked = true;
        redraw(false);
    });

    var searchTimer = null;
    function runSearch() {
        var input = document.getElementById('area-search');
        var results = document.getElementById('area-search-results');
        var query = input.value.trim();
        if (query.length < 3) {
            results.classList.add('hidden');
            return;
        }
        results.classList.remove('hidden');
        results.innerHTML = '<div class="p-3 text-slate-500">…</div>';
        fetch('https://photon.komoot.io/api/?limit=5&q=' + encodeURIComponent(query))
            .then(function (response) { return response.json(); })
            .then(function (data) {
                var features = (data && data.features) || [];
                if (!features.length) {
                    results.innerHTML = '<div class="p-3 text-slate-500"><?= html_escape($t('sek_areas_no_place', 'No place found.')) ?></div>';
                    return;
                }
                results.innerHTML = '';
                features.forEach(function (feature) {
                    var props = feature.properties || {};
                    var name = props.name || props.street || props.city || 'Place';
                    var detail = [props.street, props.city, props.state].filter(Boolean).join(', ');
                    var button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'block w-full border-b border-slate-100 px-3 py-2 text-left last:border-0 hover:bg-slate-50';
                    button.innerHTML = '<span class="font-semibold text-slate-800"></span><span class="block text-xs text-slate-500"></span>';
                    button.querySelector('span').textContent = name;
                    button.querySelectorAll('span')[1].textContent = detail;
                    button.addEventListener('click', function () {
                        var coords = feature.geometry && feature.geometry.coordinates;
                        if (!coords) return;
                        map.flyTo([coords[1], coords[0]], 17);
                        results.classList.add('hidden');
                    });
                    results.appendChild(button);
                });
            })
            .catch(function () {
                results.innerHTML = '<div class="p-3 text-rose-700"><?= html_escape($t('sek_areas_search_failed', 'Search failed.')) ?></div>';
            });
    }
    document.getElementById('area-search-go').addEventListener('click', runSearch);
    document.getElementById('area-search').addEventListener('input', function () {
        if (searchTimer) clearTimeout(searchTimer);
        searchTimer = setTimeout(runSearch, 500);
    });

    document.getElementById('area-form').addEventListener('submit', function (event) {
        syncHidden();
        if (points.length < 3) {
            event.preventDefault();
            window.alert('<?= html_escape($t('sek_areas_points_missing', 'Draw the area on the map first.')) ?>');
        }
    });

    syncHidden();
    redraw(false);
    schedulePreview();
    setTimeout(function () { map.invalidateSize(); }, 200);
})();
</script>
