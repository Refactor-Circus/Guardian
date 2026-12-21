<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\ResourceServer\Services;

use RefactorCircus\Guardian\Domains\ResourceServer\Contracts\RevokedAccessTokens;

/**
 * A resource server verifying another authorization server's JWTs cannot
 * know what it revoked: tokens live until they expire. Use the
 * introspection verifier when revocation must take effect at once.
 */
final class NoRevokedAccessTokens implements RevokedAccessTokens
{
    public function isRevoked(string $tokenId): bool
    {
        return false;
    }
}
