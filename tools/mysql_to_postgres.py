#!/usr/bin/env python3
"""Convert the Sekitarin MySQL schema and data into the new PostgreSQL container.

Reads MySQL through the running `cms_sekitarin_db` container and writes the
PostgreSQL schema to database/postgres/schema.sql. Data import uses per-row
JSON (safe for tabs/newlines) and PostGIS GeoJSON, then creates FK constraints
and resets identity sequences.

Usage:
    python3 tools/mysql_to_postgres.py --schema-only
    python3 tools/mysql_to_postgres.py --reset --import
"""

from __future__ import annotations

import argparse
import json
import os
import re
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
MYSQL_CONTAINER = "cms_sekitarin_db"
PG_CONTAINER = "cms_sekitarin_pg"
OUT_DIR = os.path.join(ROOT, "database", "postgres")


def env() -> dict:
    values = {}
    with open(os.path.join(ROOT, ".env"), "r", encoding="utf-8") as handle:
        for line in handle:
            line = line.strip()
            if line and not line.startswith("#") and "=" in line:
                key, value = line.split("=", 1)
                values[key.strip()] = value.strip()
    return values


ENV = env()


def mysql_query(sql: str) -> list[list[str]]:
    command = [
        "docker", "exec", "-i", MYSQL_CONTAINER, "mysql",
        "--default-character-set=utf8mb4",
        "-u" + ENV["CMS_DB_USER"], "-p" + ENV["CMS_DB_PASSWORD"],
        ENV["CMS_DB_NAME"], "--batch", "--raw", "--skip-column-names",
    ]
    result = subprocess.run(command, input=sql, text=True, capture_output=True)
    if result.returncode != 0:
        raise RuntimeError(result.stderr.strip() or "mysql failed")
    rows = []
    for line in result.stdout.splitlines():
        rows.append(line.split("\t"))
    return rows


def psql(sql: str) -> str:
    command = [
        "docker", "exec", "-i", PG_CONTAINER, "psql",
        "-U", ENV.get("CMS_PG_USER", "cmsuser_sekitarin"),
        "-d", ENV.get("CMS_PG_NAME", "cmsdb_sekitarin"),
        "-v", "ON_ERROR_STOP=1", "-q", "-X",
    ]
    result = subprocess.run(command, input=sql, text=True, capture_output=True)
    if result.returncode != 0:
        raise RuntimeError(result.stderr.strip() or "psql failed")
    return result.stdout


def q(name: str) -> str:
    return '"' + name.replace('"', '""') + '"'


def mq(name: str) -> str:
    return '`' + str(name).replace('`', '``') + '`'


def pg_name(name: str) -> str:
    """PostgreSQL identifiers are limited to 63 bytes; shorten with a hash."""
    raw = str(name)
    if len(raw.encode("utf-8")) <= 63:
        return raw
    import hashlib
    digest = hashlib.sha1(raw.encode("utf-8")).hexdigest()[:8]
    base = raw.encode("utf-8")[:54].decode("utf-8", errors="ignore")
    return base + "_" + digest


def sql_literal(value: str | None) -> str:
    if value is None or value == "NULL":
        return "NULL"
    return "'" + value.replace("'", "''") + "'"


def pg_type(row: dict) -> str:
    data = row["data_type"]
    ctype = row["column_type"]
    if data in ("tinyint", "smallint", "mediumint"):
        return "smallint"
    if data == "int":
        return "integer"
    if data == "bigint":
        return "bigint"
    if data == "decimal":
        precision = row["numeric_precision"] or 10
        scale = row["numeric_scale"] or 0
        return f"numeric({precision},{scale})"
    if data == "varchar":
        length = int(row["char_len"] or 255)
        return f"varchar({length})" if length <= 100000 else "text"
    if data == "char":
        return f"char({int(row['char_len'] or 1)})"
    if data == "enum":
        return f"varchar({max(1, int(row['enum_max'] or 1))})"
    if data in ("text", "tinytext", "mediumtext", "longtext"):
        return "text"
    if data == "json":
        return "jsonb"
    if data in ("datetime", "timestamp"):
        return "timestamp(0)"
    if data == "date":
        return "date"
    if data == "time":
        return "time"
    if data == "point":
        return "geometry(Point,4326)"
    if data == "polygon":
        return "geometry(Polygon,4326)"
    if data in ("blob", "tinyblob", "mediumblob", "longblob"):
        return "bytea"
    if data == "year":
        return "smallint"
    return "text"


