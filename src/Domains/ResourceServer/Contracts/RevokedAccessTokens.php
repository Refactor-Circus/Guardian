<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\ResourceServer\Contracts;

/**
 * Whether a self-contained (JWT) access token was revoked before it
 * expired. Guardian's own authorization server binds one; a resource
 * server verifying another server's JWTs has none (use introspection for
 * immediate revocation there).
 */
interface RevokedAccessTokens
{
    public function isRevoked(string $tokenId): bool;
}
