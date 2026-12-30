<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** GIF search proxy (Giphy public pages) so the app does not depend on a banned demo API key. */
class Sek_gifs extends Sek_api_base
{
    public function search()
    {
        if (!$this->require_method('GET') || !$this->require_auth()) return;
        $user_id = (int) $this->api_auth->user_id();
        if (!$this->api_auth->rate_limit('gif_search|' . $user_id, 180, 3600, 0)) {
            $this->api_response->error('rate_limited', 'Terlalu banyak pencarian GIF. Coba lagi nanti.', 429);
            return;
        }
        $query = trim((string) $this->input->get('q', TRUE));
        $query = preg_replace('/\s+/', ' ', mb_substr($query, 0, 80));
        $url = $query === ''
            ? 'https://giphy.com/'
            : 'https://giphy.com/search/' . rawurlencode($query);
        $html = $this->fetch($url);
        $out = array();
        if ($html !== '') {
            if (preg_match_all('#https://media\d*\.giphy\.com/media/[A-Za-z0-9._/-]+/giphy\.gif#', $html, $matches)) {
                $seen = array();
                foreach ($matches[0] as $gif) {
                    if (isset($seen[$gif])) continue;
                    $seen[$gif] = TRUE;
                    $out[] = array(
                        'preview' => preg_replace('/giphy\.gif$/', 'giphy.webp', $gif),
                        'url' => $gif,
                    );
                    if (count($out) >= 24) break;
                }
            }
        }
        $this->api_response->ok(array('data' => $out, 'query' => $query));
    }

    private function fetch($url)
    {
        if (!function_exists('curl_init')) return '';
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => TRUE,
            CURLOPT_FOLLOWLOCATION => TRUE,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Linux; Android 13) AppleWebKit/537.36 ByDerr/1.0',
            CURLOPT_HTTPHEADER => array('Accept: text/html', 'Accept-Language: en-US,en;q=0.8'),
        ));
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ($body !== FALSE && $code >= 200 && $code < 300) ? (string) $body : '';
    }
}
