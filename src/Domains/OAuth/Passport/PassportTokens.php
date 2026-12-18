<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Passport;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Laravel\Passport\Passport;

/**
 * Passport's token tables, as Guardian's OAuth layer reads and revokes
 * them: by user and client (a grant), by client, or one token.
 */
final class PassportTokens
{
    /**
     * Revoke every access token of a user (or every user, when null) for a
     * client, and their refresh tokens. Answers how many access tokens were
     * still live.
     */
    public function revoke(string $clientId, ?string $userId = null): int
    {
        $tokens = Passport::token()->newQuery()
            ->where('client_id', $clientId)
            ->when($userId !== null, fn (Builder $query): Builder => $query->where('user_id', $userId));

        $ids = (clone $tokens)->pluck('id')->all();
        $live = (clone $tokens)->where('revoked', false)->update(['revoked' => true]);

        if ($ids !== []) {
            Passport::refreshToken()->newQuery()->whereIn('access_token_id', $ids)->update(['revoked' => true]);
        }

        return $live;
    }

    /**
     * Revoke one access token and its refresh tokens; whether it was live.
     */
    public function revokeAccessToken(string $tokenId): bool
    {
        $revoked = Passport::token()->newQuery()->whereKey($tokenId)->where('revoked', false)->update(['revoked' => true]) > 0;
        Passport::refreshToken()->newQuery()->where('access_token_id', $tokenId)->update(['revoked' => true]);

        return $revoked;
    }

    /**
     * Revoke one refresh token and the access token it was issued with.
     */
    public function revokeRefreshToken(string $refreshTokenId): bool
    {
        $refreshToken = Passport::refreshToken()->newQuery()->find($refreshTokenId);

        if ($refreshToken === null) {
            return false;
        }

        $accessTokenId = $refreshToken->getAttribute('access_token_id');
        $refreshToken->forceFill(['revoked' => true])->save();

        if (is_string($accessTokenId)) {
            Passport::token()->newQuery()->whereKey($accessTokenId)->update(['revoked' => true]);
        }

        return true;
    }

    /**
     * The access token's row: client, user, scopes, expiry, revoked.
     *
     * @return array{id: string, client_id: string, user_id: string|null, scopes: list<string>, revoked: bool, expires_at: int|null}|null
     */
    public function accessToken(string $tokenId): ?array
    {
        $token = Passport::token()->newQuery()->find($tokenId);

        if ($token === null) {
            return null;
        }

        $scopes = $token->getAttribute('scopes');
        $expires = $token->getAttribute('expires_at');
        $user = $token->getAttribute('user_id');

        return [
            'id' => (string) $token->getKey(),
            'client_id' => (string) $token->getAttribute('client_id'),
            'user_id' => $user === null ? null : (string) $user,
            'scopes' => array_values(array_filter(is_array($scopes) ? $scopes : [], is_string(...))),
            'revoked' => (bool) $token->getAttribute('revoked'),
            'expires_at' => $expires instanceof DateTimeInterface ? $expires->getTimestamp() : null,
        ];
    }

    public function isAccessTokenRevoked(string $tokenId): bool
    {
        return Passport::token()->newQuery()->whereKey($tokenId)->where('revoked', false)->doesntExist();
    }
}
