<?php defined('BASEPATH') OR exit('No direct script access allowed');
$t = function ($key, $default) use ($labels) { return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $default; };
$rows = isset($ops_rows) ? $ops_rows : array();
$status = isset($ops_status) ? (string) $ops_status : '';
$page = isset($ops_page) ? (int) $ops_page : 1;
$pages = isset($ops_pages) ? (int) $ops_pages : 1;
$total = isset($ops_total) ? (int) $ops_total : 0;
$can = !empty($ops_can_update);
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-7xl sm:px-6 sm:py-8 lg:px-8">
    <nav class="mb-5 text-sm text-slate-500"><a class="underline" href="/admin/ops/overview"><?= html_escape($t('operational', 'Operations')) ?></a> / <span class="font-medium text-slate-800"><?= html_escape($t('sek_reviews_heading', 'Reviews')) ?></span></nav>
    <header class="mb-5"><h1 class="text-3xl font-bold text-slate-950"><?= html_escape($t('sek_reviews_heading', 'Reviews')) ?></h1><p class="mt-1 text-sm text-slate-600"><?= html_escape($t('sek_reviews_intro', 'Moderate ratings left after orders.')) ?> · <?= $total ?></p></header>
    <div class="mb-4 flex flex-wrap gap-2">
        <?php foreach (array('' => $t('sek_verification_filter_all', 'All'), 'visible' => $t('sek_reviews_visible', 'Visible'), 'hidden' => $t('sek_reviews_hidden', 'Hidden')) as $key => $label): ?>
            <a href="?filter=<?= rawurlencode($key) ?>" class="rounded-full border px-3 py-1.5 text-sm <?= $status === $key ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-300 text-slate-700' ?>"><?= html_escape($label) ?></a>
        <?php endforeach; ?>
    </div>
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500"><tr><th class="px-3 py-3">#</th><th class="px-3 py-3"><?= html_escape($t('sek_reviews_account', 'Business')) ?></th><th class="px-3 py-3"><?= html_escape($t('sek_reviews_author', 'Author')) ?></th><th class="px-3 py-3"><?= html_escape($t('sek_reviews_rating', 'Rating')) ?></th><th class="px-3 py-3"><?= html_escape($t('sek_reviews_body', 'Review')) ?></th><th class="px-3 py-3"><?= html_escape($t('sek_orders_status', 'Status')) ?></th><th></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            <?php if (!$rows): ?><tr><td colspan="7" class="px-3 py-8 text-center text-slate-500"><?= html_escape($t('sek_reviews_empty', 'No reviews.')) ?></td></tr><?php endif; ?>
            <?php foreach ($rows as $row): ?>
                <?php $hidden = !empty($row['hidden_at']); ?>
                <tr class="hover:bg-slate-50 <?= $hidden ? 'opacity-60' : '' ?>">
                    <td class="px-3 py-2 font-mono text-xs"><?= (int) $row['review_id'] ?></td>
                    <td class="px-3 py-2 text-xs"><?= html_escape((string) ($row['account_name'] ?? '')) ?><div class="text-slate-400">@<?= html_escape((string) ($row['account_handle'] ?? '')) ?></div></td>
                    <td class="px-3 py-2 text-xs"><?= html_escape((string) ($row['author_name'] ?? '')) ?><div class="text-slate-400"><?= html_escape((string) ($row['author_email'] ?? '')) ?></div></td>
                    <td class="px-3 py-2 text-xs">★ <?= (int) $row['rating'] ?></td>
                    <td class="px-3 py-2 text-xs"><?= html_escape(mb_substr((string) ($row['body'] ?? ''), 0, 120)) ?><?php if (!empty($row['reply_body'])): ?><div class="mt-1 text-slate-400">↳ <?= html_escape(mb_substr((string) $row['reply_body'], 0, 80)) ?></div><?php endif; ?></td>
                    <td class="px-3 py-2"><span class="rounded-full border px-2 py-0.5 text-xs font-semibold <?= $hidden ? 'border-rose-200 bg-rose-50 text-rose-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700' ?>"><?= html_escape($hidden ? $t('sek_reviews_hidden', 'Hidden') : $t('sek_reviews_visible', 'Visible')) ?></span></td>
                    <td class="px-3 py-2 text-right">
                        <?php if ($can): ?>
                            <form method="post" action="/admin/ops/reviews/<?= (int) $row['review_id'] ?>/toggle"><input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>"><button class="min-h-8 rounded-lg <?= $hidden ? 'bg-emerald-600' : 'bg-rose-600' ?> px-3 text-xs font-semibold text-white"><?= html_escape($hidden ? $t('sek_reviews_restore', 'Restore') : $t('sek_reviews_hide', 'Hide')) ?></button></form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pages > 1): ?><div class="mt-4 flex justify-end gap-3 text-sm"><?php if ($page > 1): ?><a class="underline" href="?page=<?= $page - 1 ?>&filter=<?= rawurlencode($status) ?>">‹</a><?php endif; ?><span><?= $page ?>/<?= $pages ?></span><?php if ($page < $pages): ?><a class="underline" href="?page=<?= $page + 1 ?>&filter=<?= rawurlencode($status) ?>">›</a><?php endif; ?></div><?php endif; ?>
</main>
