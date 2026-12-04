<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Spatial SQL helpers that keep the same models working on MySQL and PostGIS. */

function db_is_postgres()
{
    $CI =& get_instance();
    return isset($CI->db) && is_object($CI->db) && $CI->db->dbdriver === 'postgre';
}

/** Latitude expression. MySQL SRID 4326 stores latitude first; PostGIS longitude first. */
function geo_lat_expr($column)
{
    return db_is_postgres() ? 'ST_Y(' . $column . ')' : 'ST_X(' . $column . ')';
}

function geo_lng_expr($column)
{
    return db_is_postgres() ? 'ST_X(' . $column . ')' : 'ST_Y(' . $column . ')';
}

/** SQL expression for "now minus N seconds/minutes/hours/days" (UTC). */
function db_ago_expr($amount, $unit)
{
    $amount = max(0, (int) $amount);
    $unit = strtoupper((string) $unit);
    if (db_is_postgres()) {
        $map = array('SECOND' => 'seconds', 'MINUTE' => 'minutes', 'HOUR' => 'hours', 'DAY' => 'days');
        $pg_unit = isset($map[$unit]) ? $map[$unit] : strtolower($unit);
        return "(utc_timestamp() - interval '" . $amount . ' ' . $pg_unit . "')";
    }
    return 'DATE_SUB(UTC_TIMESTAMP(), INTERVAL ' . $amount . ' ' . $unit . ')';
}

/** Portable upsert used for caches and per-user flags. */
function db_upsert_row($table, array $data, array $keys)
{
    $CI =& get_instance();
    if (!db_is_postgres()) {
        return $CI->db->replace($table, $data);
    }
    $where = array();
    foreach ($keys as $key) {
        $where[$key] = $data[$key];
    }
    $CI->db->where($where)->delete($table);
    return $CI->db->insert($table, $data);
}
