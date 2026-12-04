<?php defined('BASEPATH') OR exit('No direct script access allowed');
$t = function ($key, $default) use ($labels) { return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $default; };
$rows = isset($ops_rows) ? $ops_rows : array();
$status = isset($ops_status) ? (string) $ops_status : '';
$page = isset($ops_page) ? (int) $ops_page : 1;
$pages = isset($ops_pages) ? (int) $ops_pages : 1;
$total = isset($ops_total) ? (int) $ops_total : 0;
$debug = isset($ops_debug_total) ? (int) $ops_debug_total : 0;
$can = !empty($ops_can_update);
$statuses = array('ringing', 'answered', 'declined', 'missed', 'canceled', 'ended', 'active');
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-7xl sm:px-6 sm:py-8 lg:px-8">
    <nav class="mb-5 text-sm text-slate-500"><a class="underline" href="/admin/ops/overview"><?= html_escape($t('operational', 'Operations')) ?></a> / <span class="font-medium text-slate-800"><?= html_escape($t('sek_calls_heading', 'Calls')) ?></span></nav>
    <header class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <div><h1 class="text-3xl font-bold text-slate-950"><?= html_escape($t('sek_calls_heading', 'Calls')) ?></h1><p class="mt-1 text-sm text-slate-600"><?= html_escape($t('sek_calls_intro', 'Direct and group call history.')) ?> · <?= $total ?></p></div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="/admin/ops/calls/debug" class="min-h-9 rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-800"><?= html_escape($t('sek_calls_debug', 'Diagnostics')) ?> (<?= $debug ?>)</a>
            <?php if ($can): ?>
            <form method="post" action="/admin/ops/calls/debug/purge" class="flex items-center gap-2"><input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>"><input type="number" name="days" min="1" max="90" value="7" class="min-h-9 w-16 rounded-lg border border-slate-300 px-2 text-sm"><button class="min-h-9 rounded-lg bg-slate-900 px-3 text-sm font-semibold text-white"><?= html_escape($t('sek_calls_purge', 'Purge older')) ?></button></form>
            <?php endif; ?>
        </div>
    </header>
    <div class="mb-4 flex flex-wrap gap-2">
        <?php foreach ($statuses as $s): ?><a href="?status=<?= $s ?>" class="rounded-full border px-3 py-1.5 text-sm <?= $status === $s ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-300 text-slate-700' ?>"><?= html_escape($s) ?></a><?php endforeach; ?>
    </div>
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500"><tr><th class="px-3 py-3">#</th><th class="px-3 py-3"><?= html_escape($t('sek_calls_caller', 'Caller')) ?></th><th class="px-3 py-3"><?= html_escape($t('sek_calls_callee', 'Callee')) ?></th><th class="px-3 py-3"><?= html_escape($t('kind', 'Kind')) ?></th><th class="px-3 py-3"><?= html_escape($t('sek_orders_status', 'Status')) ?></th><th class="px-3 py-3"><?= html_escape($t('sek_calls_duration', 'Duration')) ?></th><th class="px-3 py-3"><?= html_escape($t('sek_calls_created', 'Created')) ?></th><th></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            <?php if (!$rows): ?><tr><td colspan="8" class="px-3 py-8 text-center text-slate-500"><?= html_escape($t('sek_calls_empty', 'No calls.')) ?></td></tr><?php endif; ?>
            <?php foreach ($rows as $row): ?>
                <tr class="hover:bg-slate-50">
                    <td class="px-3 py-2 font-mono text-xs"><?= (int) $row['call_id'] ?></td>
                    <td class="px-3 py-2 text-xs"><?= html_escape((string) ($row['caller_name'] ?? '')) ?><div class="text-slate-400"><?= html_escape((string) ($row['caller_email'] ?? '')) ?></div></td>
                    <td class="px-3 py-2 text-xs"><?= html_escape((string) ($row['callee_name'] ?? '')) ?><div class="text-slate-400"><?= html_escape((string) ($row['callee_email'] ?? '')) ?></div></td>
                    <td class="px-3 py-2 text-xs"><?= html_escape((string) $row['kind']) ?></td>
                    <td class="px-3 py-2"><span class="rounded-full border border-slate-200 px-2 py-0.5 text-xs font-semibold"><?= html_escape((string) $row['status']) ?></span></td>
                    <td class="px-3 py-2 text-xs"><?= (int) $row['duration_seconds'] ?>s</td>
                    <td class="px-3 py-2 text-xs"><?= html_escape((string) $row['created_at']) ?></td>
                    <td class="px-3 py-2 text-right"><a class="text-xs underline" href="/admin/ops/calls/debug?room=<?= rawurlencode((string) $row['room']) ?>"><?= html_escape($t('sek_calls_debug', 'Diagnostics')) ?></a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pages > 1): ?><div class="mt-4 flex justify-end gap-3 text-sm"><?php if ($page > 1): ?><a class="underline" href="?page=<?= $page - 1 ?>&status=<?= rawurlencode($status) ?>">‹</a><?php endif; ?><span><?= $page ?>/<?= $pages ?></span><?php if ($page < $pages): ?><a class="underline" href="?page=<?= $page + 1 ?>&status=<?= rawurlencode($status) ?>">›</a><?php endif; ?></div><?php endif; ?>
</main>
