# ByDerr Webhook & Integrasi Bisnis

Dokumentasi publik untuk integrasi webhook dan API bisnis ByDerr. Dokumen ini
melengkapi [`SEKITAR_API_V1.md`](SEKITAR_API_V1.md) dan tersedia juga sebagai
halaman publik di [`/developers`](https://byderr.com/developers) serta
spesifikasi mesin [`SEKITAR_WEBHOOKS_OPENAPI.yaml`](SEKITAR_WEBHOOKS_OPENAPI.yaml).

## Ringkasan

Webhook mengirim notifikasi HTTP `POST` ke URL milik bisnis saat terjadi
peristiwa penting: order dibuat, order diperbarui, order selesai, pembayaran
diterima, dan self-order QR masuk. Setiap kiriman ditandatangani HMAC-SHA256
dengan secret unik per webhook.

- **Base URL**: `https://byderr.com/api/v1`
- **Format**: JSON (`Content-Type: application/json`), waktu ISO 8601 UTC.
- **Versi**: v1 (prefix `/api/v1`). Penambahan field baru bersifat aditif.
- **Autentikasi API**: `Authorization: Bearer <access_token>`.
- **Manajemen webhook**: hanya pemilik/manajer akun usaha (bukan akun
  personal) yang dapat membuat, melihat, mengubah, menguji, dan menghapus.
- **Event**: `order.created`, `order.updated`, `order.completed`,
  `payment.paid`, `self_order.created`, `event.ticket_paid`, dan event uji `test`.

## Autentikasi & akun

1. Daftar/masuk untuk mendapatkan `access_token` dan `refresh_token`:
   - `POST /auth/login` — body: `email`, `password`, `device` (`device_uuid`,
     `platform`, opsional `app_version`).
   - `POST /auth/refresh` — memperbarui `access_token`.
2. Gunakan header:
   ```http
   Authorization: Bearer <access_token>
   Content-Type: application/json
   Accept-Language: id
   ```
3. Endpoint yang membutuhkan akun aktif memakai header `X-Account-Id: <id>`
   (khusus manajemen webhook, `account_id` ada di path dan server memeriksa
   keanggotaan Anda sebagai `owner`/`manager` pada akun bisnis tersebut).

Contoh login:

```bash
curl -X POST https://byderr.com/api/v1/auth/login \
  -H 'Content-Type: application/json' \
  -d '{
    "email": "owner@warung.example",
    "password": "password-anda",
    "device": {
      "device_uuid": "server-integration-1",
      "platform": "linux",
      "app_version": "1.0.0"
    }
  }'
```

## Manajemen webhook

| Metode | Path | Fungsi |
| --- | --- | --- |
| `GET` | `/accounts/{account_id}/webhooks` | Daftar webhook + `available_events` |
| `POST` | `/accounts/{account_id}/webhooks` | Buat webhook baru (secret dibuat server) |
| `GET` | `/webhooks/{webhook_id}` | Detail webhook + 50 delivery terakhir |
| `POST` | `/webhooks/{webhook_id}` | Aktifkan/nonaktifkan (`{"active": false}`) |
| `DELETE` | `/webhooks/{webhook_id}` | Hapus webhook dan riwayat delivery |
| `POST` | `/webhooks/{webhook_id}/test` | Antrekan pengiriman event `test` |
| `POST` | `/webhooks/{webhook_id}/rotate-secret` | Ganti secret HMAC (`whsec_…`) |
| `POST` | `/webhooks/{webhook_id}/deliveries/{delivery_id}/redeliver` | Antrekan ulang salinan delivery |

### Membuat webhook

```bash
curl -X POST https://byderr.com/api/v1/accounts/123/webhooks \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' \
  -d '{
    "url": "https://integrasi.example.com/byderr/webhook",
    "events": ["order.created", "order.completed", "payment.paid"],
    "active": true
  }'
```

Aturan validasi:

- `url` wajib, maksimal 500 karakter, hanya `http://` atau `https://`.
  Disarankan **HTTPS**.
- Host berupa `localhost` atau IP literal private/reserved ditolak (SSRF
  guard). Gunakan host publik.
- `events` opsional berupa array nama event. Nama yang tidak dikenal diabaikan.
  Jika `events` tidak dikirim atau tidak ada yang cocok, webhook berlangganan
  semua event (kecuali event uji `test`).
- `active` opsional, default `true`.

Respons `201`:

```json
{
  "webhook": {
    "webhook_id": 12,
    "account_id": 123,
    "url": "https://integrasi.example.com/byderr/webhook",
    "secret": "whsec_8f2c...",
    "events": ["order.created", "order.completed", "payment.paid"],
    "active": true,
    "created_at": "2026-12-29T10:00:00Z"
  }
}
```

> **Penting:** `secret` hanya untuk verifikasi tanda tangan di server Anda.
> Jangan pernah menaruhnya di aplikasi klien/web publik. Rotasi secret dilakukan
> dengan menghapus webhook lalu membuat webhook baru.

### Melihat & menguji

`GET /webhooks/{webhook_id}` mengembalikan `webhook` dan `deliveries` (maksimal
50 terakhir):

```json
{
  "webhook": { "webhook_id": 12, "active": true, "...": "..." },
  "deliveries": [
    {
      "delivery_id": 345,
      "event": "order.created",
      "status": "delivered",
      "attempts": 1,
      "response_code": 200,
      "created_at": "2026-12-29T10:01:00Z",
      "delivered_at": "2026-12-29T10:01:02Z"
    }
  ]
}
```

`POST /webhooks/{webhook_id}/test` mengembalikan `201 {"queued": true}` dan
mengantrekan event `test` ke URL webhook.

`POST /webhooks/{webhook_id}/rotate-secret` mengganti secret penandatangan dan
mengembalikan `webhook` dengan `secret` baru. Setelah rotasi, semua kiriman
memakai secret baru.

`POST /webhooks/{webhook_id}/deliveries/{delivery_id}/redeliver` membuat salinan
delivery lama berstatus `pending` (maksimal batch worker 20 per menit) dan
mengembalikan `201 {"queued": true, "delivery_id": <baru>}`.

### Format error

```json
{
  "error": {
    "code": "validation_error",
    "message": "URL webhook tidak valid (http/https).",
    "fields": {}
  }
}
```

Kode umum: `validation_error` (422), `unauthorized` (401), `forbidden` (403),
`not_found` (404), `method_not_allowed` (405), `rate_limited` (429).

## Event & payload

Setiap pengiriman memiliki envelope yang sama:

```json
{
  "id": "evt_5f1c9b2a7d3e4f10",
  "event": "order.created",
  "account_id": 123,
  "data": { "order_id": 456, "code": "ORD-261229-AB12CD" },
  "created_at": "2026-12-29T10:01:00Z"
}
```

| Event | Kapan dikirim | Field `data` |
| --- | --- | --- |
| `order.created` | Order marketplace baru dibuat (termasuk penjualan kasir/POS) | `order_id`, `code`, `status`, `total`, `currency`, `payment_method`, `payment_status`, `type`, `updated_at` |
| `order.updated` | Status/pembayaran order berubah, item order diubah, order ditolak/kedaluwarsa/dibatalkan, atau escrow dikonfirmasi | `order_id`, `code`, `status`, `total`, `currency`, `payment_method`, `payment_status`, `type`, `updated_at` |
| `order.completed` | Order mencapai status `completed` (termasuk transaksi kasir) | Sama dengan `order.updated` |
| `payment.paid` | Pembayaran berhasil (gateway Duitku atau pembayaran tunai manual) | Lihat variasi `kind` di bawah |
| `self_order.created` | Pesanan baru dari halaman menu QR self-order | `order_id`, `code`, `table_label`, `total`, `currency`, `status` |
| `event.ticket_paid` | Pembayaran online tiket event berhasil (Duitku) | `ticket_id`, `event_id`, `event_title`, `code`, `quantity`, `amount`, `currency`, `channel`, `reference` |
| `test` | Dipicu manual lewat `POST /webhooks/{id}/test` | `message` |

`payment.paid` memiliki `data.kind`:

- `market_order`: `kind`, `order_id`, `code`, `amount`, `channel`, `reference`
- `broadcast_job`: `kind`, `job_id`, `code`, `amount`, `channel`, `reference`
- `chat_order`: `kind`, `order_id`, `code`, `amount`, `channel`, `reference`

Contoh `order.created`:

```json
{
  "id": "evt_9a7c2f10b3de4c11",
  "event": "order.created",
  "account_id": 123,
  "data": {
    "order_id": 456,
    "code": "ORD-261229-AB12CD",
    "status": "pending",
    "total": 35000,
    "currency": "IDR",
    "payment_method": "cash",
    "payment_status": "unpaid",
    "type": "food",
    "updated_at": "2026-12-29T10:01:00Z"
  },
  "created_at": "2026-12-29T10:01:00Z"
}
```

Contoh `payment.paid`:

```json
{
  "id": "evt_1c4e8b7d9f2a4e01",
  "event": "payment.paid",
  "account_id": 123,
  "data": {
    "kind": "market_order",
    "order_id": 456,
    "code": "ORD-261229-AB12CD",
    "amount": 35000,
    "channel": "BC",
    "reference": "D123456789"
  },
  "created_at": "2026-12-29T10:02:00Z"
}
```

## Pengiriman & header

Server mengirim `POST` JSON ke URL webhook dengan header:

```http
Content-Type: application/json
User-Agent: ByDerr-Webhook/1.0
X-ByDerr-Event: order.created
X-ByDerr-Delivery: 345
X-ByDerr-Signature: sha256=<hex hmac-sha256>
```

- Signature = `HMAC_SHA256(secret, raw_request_body)` dalam hex, dengan prefix
  `sha256=`. Gunakan **raw body** yang diterima (sebelum di-parse ulang) untuk
  perhitungan.
- `X-ByDerr-Delivery` adalah ID unik pengiriman; berguna untuk deduplikasi.
- Body harus dibalas HTTP `2xx` (200–299) dalam batas waktu **8 detik**
  (koneksi 5 detik). Body respons tidak diproses.
- Pengiriman bersifat **at-least-once**: kegagalan/timeout dapat dikirim ulang.
  Proses secara idempoten (simpan ID delivery/`id` event yang sudah diproses).
- Retry otomatis hingga 6 percobaan total dengan jeda 60, 300, 900, 3600, dan
  7200 detik. Setelah 6 percobaan gagal, status menjadi `failed`.
  Webhook yang dinonaktifkan tidak dikirimi; antrean miliknya ditandai gagal.
- Worker memproses antrean setiap menit (batch 20). Untuk pengujian, gunakan
  tombol/endpoint `test`.

## Verifikasi signature

### Node.js (Express)

```js
const crypto = require('crypto');
const express = require('express');
const app = express();

app.post('/byderr/webhook', express.raw({ type: 'application/json' }), (req, res) => {
  const secret = process.env.BYDEER_WEBHOOK_SECRET;
  const expected = 'sha256=' + crypto
    .createHmac('sha256', secret)
    .update(req.body) // Buffer raw body
    .digest('hex');
  const received = req.get('X-ByDerr-Signature') || '';
  const a = Buffer.from(expected);
  const b = Buffer.from(received);
  if (a.length !== b.length || !crypto.timingSafeEqual(a, b)) {
    return res.status(401).send('invalid signature');
  }
  const event = JSON.parse(req.body.toString('utf8'));
  // dedupe: const key = req.get('X-ByDerr-Delivery') || event.id;
  // proses async lalu balas cepat
  res.status(200).json({ ok: true });
});
```

### PHP

```php
<?php
$secret = getenv('BYDEER_WEBHOOK_SECRET');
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
echo 'ok';
```

### Python (Flask)

```python
import hashlib
import hmac
import os
from flask import Flask, request

app = Flask(__name__)

@app.post("/byderr/webhook")
def byderr_webhook():
    raw = request.get_data()
    secret = os.environ["BYDEER_WEBHOOK_SECRET"].encode()
    expected = "sha256=" + hmac.new(secret, raw, hashlib.sha256).hexdigest()
    received = request.headers.get("X-ByDerr-Signature", "")
    if not hmac.compare_digest(expected, received):
        return "invalid signature", 401
    event = request.get_json(force=True)
    # dedupe berdasarkan X-ByDerr-Delivery / event["id"]
    return {"ok": True}, 200
```

## Praktik keamanan & operasional

1. **Selalu verifikasi signature** memakai raw body dan `timingSafeEqual`.
2. **Balas cepat** (`2xx`) lalu proses di antrean/latar belakang; jangan
   melakukan pekerjaan berat sebelum membalas.
3. **Idempoten/dedupe** menggunakan `X-ByDerr-Delivery` atau `id` event.
4. **Gunakan HTTPS** dan allowlist hanya endpoint yang diperlukan.
5. **Jangan log secret** atau payload sensitif tanpa redaksi.
6. **Rotasi secret** dengan membuat webhook baru lalu menghapus yang lama.
7. **Pantau delivery** lewat `GET /webhooks/{id}` (`status`, `attempts`,
   `response_code`).


Untuk integrasi server ke server dengan API key ber-scope (`read`/`write`),
lihat [`SEKITAR_PARTNER_API.md`](SEKITAR_PARTNER_API.md).

## Endpoint API bisnis pendukung

| Metode | Path | Keterangan |
| --- | --- | --- |
| `POST` | `/auth/login` | Login email/password + perangkat |
| `POST` | `/auth/refresh` | Perbarui access token |
| `GET` | `/accounts/{id}/webhooks` | Daftar webhook & event tersedia |
| `POST` | `/accounts/{id}/webhooks` | Buat webhook |
| `GET`/`POST`/`DELETE` | `/webhooks/{id}` | Detail/aktif-nonaktif/hapus |
| `POST` | `/webhooks/{id}/test` | Uji pengiriman |
| `POST` | `/webhooks/{id}/rotate-secret` | Rotasi secret HMAC |
| `POST` | `/webhooks/{id}/deliveries/{delivery_id}/redeliver` | Kirim ulang delivery |
| `GET`/`POST` | `/orders` | Daftar/buat order marketplace |
| `GET` | `/orders/{id}` | Detail order + riwayat status |
| `POST` | `/orders/{id}/accept|progress|deliver|complete|reject|cancel` | Transisi status order oleh penyedia |
| `POST` | `/orders/{id}/payment` | Tandai pembayaran tunai order |
| `POST` | `/orders/pos` | Catat penjualan kasir |
| `GET` | `/accounts/{id}/self-orders` | Antrean dapur self-order (KDS) |
| `POST` | `/self-orders/{id}/status` | Ubah status self-order |
| `GET`/`POST` | `/accounts/{id}/events` | Kelola event komunitas |
| `GET` | `/events` | Event aktif di sekitar |
| `POST` | `/events/{id}/tickets` | Daftar event (kode tiket unik) |
| `GET` | `/events/{id}/attendees` | Daftar peserta + ringkasan check-in (pengelola) |
| `POST` | `/events/{id}/check-in` | Check-in tiket via kode/`ticket_id` (pengelola) |
| `POST` | `/events/{id}/check-in/undo` | Batalkan check-in tiket (pengelola) |
| `GET` | `/me/events` | Tiket saya (termasuk status check-in) |

Spesifikasi OpenAPI 3.1 untuk manajemen webhook tersedia di
[`SEKITAR_WEBHOOKS_OPENAPI.yaml`](SEKITAR_WEBHOOKS_OPENAPI.yaml) dan
`https://byderr.com/assets/docs/webhooks-openapi.yaml`.

## Dukungan

Pertanyaan integrasi: buka `/contact` atau email `support@ckamal.com`.
Untuk perubahan besar/volume tinggi, hubungi tim sebelum go-live agar kuota dan
pemantauan dapat disiapkan.
