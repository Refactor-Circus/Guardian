<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Support;

/**
 * Which redirect URIs a client may register (OAuth 2.1 §2.3.1, RFC 9700
 * §4.1, RFC 8252 §7): absolute, no fragment, no user info, and either
 * HTTPS on an allowed host, `http` on a loopback address (any port), or a
 * private-use scheme the config allows. Matching at `/authorize` is exact
 * (league's validator; loopback ports aside, per RFC 8252 §7.3).
 */
final class RedirectUris
{
    /**
     * @param  list<string>  $hosts  allowed HTTPS hosts (`example.com`, `*.example.com`); never `*`
     * @param  bool  $anyHttpsHost  whether any HTTPS host is acceptable (CIMD, whose document is the trust anchor)
     * @param  list<string>  $schemes  allowed private-use schemes
     */
    public static function isAcceptable(string $uri, array $hosts, bool $anyHttpsHost = false, array $schemes = []): bool
    {
        $parts = parse_url($uri);

        if ($parts === false || ! isset($parts['scheme']) || isset($parts['fragment']) || isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        $scheme = strtolower($parts['scheme']);
        $host = strtolower(trim($parts['host'] ?? '', '[]'));

        if ($scheme === 'http') {
            return in_array($host, ['127.0.0.1', '::1', 'localhost'], true);
        }

        if ($scheme === 'https') {
            return $host !== '' && ($anyHttpsHost || self::hostMatches($host, $hosts));
        }

        return in_array($scheme, $schemes, true);
    }

    /**
     * @param  list<string>  $hosts
     */
    public static function hostMatches(string $host, array $hosts): bool
    {
        foreach ($hosts as $pattern) {
            $pattern = strtolower($pattern);

            if ($pattern === $host || (str_starts_with($pattern, '*.') && strlen($pattern) > 2 && str_ends_with($host, substr($pattern, 1)))) {
                return true;
            }
        }

        return false;
    }
}
