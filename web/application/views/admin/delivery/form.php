<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$t = function ($key, $fallback) use ($labels) { return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $fallback; };
$r = isset($delivery_record) && is_array($delivery_record) ? $delivery_record : array();
$is_edit = !empty($delivery_is_edit);
$mode = (isset($delivery_form_mode) && $delivery_form_mode === 'zone') ? 'zone' : 'country';
$errors = isset($delivery_errors) && is_array($delivery_errors) ? $delivery_errors : array();
$csrf_name = $this->security->get_csrf_token_name();
$csrf_hash = $this->security->get_csrf_hash();
$error_labels = array(
    'country_invalid' => $t('delivery_error_country', 'Country code must be 2 letters (ISO).'),
    'country_name_invalid' => $t('delivery_error_country_name', 'Country name is required (maximum 120 characters).'),
    'currency_invalid' => $t('delivery_error_currency', 'Currency code must be 3 letters (e.g. IDR, USD).'),
    'numbers_invalid' => $t('delivery_error_numbers', 'Fee values must be valid non-negative numbers.'),
    'range_invalid' => $t('delivery_error_range', 'Minimum fee cannot be greater than the maximum fee.'),
    'rush_invalid' => $t('delivery_error_rush', 'Rush-hour multiplier must be between 1 and 5.'),
    'duplicate' => $t('delivery_error_duplicate', 'A rule with this scope already exists.'),
    'zone_scope_required' => $t('delivery_error_zone_scope', 'Fill province/state or city for a special zone.'),
    'country_default_missing' => $t('delivery_error_country_missing', 'The country default rule is missing.'),
);
$title = $mode === 'country'
    ? ($is_edit ? $t('delivery_edit_country_default', 'Edit country default') : $t('delivery_new_country_title', 'Add country'))
    : ($is_edit ? $t('delivery_edit_special_zone', 'Edit special zone') : $t('delivery_add_special_zone', 'Add special zone'));
$action = $is_edit
    ? '/admin/application/delivery/save/' . (int) ($r['zone_id'] ?? 0)
    : '/admin/application/delivery/save';
$code = (string) ($r['country_code'] ?? '');
$country_name = (string) ($r['country_name'] ?? '');
$currency = (string) ($r['currency_code'] ?? '');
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
        <?php if ($mode === 'zone' && $code !== ''): ?>
            <span aria-hidden="true" class="mx-2">/</span>
            <a class="hover:underline" href="/admin/application/delivery/country/<?= html_escape($code) ?>"><?= html_escape($country_name !== '' ? $country_name : $code) ?></a>
        <?php endif; ?>
        <span aria-hidden="true" class="mx-2">/</span>
        <span aria-current="page" class="font-medium text-slate-800"><?= html_escape($title) ?></span>
    </nav>
    <h1 class="text-3xl font-bold tracking-tight text-slate-950"><?= html_escape($title) ?></h1>
    <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600"><?= html_escape($mode === 'country'
        ? $t('delivery_country_form_hint', 'Default tariff for this country in its currency. Special province/city zones are added inside the country page.')
        : $t('delivery_zone_form_hint', 'Special zone inside this country. Fill province/state, or city (with optional province). The most specific matching zone wins.')) ?></p>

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
        <input type="hidden" name="mode" value="<?= html_escape($mode) ?>">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-lg font-semibold text-slate-900"><?= html_escape($t('delivery_zone_scope', 'Rule scope')) ?></h2>
            <?php if ($mode === 'country'): ?>
                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="block text-sm font-semibold text-slate-800" for="delivery-country"><?= html_escape($t('delivery_col_country', 'Country')) ?> (ISO-2) *</label>
                        <?php if ($is_edit): ?>
                            <input type="hidden" name="country_code" value="<?= html_escape($code) ?>">
                            <input id="delivery-country" type="text" value="<?= html_escape($code) ?>" disabled class="mt-1.5 w-24 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm uppercase text-slate-500">
                        <?php else: ?>
                            <input id="delivery-country" name="country_code" type="text" required maxlength="2" value="<?= html_escape($code !== '' ? $code : 'US') ?>" placeholder="US" class="mt-1.5 w-24 rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm uppercase text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        <?php endif; ?>
                        <p class="mt-1 text-xs text-slate-500"><?= html_escape($t('delivery_country_hint', 'ISO 3166-1 alpha-2: ID, MY, SG, US, …')) ?></p>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-800" for="delivery-country-name"><?= html_escape($t('delivery_country_name', 'Country name')) ?> *</label>
                        <input id="delivery-country-name" name="country_name" type="text" required maxlength="120" value="<?= html_escape($country_name) ?>" placeholder="Indonesia" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-800" for="delivery-currency"><?= html_escape($t('delivery_currency_code', 'Currency code')) ?> *</label>
                        <input id="delivery-currency" name="currency_code" type="text" required maxlength="3" value="<?= html_escape($currency !== '' ? $currency : 'USD') ?>" placeholder="IDR" class="mt-1.5 w-28 rounded-lg border border-slate-300 bg-white px-3 py-2.5 font-mono text-sm uppercase text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        <p class="mt-1 text-xs text-slate-500"><?= html_escape($t('delivery_currency_hint', 'ISO 4217: IDR, MYR, USD, EUR, …')) ?></p>
                    </div>
                </div>
            <?php else: ?>
                <input type="hidden" name="country_code" value="<?= html_escape($code) ?>">
                <p class="mt-2 text-sm text-slate-600"><span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-xs font-semibold text-slate-700"><?= html_escape($code) ?></span> <span class="font-semibold text-slate-800"><?= html_escape($country_name !== '' ? $country_name : $code) ?></span> · <span class="font-mono text-xs"><?= html_escape($currency) ?></span></p>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-semibold text-slate-800" for="delivery-region"><?= html_escape($t('delivery_col_region', 'Province / State')) ?></label>
                        <input id="delivery-region" name="region_name" type="text" maxlength="120" value="<?= html_escape((string) ($r['region_name'] ?? '')) ?>" placeholder="<?= html_escape($t('delivery_region_placeholder', 'e.g. Jawa Barat')) ?>" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-800" for="delivery-city"><?= html_escape($t('delivery_col_city', 'City')) ?></label>
                        <input id="delivery-city" name="city_name" type="text" maxlength="120" value="<?= html_escape((string) ($r['city_name'] ?? '')) ?>" placeholder="<?= html_escape($t('delivery_city_placeholder', 'e.g. Sumedang')) ?>" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    </div>
                </div>
                <p class="mt-2 text-xs text-slate-500"><?= html_escape($t('delivery_zone_names_hint', 'Names should match the reverse-geocode result (e.g. Jawa Barat, Sumedang); matching is case-insensitive.')) ?></p>
            <?php endif; ?>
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
            <a href="<?= $mode === 'zone' && $code !== '' ? '/admin/application/delivery/country/' . html_escape($code) : '/admin/application/delivery' ?>" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-5 text-sm font-semibold text-slate-700 hover:bg-slate-50"><?= html_escape($t('delivery_back', 'Back')) ?></a>
        </div>
    </form>
</main>
