<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Passport\Grants;

use DateInterval;
use DateTimeImmutable;
use League\OAuth2\Server\Entities\AuthCodeEntityInterface;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\ScopeEntityInterface;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\Grant\AuthCodeGrant;
use League\OAuth2\Server\Repositories\AuthCodeRepositoryInterface;
use League\OAuth2\Server\Repositories\RefreshTokenRepositoryInterface;
use League\OAuth2\Server\RequestTypes\AuthorizationRequestInterface;
use League\OAuth2\Server\ResponseTypes\ResponseTypeInterface;
use Psr\Http\Message\ServerRequestInterface;
use RefactorCircus\Guardian\Domains\OAuth\Passport\ResourceBindings;
use RefactorCircus\Guardian\Domains\OAuth\Passport\ResourceIndicators;
use RefactorCircus\Guardian\Domains\OAuth\Services\GrantLedger;
use RefactorCircus\Guardian\Support\Issuer;
use Throwable;

/**
 * league's authorization-code grant with what OAuth 2.1 and RFC 9700 ask
 * of it and RFC 8707 / RFC 9207 add:
 *
 * - PKCE with `S256` on every request, public or confidential client;
 *   `plain` and a missing challenge are refused (RFC 9700 §2.1.1).
 * - `resource` read at `/authorize`, held under the request's PKCE challenge
 *   until the user approves, then bound to the code; at `/token` a `resource` must be one granted, and
 *   the token's `aud` is what was granted or asked (RFC 8707 §2).
 * - `iss` on every authorization response it builds (RFC 9207 §2).
 * - The user's approval recorded as a Guardian grant.
 *
 * Built by Guardian's authorization-server factory in place of Passport's.
 */
final class GuardianAuthCodeGrant extends AuthCodeGrant
{
    use StampsAudience;

    /**
     * The resources of the authorization being completed, for the code.
     *
     * @var list<string>
     */
    private array $approving = [];

    public function __construct(
        AuthCodeRepositoryInterface $authCodeRepository,
        RefreshTokenRepositoryInterface $refreshTokenRepository,
        DateInterval $authCodeTTL,
        private readonly ResourceIndicators $indicators,
        private readonly ResourceBindings $resourceBindings,
        private readonly GrantLedger $ledger,
    ) {
        parent::__construct($authCodeRepository, $refreshTokenRepository, $authCodeTTL);

        // League's own check answers a public client without a redirect;
        // this grant requires S256 of every client, once the redirect URI is
        // known, so the error goes back to the client (RFC 6749 §4.1.2.1).
        $this->disableRequireCodeChallengeForPublicClients();
    }

    public function validateAuthorizationRequest(ServerRequestInterface $request): AuthorizationRequestInterface
    {
        $authorization = parent::validateAuthorizationRequest($request);
        $redirectUri = $this->makeRedirectUri(
            $authorization->getRedirectUri() ?? $this->getClientRedirectUri($authorization->getClient()),
            $authorization->getState() === null ? [] : ['state' => $authorization->getState()],
        );

        if ($authorization->getCodeChallenge() === null) {
            throw new OAuthServerException('A PKCE code challenge (S256) is required.', 3, 'invalid_request', 400, 'Send code_challenge with code_challenge_method=S256.', $redirectUri);
        }

        if ($authorization->getCodeChallengeMethod() !== 'S256') {
            throw new OAuthServerException('The code challenge method must be S256.', 3, 'invalid_request', 400, 'Only code_challenge_method=S256 is accepted.', $redirectUri);
        }

        $this->resourceBindings->bind(
            ResourceBindings::AUTHORIZATION,
            self::pendingKey($authorization),
            $this->indicators->fromQuery($request, $redirectUri),
            new DateTimeImmutable('+1 hour'),
        );

        return $authorization;
    }

    public function completeAuthorizationRequest(AuthorizationRequestInterface $authorizationRequest): ResponseTypeInterface
    {
        $pending = self::pendingKey($authorizationRequest);
        $this->approving = $this->resourceBindings->resources(ResourceBindings::AUTHORIZATION, $pending);
        $this->resourceBindings->forget(ResourceBindings::AUTHORIZATION, $pending);

        try {
            $response = parent::completeAuthorizationRequest($authorizationRequest);
        } finally {
            $resources = $this->approving;
            $this->approving = [];
        }

        $user = $authorizationRequest->getUser()?->getIdentifier();

        if ($authorizationRequest->isAuthorizationApproved() && $user !== null) {
            $this->ledger->approved(
                $user,
                $authorizationRequest->getClient()->getIdentifier(),
                array_values(array_map(fn (ScopeEntityInterface $scope): string => $scope->getIdentifier(), $authorizationRequest->getScopes())),
                $resources,
            );
        }

        return $response;
    }

    public function respondToAccessTokenRequest(ServerRequestInterface $request, ResponseTypeInterface $responseType, DateInterval $accessTokenTTL): ResponseTypeInterface
    {
        $codeId = $this->codeId($request);
        $granted = $codeId === null ? [] : $this->resourceBindings->resources(ResourceBindings::CODE, $codeId);
        $this->audience = $this->indicators->narrow($granted, $this->indicators->fromBody($request));

        try {
            $response = parent::respondToAccessTokenRequest($request, $responseType, $accessTokenTTL);
        } finally {
            $this->audience = [];
        }

        if ($codeId !== null) {
            $this->resourceBindings->forget(ResourceBindings::CODE, $codeId);
        }

        return $response;
    }

    /**
     * RFC 9207: the issuer on every authorization response.
     *
     * @param  array<string, mixed>  $params
     */
    public function makeRedirectUri(string $uri, array $params = [], string $queryDelimiter = '?'): string
    {
        return parent::makeRedirectUri($uri, $params + ['iss' => Issuer::url()], $queryDelimiter);
    }

    /**
     * Where an authorization request's resources wait between `/authorize`
     * and the approval. Passport keeps the request in the session and
     * unserialises it with a class allow-list, so it cannot carry them; the
     * S256 challenge every request must send is unique to it, so the client
     * and challenge name it.
     */
    private static function pendingKey(AuthorizationRequestInterface $authorization): string
    {
        return hash('sha256', $authorization->getClient()->getIdentifier().'|'.$authorization->getCodeChallenge());
    }

    protected function issueAuthCode(
        DateInterval $authCodeTTL,
        ClientEntityInterface $client,
        string $userIdentifier,
        ?string $redirectUri,
        array $scopes = [],
    ): AuthCodeEntityInterface {
        $code = parent::issueAuthCode($authCodeTTL, $client, $userIdentifier, $redirectUri, $scopes);

        $this->resourceBindings->bind(ResourceBindings::CODE, $code->getIdentifier(), $this->approving, $code->getExpiryDateTime());

        return $code;
    }

    protected function bindings(): ResourceBindings
    {
        return $this->resourceBindings;
    }

    /**
     * The id inside the (encrypted) code, to find its resources; null for a
     * code that does not decrypt, which league then refuses itself.
     */
    private function codeId(ServerRequestInterface $request): ?string
    {
        $code = $this->getRequestParameter('code', $request);

        if ($code === null) {
            return null;
        }

        try {
            $payload = json_decode($this->decrypt($code), true);
        } catch (Throwable) {
            return null;
        }

        return is_array($payload) && is_string($payload['auth_code_id'] ?? null) ? $payload['auth_code_id'] : null;
    }
}
