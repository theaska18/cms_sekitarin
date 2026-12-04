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

/** GROUP_CONCAT/string_agg with optional order. */
function db_group_concat($expr, $separator = "','", $order_by = NULL)
{
    if (db_is_postgres()) {
        return 'string_agg(' . $expr . ', ' . $separator
            . ($order_by !== NULL ? ' ORDER BY ' . $order_by : '') . ')';
    }
    return 'GROUP_CONCAT(' . $expr
        . ($order_by !== NULL ? ' ORDER BY ' . $order_by : '')
        . ' SEPARATOR ' . $separator . ')';
}

/** Year-month expression used by finance period reports. */
function db_month_expr($column)
{
    return db_is_postgres()
        ? "to_char(" . $column . ", 'YYYY-MM')"
        : 'DATE_FORMAT(' . $column . ',"%Y-%m")';
}

/** Age in whole years from a date column (HR filters). */
function db_age_years_expr($column)
{
    return db_is_postgres()
        ? 'EXTRACT(YEAR FROM age(current_date, ' . $column . '))'
        : 'TIMESTAMPDIFF(YEAR, ' . $column . ', CURDATE())';
}

/**
 * Column definitions with MySQL SHOW FULL COLUMNS keys (Field, Type, Null,
 * Default, Extra) for both drivers, so schema probes keep working on Postgres.
 */
function db_column_definitions($table)
{
    $CI =& get_instance();
    $out = array();
    if (!db_is_postgres()) {
        $query = $CI->db->query('SHOW FULL COLUMNS FROM `' . $table . '`');
        if ($query === FALSE) {
            return array();
        }
        foreach ($query->result_array() as $row) {
            $out[$row['Field']] = $row;
        }
        return $out;
    }
    $sql = 'SELECT c.column_name, c.is_nullable, c.column_default, c.is_identity, c.data_type,'
        . ' c.character_maximum_length, c.numeric_precision'
        . ' FROM information_schema.columns c'
        . ' WHERE c.table_schema = current_schema() AND c.table_name = ?'
        . ' ORDER BY c.ordinal_position';
    $query = $CI->db->query($sql, array($table));
    if ($query === FALSE) {
        return array();
    }
    foreach ($query->result_array() as $row) {
        $type = (string) $row['data_type'];
        if ($type === 'character varying') {
            $type = 'varchar(' . (int) $row['character_maximum_length'] . ')';
        } elseif ($type === 'character') {
            $type = 'char(' . (int) $row['character_maximum_length'] . ')';
        } elseif (in_array($type, array('integer', 'bigint', 'smallint'), TRUE)) {
            $type = $type . '(' . (int) $row['numeric_precision'] . ')';
        }
        $auto = strtoupper((string) $row['is_identity']) === 'YES'
            || stripos((string) $row['column_default'], 'nextval(') !== FALSE;
        $out[$row['column_name']] = array(
            'Field' => $row['column_name'],
            'Type' => $type,
            'Null' => strtoupper((string) $row['is_nullable']) === 'YES' ? 'YES' : 'NO',
            'Default' => $row['column_default'],
            'Extra' => $auto ? 'auto_increment' : '',
        );
    }
    return $out;
}
