<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Passport\Grants;

use DateInterval;
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use RefactorCircus\Guardian\Domains\OAuth\Passport\GuardianAccessToken;
use RefactorCircus\Guardian\Domains\OAuth\Passport\ResourceBindings;

/**
 * The resources a grant decided for the token it is issuing go on the
 * token (`aud`) and into the bindings, so a refresh, revocation or
 * introspection knows them. The grant objects live as long as the
 * authorization server, so `$audience` is set and cleared within one
 * token request (try/finally in each grant).
 */
trait StampsAudience
{
    /**
     * @var list<string>
     */
    private array $audience = [];

    abstract protected function bindings(): ResourceBindings;

    protected function issueAccessToken(
        DateInterval $accessTokenTTL,
        ClientEntityInterface $client,
        ?string $userIdentifier,
        array $scopes = [],
    ): AccessTokenEntityInterface {
        $token = parent::issueAccessToken($accessTokenTTL, $client, $userIdentifier, $scopes);

        if ($token instanceof GuardianAccessToken) {
            $token->setAudiences($this->audience);
        }

        $this->bindings()->bind(ResourceBindings::ACCESS_TOKEN, $token->getIdentifier(), $this->audience, $token->getExpiryDateTime());

        return $token;
    }
}
