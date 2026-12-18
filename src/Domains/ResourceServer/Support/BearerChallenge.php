<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\ResourceServer\Support;

use Illuminate\Http\JsonResponse;

/**
 * The `WWW-Authenticate: Bearer` challenge of RFC 6750 §3 with RFC 9728
 * §5.1's `resource_metadata`, as the MCP authorization spec asks: 401 with
 * no error when the request carried no token, 401 `invalid_token`, or 403
 * `insufficient_scope` with the scopes the request needs.
 */
final class BearerChallenge
{
    /**
     * @param  list<string>  $scopes
     */
    public static function header(ProtectedResource $resource, ?string $error = null, ?string $description = null, array $scopes = []): string
    {
        $parameters = array_filter([
            'resource_metadata' => $resource->metadataUrl(),
            'error' => $error,
            'error_description' => $description,
            'scope' => $scopes === [] ? null : implode(' ', $scopes),
        ], fn (?string $value): bool => $value !== null && $value !== '');

        return 'Bearer '.implode(', ', array_map(
            fn (string $name, string $value): string => $name.'="'.addcslashes($value, '"\\').'"',
            array_keys($parameters),
            $parameters,
        ));
    }

    /**
     * @param  list<string>  $scopes
     */
    public static function response(ProtectedResource $resource, ?string $error = null, ?string $description = null, array $scopes = []): JsonResponse
    {
        $status = $error === 'insufficient_scope' ? 403 : 401;

        return new JsonResponse(
            array_filter(['error' => $error ?? 'unauthorized', 'error_description' => $description ?? 'An access token is required.']),
            $status,
            ['WWW-Authenticate' => self::header($resource, $error, $description, $scopes)],
        );
    }
}
