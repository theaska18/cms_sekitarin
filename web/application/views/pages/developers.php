<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<main>
    <section class="page-hero relative overflow-hidden border-b border-white/10">
        <div class="absolute -right-24 -top-24 h-80 w-80 rounded-full bg-emerald-500/20 blur-3xl" aria-hidden="true"></div>
        <div class="relative mx-auto max-w-7xl px-6 py-16 sm:py-24 lg:px-8">
            <p class="mb-4 text-sm font-semibold uppercase tracking-[.22em] text-emerald-300">Developer &amp; Integrasi</p>
            <h1 class="max-w-4xl text-4xl font-semibold tracking-tight sm:text-5xl">API ByDerr &amp; Webhook Bisnis</h1>
            <p class="mt-5 max-w-3xl text-lg leading-8 text-slate-300">Integrasikan toko, ERP, dapur, atau sistem pembayaran Anda dengan ByDerr. Terima notifikasi order, pembayaran, dan self-order secara real-time lewat webhook bertanda tangan HMAC-SHA256.</p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a class="rounded-full bg-emerald-500 px-6 py-3 font-semibold text-white transition hover:bg-emerald-400" href="#webhook">Mulai webhook</a>
                <a class="rounded-full border border-white/15 px-6 py-3 font-semibold text-white transition hover:bg-white/5" href="/assets/docs/webhooks-openapi.yaml" target="_blank" rel="noopener">OpenAPI 3.1 (YAML)</a>
                <a class="rounded-full border border-white/15 px-6 py-3 font-semibold text-white transition hover:bg-white/5" href="/assets/docs/webhooks.md" target="_blank" rel="noopener">Dokumentasi lengkap (Markdown)</a>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8" aria-label="Dasar API">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <article class="rounded-2xl border border-white/10 bg-white/5 p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-300">Base URL</p>
                <p class="mt-1.5 break-all font-mono text-sm text-slate-200">https://byderr.com/api/v1</p>
            </article>
            <article class="rounded-2xl border border-white/10 bg-white/5 p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-300">Autentikasi</p>
                <p class="mt-1.5 text-sm text-slate-300">Bearer access token + <code class="font-mono text-xs">X-Account-Id</code> untuk endpoint akun.</p>
            </article>
            <article class="rounded-2xl border border-white/10 bg-white/5 p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-300">Format</p>
                <p class="mt-1.5 text-sm text-slate-300">JSON, field <code class="font-mono text-xs">snake_case</code>, waktu ISO 8601 UTC.</p>
            </article>
            <article class="rounded-2xl border border-white/10 bg-white/5 p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-300">Versi</p>
                <p class="mt-1.5 text-sm text-slate-300">v1. Perubahan aditif (field baru) tidak memutus integrasi.</p>
            </article>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 pb-10 sm:px-6 lg:px-8" aria-label="Mulai cepat">
        <div class="grid gap-6 lg:grid-cols-2">
            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                <h2 class="text-xl font-semibold text-white">1. Autentikasi</h2>
                <p class="mt-2 text-sm leading-6 text-slate-300">Login email + password dengan identitas perangkat untuk mendapatkan access token dan refresh token. Perbarui token lewat <code class="font-mono text-xs text-emerald-300">POST /auth/refresh</code>.</p>
                <pre class="mt-3 overflow-x-auto rounded-xl bg-black/40 p-3 text-xs leading-5 text-slate-200"><code>curl -X POST https://byderr.com/api/v1/auth/login \
  -H 'Content-Type: application/json' \
  -d '{
    "email": "owner@toko.example",
    "password": "password-anda",
    "device": {
      "device_uuid": "integration-1",
      "platform": "linux"
    }
  }'</code></pre>
                <p class="mt-3 text-xs leading-5 text-slate-400">Respons berisi <code class="font-mono">access_token</code> dan <code class="font-mono">refresh_token</code>. Kirim token pada header <code class="font-mono">Authorization: Bearer &lt;access_token&gt;</code>.</p>
            </div>
            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                <h2 class="text-xl font-semibold text-white">2. Format error</h2>
                <pre class="mt-3 overflow-x-auto rounded-xl bg-black/40 p-3 text-xs leading-5 text-slate-200"><code>{
  "error": {
    "code": "validation_error",
    "message": "URL webhook tidak valid (http/https).",
    "fields": {}
  }
}</code></pre>
                <p class="mt-3 text-sm leading-6 text-slate-300">Kode umum: <code class="font-mono text-xs">validation_error</code> 422, <code class="font-mono text-xs">unauthorized</code> 401, <code class="font-mono text-xs">forbidden</code> 403, <code class="font-mono text-xs">not_found</code> 404, <code class="font-mono text-xs">rate_limited</code> 429. Pesan mengikuti header <code class="font-mono text-xs">Accept-Language</code>.</p>
            </div>
        </div>
    </section>

    <section id="webhook" class="mx-auto max-w-6xl scroll-mt-20 px-4 pb-10 sm:px-6 lg:px-8" aria-labelledby="webhook-heading">
        <div class="rounded-3xl border border-white/10 bg-white/5 p-5 sm:p-7">
            <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-300">Manajemen webhook</p>
            <h2 id="webhook-heading" class="mt-2 text-2xl font-semibold tracking-tight text-white">Kelola langganan webhook bisnis</h2>
            <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-300">Hanya pemilik/manajer akun usaha (bukan akun personal) yang dapat mengelola webhook. URL wajib <code class="font-mono text-xs">http(s)</code> publik; host <code class="font-mono text-xs">localhost</code> dan IP private/reserved ditolak.</p>
            <div class="mt-5 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead><tr class="border-b border-white/10 text-xs uppercase tracking-wider text-slate-400">
                        <th class="py-2 pr-4">Metode</th><th class="py-2 pr-4">Path</th><th class="py-2">Fungsi</th>
                    </tr></thead>
                    <tbody class="divide-y divide-white/5 text-slate-300">
                        <tr><td class="py-2 pr-4 font-mono text-xs text-emerald-300">GET</td><td class="py-2 pr-4 font-mono text-xs">/accounts/{account_id}/webhooks</td><td class="py-2">Daftar webhook + <span class="font-mono text-xs">available_events</span></td></tr>
                        <tr><td class="py-2 pr-4 font-mono text-xs text-emerald-300">POST</td><td class="py-2 pr-4 font-mono text-xs">/accounts/{account_id}/webhooks</td><td class="py-2">Buat webhook (secret <span class="font-mono text-xs">whsec_…</span> dari server)</td></tr>
                        <tr><td class="py-2 pr-4 font-mono text-xs text-emerald-300">GET</td><td class="py-2 pr-4 font-mono text-xs">/webhooks/{webhook_id}</td><td class="py-2">Detail + 50 delivery terakhir</td></tr>
                        <tr><td class="py-2 pr-4 font-mono text-xs text-emerald-300">POST</td><td class="py-2 pr-4 font-mono text-xs">/webhooks/{webhook_id}</td><td class="py-2">Aktif/nonaktif (<span class="font-mono text-xs">{"active": false}</span>)</td></tr>
                        <tr><td class="py-2 pr-4 font-mono text-xs text-rose-300">DELETE</td><td class="py-2 pr-4 font-mono text-xs">/webhooks/{webhook_id}</td><td class="py-2">Hapus webhook + riwayat delivery</td></tr>
                        <tr><td class="py-2 pr-4 font-mono text-xs text-emerald-300">POST</td><td class="py-2 pr-4 font-mono text-xs">/webhooks/{webhook_id}/test</td><td class="py-2">Antrekan event uji <span class="font-mono text-xs">test</span></td></tr>
                    </tbody>
                </table>
            </div>
            <div class="mt-5 grid gap-4 lg:grid-cols-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Contoh membuat webhook</p>
                    <pre class="mt-2 overflow-x-auto rounded-xl bg-black/40 p-3 text-xs leading-5 text-slate-200"><code>curl -X POST https://byderr.com/api/v1/accounts/123/webhooks \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' \
  -d '{
    "url": "https://integrasi.example.com/byderr/webhook",
    "events": ["order.created", "order.completed", "payment.paid"],
    "active": true
  }'</code></pre>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Respons 201</p>
                    <pre class="mt-2 overflow-x-auto rounded-xl bg-black/40 p-3 text-xs leading-5 text-slate-200"><code>{
  "webhook": {
    "webhook_id": 12,
    "account_id": 123,
    "url": "https://integrasi.example.com/byderr/webhook",
    "secret": "whsec_8f2c...",
    "events": ["order.created", "order.completed", "payment.paid"],
    "active": true,
    "created_at": "2026-12-29T10:00:00Z"
  }
}</code></pre>
                </div>
            </div>
            <p class="mt-3 text-xs leading-5 text-amber-300/90">Simpan <span class="font-mono">secret</span> hanya di server Anda. Jangan pernah menaruhnya di aplikasi klien atau repositori publik. Rotasi secret: hapus webhook lalu buat baru.</p>
        </div>
    </section>


    <section class="mx-auto max-w-6xl px-4 pb-10 sm:px-6 lg:px-8" aria-labelledby="partner-key-heading">
        <div class="rounded-3xl border border-white/10 bg-white/5 p-5 sm:p-7">
            <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-300">Partner API</p>
            <h2 id="partner-key-heading" class="mt-2 text-2xl font-semibold tracking-tight text-white">API key partner</h2>
            <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-300">API key partner untuk integrasi server ke server dengan scope minimal.</p>
            <p class="mt-3 text-sm text-slate-300">Header: <code class="font-mono text-xs text-emerald-300">X-Api-Key: sk_live_... atau Authorization: Bearer sk_live_...</code>. Scope: <code class="font-mono text-xs">read</code> / <code class="font-mono text-xs">read + write</code>.</p>
            <div class="mt-4 overflow-x-auto rounded-2xl border border-white/10">
                <table class="w-full text-left text-sm"><tbody class="divide-y divide-white/5 text-slate-300"><tr><td class="px-4 py-2 font-mono text-xs text-emerald-300">GET /partner/me</td><td class="px-4 py-2">Profil akun + scope key</td></tr><tr><td class="px-4 py-2 font-mono text-xs text-emerald-300">GET /partner/orders</td><td class="px-4 py-2">Daftar order marketplace akun</td></tr><tr><td class="px-4 py-2 font-mono text-xs text-emerald-300">GET /partner/events</td><td class="px-4 py-2">Event + jumlah terdaftar/check-in</td></tr><tr><td class="px-4 py-2 font-mono text-xs text-emerald-300">GET /partner/events/{id}/attendees</td><td class="px-4 py-2">Peserta + ringkasan check-in</td></tr><tr><td class="px-4 py-2 font-mono text-xs text-emerald-300">POST /partner/events/{id}/check-in</td><td class="px-4 py-2">Check-in tiket (scope write)</td></tr></tbody></table>
            </div>
            <div class="mt-4 flex flex-wrap gap-3">
                <a class="rounded-full border border-white/15 px-5 py-2 text-sm font-semibold text-white transition hover:bg-white/5" href="/assets/docs/partner-api.md" target="_blank" rel="noopener">Dokumentasi partner lengkap (Markdown)</a>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 pb-10 sm:px-6 lg:px-8" aria-labelledby="events-heading">
        <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-300">Katalog event</p>
        <h2 id="events-heading" class="mt-2 text-2xl font-semibold tracking-tight text-white">Event yang dikirim ke webhook</h2>
        <div class="mt-5 overflow-x-auto rounded-2xl border border-white/10 bg-white/5">
            <table class="w-full text-left text-sm">
                <thead><tr class="border-b border-white/10 text-xs uppercase tracking-wider text-slate-400">
                    <th class="px-4 py-2.5">Event</th><th class="px-4 py-2.5">Kapan</th><th class="px-4 py-2.5">Field <span class="font-mono normal-case">data</span></th>
                </tr></thead>
                <tbody class="divide-y divide-white/5 text-slate-300">
                    <tr><td class="px-4 py-2.5 font-mono text-xs text-emerald-300">order.created</td><td class="px-4 py-2.5">Order marketplace baru (termasuk kasir/POS)</td><td class="px-4 py-2.5 font-mono text-[11px] leading-5">order_id, code, status, total, currency, payment_method, payment_status, type, updated_at</td></tr>
                    <tr><td class="px-4 py-2.5 font-mono text-xs text-emerald-300">order.updated</td><td class="px-4 py-2.5">Status/pembayaran berubah, item diubah, ditolak/kedaluwarsa/dibatalkan, escrow dikonfirmasi</td><td class="px-4 py-2.5 font-mono text-[11px] leading-5">order_id, code, status, total, currency, payment_method, payment_status, type, updated_at</td></tr>
                    <tr><td class="px-4 py-2.5 font-mono text-xs text-emerald-300">order.completed</td><td class="px-4 py-2.5">Order mencapai status <span class="font-mono text-xs">completed</span></td><td class="px-4 py-2.5 font-mono text-[11px] leading-5">Sama dengan order.updated</td></tr>
                    <tr><td class="px-4 py-2.5 font-mono text-xs text-emerald-300">payment.paid</td><td class="px-4 py-2.5">Pembayaran gateway/tunai berhasil</td><td class="px-4 py-2.5 font-mono text-[11px] leading-5">kind, order_id/job_id, code, amount, channel, reference</td></tr>
                    <tr><td class="px-4 py-2.5 font-mono text-xs text-emerald-300">self_order.created</td><td class="px-4 py-2.5">Pesanan baru dari menu QR self-order</td><td class="px-4 py-2.5 font-mono text-[11px] leading-5">order_id, code, table_label, total, currency, status</td></tr>
                    <tr><td class="px-4 py-2.5 font-mono text-xs text-emerald-300">event.ticket_paid</td><td class="px-4 py-2.5">Pembayaran online tiket event berhasil</td><td class="px-4 py-2.5 font-mono text-[11px] leading-5">ticket_id, event_id, event_title, code, quantity, amount, currency, channel, reference</td></tr>
                    <tr><td class="px-4 py-2.5 font-mono text-xs text-emerald-300">test</td><td class="px-4 py-2.5">Uji manual <span class="font-mono text-xs">POST /webhooks/{id}/test</span></td><td class="px-4 py-2.5 font-mono text-[11px] leading-5">message</td></tr>
                </tbody>
            </table>
        </div>
        <div class="mt-5 grid gap-4 lg:grid-cols-2">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Envelope pengiriman</p>
                <pre class="mt-2 overflow-x-auto rounded-xl bg-black/40 p-3 text-xs leading-5 text-slate-200"><code>{
  "id": "evt_5f1c9b2a7d3e4f10",
  "event": "order.created",
  "account_id": 123,
  "data": {
    "order_id": 456,
    "code": "ORD-261229-AB12CD",
    "status": "pending",
    "total": 35000,
    "currency": "IDR",
    "payment_method": "cash",
    "payment_status": "unpaid"
  },
  "created_at": "2026-12-29T10:01:00Z"
}</code></pre>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Header pengiriman</p>
                <pre class="mt-2 overflow-x-auto rounded-xl bg-black/40 p-3 text-xs leading-5 text-slate-200"><code>Content-Type: application/json
