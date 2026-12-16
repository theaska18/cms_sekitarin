<?php defined('BASEPATH') OR exit('No direct script access allowed');
$lang = isset($lang) && $lang === 'id' ? 'id' : 'en';
$t = $lang === 'id' ? array(
    'live_now' => 'Sedang LIVE',
    'ended' => 'Live telah berakhir',
    'upcoming' => 'Live akan segera dimulai',
    'watch' => 'Tonton di aplikasi ByDerr',
    'download' => 'Unduh aplikasi',
    'open' => 'Buka ByDerr',
    'missing_title' => 'Live tidak ditemukan',
    'missing_body' => 'Tautan live ini tidak tersedia atau sudah dihapus.',
    'back' => 'Kembali ke byderr.com',
) : array(
    'live_now' => 'LIVE now',
    'ended' => 'This live has ended',
    'upcoming' => 'This live is starting soon',
    'watch' => 'Watch in the ByDerr app',
    'download' => 'Download app',
    'open' => 'Open ByDerr',
    'missing_title' => 'Live not found',
    'missing_body' => 'This live link is unavailable or was removed.',
    'back' => 'Back to byderr.com',
);
?>
<main class="mx-auto flex min-h-[70vh] max-w-xl items-center px-5 py-14 sm:px-8">
    <div class="w-full rounded-3xl border border-white/10 bg-white/5 p-8 text-center shadow-2xl sm:p-10">
        <?php if (!empty($live)): ?>
            <?php
            $status = $live['status'];
            $status_label = $status === 'live' ? $t['live_now'] : ($status === 'scheduled' ? $t['upcoming'] : $t['ended']);
            $status_class = $status === 'live' ? 'bg-emerald-500/15 text-emerald-400' : ($status === 'scheduled' ? 'bg-amber-500/15 text-amber-400' : 'bg-white/10 text-slate-300');
            $initial = mb_strtoupper(mb_substr($live['host_name'] !== '' ? $live['host_name'] : 'B', 0, 1));
            ?>
            <div class="mx-auto flex h-16 w-16 items-center justify-center overflow-hidden rounded-full bg-emerald-500/15 text-emerald-400">
                <?php if (!empty($live['host_avatar_media_id'])): ?>
                    <img src="/api/v1/media/<?php echo (int) $live['host_avatar_media_id']; ?>" alt="" class="h-16 w-16 object-cover">
                <?php else: ?>
                    <span class="text-2xl font-bold"><?php echo html_escape($initial); ?></span>
                <?php endif; ?>
            </div>
            <span class="mt-4 inline-flex items-center rounded-lg px-2.5 py-1 text-xs font-bold <?php echo $status_class; ?>"><?php echo html_escape($status_label); ?></span>
            <h1 class="mt-4 text-2xl font-bold tracking-tight text-white sm:text-3xl"><?php echo html_escape($live['title'] !== '' ? $live['title'] : 'Live'); ?></h1>
            <p class="mt-2 text-sm text-slate-300">
                <?php echo html_escape($live['host_name']); ?><?php if ($live['host_handle'] !== ''): ?> · @<?php echo html_escape($live['host_handle']); ?><?php endif; ?>
            </p>
            <?php if ($live['description'] !== ''): ?>
                <p class="mt-4 text-sm leading-relaxed text-slate-300"><?php echo nl2br(html_escape($live['description'])); ?></p>
            <?php endif; ?>
            <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                <a href="/api/v1/app/download" class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-500"><?php echo $t['download']; ?></a>
                <a href="/" class="inline-flex items-center justify-center rounded-xl border border-white/15 px-5 py-3 text-sm font-semibold text-white hover:bg-white/10"><?php echo $t['open']; ?></a>
            </div>
        <?php else: ?>
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-amber-500/15 text-amber-400">
                <svg class="h-9 w-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.9 2.4 17a1.8 1.8 0 0 0 1.6 2.7h16a1.8 1.8 0 0 0 1.6-2.7L13.7 3.9a1.8 1.8 0 0 0-3.4 0Z"/>
                </svg>
            </div>
            <h1 class="mt-6 text-2xl font-bold tracking-tight text-white sm:text-3xl"><?php echo html_escape($t['missing_title']); ?></h1>
            <p class="mt-3 text-sm leading-relaxed text-slate-300"><?php echo html_escape($t['missing_body']); ?></p>
            <a href="/" class="mt-8 inline-flex items-center justify-center rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-500"><?php echo html_escape($t['back']); ?></a>
        <?php endif; ?>
    </div>
</main>
