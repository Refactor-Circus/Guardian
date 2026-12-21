<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Passport;

use Laravel\Passport\Events\AccessTokenCreated;
use RefactorCircus\Guardian\Domains\OAuth\Services\OAuthLog;
use RefactorCircus\Guardian\Domains\SecurityEvent\Enums\SecurityEventType;

/**
 * Records `oauth.token_issued` for every access token Passport issues
 * while Guardian's authorization server is on: the client and the token's
 * id, never the token.
 */
final class RecordIssuedToken
{
    public function __construct(private readonly OAuthLog $log) {}

    public function handle(AccessTokenCreated $event): void
    {
        $this->log->record(SecurityEventType::OAuthTokenIssued, $event->userId, ['client' => $event->clientId, 'token' => $event->tokenId]);
    }
}
