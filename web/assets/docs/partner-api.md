# ByDerr Partner API v1

API untuk integrasi **server ke server** dengan akun bisnis ByDerr: sinkronisasi
order, daftar event, peserta event, dan check-in tiket memakai **API key**
ber-scope. Untuk notifikasi real-time gunakan [Webhook](SEKITAR_WEBHOOKS.md).

- **Base URL**: `https://byderr.com/api/v1`
- **Format**: JSON, `Content-Type: application/json`, waktu ISO 8601 UTC.
- **Autentikasi partner**:
  - `X-Api-Key: sk_live_…` (disarankan), atau
  - `Authorization: Bearer sk_live_…`
- **Scope**:
  - `read` — membaca profil akun, order, event, peserta.
  - `write` — termasuk check-in / undo check-in tiket event.
- **Versi**: v1. Field baru bersifat aditif.

> API key hanya untuk server Anda. Jangan menaruhnya di aplikasi klien, browser,
> atau repositori publik.

## Mengelola API key (login pengguna)

Endpoint manajemen memakai bearer token pengguna (`Authorization: Bearer
<access_token>`) dan hanya boleh dilakukan **pemilik/manajer akun bisnis**
(bukan akun personal).

| Metode | Path | Fungsi |
| --- | --- | --- |
| `GET` | `/accounts/{account_id}/api-keys` | Daftar API key aktif (tanpa nilai rahasia) |
| `POST` | `/accounts/{account_id}/api-keys` | Buat API key baru |
| `DELETE` | `/api-keys/{key_id}` | Cabut API key |

### Membuat API key

```bash
curl -X POST https://byderr.com/api/v1/accounts/123/api-keys \
  -H "Authorization: Bearer $ACCESS_TOKEN" \
  -H 'Content-Type: application/json' \
  -d '{
    "name": "POS Sync",
    "scopes": ["read", "write"]
  }'
```

Respons `201` — **`key` hanya dikembalikan sekali**:

```json
{
  "api_key": {
    "key_id": 7,
    "account_id": 123,
    "name": "POS Sync",
    "key_prefix": "sk_live_ab12cd",
    "scopes": ["read", "write"],
    "active": true,
    "last_used_at": null,
    "created_at": "2026-12-29T10:00:00Z",
    "revoked_at": null,
    "key": "sk_live_ab12cd34ef56...full-secret..."
  }
}
```

`GET /accounts/{id}/api-keys` tidak mengembalikan `key`; hanya `key_prefix` dan
metadata. `DELETE /api-keys/{id}` mencabut key seketika (`200 {"revoked": true}`).

## Endpoint Partner

Kirim `X-Api-Key` pada setiap request. Scope `read` wajib untuk semua endpoint
baca; `write` wajib untuk check-in.

| Metode | Path | Scope | Fungsi |
| --- | --- | --- | --- |
| `GET` | `/partner/me` | `read` | Profil akun + nama/scope key |
| `GET` | `/partner/orders` | `read` | Daftar order marketplace akun |
| `GET` | `/partner/events` | `read` | Daftar event akun |
| `GET` | `/partner/events/{event_id}/attendees` | `read` | Daftar peserta + ringkasan check-in |
| `POST` | `/partner/events/{event_id}/check-in` | `write` | Check-in tiket (`code` atau `ticket_id`) |
| `POST` | `/partner/events/{event_id}/check-in/undo` | `write` | Batalkan check-in tiket |

### `GET /partner/me`

```json
{
  "account": {
    "account_id": 123,
    "display_name": "Warung Alfi",
    "handle": "warungalfi",
    "type_code": "warung"
  },
  "key": {
    "key_id": 7,
    "name": "POS Sync",
    "scopes": ["read", "write"]
  }
}
```

### `GET /partner/orders`

Query opsional: `status` (`pending`, `accepted`, `in_progress`, `delivering`,
`completed`, `cancelled`), `before_id`, `limit` (maks 50, default 20).

```json
{
  "data": [
    {
      "order_id": 456,
      "code": "ORD-261229-AB12CD",
      "type": "food",
      "status": "pending",
      "payment_method": "cash",
      "payment_status": "unpaid",
      "total": 35000,
      "currency": "IDR",
      "notes": null,
      "items": [
        { "name": "Nasi Goreng", "price": 25000, "quantity": 1, "subtotal": 25000 }
      ],
      "created_at": "2026-12-29T10:01:00Z",
      "updated_at": "2026-12-29T10:01:00Z"
    }
  ],
  "has_more": false
}
```

### `GET /partner/events`

Mengembalikan event milik akun (maks 100), termasuk `registered_count` dan
`checked_in_count`:

```json
{
  "data": [
    {
      "event_id": 12,
      "title": "Konser Komunitas",
      "description": "Musik akustik sore.",
      "location_name": "Lapangan Desa",
      "start_at": "2026-12-30T10:00:00Z",
      "end_at": null,
      "capacity": 100,
      "price": 15000,
      "currency": "IDR",
      "status": "active",
      "registered_count": 25,
      "checked_in_count": 4,
      "created_at": "2026-12-29T09:00:00Z"
    }
  ]
}
```

### `GET /partner/events/{event_id}/attendees`

```json
{
  "data": [
    {
      "ticket_id": 33,
      "event_id": 12,
      "user_id": 88,
      "display_name": "Asep",
      "code": "EVT-261229-AB12CD",
      "quantity": 2,
      "total": 30000,
      "status": "registered",
      "created_at": "2026-12-29T10:05:00Z",
      "checked_in_at": null,
      "checked_in_by": null
    }
  ],
  "summary": { "tickets": 10, "registered": 25, "checked_in": 4 }
}
```

### `POST /partner/events/{event_id}/check-in`

Body: `{"code": "EVT-261229-AB12CD"}` atau `{"ticket_id": 33}`.
Respons `200 {"ticket": {..., "checked_in_at": "..."}}`.
Kesalahan umum: `404` tiket tidak ditemukan, `409` sudah check-in,
`422` tiket tidak aktif.

`POST /partner/events/{event_id}/check-in/undo` dengan body yang sama membatalkan
check-in (`checked_in_at: null`).

## Error & keamanan

Format error konsisten:

```json
{
  "error": {
    "code": "unauthenticated",
    "message": "API key tidak valid atau sudah dicabut."
  }
}
```

- `401 unauthenticated` — API key tidak ada/tidak valid/dicabut.
- `403 forbidden` — scope tidak cukup atau akun tidak memiliki akses.
- `404 not_found` — resource bukan milik akun key.
- `409 conflict` — tiket sudah check-in.
- `422 validation_error` — input tidak valid.

Praktik terbaik:

1. Simpan API key di secret manager/environment server, bukan di kode/aplikasi.
2. Buat key terpisah per integrasi dan beri scope seminimal mungkin (`read` bila
   hanya sinkronisasi; `write` hanya untuk scanner check-in).
3. Cabut key segera bila bocor atau integrasi berhenti.
4. Gunakan HTTPS dan verifikasi signature webhook pada endpoint penerima.
5. Pantau `last_used_at` untuk mendeteksi key yang tidak terpakai/aneh.

## Dokumentasi terkait

- [`SEKITAR_WEBHOOKS.md`](SEKITAR_WEBHOOKS.md)
- [`SEKITAR_API_V1.md`](SEKITAR_API_V1.md)
- [`SEKITAR_PARTNER_API.md`](SEKITAR_PARTNER_API.md) juga tersedia di
  `https://byderr.com/assets/docs/partner-api.md`
