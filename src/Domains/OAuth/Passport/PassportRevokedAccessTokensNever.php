<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Passport;

use RefactorCircus\Guardian\Domains\ResourceServer\Contracts\RevokedAccessTokens;

/**
 * For reading a token's claims whether or not it was revoked: revocation
 * and introspection look the row up themselves.
 */
final class PassportRevokedAccessTokensNever implements RevokedAccessTokens
{
    public function isRevoked(string $tokenId): bool
    {
        return false;
    }
}