User-Agent: ByDerr-Webhook/1.0
X-ByDerr-Event: order.created
X-ByDerr-Delivery: 345
X-ByDerr-Signature: sha256=&lt;hex hmac-sha256&gt;</code></pre>
                <p class="mt-2 text-xs leading-5 text-slate-400">Signature = <span class="font-mono">HMAC_SHA256(secret, raw_body)</span>. Balas <span class="font-mono">2xx</span> dalam 8 detik. Retry otomatis hingga 6 percobaan (jeda 60, 300, 900, 3600, 7200 detik); worker memproses antrean setiap menit. Pengiriman bersifat at-least-once — dedupe dengan <span class="font-mono">X-ByDerr-Delivery</span> atau <span class="font-mono">id</span>.</p>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 pb-10 sm:px-6 lg:px-8" aria-labelledby="verify-heading">
        <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-300">Verifikasi signature</p>
        <h2 id="verify-heading" class="mt-2 text-2xl font-semibold tracking-tight text-white">Contoh kode di server Anda</h2>
        <div class="mt-5 grid gap-4 lg:grid-cols-2">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Node.js (Express)</p>
                <pre class="mt-2 overflow-x-auto rounded-xl bg-black/40 p-3 text-xs leading-5 text-slate-200"><code>const crypto = require('crypto');
