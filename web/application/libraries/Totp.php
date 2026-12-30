<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Minimal RFC 6238 TOTP (SHA-1, 30s, 6 digits) without external dependencies. */
class Totp
{
    const PERIOD = 30;
    const DIGITS = 6;
    const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function generate_secret($bytes = 20)
    {
        return self::base32_encode(random_bytes($bytes));
    }

    public static function code($secret, $timestamp = NULL)
    {
        $key = self::base32_decode((string) $secret);
        if ($key === '') {
            return '';
        }
        $counter = (int) floor(($timestamp === NULL ? time() : (int) $timestamp) / self::PERIOD);
        $binary = pack('N*', 0) . pack('N*', $counter);
        $hash = hash_hmac('sha1', $binary, $key, TRUE);
        $offset = ord($hash[strlen($hash) - 1]) & 0x0F;
        $value = ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF);
        $mod = (int) pow(10, self::DIGITS);
        return str_pad((string) ($value % $mod), self::DIGITS, '0', STR_PAD_LEFT);
    }

    public static function verify($secret, $code, $window = 1)
    {
        $code = preg_replace('/\s+/', '', trim((string) $code));
        if (!preg_match('/^[0-9]{6}$/', $code) || (string) $secret === '') {
            return FALSE;
        }
        $now = time();
        for ($i = -$window; $i <= $window; $i++) {
            if (hash_equals(self::code($secret, $now + $i * self::PERIOD), $code)) {
                return TRUE;
            }
        }
        return FALSE;
    }

    public static function uri($secret, $label, $issuer = 'ByDerr Admin')
    {
        $params = array(
            'secret' => (string) $secret,
            'issuer' => (string) $issuer,
            'algorithm' => 'SHA1',
            'digits' => self::DIGITS,
            'period' => self::PERIOD,
        );
        return 'otpauth://totp/' . rawurlencode((string) $label) . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    private static function base32_encode($data)
    {
        $bits = '';
        $length = strlen($data);
        for ($i = 0; $i < $length; $i++) {
            $bits .= str_pad(decbin(ord($data[$i])), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
            $out .= self::ALPHABET[bindec($chunk)];
        }
        return $out;
    }

    private static function base32_decode($secret)
    {
        $secret = strtoupper(preg_replace('/[^A-Za-z2-7]/', '', (string) $secret));
        if ($secret === '') {
            return '';
        }
        $bits = '';
        $length = strlen($secret);
        for ($i = 0; $i < $length; $i++) {
            $pos = strpos(self::ALPHABET, $secret[$i]);
            if ($pos === FALSE) {
                continue;
            }
            $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $out .= chr(bindec($byte));
            }
        }
        return $out;
    }
}
