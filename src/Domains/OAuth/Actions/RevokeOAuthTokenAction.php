<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Actions;

use Illuminate\Support\Facades\DB;
use RefactorCircus\Guardian\Domains\OAuth\Data\RevokeOAuthTokenData;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthTokenRevokedActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthTokenRevokingActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthTokenRevokingFailedActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Passport\PassportTokenInspector;
use RefactorCircus\Guardian\Domains\OAuth\Passport\PassportTokens;
use RefactorCircus\Guardian\Domains\OAuth\Services\OAuthLog;
use RefactorCircus\Guardian\Domains\SecurityEvent\Enums\SecurityEventType;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class RevokeOAuthTokenAction extends Action
{
    public function __construct(
        private readonly PassportTokenInspector $inspector,
        private readonly PassportTokens $tokens,
        private readonly OAuthLog $log,
    ) {}

    /**
     * RFC 7009 revocation for an authenticated client: an access token
     * (with its refresh tokens) or a refresh token (with its access token)
     * the client holds. A token that is invalid, unknown or another
     * client's is left alone and still answered as done (§2.2). The hint
     * only orders the lookups. Recorded as `oauth.token_revoked`; answers
     * the revoked access token's id, when one was.
     */
    protected function handle(string $clientId, RevokeOAuthTokenData $data): ?string
    {
        OAuthTokenRevokingActionEvent::dispatch($clientId);

        try {
            $tokenId = DB::transaction(function () use ($clientId, $data): ?string {
                $lookups = $data->tokenTypeHint === 'refresh_token' ? ['refresh', 'access'] : ['access', 'refresh'];

                foreach ($lookups as $lookup) {
                    $revoked = $lookup === 'access' ? $this->accessToken($clientId, $data->token) : $this->refreshToken($clientId, $data->token);

                    if ($revoked !== null) {
                        return $revoked;
                    }
                }

                return null;
            });
        } catch (Throwable $exception) {
            OAuthTokenRevokingFailedActionEvent::dispatch($exception, $clientId);

            throw $exception;
        }

        OAuthTokenRevokedActionEvent::dispatch($clientId, $tokenId);

        return $tokenId;
    }

    private function accessToken(string $clientId, string $token): ?string
    {
        $found = $this->inspector->accessToken($token);

        if ($found === null || $found['row']['client_id'] !== $clientId) {
            return null;
        }

        $this->tokens->revokeAccessToken($found['row']['id']);
        $this->log->record(SecurityEventType::OAuthTokenRevoked, $found['row']['user_id'], ['client' => $clientId, 'token_type' => 'access_token']);

        return $found['row']['id'];
    }

    private function refreshToken(string $clientId, string $token): ?string
    {
        $found = $this->inspector->refreshToken($token);

        if ($found === null || $found['client_id'] !== $clientId || ! $this->tokens->revokeRefreshToken($found['id'])) {
            return null;
        }

        $this->log->record(SecurityEventType::OAuthTokenRevoked, $found['user_id'], ['client' => $clientId, 'token_type' => 'refresh_token']);

        return $found['access_token_id'];
    }
}
