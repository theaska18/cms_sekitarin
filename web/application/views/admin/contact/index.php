<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$t = function ($key, $default) use ($labels) {
    return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $default;
};
$rows = isset($contact_rows) ? $contact_rows : array();
$filter = isset($contact_filter) ? (string) $contact_filter : 'all';
$search = isset($contact_search) ? (string) $contact_search : '';
$total = isset($contact_total) ? (int) $contact_total : 0;
$page = isset($contact_page) ? (int) $contact_page : 1;
$pages = isset($contact_pages) ? (int) $contact_pages : 1;
$can_update = !empty($contact_can_update);
$flash = isset($contact_status) ? (string) $contact_status : '';
$badges = array(
    'new' => 'bg-blue-50 text-blue-700 ring-blue-200',
    'read' => 'bg-amber-50 text-amber-700 ring-amber-200',
    'replied' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
);
$status_labels = array(
    'new' => $t('sek_contact_messages_status_new', 'Baru'),
    'read' => $t('sek_contact_messages_status_read', 'Dibaca'),
    'replied' => $t('sek_contact_messages_status_replied', 'Dibalas'),
);
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-7xl sm:px-6 sm:py-8 lg:px-8">
    <nav aria-label="Breadcrumb" class="mb-5 text-sm text-slate-500"><ol class="flex flex-wrap items-center gap-2"><li><?= html_escape($t('application', 'Application')) ?></li><li aria-hidden="true">/</li><li aria-current="page" class="font-medium text-slate-800"><?= html_escape($t('sek_contact_messages_heading', 'Pesan kontak')) ?></li></ol></nav>
    <header class="mb-6 max-w-3xl">
        <h1 class="text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl"><?= html_escape($t('sek_contact_messages_heading', 'Pesan kontak')) ?></h1>
        <p class="mt-2 text-base leading-7 text-slate-600"><?= html_escape($t('sek_contact_messages_intro', 'Pesan yang dikirim pengunjung lewat formulir kontak di halaman publik. Tandai sudah dibaca atau dibalas agar mudah ditindaklanjuti.')) ?></p>
    </header>

    <?php if ($flash === 'updated'): ?>
        <div role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900"><?= html_escape($t('sek_contact_messages_updated', 'Status pesan diperbarui.')) ?></div>
    <?php elseif ($flash === 'deleted'): ?>
        <div role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900"><?= html_escape($t('sek_contact_messages_deleted', 'Pesan dihapus.')) ?></div>
    <?php endif; ?>

    <form method="get" action="<?= html_escape($current_path) ?>" class="mb-5 flex flex-wrap items-end gap-3">
        <div class="flex flex-wrap gap-2">
            <?php foreach (array('all', 'new', 'read', 'replied') as $key): ?>
                <?php $label = $key === 'all' ? $t('sek_verification_filter_all', 'Semua') : $status_labels[$key]; ?>
                <a href="<?= html_escape($current_path . '?filter=' . $key . ($search !== '' ? '&search=' . rawurlencode($search) : '')) ?>" class="rounded-full border px-3 py-1.5 text-sm font-medium <?= $filter === $key ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-300 text-slate-700 hover:bg-slate-50' ?>"><?= html_escape($label) ?></a>
            <?php endforeach; ?>
        </div>
        <div class="ml-auto flex items-end gap-2">
            <label class="text-sm text-slate-700"><span class="sr-only"><?= html_escape($t('sek_verification_search', 'Cari')) ?></span>
                <input type="search" name="search" value="<?= html_escape($search) ?>" placeholder="<?= html_escape($t('sek_contact_messages_search', 'Cari nama, email, atau subjek')) ?>" class="min-h-10 w-64 rounded-lg border border-slate-300 px-3 text-sm">
            </label>
            <input type="hidden" name="filter" value="<?= html_escape($filter) ?>">
            <button type="submit" class="min-h-10 rounded-lg bg-slate-900 px-4 text-sm font-semibold text-white hover:bg-slate-800"><?= html_escape($t('search', 'Cari')) ?></button>
        </div>
    </form>

    <p class="mb-3 text-xs text-slate-500"><?= (int) $total ?> <?= html_escape($t('sek_contact_messages_count', 'pesan')) ?></p>

    <div class="space-y-4">
        <?php if (!$rows): ?>
            <div class="rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500"><?= html_escape($t('sek_contact_messages_empty', 'Belum ada pesan untuk filter ini.')) ?></div>
        <?php endif; ?>
        <?php foreach ($rows as $row): ?>
            <?php $status = isset($status_labels[$row['status']]) ? (string) $row['status'] : 'new'; ?>
            <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-semibold text-slate-950"><?= html_escape((string) $row['subject']) ?></h2>
                            <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 <?= $badges[$status] ?>"><?= html_escape($status_labels[$status]) ?></span>
                        </div>
                        <p class="mt-1 text-sm text-slate-600">
                            <?= html_escape((string) $row['name']) ?> ·
                            <a class="font-medium text-blue-700 hover:underline" href="mailto:<?= html_escape((string) $row['email']) ?>?subject=<?= rawurlencode('Re: ' . (string) $row['subject']) ?>"><?= html_escape((string) $row['email']) ?></a>
                            <span class="text-slate-400">· <?= html_escape((string) $row['created_at']) ?> UTC</span>
                        </p>
                    </div>
                    <?php if ($can_update): ?>
                        <div class="flex flex-wrap items-center gap-2">
                            <?php foreach (array('read', 'replied', 'new') as $next): ?>
                                <?php if ($next === $status) continue; ?>
                                <form method="post" action="<?= html_escape($current_path . '/' . (int) $row['message_id'] . '/status') ?>">
                                    <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
                                    <input type="hidden" name="status" value="<?= html_escape($next) ?>">
                                    <button type="submit" class="min-h-9 rounded-lg border border-slate-300 px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50"><?= html_escape($status_labels[$next]) ?></button>
                                </form>
                            <?php endforeach; ?>
                            <form method="post" action="<?= html_escape($current_path . '/' . (int) $row['message_id'] . '/delete') ?>" onsubmit="return confirm('<?= html_escape($t('sek_contact_messages_confirm_delete', 'Hapus pesan ini? Tindakan ini tidak bisa dibatalkan.')) ?>');">
                                <input type="hidden" name="<?= html_escape($csrf_token_name) ?>" value="<?= html_escape($csrf_hash) ?>">
                                <button type="submit" class="min-h-9 rounded-lg border border-rose-300 px-3 text-xs font-semibold text-rose-700 hover:bg-rose-50"><?= html_escape($t('delete', 'Hapus')) ?></button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
                <p class="mt-4 whitespace-pre-line break-words text-sm leading-6 text-slate-700"><?= html_escape((string) $row['message']) ?></p>
                <?php if (!empty($row['ip_address']) || !empty($row['user_agent'])): ?>
                    <p class="mt-3 border-t border-slate-100 pt-3 text-[11px] text-slate-400">
                        <?= html_escape((string) ($row['ip_address'] ?? '')) ?>
                        <?= !empty($row['user_agent']) ? ' · ' . html_escape(mb_substr((string) $row['user_agent'], 0, 120)) : '' ?>
                    </p>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>

    <?php if ($pages > 1): ?>
        <nav class="mt-6 flex items-center justify-between text-sm" aria-label="Pagination">
            <span class="text-slate-500"><?= html_escape($t('sek_contact_messages_page', 'Halaman')) ?> <?= (int) $page ?> / <?= (int) $pages ?></span>
            <div class="flex gap-2">
                <?php if ($page > 1): ?>
                    <a class="rounded-lg border border-slate-300 px-3 py-2 font-medium text-slate-700 hover:bg-slate-50" href="<?= html_escape($current_path . '?filter=' . $filter . '&search=' . rawurlencode($search) . '&page=' . ($page - 1)) ?>">←</a>
                <?php endif; ?>
                <?php if ($page < $pages): ?>
                    <a class="rounded-lg border border-slate-300 px-3 py-2 font-medium text-slate-700 hover:bg-slate-50" href="<?= html_escape($current_path . '?filter=' . $filter . '&search=' . rawurlencode($search) . '&page=' . ($page + 1)) ?>">→</a>
                <?php endif; ?>
            </div>
        </nav>
    <?php endif; ?>
</main>
