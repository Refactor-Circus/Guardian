<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Guardian\Domains\OAuth\Passport\PassportKeys;

/**
 * The public key Guardian signs access tokens with, as an RFC 7517 JWK
 * set, for resource servers that verify tokens locally.
 */
final class ShowJwksRequest extends ProtocolRequest
{
    public function persist(): JsonResponse
    {
        return new JsonResponse(app(PassportKeys::class)->jwks(), 200, [
            'Cache-Control' => 'public, max-age=3600',
            'Access-Control-Allow-Origin' => '*',
        ], JSON_UNESCAPED_SLASHES);
    }
}
