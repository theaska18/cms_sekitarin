<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$t = function ($key, $fallback) use ($labels) {
    return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $fallback;
};
$config = isset($delivery_config) && is_array($delivery_config) ? $delivery_config : array();
$areas = isset($delivery_areas) && is_array($delivery_areas) ? $delivery_areas : array();
$errors = isset($delivery_errors) && is_array($delivery_errors) ? $delivery_errors : array();
$status = isset($delivery_status) ? (string) $delivery_status : '';
$can_update = !empty($delivery_can_update);
$csrf_name = $this->security->get_csrf_token_name();
$csrf_hash = $this->security->get_csrf_hash();
$error_labels = array(
    'delivery_numbers_invalid' => $t('delivery_error_numbers', 'Delivery fee values must be valid positive numbers.'),
    'delivery_range_invalid' => $t('delivery_error_range', 'Minimum delivery fee cannot be greater than the maximum fee.'),
    'delivery_rush_invalid' => $t('delivery_error_rush', 'The rush-hour multiplier must be between 1 and 5.'),
);
$status_labels = array(
    'saved' => $t('delivery_saved', 'Delivery fee configuration saved.'),
    'save_failed' => $t('delivery_save_failed', 'Delivery fee configuration could not be saved.'),
);
$fields = array(
    'delivery_base_fee' => array($t('delivery_base_fee', 'Base fee'), '0', '0.01'),
    'delivery_per_km' => array($t('delivery_per_km', 'Fee per km'), '0', '0.01'),
    'delivery_step_km' => array($t('delivery_step_km', 'Distance step (km)'), '0', '0.01'),
    'delivery_min_fee' => array($t('delivery_min_fee', 'Minimum fee'), '0', '0.01'),
    'delivery_max_fee' => array($t('delivery_max_fee', 'Maximum fee'), '0', '0.01'),
    'delivery_round_to' => array($t('delivery_round_to', 'Round up to'), '0', '0.01'),
    'delivery_rush_multiplier' => array($t('delivery_rush_multiplier', 'Rush-hour multiplier'), '1', '0.05'),
);
?>
<main class="mx-auto w-full max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
    <nav aria-label="Breadcrumb" class="mb-5 text-sm text-slate-500">
        <span><?= html_escape($t('admin_operational', 'Operations')) ?></span>
        <span aria-hidden="true" class="mx-2">/</span>
        <span aria-current="page" class="font-medium text-slate-800"><?= html_escape($t('sek_delivery_fee_heading', 'Delivery fee')) ?></span>
    </nav>

    <header class="mb-6">
        <h1 class="text-3xl font-bold tracking-tight text-slate-950"><?= html_escape($t('sek_delivery_fee_heading', 'Delivery fee')) ?></h1>
        <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600"><?= html_escape($t('delivery_intro', 'Delivery fees are calculated by the system from the OSRM route distance without AI. Special zones use the "Special delivery fee" override on the Areas menu.')) ?></p>
    </header>

    <?php if ($status !== '' && isset($status_labels[$status])): ?>
        <div role="alert" class="mb-5 rounded-xl border px-4 py-3 text-sm <?= $status === 'saved' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-900' ?>">
            <?= html_escape($status_labels[$status]) ?>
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

    <form method="post" action="/admin/application/delivery" class="space-y-5">
        <input type="hidden" name="<?= html_escape($csrf_name) ?>" value="<?= html_escape($csrf_hash) ?>">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-lg font-semibold text-slate-900"><?= html_escape($t('delivery_title', 'General delivery tariff')) ?></h2>
            <p class="mt-1 text-sm text-slate-600"><?= html_escape($t('delivery_formula_note', 'Formula: base fee + (route distance rounded up per step × fee per km), then clamped to min/max and rounded up.')) ?></p>
            <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <?php foreach ($fields as $key => $meta): ?>
                    <?php $value = isset($config[$key]) ? (float) $config[$key] : 0; ?>
                    <div>
                        <label class="block text-sm font-semibold text-slate-800" for="delivery-<?= html_escape(str_replace('_', '-', $key)) ?>"><?= html_escape($meta[0]) ?></label>
                        <input id="delivery-<?= html_escape(str_replace('_', '-', $key)) ?>" name="<?= html_escape($key) ?>" type="number" min="<?= html_escape($meta[1]) ?>" step="<?= html_escape($meta[2]) ?>" value="<?= html_escape(number_format($value, 2, '.', '')) ?>" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200" <?= $can_update ? '' : 'disabled' ?>>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="mt-3 text-xs text-slate-500"><?= html_escape($t('delivery_rush_hint', 'Rush-hour multiplier below 1 is treated as off; values above 1 apply during 06.00–09.00 and 16.00–19.30 in the provider timezone. Special zones keep their flat fee.')) ?></p>
        </section>

        <?php if ($can_update): ?>
            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-indigo-600 px-5 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-300">
                    <?= html_escape($t('delivery_save', 'Save configuration')) ?>
                </button>
            </div>
        <?php endif; ?>
    </form>

    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-slate-900"><?= html_escape($t('delivery_areas_title', 'Special zones (Areas)')) ?></h2>
                <p class="mt-1 text-sm text-slate-600"><?= html_escape($t('delivery_areas_hint', 'Active areas with a special fee use that flat fee when the destination point is inside their polygon.')) ?></p>
            </div>
            <a href="/admin/application/areas" class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50"><?= html_escape($t('delivery_manage_areas', 'Manage areas')) ?></a>
        </div>
        <?php if (!$areas): ?>
            <p class="mt-4 text-sm text-slate-500"><?= html_escape($t('delivery_areas_empty', 'No area has a special delivery fee yet.')) ?></p>
        <?php else: ?>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                            <th class="py-2 pr-3 font-semibold"><?= html_escape($t('sek_areas_heading', 'Areas')) ?></th>
                            <th class="py-2 pr-3 font-semibold"><?= html_escape($t('delivery_area_fee', 'Special fee')) ?></th>
                            <th class="py-2 font-semibold"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($areas as $area): ?>
                            <tr class="border-b border-slate-100 last:border-0">
                                <td class="py-2 pr-3 font-medium text-slate-800"><?= html_escape((string) $area['name']) ?></td>
                                <td class="py-2 pr-3 tabular-nums text-slate-700"><?= html_escape(number_format((float) $area['delivery_fee'], 0, '.', ',')) ?></td>
                                <td class="py-2 text-right"><a class="font-semibold text-indigo-700 hover:underline" href="/admin/application/areas/<?= (int) $area['area_id'] ?>/edit"><?= html_escape($t('delivery_edit', 'Edit')) ?></a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>
