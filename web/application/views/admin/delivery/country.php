<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$t = function ($key, $fallback) use ($labels) { return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $fallback; };
$country = isset($delivery_country) && is_array($delivery_country) ? $delivery_country : array();
$zones = isset($delivery_zones) && is_array($delivery_zones) ? $delivery_zones : array();
$status = isset($delivery_status) ? (string) $delivery_status : '';
$can_update = !empty($delivery_can_update);
$csrf_name = $this->security->get_csrf_token_name();
$csrf_hash = $this->security->get_csrf_hash();
$code = (string) ($country['country_code'] ?? '');
$fmt = function ($v) { return rtrim(rtrim(number_format((float) $v, 2, '.', ','), '0'), '.'); };
$status_labels = array(
    'saved' => array('ok', $t('delivery_saved', 'Delivery fee rule saved.')),
    'deleted' => array('ok', $t('delivery_deleted', 'Delivery fee rule deleted.')),
    'not_found' => array('err', $t('delivery_not_found', 'Delivery fee rule not found.')),
);
?>
<main class="mx-auto w-full max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
    <nav aria-label="Breadcrumb" class="mb-5 text-sm text-slate-500">
        <a class="hover:underline" href="/admin/application/delivery"><?= html_escape($t('sek_delivery_fee_heading', 'Delivery fee')) ?></a>
        <span aria-hidden="true" class="mx-2">/</span>
        <span aria-current="page" class="font-medium text-slate-800"><?= html_escape((string) ($country['country_name'] ?? $code)) ?></span>
    </nav>
    <header class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-slate-950"><?= html_escape((string) ($country['country_name'] ?? $code)) ?> <span class="font-mono text-xl text-slate-500"><?= html_escape($code) ?> · <?= html_escape((string) ($country['currency_code'] ?? '')) ?></span></h1>
            <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600"><?= html_escape($t('delivery_country_page_hint', 'This is the default tariff for the country. Add a special province/state or city zone below to override the tariff for that area.')) ?></p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="/admin/application/delivery" class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50"><?= html_escape($t('delivery_back_countries', 'All countries')) ?></a>
            <?php if ($can_update): ?>
                <a href="/admin/application/delivery/edit/<?= (int) $country['zone_id'] ?>" class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50"><?= html_escape($t('delivery_edit_default', 'Edit default')) ?></a>
                <a href="/admin/application/delivery/new/<?= html_escape($code) ?>" class="inline-flex min-h-10 items-center rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white hover:bg-indigo-700"><?= html_escape($t('delivery_add_special_zone', 'Add special zone')) ?></a>
            <?php endif; ?>
        </div>
    </header>
    <?php if ($status !== '' && isset($status_labels[$status])): ?>
        <div role="alert" class="mb-5 rounded-xl border px-4 py-3 text-sm <?= $status_labels[$status][0] === 'ok' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-900' ?>"><?= html_escape($status_labels[$status][1]) ?></div>
    <?php endif; ?>
    <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-semibold text-slate-900"><?= html_escape($t('delivery_country_default_title', 'Country default tariff')) ?></h2>
            <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold <?= !empty($country['is_active']) ? 'bg-emerald-50 text-emerald-800' : 'bg-slate-100 text-slate-600' ?>"><?= html_escape(!empty($country['is_active']) ? $t('delivery_active', 'Active') : $t('delivery_inactive', 'Inactive')) ?></span>
        </div>
        <dl class="mt-4 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
            <div><dt class="text-xs text-slate-500"><?= html_escape($t('delivery_base_fee', 'Base fee')) ?></dt><dd class="font-semibold tabular-nums"><?= html_escape((string) ($country['currency_code'] ?? '')) ?> <?= html_escape($fmt($country['base_fee'])) ?></dd></div>
            <div><dt class="text-xs text-slate-500"><?= html_escape($t('delivery_per_km', 'Fee per km')) ?></dt><dd class="font-semibold tabular-nums"><?= html_escape((string) ($country['currency_code'] ?? '')) ?> <?= html_escape($fmt($country['per_km'])) ?></dd></div>
            <div><dt class="text-xs text-slate-500"><?= html_escape($t('delivery_col_min_max', 'Min / Max')) ?></dt><dd class="font-semibold tabular-nums"><?= html_escape($fmt($country['min_fee'])) ?> / <?= html_escape($fmt($country['max_fee'])) ?></dd></div>
            <div><dt class="text-xs text-slate-500"><?= html_escape($t('delivery_col_step', 'Step / Round')) ?></dt><dd class="font-semibold tabular-nums"><?= html_escape($fmt($country['step_km'])) ?> / <?= html_escape($fmt($country['round_to'])) ?></dd></div>
            <div><dt class="text-xs text-slate-500"><?= html_escape($t('delivery_col_rush', 'Rush')) ?></dt><dd class="font-semibold tabular-nums">×<?= html_escape(number_format((float) $country['rush_multiplier'], 2, '.', ',')) ?></dd></div>
        </dl>
    </section>
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-lg font-semibold text-slate-900"><?= html_escape($t('delivery_special_zones_title', 'Special zones (province / city)')) ?></h2>
        <p class="mt-1 text-sm text-slate-600"><?= html_escape($t('delivery_special_zones_hint', 'Special zones override the country default. The most specific match wins: city → province → country default.')) ?></p>
        <?php if (!$zones): ?>
            <p class="mt-4 text-sm text-slate-500"><?= html_escape($t('delivery_no_special_zones', 'No special zones yet for this country.')) ?></p>
        <?php else: ?>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[900px] text-sm">
                <thead><tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                    <th class="py-2 pr-3 font-semibold"><?= html_escape($t('delivery_col_region', 'Province / State')) ?></th>
                    <th class="py-2 pr-3 font-semibold"><?= html_escape($t('delivery_col_city', 'City')) ?></th>
                    <th class="py-2 pr-3 font-semibold text-right"><?= html_escape($t('delivery_col_base', 'Base')) ?></th>
                    <th class="py-2 pr-3 font-semibold text-right"><?= html_escape($t('delivery_col_per_km', 'Per km')) ?></th>
                    <th class="py-2 pr-3 font-semibold text-right"><?= html_escape($t('delivery_col_min_max', 'Min / Max')) ?></th>
                    <th class="py-2 pr-3 font-semibold text-right"><?= html_escape($t('delivery_col_step', 'Step / Round')) ?></th>
                    <th class="py-2 pr-3 font-semibold text-right"><?= html_escape($t('delivery_col_rush', 'Rush')) ?></th>
                    <th class="py-2 pr-3 font-semibold"><?= html_escape($t('delivery_col_status', 'Status')) ?></th>
                    <th class="py-2 font-semibold text-right"><?= html_escape($t('delivery_col_actions', 'Actions')) ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ($zones as $zone): ?>
                    <tr class="border-b border-slate-100 last:border-0">
                        <td class="py-2 pr-3 text-slate-800"><?= html_escape(($zone['region_name'] ?? '') !== '' ? (string) $zone['region_name'] : '—') ?></td>
                        <td class="py-2 pr-3 text-slate-800"><?= html_escape(($zone['city_name'] ?? '') !== '' ? (string) $zone['city_name'] : '—') ?></td>
                        <td class="py-2 pr-3 text-right tabular-nums"><?= html_escape($fmt($zone['base_fee'])) ?></td>
                        <td class="py-2 pr-3 text-right tabular-nums"><?= html_escape($fmt($zone['per_km'])) ?></td>
                        <td class="py-2 pr-3 text-right tabular-nums"><?= html_escape($fmt($zone['min_fee'])) ?> / <?= html_escape($fmt($zone['max_fee'])) ?></td>
                        <td class="py-2 pr-3 text-right tabular-nums"><?= html_escape($fmt($zone['step_km'])) ?> / <?= html_escape($fmt($zone['round_to'])) ?></td>
                        <td class="py-2 pr-3 text-right tabular-nums">×<?= html_escape(number_format((float) $zone['rush_multiplier'], 2, '.', ',')) ?></td>
                        <td class="py-2 pr-3"><span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold <?= !empty($zone['is_active']) ? 'bg-emerald-50 text-emerald-800' : 'bg-slate-100 text-slate-600' ?>"><?= html_escape(!empty($zone['is_active']) ? $t('delivery_active', 'Active') : $t('delivery_inactive', 'Inactive')) ?></span></td>
                        <td class="py-2 text-right">
                            <?php if ($can_update): ?>
                                <div class="inline-flex items-center gap-2">
                                    <a class="font-semibold text-indigo-700 hover:underline" href="/admin/application/delivery/edit/<?= (int) $zone['zone_id'] ?>"><?= html_escape($t('delivery_edit', 'Edit')) ?></a>
                                    <form method="post" action="/admin/application/delivery/delete/<?= (int) $zone['zone_id'] ?>" class="inline" onsubmit="return confirm(<?= html_escape(json_encode($t('delivery_delete_confirm', 'Delete this delivery fee zone?'))) ?>);">
                                        <input type="hidden" name="<?= html_escape($csrf_name) ?>" value="<?= html_escape($csrf_hash) ?>">
                                        <button type="submit" class="font-semibold text-rose-700 hover:underline"><?= html_escape($t('delivery_delete', 'Delete')) ?></button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </section>
</main>
