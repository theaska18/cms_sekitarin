<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$t = function ($key, $fallback) use ($labels) {
    return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $fallback;
};
$r = isset($delivery_record) && is_array($delivery_record) ? $delivery_record : array();
$is_edit = !empty($delivery_is_edit);
$errors = isset($delivery_errors) && is_array($delivery_errors) ? $delivery_errors : array();
$csrf_name = $this->security->get_csrf_token_name();
$csrf_hash = $this->security->get_csrf_hash();
$error_labels = array(
    'country_invalid' => $t('delivery_error_country', 'Country code must be 2 letters (ISO, e.g. ID, MY, US).'),
    'numbers_invalid' => $t('delivery_error_numbers', 'Fee values must be valid non-negative numbers.'),
    'range_invalid' => $t('delivery_error_range', 'Minimum fee cannot be greater than the maximum fee.'),
    'rush_invalid' => $t('delivery_error_rush', 'Rush-hour multiplier must be between 1 and 5.'),
    'duplicate' => $t('delivery_error_duplicate', 'A rule for this country, province and city already exists.'),
);
$action = $is_edit
    ? '/admin/application/delivery/save/' . (int) ($r['zone_id'] ?? 0)
    : '/admin/application/delivery/save';
$num_fields = array(
    'base_fee' => array($t('delivery_base_fee', 'Base fee'), '0', '0.01'),
    'per_km' => array($t('delivery_per_km', 'Fee per km'), '0', '0.01'),
    'step_km' => array($t('delivery_step_km', 'Distance step (km)'), '0', '0.01'),
    'min_fee' => array($t('delivery_min_fee', 'Minimum fee'), '0', '0.01'),
    'max_fee' => array($t('delivery_max_fee', 'Maximum fee'), '0', '0.01'),
    'round_to' => array($t('delivery_round_to', 'Round up to'), '0', '0.01'),
    'rush_multiplier' => array($t('delivery_rush_multiplier', 'Rush-hour multiplier'), '1', '0.05'),
);
?>
<main class="mx-auto w-full max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
    <nav aria-label="Breadcrumb" class="mb-5 text-sm text-slate-500">
        <a class="hover:underline" href="/admin/application/delivery"><?= html_escape($t('sek_delivery_fee_heading', 'Delivery fee')) ?></a>
        <span aria-hidden="true" class="mx-2">/</span>
        <span aria-current="page" class="font-medium text-slate-800"><?= html_escape($is_edit ? $t('delivery_edit_title', 'Edit rule') : $t('delivery_new_title', 'Add rule')) ?></span>
    </nav>
    <h1 class="text-3xl font-bold tracking-tight text-slate-950"><?= html_escape($is_edit ? $t('delivery_edit_title', 'Edit rule') : $t('delivery_new_title', 'Add rule')) ?></h1>
    <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600"><?= html_escape($t('delivery_rules_hint', 'Leave province and city empty for a country default. Fill province for a province override, or city (with optional province) for a city override. Rules without a matching country fall back to the system defaults.')) ?></p>

    <?php if ($errors): ?>
        <div role="alert" class="mt-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">
            <ul class="list-disc space-y-1 pl-5">
                <?php foreach ($errors as $error): ?>
                    <li><?= html_escape(isset($error_labels[$error]) ? $error_labels[$error] : $error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= html_escape($action) ?>" class="mt-6 space-y-5">
        <input type="hidden" name="<?= html_escape($csrf_name) ?>" value="<?= html_escape($csrf_hash) ?>">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-lg font-semibold text-slate-900"><?= html_escape($t('delivery_zone_scope', 'Rule scope')) ?></h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-3">
                <div>
                    <label class="block text-sm font-semibold text-slate-800" for="delivery-country"><?= html_escape($t('delivery_col_country', 'Country')) ?> (ISO-2) *</label>
                    <input id="delivery-country" name="country_code" type="text" required maxlength="2" value="<?= html_escape((string) ($r['country_code'] ?? 'ID')) ?>" placeholder="ID" class="mt-1.5 w-24 rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm uppercase text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    <p class="mt-1 text-xs text-slate-500"><?= html_escape($t('delivery_country_hint', 'ISO 3166-1 alpha-2: ID, MY, SG, US, …')) ?></p>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-800" for="delivery-region"><?= html_escape($t('delivery_col_region', 'Province / State')) ?></label>
                    <input id="delivery-region" name="region_name" type="text" maxlength="120" value="<?= html_escape((string) ($r['region_name'] ?? '')) ?>" placeholder="<?= html_escape($t('delivery_region_placeholder', 'Empty = all provinces')) ?>" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-800" for="delivery-city"><?= html_escape($t('delivery_col_city', 'City')) ?></label>
                    <input id="delivery-city" name="city_name" type="text" maxlength="120" value="<?= html_escape((string) ($r['city_name'] ?? '')) ?>" placeholder="<?= html_escape($t('delivery_city_placeholder', 'Empty = all cities')) ?>" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-lg font-semibold text-slate-900"><?= html_escape($t('delivery_title', 'General delivery tariff')) ?></h2>
            <p class="mt-1 text-sm text-slate-600"><?= html_escape($t('delivery_formula_note', 'Formula: base fee + (route distance rounded up per step × fee per km), then clamped to min/max and rounded up.')) ?></p>
            <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <?php foreach ($num_fields as $key => $meta): ?>
                    <?php $value = isset($r[$key]) ? (float) $r[$key] : 0; ?>
                    <div>
                        <label class="block text-sm font-semibold text-slate-800" for="delivery-<?= html_escape(str_replace('_', '-', $key)) ?>"><?= html_escape($meta[0]) ?></label>
                        <input id="delivery-<?= html_escape(str_replace('_', '-', $key)) ?>" name="<?= html_escape($key) ?>" type="number" min="<?= html_escape($meta[1]) ?>" step="<?= html_escape($meta[2]) ?>" value="<?= html_escape(number_format($value, 2, '.', '')) ?>" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="mt-3 text-xs text-slate-500"><?= html_escape($t('delivery_rush_hint', 'Rush-hour multiplier below 1 is treated as off; values above 1 apply during 06.00–09.00 and 16.00–19.30 in the provider timezone.')) ?></p>
            <label class="mt-4 flex items-center gap-2 text-sm font-semibold text-slate-800">
                <input type="checkbox" name="is_active" value="1" <?= !empty($r['is_active']) ? 'checked' : '' ?> class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <?= html_escape($t('delivery_active', 'Active')) ?>
            </label>
        </section>

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-indigo-600 px-5 text-sm font-semibold text-white hover:bg-indigo-700"><?= html_escape($t('delivery_save', 'Save configuration')) ?></button>
            <a href="/admin/application/delivery" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-5 text-sm font-semibold text-slate-700 hover:bg-slate-50"><?= html_escape($t('delivery_back', 'Back')) ?></a>
        </div>
    </form>
</main>
