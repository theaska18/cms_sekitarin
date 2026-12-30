<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Fetches Open Graph/Twitter metadata for chat link previews. */
class Sek_links extends Sek_api_base
{
    const CACHE_TTL = 604800; // 7 days
    const ERROR_TTL = 600; // 10 minutes
    const MAX_BYTES = 262144;
    const MAX_REDIRECTS = 3;

    public function preview()
    {
        if (!$this->require_method('GET') || !$this->require_auth()) return;
        $user_id = (int) $this->api_auth->user_id();
        if (!$this->api_auth->rate_limit('link_preview|' . $user_id, 120, 3600, 0)) {
            $this->api_response->error('rate_limited', 'Terlalu banyak preview link. Coba lagi nanti.', 429);
            return;
        }
        $raw = trim((string) $this->input->get('url', TRUE));
        if ($raw === '') {
            $this->api_response->error('validation_error', 'URL wajib diisi.', 422);
            return;
        }
        if (strlen($raw) > 2048) {
            $this->api_response->error('validation_error', 'URL terlalu panjang.', 422);
            return;
        }
        if (strpos($raw, '://') === FALSE) $raw = 'https://' . $raw;
        $url = $this->normalize_url($raw);
        if ($url === NULL) {
            $this->api_response->error('validation_error', 'URL tidak valid.', 422);
            return;
        }
        $hash = hash('sha256', $url);
        $cached = $this->db->where('url_hash', $hash)->get('sek_link_preview')->row_array();
        if (is_array($cached) && strtotime($cached['expires_at'] . ' UTC') > time()) {
            if ((string) $cached['status'] !== 'ok') {
                $this->api_response->error('preview_unavailable', 'Preview tidak tersedia.', 422);
                return;
            }
            $this->api_response->ok(array('preview' => $this->payload($url, $cached)));
            return;
        }
        $meta = $this->fetch_meta($url);
        if ($meta === NULL) {
            $this->save_cache($hash, $url, NULL, self::ERROR_TTL);
            $this->api_response->error('preview_unavailable', 'Preview tidak tersedia.', 422);
            return;
        }
        $this->save_cache($hash, $url, $meta, self::CACHE_TTL);
        $this->api_response->ok(array('preview' => $this->payload($url, $meta)));
    }

    private function normalize_url($url)
    {
        $parts = @parse_url($url);
        if (!is_array($parts)) return NULL;
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (!in_array($scheme, array('http', 'https'), TRUE)) return NULL;
        $host = strtolower(trim((string) ($parts['host'] ?? '')));
        if ($host === '' || strlen($host) > 253) return NULL;
        if (isset($parts['port']) && !in_array((int) $parts['port'], array(80, 443), TRUE)) return NULL;
        if (isset($parts['user']) || isset($parts['pass'])) return NULL;
        if (!$this->host_is_public($host)) return NULL;
        $path = (string) ($parts['path'] ?? '/');
        if ($path === '') $path = '/';
        $query = isset($parts['query']) ? '?' . $parts['query'] : '';
        $port = isset($parts['port']) ? ':' . (int) $parts['port'] : '';
        return $scheme . '://' . $host . $port . $path . $query;
    }

