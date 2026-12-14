<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Server-side route distance/duration.
 *
 * Order distances used to be taken from the app payload, which let a client
 * fake a short trip and pay less. The server now asks a routing service (OSRM)
 * for the driving route and stores that result. When the router is unreachable
 * the Haversine distance plus a road factor keeps orders working.
 *
 * The OSRM base URL is configurable in the CMS (Application -> AI
 * configuration) so a self-hosted router can replace the public one.
 */
class Sek_route_model extends CI_Model
{
    const DEFAULT_URL = 'https://router.project-osrm.org';
    /** Tried in order when the configured/public router refuses or times out. */
    const FALLBACK_URLS = array(
        'https://routing.openstreetmap.de/routed-car',
    );
    const TIMEOUT_SECONDS = 4;
    /** Roads are longer than the straight line; used by the fallback only. */
    const ROAD_FACTOR = 1.35;
    /** Assumed average speed (km/h) for the fallback duration. */
    const FALLBACK_KMH = 25.0;
    /**
     * OSRM's duration ignores traffic lights, junctions and congestion, so it
     * is often unrealistically fast. The duration is clamped to a realistic
     * cruising speed for the trip length, plus junction and rush-hour delays.
     */
    const SPEED_CAP_URBAN_KMH = 20.0;     // <= 3 km
    const SPEED_CAP_CITY_KMH = 28.0;      // <= 10 km
    const SPEED_CAP_MIXED_KMH = 36.0;     // <= 25 km
    const SPEED_CAP_INTERCITY_KMH = 46.0; // > 25 km
    /** Seconds of delay per km for lights, junctions and crossings. */
    const JUNCTION_SECONDS_PER_KM = 15.0;
    const BASE_BUFFER = 1.06;

    public function base_url()
    {
        $row = $this->db->select('route_url')
            ->order_by('config_id', 'ASC')
            ->limit(1)
            ->get('sek_ai_config')
            ->row_array();
        $url = is_array($row) ? trim((string) $row['route_url']) : '';
        return $url !== '' ? $url : self::DEFAULT_URL;
    }

    /**
     * Distance/duration between two points.
     * Returns array(distance_m, duration_s, source).
     */
    public function estimate($start_lat, $start_lng, $end_lat, $end_lng)
    {
        $start_lat = (float) $start_lat;
        $start_lng = (float) $start_lng;
        $end_lat = (float) $end_lat;
        $end_lng = (float) $end_lng;
        $bases = array($this->base_url());
        foreach (self::FALLBACK_URLS as $fallback) {
            $bases[] = $fallback;
        }
        foreach (array_unique($bases) as $base) {
            $route = $this->osrm($base, $start_lat, $start_lng, $end_lat, $end_lng);
            if ($route !== NULL && $route['distance_m'] > 0) {
                return $route;
            }
        }
        $straight = $this->haversine_m($start_lat, $start_lng, $end_lat, $end_lng);
        $distance = (int) round($straight * self::ROAD_FACTOR);
        $duration = $this->realistic_duration(
            $distance,
            ($distance / 1000) / self::FALLBACK_KMH * 3600
        );
        return array(
            'distance_m' => max(0, $distance),
            'duration_s' => max(0, $duration),
            'source' => 'haversine',
        );
    }

    /**
     * Clamp an optimistic router duration to a realistic cruising speed for
     * the trip length, then add junction and time-of-day traffic delays.
     */
    private function realistic_duration($distance_m, $duration_s)
    {
        $km = max(0.0, (float) $distance_m) / 1000.0;
        if ($km <= 3.0) {
            $cap = self::SPEED_CAP_URBAN_KMH;
        } elseif ($km <= 10.0) {
            $cap = self::SPEED_CAP_CITY_KMH;
        } elseif ($km <= 25.0) {
            $cap = self::SPEED_CAP_MIXED_KMH;
        } else {
            $cap = self::SPEED_CAP_INTERCITY_KMH;
        }
        $cruising = $km / $cap * 3600.0;
        $base = max((float) $duration_s, $cruising)
            + $km * self::JUNCTION_SECONDS_PER_KM;

        $now = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
        $hour = (int) $now->format('G') + ((int) $now->format('i')) / 60.0;
        if ($hour >= 6 && $hour < 9) {
            $traffic = 1.30;
        } elseif ($hour >= 9 && $hour < 11) {
            $traffic = 1.10;
        } elseif ($hour >= 11 && $hour < 16) {
            $traffic = 1.18;
        } elseif ($hour >= 16 && $hour < 19.5) {
            $traffic = 1.40;
        } elseif ($hour >= 19.5 && $hour < 22) {
            $traffic = 1.12;
        } else {
            $traffic = 1.0;
        }
        return (int) round($base * self::BASE_BUFFER * $traffic);
    }

    private function osrm($base, $start_lat, $start_lng, $end_lat, $end_lng)
    {
        $base = rtrim((string) $base, '/');
        if (!preg_match('#^https?://#i', $base)) {
            return NULL;
        }
        $url = $base . '/route/v1/driving/'
            . rawurlencode($start_lng . ',' . $start_lat) . ';'
            . rawurlencode($end_lng . ',' . $end_lat)
            . '?overview=false&alternatives=false&steps=false';
        $body = $this->http_get($url);
        if ($body === NULL) {
            return NULL;
        }
        $decoded = json_decode($body, TRUE);
        if (!is_array($decoded) || (string) ($decoded['code'] ?? '') !== 'Ok'
            || empty($decoded['routes'][0])) {
            return NULL;
        }
        $route = $decoded['routes'][0];
        $distance = isset($route['distance']) ? (float) $route['distance'] : 0.0;
        $duration = isset($route['duration']) ? (float) $route['duration'] : 0.0;
        if ($distance <= 0) {
            return NULL;
        }
        if ($duration <= 0) {
            $duration = ($distance / 1000) / self::FALLBACK_KMH * 3600;
        }
        return array(
            'distance_m' => (int) round($distance),
            'duration_s' => $this->realistic_duration($distance, $duration),
            'source' => 'osrm',
        );
    }

    private function http_get($url)
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_RETURNTRANSFER => TRUE,
                CURLOPT_CONNECTTIMEOUT => self::TIMEOUT_SECONDS,
                CURLOPT_TIMEOUT => self::TIMEOUT_SECONDS,
                CURLOPT_FOLLOWLOCATION => TRUE,
                CURLOPT_MAXREDIRS => 2,
                CURLOPT_USERAGENT => 'Sekitarin/1.0 (+https://sekitarin.ckamal.com)',
                CURLOPT_HTTPHEADER => array('Accept: application/json'),
            ));
            $body = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($body === FALSE || $status < 200 || $status >= 300) {
                return NULL;
            }
            return (string) $body;
        }
        $context = stream_context_create(array('http' => array(
            'method' => 'GET',
            'timeout' => self::TIMEOUT_SECONDS,
            'header' => "Accept: application/json\r\nUser-Agent: Sekitarin/1.0\r\n",
        )));
        $body = @file_get_contents($url, FALSE, $context);
        return $body === FALSE ? NULL : (string) $body;
    }

    public function haversine_m($lat1, $lng1, $lat2, $lng2)
    {
        $r = 6371000.0;
        $d_lat = deg2rad($lat2 - $lat1);
        $d_lng = deg2rad($lng2 - $lng1);
        $a = sin($d_lat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($d_lng / 2) ** 2;
        return 2 * $r * asin(min(1.0, sqrt($a)));
    }
}
