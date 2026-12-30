<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Current traffic condition at a coordinate: live TomTom flow when configured, else time-of-day estimate. */
class Sek_traffic extends Sek_api_base
{
    /** GET /traffic?lat=&lng= */
    public function index()
    {
        if (!$this->require_method('GET') || !$this->require_auth()) return;
        $lat = $this->input->get('lat', TRUE);
        $lng = $this->input->get('lng', TRUE);
        if (!$this->valid_lat($lat) || !$this->valid_lng($lng)) {
            $this->api_response->error('validation_error', 'lat/lng tidak valid.', 422);
            return;
        }
        $lat = (float) $lat;
        $lng = (float) $lng;
        // Local WIB hour for the heuristic rush-hour factor.
        $local = time() + 7 * 3600;
        $hour = (int) gmdate('G', $local) + ((int) gmdate('i', $local)) / 60.0;
        if (($hour >= 6 && $hour < 9) || ($hour >= 16 && $hour < 19.5)) {
            $factor = 1.40;
        } elseif ($hour >= 9 && $hour < 11) {
            $factor = 1.10;
        } elseif ($hour >= 11 && $hour < 16) {
            $factor = 1.18;
        } elseif ($hour >= 19.5 && $hour < 22) {
            $factor = 1.12;
        } else {
            $factor = 1.0;
        }
        $source = 'heuristic';
        $current_speed = NULL;
        $free_flow = NULL;
        $api_key = trim((string) getenv('TOMTOM_API_KEY'));
        if ($api_key !== '') {
            $url = 'https://api.tomtom.com/traffic/services/4/flowSegmentData/absolute/10/json?unit=KMPH&key='
                . rawurlencode($api_key) . '&point=' . rawurlencode($lat . ',' . $lng);
            $handle = curl_init($url);
            curl_setopt_array($handle, array(
                CURLOPT_RETURNTRANSFER => TRUE,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_TIMEOUT => 4,
            ));
            $body = curl_exec($handle);
            $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
            curl_close($handle);
            if ($body !== FALSE && $status === 200) {
                $decoded = json_decode((string) $body, TRUE);
                $flow = is_array($decoded) && isset($decoded['flowSegmentData'])
                    ? $decoded['flowSegmentData'] : NULL;
                if (is_array($flow) && isset($flow['currentSpeed'], $flow['freeFlowSpeed'])
                    && (float) $flow['currentSpeed'] > 0 && (float) $flow['freeFlowSpeed'] > 0) {
                    $current_speed = round((float) $flow['currentSpeed'], 1);
                    $free_flow = round((float) $flow['freeFlowSpeed'], 1);
                    $ratio = ((float) $free_flow) / ((float) $flow['currentSpeed']);
                    $factor = max(0.8, min(2.5, $ratio));
                    $source = 'tomtom';
                }
            }
        }
        $level = $factor >= 1.40 ? 2 : ($factor >= 1.15 ? 1 : 0);
        $this->api_response->ok(array(
            'lat' => $lat,
            'lng' => $lng,
            'factor' => round($factor, 2),
            'level' => $level,
            'source' => $source,
            'live' => $source !== 'heuristic',
            'current_speed_kmh' => $current_speed,
            'free_flow_kmh' => $free_flow,
            'checked_at' => gmdate('c'),
        ));
    }
}
