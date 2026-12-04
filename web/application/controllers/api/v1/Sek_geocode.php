<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Free address autocomplete/reverse geocoding via Photon (OSM), cached server-side. */
class Sek_geocode extends Sek_api_base
{
    private $base = 'https://photon.komoot.io';

    public function search()
    {
        if (!$this->require_method('GET') || !$this->require_auth()) {
            return;
        }
        $query = trim((string) $this->input->get('q', TRUE));
        if (mb_strlen($query) < 3) {
            $this->api_response->ok(array('data' => array()));
            return;
        }
        if (mb_strlen($query) > 120) {
            $query = mb_substr($query, 0, 120);
        }
        $lat = $this->input->get('lat', TRUE);
        $lng = $this->input->get('lng', TRUE);
        // Device country (ISO 3166-1 alpha-2). Local results are ranked first so
        // a search from Indonesia does not surface far-away places with the same
        // name; other countries stay available as a fallback.
        $country = strtoupper(trim((string) $this->input->get('country', TRUE)));
        if (!preg_match('/^[A-Z]{2}$/', $country)) {
            $country = '';
        }
        $bias = '';
        if ($this->valid_lat($lat) && $this->valid_lng($lng)) {
            $bias = '&lat=' . rawurlencode((string) $lat) . '&lon=' . rawurlencode((string) $lng);
        }
        $key = hash('sha256', 'search|' . mb_strtolower($query) . '|' . $lat . '|' . $lng . '|' . $country);
        $cached = $this->cache_get($key);
        if ($cached !== NULL) {
            $this->api_response->ok(array('data' => $cached, 'cached' => TRUE));
            return;
        }
        // Fetch more candidates when a country is known so local matches can be
        // ranked ahead of same-named places abroad.
        $fetch_limit = $country !== '' ? 30 : 10;
        $url = $this->base . '/api/?q=' . rawurlencode($query)
            . '&limit=' . $fetch_limit . '&lang=en' . $bias;
        $json = $this->fetch($url);
        if (!is_array($json)) {
            $this->api_response->error('upstream_error', 'Pencarian alamat tidak tersedia.', 502);
            return;
        }
        $data = $this->rank_country($this->normalize($json), $country, 6, $lat, $lng);
        $this->cache_put($key, $data, 86400 * 7);
        $this->api_response->ok(array('data' => $data, 'cached' => FALSE));
    }

    public function reverse()
    {
        if (!$this->require_method('GET') || !$this->require_auth()) {
            return;
        }
        $lat = $this->input->get('lat', TRUE);
        $lng = $this->input->get('lng', TRUE);
        if (!$this->valid_lat($lat) || !$this->valid_lng($lng)) {
            $this->api_response->error('validation_error', 'lat/lng tidak valid.', 422);
            return;
        }
        $rounded_lat = round((float) $lat, 4);
        $rounded_lng = round((float) $lng, 4);
        $key = hash('sha256', 'reverse|' . $rounded_lat . '|' . $rounded_lng);
        $cached = $this->cache_get($key);
        if ($cached !== NULL) {
            $this->api_response->ok(array('data' => $cached, 'cached' => TRUE));
            return;
        }
        $url = $this->base . '/reverse?lat=' . rawurlencode((string) $rounded_lat)
            . '&lon=' . rawurlencode((string) $rounded_lng);
        $json = $this->fetch($url);
        $data = is_array($json) ? $this->normalize($json) : array();
        $first = $data ? $data[0] : NULL;
        $this->cache_put($key, $first, 86400 * 7);
        $this->api_response->ok(array('data' => $first, 'cached' => FALSE));
    }

    private function fetch($url)
    {
        $context = stream_context_create(array(
            'http' => array(
                'method' => 'GET',
                'timeout' => 6,
                'header' => "User-Agent: Sekitarin/1.0 (https://sekitarin.ckamal.com)\r\nAccept: application/json\r\n",
            ),
        ));
        $raw = @file_get_contents($url, FALSE, $context);
        if ($raw === FALSE) {
            return NULL;
        }
        $decoded = json_decode($raw, TRUE);
        return is_array($decoded) ? $decoded : NULL;
    }