    private function host_is_public($host)
    {
        if (!preg_match('/^[a-z0-9.-]+$/', $host)) return FALSE;
        if ($host === 'localhost' || substr($host, -6) === '.local' || substr($host, -9) === '.internal') return FALSE;
        $ips = array();
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $ips[] = $host;
        } else {
            $records = @dns_get_record($host, DNS_A | DNS_AAAA);
            if (is_array($records)) {
                foreach ($records as $record) {
                    if (!empty($record['ip'])) $ips[] = $record['ip'];
                    if (!empty($record['ipv6'])) $ips[] = $record['ipv6'];
                }
            }
            if (!$ips) {
                $resolved = @gethostbynamel($host);
                if (is_array($resolved)) $ips = $resolved;
            }
        }
        if (!$ips) return FALSE;
        foreach ($ips as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP)) return FALSE;
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return FALSE;
            }
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
                $lower = strtolower($ip);
                if ($lower === '::1' || strpos($lower, 'fc') === 0 || strpos($lower, 'fd') === 0 || strpos($lower, 'fe80') === 0) {
                    return FALSE;
                }
            }
        }
        return TRUE;
    }

    private function fetch_meta($url)
    {
        $current = $url;
        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            $headers = array();
            $body = '';
            $ch = curl_init($current);
            curl_setopt_array($ch, array(
                CURLOPT_RETURNTRANSFER => FALSE,
                CURLOPT_FOLLOWLOCATION => FALSE,
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_TIMEOUT => 8,
                CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; ByDerrBot/1.0; +https://byderr.com)',
                CURLOPT_HTTPHEADER => array('Accept: text/html,application/xhtml+xml', 'Accept-Language: en-US,en;q=0.8'),
                CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$headers) {
                    $len = strlen($line);
                    $pos = strpos($line, ':');
                    if ($pos !== FALSE) {
                        $headers[strtolower(trim(substr($line, 0, $pos)))] = trim(substr($line, $pos + 1));
                    } elseif (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m)) {
                        $headers = array('_status' => (int) $m[1]);
                    }
                    return $len;
                },
                CURLOPT_WRITEFUNCTION => function ($ch, $data) use (&$body) {
                    $len = strlen($data);
                    if (strlen($body) < self::MAX_BYTES) {
                        $body .= substr($data, 0, self::MAX_BYTES - strlen($body));
                    }
                    return $len;
                },
            ));
            curl_exec($ch);
            $err = curl_errno($ch);
            curl_close($ch);
            if ($err) return NULL;
            $status = (int) ($headers['_status'] ?? 0);
            if (in_array($status, array(301, 302, 303, 307, 308), TRUE)) {
                $location = $headers['location'] ?? '';
                if ($location === '') return NULL;
                if (strpos($location, '//') === 0) {
                    $scheme = parse_url($current, PHP_URL_SCHEME) ?: 'https';
                    $location = $scheme . ':' . $location;
                } elseif (strpos($location, '/') === 0) {
                    $parts = parse_url($current);
                    $location = ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? '') . $location;
                } elseif (strpos($location, 'http://') !== 0 && strpos($location, 'https://') !== 0) {
                    $parts = parse_url($current);
                    $dir = rtrim(str_replace('\\', '/', dirname($parts['path'] ?? '/')), '/');
                    $location = ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? '') . $dir . '/' . $location;
                }
                $current = $this->normalize_url($location);
                if ($current === NULL) return NULL;
                continue;
            }
            if ($status < 200 || $status >= 300) return NULL;
            $type = strtolower((string) ($headers['content-type'] ?? ''));
            if ($type !== '' && strpos($type, 'text/html') === FALSE && strpos($type, 'application/xhtml+xml') === FALSE) {
                return NULL;
            }
            $meta = $this->parse_meta($body, $current);
            if ($meta === NULL) return NULL;
            return $meta;
        }
        return NULL;
    }

    private function parse_meta($html, $base_url)
    {
        if ($html === '') return NULL;
        $meta = array();
        $title = NULL;
        $description = NULL;
        if (preg_match('#<title[^>]*>(.*?)</title>#is', $html, $m)) {
            $title = $this->clean_text(strip_tags($m[1]), 200);
        }
        if (preg_match_all('#<meta\b[^>]*>#i', $html, $tags)) {
            foreach ($tags[0] as $tag) {
                if (preg_match_all('#([a-zA-Z:_-]+)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))#', $tag, $attrs, PREG_SET_ORDER)) {
                    $values = array();
                    foreach ($attrs as $attr) {
                        $key = strtolower($attr[1]);
                        $val = $attr[2] !== '' ? $attr[2] : ($attr[3] !== '' ? $attr[3] : ($attr[4] ?? ''));
                        $values[$key] = $val;
                    }
                    $name = strtolower($values['property'] ?? ($values['name'] ?? ''));
                    $content = trim((string) ($values['content'] ?? ''));
                    if ($name === '' || $content === '') continue;
                    if (!isset($meta[$name])) $meta[$name] = $content;
                }
            }
        }
        $og_title = $this->clean_text($meta['og:title'] ?? ($meta['twitter:title'] ?? ''), 200);
        $og_desc = $this->clean_text($meta['og:description'] ?? ($meta['twitter:description'] ?? ($meta['description'] ?? '')), 400);
        $og_image = trim((string) ($meta['og:image'] ?? ($meta['twitter:image'] ?? '')));
        $site = $this->clean_text($meta['og:site_name'] ?? '', 120);
        if ($title === NULL || $title === '') $title = $og_title;
        if ($title === NULL || $title === '') $title = $this->clean_text(parse_url($base_url, PHP_URL_HOST) ?: '', 120);
        if ($og_desc !== NULL && $og_desc !== '') $description = $og_desc;
        $image_url = NULL;
        if ($og_image !== '') {
            if (strpos($og_image, '//') === 0) {
                $scheme = parse_url($base_url, PHP_URL_SCHEME) ?: 'https';
                $og_image = $scheme . ':' . $og_image;
            } elseif (strpos($og_image, '/') === 0) {
                $p = parse_url($base_url);
                $og_image = ($p['scheme'] ?? 'https') . '://' . ($p['host'] ?? '') . $og_image;
            } elseif (strpos($og_image, 'http://') !== 0 && strpos($og_image, 'https://') !== 0) {
                $p = parse_url($base_url);
                $dir = rtrim(str_replace('\\', '/', dirname($p['path'] ?? '/')), '/');
                $og_image = ($p['scheme'] ?? 'https') . '://' . ($p['host'] ?? '') . $dir . '/' . $og_image;
            }
            if (strpos($og_image, 'http://') === 0 || strpos($og_image, 'https://') === 0) {
                $image_url = $og_image;
            }
        }
        if (($title === NULL || $title === '') && $description === NULL && $image_url === NULL) {
            return NULL;
        }
        return array(
            'title' => $title,
            'description' => $description,
            'image_url' => $image_url,
            'site_name' => $site,
        );
    }

    private function clean_text($text, $max)
    {
        $text = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', $text));
        if (mb_strlen($text) > $max) $text = mb_substr($text, 0, $max);
        return $text;
    }

    private function payload($url, $meta)
    {
        $host = (string) (parse_url($url, PHP_URL_HOST) ?: '');
        return array(
            'url' => $url,
            'domain' => preg_replace('/^www\./i', '', $host),
            'title' => $meta['title'] !== NULL && $meta['title'] !== '' ? $meta['title'] : $host,
            'description' => $meta['description'],
            'image' => $meta['image_url'],
            'site_name' => $meta['site_name'],
        );
    }

    private function save_cache($hash, $url, $meta, $ttl)
    {
        $now = gmdate('Y-m-d H:i:s');
        $row = array(
            'url_hash' => $hash,
            'url' => substr($url, 0, 2048),
            'status' => $meta === NULL ? 'error' : 'ok',
            'title' => $meta !== NULL ? $meta['title'] : NULL,
            'description' => $meta !== NULL ? $meta['description'] : NULL,
            'image_url' => $meta !== NULL ? $meta['image_url'] : NULL,
            'site_name' => $meta !== NULL ? $meta['site_name'] : NULL,
            'fetched_at' => $now,
            'expires_at' => gmdate('Y-m-d H:i:s', time() + $ttl),
        );
        $this->db->where('url_hash', $hash)->delete('sek_link_preview');
        $this->db->insert('sek_link_preview', $row);
    }
}
