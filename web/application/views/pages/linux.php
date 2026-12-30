<?php
defined('BASEPATH') OR exit('No direct script access allowed');
?>
<main class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
    <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-300">Desktop Linux</p>
    <h1 class="mt-2 text-3xl font-bold tracking-tight text-white">Unduh ByDerr untuk Linux</h1>
    <p class="mt-3 text-sm leading-6 text-slate-300">Aplikasi ByDerr untuk Linux x64 (Ubuntu/Debian, Fedora, dan distro lain dengan GTK 3). Login menggunakan QR dari aplikasi ByDerr di HP, lalu nikmati chat, peta, bisnis, order, dan panggilan langsung dari komputer.</p>

    <section class="mt-8 rounded-2xl border border-emerald-400/25 bg-emerald-500/10 p-5">
        <h2 class="text-lg font-bold text-white">1. Unduh paket</h2>
        <p class="mt-1 text-sm text-slate-300">Paket berisi aplikasi + seluruh library (±29 MB).</p>
        <a href="/api/v1/app/download/linux" class="mt-4 inline-flex items-center justify-center rounded-full bg-emerald-500 px-6 py-3 text-sm font-bold text-emerald-950 transition hover:bg-emerald-400">Unduh ByDerr Linux (x64)</a>
    </section>

    <section class="mt-6 rounded-2xl border border-white/10 bg-white/[.03] p-5">
        <h2 class="text-lg font-bold text-white">2. Pasang dependensi (sekali saja)</h2>
        <p class="mt-1 text-sm text-slate-300">Ubuntu / Debian / Linux Mint:</p>
        <pre class="mt-2 overflow-x-auto rounded-xl bg-black/40 p-3 text-xs leading-5 text-slate-200">sudo apt update
sudo apt install -y libgtk-3-0 libsecret-1-0 libnotify4 libayatana-appindicator3-1 liblzma5 libpulse0</pre>
        <p class="mt-2 text-xs text-slate-400">Jika Ubuntu 24.04+ menolak <code>libgtk-3-0</code>, gunakan <code>libgtk-3-0t64</code>.</p>
        <p class="mt-3 text-sm text-slate-300">Fedora / RHEL:</p>
        <pre class="mt-2 overflow-x-auto rounded-xl bg-black/40 p-3 text-xs leading-5 text-slate-200">sudo dnf install -y gtk3 libsecret libnotify libayatana-appindicator-gtk3 xz-libs pulseaudio-libs</pre>
    </section>

    <section class="mt-6 rounded-2xl border border-white/10 bg-white/[.03] p-5">
        <h2 class="text-lg font-bold text-white">3. Ekstrak &amp; pasang</h2>
        <pre class="mt-2 overflow-x-auto rounded-xl bg-black/40 p-3 text-xs leading-5 text-slate-200">tar -xzf byderr-linux-x64.tar.gz
cd byderr-linux-x64
./install.sh</pre>
        <p class="mt-2 text-sm text-slate-300">Script akan menyalin aplikasi ke <code>~/.local/opt/byderr</code> dan membuat shortcut menu <strong>ByDerr</strong>. Untuk menjalankan tanpa install:</p>
        <pre class="mt-2 overflow-x-auto rounded-xl bg-black/40 p-3 text-xs leading-5 text-slate-200">./byderr</pre>
    </section>

    <section class="mt-6 rounded-2xl border border-white/10 bg-white/[.03] p-5">
        <h2 class="text-lg font-bold text-white">4. Jalankan &amp; login</h2>
        <ol class="mt-2 list-decimal space-y-1.5 pl-5 text-sm text-slate-300">
            <li>Buka <strong>ByDerr</strong> dari menu aplikasi atau jalankan <code>~/.local/opt/byderr/byderr</code>.</li>
            <li>Di layar login akan muncul <strong>QR code</strong>.</li>
            <li>Buka aplikasi ByDerr di HP → menu profil (⋮) → <strong>Pindai QR Login</strong> → arahkan kamera ke QR di komputer.</li>
            <li>Konfirmasi di HP (dan masukkan PIN bila diminta), lalu aplikasi di Linux langsung masuk.</li>
            <li>Buat PIN 6 kotak di komputer untuk mengunci akun di perangkat tersebut.</li>
        </ol>
    </section>

    <section class="mt-6 rounded-2xl border border-white/10 bg-white/[.03] p-5">
        <h2 class="text-lg font-bold text-white">Catatan</h2>
        <ul class="mt-2 list-disc space-y-1.5 pl-5 text-sm text-slate-300">
            <li>Menutup jendela akan menyembunyikan aplikasi ke <strong>system tray</strong>; klik ikon tray untuk membuka lagi, atau pilih <strong>Keluar</strong> untuk benar-benar menutup.</li>
            <li>Panggilan masuk dan notifikasi order tetap muncul selama aplikasi berjalan di tray.</li>
            <li>Jika muncul error library, pastikan dependensi di langkah 2 sudah terpasang.</li>
            <li>Versi minimum: Linux x64 dengan GTK 3 dan glibc 2.35+ (Ubuntu 22.04+).</li>
        </ul>
    </section>
</main>
