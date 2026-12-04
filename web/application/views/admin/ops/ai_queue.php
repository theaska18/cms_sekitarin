<?php defined('BASEPATH') OR exit('No direct script access allowed');
$t = function ($key, $default) use ($labels) { return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $default; };
$rows = isset($ops_rows) ? $ops_rows : array();
$status = isset($ops_status) ? (string) $ops_status : '';
$page = isset($ops_page) ? (int) $ops_page : 1;
$pages = isset($ops_pages) ? (int) $ops_pages : 1;
$total = isset($ops_total) ? (int) $ops_total : 0;
$can = !empty($ops_can_update);
$statuses = array('pending', 'processing', 'done', 'failed', 'skipped');
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-7xl sm:px-6 sm:py-8 lg:px-8">
    <nav class="mb-5 text-sm text-slate-500"><a class="underline" href="/admin/ops/overview"><?= html_escape($t('operational', 'Operations')) ?></a> / <span class="font-medium text-slate-800"><?= html_escape($t('sek_ai_queue_heading', 'AI queue')) ?></span></nav>
    <header class="mb-5"><h1 class="text-3xl font-bold text-slate-950"><?= html_escape($t('sek_ai_queue_heading', 'AI queue')) ?></h1><p class="mt-1 text-sm text-slate-600"><?= html_escape($t('sek_ai_queue_intro', 'Verification and area jobs processed by the worker.')) ?> · <?= $total ?></p></header>
    <div class="mb-4 flex flex-wrap gap-2">
        <a href="?" class="rounded-full border px-3 py-1.5 text-sm <?= $status === '' ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-300 text-slate-700' ?>"><?= html_escape($t('sek_verification_filter_all', 'All')) ?></a>
        <?php foreach ($statuses as $s): ?><a href="?status=<?= $s ?>" class="rounded-full border px-3 py-1.5 text-sm <?= $status === $s ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-300 text-slate-700' ?>"><?= html_escape($s) ?></a><?php endforeach; ?>
    </div>
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500"><tr><th class="px-3 py-3">#</th><th class="px-3 py-3"><?= html_escape($t('kind', 'Kind')) ?></th><th class="px-3 py-3">Ref</th><th class="px-3 py-3"><?= html_escape($t('sek_orders_status', 'Status')) ?></th><th class="px-3 py-3"><?= html_escape($t('sek_ai_queue_attempts', 'Attempts')) ?></th><th class="px-3 py-3"><?= html_escape($t('sek_ai_queue_error', 'Last error')) ?></th><th class="px-3 py-3"><?= html_escape($t('sek_ai_queue_next', 'Next attempt')) ?></th><th></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            <?php if (!$rows): ?><tr><td colspan="8" class="px-3 py-8 text-center text-slate-500"><?= html_escape($t('sek_ai_queue_empty', 'Queue is empty.')) ?></td></tr><?php endif; ?>
            <?php foreach ($rows as $row): ?>
                <tr class="hover:bg-slate-50">
                    <td class="px-3 py-2 font-mono text-xs"><?= (int) $row['job_id'] ?></td>
                    <td class="px-3 py-2"><?= html_escape((string) $row['kind']) ?></td>
                    <td class="px-3 py-2"><?= (int) $row['ref_id'] ?></td>
                    <td class="px-3 py-2"><span class="rounded-full border border-slate-200 px-2 py-0.5 text-xs font-semibold"><?= html_escape((string) $row['status']) ?></span></td>
                    <td class="px-3 py-2 text-xs"><?= (int) $row['attempts'] ?></td>
                    <td class="px-3 py-2 text-xs text-rose-700"><?= html_escape(mb_substr((string) ($row['last_error'] ?? ''), 0, 80)) ?></td>
                    <td class="px-3 py-2 text-xs"><?= html_escape((string) ($row['available_at'] ?? '')) ?></td>
                    <td class="px-3 py-2 text-right">
                        <?php if ($can && in_array((string) $row['status'], array('failed', 'done', 'skipped'), TRUE)): ?>
                            <form method="post" action="/admin/ops/ai-queue/<?= (int) $row['job_id'] ?>/retry"><input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>"><button class="min-h-8 rounded-lg bg-slate-900 px-3 text-xs font-semibold text-white"><?= html_escape($t('sek_ai_queue_retry', 'Retry')) ?></button></form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pages > 1): ?><div class="mt-4 flex justify-end gap-3 text-sm"><?php if ($page > 1): ?><a class="underline" href="?page=<?= $page - 1 ?>&status=<?= rawurlencode($status) ?>">‹</a><?php endif; ?><span><?= $page ?>/<?= $pages ?></span><?php if ($page < $pages): ?><a class="underline" href="?page=<?= $page + 1 ?>&status=<?= rawurlencode($status) ?>">›</a><?php endif; ?></div><?php endif; ?>
</main>
