<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Services;

use RefactorCircus\Guardian\Domains\OAuth\Actions\RecordOAuthGrantAction;
use RefactorCircus\Guardian\Domains\OAuth\Data\RecordOAuthGrantData;
use RefactorCircus\Guardian\Domains\OAuth\Models\OAuthGrantModel;
use RefactorCircus\Guardian\Domains\OAuth\Passport\PassportTokens;
use RefactorCircus\Guardian\Domains\SecurityEvent\Enums\SecurityEventType;

/**
 * Where the authorization flow reports what users approve and what goes
 * wrong, so the grant record and the security log stay the OAuth domain's.
 */
final class GrantLedger
{
    public function __construct(
        private readonly RecordOAuthGrantAction $record,
        private readonly Grants $grants,
        private readonly PassportTokens $tokens,
        private readonly OAuthLog $log,
    ) {}

    /**
     * @param  list<string>  $scopes
     * @param  list<string>  $resources
     */
    public function approved(string $userId, string $clientId, array $scopes, array $resources): void
    {
        $this->record->execute(new RecordOAuthGrantData(user: $userId, client: $clientId, scopes: $scopes, resources: $resources));
    }

    /**
     * A rotated refresh token came back: revoke every token of the user and
     * client, and the grant, and record `oauth.refresh_token_reused`.
     */
    public function refreshTokenReused(string $userId, string $clientId): void
    {
        $grant = OAuthGrantModel::query()->ownedBy($userId)->active()->where('client_id', $clientId)->first();

        if ($grant !== null) {
            $this->grants->revoke($grant, reason: 'refresh_token_reused');
        } else {
            $this->tokens->revoke($clientId, $userId);
        }

        $this->log->record(SecurityEventType::OAuthRefreshTokenReused, $userId, ['client' => $clientId]);
    }
}
