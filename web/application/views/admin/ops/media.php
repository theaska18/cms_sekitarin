<?php defined('BASEPATH') OR exit('No direct script access allowed');
$t = function ($key, $default) use ($labels) { return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $default; };
$rows = isset($ops_rows) ? $ops_rows : array();
$status = isset($ops_status) ? (string) $ops_status : '';
$orphans = !empty($ops_orphans);
$page = isset($ops_page) ? (int) $ops_page : 1;
$pages = isset($ops_pages) ? (int) $ops_pages : 1;
$total = isset($ops_total) ? (int) $ops_total : 0;
$stats = isset($ops_stats) ? $ops_stats : array('total' => 0, 'bytes' => 0);
$can = !empty($ops_can_update);
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-7xl sm:px-6 sm:py-8 lg:px-8">
    <nav class="mb-5 text-sm text-slate-500"><a class="underline" href="/admin/ops/overview"><?= html_escape($t('operational', 'Operations')) ?></a> / <span class="font-medium text-slate-800"><?= html_escape($t('sek_media_admin_heading', 'Media')) ?></span></nav>
    <header class="mb-5"><h1 class="text-3xl font-bold text-slate-950"><?= html_escape($t('sek_media_admin_heading', 'Media')) ?></h1><p class="mt-1 text-sm text-slate-600"><?= html_escape($t('sek_media_admin_intro', 'Uploaded files and orphan cleanup.')) ?> · <?= (int) $stats['total'] ?> files · <?= number_format(((int) $stats['bytes']) / 1048576, 1) ?> MB</p></header>
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <?php foreach (array('' => $t('sek_verification_filter_all', 'All'), 'avatar' => 'avatar', 'cover' => 'cover', 'post' => 'post', 'chat' => 'chat', 'document' => 'document') as $key => $label): ?>
            <a href="?purpose=<?= rawurlencode($key) ?>" class="rounded-full border px-3 py-1.5 text-sm <?= $status === $key ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-300 text-slate-700' ?>"><?= html_escape($label) ?></a>
        <?php endforeach; ?>
        <a href="?orphan=<?= $orphans ? '0' : '1' ?>&purpose=<?= rawurlencode($status) ?>" class="rounded-full border px-3 py-1.5 text-sm <?= $orphans ? 'border-amber-500 bg-amber-50 text-amber-800' : 'border-slate-300 text-slate-700' ?>"><?= html_escape($t('sek_media_admin_orphans', 'Orphans only')) ?></a>
    </div>
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500"><tr><th class="px-3 py-3">#</th><th class="px-3 py-3"><?= html_escape($t('sek_media_admin_owner', 'Owner')) ?></th><th class="px-3 py-3"><?= html_escape($t('purpose', 'Purpose')) ?></th><th class="px-3 py-3"><?= html_escape($t('sek_media_admin_size', 'Size')) ?></th><th class="px-3 py-3"><?= html_escape($t('sek_media_admin_created', 'Created')) ?></th><th class="px-3 py-3"><?= html_escape($t('sek_orders_status', 'Status')) ?></th><th></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            <?php if (!$rows): ?><tr><td colspan="7" class="px-3 py-8 text-center text-slate-500"><?= html_escape($t('sek_media_admin_empty', 'No media rows.')) ?></td></tr><?php endif; ?>
            <?php foreach ($rows as $row): ?>
                <tr class="hover:bg-slate-50">
                    <td class="px-3 py-2 font-mono text-xs"><?= (int) $row['media_id'] ?></td>
                    <td class="px-3 py-2 text-xs"><?= html_escape((string) ($row['owner_name'] ?? '')) ?><div class="text-slate-400"><?= html_escape((string) ($row['owner_email'] ?? '')) ?></div></td>
                    <td class="px-3 py-2 text-xs"><?= html_escape((string) $row['purpose']) ?></td>
                    <td class="px-3 py-2 text-xs"><?= number_format(((int) $row['size_bytes']) / 1024, 0) ?> KB</td>
                    <td class="px-3 py-2 text-xs"><?= html_escape((string) $row['created_at']) ?></td>
                    <td class="px-3 py-2 text-xs"><?= html_escape((string) $row['status']) ?></td>
                    <td class="px-3 py-2 text-right">
                        <?php if ($can): ?>
                            <form method="post" action="/admin/ops/media/<?= (int) $row['media_id'] ?>/delete" data-web-confirm data-web-confirm-title="<?= html_escape($t('sek_media_admin_delete', 'Delete media')) ?>" data-web-confirm-message="<?= html_escape($t('sek_media_admin_delete_hint', 'The file is removed from disk. Referenced media is kept.')) ?>" data-web-confirm-accept="<?= html_escape($t('sek_media_admin_delete', 'Delete media')) ?>">
                                <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
                                <button class="min-h-8 rounded-lg bg-rose-600 px-3 text-xs font-semibold text-white"><?= html_escape($t('sek_media_admin_delete', 'Delete media')) ?></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pages > 1): ?><div class="mt-4 flex justify-end gap-3 text-sm"><?php if ($page > 1): ?><a class="underline" href="?page=<?= $page - 1 ?>&purpose=<?= rawurlencode($status) ?>&orphan=<?= $orphans ? 1 : 0 ?>">‹</a><?php endif; ?><span><?= $page ?>/<?= $pages ?></span><?php if ($page < $pages): ?><a class="underline" href="?page=<?= $page + 1 ?>&purpose=<?= rawurlencode($status) ?>&orphan=<?= $orphans ? 1 : 0 ?>">›</a><?php endif; ?></div><?php endif; ?>
</main>
