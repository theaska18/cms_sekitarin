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
- The push worker still uses MySQL; PostgreSQL staging does not send push
  notifications yet.