    private function normalize($json)
    {
        $out = array();
        foreach (($json['features'] ?? array()) as $feature) {
            if (!is_array($feature)) continue;
            $props = isset($feature['properties']) && is_array($feature['properties'])
                ? $feature['properties'] : array();
            $coords = $feature['geometry']['coordinates'] ?? NULL;
            if (!is_array($coords) || count($coords) < 2) continue;
            $lng = (float) $coords[0];
            $lat = (float) $coords[1];
            $street = trim((string) ($props['street'] ?? ''));
            $number = trim((string) ($props['housenumber'] ?? ''));
            $name = trim((string) ($props['name'] ?? ''));
            $parts = array();
            if ($name !== '') $parts[] = $name;
            if ($street !== '') $parts[] = $number !== '' ? $street . ' ' . $number : $street;
            foreach (array('district', 'city', 'state', 'postcode', 'country') as $field) {
                $value = trim((string) ($props[$field] ?? ''));
                if ($value !== '' && !in_array($value, $parts, TRUE)) $parts[] = $value;
            }
            $country_code = strtoupper(trim((string) ($props['countrycode'] ?? '')));
            $out[] = array(
                'name' => $name !== '' ? $name : ($parts ? $parts[0] : ''),
                'street' => $street,
                'address' => implode(', ', $parts),
                'lat' => $lat,
                'lng' => $lng,
                'type' => isset($props['osm_value']) ? (string) $props['osm_value'] : NULL,
                'country_code' => $country_code !== '' ? $country_code : NULL,
            );
        }
        return $out;
    }

    /**
     * Put results from the device's country first, keep the rest as a fallback
     * and cap the list. Order inside each group follows Photon relevance/bias.
     */
    private function rank_country($rows, $country, $limit, $lat = NULL, $lng = NULL)
    {
        if (!is_array($rows)) {
            return array();
        }
        if ($country === '') {
            return array_slice($rows, 0, $limit);
        }
        $local = array();
        $foreign = array();
        foreach ($rows as $row) {
            if (strtoupper((string) ($row['country_code'] ?? '')) === $country) {
                $local[] = $row;
            } else {
                $foreign[] = $row;
            }
        }
        $pool = $local ? $local : $foreign;
        if ($this->valid_lat($lat) && $this->valid_lng($lng)) {
            $bias_lat = (float) $lat;
            $bias_lng = (float) $lng;
            usort($pool, function ($a, $b) use ($bias_lat, $bias_lng) {
                return $this->distance_m($bias_lat, $bias_lng, $a)
                    <=> $this->distance_m($bias_lat, $bias_lng, $b);
            });
        }
        return array_slice($pool, 0, $limit);
    }


    /** Approximate great-circle distance in metres (nearest-first ranking). */
    private function distance_m($lat, $lng, $row)
    {
        $earth = 6371000;
        $d_lat = deg2rad((float) $row['lat'] - $lat);
        $d_lng = deg2rad((float) $row['lng'] - $lng);
        $a = sin($d_lat / 2) * sin($d_lat / 2)
            + cos(deg2rad($lat)) * cos(deg2rad((float) $row['lat']))
            * sin($d_lng / 2) * sin($d_lng / 2);
        return $earth * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
    private function cache_get($key)
    {
        $row = $this->db->where('cache_key', $key)
            ->where('expires_at >', gmdate('Y-m-d H:i:s'))
            ->limit(1)->get('sek_geocode_cache')->row_array();
        if (!is_array($row)) return NULL;
        $decoded = json_decode((string) $row['payload'], TRUE);
        return $decoded === NULL ? NULL : $decoded;
    }

    private function cache_put($key, $payload, $ttl)
    {
        $now = gmdate('Y-m-d H:i:s');
        db_upsert_row('sek_geocode_cache', array(
            'cache_key' => $key,
            'payload' => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'expires_at' => gmdate('Y-m-d H:i:s', time() + (int) $ttl),
            'created_at' => $now,
        ), array('cache_key'));
    }
}
