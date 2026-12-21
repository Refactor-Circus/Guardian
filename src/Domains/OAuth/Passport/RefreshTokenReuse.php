<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Passport;

use Laravel\Passport\Passport;
use RefactorCircus\Guardian\Domains\OAuth\Services\GrantLedger;

/**
 * What happens when a rotated refresh token comes back (RFC 9700
 * §4.14.2): either the client or an attacker holds a stale copy, and the
 * server cannot tell which, so every access and refresh token of that user
 * and client is revoked and the grant with them.
 */
final class RefreshTokenReuse
{
    public function __construct(private readonly GrantLedger $ledger) {}

    public function handle(string $refreshTokenId, string $userId, string $clientId): void
    {
        $refreshToken = Passport::refreshToken()->newQuery()->find($refreshTokenId);

        if ($refreshToken === null || ! $refreshToken->getAttribute('revoked')) {
            return;
        }

        $this->ledger->refreshTokenReused($userId, $clientId);
    }
}