app.post('/byderr/webhook',
  express.raw({ type: 'application/json' }),
  (req, res) => {
    const expected = 'sha256=' + crypto
      .createHmac('sha256', process.env.BYDEER_SECRET)
      .update(req.body).digest('hex');
    const got = req.get('X-ByDerr-Signature') || '';
    const a = Buffer.from(expected), b = Buffer.from(got);
    if (a.length !== b.length || !crypto.timingSafeEqual(a, b)) {
      return res.status(401).send('invalid signature');
    }
    const event = JSON.parse(req.body.toString('utf8'));
    // dedupe: req.get('X-ByDerr-Delivery') || event.id
    res.status(200).json({ ok: true });
  });</code></pre>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">PHP</p>
                <pre class="mt-2 overflow-x-auto rounded-xl bg-black/40 p-3 text-xs leading-5 text-slate-200"><code>&lt;?php
$secret = getenv('BYDEER_SECRET');
$raw = file_get_contents('php://input');
$expected = 'sha256=' . hash_hmac('sha256', $raw, $secret);
$received = $_SERVER['HTTP_X_BYDEER_SIGNATURE'] ?? '';
if (!hash_equals($expected, $received)) {
    http_response_code(401);
    exit('invalid signature');
}
$event = json_decode($raw, true);
// dedupe berdasarkan HTTP_X_BYDEER_DELIVERY / $event['id']
http_response_code(200);
echo 'ok';</code></pre>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 pb-10 sm:px-6 lg:px-8" aria-labelledby="support-heading">
        <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-300">Endpoint pendukung</p>
        <h2 id="support-heading" class="mt-2 text-2xl font-semibold tracking-tight text-white">API bisnis yang sering dipakai</h2>
        <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <div class="rounded-xl border border-white/10 bg-white/5 p-3.5"><p class="font-mono text-xs text-emerald-300">POST /auth/login · /auth/refresh</p><p class="mt-1 text-xs leading-5 text-slate-400">Autentikasi &amp; perbarui access token.</p></div>
            <div class="rounded-xl border border-white/10 bg-white/5 p-3.5"><p class="font-mono text-xs text-emerald-300">GET/POST /orders</p><p class="mt-1 text-xs leading-5 text-slate-400">Daftar &amp; buat order marketplace.</p></div>
            <div class="rounded-xl border border-white/10 bg-white/5 p-3.5"><p class="font-mono text-xs text-emerald-300">POST /orders/{id}/accept…</p><p class="mt-1 text-xs leading-5 text-slate-400">accept, progress, deliver, complete, reject, cancel, payment.</p></div>
            <div class="rounded-xl border border-white/10 bg-white/5 p-3.5"><p class="font-mono text-xs text-emerald-300">POST /orders/pos</p><p class="mt-1 text-xs leading-5 text-slate-400">Catat penjualan kasir walk-in.</p></div>
            <div class="rounded-xl border border-white/10 bg-white/5 p-3.5"><p class="font-mono text-xs text-emerald-300">GET /accounts/{id}/self-orders</p><p class="mt-1 text-xs leading-5 text-slate-400">Antrean dapur KDS self-order QR.</p></div>
            <div class="rounded-xl border border-white/10 bg-white/5 p-3.5"><p class="font-mono text-xs text-emerald-300">GET/POST /accounts/{id}/events</p><p class="mt-1 text-xs leading-5 text-slate-400">Kelola event &amp; tiket komunitas lokal.</p></div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 pb-16 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-5 rounded-3xl border border-emerald-400/25 bg-emerald-500/10 p-6 sm:flex-row sm:items-center sm:justify-between sm:p-8">
            <div>
                <h2 class="text-xl font-semibold text-white">Butuh bantuan integrasi?</h2>
                <p class="mt-2 text-sm leading-6 text-slate-300">Tim ByDerr dapat membantu desain alur webhook, pemantauan delivery, atau integrasi khusus bisnis Anda.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a class="rounded-full bg-emerald-500 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-400" href="/contact">Hubungi kami</a>
                <a class="rounded-full border border-white/20 px-5 py-2.5 text-sm font-semibold transition hover:bg-white/5" href="/assets/docs/webhooks.md" target="_blank" rel="noopener">Baca dokumentasi</a>
            </div>
        </div>
    </section>
</main>
