<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\ResourceServer\Contracts;

use RefactorCircus\Guardian\Domains\ResourceServer\Exceptions\InvalidAccessTokenException;
use RefactorCircus\Guardian\Domains\ResourceServer\Support\AccessTokenClaims;

/**
 * Checks a bearer access token and answers its claims: signature (or the
 * authorization server's word, by introspection), expiry, issuer and
 * revocation. The audience and scopes are the caller's to check against the
 * resource it serves. Bound from `guardian.resource_server.verifier`.
 */
interface AccessTokenVerifier
{
    /**
     * @throws InvalidAccessTokenException
     */
    public function verify(string $token): AccessTokenClaims;
}
