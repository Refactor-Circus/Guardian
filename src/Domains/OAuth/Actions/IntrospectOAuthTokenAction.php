<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Actions;

use RefactorCircus\Guardian\Domains\OAuth\Data\IntrospectOAuthTokenData;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthTokenIntrospectedActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthTokenIntrospectingActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthTokenIntrospectingFailedActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Passport\PassportTokenInspector;
use RefactorCircus\Guardian\Support\Issuer;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class IntrospectOAuthTokenAction extends Action
{
    public function __construct(private readonly PassportTokenInspector $inspector) {}

    /**
     * RFC 7662 introspection for a resource server: whether the token is
     * live and, if so, its claims (§2.2). Revoked, expired, unknown and
     * malformed tokens are all just `active: false`.
     *
     * @return array<string, mixed>
     */
    protected function handle(string $clientId, IntrospectOAuthTokenData $data): array
    {
        OAuthTokenIntrospectingActionEvent::dispatch($clientId);

        try {
            $answer = $data->tokenTypeHint === 'refresh_token'
                ? ($this->refreshToken($data->token) ?? $this->accessToken($data->token))
                : ($this->accessToken($data->token) ?? $this->refreshToken($data->token));
        } catch (Throwable $exception) {
            OAuthTokenIntrospectingFailedActionEvent::dispatch($exception, $clientId);

            throw $exception;
        }

        OAuthTokenIntrospectedActionEvent::dispatch($clientId, $answer !== null);

        return $answer ?? ['active' => false];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function accessToken(string $token): ?array
    {
        $found = $this->inspector->accessToken($token);

        if ($found === null || $found['row']['revoked']) {
            return null;
        }

        $claims = $found['claims'];

        return array_filter([
            'active' => true,
            'scope' => implode(' ', $claims->scopes),
            'client_id' => $claims->clientId,
            'sub' => $claims->subject,
            'aud' => $claims->audience,
            'iss' => $claims->issuer,
            'exp' => $claims->expiresAt,
            'iat' => is_int($claims->claims['iat'] ?? null) ? $claims->claims['iat'] : null,
            'jti' => $claims->id,
            'token_type' => 'Bearer',
        ], fn (mixed $value): bool => $value !== null);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function refreshToken(string $token): ?array
    {
        $found = $this->inspector->refreshToken($token);

        if ($found === null || $found['expires_at'] < time()) {
            return null;
        }

        $access = $this->inspector->accessTokenRow($found['access_token_id']);
        $refreshRevoked = $this->inspector->isRefreshTokenRevoked($found['id']);

        if ($refreshRevoked) {
            return null;
        }

        return array_filter([
            'active' => true,
            'scope' => $access === null ? null : implode(' ', $access['scopes']),
            'client_id' => $found['client_id'],
            'sub' => $found['user_id'],
            'aud' => $this->inspector->resources($found['access_token_id']) ?: null,
            'iss' => Issuer::url(),
            'exp' => $found['expires_at'],
            'token_type' => 'refresh_token',
        ], fn (mixed $value): bool => $value !== null);
    }
}
