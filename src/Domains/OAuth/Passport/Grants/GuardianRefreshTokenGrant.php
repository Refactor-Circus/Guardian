<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Passport\Grants;

use DateInterval;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\Grant\RefreshTokenGrant;
use League\OAuth2\Server\Repositories\RefreshTokenRepositoryInterface;
use League\OAuth2\Server\ResponseTypes\ResponseTypeInterface;
use Psr\Http\Message\ServerRequestInterface;
use RefactorCircus\Guardian\Domains\OAuth\Passport\RefreshTokenReuse;
use RefactorCircus\Guardian\Domains\OAuth\Passport\ResourceBindings;
use RefactorCircus\Guardian\Domains\OAuth\Passport\ResourceIndicators;
use Throwable;

/**
 * league's refresh-token grant, rotating as Passport configures it, plus:
 *
 * - The new token keeps the old one's resources (`aud`), or the subset the
 *   request's `resource` names (RFC 8707 §2.2).
 * - Reuse detection (RFC 9700 §4.14.2): a refresh token already rotated
 *   away revokes every token of that user and client and the grant, and is
 *   refused with `invalid_grant`.
 */
final class GuardianRefreshTokenGrant extends RefreshTokenGrant
{
    use StampsAudience;

    public function __construct(
        RefreshTokenRepositoryInterface $refreshTokenRepository,
        private readonly ResourceIndicators $indicators,
        private readonly ResourceBindings $resourceBindings,
        private readonly RefreshTokenReuse $reuse,
    ) {
        parent::__construct($refreshTokenRepository);
    }

    public function respondToAccessTokenRequest(ServerRequestInterface $request, ResponseTypeInterface $responseType, DateInterval $accessTokenTTL): ResponseTypeInterface
    {
        try {
            return parent::respondToAccessTokenRequest($request, $responseType, $accessTokenTTL);
        } finally {
            $this->audience = [];
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateOldRefreshToken(ServerRequestInterface $request, string $clientId): array
    {
        try {
            $data = parent::validateOldRefreshToken($request, $clientId);
        } catch (OAuthServerException $exception) {
            $this->detectReuse($request, $clientId);

            throw $exception;
        }

        $accessTokenId = $data['access_token_id'] ?? null;
        $granted = is_string($accessTokenId) ? $this->resourceBindings->resources(ResourceBindings::ACCESS_TOKEN, $accessTokenId) : [];
        $this->audience = $this->indicators->narrow($granted, $this->indicators->fromBody($request));

        return $data;
    }

    protected function bindings(): ResourceBindings
    {
        return $this->resourceBindings;
    }

    /**
     * A refresh token that decrypts, belongs to this client, has not
     * expired, and was revoked by rotation: someone holds a copy.
     */
    private function detectReuse(ServerRequestInterface $request, string $clientId): void
    {
        $token = $this->getRequestParameter('refresh_token', $request);

        if ($token === null) {
            return;
        }

        try {
            $data = json_decode($this->decrypt($token), true);
        } catch (Throwable) {
            return;
        }

        if (! is_array($data) || ($data['client_id'] ?? null) !== $clientId || ! is_int($data['expire_time'] ?? null) || $data['expire_time'] < time()) {
            return;
        }

        $refreshTokenId = $data['refresh_token_id'] ?? null;
        $userId = $data['user_id'] ?? null;

        if (is_string($refreshTokenId) && (is_string($userId) || is_int($userId))) {
            $this->reuse->handle($refreshTokenId, (string) $userId, $clientId);
        }
    }
}
