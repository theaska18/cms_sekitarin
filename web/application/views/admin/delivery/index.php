<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$t = function ($key, $fallback) use ($labels) {
    return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $fallback;
};
$zones = isset($delivery_zones) && is_array($delivery_zones) ? $delivery_zones : array();
$errors = isset($delivery_errors) && is_array($delivery_errors) ? $delivery_errors : array();
$status = isset($delivery_status) ? (string) $delivery_status : '';
$can_update = !empty($delivery_can_update);
$csrf_name = $this->security->get_csrf_token_name();
$csrf_hash = $this->security->get_csrf_hash();
$error_labels = array(
    'country_invalid' => $t('delivery_error_country', 'Country code must be 2 letters (ISO, e.g. ID, MY, US).'),
    'numbers_invalid' => $t('delivery_error_numbers', 'Fee values must be valid non-negative numbers.'),
    'range_invalid' => $t('delivery_error_range', 'Minimum fee cannot be greater than the maximum fee.'),
    'rush_invalid' => $t('delivery_error_rush', 'Rush-hour multiplier must be between 1 and 5.'),
    'duplicate' => $t('delivery_error_duplicate', 'A rule for this country, province and city already exists.'),
);
$status_labels = array(
    'saved' => array('ok', $t('delivery_saved', 'Delivery fee rule saved.')),
    'deleted' => array('ok', $t('delivery_deleted', 'Delivery fee rule deleted.')),
    'not_found' => array('err', $t('delivery_not_found', 'Delivery fee rule not found.')),
);
?>
<main class="mx-auto w-full max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
    <nav aria-label="Breadcrumb" class="mb-5 text-sm text-slate-500">
        <span><?= html_escape($t('admin_operational', 'Operations')) ?></span>
        <span aria-hidden="true" class="mx-2">/</span>
        <span aria-current="page" class="font-medium text-slate-800"><?= html_escape($t('sek_delivery_fee_heading', 'Delivery fee')) ?></span>
    </nav>

    <header class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-slate-950"><?= html_escape($t('sek_delivery_fee_heading', 'Delivery fee')) ?></h1>
            <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600"><?= html_escape($t('delivery_intro', 'Delivery fees are calculated by the system from the OSRM route distance without AI, using rules by country, province/state and city. The most specific matching rule wins.')) ?></p>
        </div>
        <?php if ($can_update): ?>
            <a href="/admin/application/delivery/new" class="inline-flex min-h-11 items-center rounded-lg bg-indigo-600 px-5 text-sm font-semibold text-white hover:bg-indigo-700"><?= html_escape($t('delivery_add_rule', 'Add rule')) ?></a>
        <?php endif; ?>
    </header>

    <?php if ($status !== '' && isset($status_labels[$status])): ?>
        <div role="alert" class="mb-5 rounded-xl border px-4 py-3 text-sm <?= $status_labels[$status][0] === 'ok' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-900' ?>">
            <?= html_escape($status_labels[$status][1]) ?>
        </div>
    <?php endif; ?>
    <?php if ($errors): ?>
        <div role="alert" class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">
            <ul class="list-disc space-y-1 pl-5">
                <?php foreach ($errors as $error): ?>
                    <li><?= html_escape(isset($error_labels[$error]) ? $error_labels[$error] : $error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-lg font-semibold text-slate-900"><?= html_escape($t('delivery_rules_title', 'Rules by country and region')) ?></h2>
        <p class="mt-1 text-sm text-slate-600"><?= html_escape($t('delivery_rules_hint', 'Leave province and city empty for a country default. Fill province for a province override, or city (with optional province) for a city override. Rules without a matching country fall back to the system defaults.')) ?></p>
        <?php if (!$zones): ?>
            <p class="mt-4 text-sm text-slate-500"><?= html_escape($t('delivery_no_rules', 'No delivery fee rules yet.')) ?></p>
        <?php else: ?>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[980px] text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                            <th class="py-2 pr-3 font-semibold"><?= html_escape($t('delivery_col_country', 'Country')) ?></th>
                            <th class="py-2 pr-3 font-semibold"><?= html_escape($t('delivery_col_region', 'Province / State')) ?></th>
                            <th class="py-2 pr-3 font-semibold"><?= html_escape($t('delivery_col_city', 'City')) ?></th>
                            <th class="py-2 pr-3 font-semibold text-right"><?= html_escape($t('delivery_col_base', 'Base')) ?></th>
                            <th class="py-2 pr-3 font-semibold text-right"><?= html_escape($t('delivery_col_per_km', 'Per km')) ?></th>
                            <th class="py-2 pr-3 font-semibold text-right"><?= html_escape($t('delivery_col_min_max', 'Min / Max')) ?></th>
                            <th class="py-2 pr-3 font-semibold text-right"><?= html_escape($t('delivery_col_step', 'Step / Round')) ?></th>
                            <th class="py-2 pr-3 font-semibold text-right"><?= html_escape($t('delivery_col_rush', 'Rush')) ?></th>
                            <th class="py-2 pr-3 font-semibold"><?= html_escape($t('delivery_col_status', 'Status')) ?></th>
                            <th class="py-2 font-semibold text-right"><?= html_escape($t('delivery_col_actions', 'Actions')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($zones as $zone): ?>
                            <tr class="border-b border-slate-100 last:border-0">
                                <td class="py-2 pr-3 font-semibold text-slate-800"><?= html_escape((string) $zone['country_code']) ?></td>
                                <td class="py-2 pr-3 text-slate-700"><?= html_escape(($zone['region_name'] ?? '') !== '' ? (string) $zone['region_name'] : '—') ?></td>
                                <td class="py-2 pr-3 text-slate-700"><?= html_escape(($zone['city_name'] ?? '') !== '' ? (string) $zone['city_name'] : '—') ?></td>
                                <td class="py-2 pr-3 text-right tabular-nums"><?= html_escape(number_format((float) $zone['base_fee'], 0, '.', ',')) ?></td>
                                <td class="py-2 pr-3 text-right tabular-nums"><?= html_escape(number_format((float) $zone['per_km'], 0, '.', ',')) ?></td>
                                <td class="py-2 pr-3 text-right tabular-nums"><?= html_escape(number_format((float) $zone['min_fee'], 0, '.', ',')) ?> / <?= html_escape(number_format((float) $zone['max_fee'], 0, '.', ',')) ?></td>
                                <td class="py-2 pr-3 text-right tabular-nums"><?= html_escape(rtrim(rtrim(number_format((float) $zone['step_km'], 2, '.', ','), '0'), '.')) ?> / <?= html_escape(number_format((float) $zone['round_to'], 0, '.', ',')) ?></td>
                                <td class="py-2 pr-3 text-right tabular-nums">×<?= html_escape(number_format((float) $zone['rush_multiplier'], 2, '.', ',')) ?></td>
                                <td class="py-2 pr-3">
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold <?= !empty($zone['is_active']) ? 'bg-emerald-50 text-emerald-800' : 'bg-slate-100 text-slate-600' ?>"><?= html_escape(!empty($zone['is_active']) ? $t('delivery_active', 'Active') : $t('delivery_inactive', 'Inactive')) ?></span>
                                </td>
                                <td class="py-2 text-right">
                                    <?php if ($can_update): ?>
                                        <div class="inline-flex items-center gap-2">
                                            <a class="font-semibold text-indigo-700 hover:underline" href="/admin/application/delivery/edit/<?= (int) $zone['zone_id'] ?>"><?= html_escape($t('delivery_edit', 'Edit')) ?></a>
                                            <form method="post" action="/admin/application/delivery/delete/<?= (int) $zone['zone_id'] ?>" class="inline" onsubmit="return confirm(<?= html_escape(json_encode($t('delivery_delete_confirm', 'Delete this delivery fee rule?'))) ?>);">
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
