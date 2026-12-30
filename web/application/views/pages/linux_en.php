<?php
defined('BASEPATH') OR exit('No direct script access allowed');
?>
<main class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
    <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-300">Linux Desktop</p>
    <h1 class="mt-2 text-3xl font-bold tracking-tight text-white">Download ByDerr for Linux</h1>
    <p class="mt-3 text-sm leading-6 text-slate-300">The ByDerr app for Linux x64 (Ubuntu/Debian, Fedora, and other distros with GTK 3). Log in by scanning a QR from the ByDerr app on your phone, then enjoy chat, maps, business tools, orders, and calls right from your computer.</p>

    <section class="mt-8 rounded-2xl border border-emerald-400/25 bg-emerald-500/10 p-5">
        <h2 class="text-lg font-bold text-white">1. Download the package</h2>
        <p class="mt-1 text-sm text-slate-300">The package includes the app + all libraries (±29 MB).</p>
        <a href="/api/v1/app/download/linux" class="mt-4 inline-flex items-center justify-center rounded-full bg-emerald-500 px-6 py-3 text-sm font-bold text-emerald-950 transition hover:bg-emerald-400">Download ByDerr Linux (x64)</a>
    </section>

    <section class="mt-6 rounded-2xl border border-white/10 bg-white/[.03] p-5">
        <h2 class="text-lg font-bold text-white">2. Install dependencies (once)</h2>
        <p class="mt-1 text-sm text-slate-300">Ubuntu / Debian / Linux Mint:</p>
        <pre class="mt-2 overflow-x-auto rounded-xl bg-black/40 p-3 text-xs leading-5 text-slate-200">sudo apt update
sudo apt install -y libgtk-3-0 libsecret-1-0 libnotify4 libayatana-appindicator3-1 liblzma5 libpulse0</pre>
        <p class="mt-2 text-xs text-slate-400">If Ubuntu 24.04+ rejects <code>libgtk-3-0</code>, use <code>libgtk-3-0t64</code>.</p>
        <p class="mt-3 text-sm text-slate-300">Fedora / RHEL:</p>
        <pre class="mt-2 overflow-x-auto rounded-xl bg-black/40 p-3 text-xs leading-5 text-slate-200">sudo dnf install -y gtk3 libsecret libnotify libayatana-appindicator-gtk3 xz-libs pulseaudio-libs</pre>
    </section>

    <section class="mt-6 rounded-2xl border border-white/10 bg-white/[.03] p-5">
        <h2 class="text-lg font-bold text-white">3. Extract &amp; install</h2>
        <pre class="mt-2 overflow-x-auto rounded-xl bg-black/40 p-3 text-xs leading-5 text-slate-200">tar -xzf byderr-linux-x64.tar.gz
cd byderr-linux-x64
./install.sh</pre>
        <p class="mt-2 text-sm text-slate-300">The script copies the app to <code>~/.local/opt/byderr</code> and creates a <strong>ByDerr</strong> menu shortcut. To run without installing:</p>
        <pre class="mt-2 overflow-x-auto rounded-xl bg-black/40 p-3 text-xs leading-5 text-slate-200">./byderr</pre>
    </section>

    <section class="mt-6 rounded-2xl border border-white/10 bg-white/[.03] p-5">
        <h2 class="text-lg font-bold text-white">4. Run &amp; log in</h2>
        <ol class="mt-2 list-decimal space-y-1.5 pl-5 text-sm text-slate-300">
            <li>Open <strong>ByDerr</strong> from the app menu or run <code>~/.local/opt/byderr/byderr</code>.</li>
            <li>The login screen shows a <strong>QR code</strong>.</li>
            <li>Open the ByDerr app on your phone → profile menu (⋮) → <strong>Scan QR Login</strong> → point the camera at the QR on your computer.</li>
            <li>Confirm on your phone (and enter your PIN if asked), then the Linux app logs in instantly.</li>
            <li>Create a 6-digit PIN on your computer to lock the account on that device.</li>
        </ol>
    </section>

    <section class="mt-6 rounded-2xl border border-white/10 bg-white/[.03] p-5">
        <h2 class="text-lg font-bold text-white">Notes</h2>
        <ul class="mt-2 list-disc space-y-1.5 pl-5 text-sm text-slate-300">
            <li>Closing the window hides the app to the <strong>system tray</strong>; click the tray icon to reopen it, or choose <strong>Quit</strong> to fully close.</li>
            <li>Incoming calls and order notifications keep appearing while the app runs in the tray.</li>
            <li>If a library error appears, make sure the dependencies in step 2 are installed.</li>
            <li>Minimum: Linux x64 with GTK 3 and glibc 2.35+ (Ubuntu 22.04+).</li>
        </ul>
    </section>
</main>
