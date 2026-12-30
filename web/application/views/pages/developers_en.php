<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<main>
    <section class="page-hero relative overflow-hidden border-b border-white/10">
        <div class="absolute -right-24 -top-24 h-80 w-80 rounded-full bg-emerald-500/20 blur-3xl" aria-hidden="true"></div>
        <div class="relative mx-auto max-w-7xl px-6 py-16 sm:py-24 lg:px-8">
            <p class="mb-4 text-sm font-semibold uppercase tracking-[.22em] text-emerald-300">Developer &amp; Integrations</p>
            <h1 class="max-w-4xl text-4xl font-semibold tracking-tight sm:text-5xl">ByDerr Business API &amp; Webhooks</h1>
            <p class="mt-5 max-w-3xl text-lg leading-8 text-slate-300">Connect your store, ERP, kitchen, or payment system with ByDerr. Receive real-time order, payment, and self-order events through HMAC-SHA256 signed webhooks.</p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a class="rounded-full bg-emerald-500 px-6 py-3 font-semibold text-white transition hover:bg-emerald-400" href="#webhook">Get started</a>
                <a class="rounded-full border border-white/15 px-6 py-3 font-semibold text-white transition hover:bg-white/5" href="/assets/docs/webhooks-openapi.yaml" target="_blank" rel="noopener">OpenAPI 3.1 (YAML)</a>
                <a class="rounded-full border border-white/15 px-6 py-3 font-semibold text-white transition hover:bg-white/5" href="/assets/docs/webhooks.md" target="_blank" rel="noopener">Full docs (Markdown)</a>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8" aria-label="API basics">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <article class="rounded-2xl border border-white/10 bg-white/5 p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-300">Base URL</p>
                <p class="mt-1.5 break-all font-mono text-sm text-slate-200">https://byderr.com/api/v1</p>
            </article>
            <article class="rounded-2xl border border-white/10 bg-white/5 p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-300">Auth</p>
                <p class="mt-1.5 text-sm text-slate-300">Bearer access token + <code class="font-mono text-xs">X-Account-Id</code> for account-scoped endpoints.</p>
            </article>
            <article class="rounded-2xl border border-white/10 bg-white/5 p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-300">Format</p>
                <p class="mt-1.5 text-sm text-slate-300">JSON, <code class="font-mono text-xs">snake_case</code> fields, ISO 8601 UTC timestamps.</p>
            </article>
            <article class="rounded-2xl border border-white/10 bg-white/5 p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-300">Versioning</p>
                <p class="mt-1.5 text-sm text-slate-300">v1. Additive changes (new fields) are backward compatible.</p>
            </article>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 pb-10 sm:px-6 lg:px-8" aria-label="Quick start">
        <div class="grid gap-6 lg:grid-cols-2">
            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                <h2 class="text-xl font-semibold text-white">1. Authentication</h2>
                <p class="mt-2 text-sm leading-6 text-slate-300">Log in with email + password and device identity to receive an access token and refresh token. Renew via <code class="font-mono text-xs text-emerald-300">POST /auth/refresh</code>.</p>
                <pre class="mt-3 overflow-x-auto rounded-xl bg-black/40 p-3 text-xs leading-5 text-slate-200"><code>curl -X POST https://byderr.com/api/v1/auth/login \
  -H 'Content-Type: application/json' \
  -d '{
    "email": "owner@shop.example",
    "password": "your-password",
    "device": {
      "device_uuid": "integration-1",
      "platform": "linux"
    }
  }'</code></pre>
                <p class="mt-3 text-xs leading-5 text-slate-400">The response contains <code class="font-mono">access_token</code> and <code class="font-mono">refresh_token</code>. Send <code class="font-mono">Authorization: Bearer &lt;access_token&gt;</code> on every request.</p>
            </div>
            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                <h2 class="text-xl font-semibold text-white">2. Error format</h2>
                <pre class="mt-3 overflow-x-auto rounded-xl bg-black/40 p-3 text-xs leading-5 text-slate-200"><code>{
  "error": {
    "code": "validation_error",
    "message": "URL webhook tidak valid (http/https).",
    "fields": {}
  }
}</code></pre>
                <p class="mt-3 text-sm leading-6 text-slate-300">Common codes: <code class="font-mono text-xs">validation_error</code> 422, <code class="font-mono text-xs">unauthorized</code> 401, <code class="font-mono text-xs">forbidden</code> 403, <code class="font-mono text-xs">not_found</code> 404, <code class="font-mono text-xs">rate_limited</code> 429. Messages follow the <code class="font-mono text-xs">Accept-Language</code> header.</p>
            </div>
        </div>
    </section>

    <section id="webhook" class="mx-auto max-w-6xl scroll-mt-20 px-4 pb-10 sm:px-6 lg:px-8" aria-labelledby="webhook-heading">
        <div class="rounded-3xl border border-white/10 bg-white/5 p-5 sm:p-7">
            <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-300">Webhook management</p>
            <h2 id="webhook-heading" class="mt-2 text-2xl font-semibold tracking-tight text-white">Manage business webhook subscriptions</h2>
            <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-300">Only business account owners/managers (not personal accounts) can manage webhooks. URLs must be public <code class="font-mono text-xs">http(s)</code>; <code class="font-mono text-xs">localhost</code> and private/reserved IP hosts are rejected.</p>
            <div class="mt-5 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead><tr class="border-b border-white/10 text-xs uppercase tracking-wider text-slate-400">
                        <th class="py-2 pr-4">Method</th><th class="py-2 pr-4">Path</th><th class="py-2">Purpose</th>
                    </tr></thead>
                    <tbody class="divide-y divide-white/5 text-slate-300">
                        <tr><td class="py-2 pr-4 font-mono text-xs text-emerald-300">GET</td><td class="py-2 pr-4 font-mono text-xs">/accounts/{account_id}/webhooks</td><td class="py-2">List webhooks + <span class="font-mono text-xs">available_events</span></td></tr>
                        <tr><td class="py-2 pr-4 font-mono text-xs text-emerald-300">POST</td><td class="py-2 pr-4 font-mono text-xs">/accounts/{account_id}/webhooks</td><td class="py-2">Create webhook (server generates <span class="font-mono text-xs">whsec_…</span> secret)</td></tr>
                        <tr><td class="py-2 pr-4 font-mono text-xs text-emerald-300">GET</td><td class="py-2 pr-4 font-mono text-xs">/webhooks/{webhook_id}</td><td class="py-2">Detail + last 50 deliveries</td></tr>
                        <tr><td class="py-2 pr-4 font-mono text-xs text-emerald-300">POST</td><td class="py-2 pr-4 font-mono text-xs">/webhooks/{webhook_id}</td><td class="py-2">Enable/disable (<span class="font-mono text-xs">{"active": false}</span>)</td></tr>
                        <tr><td class="py-2 pr-4 font-mono text-xs text-rose-300">DELETE</td><td class="py-2 pr-4 font-mono text-xs">/webhooks/{webhook_id}</td><td class="py-2">Delete webhook + delivery history</td></tr>
                        <tr><td class="py-2 pr-4 font-mono text-xs text-emerald-300">POST</td><td class="py-2 pr-4 font-mono text-xs">/webhooks/{webhook_id}/test</td><td class="py-2">Queue a <span class="font-mono text-xs">test</span> event</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="mt-5 grid gap-4 lg:grid-cols-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Create a webhook</p>
                    <pre class="mt-2 overflow-x-auto rounded-xl bg-black/40 p-3 text-xs leading-5 text-slate-200"><code>curl -X POST https://byderr.com/api/v1/accounts/123/webhooks \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' \
  -d '{
    "url": "https://integration.example.com/byderr/webhook",
    "events": ["order.created", "order.completed", "payment.paid"],
    "active": true
  }'</code></pre>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">201 response</p>
                    <pre class="mt-2 overflow-x-auto rounded-xl bg-black/40 p-3 text-xs leading-5 text-slate-200"><code>{
  "webhook": {
    "webhook_id": 12,
    "account_id": 123,
    "url": "https://integration.example.com/byderr/webhook",
    "secret": "whsec_8f2c...",
    "events": ["order.created", "order.completed", "payment.paid"],
    "active": true,
    "created_at": "2026-12-29T10:00:00Z"
  }
}</code></pre>
                </div>
            </div>
            <p class="mt-3 text-xs leading-5 text-amber-300/90">Keep the <span class="font-mono">secret</span> on your server only. Never ship it in client apps or public repositories. Rotate by deleting the webhook and creating a new one.</p>
        </div>
    </section>


    <section class="mx-auto max-w-6xl px-4 pb-10 sm:px-6 lg:px-8" aria-labelledby="partner-key-heading">
        <div class="rounded-3xl border border-white/10 bg-white/5 p-5 sm:p-7">
            <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-300">Partner API</p>
            <h2 id="partner-key-heading" class="mt-2 text-2xl font-semibold tracking-tight text-white">Partner API key</h2>
            <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-300">Partner API keys for server-to-server integrations with minimal scopes.</p>
            <p class="mt-3 text-sm text-slate-300">Header: <code class="font-mono text-xs text-emerald-300">X-Api-Key: sk_live_... or Authorization: Bearer sk_live_...</code>. Scope: <code class="font-mono text-xs">read</code> / <code class="font-mono text-xs">read + write</code>.</p>
            <div class="mt-4 overflow-x-auto rounded-2xl border border-white/10">
                <table class="w-full text-left text-sm"><tbody class="divide-y divide-white/5 text-slate-300"><tr><td class="px-4 py-2 font-mono text-xs text-emerald-300">GET /partner/me</td><td class="px-4 py-2">Account profile + key scopes</td></tr><tr><td class="px-4 py-2 font-mono text-xs text-emerald-300">GET /partner/orders</td><td class="px-4 py-2">Account marketplace orders</td></tr><tr><td class="px-4 py-2 font-mono text-xs text-emerald-300">GET /partner/events</td><td class="px-4 py-2">Events + registered/checked-in counts</td></tr><tr><td class="px-4 py-2 font-mono text-xs text-emerald-300">GET /partner/events/{id}/attendees</td><td class="px-4 py-2">Attendees + check-in summary</td></tr><tr><td class="px-4 py-2 font-mono text-xs text-emerald-300">POST /partner/events/{id}/check-in</td><td class="px-4 py-2">Check in a ticket (write scope)</td></tr></tbody></table>
            </div>
            <div class="mt-4 flex flex-wrap gap-3">
                <a class="rounded-full border border-white/15 px-5 py-2 text-sm font-semibold text-white transition hover:bg-white/5" href="/assets/docs/partner-api.md" target="_blank" rel="noopener">Full partner docs (Markdown)</a>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 pb-10 sm:px-6 lg:px-8" aria-labelledby="events-heading">
        <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-300">Event catalog</p>
        <h2 id="events-heading" class="mt-2 text-2xl font-semibold tracking-tight text-white">Events delivered to your webhook</h2>
        <div class="mt-5 overflow-x-auto rounded-2xl border border-white/10 bg-white/5">
            <table class="w-full text-left text-sm">
                <thead><tr class="border-b border-white/10 text-xs uppercase tracking-wider text-slate-400">
                    <th class="px-4 py-2.5">Event</th><th class="px-4 py-2.5">When</th><th class="px-4 py-2.5"><span class="font-mono normal-case">data</span> fields</th>
                </tr></thead>
                <tbody class="divide-y divide-white/5 text-slate-300">
                    <tr><td class="px-4 py-2.5 font-mono text-xs text-emerald-300">order.created</td><td class="px-4 py-2.5">New marketplace order (including POS)</td><td class="px-4 py-2.5 font-mono text-[11px] leading-5">order_id, code, status, total, currency, payment_method, payment_status, type, updated_at</td></tr>
                    <tr><td class="px-4 py-2.5 font-mono text-xs text-emerald-300">order.updated</td><td class="px-4 py-2.5">Status/payment changes, item edit, reject/expire/cancel, escrow confirmed</td><td class="px-4 py-2.5 font-mono text-[11px] leading-5">order_id, code, status, total, currency, payment_method, payment_status, type, updated_at</td></tr>
                    <tr><td class="px-4 py-2.5 font-mono text-xs text-emerald-300">order.completed</td><td class="px-4 py-2.5">Order reaches <span class="font-mono text-xs">completed</span></td><td class="px-4 py-2.5 font-mono text-[11px] leading-5">Same as order.updated</td></tr>
                    <tr><td class="px-4 py-2.5 font-mono text-xs text-emerald-300">payment.paid</td><td class="px-4 py-2.5">Gateway/cash payment succeeded</td><td class="px-4 py-2.5 font-mono text-[11px] leading-5">kind, order_id/job_id, code, amount, channel, reference</td></tr>
                    <tr><td class="px-4 py-2.5 font-mono text-xs text-emerald-300">self_order.created</td><td class="px-4 py-2.5">New QR self-order received</td><td class="px-4 py-2.5 font-mono text-[11px] leading-5">order_id, code, table_label, total, currency, status</td></tr>
                    <tr><td class="px-4 py-2.5 font-mono text-xs text-emerald-300">event.ticket_paid</td><td class="px-4 py-2.5">Online event ticket payment succeeded</td><td class="px-4 py-2.5 font-mono text-[11px] leading-5">ticket_id, event_id, event_title, code, quantity, amount, currency, channel, reference</td></tr>
                    <tr><td class="px-4 py-2.5 font-mono text-xs text-emerald-300">test</td><td class="px-4 py-2.5">Manual test <span class="font-mono text-xs">POST /webhooks/{id}/test</span></td><td class="px-4 py-2.5 font-mono text-[11px] leading-5">message</td></tr>
                </tbody>
            </table>
        </div>
        <div class="mt-5 grid gap-4 lg:grid-cols-2">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Delivery envelope</p>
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
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Delivery headers</p>
                <pre class="mt-2 overflow-x-auto rounded-xl bg-black/40 p-3 text-xs leading-5 text-slate-200"><code>Content-Type: application/json
