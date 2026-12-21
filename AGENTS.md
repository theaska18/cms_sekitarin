# CMSNivo — Agent Guide

CMSNivo is a CodeIgniter 3 PHP app in `web/`, served by Apache. Docker Compose runs
the app and MySQL. Tailwind source is `tailwind/input.css`; build output is
`web/assets/css/tailwind.css`. Python tests are source-level contract checks, not
end-to-end tests.

Current project status, known test failures, and unfinished work are recorded in
[`docs/PROJECT_STATE.md`](docs/PROJECT_STATE.md). Keep that file updated when the
release, migration, or test state changes.

## Product vision: Sekitar

`cms_sekitarin` is the backend and operations foundation for **Sekitar**, a Flutter
client for iOS and Android. The product combines messaging (WhatsApp/Telegram),
social posting (Instagram), ride-hailing, food ordering, and a live map of local
businesses and service providers such as tire repair shops, warung, and therapists.
This repository owns the API, database, admin/operations UI, and release/update
processes; the Flutter app is a separate client.

### Accounts

- Every user registers once and automatically owns one **personal account**.
- A user may add multiple **business/service accounts** (tire repair, warung,
  online driver, food courier, therapist, etc.).
- Each account type defines which actions and chat services the counterpart can
  use.
- Account switching happens in Settings; every API path must be scoped to the
  active account and its owner.

### Bottom navigation

1. **Chat** — WhatsApp-like direct and group chat. A chat can also place food or
   service orders according to the counterpart's account type. GPS is core: in a
   group chat, with explicit consent, members can share and view each other's live
   position.
2. **Earth/Map** — real-time nearby view of drivers (car/motor), warung, tire
   repair, therapists, etc. Tapping a map tag starts a conversation with that
   account.
3. **Post** — feed limited to content from saved contacts and from accounts within
   roughly 2 km of the user's location.
4. **Profile** — Instagram-like profile; posts created here appear in the Post
   feed.
5. **Settings** — account selection/management, GPS consent and permissions, and
   other preferences.

### Backend implications

- Model personal/business accounts separately from login users; enforce
  per-account ownership, roles, and permissions on every API path.
- Store GPS only with explicit consent, plus retention rules and per-account
  visibility; never expose live location without consent. Keep a consent history.
- Design APIs for chat (direct/group), messages, presence, orders/services, posts,
  feeds, contacts, places/business listings, and geospatial queries.
- Nearby queries (map and the 2 km Post feed) need spatial indexes and bounded
  search (radius, limit); do not scan full tables.
- Reuse CMSNivo tenant/permission patterns and Finance document flows where a
  business account needs orders, invoices, or payments.
- Keep stored time in UTC; render client times in the device time zone.
- The Flutter client must never receive secrets; public API auth uses per-device
  tokens. Admin/operations stays in the CMS.

### Delivery roadmap

Phases are ordered so each one can be tested without waiting for the rest.

**Phase 0 — Product and technical decisions (1–2 weeks).** Decide the MVP scope
(recommended: Chat + Map + Accounts + basic Profile/Post first; ride-hailing and
food ordering later), supported business account types and their permissions,
service providers (maps, push, object storage, payments), GPS privacy rules
(when consent is requested, retention, visibility), and the initial launch area.
Output: MVP scope, account/permission list, architecture decisions.

**Phase 1 — Backend foundation (2–4 weeks).** Separate the API from the CMS admin
with `/api/v1` versioning, per-device token auth, and rate limits. Add schemas for
`users`, `accounts` (personal/business), `account_types`, `account_members`,
`devices`, and `consents`. Implement phone/email + OTP registration, token refresh,
and per-device logout. New SQL migrations and account-type seeds must not alter
existing CMS data. Keep a separate staging environment. Output: stable auth and
account APIs testable from Postman.

**Phase 2 — Profiles and contacts (2 weeks).** Personal and business profiles
(name, photo, category, opening hours, address, location point), active-account
switching with every endpoint scoped to the active account, saved contacts,
blocking, reporting, and GPS consent settings with consent history. Output: the
Flutter app can register, create a business account, switch accounts, and edit
profiles.

**Phase 3 — Realtime chat (4–6 weeks).** Direct and group chat with text, images,
files, and voice notes; delivery status, read receipts, typing, and presence; a
WebSocket gateway (Node/Ratchet) with push-notification fallback; live location in
groups only after member approval; basic moderation (report, block, delete).
Output: stable daily chat.

**Phase 4 — Map and location (3–4 weeks).** Location updates for online
drivers/business accounts with consent; "nearby" queries for business POIs and
realtime drivers within a radius; spatial indexes (MySQL spatial initially, Redis
GEO when realtime volume grows); map tags that open a chat/order with that account;
location update frequency limits and retention. Output: map shows warung, tire
repair, and drivers, and supports interaction.

**Phase 5 — Post and feed (2–3 weeks).** Photo/video upload, caption, likes, and
comments; feed limited to saved contacts plus accounts within roughly 2 km; an
Instagram-like profile grid; content moderation and reporting. Output: Post and
Profile menus work.

**Phase 6 — Orders and services (4–8 weeks, may be split).** Service catalog per
business account (food menu, services, rates); order state machine (created →
accepted → in progress → delivering → completed/cancelled); ride requests,
assignment, and trip tracking for drivers; payments start with cash/manual transfer
and add a gateway later; integrate CMS Finance for invoices/payments when needed.
Output: end-to-end food ordering/ride/service flow.

**Phase 7 — Complete Flutter app (parallel from Phase 2).** Project setup, state
management, design system, then auth, accounts, chat, map, post, profile, and
settings; background location, push notifications, offline cache, media upload;
TestFlight and Play Console internal builds.

