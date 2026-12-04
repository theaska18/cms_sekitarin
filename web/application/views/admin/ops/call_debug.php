<?php defined('BASEPATH') OR exit('No direct script access allowed');
$t = function ($key, $default) use ($labels) { return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $default; };
$rows = isset($ops_rows) ? $ops_rows : array();
$room = isset($ops_room) ? (string) $ops_room : '';
?>
<main class="-mx-4 w-[calc(100%+2rem)] px-4 py-6 sm:mx-auto sm:w-full sm:max-w-7xl sm:px-6 sm:py-8 lg:px-8">
    <nav class="mb-5 text-sm text-slate-500"><a class="underline" href="/admin/ops/calls"><?= html_escape($t('sek_calls_heading', 'Calls')) ?></a> / <span class="font-medium text-slate-800"><?= html_escape($t('sek_calls_debug', 'Diagnostics')) ?></span></nav>
    <header class="mb-8"><h1 class="text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl"><?= html_escape($t('sek_calls_debug', 'Diagnostics')) ?></h1><?php if ($room !== ''): ?><p class="text-sm text-slate-600">room: <span class="font-mono"><?= html_escape($room) ?></span> · <a class="underline" href="/admin/ops/calls/debug"><?= html_escape($t('sek_calls_debug_all', 'All rooms')) ?></a></p><?php endif; ?></header>
    <?php if (!$rows): ?><p class="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500"><?= html_escape($t('sek_calls_debug_empty', 'No diagnostics for this room.')) ?></p><?php else: ?>
        <div class="space-y-3">
        <?php foreach ($rows as $row): ?>
            <details class="rounded-xl border border-slate-200 bg-white p-4">
                <summary class="cursor-pointer text-sm font-semibold text-slate-900"><?= html_escape((string) $row['stage']) ?> <span class="ml-2 font-normal text-slate-500"><?= html_escape((string) $row['created_at']) ?> · user #<?= (int) $row['user_id'] ?></span></summary>
                <pre class="mt-3 max-h-96 overflow-auto rounded-lg bg-slate-950 p-3 text-xs text-slate-100"><?= html_escape((string) $row['payload']) ?></pre>
            </details>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