User-Agent: ByDerr-Webhook/1.0
X-ByDerr-Event: order.created
X-ByDerr-Delivery: 345
X-ByDerr-Signature: sha256=&lt;hex hmac-sha256&gt;</code></pre>
                <p class="mt-2 text-xs leading-5 text-slate-400">Signature = <span class="font-mono">HMAC_SHA256(secret, raw_body)</span>. Reply <span class="font-mono">2xx</span> within 8 seconds. Up to 6 attempts (delays 60, 300, 900, 3600, 7200 seconds); the worker processes the queue every minute. Delivery is at-least-once — dedupe by <span class="font-mono">X-ByDerr-Delivery</span> or <span class="font-mono">id</span>.</p>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 pb-10 sm:px-6 lg:px-8" aria-labelledby="verify-heading">
        <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-300">Signature verification</p>
        <h2 id="verify-heading" class="mt-2 text-2xl font-semibold tracking-tight text-white">Server-side verification examples</h2>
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
// dedupe using HTTP_X_BYDEER_DELIVERY / $event['id']
http_response_code(200);
echo 'ok';</code></pre>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 pb-10 sm:px-6 lg:px-8" aria-labelledby="support-heading">
        <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-300">Supporting endpoints</p>
        <h2 id="support-heading" class="mt-2 text-2xl font-semibold tracking-tight text-white">Common business API endpoints</h2>
        <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <div class="rounded-xl border border-white/10 bg-white/5 p-3.5"><p class="font-mono text-xs text-emerald-300">POST /auth/login · /auth/refresh</p><p class="mt-1 text-xs leading-5 text-slate-400">Authenticate &amp; renew access tokens.</p></div>
            <div class="rounded-xl border border-white/10 bg-white/5 p-3.5"><p class="font-mono text-xs text-emerald-300">GET/POST /orders</p><p class="mt-1 text-xs leading-5 text-slate-400">List &amp; create marketplace orders.</p></div>
            <div class="rounded-xl border border-white/10 bg-white/5 p-3.5"><p class="font-mono text-xs text-emerald-300">POST /orders/{id}/accept…</p><p class="mt-1 text-xs leading-5 text-slate-400">accept, progress, deliver, complete, reject, cancel, payment.</p></div>
            <div class="rounded-xl border border-white/10 bg-white/5 p-3.5"><p class="font-mono text-xs text-emerald-300">POST /orders/pos</p><p class="mt-1 text-xs leading-5 text-slate-400">Record a walk-in cashier sale.</p></div>
            <div class="rounded-xl border border-white/10 bg-white/5 p-3.5"><p class="font-mono text-xs text-emerald-300">GET /accounts/{id}/self-orders</p><p class="mt-1 text-xs leading-5 text-slate-400">QR self-order kitchen queue (KDS).</p></div>
            <div class="rounded-xl border border-white/10 bg-white/5 p-3.5"><p class="font-mono text-xs text-emerald-300">GET/POST /accounts/{id}/events</p><p class="mt-1 text-xs leading-5 text-slate-400">Manage local community events &amp; tickets.</p></div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 pb-16 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-5 rounded-3xl border border-emerald-400/25 bg-emerald-500/10 p-6 sm:flex-row sm:items-center sm:justify-between sm:p-8">
            <div>
                <h2 class="text-xl font-semibold text-white">Need integration help?</h2>
                <p class="mt-2 text-sm leading-6 text-slate-300">The ByDerr team can help design your webhook flow, monitor deliveries, or build a custom business integration.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a class="rounded-full bg-emerald-500 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-400" href="/contact">Contact us</a>
                <a class="rounded-full border border-white/20 px-5 py-2.5 text-sm font-semibold transition hover:bg-white/5" href="/assets/docs/webhooks.md" target="_blank" rel="noopener">Read the docs</a>
            </div>
        </div>
    </section>
</main>