**Phase 8 — Admin, operations, and security (parallel).** Admin dashboard for
business verification, moderation, reports, and order monitoring; audit logs,
permissions, and tenant scoping; hardening (input validation, rate limits, token
encryption, tested backup/restore); load tests for chat and location.

**Phase 9 — Beta and release (4–6 weeks).** Field tests in one area with real
merchants and drivers; UX, latency, and location accuracy fixes; staged App Store
and Play Store rollout.

**Recommended MVP order:** Phase 0–2 (foundation, accounts, profiles), then Phase 3
basic chat (1:1/group, text/photo), Phase 4 map with chat from tags, Phase 5
post/feed, then orders/ride-hailing once usage patterns are clear.

**Rough timeline:** 3–4 months for the MVP with a small team (one backend, one
Flutter, part-time design/QA), and 6–9 months for the full feature set including
orders, payments, and production-scale moderation.

**Phase 1–2 contracts:** the schema is in
[`docs/SEKITAR_ERD.md`](docs/SEKITAR_ERD.md) and the endpoint contract is in
[`docs/SEKITAR_API_V1.md`](docs/SEKITAR_API_V1.md). Implementation follows those
documents; update them before changing tables or routes.

**Phase 1–5 status (implemented 2026-11-26):** the identity, account, social,
chat, and post migrations are applied, and `/api/v1` serves auth,
profile/device/consent, account types, accounts, local media (images, video,
documents), contacts, blocks, reports, opening hours, account members,
conversations, messages, read receipts, typing, group live location, account base
location, realtime presence, `nearby` map queries (spatial index, 5-minute
presence freshness, block filtering), and post/feed (saved contacts plus 2 km
radius), likes, comments, and profile grids. The `sekitar-ws` WebSocket gateway
runs on host port 8090 (protocol:
[`docs/SEKITAR_REALTIME.md`](docs/SEKITAR_REALTIME.md)). In-app notifications
and an FCM HTTP v1 push queue are implemented; the `sekitar-push` worker reads
`secrets/fcm-service-account.json` (see
[`docs/SEKITAR_PUSH.md`](docs/SEKITAR_PUSH.md)) and marks pushes `skipped` when
credentials are absent. Service catalogs and food/service/ride orders with a
shared state machine, manual cash/transfer payment, and order notifications are
implemented (see [`docs/SEKITAR_ORDERS.md`](docs/SEKITAR_ORDERS.md)). The
Flutter MVP client lives in the separate
[`flutter_sekitarin`](../flutter_sekitarin/README.md) repository (auth with
public username, add contact by username, direct/group chat with group
management, map, feed/post, edit profile/change password, settings,
notifications, and order/ride screens). Business accounts support
`location_mode` (`fixed`/`realtime`), and the map marks the viewer's own accounts
with `is_own`. Admin report moderation, payment gateway/commission/Finance
integration, and automatic driver matching remain for later increments. Email tokens are written to
`application/logs/sekitar-mail.log` inside the app container (`app_logs` Docker
volume) until a provider is chosen; development responses expose `dev_*` tokens.

#### Phase 0 decisions (locked 2026-11-26)

- **MVP scope:** accounts + profiles + chat + map + basic Post. Food ordering and
  ride-hailing are deferred to a later release.
- **Pilot area:** not fixed to one city; the product is location-driven, so field
  tests follow wherever users/GPS are. Dev and demo data still need seeded points
  around the test device.
- **Maps:** OpenStreetMap with MapLibre in Flutter. Use self-hosted or
  policy-compliant tiles for production; the public OSM tile servers are not for
  production traffic. Geocoding/reverse geocoding and routing must use a
  self-hosted Nominatim/OSRM (or a paid provider) rather than the public demo
  endpoints.
- **Authentication:** email + password as the primary method. Requires email
  verification and password reset, so a transactional email provider must be
  chosen before Phase 1 ships; per-device tokens and refresh remain required.
- **MVP account types:** warung/toko, restoran, tambal ban/bengkel, driver motor,
  driver mobil, kurir makanan, terapis/jasa panggilan, and jasa umum (tukang,
  buruh, etc.). Account types drive map labels, allowed actions, and chat service
  options; adding a type must not require a schema change.
- **Media storage:** local filesystem on the app server plus backup for the MVP
  (profile photos, post images, chat attachments). Keep media access behind
  authenticated endpoints and plan an S3/MinIO migration when volume grows.

## Local development

- Work from the repository root. Copy `.env.example` with `cp -n .env.example .env`,
  set local DB credentials, then `chmod 600 .env`. Never print or commit secrets.
- Start with `docker compose up -d --build`. App: `http://localhost:8089/`;
  PostgreSQL host port: `5434`. Containers: `cms_sekitarin_app_pg`,
  `cms_sekitarin_pg`; app root `/var/www/html`. Do not casually remove the
  persistent `pg_data` volume.
- Compose requires `CMS_PG_PASSWORD` (and the PG connection vars); example
  values are placeholders. If port 8089 is occupied, change the Compose mapping
  and `CI_BASE_URL` together.
- Apache prefork tuning lives in `docker/apache/mpm_prefork.conf` (mounted over
  `/etc/apache2/mods-available/mpm_prefork.conf`). `MaxRequestWorkers` stays at
  the stock 150 because it is a ceiling, not a reservation; the one change is
  `MaxConnectionsPerChild 800` so a PHP worker is recycled periodically and
  slow memory growth cannot accumulate for weeks. Changing it needs
  `docker compose up -d --no-deps cms-app-pg`.
- The legacy MySQL stack was removed on 2026-12-05: `cms-app`, `cms-db` and
  `sekitar-push` no longer exist in `docker-compose.yml`. Only the dump and the
  `cms_sekitarin_db_data` volume remain for rollback reference.

