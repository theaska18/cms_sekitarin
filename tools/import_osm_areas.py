#!/usr/bin/env python3
"""Import Indonesian mall/market footprints from OpenStreetMap as Sekitar areas.

Usage:
    python3 tools/import_osm_areas.py --dry-run --cities Bandung
    python3 tools/import_osm_areas.py --cities Bandung,Jakarta

The script is intentionally conservative: it keeps named, closed footprints of a
reasonable size, refreshes the administrative names with Photon, and skips
anything that would duplicate or overlap an existing area.
"""

from __future__ import annotations

import argparse
import json
import math
import os
import subprocess
import sys
import time
import urllib.parse
import urllib.request

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
UA = "SekitarinAreaImporter/1.0 (https://sekitarin.ckamal.com)"
OVERPASS_ENDPOINTS = [
    "https://maps.mail.ru/osm/tools/overpass/api/interpreter",
    "https://overpass-api.de/api/interpreter",
    "https://overpass.kumi.systems/api/interpreter",
]

# name, region, city, south, west, north, east
CITIES = {
    "Jakarta": ("DKI Jakarta", "Jakarta", -6.37, 106.68, -6.08, 106.98),
    "Bandung": ("Jawa Barat", "Bandung", -6.98, 107.55, -6.85, 107.70),
    "Surabaya": ("Jawa Timur", "Surabaya", -7.35, 112.60, -7.15, 112.85),
    "Medan": ("Sumatera Utara", "Medan", 3.50, 98.60, 3.70, 98.75),
    "Semarang": ("Jawa Tengah", "Semarang", -7.10, 110.33, -6.93, 110.50),
    "Yogyakarta": ("DI Yogyakarta", "Yogyakarta", -7.85, 110.32, -7.74, 110.45),
    "Makassar": ("Sulawesi Selatan", "Makassar", -5.20, 119.38, -5.08, 119.50),
    "Denpasar": ("Bali", "Denpasar", -8.72, 115.18, -8.60, 115.28),
    "Palembang": ("Sumatera Selatan", "Palembang", -3.05, 104.70, -2.93, 104.82),
    "Tangerang": ("Banten", "Tangerang", -6.25, 106.60, -6.13, 106.72),
    "Bekasi": ("Jawa Barat", "Bekasi", -6.30, 106.95, -6.18, 107.05),
    "Bogor": ("Jawa Barat", "Bogor", -6.65, 106.75, -6.55, 106.85),
    "Malang": ("Jawa Timur", "Malang", -8.02, 112.58, -7.92, 112.68),
    "Surakarta": ("Jawa Tengah", "Surakarta", -7.60, 110.78, -7.52, 110.88),
    "Batam": ("Kepulauan Riau", "Batam", 1.05, 103.95, 1.18, 104.08),
    "Padang": ("Sumatera Barat", "Padang", -0.98, 100.32, -0.88, 100.43),
    "Manado": ("Sulawesi Utara", "Manado", 1.44, 124.80, 1.52, 124.90),
    "Balikpapan": ("Kalimantan Timur", "Balikpapan", -1.32, 116.78, -1.18, 116.92),
    "Pekanbaru": ("Riau", "Pekanbaru", 0.45, 101.40, 0.58, 101.50),
    "Banjarmasin": ("Kalimantan Selatan", "Banjarmasin", -3.36, 114.55, -3.27, 114.65),
}

MALL_PER_CITY = 12
MARKET_PER_CITY = 6
GENERIC_NAMES = {
    "mall", "pasar", "pasar makanan", "pasar baru", "plaza", "supermarket",
    "shopping center", "shopping centre", "pertokoan", "toko", "market", "kios", "pujasera",
}


def http_json(url: str, *, data: bytes | None = None, timeout: int = 90):
    req = urllib.request.Request(url, data=data, headers={"User-Agent": UA})
    if data is not None:
        req.add_header("Content-Type", "application/x-www-form-urlencoded")
    with urllib.request.urlopen(req, timeout=timeout) as response:
        return json.loads(response.read().decode("utf-8"))