def enum_values(ctype: str) -> list[str]:
    if not ctype.lower().startswith("enum("):
        return []
    values = []
    for match in re.finditer(r"'((?:[^'\\]|\\.|'')*)'", ctype):
        value = match.group(1)
        value = value.replace("''", "'").replace("\\'", "'").replace("\\\\", "\\")
        values.append(value)
    return values


def mysql_default(value: str | None, data_type: str) -> str | None:
    if value is None:
        return None
    lowered = value.lower()
    if lowered in ("null",):
        return None
    if lowered in ("current_timestamp", "current_timestamp()"):
        return "now()"
    if lowered.startswith("'") and lowered.endswith("'"):
        inner = value[1:-1].replace("''", "'").replace("\\'", "'").replace("\\\\", "\\")
        return sql_literal(inner)
    if re.fullmatch(r"-?\d+(\.\d+)?", value):
        return value
    if lowered.startswith("b'"):
        return "1" if value[2:-1] == "1" else "0"
    return sql_literal(value)


def load_columns() -> list[dict]:
    db = ENV["CMS_DB_NAME"]
    rows = mysql_query(
        "SELECT table_name,column_name,data_type,column_type,is_nullable,"
        "column_default,extra,character_maximum_length,numeric_precision,numeric_scale,"
        "generation_expression,ordinal_position "
        f"FROM information_schema.columns WHERE table_schema='{db}' "
        "ORDER BY table_name,ordinal_position;"
    )
    columns = []
    for row in rows:
        if len(row) < 12:
            continue
        enum_vals = enum_values(row[3]) if row[2] == "enum" else []
        columns.append({
            "table": row[0],
            "name": row[1],
            "data_type": row[2],
            "column_type": row[3],
            "enum_max": max([len(v) for v in enum_vals] or [1]),
            "nullable": row[4] == "YES",
            "default": None if row[5] == "NULL" else row[5],
            "extra": row[6],
            "char_len": row[7],
            "numeric_precision": row[8],
            "numeric_scale": row[9],
            "generation": row[10],
            "position": int(row[11]),
        })
    return columns


def load_indexes() -> dict:
    db = ENV["CMS_DB_NAME"]
    rows = mysql_query(
        "SELECT table_name,index_name,non_unique,seq_in_index,column_name,index_type "
        f"FROM information_schema.statistics WHERE table_schema='{db}' "
        "ORDER BY table_name,index_name,seq_in_index;"
    )
    indexes: dict[tuple[str, str], dict] = {}
    for row in rows:
        if len(row) < 6:
            continue
        table, name, non_unique, seq, column, index_type = row[:6]
        key = (table, name)
        item = indexes.setdefault(key, {
            "table": table, "name": name, "unique": non_unique == "0",
            "columns": [], "type": index_type,
        })
        item["columns"].append(column)
    return indexes


def load_foreign_keys() -> list[dict]:
    db = ENV["CMS_DB_NAME"]
    rows = mysql_query(
        "SELECT k.constraint_name,k.table_name,k.column_name,"
        "k.referenced_table_name,k.referenced_column_name,"
        "r.delete_rule,r.update_rule,k.ordinal_position "
        "FROM information_schema.key_column_usage k "
        "JOIN information_schema.referential_constraints r "
        "ON r.constraint_schema=k.constraint_schema "
        "AND r.constraint_name=k.constraint_name "
        f"WHERE k.table_schema='{db}' AND k.referenced_table_name IS NOT NULL "
        "ORDER BY k.table_name,k.constraint_name,k.ordinal_position;"
    )
    fks: dict[tuple[str, str], dict] = {}
    for row in rows:
        if len(row) < 8:
            continue
        name, table, column, ref_table, ref_column, delete_rule, update_rule, position = row[:8]
        key = (table, name)
        item = fks.setdefault(key, {
            "name": name, "table": table, "ref_table": ref_table,
            "delete": delete_rule, "update": update_rule, "columns": [], "ref_columns": [],
        })
        item["columns"].append(column)
        item["ref_columns"].append(ref_column)
    return list(fks.values())


