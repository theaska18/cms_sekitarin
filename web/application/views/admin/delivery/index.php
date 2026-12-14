<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$t = function ($key, $fallback) use ($labels) { return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $fallback; };
$countries = isset($delivery_countries) && is_array($delivery_countries) ? $delivery_countries : array();
$counts = isset($delivery_zone_counts) && is_array($delivery_zone_counts) ? $delivery_zone_counts : array();
$errors = isset($delivery_errors) && is_array($delivery_errors) ? $delivery_errors : array();
$status = isset($delivery_status) ? (string) $delivery_status : '';
$can_update = !empty($delivery_can_update);
$csrf_name = $this->security->get_csrf_token_name();
$csrf_hash = $this->security->get_csrf_hash();
$status_labels = array(
    'saved' => array('ok', $t('delivery_saved', 'Delivery fee rule saved.')),
    'deleted' => array('ok', $t('delivery_deleted', 'Delivery fee rule deleted.')),
    'not_found' => array('err', $t('delivery_not_found', 'Delivery fee rule not found.')),
);
$fmt = function ($v) { return rtrim(rtrim(number_format((float) $v, 2, '.', ','), '0'), '.'); };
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
            <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600"><?= html_escape($t('delivery_countries_hint', 'Choose a country to set its default delivery tariff and add special province/city zones. Every country has its own currency and default values.')) ?></p>
        </div>
        <?php if ($can_update): ?>
            <a href="/admin/application/delivery/new" class="inline-flex min-h-11 items-center rounded-lg bg-indigo-600 px-5 text-sm font-semibold text-white hover:bg-indigo-700"><?= html_escape($t('delivery_add_country', 'Add country')) ?></a>
        <?php endif; ?>
    </header>
    <?php if ($status !== '' && isset($status_labels[$status])): ?>
        <div role="alert" class="mb-5 rounded-xl border px-4 py-3 text-sm <?= $status_labels[$status][0] === 'ok' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-900' ?>"><?= html_escape($status_labels[$status][1]) ?></div>
    <?php endif; ?>
    <?php if ($errors): ?>
        <div role="alert" class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950"><ul class="list-disc space-y-1 pl-5"><?php foreach ($errors as $e): ?><li><?= html_escape((string) $e) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-lg font-semibold text-slate-900"><?= html_escape($t('delivery_countries_title', 'Countries')) ?></h2>
        <?php if (!$countries): ?>
            <p class="mt-3 text-sm text-slate-500"><?= html_escape($t('delivery_no_countries', 'No countries configured yet.')) ?></p>
        <?php else: ?>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[900px] text-sm">
                <thead><tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                    <th class="py-2 pr-3 font-semibold"><?= html_escape($t('delivery_col_country', 'Country')) ?></th>
                    <th class="py-2 pr-3 font-semibold"><?= html_escape($t('delivery_col_currency', 'Currency')) ?></th>
                    <th class="py-2 pr-3 font-semibold text-right"><?= html_escape($t('delivery_col_base', 'Base')) ?></th>
                    <th class="py-2 pr-3 font-semibold text-right"><?= html_escape($t('delivery_col_per_km', 'Per km')) ?></th>
                    <th class="py-2 pr-3 font-semibold text-right"><?= html_escape($t('delivery_col_min_max', 'Min / Max')) ?></th>
                    <th class="py-2 pr-3 font-semibold text-right"><?= html_escape($t('delivery_col_step', 'Step / Round')) ?></th>
                    <th class="py-2 pr-3 font-semibold text-right"><?= html_escape($t('delivery_col_rush', 'Rush')) ?></th>
                    <th class="py-2 pr-3 font-semibold text-right"><?= html_escape($t('delivery_col_zones', 'Special zones')) ?></th>
                    <th class="py-2 pr-3 font-semibold"><?= html_escape($t('delivery_col_status', 'Status')) ?></th>
                    <th class="py-2 font-semibold text-right"><?= html_escape($t('delivery_col_actions', 'Actions')) ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ($countries as $country): $code = (string) $country['country_code']; ?>
                    <tr class="border-b border-slate-100 last:border-0">
                        <td class="py-2 pr-3"><span class="inline-flex items-center gap-2"><span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-xs font-semibold text-slate-700"><?= html_escape($code) ?></span><span class="font-semibold text-slate-800"><?= html_escape((string) $country['country_name']) ?></span></span></td>
                        <td class="py-2 pr-3 font-mono text-xs text-slate-600"><?= html_escape((string) $country['currency_code']) ?></td>
                        <td class="py-2 pr-3 text-right tabular-nums"><?= html_escape($fmt($country['base_fee'])) ?></td>
                        <td class="py-2 pr-3 text-right tabular-nums"><?= html_escape($fmt($country['per_km'])) ?></td>
                        <td class="py-2 pr-3 text-right tabular-nums"><?= html_escape($fmt($country['min_fee'])) ?> / <?= html_escape($fmt($country['max_fee'])) ?></td>
                        <td class="py-2 pr-3 text-right tabular-nums"><?= html_escape($fmt($country['step_km'])) ?> / <?= html_escape($fmt($country['round_to'])) ?></td>
                        <td class="py-2 pr-3 text-right tabular-nums">×<?= html_escape(number_format((float) $country['rush_multiplier'], 2, '.', ',')) ?></td>
                        <td class="py-2 pr-3 text-right tabular-nums"><?= (int) ($counts[$code] ?? 0) ?></td>
                        <td class="py-2 pr-3"><span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold <?= !empty($country['is_active']) ? 'bg-emerald-50 text-emerald-800' : 'bg-slate-100 text-slate-600' ?>"><?= html_escape(!empty($country['is_active']) ? $t('delivery_active', 'Active') : $t('delivery_inactive', 'Inactive')) ?></span></td>
                        <td class="py-2 text-right">
                            <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                <a class="font-semibold text-indigo-700 hover:underline" href="/admin/application/delivery/country/<?= html_escape($code) ?>"><?= html_escape($t('delivery_manage', 'Manage')) ?></a>
                                <?php if ($can_update): ?>
                                    <a class="font-semibold text-slate-700 hover:underline" href="/admin/application/delivery/edit/<?= (int) $country['zone_id'] ?>"><?= html_escape($t('delivery_edit', 'Edit')) ?></a>
                                    <form method="post" action="/admin/application/delivery/delete/<?= (int) $country['zone_id'] ?>" class="inline" onsubmit="return confirm(<?= html_escape(json_encode($t('delivery_delete_country_confirm', 'Delete this country and all its special zones?'))) ?>);">
                                        <input type="hidden" name="<?= html_escape($csrf_name) ?>" value="<?= html_escape($csrf_hash) ?>">
                                        <button type="submit" class="font-semibold text-rose-700 hover:underline"><?= html_escape($t('delivery_delete', 'Delete')) ?></button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </section>
</main>