def overpass(city: str) -> list[dict]:
    _, _, south, west, north, east = CITIES[city]
    bbox = f"({south},{west},{north},{east})"
    query = (
        "[out:json][timeout:90];("
        f'way["shop"="mall"]{bbox};'
        f'way["amenity"="marketplace"]{bbox};'
        ");out tags geom;"
    )
    last_error = None
    for attempt in range(2):
        for endpoint in OVERPASS_ENDPOINTS:
            try:
                result = subprocess.run(
                    [
                        "curl", "-sS", "--max-time", "120", "-A", UA,
                        "-X", "POST", "--data-urlencode", f"data={query}", endpoint,
                    ],
                    capture_output=True, text=True,
                )
                if result.returncode != 0:
                    raise RuntimeError(result.stderr.strip() or "curl failed")
                if not result.stdout.lstrip().startswith("{"):
                    raise RuntimeError(result.stdout.strip()[:80] or "empty response")
                payload = json.loads(result.stdout)
                return payload.get("elements", [])
            except Exception as error:  # noqa: BLE001 - best effort import
                last_error = error
                time.sleep(3)
        time.sleep(8)
    print(f"  ! Overpass failed for {city}: {last_error}")
    return []


def ring_area_m2(ring: list[tuple[float, float]]) -> float:
    if len(ring) < 4:
        return 0.0
    lat0 = sum(p[0] for p in ring) / len(ring)
    scale = 111320.0 * math.cos(math.radians(lat0))
    total = 0.0
    for index in range(len(ring) - 1):
        lat1, lng1 = ring[index]
        lat2, lng2 = ring[index + 1]
        total += (lng1 * scale) * (lat2 * 111320.0) - (lng2 * scale) * (lat1 * 111320.0)
    return abs(total) / 2.0


def centroid(ring: list[tuple[float, float]]) -> tuple[float, float]:
    lat = sum(p[0] for p in ring[:-1]) / max(1, len(ring) - 1)
    lng = sum(p[1] for p in ring[:-1]) / max(1, len(ring) - 1)
    return lat, lng


def clean_name(tags: dict) -> str:
    name = (tags.get("name") or tags.get("name:en") or "").strip()
    name = " ".join(name.split())
    if len(name) < 4 or name.lower() in GENERIC_NAMES:
        return ""
    return name[:120]


def collect(city: str) -> list[dict]:
    region, city_name, *_ = CITIES[city]
    elements = overpass(city)
    malls: list[dict] = []
    markets: list[dict] = []
    for element in elements:
        tags = element.get("tags") or {}
        geometry = element.get("geometry") or []
        if len(geometry) < 4:
            continue
        name = clean_name(tags)
        if not name:
            continue
        ring = [(float(p["lat"]), float(p["lon"])) for p in geometry]
        if ring[0] != ring[-1]:
            ring.append(ring[0])
        area = ring_area_m2(ring)
        if area < 250 or area > 300000:
            continue
        entry = {
            "name": name,
            "ring": ring,
            "area": area,
            "city": city_name,
            "region": region,
            "district_hint": (tags.get("addr:district") or tags.get("addr:suburb")
                              or tags.get("addr:city_district") or "").strip(),
            "kind": "mall" if tags.get("shop") == "mall" else "market",
            "osm": f'{element.get("type")}/{element.get("id")}',
        }
        (malls if entry["kind"] == "mall" else markets).append(entry)
    malls.sort(key=lambda item: item["area"], reverse=True)
    markets.sort(key=lambda item: item["area"], reverse=True)
    return malls[:MALL_PER_CITY] + markets[:MARKET_PER_CITY]


_photon_cache: dict[str, dict] = {}


def photon_admin(lat: float, lng: float) -> dict:
    key = f"{round(lat, 3)}:{round(lng, 3)}"
    if key in _photon_cache:
        return _photon_cache[key]
    admin = {}
    try:
        url = (
            "https://photon.komoot.io/reverse?lat="
            + urllib.parse.quote(f"{lat:.5f}")
            + "&lon="
            + urllib.parse.quote(f"{lng:.5f}")
        )
        payload = http_json(url, timeout=8)
        props = ((payload.get("features") or [{}])[0].get("properties") or {})
        admin = {
            "country_name": (props.get("country") or "").strip(),
            "country_code": (props.get("countrycode") or "").strip().upper(),
            "region_name": (props.get("state") or "").strip(),
            "city_name": (props.get("city") or props.get("town")
                          or props.get("municipality") or props.get("county") or "").strip(),
            "district_name": (props.get("district") or props.get("locality")
                              or props.get("suburb") or "").strip(),
        }
    except Exception:  # noqa: BLE001 - optional enrichment
        admin = {}
    _photon_cache[key] = admin
    return admin


def sql_quote(value: str) -> str:
    return "'" + value.replace("\\", "\\\\").replace("'", "''") + "'"


