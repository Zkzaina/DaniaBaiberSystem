<?php

namespace App\Support;

use OpenSSLAsymmetricKey;
use RuntimeException;

/**
 * The two standards of a browser notification (US-003): the text is encrypted for the one browser that will show it, so the
 * push service that carries it cannot read it (RFC 8291, aes128gcm), and the request is signed with the server's own key,
 * the one the browser registered with (VAPID, RFC 8292). Keys are P-256, kept as base64url: a point of 65 bytes, a secret of 32.
 */
final class PushCrypto
{
    /** The largest text a push service must accept is one record of 4096 bytes, with its 103 bytes of heading, tag and end. */
    private const RECORD = 4096;

    public const MAX_TEXT = self::RECORD - 103;

    /** A new pair: [public, secret] as raw bytes. */
    public static function newPair(): array
    {
        $options = ['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC];
        // PHP on Windows does not find its openssl.cnf by itself: the one beside php.exe
        $config = dirname(PHP_BINARY).'/extras/ssl/openssl.cnf';
        $key = openssl_pkey_new(is_file($config) ? $options + ['config' => $config] : $options);
        if ($key === false) {
            throw new RuntimeException('OpenSSL could not make the keys.');
        }
        $ec = openssl_pkey_get_details($key)['ec'];

        return ["\4".self::pad($ec['x']).self::pad($ec['y']), self::pad($ec['d'])];
    }

    /**
     * The body of the request. $pair and $salt are new for every message; only a test gives them.
     *
     * @param  string  $p256dh  the browser's public key, base64url
     * @param  string  $auth  its shared secret, base64url
     */
    public static function encrypt(string $text, string $p256dh, string $auth, ?array $pair = null, ?string $salt = null): string
    {
        if (strlen($text) > self::MAX_TEXT) {
            throw new RuntimeException('The notification is too long.');
        }
        [$public, $secret] = $pair ?? self::newPair();
        $salt ??= random_bytes(16);
        $browser = self::decode($p256dh);

        $shared = openssl_pkey_derive(self::publicKey($browser), self::privateKey($public, $secret));
        if ($shared === false) {
            throw new RuntimeException('The browser gave a key that cannot be used.');
        }
        $ikm = hash_hkdf('sha256', $shared, 32, "WebPush: info\0".$browser.$public, self::decode($auth));
        $key = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);
        $sealed = openssl_encrypt($text."\2", 'aes-128-gcm', $key, OPENSSL_RAW_DATA, $nonce, $tag);

        return $salt.pack('N', self::RECORD).chr(strlen($public)).$public.$sealed.$tag;
    }

    /** The «Authorization» heading for one push service: who sends, valid for 12 hours (24 at most). */
    public static function authorization(string $endpoint, string $public, string $secret, string $subject): string
    {
        $url = parse_url($endpoint);
        $audience = $url['scheme'].'://'.$url['host'].(isset($url['port']) ? ':'.$url['port'] : '');
        $part = fn (array $data) => self::encode(json_encode($data, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        $token = $part(['typ' => 'JWT', 'alg' => 'ES256']).'.'.$part(['aud' => $audience, 'exp' => time() + 12 * 3600, 'sub' => $subject]);

        if (! openssl_sign($token, $der, self::privateKey(self::decode($public), self::decode($secret)), OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('The push keys of this server cannot sign.');
        }

        return 'vapid t='.$token.'.'.self::encode(self::rawSignature($der)).', k='.$public;
    }

    public static function encode(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    public static function decode(string $text): string
    {
        return (string) base64_decode(strtr($text, '-_', '+/'));
    }

    /** A point as the key OpenSSL reads (SubjectPublicKeyInfo of P-256). */
    public static function publicKey(string $point): OpenSSLAsymmetricKey
    {
        $key = strlen($point) === 65
            ? openssl_pkey_get_public(self::pem('PUBLIC KEY', hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200').$point))
            : false;

        return $key ?: throw new RuntimeException('Not a P-256 public key.');
    }

    /** A secret with its point as the key OpenSSL reads (SEC 1, RFC 5915). */
    private static function privateKey(string $point, string $secret): OpenSSLAsymmetricKey
    {
        $key = strlen($point) === 65 && strlen($secret) === 32
            ? openssl_pkey_get_private(self::pem('EC PRIVATE KEY', hex2bin('30770201010420').$secret.hex2bin('a00a06082a8648ce3d030107a144034200').$point))
            : false;

        return $key ?: throw new RuntimeException('Not a P-256 private key.');
    }

    private static function pem(string $name, string $der): string
    {
        return "-----BEGIN $name-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END $name-----\n";
    }

    /** OpenSSL writes a signature as two DER numbers; a token wants them as 32 bytes each. */
    private static function rawSignature(string $der): string
    {
        $r = substr($der, 4, $length = ord($der[3]));
        $s = substr($der, 6 + $length);

        return self::pad(ltrim($r, "\0")).self::pad(ltrim($s, "\0"));
    }

    private static function pad(string $number): string
    {
        return str_pad($number, 32, "\0", STR_PAD_LEFT);
    }
}
