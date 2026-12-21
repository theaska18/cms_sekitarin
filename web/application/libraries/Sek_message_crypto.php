<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Application-level AES-256-GCM encryption for chat message bodies at rest.
 *
 * Stored format: "enc:v1:" + base64(12-byte IV + 16-byte GCM tag + ciphertext).
 * Plaintext legacy rows (without the prefix) remain readable and are encrypted
 * by the one-off backfill script.
 */
class Sek_message_crypto
{
    const PREFIX = 'enc:v1:';
    private $key = NULL;

    public function __construct()
    {
        $secret = trim((string) getenv('SEKITAR_MESSAGE_KEY'));
        if ($secret === '') {
            $secret = trim((string) getenv('SEKITAR_WS_SECRET'));
        }
        if ($secret === '' || !function_exists('openssl_encrypt')) {
            return;
        }
        $this->key = hash('sha256', 'sekitar-message-at-rest-v1|' . $secret, TRUE);
    }

    public static function is_encrypted($value)
    {
        return is_string($value) && strncmp($value, self::PREFIX, strlen(self::PREFIX)) === 0;
    }

    public function available()
    {
        return is_string($this->key) && strlen($this->key) === 32;
    }

    public function encrypt($plain)
    {
        if ($plain === NULL) {
            return NULL;
        }
        $plain = (string) $plain;
        if ($plain === '' || self::is_encrypted($plain)) {
            return $plain;
        }
        if (!$this->available()) {
            log_message('error', 'Sek_message_crypto: encryption key unavailable');
            return $plain;
        }
        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt(
            $plain,
            'aes-256-gcm',
            $this->key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
            16
        );
        if ($ciphertext === FALSE || strlen($tag) !== 16) {
            log_message('error', 'Sek_message_crypto: encrypt failed');
            return $plain;
        }
        return self::PREFIX . base64_encode($iv . $tag . $ciphertext);
    }

    public function decrypt($stored)
    {
        if ($stored === NULL) {
            return NULL;
        }
        $stored = (string) $stored;
        if (!self::is_encrypted($stored)) {
            return $stored;
        }
        if (!$this->available()) {
            log_message('error', 'Sek_message_crypto: decryption key unavailable');
            return NULL;
        }
        $raw = base64_decode(substr($stored, strlen(self::PREFIX)), TRUE);
        if ($raw === FALSE || strlen($raw) < 28) {
            return NULL;
        }
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $ciphertext = substr($raw, 28);
        $plain = openssl_decrypt(
            $ciphertext,
            'aes-256-gcm',
            $this->key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );
        return $plain === FALSE ? NULL : $plain;
    }
}
