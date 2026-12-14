<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Admin-drawn map areas (buildings / non-administrative zones).
 *
 * A business belongs to at most one active area. Membership is stored on
 * `sek_account.area_id`, so the mobile map only needs a plain column read.
 * `area_locked` marks an administrator override that must survive polygon edits.
 */
class Sek_area_model extends CI_Model
{

    /** SQL fragment: the business subscription is active right now. */
    private function active_business_condition($alias)
    {
        $now = $this->db->escape(gmdate('Y-m-d H:i:s'));
        return $alias . '.is_active = 1 AND (' . $alias . '.active_until IS NULL OR '
            . $alias . '.active_until > ' . $now . ')';
    }

    const TYPE_BUILDING = 'building';
    const TYPE_AREA = 'area';

    public function ready()
    {
        return $this->db->table_exists('sek_area')
            && $this->db->field_exists('area_id', 'sek_account');
    }

    public function types()
    {
        return array(self::TYPE_BUILDING, self::TYPE_AREA);
    }

    public function type_label($type)
    {
        return $type === self::TYPE_AREA ? 'Wilayah' : 'Bangunan';
    }

    /** Build a WKT polygon (lng lat order, closed ring) from [lat, lng] pairs. */
    public function polygon_wkt($points)
    {
        if (!is_array($points) || count($points) < 3) {
            return NULL;
        }
        $coords = array();
        foreach ($points as $point) {
            $lat = isset($point['lat']) ? $point['lat'] : (isset($point[0]) ? $point[0] : NULL);
            $lng = isset($point['lng']) ? $point['lng'] : (isset($point[1]) ? $point[1] : NULL);
            if (!is_numeric($lat) || !is_numeric($lng)) {
                return NULL;
            }
            $lat = (float) $lat;
            $lng = (float) $lng;
            if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                return NULL;
            }
            $coords[] = db_is_postgres()
                ? sprintf('%.7F %.7F', $lng, $lat)
                : sprintf('%.7F %.7F', $lat, $lng);
        }
        $unique = array_unique($coords);
        if (count($unique) < 3) {
            return NULL;
        }
        $coords[] = $coords[0];
        return 'POLYGON((' . implode(',', $coords) . '))';
    }

    /** Bounding box from the same [lat, lng] pairs used for the polygon. */
    public function polygon_bbox($points)
    {
        $lats = array();
        $lngs = array();
        foreach ((array) $points as $point) {
            $lat = isset($point['lat']) ? $point['lat'] : (isset($point[0]) ? $point[0] : NULL);
            $lng = isset($point['lng']) ? $point['lng'] : (isset($point[1]) ? $point[1] : NULL);
            if (!is_numeric($lat) || !is_numeric($lng)) {
                continue;
            }
            $lats[] = (float) $lat;
            $lngs[] = (float) $lng;
        }
        if (!$lats) {
            return NULL;
        }
        return array(
            'min_lat' => min($lats),
            'max_lat' => max($lats),
            'min_lng' => min($lngs),
            'max_lng' => max($lngs),
        );
    }

    /** Returns TRUE when the WKT polygon is geometrically valid and non-empty. */
    public function valid_polygon($wkt)
    {
        if (!is_string($wkt) || $wkt === '') {
            return FALSE;
        }
        $row = $this->db->query(
            'SELECT ST_IsValid(g) AS is_valid, ST_Area(g) AS area FROM '
            . '(SELECT ST_GeomFromText(?, 4326) AS g) x',
            array($wkt)
        )->row_array();
        if (!is_array($row)) {
            return FALSE;
        }
        $valid = $row['is_valid'];
        $is_valid = $valid === TRUE || $valid === 't' || $valid === '1' || $valid === 1;
        return $is_valid && (float) $row['area'] > 0;
    }

    /** Active areas that would collide with the submitted polygon. */
    public function conflicts($wkt, $exclude_id = 0)
    {
        $sql = 'SELECT area_id, name FROM sek_area '
            . 'WHERE status = \'active\' AND area_id <> ? '
            . 'AND (ST_Overlaps(polygon, ST_GeomFromText(?, 4326)) '
            . 'OR ST_Contains(polygon, ST_GeomFromText(?, 4326)) '
            . 'OR ST_Contains(ST_GeomFromText(?, 4326), polygon))';
        return $this->db->query($sql, array((int) $exclude_id, $wkt, $wkt, $wkt))->result_array();
    }

    /** Businesses inside a polygon, used by the live "N businesses" preview. */
    public function preview_businesses($wkt, $limit = 30)
    {
        return $this->db->query(
            'SELECT a.account_id, a.display_name, a.handle, a.type_code, a.avatar_media_id, '
            . geo_lat_expr('l.location') . ' AS lat, ' . geo_lng_expr('l.location') . ' AS lng '
            . 'FROM sek_account a '
            . 'INNER JOIN sek_account_location l ON l.account_id = a.account_id '
            . 'WHERE a.status = \'active\' AND a.type_code <> \'personal\' '
            . 'AND ST_Intersects(ST_GeomFromText(?, 4326), l.location) '
            . 'ORDER BY a.display_name ASC LIMIT ?',
            array($wkt, (int) $limit)
        )->result_array();
    }

    public function preview_count($wkt)
    {
        $row = $this->db->query(
            'SELECT COUNT(*) AS total FROM sek_account a '
            . 'INNER JOIN sek_account_location l ON l.account_id = a.account_id '
            . 'WHERE a.status = \'active\' AND a.type_code <> \'personal\' '
            . 'AND ST_Intersects(ST_GeomFromText(?, 4326), l.location)',
            array($wkt)
        )->row_array();
        return is_array($row) ? (int) $row['total'] : 0;
    }

    public function list_admin($search = '', $type = '', $limit = 50, $offset = 0)
    {
        $sql = 'SELECT a.area_id, a.name, a.type, a.anchor_mode, a.country_name, a.country_code, '
            . 'a.region_name, a.city_name, a.district_name, a.status, a.created_at, a.updated_at, '
            . '(SELECT COUNT(*) FROM sek_account acc WHERE acc.area_id = a.area_id AND acc.status = \'active\' '
            . 'AND acc.type_code NOT LIKE \'driver_%\' AND acc.type_code <> \'courier\' '
            . 'AND acc.location_mode = \'fixed\' AND ' . $this->active_business_condition('acc') . ') AS business_count '
            . 'FROM sek_area a WHERE a.status = \'active\'';
        $params = array();
        if ($search !== '') {
            $sql .= ' AND (a.name LIKE ? OR a.city_name LIKE ? OR a.region_name LIKE ? '
                . 'OR a.country_name LIKE ? OR a.district_name LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if (in_array($type, $this->types(), TRUE)) {
            $sql .= ' AND a.type = ?';
            $params[] = $type;
        }
        $sql .= ' ORDER BY a.updated_at DESC, a.area_id DESC LIMIT ? OFFSET ?';
        $params[] = (int) $limit;
        $params[] = (int) $offset;
        return $this->db->query($sql, $params)->result_array();
    }

    public function count_admin($search = '', $type = '')
    {
        $sql = 'SELECT COUNT(*) AS total FROM sek_area a WHERE a.status = \'active\'';
        $params = array();
        if ($search !== '') {
            $sql .= ' AND a.name LIKE ?';
            $params[] = '%' . $search . '%';
        }
        if (in_array($type, $this->types(), TRUE)) {
            $sql .= ' AND a.type = ?';
            $params[] = $type;
        }
        $row = $this->db->query($sql, $params)->row_array();
        return is_array($row) ? (int) $row['total'] : 0;
    }

    public function find($area_id)
    {
        $row = $this->db->query(
            'SELECT a.*, ST_AsGeoJSON(a.polygon) AS polygon_geojson, '
            . geo_lat_expr('a.anchor') . ' AS anchor_lat, ' . geo_lng_expr('a.anchor') . ' AS anchor_lng, '
            . '(SELECT COUNT(*) FROM sek_account acc WHERE acc.area_id = a.area_id AND acc.status = \'active\' '
            . 'AND acc.type_code NOT LIKE \'driver_%\' AND acc.type_code <> \'courier\' '
            . 'AND acc.location_mode = \'fixed\' AND ' . $this->active_business_condition('acc') . ') AS business_count '
            . 'FROM sek_area a WHERE a.area_id = ? LIMIT 1',
            array((int) $area_id)
        )->row_array();
        return is_array($row) ? $row : NULL;
    }

    /**
     * @param array $data name, type, polygon (WKT), anchor_mode, anchor_lat/lng, bbox
     */
    public function create($data, $admin_user_id = NULL)
    {
        $now = gmdate('Y-m-d H:i:s');
        $bbox = $data['bbox'];
        $manual = $data['anchor_mode'] === 'manual';
        $admin = $this->reverse_geocode(
            ($bbox['min_lat'] + $bbox['max_lat']) / 2,
            ($bbox['min_lng'] + $bbox['max_lng']) / 2
        );
        $has_delivery_fee = $this->db->field_exists('delivery_fee', 'sek_area');
        $this->db->query(
            'INSERT INTO sek_area (name, type, country_name, country_code, region_name, city_name, district_name, '
            . 'polygon, anchor, anchor_mode, min_lat, max_lat, min_lng, max_lng, '
            . ($has_delivery_fee ? 'delivery_fee, ' : '')
            . 'status, created_by, created_at, updated_at) '
            . 'VALUES (?, ?, ?, ?, ?, ?, ?, ST_GeomFromText(?, 4326), '
            . ($manual ? 'ST_SRID(POINT(?, ?), 4326)' : 'NULL') . ', ?, ?, ?, ?, ?, '
            . ($has_delivery_fee ? '?, ' : '')
            . '\'active\', ?, ?, ?)',
            array_merge(
                array(
                    (string) $data['name'],
                    (string) $data['type'],
                    $admin['country_name'],
                    $admin['country_code'],
                    $admin['region_name'],
                    $admin['city_name'],
                    $admin['district_name'],
                    $data['polygon'],
                ),
                $manual
                    ? array((float) $data['anchor_lng'], (float) $data['anchor_lat'])
                    : array(),
                array(
                    (string) $data['anchor_mode'],
                    (float) $bbox['min_lat'],
                    (float) $bbox['max_lat'],
                    (float) $bbox['min_lng'],
                    (float) $bbox['max_lng'],
                ),
                $has_delivery_fee
                    ? array(isset($data['delivery_fee']) && $data['delivery_fee'] !== NULL
                        ? (float) $data['delivery_fee'] : NULL)
                    : array(),
                array(
                    $admin_user_id !== NULL ? (int) $admin_user_id : NULL,
                    $now,
                    $now,
                )
            )
        );
        $area_id = (int) $this->db->insert_id();
        if ($area_id > 0) {
            $this->ensure_anchor($area_id);
            $this->refresh_area($area_id);
        }
        return $area_id;
    }

    public function update($area_id, $data)
    {
        $area_id = (int) $area_id;
        $bbox = $data['bbox'];
        $manual = $data['anchor_mode'] === 'manual';
        $admin = $this->reverse_geocode(
            ($bbox['min_lat'] + $bbox['max_lat']) / 2,
            ($bbox['min_lng'] + $bbox['max_lng']) / 2
        );
        $anchor_sql = $manual ? 'anchor = ST_SRID(POINT(?, ?), 4326), ' : '';
        $has_delivery_fee = $this->db->field_exists('delivery_fee', 'sek_area');
        $delivery_sql = $has_delivery_fee ? 'delivery_fee = ?, ' : '';
        $params = array();
        if ($manual) {
            $params[] = (float) $data['anchor_lng'];
            $params[] = (float) $data['anchor_lat'];
        }
        $params = array_merge($params, array(
            (string) $data['name'],
            (string) $data['type'],
            $admin['country_name'],
            $admin['country_code'],
            $admin['region_name'],
            $admin['city_name'],
            $admin['district_name'],
            $data['polygon'],
            (string) $data['anchor_mode'],
            (float) $bbox['min_lat'],
            (float) $bbox['max_lat'],
            (float) $bbox['min_lng'],
            (float) $bbox['max_lng'],
        ));
        if ($has_delivery_fee) {
            $params[] = isset($data['delivery_fee']) && $data['delivery_fee'] !== NULL
                ? (float) $data['delivery_fee'] : NULL;
        }
        $params[] = gmdate('Y-m-d H:i:s');
        $params[] = $area_id;
        $this->db->query(
            'UPDATE sek_area SET ' . $anchor_sql
            . 'name = ?, type = ?, country_name = ?, country_code = ?, region_name = ?, city_name = ?, district_name = ?, '
            . 'polygon = ST_GeomFromText(?, 4326), anchor_mode = ?, '
            . 'min_lat = ?, max_lat = ?, min_lng = ?, max_lng = ?, '
            . $delivery_sql
            . 'updated_at = ? WHERE area_id = ?',
            $params
        );
        $this->ensure_anchor($area_id);
        $this->refresh_area($area_id);
        return TRUE;
    }

    /** Recompute the anchor when the area is in automatic mode. */
    public function ensure_anchor($area_id)
    {
        $this->db->query(
            'UPDATE sek_area SET anchor = ST_SRID(POINT((min_lng + max_lng) / 2, (min_lat + max_lat) / 2), 4326) '
            . 'WHERE area_id = ? AND anchor_mode = \'auto\'',
            array((int) $area_id)
        );
    }

    /** Delete an area: release every business (FK also nulls, this resets locks). */
    public function delete($area_id)
    {
        $area_id = (int) $area_id;
        $this->db->trans_start();
        $this->db->where('area_id', $area_id)
            ->update('sek_account', array('area_id' => NULL, 'area_locked' => 0, 'area_excluded' => 0));
        $this->db->where('area_id', $area_id)->delete('sek_area');
        $this->db->trans_complete();
        return $this->db->trans_status();
    }

    /** Assign one account to the area containing its stored location. */
    public function assign_account($account_id)
    {
        if (!$this->ready()) {
            return NULL;
        }
        $account_id = (int) $account_id;
        $account = $this->db->select('account_id, type_code, status, area_id, area_locked, area_excluded, location_mode')
            ->where('account_id', $account_id)
            ->limit(1)
            ->get('sek_account')
            ->row_array();
        if (!is_array($account)) {
            return NULL;
        }
        if ((string) $account['type_code'] === 'personal' || (string) $account['status'] !== 'active') {
            return NULL;
        }
        $type_code = (string) $account['type_code'];
        $location_mode = isset($account['location_mode']) ? (string) $account['location_mode'] : 'fixed';
        if (strpos($type_code, 'driver_') === 0 || $type_code === 'courier'
            || $location_mode !== 'fixed') {
            // Driver/courier accounts always keep their own map marker, even
            // when their location is frozen; never group them into an area.
            if ((int) $account['area_id'] > 0 || (int) $account['area_locked'] === 1) {
                $this->db->where('account_id', $account_id)->update('sek_account', array(
                    'area_id' => NULL,
                    'area_locked' => 0,
                ));
            }
            return NULL;
        }
        if ((int) $account['area_excluded'] === 1) {
            if ((int) $account['area_id'] > 0) {
                $this->db->where('account_id', $account_id)->update('sek_account', array('area_id' => NULL));
            }
            return NULL;
        }
        if ((int) $account['area_locked'] === 1) {
            return (int) $account['area_id'] > 0 ? (int) $account['area_id'] : NULL;
        }
        $location = $this->db->select(geo_lat_expr('location') . ' AS lat, ' . geo_lng_expr('location') . ' AS lng')
            ->where('account_id', $account_id)
            ->limit(1)
            ->get('sek_account_location')
            ->row_array();
        $area_id = is_array($location)
            ? $this->containing_area_id((float) $location['lat'], (float) $location['lng'])
            : NULL;
        if ((string) $account['area_id'] !== (string) $area_id) {
            $this->db->where('account_id', $account_id)->update('sek_account', array('area_id' => $area_id));
        }
        return $area_id;
    }

    public function containing_area_id($lat, $lng)
    {
        $row = $this->db->query(
            'SELECT area_id FROM sek_area WHERE status = \'active\' '
            . 'AND ST_Intersects(polygon, ST_SRID(POINT(?, ?), 4326)) '
            . 'ORDER BY ST_Area(polygon) ASC LIMIT 1',
            array((float) $lng, (float) $lat)
        )->row_array();
        return is_array($row) ? (int) $row['area_id'] : NULL;
    }

    /**
     * Re-evaluate every business affected by an area create/edit:
     * - businesses inside the polygon join the area (unless manually locked);
     * - businesses currently in the area but now outside are recalculated.
     */
    public function refresh_area($area_id)
    {
        if (!$this->ready()) {
            return;
        }
        $area_id = (int) $area_id;
        $inside = $this->db->query(
            'SELECT a.account_id FROM sek_account a '
            . 'INNER JOIN sek_account_location l ON l.account_id = a.account_id '
            . 'INNER JOIN sek_area ar ON ar.area_id = ? '
            . 'WHERE a.status = \'active\' AND a.type_code <> \'personal\' '
            . 'AND a.type_code NOT LIKE \'driver_%\' AND a.type_code <> \'courier\' '
            . 'AND a.location_mode = \'fixed\' '
            . 'AND a.area_locked = 0 AND a.area_excluded = 0 '
            . 'AND ST_Intersects(ar.polygon, l.location)',
            array($area_id)
        )->result_array();
        foreach ($inside as $row) {
            $this->db->where('account_id', (int) $row['account_id'])
                ->update('sek_account', array('area_id' => $area_id));
        }
        $outside = $this->db->query(
            'SELECT a.account_id FROM sek_account a '
            . 'LEFT JOIN sek_account_location l ON l.account_id = a.account_id '
            . 'INNER JOIN sek_area ar ON ar.area_id = ? '
            . 'WHERE a.area_id = ? AND a.type_code NOT LIKE \'driver_%\' AND a.type_code <> \'courier\' '
            . 'AND a.location_mode = \'fixed\' AND a.area_locked = 0 AND a.area_excluded = 0 '
            . 'AND (l.location IS NULL OR NOT ST_Intersects(ar.polygon, l.location))',
            array($area_id, $area_id)
        )->result_array();
        foreach ($outside as $row) {
            $this->assign_account((int) $row['account_id']);
        }
    }

    /** Admin override: lock a business into its current area (or release it). */
    public function set_lock($account_id, $locked)
    {
        $account_id = (int) $account_id;
        $account = $this->db->select('account_id, area_id, type_code, location_mode')
            ->where('account_id', $account_id)->limit(1)->get('sek_account')->row_array();
        if (!is_array($account) || (string) $account['type_code'] === 'personal') {
            return FALSE;
        }
        $type_code = (string) $account['type_code'];
        $location_mode = isset($account['location_mode']) ? (string) $account['location_mode'] : 'fixed';
        if (strpos($type_code, 'driver_') === 0 || $type_code === 'courier'
            || $location_mode !== 'fixed') {
            return FALSE;
        }
        if ($locked) {
            $area_id = (int) $account['area_id'] > 0
                ? (int) $account['area_id']
                : $this->assign_account($account_id);
            if (!$area_id) {
                return FALSE;
            }
            $this->db->where('account_id', $account_id)
                ->update('sek_account', array('area_id' => (int) $area_id, 'area_locked' => 1, 'area_excluded' => 0));
            return TRUE;
        }
        $this->db->where('account_id', $account_id)
            ->update('sek_account', array('area_locked' => 0, 'area_excluded' => 0));
        $this->assign_account($account_id);
        return TRUE;
    }

    /** Admin override: keep a business out of every area (separate map icon). */
    public function set_excluded($account_id, $excluded)
    {
        $account_id = (int) $account_id;
        $account = $this->db->select('account_id, type_code')->where('account_id', $account_id)
            ->limit(1)->get('sek_account')->row_array();
        if (!is_array($account) || (string) $account['type_code'] === 'personal') {
            return FALSE;
        }
        if ($excluded) {
            $this->db->where('account_id', $account_id)->update('sek_account', array(
                'area_id' => NULL,
                'area_locked' => 0,
                'area_excluded' => 1,
            ));
            return TRUE;
        }
        $this->db->where('account_id', $account_id)->update('sek_account', array('area_excluded' => 0));
        $this->assign_account($account_id);
        return TRUE;
    }

    public function businesses($area_id, $search = '', $limit = 50, $offset = 0, $available_only = FALSE)
    {
        $sql = 'SELECT a.account_id, a.user_id, a.type_code, a.handle, a.display_name, a.bio, '
            . 'a.avatar_media_id, a.unit_label, a.area_locked, a.area_excluded, a.is_online, a.is_active, a.active_until, '
            . 'a.verified_at, a.business_verify_status, a.location_suspect, t.label_id, t.label_en, u.identity_status, '
            . geo_lat_expr('l.location') . ' AS lat, ' . geo_lng_expr('l.location') . ' AS lng '
            . 'FROM sek_account a '
            . 'INNER JOIN sek_account_location l ON l.account_id = a.account_id '
            . 'LEFT JOIN sek_account_type t ON t.type_code = a.type_code '
            . 'INNER JOIN sek_user u ON u.user_id = a.user_id '
            . 'WHERE a.area_id = ? AND a.status = \'active\' '
            . 'AND a.type_code NOT LIKE \'driver_%\' AND a.type_code <> \'courier\' '
            . 'AND a.location_mode = \'fixed\'';
        if ($available_only) {
            $sql .= ' AND ' . $this->active_business_condition('a');
        }
        $params = array((int) $area_id);
        if ($search !== '') {
            $sql .= ' AND (a.display_name LIKE ? OR a.handle LIKE ? OR a.unit_label LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $sql .= ' ORDER BY a.display_name ASC LIMIT ? OFFSET ?';
        $params[] = (int) $limit;
        $params[] = (int) $offset;
        return $this->db->query($sql, $params)->result_array();
    }

    public function count_businesses($area_id, $search = '', $available_only = FALSE)
    {
        $sql = 'SELECT COUNT(*) AS total FROM sek_account a WHERE a.area_id = ? AND a.status = \'active\' '
            . 'AND a.type_code NOT LIKE \'driver_%\' AND a.type_code <> \'courier\' '
            . 'AND a.location_mode = \'fixed\'';
        if ($available_only) {
            $sql .= ' AND ' . $this->active_business_condition('a');
        }
        $params = array((int) $area_id);
        if ($search !== '') {
            $sql .= ' AND (a.display_name LIKE ? OR a.handle LIKE ? OR a.unit_label LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $row = $this->db->query($sql, $params)->row_array();
        return is_array($row) ? (int) $row['total'] : 0;
    }

    /** Server-side DataTables page with an allow-listed order column. */
    public function list_admin_page($search = '', $order = 'name', $direction = 'ASC', $limit = 50, $offset = 0)
    {
        $allowed = array('name', 'type', 'city_name', 'business_count', 'updated_at');
        if (!in_array($order, $allowed, TRUE)) {
            $order = 'name';
        }
        $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
        $sql = 'SELECT a.area_id, a.name, a.type, a.anchor_mode, a.country_name, a.country_code, '
            . 'a.region_name, a.city_name, a.district_name, a.status, a.created_at, a.updated_at, '
            . '(SELECT COUNT(*) FROM sek_account acc WHERE acc.area_id = a.area_id AND acc.status = \'active\') AS business_count '
            . 'FROM sek_area a WHERE a.status = \'active\'';
        $params = array();
        if ($search !== '') {
            $sql .= ' AND (a.name LIKE ? OR a.city_name LIKE ? OR a.region_name LIKE ? '
                . 'OR a.country_name LIKE ? OR a.district_name LIKE ?)';
            $like = '%' . $search . '%';
            $params = array_merge($params, array($like, $like, $like, $like, $like));
        }
        $sql .= ' ORDER BY ' . $order . ' ' . $direction . ' LIMIT ? OFFSET ?';
        $params[] = (int) $limit;
        $params[] = (int) $offset;
        return $this->db->query($sql, $params)->result_array();
    }

    public function reports_for_area($area_id, $limit = 50)
    {
        return $this->db->select('r.*, u.display_name AS reporter_name, u.email AS reporter_email')
            ->from('sek_area_report r')
            ->join('sek_user u', 'u.user_id = r.user_id', 'inner')
            ->where('r.area_id', (int) $area_id)
            ->order_by('r.created_at', 'DESC')
            ->limit((int) $limit)
            ->get()
            ->result_array();
    }

    public function count_open_reports($area_id = 0)
    {
        if ($area_id > 0) {
            $this->db->where('area_id', (int) $area_id);
        }
        return $this->db->where('status', 'open')->count_all_results('sek_area_report');
    }

    public function all_reports($filter = 'open', $limit = 200)
    {
        $sql = 'SELECT r.*, a.name AS area_name, a.city_name, a.country_name, '
            . 'u.display_name AS reporter_name, u.email AS reporter_email '
            . 'FROM sek_area_report r '
            . 'INNER JOIN sek_area a ON a.area_id = r.area_id '
            . 'INNER JOIN sek_user u ON u.user_id = r.user_id ';
        if (in_array($filter, array('open', 'resolved'), TRUE)) {
            $sql .= 'WHERE r.status = ? ';
        }
        $sql .= 'ORDER BY r.created_at DESC LIMIT ?';
        $params = array();
        if (in_array($filter, array('open', 'resolved'), TRUE)) {
            $params[] = $filter;
        }
        $params[] = (int) $limit;
        return $this->db->query($sql, $params)->result_array();
    }

    public function resolve_report($report_id, $admin_user_id = NULL)
    {
        $this->db->where('report_id', (int) $report_id)->update('sek_area_report', array(
            'status' => 'resolved',
            'resolved_at' => gmdate('Y-m-d H:i:s'),
            'resolved_by' => $admin_user_id !== NULL ? (int) $admin_user_id : NULL,
        ));
        return TRUE;
    }

    /** Area id => open report count for the listing badge. */
    public function open_report_counts()
    {
        $rows = $this->db->select('area_id, COUNT(*) AS total')
            ->where('status', 'open')
            ->group_by('area_id')
            ->get('sek_area_report')
            ->result_array();
        $out = array();
        foreach ($rows as $row) {
            $out[(int) $row['area_id']] = (int) $row['total'];
        }
        return $out;
    }

    /**
     * Reverse geocode the polygon centre into generic international admin
     * names: country, region/state, city, district. Falls back to NULLs when
     * the geocoder is unreachable; saving an area never fails because of it.
     */
    public function reverse_geocode($lat, $lng)
    {
        $empty = array(
            'country_name' => NULL,
            'country_code' => NULL,
            'region_name' => NULL,
            'city_name' => NULL,
            'district_name' => NULL,
        );
        $lat = round((float) $lat, 4);
        $lng = round((float) $lng, 4);
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return $empty;
        }
        $key = hash('sha256', 'area-reverse|' . $lat . '|' . $lng);
        $cached = $this->db->where('cache_key', $key)
            ->where('expires_at >', gmdate('Y-m-d H:i:s'))
            ->limit(1)
            ->get('sek_geocode_cache')
            ->row_array();
        if (is_array($cached)) {
            $decoded = json_decode((string) $cached['payload'], TRUE);
            if (is_array($decoded)) {
                return array_merge($empty, $decoded);
            }
        }
        $url = 'https://photon.komoot.io/reverse?lat=' . rawurlencode((string) $lat)
            . '&lon=' . rawurlencode((string) $lng);
        $context = stream_context_create(array(
            'http' => array(
                'method' => 'GET',
                'timeout' => 6,
                'header' => "User-Agent: Sekitarin/1.0 (https://sekitarin.ckamal.com)\r\nAccept: application/json\r\n",
            ),
        ));
        $raw = @file_get_contents($url, FALSE, $context);
        $admin = $empty;
        if ($raw !== FALSE) {
            $json = json_decode($raw, TRUE);
            $props = is_array($json) && isset($json['features'][0]['properties'])
                && is_array($json['features'][0]['properties'])
                ? $json['features'][0]['properties'] : array();
            if ($props) {
                $country = trim((string) ($props['country'] ?? ''));
                $code = strtoupper(trim((string) ($props['countrycode'] ?? '')));
                $region = trim((string) ($props['state'] ?? ''));
                if ($region === '') {
                    $region = trim((string) ($props['county'] ?? ''));
                }
                $city = trim((string) ($props['city'] ?? ''));
                foreach (array('town', 'municipality', 'county', 'village') as $field) {
                    if ($city !== '') break;
                    $city = trim((string) ($props[$field] ?? ''));
                }
                $district = trim((string) ($props['district'] ?? ''));
                foreach (array('locality', 'suburb', 'quarter') as $field) {
                    if ($district !== '') break;
                    $district = trim((string) ($props[$field] ?? ''));
                }
                $admin = array(
                    'country_name' => $country !== '' ? mb_substr($country, 0, 120) : NULL,
                    'country_code' => preg_match('/^[A-Z]{2}$/', $code) ? $code : NULL,
                    'region_name' => $region !== '' ? mb_substr($region, 0, 120) : NULL,
                    'city_name' => $city !== '' ? mb_substr($city, 0, 120) : NULL,
                    'district_name' => $district !== '' ? mb_substr($district, 0, 120) : NULL,
                );
            }
        }
        db_upsert_row('sek_geocode_cache', array(
            'cache_key' => $key,
            'payload' => json_encode($admin, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'expires_at' => gmdate('Y-m-d H:i:s', time() + 86400 * 30),
            'created_at' => gmdate('Y-m-d H:i:s'),
        ), array('cache_key'));
        return $admin;
    }

    /** Recompute the automatic administrative names for an existing area. */
    public function refresh_admin_area($area_id)
    {
        $area = $this->find($area_id);
        if (!is_array($area)) {
            return FALSE;
        }
        $lat = ((float) $area['min_lat'] + (float) $area['max_lat']) / 2;
        $lng = ((float) $area['min_lng'] + (float) $area['max_lng']) / 2;
        $admin = $this->reverse_geocode($lat, $lng);
        $this->db->where('area_id', (int) $area_id)->update('sek_area', array(
            'country_name' => $admin['country_name'],
            'country_code' => $admin['country_code'],
            'region_name' => $admin['region_name'],
            'city_name' => $admin['city_name'],
            'district_name' => $admin['district_name'],
        ));
        return TRUE;
    }

    /** Active areas intersecting a radius around a point (for the mobile map). */
    public function nearby($lat, $lng, $radius_m, $limit = 200)
    {
        if (!$this->ready()) {
            return array();
        }
        $lat = (float) $lat;
        $lng = (float) $lng;
        $radius = max(100, min(50000, (int) $radius_m));
        $lat_delta = $radius / 111320.0;
        $lng_delta = $radius / (111320.0 * max(0.01, cos(deg2rad($lat))));
        return $this->db->query(
            'SELECT a.area_id, a.name, a.type, ST_AsGeoJSON(a.polygon) AS polygon_geojson, '
            . geo_lat_expr('a.anchor') . ' AS anchor_lat, ' . geo_lng_expr('a.anchor') . ' AS anchor_lng, '
            . '(SELECT COUNT(*) FROM sek_account acc WHERE acc.area_id = a.area_id AND acc.status = \'active\' '
            . 'AND acc.type_code NOT LIKE \'driver_%\' AND acc.type_code <> \'courier\' '
            . 'AND acc.location_mode = \'fixed\' AND ' . $this->active_business_condition('acc') . ') AS business_count '
            . 'FROM sek_area a '
            . 'WHERE a.status = \'active\' '
            . 'AND a.max_lat >= ? AND a.min_lat <= ? AND a.max_lng >= ? AND a.min_lng <= ? '
            . 'ORDER BY a.area_id DESC LIMIT ?',
            array(
                $lat - $lat_delta,
                $lat + $lat_delta,
                $lng - $lng_delta,
                $lng + $lng_delta,
                (int) $limit,
            )
        )->result_array();
    }

    /** Payload used by the mobile API (no admin-only fields). */
    public function nearby_payload($row)
    {
        $coordinates = array();
        if (!empty($row['polygon_geojson'])) {
            $decoded = json_decode((string) $row['polygon_geojson'], TRUE);
            if (is_array($decoded) && isset($decoded['coordinates'][0]) && is_array($decoded['coordinates'][0])) {
                foreach ($decoded['coordinates'][0] as $pair) {
                    if (is_array($pair) && count($pair) >= 2) {
                        $coordinates[] = array('lat' => (float) $pair[1], 'lng' => (float) $pair[0]);
                    }
                }
            }
        }
        return array(
            'area_id' => (int) $row['area_id'],
            'name' => (string) $row['name'],
            'type' => (string) $row['type'],
            'anchor' => array(
                'lat' => (float) $row['anchor_lat'],
                'lng' => (float) $row['anchor_lng'],
            ),
            'business_count' => (int) $row['business_count'],
            'city_name' => isset($row['city_name']) && $row['city_name'] !== NULL ? (string) $row['city_name'] : NULL,
            'region_name' => isset($row['region_name']) && $row['region_name'] !== NULL ? (string) $row['region_name'] : NULL,
            'country_name' => isset($row['country_name']) && $row['country_name'] !== NULL ? (string) $row['country_name'] : NULL,
            'polygon' => $coordinates,
        );
    }
}
