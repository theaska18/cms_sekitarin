<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<main class="mx-auto flex min-h-[70vh] max-w-xl items-center px-5 py-14 sm:px-8">
    <div class="w-full rounded-3xl border border-white/10 bg-white/5 p-8 text-center shadow-2xl sm:p-10">
        <?php if ($verify_state === 'verified'): ?>
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-500/15 text-emerald-400">
                <svg class="h-9 w-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 6 9 17l-5-5"/>
                </svg>
            </div>
            <h1 class="mt-6 text-2xl font-bold tracking-tight text-white sm:text-3xl">Email terverifikasi</h1>
            <p class="mt-3 text-sm leading-relaxed text-slate-300">
                Email Anda sudah terverifikasi. Buka kembali aplikasi <strong class="text-white">Byderr</strong> — akun akan aktif otomatis.
            </p>
            <p class="mt-6 text-xs text-slate-500">Tautan ini hanya bisa dipakai sekali.</p>
        <?php else: ?>
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-amber-500/15 text-amber-400">
                <svg class="h-9 w-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.9 2.4 17a1.8 1.8 0 0 0 1.6 2.7h16a1.8 1.8 0 0 0 1.6-2.7L13.7 3.9a1.8 1.8 0 0 0-3.4 0Z"/>
                </svg>
            </div>
            <h1 class="mt-6 text-2xl font-bold tracking-tight text-white sm:text-3xl">Tautan tidak valid</h1>
            <p class="mt-3 text-sm leading-relaxed text-slate-300">
                Tautan verifikasi sudah kedaluwarsa atau sudah pernah dipakai.
            </p>
            <p class="mt-4 text-sm leading-relaxed text-slate-300">
                Buka aplikasi <strong class="text-white">Byderr</strong>, lalu tekan <strong class="text-white">Kirim ulang email</strong> untuk mendapatkan tautan baru.
            </p>
        <?php endif; ?>
        <a href="/" class="mt-8 inline-flex items-center justify-center rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-500">
            Kembali ke byderr.com
        </a>
    </div>
</main>
