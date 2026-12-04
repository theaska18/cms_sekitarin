-- MySQL compatibility helpers used by the existing CI3 models while the app
-- supports both MySQL (production) and PostgreSQL (staging).
CREATE OR REPLACE FUNCTION utc_timestamp()
RETURNS timestamp LANGUAGE sql STABLE AS $$
    SELECT (now() AT TIME ZONE 'UTC')::timestamp
$$;

CREATE OR REPLACE FUNCTION date_sub(ts timestamp, amount interval)
RETURNS timestamp LANGUAGE sql IMMUTABLE AS $$
    SELECT ts - amount
$$;

-- MySQL POINT(x, y) produces a native point; wrap it into PostGIS geometry.
CREATE OR REPLACE FUNCTION st_srid(p point, srid integer)
RETURNS geometry LANGUAGE sql IMMUTABLE AS $$
    SELECT ST_SetSRID(ST_MakePoint(p[0], p[1]), srid)
$$;

CREATE OR REPLACE FUNCTION st_distance_sphere(a geometry, b geometry)
RETURNS double precision LANGUAGE sql IMMUTABLE AS $$
    SELECT ST_Distance(a::geography, b::geography)
$$;
