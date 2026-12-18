<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\ResourceServer\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use RefactorCircus\Guardian\Domains\ResourceServer\Contracts\AccessTokenVerifier;
use RefactorCircus\Guardian\Domains\ResourceServer\Exceptions\InvalidAccessTokenException;
use RefactorCircus\Guardian\Domains\ResourceServer\Exceptions\ProtectedResourceException;
use RefactorCircus\Guardian\Domains\ResourceServer\Services\ProtectedResources;
use RefactorCircus\Guardian\Domains\ResourceServer\Support\AccessTokenClaims;
use RefactorCircus\Guardian\Domains\ResourceServer\Support\BearerChallenge;
use RefactorCircus\Guardian\Domains\ResourceServer\Support\ProtectedResource;
use Symfony\Component\HttpFoundation\Response;

/**
 * `guardian.resource[:{resource key}[,{scope},...]]`: the request must carry
 * a bearer access token (RFC 6750 §2.1) that the configured verifier
 * accepts, issued by an authorization server the resource trusts, for this
 * resource (`aud`, RFC 8707 / RFC 9068 §4) and holding every listed scope.
 * Otherwise it answers 401 or 403 with a `WWW-Authenticate` challenge that
 * points at the resource's RFC 9728 metadata. Without a key, the resource
 * whose paths cover the request is used.
 *
 * On success the claims are on the request as `guardian.access_token`
 * (`AccessTokenClaims`); signing the user in stays the guard's job (put
 * `auth:api` after this middleware).
 */
final class RequireAccessToken
{
    public const string ATTRIBUTE = 'guardian.access_token';

    public function __construct(
        private readonly ProtectedResources $resources,
        private readonly AccessTokenVerifier $verifier,
    ) {}

    public function handle(Request $request, Closure $next, ?string $resource = null, string ...$scopes): Response
    {
        $protected = $resource !== null && $resource !== ''
            ? $this->resources->findOrFail($resource)
            : ($this->resources->forRequest($request) ?? throw ProtectedResourceException::uncovered($request->path()));

        $scopes = array_values($scopes);
        $token = $request->bearerToken();

        if ($token === null || $token === '') {
            return BearerChallenge::response($protected, scopes: $scopes);
        }

        try {
            $claims = $this->verifier->verify($token);
            $this->check($protected, $claims, $scopes);
        } catch (InvalidAccessTokenException $exception) {
            return BearerChallenge::response($protected, $exception->error, $exception->getMessage(), $exception->error === 'insufficient_scope' ? $scopes : []);
        }

        $request->attributes->set(self::ATTRIBUTE, $claims);

        return $next($request);
    }

    /**
     * @param  list<string>  $scopes
     *
     * @throws InvalidAccessTokenException
     */
    private function check(ProtectedResource $resource, AccessTokenClaims $claims, array $scopes): void
    {
        $issuers = $resource->authorizationServers === [] ? $this->resources->defaultAuthorizationServers() : $resource->authorizationServers;
        $issuers = array_map(fn (string $issuer): string => rtrim($issuer, '/'), $issuers);

        if ($claims->issuer === null || ! in_array(rtrim($claims->issuer, '/'), $issuers, true)) {
            throw InvalidAccessTokenException::because('The access token was issued by an authorization server this resource does not trust.');
        }

        if (! $claims->isFor($resource->identifier())) {
            throw InvalidAccessTokenException::because('The access token was not issued for this resource.');
        }

        foreach ($scopes as $scope) {
            if (! $claims->hasScope($scope)) {
                throw InvalidAccessTokenException::insufficientScope('The access token lacks a scope this request needs.');
            }
        }
    }
}
