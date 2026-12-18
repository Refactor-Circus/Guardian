<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Support;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Facades\URL;

/**
 * Guardian's authorization server identifier (RFC 8414 §2 `issuer`, RFC
 * 9068 `iss`, RFC 9207 `iss`): `guardian.oauth.issuer`, or the application
 * URL. An HTTPS URL with no query or fragment; no trailing slash.
 */
final class Issuer
{
    public static function url(): string
    {
        $configured = app(Repository::class)->get('guardian.oauth.issuer');

        return rtrim(is_string($configured) && $configured !== '' ? $configured : URL::to('/'), '/');
    }

    /**
     * The issuer's path without slashes, for RFC 8414 §3.1 path insertion.
     */
    public static function path(): string
    {
        $path = parse_url(self::url(), PHP_URL_PATH);

        return trim(is_string($path) ? $path : '', '/');
    }
}