## Build and verification

Run from the repository root:

- `npm ci` then `npm run build:css` after Tailwind source/class changes. Do not
  hand-edit generated CSS; preserve asset cache-busting references.
- Run focused contracts with
  `python3 -m unittest discover -s tests -p '<test_file>.py'`.
  Common suites: `test_pages_contract.py`, `test_admin_contract.py`,
  `test_admin_auth_contract.py`.
- Flutter client is a separate sibling repository, `../flutter_sekitarin/`
  (Flutter 3.50/Dart 3.14). From that directory: `flutter pub get`,
  `flutter analyze`, `flutter test`. `flutter run` defaults to
  `https://sekitarin.ckamal.com/api/v1` and
  `wss://sekitarinws.ckamal.com`; override with
  `--dart-define=API_BASE_URL=...` / `--dart-define=WS_URL=...` for local
  development. See [`../flutter_sekitarin/README.md`](../flutter_sekitarin/README.md).
- PHP lint in the app container:
  `docker exec cms_sekitarin_app php -l <path-inside-/var/www/html>`.

Contract tests check source expectations, not browser/runtime behavior.
`test_homepage_contract.py` reads `.env` and checks `WEB_NAME` and file
permissions; run only in a suitable local environment. README documents a known
admin-contract locale expectation that omits `hr` resources.

## In-app update (Android APK) — mandatory for every release

The Flutter client checks `GET /api/v1/app/latest` and downloads
`GET /api/v1/app/download`. Both are public endpoints handled by
`web/application/controllers/api/v1/Sek_app.php`; routes are in
`web/application/config/routes.php`.

- Release artifacts live in `web/data/app/` (ignored by Git, must exist on the
  server and stay readable by `www-data`):
  - `sekitar.apk` — the APK served by `/api/v1/app/download`.
  - `latest.json` — update manifest read by `/api/v1/app/latest`.
- `latest.json` keys: `version` (semantic string, must match
  `pubspec.yaml`), `build` (integer build number), `notes` (user-facing
  changelog), `url` (default `/api/v1/app/download`), `published_at` (UTC ISO
  8601).
- Build with `flutter build apk --debug --split-per-abi` inside
  `../flutter_sekitarin/`; copy the matching ABI APK
  (`app-arm64-v8a-debug.apk`) to `web/data/app/sekitar.apk`, then update
  `latest.json` in the same change.
- Bump `version:` in `../flutter_sekitarin/pubspec.yaml` before building, and
  record the release in `../flutter_sekitarin/AGENTS.md` (date, version,
  highlights, endpoint check).
- Verify after deploying:
  `curl -s https://sekitarin.ckamal.com/api/v1/app/latest` returns the new
  version and `"available": true`, and the download URL returns the APK bytes.
- Never commit the APK or manifest; they are deployment artifacts under
  `web/data/`.

## Landing-page screenshots

When an app UI change affects the public landing page (`/`), retake the real
Android screenshots and update the landing content:
- The phone status bar must be clean: only the clock and the signal/Wi-Fi/
  battery cluster. Remove the notification/message, fake-GPS, Google, and
  warning icons near the clock.
- Replace `web/assets/app/*.png` and bump the `?v=` query so Cloudflare and
  browsers fetch the new image.
- Update the landing copy, version, and Tailwind build (`npm run build:css`) to
  match the release.

## Time zone rule (absolute)

- **Storage time zone is fixed to UTC.** Do not configure a separate storage
  time zone. Use `App_time` / `app_now()` / `app_to_storage()` for timestamps.
  Do not add new raw `date('Y-m-d H:i:s')` calls for stored timestamps.
- **Display time zone is the browser local zone.** Server-time values must be
  rendered through UTC ISO (`app_utc_iso()` or `<time data-local-datetime>`)
  and formatted by `web/assets/js/app-time.js`. Never render raw database
  timestamps directly into the UI.
- **Browser input time is converted to the server time zone before saving.**
  Forms send `client_timezone`; use `App_time::to_storage()` for datetime
  values.
- **Calendar dates are not timezone-shifted.** Business dates such as
  `invoice_date`, `bill_date`, `due_date`, `statement_date`, `transaction_on`,
  `journal_date`, `start_on`, and `end_on` are stored as calendar dates.
- **Exports** containing time must use the browser local zone (pass
  `client_timezone`) or state the time zone explicitly.
- API responses expose timestamps as UTC ISO 8601.

## Map areas (Sekitar)

- Admins draw **areas** in **Application → Area** (`sek_area`): `building`
  (blue) or a non-administrative `area`/zone (green). Administrative regions
  such as kecamatan/kelurahan are not used.
- Coordinates are stored as MySQL `SRID 4326`. Watch the axis order: the
  `POINT(x, y)` constructor expects `(lng, lat)`, while `ST_GeomFromText` WKT
  expects `(lat lng)`; `ST_X` returns latitude and `ST_Y` longitude. Keep all
  new spatial SQL consistent with this.
- **Overlapping polygons are rejected** (`ST_Overlaps` / `ST_Contains` in
  either direction); sharing only a border is allowed.
- A business belongs to at most one active area through `sek_account.area_id`.
  `Sek_area_model::assign_account()` recalculates it from
  `sek_account_location` on every location change; `refresh_area()` re-evaluates
  the businesses inside a polygon after create/edit; deleting an area releases
  them (`area_id = NULL`) and resets the locks.
- Admin overrides: `area_locked = 1` keeps a business in its area during
  recalculation; `area_excluded = 1` keeps it out of every area (separate map
  icon). Use the controls on the area detail page.
