<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\ResourceServer\Support;

use Illuminate\Support\Facades\URL;

/**
 * Resource indicators as RFC 8707 §2 and the MCP authorization spec define
 * them: absolute URIs with no fragment, compared in canonical form (scheme
 * and host lower-cased, no trailing slash but on the root).
 */
final class ResourceUri
{
    /**
     * The canonical form of an absolute URI, or null when it is not one a
     * resource indicator may be: relative, without a host, or with a
     * fragment.
     */
    public static function canonical(string $uri): ?string
    {
        if ($uri === '' || str_contains($uri, '#') || preg_match('/\s/u', $uri) === 1) {
            return null;
        }

        $parts = parse_url($uri);

        if ($parts === false || ! isset($parts['scheme'], $parts['host']) || $parts['host'] === '') {
            return null;
        }

        $scheme = strtolower($parts['scheme']);

        if (! in_array($scheme, ['https', 'http'], true)) {
            return null;
        }

        $path = rtrim($parts['path'] ?? '', '/');

        return $scheme.'://'.strtolower($parts['host'])
            .(isset($parts['port']) ? ':'.$parts['port'] : '')
            .$path
            .(isset($parts['query']) ? '?'.$parts['query'] : '');
    }

    /**
     * A URI as configured: an absolute one canonicalised, a path (`/mcp`)
     * resolved against the application URL first.
     */
    public static function resolve(string $uri): string
    {
        $absolute = str_contains($uri, '://') ? $uri : URL::to($uri === '' ? '/' : $uri);

        return self::canonical($absolute) ?? $absolute;
    }

    /**
     * The URI's path without its leading slash ('' for the root): what RFC
     * 9728 §3.1 inserts after `/.well-known/oauth-protected-resource`.
     */
    public static function path(string $uri): string
    {
        $path = parse_url($uri, PHP_URL_PATH);

        return trim(is_string($path) ? $path : '', '/');
    }
}
