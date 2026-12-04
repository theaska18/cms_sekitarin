# PostgreSQL staging (Sekitarin)

PostgreSQL 16 + PostGIS runs **next to MySQL**. Production keeps using MySQL
(`cms_sekitarin_app` / `cms_sekitarin_db`) until the PostgreSQL instance is
verified.

## Containers

| Service | Container | Host port |
| --- | --- | --- |
| `cms-pg` | `cms_sekitarin_pg` | `127.0.0.1:5434` |
| `cms-app-pg` | `cms_sekitarin_app_pg` | `127.0.0.1:8089` |
| `sekitar-ws-pg` | `cms_sekitarin_ws_pg` | `127.0.0.1:8091` |
| `sekitar-push-pg` | `cms_sekitarin_push_pg` | — |
| `sekitar-backup-pg` | `cms_sekitarin_backup_pg` | — |

Environment values live in `.env` (`CMS_PG_NAME`, `CMS_PG_USER`,
`CMS_PG_PASSWORD`).

## First-time setup

```bash
docker compose up -d cms-pg
docker exec -i cms_sekitarin_pg psql -U "$CMS_PG_USER" -d "$CMS_PG_NAME" \
  -v ON_ERROR_STOP=1 < database/postgres/schema.sql
docker exec -i cms_sekitarin_pg psql -U "$CMS_PG_USER" -d "$CMS_PG_NAME" \
  -v ON_ERROR_STOP=1 < database/postgres/compat.sql
```

Generate the schema after intentional schema changes:

```bash
python3 tools/mysql_to_postgres.py --schema-only
```

Copy MySQL data into PostgreSQL (staging only; `--reset` drops the schema):

```bash
python3 tools/mysql_to_postgres.py --reset --import
```

Then start the staging app and WebSocket gateway:

```bash
docker compose up -d cms-app-pg sekitar-ws-pg
```

The staging app is at <http://localhost:8089>. MySQL is untouched.

## Compatibility notes

- `database/postgres/compat.sql` emulates the MySQL functions still used by the
  models: `UTC_TIMESTAMP()`, `DATE_SUB(...)`, `ST_SRID(POINT(...),4326)` and
  `ST_Distance_Sphere(...)`.
- MySQL stores SRID 4326 with latitude first; PostGIS stores longitude first.
  `application/helpers/geo_sql_helper.php` keeps `ST_X`/`ST_Y` aliases correct on
  both databases and `Sek_area_model::polygon_wkt()` writes the right WKT order.
- `tinyint(1)` is migrated as `smallint` (0/1) so existing PHP checks keep
  working. MySQL `enum` columns become `varchar` + `CHECK`.
- Shared SQL must stay portable. Use the helpers in
  `application/helpers/geo_sql_helper.php`: `db_group_concat()`,
  `db_month_expr()`, `db_age_years_expr()`, `db_column_definitions()`,
  `db_upsert_row()` and `db_ago_expr()`. Do not add `GROUP_CONCAT`,
  `DATE_FORMAT`, `TIMESTAMPDIFF`, `SHOW COLUMNS`, `INSERT IGNORE`,
  `ON DUPLICATE KEY` or backtick-quoted identifiers outside a
  `db_is_postgres()` branch.
- Case-insensitive MySQL `LIKE` searches are ported with `LOWER(column)` and
  `mb_strtolower()` input, so account and identity search keep matching on
  PostgreSQL.
- CI3's PostgreSQL driver is patched to return `primary_key` from
  `field_data()`; shared stores use it to detect usable tables.
- The CMS one-click updater (`Update_store`) is MySQL-only and refuses to run on
  PostgreSQL. Apply releases manually on the PostgreSQL stack.
- Push notifications on PostgreSQL use `tools/push_worker_pg.php`; the old
  MySQL push worker is stopped while the public host uses PostgreSQL.

## AI verification migration

`database/postgres/migrations/20261204000200_sekitar_ai_config.sql` creates
`sek_ai_config` and the `sek_verification.ai_*` columns, then seeds the
`sek_ai_config` menu for existing roles and tenants. Apply it before deploying
the CMS code:

```bash
docker exec -i cms_sekitarin_pg psql -U "$CMS_PG_USER" -d "$CMS_PG_NAME" \
  -v ON_ERROR_STOP=1 < database/postgres/migrations/20261204000200_sekitar_ai_config.sql
```

## AI job queue

Migration `20261204000500_sekitar_ai_jobs.sql` creates `sek_job_queue` and adds
`sek_area_report.ai_*`. The worker is `sekitar-ai-pg`:

```bash
docker compose up -d sekitar-ai-pg
docker logs -f cms_sekitarin_ai_pg
```

It runs `php /var/www/html/index.php sek_ai_worker run` and processes
`identity_verification` and `area_report` jobs. Verification submissions return
immediately with `ai_status=queued`; the worker applies the AI result and sends
the push notification.

## Cutover status (2026-12-04)

- The public host serves PostgreSQL: `cms-app-pg` (8089) and `sekitar-ws`
  (8090). `sekitar-push-pg` handles FCM and call expiry.
- MySQL is quarantined, not deleted: `cms_sekitarin_app` is stopped and
  `cms_sekitarin_db` keeps the data volume. The `cms-app`, `cms-db` and
  `sekitar-push` services carry the `legacy-mysql` profile, so a plain
  `docker compose up -d` never starts them.
- A final logical dump is stored at
  `database_backup/mysql-final-*.sql.gz` (written just before the old app was
  stopped). Keep it and the `db_data` volume for at least 30 days.
- The host cron for privacy maintenance now runs on the PostgreSQL app:
  `docker exec cms_sekitarin_app_pg php /var/www/html/index.php sek_maintenance purge`.
- Rollback: `docker compose --profile legacy-mysql up -d cms-db cms-app`, point
  `sekitarin.ckamal.com` back to port 8088, and restart `sekitar-push` (MySQL)
  while stopping `sekitar-push-pg`.
- Verified on 2026-12-04 against a restored copy (`cmsdb_sekitarin_qa`):
  `pg_restore` completed with 113 tables and PostGIS 3.4 intact, then register,
  media upload/get/delete, identity verification submit/withdraw, direct call
  (ringing ack, heartbeat, answer, end), chat message + reaction +
  delivered/read, chat order create/offer/accept/finish/rate, CMS finance
  create + CSV export all succeeded. A post-cutover dump is stored as
  `database_backup/pg/sekitarin-postcut-*.dump`.