- Every area stores generic **administrative names** filled from a Photon
  reverse geocode of the polygon centre: `country_name`, `country_code`,
  `region_name`, `city_name`, `district_name`. Keep them international (country,
  region/state, city, district) — do not assume Indonesian kecamatan/kelurahan.
  Variables map to Photon `country`, `countrycode`, `state`, `city`, `district`
  with fallbacks. **Refresh administrative area** on the detail page recomputes
  them for older rows.
- The mobile map groups members into one icon and lists them through
  `GET /api/v1/areas` + `GET /api/v1/areas/{id}/businesses`; `GET /api/v1/nearby`
  carries `area_id` and `unit_label`. Do not hide members client-side only;
  the stored `area_id` is the source of truth.
- The menu is not granted automatically (`app_role_menu` / `sys_tenant_menu`).
  Grant `sek_areas` with its `_add`, `_update`, `_delete`, `_assign` accesses in
  **System → Tenant/Role Menu Access** after deploying.
- Area listings use the shared **DataTables** setup (server-side
  `areas_data`, `Finance_list_table`) with the three-dot action menu in the
  **left** column, matching System → Property. Area reports
  (`sek_area_report`, app `POST /areas/{id}/report`) are listed at
  **Application → Area → Area reports** and can be marked resolved; the same
  reports also appear on each area's detail page.
- Bulk area seeding from OpenStreetMap lives in `tools/import_osm_areas.py`.
  It reads `.env`, queries Overpass for malls (`shop=mall`) and traditional
  markets (`amenity=marketplace`) in the configured major-city bounding boxes,
  fills country/region/city automatically (district from Photon), and skips
  duplicates/overlaps. Run `python3 tools/import_osm_areas.py --dry-run
  --cities Bandung` first; never import unnamed, tiny or generic footprints
  (`kios`, `toko`, `pasar makanan`).
- Cosmetic map tiles in the CMS use the vendored Leaflet under
  `web/assets/vendor/leaflet/` with public Google road tiles (no API key).

## PostgreSQL staging

- A second database runs beside MySQL: `cms-pg` (PostGIS 16) on
  `127.0.0.1:5434`, the staging app `cms-app-pg` on `127.0.0.1:8089`, and the
  staging WebSocket `sekitar-ws-pg` on `127.0.0.1:8091`. Production MySQL and
  `cms_sekitarin_app` are untouched.
- Schema/data conversion lives in `tools/mysql_to_postgres.py`; generated SQL
  in `database/postgres/`. Compatibility helpers are in
  `database/postgres/compat.sql` and `application/helpers/geo_sql_helper.php`.
- CI3's PostgreSQL driver (`web/system/database/drivers/postgre/postgre_driver.php`)
  is patched so `field_data()` returns `primary_key`; shared stores
  (`Finance_store`, `User_store`, ...) use it to detect usable tables. Do not
  replace that file with an unpatched upstream copy.
- Keep shared model SQL working on both databases until cutover: use
  `db_is_postgres()`, `geo_lat_expr()`/`geo_lng_expr()`, `db_ago_expr()`,
  `db_upsert_row()`, `db_group_concat()`, `db_month_expr()`,
  `db_age_years_expr()` and `db_column_definitions()` instead of new
  MySQL-only syntax. Never add `GROUP_CONCAT`, `DATE_FORMAT`, `TIMESTAMPDIFF`,
  `SHOW COLUMNS`, `INSERT IGNORE`, `ON DUPLICATE KEY` or backtick identifiers
  outside a `db_is_postgres()` branch. Case-insensitive searches use
  `LOWER(column)` + `mb_strtolower()`.
- The CMS one-click updater (`Update_store`) is MySQL-only and refuses to run
  on PostgreSQL; apply releases manually on the PostgreSQL stack.
- Push notifications for PostgreSQL use `tools/push_worker_pg.php`
  (`sekitar-push-pg`); the old MySQL push worker is stopped while the public
  host uses Postgres. Backups use `docker/pg_backup.sh` (`sekitar-backup-pg`)
  into `database_backup/pg/`.
- **MySQL was removed (2026-12-05)**: the legacy `cms-app`, `cms-db` and
  `sekitar-push` services and their containers are gone. The privacy-purge cron
  runs on `cms_sekitarin_app_pg`. The final dumps live in
  `database_backup/mysql-final-*.sql.gz` and the `cms_sekitarin_db_data` volume
  is kept on disk (not managed by Compose) for at least 30 days. A rollback now
  needs a fresh Compose service definition restored from Git history before
  that commit.

## AI identity verification

- Menu **Application → Konfigurasi AI** (`sek_ai_config`, route
  `/admin/application/ai`) stores one provider per tenant in `sek_ai_config`:
  `provider` (vendor), `api_url`, `api_key_enc` (AES-256-GCM, only a masked
  tail is shown), `model`, and `verify_enabled`.
- `Sek_ai_model::providers()` is the vendor catalog (`openai`, `opencode`,
  `opencode_go`, `gemini`, `openrouter`, `groq`, `mistral`, `deepseek`, `xai`,
  `together`, `ollama`, `custom`). For known vendors the URL is resolved
  server-side and the CMS only asks for vendor + model + key; only Custom/Ollama
  accept a manual URL. Never trust a submitted URL for a fixed vendor.
- OpenCode **Go** (`https://opencode.ai/zen/go/v1`) requires an
  `x-opencode-session` header; `Sek_ai_model::provider_headers()` adds a random
  one for every request. OpenCode **Zen** bills from the account balance and
  returns 402 when it is empty, so Go subscriptions must use the Go vendor.
