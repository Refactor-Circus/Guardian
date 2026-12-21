<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\ResourceServer\Support;

/**
 * Converts between PEM public keys and JSON Web Keys (RFC 7517, RFC 7518
 * §6): RSA, and EC on P-256 and P-384. Static helpers only.
 */
final class Jwk
{
    /**
     * The public JWK of a PEM public or private key, with its RFC 7638
     * thumbprint as `kid`; null for a key type it does not handle.
     *
     * @return array<string, string>|null
     */
    public static function fromPem(string $pem, ?string $passphrase = null): ?array
    {
        $key = openssl_pkey_get_public($pem) ?: openssl_pkey_get_private($pem, $passphrase ?? '');

        if ($key === false) {
            return null;
        }

        $details = openssl_pkey_get_details($key);

        if ($details === false) {
            return null;
        }

        if (isset($details['rsa']['n'], $details['rsa']['e'])) {
            $jwk = ['kty' => 'RSA', 'e' => self::encode($details['rsa']['e']), 'n' => self::encode($details['rsa']['n'])];

            return ['kid' => self::thumbprint($jwk), 'use' => 'sig', 'alg' => 'RS256', ...$jwk];
        }

        if (isset($details['ec']['x'], $details['ec']['y'], $details['ec']['curve_name'])) {
            $curve = match ($details['ec']['curve_name']) {
                'prime256v1' => 'P-256',
                'secp384r1' => 'P-384',
                default => null,
            };

            if ($curve === null) {
                return null;
            }

            $jwk = ['crv' => $curve, 'kty' => 'EC', 'x' => self::encode($details['ec']['x']), 'y' => self::encode($details['ec']['y'])];

            return ['kid' => self::thumbprint($jwk), 'use' => 'sig', 'alg' => $curve === 'P-256' ? 'ES256' : 'ES384', ...$jwk];
        }

        return null;
    }

    /**
     * The PEM public key of a JWK, or null when it is not a usable RSA or
     * EC signing key.
     *
     * @param  array<string, mixed>  $jwk
     */
    public static function toPem(array $jwk): ?string
    {
        $der = match ($jwk['kty'] ?? null) {
            'RSA' => self::rsaDer($jwk),
            'EC' => self::ecDer($jwk),
            default => null,
        };

        return $der === null ? null : "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END PUBLIC KEY-----\n";
    }

    /**
     * RFC 7638: SHA-256 over the required members in lexical order.
     *
     * @param  array<string, string>  $jwk
     */
    public static function thumbprint(array $jwk): string
    {
        $members = $jwk['kty'] === 'RSA'
            ? ['e' => $jwk['e'], 'kty' => 'RSA', 'n' => $jwk['n']]
            : ['crv' => $jwk['crv'], 'kty' => 'EC', 'x' => $jwk['x'], 'y' => $jwk['y']];

        return self::encode(hash('sha256', (string) json_encode($members, JSON_UNESCAPED_SLASHES), true));
    }

    public static function encode(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    public static function decode(string $value): string
    {
        return (string) base64_decode(strtr($value, '-_', '+/'), true);
    }

    /**
     * @param  array<string, mixed>  $jwk
     */
    private static function rsaDer(array $jwk): ?string
    {
        if (! is_string($jwk['n'] ?? null) || ! is_string($jwk['e'] ?? null)) {
            return null;
        }

        $key = self::sequence(self::integer(self::decode($jwk['n'])).self::integer(self::decode($jwk['e'])));
        $algorithm = self::sequence("\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00");

        return self::sequence($algorithm."\x03".self::length(strlen($key) + 1)."\x00".$key);
    }

    /**
     * @param  array<string, mixed>  $jwk
     */
    private static function ecDer(array $jwk): ?string
    {
        $prefix = match ($jwk['crv'] ?? null) {
            'P-256' => '3059301306072a8648ce3d020106082a8648ce3d030107034200',
            'P-384' => '3076301006072a8648ce3d020106052b81040022036200',
            default => null,
        };

        if ($prefix === null || ! is_string($jwk['x'] ?? null) || ! is_string($jwk['y'] ?? null)) {
            return null;
        }

        return (string) hex2bin($prefix)."\x04".self::decode($jwk['x']).self::decode($jwk['y']);
    }

    private static function sequence(string $content): string
    {
        return "\x30".self::length(strlen($content)).$content;
    }

    private static function integer(string $bytes): string
    {
        $bytes = ltrim($bytes, "\x00");

        if ($bytes === '' || ord($bytes[0]) > 0x7F) {
            $bytes = "\x00".$bytes;
        }

        return "\x02".self::length(strlen($bytes)).$bytes;
    }

    private static function length(int $length): string
    {
        if ($length < 0x80) {
            return pack('C', $length);
        }

        $bytes = ltrim(pack('N', $length), "\x00");

        return pack('C', 0x80 | strlen($bytes)).$bytes;
    }
}
