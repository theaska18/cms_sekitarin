<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Mints LiveKit access tokens for live guest rooms.
 * Configuration (environment):
 *   LIVEKIT_PUBLIC_URL   public ws/wss URL, e.g. wss://livekit.byderr.com
 *   LIVEKIT_API_KEY      LiveKit API key
 *   LIVEKIT_API_SECRET   LiveKit API secret
 */
class Sek_livekit
{
    private $url;
    private $key;
    private $secret;

    public function __construct()
    {
        $this->url = rtrim(trim((string) getenv('LIVEKIT_PUBLIC_URL')), '/');
        if ($this->url === '') {
            $this->url = 'ws://127.0.0.1:7880';
        }
        $this->key = trim((string) getenv('LIVEKIT_API_KEY'));
        if ($this->key === '') {
            $this->key = 'sekitar_dev_key';
        }
        $this->secret = trim((string) getenv('LIVEKIT_API_SECRET'));
        if ($this->secret === '') {
            $this->secret = 'sekitar_dev_secret_0123456789abcdef';
        }
    }

    public function configured()
    {
        return $this->url !== '' && $this->key !== '' && $this->secret !== '';
    }

    public function url()
    {
        return $this->url;
    }

    public function token($room, $identity, $name, $can_publish, $hidden = TRUE, $ttl = 3600, $can_publish_data = FALSE)
    {
        if (!$this->configured()) {
            return NULL;
        }
        $now = time();
        $claims = array(
            'iss' => $this->key,
            'sub' => (string) $identity,
            'name' => (string) $name,
            'nbf' => $now - 10,
            'exp' => $now + max(60, (int) $ttl),
            'video' => array(
                'room' => (string) $room,
                'roomJoin' => TRUE,
                'canPublish' => !empty($can_publish),
                'canSubscribe' => TRUE,
                'canPublishData' => !empty($can_publish_data),
                'hidden' => !empty($hidden),
            ),
        );
        $segments = array(
            $this->base64url(json_encode(array('typ' => 'JWT', 'alg' => 'HS256'))),
            $this->base64url(json_encode($claims, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)),
        );
        $signing = implode('.', $segments);
        $signature = hash_hmac('sha256', $signing, $this->secret, TRUE);
        return $signing . '.' . $this->base64url($signature);
    }

    public function internal_url()
    {
        $url = rtrim(trim((string) getenv('LIVEKIT_INTERNAL_URL')), '/');
        if ($url === '') $url = 'http://livekit:7880';
        return $url;
    }

    /** Admin JWT allowed to call Egress APIs on the LiveKit server. */
    public function egress_token($ttl = 600)
    {
        $now = time();
        $claims = array(
            'iss' => $this->key,
            'sub' => 'sekitar-egress',
            'name' => 'Sekitar Egress',
            'nbf' => $now - 10,
            'exp' => $now + max(60, (int) $ttl),
            'video' => array(
                'roomRecord' => TRUE,
                'roomAdmin' => TRUE,
            ),
        );
        $segments = array(
            $this->base64url(json_encode(array('typ' => 'JWT', 'alg' => 'HS256'))),
            $this->base64url(json_encode($claims, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)),
        );
        $signing = implode('.', $segments);
        $signature = hash_hmac('sha256', $signing, $this->secret, TRUE);
        return $signing . '.' . $this->base64url($signature);
    }

    private function base64url($value)
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