- `sek_ai_config.price_enabled` enables **AI order pricing**. The app calls
  `POST /api/v1/chat-orders/estimate` when the requester continues to the order
  review; the backend reverse-geocodes start/end (Photon), passes distance,
  duration, average speed (terrain/congestion proxy), local time, current
  weather (Open-Meteo), vehicle (motor/mobil/kurir), city, region, country and
  currency to the model, and clamps the answer to a distance/time
  formula range. Disabled or failed AI returns a formula estimate (or
  `enabled=false` when the toggle is off).
- The **Muat model dari API** button uses `GET /admin/application/ai/models`
  (read-only, so a rotated CSRF token cannot break it after another POST). It
  calls the provider `GET /models` (or `/api/tags` for Ollama) with the saved
  key and fills the model suggestions. The list is a convenience only; the
  model field stays free text and unknown endpoints fall back gracefully.
- The provider must be OpenAI-compatible (`/chat/completions`, `image_url`
  content, `Authorization: Bearer`). `Sek_ai_model::review()` sends the e-KTP
  and selfie images plus the submitted NIK/name/birth date and expects strict
  JSON `{verified, confidence, nik_match, face_match, reason}`.
- Identity verification accepts `document_type=ktp|sim`; identity-card numbers
  must be 16 digits, driver-license numbers 8–20 digits. Use neutral wording
  (identity card / driver license) in UI copy because the app is international. The number is stored in the existing
  encrypted NIK fields and `sek_verification.document_type` /
  `sek_identity.document_type` record the document.
- `POST /me/verification` calls the reviewer inline. `verified=true` with
  confidence >= 0.6 approves the submission. Auto-reject (`ai_rejected`) only
  happens for a clear mismatch (`verified=false`, confidence >= 0.75,
  `manual_review=false`, and `nik_match=false` or `face_match=false`). Anything
  else — `manual_review=true`, blurry/unclear photo or face, low confidence,
  missing fields, error, timeout, invalid response or missing media — returns
  `manual`/`error` and leaves the row `pending` for manual review.
  `reviewed_by` is `0` for AI actions; `sek_verification.ai_*` stores the
  outcome for the CMS detail page.
- Never block verification on AI: `review()` must always return
  `skipped|error` instead of throwing. The key is never logged or returned in
  full.
- Migrations: `database/migrations/20261204000200_sekitar_ai_config.sql` and
  `database/postgres/migrations/20261204000200_sekitar_ai_config.sql`. They also
  seed `sek_ai_config` into role/tenant menu access.
- Test the flow with an OpenAI-compatible mock (approve/reject/HTTP error/low
  confidence) before enabling it in production.

## AI job queue

- AI work runs asynchronously through `sek_job_queue` (PostgreSQL/MySQL
  `FOR UPDATE SKIP LOCKED`). `tools`-style worker: `php index.php sek_ai_worker run`
  in container `sekitar-ai-pg` (`cms_sekitarin_ai_pg`), polling every 2 s.
- `POST /me/verification` now only validates, stores the pending row, sets
  `ai_status='queued'` and enqueues `identity_verification`; it returns in
  milliseconds. The worker reviews, records `ai_*`, approves/rejects and sends
  the push notification. Admin "review again with AI" also enqueues.
- Area reports are enqueued as `area_report`. The worker asks the configured AI
  for `rename|archive|manual|no_change`: rename auto-applies only with
  confidence >= 0.85 and a valid new name; archive (never hard delete) only with
  confidence >= 0.90 and report reason `missing`. Before applying either action
  the worker cross-checks the name against the configured map source around
  the area anchor (800 m for rename, 300 m for archive). Sources: OSM
  (Photon + Nominatim fallback, no key), Google Places, or Foursquare (key in
  `sek_ai_config.place_api_key_enc`). No match/still found means manual.
  Location/polygon changes stay manual. Every result is
  stored in `sek_area_report.ai_*` and shown in the CMS reports page.
- Jobs retry 3 times with exponential backoff and stale `processing` jobs are
  reset after 10 minutes. Keep the worker idempotent: it must skip rows that are
  no longer pending/open.

- Driver/courier accounts can store `vehicle_plate` (account settings, 3–20
  chars). Order payloads include `driver_vehicle_plate`; the requester's chat
  order card shows it only when the order is `disetujui` (pickup/delivering).

## UI design workflow (UIZZE skills)

For any frontend/UI task (designing, redesigning, implementing, critiquing, or
pre-ship reviewing CMS admin or public web pages), use the installed UIZZE
skills automatically instead of improvising:

- Load `ui-design` before changing UI structure, layout, typography, colors,
  components, interactions, or states.
- Load `anti-ui-slop` before declaring a UI task done (design contract, required
  states, finish gate).
- Load `image-to-ui` when implementing a screenshot or mockup 1:1.
- Load `ui-radar` when looking for reference screens, flows, or patterns.
- Load `uizze-ui` when using UIZZE design resources or its official workflow.

OpenCode advertises these skills automatically; invoke them with the `skill`
tool (or mention `@ui-design`, `@anti-ui-slop`, etc.) whenever the task matches.
Load only the relevant skill(s), do not load all five for every task. When the
user asks for an "audit design", "audit UI", or "audit UI/UX" review, load
`ui-design` and `anti-ui-slop` as review criteria; if the request is audit-only,
do not modify files and wait for explicit approval before implementing fixes.
These skills supplement existing conventions: reuse existing Tailwind
tokens/classes and admin view patterns, and run `npm run build:css` plus the
relevant contract tests after UI changes.

## Superpowers workflow (automatic)

The Superpowers plugin is installed; use its skills automatically on this
project:

- New feature, creative, or planning work: load `brainstorming` before writing
  code or a plan, then `writing-plans` after the design is approved.