def build_schema(columns: list[dict], indexes: dict, fks: list[dict]) -> str:
    tables: dict[str, list[dict]] = {}
    for column in columns:
        tables.setdefault(column["table"], []).append(column)

    lines = [
        "-- PostgreSQL schema for Sekitarin (generated by tools/mysql_to_postgres.py).",
        "SET client_min_messages = warning;",
        "CREATE EXTENSION IF NOT EXISTS postgis;",
        "",
    ]
    for table in sorted(tables):
        parts = []
        identity_columns = []
        for column in tables[table]:
            is_generated = "GENERATED" in (column["extra"] or "").upper()
            is_identity = "auto_increment" in (column["extra"] or "")
            type_sql = pg_type(column)
            if is_identity and type_sql in ("bigint", "integer", "smallint"):
                type_sql += " GENERATED BY DEFAULT AS IDENTITY"
                identity_columns.append(column["name"])
            definition = f"  {q(column['name'])} {type_sql}"
            if is_generated:
                # Generated MySQL columns are stored as plain columns; values are
                # imported explicitly and future writes can still set them.
                pass
            if not column["nullable"] and not is_identity:
                definition += " NOT NULL"
            default = mysql_default(column["default"], column["data_type"])
            if default is not None and not is_identity:
                definition += f" DEFAULT {default}"
            enum = enum_values(column["column_type"])
            if enum:
                quoted = ", ".join(sql_literal(value) for value in enum)
                definition += f" CHECK ({q(column['name'])} IN ({quoted}))"
            parts.append(definition)
        lines.append(f"CREATE TABLE {q(table)} (")
        lines.append(",\n".join(parts))
        lines.append(");")
        lines.append("")

    for (table, name), item in sorted(indexes.items()):
        cols = ", ".join(q(column) for column in item["columns"])
        if name == "PRIMARY":
            lines.append(f"ALTER TABLE {q(table)} ADD CONSTRAINT {q(pg_name(table + '_pkey'))} PRIMARY KEY ({cols});")
        elif item["type"] == "SPATIAL":
            lines.append(f"CREATE INDEX {q(pg_name(table + '_' + name + '_gist'))} ON {q(table)} USING GIST ({cols});")
        elif item["unique"]:
            lines.append(f"ALTER TABLE {q(table)} ADD CONSTRAINT {q(pg_name(table + '_' + name + '_key'))} UNIQUE ({cols});")
        else:
            lines.append(f"CREATE INDEX {q(pg_name(table + '_' + name))} ON {q(table)} ({cols});")
    lines.append("")
    return "\n".join(lines)


def build_constraints(fks: list[dict]) -> str:
    lines = ["-- Foreign keys applied after the data import."]
    for fk in fks:
        cols = ", ".join(q(c) for c in fk["columns"])
        refs = ", ".join(q(c) for c in fk["ref_columns"])
        name = fk["name"]
        lines.append(
            f"ALTER TABLE {q(fk['table'])} ADD CONSTRAINT {q(pg_name(name))} "
            f"FOREIGN KEY ({cols}) REFERENCES {q(fk['ref_table'])} ({refs}) "
            f"ON DELETE {fk['delete']} ON UPDATE {fk['update']};"
        )
    return "\n".join(lines)


def select_expr(column: dict) -> str:
    name = mq(column["name"])
    data = column["data_type"]
    if data in ("point", "polygon"):
        return f"ST_AsGeoJSON({name})"
    if data in ("datetime", "timestamp"):
        return f"DATE_FORMAT({name}, '%Y-%m-%d %H:%i:%s')"
    if data == "date":
        return f"DATE_FORMAT({name}, '%Y-%m-%d')"
    if data == "time":
        return f"TIME_FORMAT({name}, '%H:%i:%s')"
    if data == "decimal":
        return f"CAST({name} AS CHAR)"
    return name


