<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Passport;

use RefactorCircus\Guardian\Domains\ResourceServer\Contracts\RevokedAccessTokens;

/**
 * Guardian's own resource server asks Passport's token table whether a
 * JWT it signed was revoked.
 */
final class PassportRevokedAccessTokens implements RevokedAccessTokens
{
    public function __construct(private readonly PassportTokens $tokens) {}

    public function isRevoked(string $tokenId): bool
    {
        return $this->tokens->isAccessTokenRevoked($tokenId);
    }
}
