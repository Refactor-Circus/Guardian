<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Passport\Grants;

use DateInterval;
use League\OAuth2\Server\Grant\ClientCredentialsGrant;
use League\OAuth2\Server\ResponseTypes\ResponseTypeInterface;
use Psr\Http\Message\ServerRequestInterface;
use RefactorCircus\Guardian\Domains\OAuth\Passport\ResourceBindings;
use RefactorCircus\Guardian\Domains\OAuth\Passport\ResourceIndicators;

/**
 * league's client-credentials grant with RFC 8707: the token's `aud` is the
 * registered resources the request names.
 */
final class GuardianClientCredentialsGrant extends ClientCredentialsGrant
{
    use StampsAudience;

    public function __construct(
        private readonly ResourceIndicators $indicators,
        private readonly ResourceBindings $resourceBindings,
    ) {}

    public function respondToAccessTokenRequest(ServerRequestInterface $request, ResponseTypeInterface $responseType, DateInterval $accessTokenTTL): ResponseTypeInterface
    {
        $this->audience = $this->indicators->fromBody($request);

        try {
            return parent::respondToAccessTokenRequest($request, $responseType, $accessTokenTTL);
        } finally {
            $this->audience = [];
        }
    }

    protected function bindings(): ResourceBindings
    {
        return $this->resourceBindings;
    }
}
