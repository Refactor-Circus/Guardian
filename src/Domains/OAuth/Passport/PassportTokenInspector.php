<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Passport;

use Illuminate\Contracts\Encryption\Encrypter;
use Laravel\Passport\Passport;
use League\OAuth2\Server\CryptTrait;
use RefactorCircus\Guardian\Domains\ResourceServer\Exceptions\InvalidAccessTokenException;
use RefactorCircus\Guardian\Domains\ResourceServer\Support\AccessTokenClaims;
use RefactorCircus\Guardian\Domains\ResourceServer\Verifiers\JwtAccessTokenVerifier;
use Throwable;

/**
 * Reads a token a client presents to the revocation or introspection
 * endpoint: an access token is a JWT Guardian signed (its signature and
 * expiry are checked; a revoked one is still found, for revocation), a
 * refresh token is league's encrypted payload. Never logs or stores either.
 */
final class PassportTokenInspector
{
    public function __construct(
        private readonly PassportKeys $keys,
        private readonly PassportTokens $tokens,
        private readonly ResourceBindings $bindings,
    ) {}

    /**
     * The access token's row and claims, when the token is a JWT Guardian
     * signed that has not expired.
     *
     * @return array{row: array{id: string, client_id: string, user_id: string|null, scopes: list<string>, revoked: bool, expires_at: int|null}, claims: AccessTokenClaims}|null
     */
    public function accessToken(string $token): ?array
    {
        $verifier = new JwtAccessTokenVerifier($this->keys, new PassportRevokedAccessTokensNever, config());

        try {
            $claims = $verifier->verify($token);
        } catch (InvalidAccessTokenException) {
            return null;
        }

        $row = $claims->id === null ? null : $this->tokens->accessToken($claims->id);

        return $row === null ? null : ['row' => $row, 'claims' => $claims];
    }

    /**
     * The refresh token's ids, when it decrypts with Passport's key.
     *
     * @return array{id: string, client_id: string, access_token_id: string, user_id: string|null, expires_at: int}|null
     */
    public function refreshToken(string $token): ?array
    {
        $crypt = new class
        {
            use CryptTrait;

            public function open(string $value): string
            {
                return $this->decrypt($value);
            }
        };

        $crypt->setEncryptionKey(Passport::tokenEncryptionKey(app(Encrypter::class)));

        try {
            $data = json_decode($crypt->open($token), true);
        } catch (Throwable) {
            return null;
        }

        if (! is_array($data) || ! is_string($data['refresh_token_id'] ?? null) || ! is_string($data['client_id'] ?? null) || ! is_string($data['access_token_id'] ?? null)) {
            return null;
        }

        $user = $data['user_id'] ?? null;

        return [
            'id' => $data['refresh_token_id'],
            'client_id' => $data['client_id'],
            'access_token_id' => $data['access_token_id'],
            'user_id' => is_string($user) || is_int($user) ? (string) $user : null,
            'expires_at' => is_int($data['expire_time'] ?? null) ? $data['expire_time'] : 0,
        ];
    }

    /**
     * @return array{id: string, client_id: string, user_id: string|null, scopes: list<string>, revoked: bool, expires_at: int|null}|null
     */
    public function accessTokenRow(string $tokenId): ?array
    {
        return $this->tokens->accessToken($tokenId);
    }

    public function isRefreshTokenRevoked(string $refreshTokenId): bool
    {
        return Passport::refreshToken()->newQuery()->whereKey($refreshTokenId)->where('revoked', false)->doesntExist();
    }

    /**
     * The resources an access token is for.
     *
     * @return list<string>
     */
    public function resources(string $accessTokenId): array
    {
        return $this->bindings->resources(ResourceBindings::ACCESS_TOKEN, $accessTokenId);
    }
}