def mysql(sql: str) -> str:
    env = {}
    with open(os.path.join(ROOT, ".env"), "r", encoding="utf-8") as handle:
        for line in handle:
            line = line.strip()
            if not line or line.startswith("#") or "=" not in line:
                continue
            key, value = line.split("=", 1)
            env[key.strip()] = value.strip()
    db = env.get("CMS_DB_NAME", "cmsdb_sekitarin")
    user = env.get("CMS_DB_USER", "cmsuser_sekitarin")
    password = env.get("CMS_DB_PASSWORD", "")
    command = [
        "docker", "exec", "-i", "cms_sekitarin_db",
        "mysql", f"-u{user}", f"-p{password}", db, "-N", "-B",
    ]
    result = subprocess.run(command, input=sql, text=True, capture_output=True)
    if result.returncode != 0:
        raise RuntimeError(result.stderr.strip() or "mysql failed")
    return result.stdout.strip()


def insert_area(entry: dict, admin: dict, dry_run: bool) -> bool:
    ring = entry["ring"]
    wkt = "POLYGON((" + ",".join(f"{lat:.7f} {lng:.7f}" for lat, lng in ring) + "))"
    lat, lng = centroid(ring)
    lats = [p[0] for p in ring]
    lngs = [p[1] for p in ring]
    sql = (
        "SET @g = ST_GeomFromText(" + sql_quote(wkt) + ", 4326);\n"
        "SET @a = ST_SRID(POINT(" + f"{lng:.7f}, {lat:.7f}" + "), 4326);\n"
        "INSERT INTO sek_area (name, type, polygon, anchor, anchor_mode, "
        "min_lat, max_lat, min_lng, max_lng, country_name, country_code, "
        "region_name, city_name, district_name, status, created_by, created_at, updated_at)\n"
        "SELECT " + ", ".join([
            sql_quote(entry["name"]),
            sql_quote("building"),
            "@g", "@a", sql_quote("auto"),
            f"{min(lats):.7f}", f"{max(lats):.7f}", f"{min(lngs):.7f}", f"{max(lngs):.7f}",
            sql_quote("Indonesia"),
            sql_quote("ID"),
            sql_quote(entry["region"]),
            sql_quote(entry["city"]),
            (sql_quote(admin.get("district_name") or entry["district_hint"]) if (admin.get("district_name") or entry["district_hint"]) else "NULL"),
            sql_quote("active"), "NULL", "UTC_TIMESTAMP()", "UTC_TIMESTAMP()",
        ]) + " FROM DUAL\n"
        "WHERE NOT EXISTS (\n"
        "  SELECT 1 FROM sek_area e WHERE e.status = 'active' AND (\n"
        "    ST_Overlaps(e.polygon, @g) OR ST_Contains(e.polygon, @g) OR ST_Contains(@g, e.polygon)\n"
        "    OR ST_Distance_Sphere(e.anchor, @a) < 40\n"
        "    OR (LOWER(e.name) = LOWER(" + sql_quote(entry["name"]) + ")\n"
        "        AND ST_Distance_Sphere(e.anchor, @a) < 500)\n"
        "  )\n"
        ");\n"
        "SELECT ROW_COUNT();\n"
    )
    if dry_run:
        return True
    try:
        output = mysql(sql)
    except RuntimeError as error:
        print(f"    ! {entry['name']}: {error}")
        return False
    return output.strip().endswith("1")


def main() -> int:
    parser = argparse.ArgumentParser()
    parser.add_argument("--cities", default=",".join(CITIES.keys()))
    parser.add_argument("--dry-run", action="store_true")
    parser.add_argument("--no-photon", action="store_true")
    args = parser.parse_args()
    selected = [c.strip() for c in args.cities.split(",") if c.strip() in CITIES]
    if not selected:
        print("No known cities selected.")
        return 1
    total = inserted = skipped = 0
    for city in selected:
        print(f"[{city}] fetching OSM…", flush=True)
        entries = collect(city)
        print(f"[{city}] {len(entries)} candidates", flush=True)
        for entry in entries:
            total += 1
            admin = {}
            if not args.no_photon:
                lat, lng = centroid(entry["ring"])
                admin = photon_admin(lat, lng)
                time.sleep(0.15)
            if insert_area(entry, admin, args.dry_run):
                inserted += 1
                print(f"  + {entry['name']} ({entry['area']:.0f} m²)", flush=True)
            else:
                skipped += 1
                print(f"  - skip {entry['name']} (duplicate/overlap)", flush=True)
        time.sleep(2)
    print(f"Done: {inserted} inserted, {skipped} skipped, {total} candidates.")
    return 0


if __name__ == "__main__":
    sys.exit(main())