- Bugs, test failures, or unexpected behavior: load `systematic-debugging`
  before proposing or applying fixes.
- Implementation: follow `test-driven-development` where practical, using the
  existing contract tests; use `executing-plans` inline, or
  `subagent-driven-development` only when tasks are genuinely independent.
- Before declaring work done or committing: load
  `verification-before-completion` and run PHP lint, `npm run build:css` when
  Tailwind changed, and the relevant contract tests.
- For major features or before merge: load `requesting-code-review`.

When the user explicitly names UIZZE skills for a concrete UI fix (for example
"Gunakan skill ui-radar, uizze-ui, ui-design, dan anti-ui-slop untuk
memperbaiki halaman yang sedang terbuka"), load those requested UIZZE skills,
perform the fix directly, and do not run Superpowers `brainstorming` for
straightforward UI polish unless requirements are ambiguous or it is a new
feature. Still use `systematic-debugging` for bugs and
`verification-before-completion` before claiming done. Never skip explicitly
requested skills.

Repo-specific rules always take precedence, and keep small tasks fast: do not
spin up subagents or git worktrees unless the task justifies it.

## Domain skills (global farmage subset)

These skills are installed globally in `~/.config/opencode/skills/` and load
automatically when their domain matches. Use these boundaries so they do not
overlap:

- `postgres-pro` — PostgreSQL-specific work: PostGIS/spatial SQL, `EXPLAIN
  (ANALYZE, BUFFERS)`, JSONB, extensions, VACUUM/autovacuum, replication, and
  `pg_stat*` monitoring.
- `database-optimizer` — cross-database query/index/schema performance. For a
  purely PostgreSQL slow-query task, prefer `postgres-pro`; load both only when
  the issue also spans MySQL compatibility.
- `devops-engineer` — Docker/Compose, CI/CD, deployment and rollback planning.
  Do not introduce Kubernetes, Terraform, or cloud migrations unless explicitly
  requested; production writes still require user confirmation.
- `websocket-engineer` — realtime chat/presence/location gateway work. Follow
  the existing `sekitar-ws` protocol, auth, and security model first.
- `security-reviewer` — security audit or vulnerability review. Produce a
  read-only report unless the user asks to implement fixes.
- `api-designer` — designing or extending `/api/v1` REST contracts/OpenAPI.
  Follow `docs/SEKITAR_API_V1.md` and existing response/auth conventions; do
  not introduce GraphQL unless requested.

These supplement and never override repository conventions, `AGENTS.md`, or the
Superpowers workflow. For ordinary PHP/CI3 edits with no matching domain, skip
loading them to keep tasks fast.

## Project conventions

- Application code is under `web/application/` (`controllers`, `models`,
  `libraries`, `views`, `config`, `language`); public assets are in
  `web/assets/`. Legacy CI3 migrations are removed. The base schema is
  `database/schema.sql`; release database changes use timestamped SQL files in
  `database/migrations/` and are recorded in `sys_update_migration`.
- Admin views live in `views/admin/<feature>/`; follow adjacent controller/store
  naming and PHP view patterns. Escape output with `html_escape`. Preserve
  tenant scoping and permission checks on every data path.
- New menu manifest entries are not automatically granted to tenants or roles.
  Do not seed `sys_tenant_menu`/`app_role_menu` rows from migrations; let
  administrators assign access through System → Tenant and Role menu access.
- For large datasets, use jQuery UI Autocomplete—not a huge `<select>`,
  `<datalist>`, or browser-only filtering—with tenant/permission-scoped server
  search, minimum query length, bounded results, and keyboard accessibility.
  Load jQuery before jQuery UI.
- For tabular lists, use DataTables; prefer server-side processing, bounded page
  lengths, allow-listed ordering, localized controls, and existing access checks.
  Use System Property as the reference and reuse
  `web/application/libraries/Datatable_server.php` for request parsing, paging,
  ordering, and response envelopes.
- DataTable pagination controls must use icon buttons, never visible
  First/Previous/Next/Last text. Load
  `web/assets/js/admin-datatables.js` after the DataTables vendor script; it
  sets icon defaults and keeps text labels only in `language.aria.paginate`
  for accessibility. Use `window.adminDataTableLanguage(language)` when a view
  defines its own localized language object.
- Action/selection headers must not render a visible label. Use
  `Finance_list_table::action_header($label)`; it keeps the accessible name in
  `aria-label` and adds `data-export-ignore="1"`. CSV/PDF exports must skip
  every column carrying that marker.
- Finance cancellations must go through the approval flow
  (`Finance_cancellation_store`). Never delete posted records: create a linked
  reversal journal and keep the original record visible with status
  `cancelled`.
- Tables that use `Finance_list_table` get the shared horizontal scroll fades
  (`data-table-scroll` plus left/right fade spans). Do not build a separate
  table shell or scroll container for list pages.
- Every new data column in a tabular list must have a corresponding filter in the
  shared filter panel. Action, selection, and other non-data control columns are
  exempt. Map filters by column type:
  - text/code → string search;
  - status/flag/enum → select;
  - date/datetime → date range;
  - number/amount → numeric range or select where appropriate.
  Implement filters server-side so count, page, and filtered totals use the same
  rules. Use `web/application/libraries/Finance_filter_panel.php` for Finance
  lists and its `date_fields` configuration for multiple date columns. When
  adding a column, update the list view, filter panel configuration, controller,
  store, and contract tests together.
- Code inputs: on blur, lowercase and remove whitespace. Name inputs: uppercase
  the first character of each word while preserving the rest of each word's case;
  apply canonicalization before saving when required.
- Disabled/readonly inputs must look muted while remaining readable; do not rely
  on color alone to communicate state.

## Operations menu group

The app is supported from a dedicated **Operasional / Operations** menu group
(`web/application/views/admin/menu_manifest/ops.xml`, controller `Admin_ops`,
routes under `/admin/ops/...`). It contains:

- **Ringkasan** (`sek_overview`) — users, orders, revenue today, pending reviews,
  GPS blocks, AI/push backlog.
- **Pesanan** (`sek_orders`) — chat order list/detail with route flags,
  `destination_reported`, cancel reason; force-cancel requires
  `sek_orders_update`.
- **Lists use the shared server-side DataTables stack**: `finance_filter_panel`
  for filters, `finance_list_table` for the table shell, `datatable_server` for
  the `/data` endpoints, and `assets/js/admin-ops-datatables.js` for the client
  initializer (`adminOpsTable`). Do not hand-roll pagination or plain tables for
  these pages. Every data column needs a matching filter (text, select, range,
  date range, or flag); action HTML is rendered server-side and returned in an
  `actions_html` field. Row actions use the Property-style three-dot menu
  (`assets/js/admin-ops-actions.js`, `data-ops-actions-*`) and page shells copy
  the Property list/form layout (breadcrumb, `text-3xl`/`text-4xl` heading,
  `mb-8` header row, `finance_filter_panel`, `finance_list_table`, sticky form
  footer).
- **Verifikasi Identitas**, **Verifikasi Bisnis**, **Blokir GPS**, **Laporan
  Akun**, **Area**, and **AI Configuration** — moved here from Application on
  request; their routes and access codes are unchanged.
- **Antrean AI** (`sek_ai_queue`) — queue status and retry; retry resets
  `available_at`.
- **Antrean push** (`sek_push_queue`) — failed FCM deliveries and retry.
- **Panggilan** (`sek_calls`) — call history, WebRTC diagnostics
  (`sek_call_debug`) and purge older than N days.
- **Ulasan** (`sek_reviews`) — hide/restore reviews (`hidden_at`); hidden rows are
  excluded from every review list and average in `Sek_review_model`.
- **Media** (`sek_media_admin`) — storage usage, orphan filter, delete only when
  `referenced_count()` is zero.
- **Rilis aplikasi** (`sek_app_release`) — uploads the APK, computes size/sha256
  and rewrites `data/app/latest.json`; PHP limits are raised in
  `docker/php/security.ini` (64M upload / 80M post).
- **Siaran** (`sek_broadcast`) — in-app notification + push to all/personal/
  driver users via `Sek_notifier`.

Every new menu must be added to `ops.xml` (or another group) **and** seeded into
`sys_tenant_menu`, `sys_tenant_menu_access`, `app_role_menu` and
`app_role_menu_access` in a migration, otherwise it never appears in the sidebar.

## Public legal pages

The landing site must keep these pages online and linked from both footers
(`views/pages/footer.php` and `views/welcome_message.php`) and from each other:

- `/terms` — Syarat & Ketentuan
- `/refund` — Kebijakan Pengembalian Dana
- `/product-policy` — Kebijakan Produk & Layanan
- `/privacy` — Kebijakan Privasi

Payment providers review these pages. Keep refund timelines (3–14 business
days), non-refundable channel fees, prohibited products, platform role and
contact addresses accurate when the business changes. Company/legal details
must match the entity that actually operates the service.

## Payments (Duitku)

- Credentials live only in `.env` (`DUITKU_ENV`, `DUITKU_MERCHANT_CODE`,
  `DUITKU_API_KEY`, `DUITKU_CALLBACK_URL`) and are passed to the app container
  by `docker-compose.yml`. Never commit the API key; `.env` stays ignored.
- Public callback: `POST /api/v1/callback` (`Sek_payments::callback`). It
  validates the Duitku HMAC-SHA256 signature (V2 and V1), stores every attempt
  in `sek_payment_event` (including bad signatures), acknowledges unknown
  orders with `200 OK`, and marks the payment paid only once.
- On a paid callback the order gets `payment_status = paid`, an invoice row is
  created and the ledger posts `escrow` debit / `seller_payable` credit.
  `Sek_ledger_model::post()` refuses unbalanced entries.
- Payment intents are created with `POST /api/v1/chat-orders/{id}/pay`
  (requester only, order must be `disetujui`, amount = agreed price). It needs
  the Duitku merchant code and returns `503` until configured.
- No top-up or user-to-user balance: only pay-per-order escrow plus payable
  balances. Do not add stored-value wallets without a BI-licensed partner.
- The CMS **Transaksi** menu (`sek_payments`) lists payments with status,
  channel, order and date filters, and a detail page with the raw callback log
  and ledger entries. Menu rows are seeded in
  `20261204001600_sekitar_payments_menu.sql`.
- **Commission & payouts:** completing a paid order posts
  `seller_payable → platform_revenue` using `sek_fee_rule` (percent + fixed,
  clamped by min/max). Payout requests are created at **user level** (all driver/courier accounts
  combined) from unpaid completed orders (`sek_payout` + `sek_payout_item`), move
  `seller_payable → payout_clearing`, and the CMS **Pencairan** menu
  (`sek_payouts`) marks them paid after the manual transfer
  (`payout_clearing → bank`). Orders switch `payout_status`
  pending → requested → paid. Duitku disbursement is not wired yet; do not
  mark a payout paid before the bank transfer is confirmed.
- **Inactive businesses are hidden from area lists:** `/api/v1/areas/{id}/businesses`
  passes `available_only = TRUE` to `Sek_area_model::businesses()`/`count_businesses()`,
  and the area `business_count` subqueries (map `nearby`, `find`) only count
  accounts with `is_active = 1` and `active_until` in the future. Keep these in
  sync with `account_is_active()`.
- **Security PIN:** stored on the device only (secure storage in the
  Flutter app). The `sek_user.pin_hash` / `pin_set_at` columns are unused and
  must not be used for authentication.

- **Nearby search** (`GET /api/v1/nearby`): the optional `q` parameter matches
  account name, handle, `bio` (description) and address with a case-insensitive
  `LIKE`, sorts by distance and widens the radius cap to 50 km so a keyword can
  find businesses outside the current map area. Without `q` the radius cap stays
  5 km.
- **User locations page** (`/admin/ops/locations`, menu `sek_locations`,
  `Admin_ops::ops_locations`): lists every personal user account with its last GPS position
  (`sek_account_location`), source, mode and update time, plus a Google Maps
  link. Menu rows are seeded in
  `20261205000100_sekitar_locations_menu.sql`.
- **Overview finance cards** (`/admin/ops/overview`, `Admin_ops::finance_summary`):
  show Duitku cash, user balance, payouts in process and commission
  (`duitku − user − payouts`). The Duitku figure comes from the disbursement
  `checkbalance` API only when `DUITKU_DISBURSEMENT_USER_ID`,
  `DUITKU_DISBURSEMENT_EMAIL` and `DUITKU_DISBURSEMENT_SECRET_KEY` are set
  (cached 2 minutes in `web/data/duitku_balance.json`); otherwise it is an
  estimate (`paid payments − paid payouts`) and the badge reads **Estimasi**.
  Never derive the commission locally in a view: it must come from this
  summary so the number matches the ledger.

## Trust & safety (orders, drivers, GPS)

- **Verification consent:** identity submissions record `sek_consent` scope
  `identity`; business verification requires `consent=true` and records scope
  `business` with the submitted policy version. The public `/privacy` page
  (and `/terms`) must stay in sync with the data actually collected: identity
  and vehicle documents, AI pre-screening, retention (90/30/180 days), audit,
  GPS anti-spoof and the 24-hour block. Bump `Sek_identity_model::POLICY_VERSION`
  when the policy changes.
- **Business verification is separate from identity verification.** A personal
  identity approval only verifies the person's personal accounts; every business
  account needs its own approval. Requirements are per business type in
  `Sek_account_model::business_verify_requirements()`; drivers/couriers
  (`kind = vehicle`) submit `stnk_media_id`, `vehicle_photo_media_id` (plate
  visible) and `vehicle_selfie_media_id` through
  `POST /api/v1/accounts/{id}/business-verification`. New business types only
  add an entry there (plus their document columns and AI reviewer branch); the
  endpoint, worker, CMS list and badge logic are already generic. The CMS list
  shows every non-personal account that has submitted, not just drivers. The plate must equal
  `sek_account.vehicle_plate`, the owner must already be identity-verified, and
  the worker (`business_verification` job) runs the AI reviewer. AI approves at
  confidence ≥ 0.6; rejects only a clear mismatch at ≥ 0.75 without
  `manual_review`; a clear mismatch or unreadable/missing document is rejected
  immediately (confidence ≥ 0.75, `manual_review` ignored) and the user may
  resubmit right away — never block the account for a failed submission.
  Everything else stays pending for the CMS review at
  `/admin/application/verification/business` (sidebar menu **Verifikasi Bisnis**,
  code `sek_business_verification`; seed the tenant/role menu rows in the
  migration whenever the manifest gains a menu).
- **Badge colour comes from `verified` only.** `Sek_api_base::account_verified()`
  is the single source: personal accounts use the owner's identity status,
  business accounts use `business_verify_status = 'approved'`. Never compute the
  badge from `verified_at` directly in a controller or view. Unapproved business
  accounts are blue, approved ones green.
- **Distances are server-side.** `Sek_route_model` asks the configured OSRM base
  URL (`sek_ai_config.route_url`, public OSRM by default) and stores
  `distance_m`/`duration_s`. Client values are ignored; on router failure the
  model falls back to Haversine × 1.35 at 25 km/h.
- **Fake GPS:** presence with `mock_location=true`, or a jump faster than
  55 m/s, sets `location_suspect` on the account. Driver/courier accounts also
  get `location_block_until = now + 24 h` and cannot create/accept chat orders
  until it expires. Admins review and lift blocks at
  `/admin/application/gps-blocks` (menu `sek_gps_blocks`); every clear is logged.
- **Business document privacy:** opening STNK/vehicle/selfie in the CMS records
  a `media_viewed` event in `sek_account_trust_event`, together with
  `approved`/`rejected`/`gps_block_cleared`. Documents are purged after 90 days
  (approved), 30 (rejected) or 180 (pending) by `sek_maintenance purge`
  (`Sek_trust_model::purge_business_documents()`); the status and badge stay.
- **Order coordinates:** `start_mode=current` must be within 500 m of the
  requester's fresh server-side location (presence or location row, max 10 min
  old) or the order is rejected (`start_point_far`). The app-sent distance is
  compared with the server route; a >20% difference sets `route_mismatch` and
  the driver app shows a warning. Drivers can report a destination that does
  not match (`POST /chat-orders/{id}/destination-report`): the order is
  cancelled, `destination_reported` is set and the requester's
  `destination_mismatch_count` increases.

## Calls (Jitsi)

- Direct calls live in `sek_call` (scope `direct`) and ring via WS
  `/publish-user` + FCM data messages; group calls (scope `group`) only expose
  an `active_call` marker on the conversation and never ring.
- JWT tokens are minted by `Sek_jitsi` from `SEKITAR_JITSI_*` env (server
  `https://jitsi.ckamal.com`). Never commit the secret.
- `tools/push_worker.php` expires unanswered calls after 45s and abandoned
  group calls after 4h.