def pg_value(value, column: dict) -> str:
    if value is None:
        return "NULL"
    data = column["data_type"]
    if data in ("point", "polygon"):
        return "ST_SetSRID(ST_GeomFromGeoJSON(" + sql_literal(json.dumps(value)) + "),4326)"
    if data == "json" and isinstance(value, (dict, list)):
        return sql_literal(json.dumps(value, ensure_ascii=False))
    if isinstance(value, bool):
        return "1" if value else "0"
    if isinstance(value, (int, float)):
        return str(value)
    return sql_literal(str(value))


def import_table(table: str, columns: list[dict]) -> int:
    exprs = []
    for column in columns:
        expr = select_expr(column)
        exprs.append("'" + column["name"].replace("'", "''") + "', " + expr)
    sql = "SELECT JSON_OBJECT(" + ", ".join(exprs) + ") FROM " + mq(table) + ";"
    rows = mysql_query(sql)
    total = len(rows)
    if total == 0:
        return 0
    names = [c["name"] for c in columns]
    insert_columns = ", ".join(q(name) for name in names)
    batch = []
    for line in rows:
        if not line or not line[0]:
            continue
        try:
            record = json.loads(line[0])
        except json.JSONDecodeError:
            # Fall back to a single-column raw value (JSON_OBJECT should always work).
            raise
        values = [pg_value(record.get(column["name"]), column) for column in columns]
        batch.append("(" + ", ".join(values) + ")")
        if len(batch) >= 200:
            psql(f"INSERT INTO {q(table)} ({insert_columns}) VALUES " + ",\n".join(batch) + ";")
            batch = []
    if batch:
        psql(f"INSERT INTO {q(table)} ({insert_columns}) VALUES " + ",\n".join(batch) + ";")
    return total


def reset_sequences(columns: list[dict]) -> None:
    statements = []
    for column in columns:
        if "auto_increment" in (column["extra"] or ""):
            table = q(column["table"])
            name = q(column["name"])
            statements.append(
                f"SELECT setval(pg_get_serial_sequence('{q(column['table'])}', '{column['name']}'), "
                f"COALESCE((SELECT MAX({name}) FROM {table}), 1), true);"
            )
    if statements:
        psql("\n".join(statements))


def main() -> int:
    parser = argparse.ArgumentParser()
    parser.add_argument("--schema-only", action="store_true")
    parser.add_argument("--import", dest="do_import", action="store_true")
    parser.add_argument("--reset", action="store_true", help="drop and recreate the public schema (staging only)")
    args = parser.parse_args()

    columns = load_columns()
    indexes = load_indexes()
    fks = load_foreign_keys()
    schema = build_schema(columns, indexes, fks)
    constraints = build_constraints(fks)
    os.makedirs(OUT_DIR, exist_ok=True)
    with open(os.path.join(OUT_DIR, "schema.sql"), "w", encoding="utf-8") as handle:
        handle.write(schema)
    with open(os.path.join(OUT_DIR, "constraints.sql"), "w", encoding="utf-8") as handle:
        handle.write(constraints)
    print(f"schema: {len(columns)} columns, {len(fks)} foreign keys")
    if not args.do_import:
        return 0

    if args.reset:
        psql("DROP SCHEMA public CASCADE; CREATE SCHEMA public; CREATE EXTENSION IF NOT EXISTS postgis;")
    psql(schema)
    compat_path = os.path.join(OUT_DIR, "compat.sql")
    if os.path.isfile(compat_path):
        with open(compat_path, "r", encoding="utf-8") as handle:
            psql(handle.read())
    tables: dict[str, list[dict]] = {}
    for column in columns:
        tables.setdefault(column["table"], []).append(column)
    total = 0
    for table in sorted(tables):
        count = import_table(table, tables[table])
        total += count
        if count:
            print(f"  + {table}: {count}")
    reset_sequences(columns)
    psql(constraints)
    psql("ANALYZE;")
    print(f"imported {total} rows")
    return 0


if __name__ == "__main__":
    sys.exit(main())
