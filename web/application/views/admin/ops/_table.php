<?php defined('BASEPATH') OR exit('No direct script access allowed');
$heading = isset($ops_heading) ? (string) $ops_heading : '';
$intro = isset($ops_intro) ? (string) $ops_intro : '';
$crumb = isset($ops_crumb) ? (string) $ops_crumb : $heading;
$table_id = isset($ops_table_id) ? (string) $ops_table_id : 'ops-data-table';
$top_html = isset($ops_top_html) ? (string) $ops_top_html : '';
?>
<link rel="stylesheet" href="/assets/css/vendor/datatables.min.css?v=<?= filemtime(FCPATH . 'assets/css/vendor/datatables.min.css') ?>">
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-7xl sm:px-6 sm:py-8 lg:px-8">
    <nav aria-label="Breadcrumb" class="mb-5 text-sm text-slate-500">
        <ol class="flex flex-wrap items-center gap-2">
            <li><a class="underline" href="/admin/ops/overview"><?= html_escape($labels['admin_operational'] ?? 'Operasional') ?></a></li>
            <li aria-hidden="true">/</li>
            <li aria-current="page" class="font-medium text-slate-800"><?= html_escape($crumb) ?></li>
        </ol>
    </nav>
    <header class="mb-8 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <div class="max-w-2xl">
            <h1 class="text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl"><?= html_escape($heading) ?></h1>
            <?php if ($intro !== ''): ?><p class="mt-2 text-base leading-7 text-slate-600"><?= html_escape($intro) ?></p><?php endif; ?>
        </div>
        <?php if ($top_html !== ''): ?><div class="flex flex-wrap items-center gap-2"><?= $top_html ?></div><?php endif; ?>
    </header>
    <?= $this->finance_filter_panel->render($ops_filter_config, $labels) ?>
    <?= $this->finance_list_table->open($table_id) ?>
        <thead>
            <tr>
                <?php foreach ($ops_headers as $header): ?>
                    <th scope="col" class="whitespace-nowrap px-3 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><?= html_escape($header) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody></tbody>
    <?= $this->finance_list_table->close() ?>
</main>
<script src="/assets/js/vendor/jquery.min.js?v=<?= filemtime(FCPATH . 'assets/js/vendor/jquery.min.js') ?>"></script>
<script src="/assets/js/vendor/datatables.min.js?v=<?= filemtime(FCPATH . 'assets/js/vendor/datatables.min.js') ?>"></script>
<script src="/assets/js/admin-datatables.js?v=<?= is_file(FCPATH . 'assets/js/admin-datatables.js') ? filemtime(FCPATH . 'assets/js/admin-datatables.js') : '1' ?>"></script>
<script src="/assets/js/admin-ops-actions.js?v=<?= is_file(FCPATH . 'assets/js/admin-ops-actions.js') ? filemtime(FCPATH . 'assets/js/admin-ops-actions.js') : '1' ?>"></script>
<script src="/assets/js/admin-ops-datatables.js?v=<?= is_file(FCPATH . 'assets/js/admin-ops-datatables.js') ? filemtime(FCPATH . 'assets/js/admin-ops-datatables.js') : '1' ?>"></script>
<script>
window.adminOpsTable('#<?= html_escape($table_id) ?>', {
    ajax: <?= json_encode($ops_ajax, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
    columns: <?= json_encode($ops_columns, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
    language: <?= json_encode($ops_dt_language, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
    order: <?= json_encode($ops_dt_order, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
    pageLength: 50
});
</script>
