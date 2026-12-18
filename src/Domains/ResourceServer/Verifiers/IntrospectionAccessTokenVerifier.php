<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\ResourceServer\Verifiers;

use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Client\Factory as Http;
use RefactorCircus\Guardian\Domains\ResourceServer\Contracts\AccessTokenVerifier;
use RefactorCircus\Guardian\Domains\ResourceServer\Exceptions\InvalidAccessTokenException;
use RefactorCircus\Guardian\Domains\ResourceServer\Support\AccessTokenClaims;
use Throwable;

/**
 * Asks the authorization server whether a token is active (RFC 7662),
 * authenticating with `introspection.client_id` / `client_secret`
 * (`client_secret_basic`). An active answer is cached for
 * `introspection.cache_seconds` (never past the token's `exp`), keyed by a
 * hash of the token, never the token. Works with opaque tokens and with any
 * authorization server that offers introspection.
 */
final class IntrospectionAccessTokenVerifier implements AccessTokenVerifier
{
    public function __construct(
        private readonly Http $http,
        private readonly Cache $cache,
        private readonly Repository $config,
    ) {}

    public function verify(string $token): AccessTokenClaims
    {
        $key = 'guardian:introspection:'.hash('sha256', $token);

        /** @var array<string, mixed>|null $cached */
        $cached = $this->cache->get($key);
        $claims = is_array($cached) ? $cached : $this->introspect($token);

        if (($claims['active'] ?? false) !== true) {
            throw InvalidAccessTokenException::because('The access token is not active.');
        }

        $exp = is_numeric($claims['exp'] ?? null) ? (int) $claims['exp'] : null;

        if ($exp !== null && $exp < time()) {
            throw InvalidAccessTokenException::because('The access token expired.');
        }

        if (! is_array($cached)) {
            $seconds = $this->config->get('guardian.resource_server.introspection.cache_seconds');
            $seconds = is_numeric($seconds) ? (int) $seconds : 60;
            $seconds = $exp === null ? $seconds : min($seconds, $exp - time());

            if ($seconds > 0) {
                $this->cache->put($key, $claims, $seconds);
            }
        }

        return AccessTokenClaims::fromClaims($claims);
    }

    /**
     * @return array<string, mixed>
     */
    private function introspect(string $token): array
    {
        $endpoint = $this->config->get('guardian.resource_server.introspection.endpoint');
        $clientId = $this->config->get('guardian.resource_server.introspection.client_id');
        $secret = $this->config->get('guardian.resource_server.introspection.client_secret');

        if (! is_string($endpoint) || ! is_string($clientId) || ! is_string($secret)) {
            throw InvalidAccessTokenException::because('Token introspection is not configured.');
        }

        try {
            $answer = $this->http->timeout(5)->asForm()->acceptJson()
                ->withBasicAuth(rawurlencode($clientId), rawurlencode($secret))
                ->post($endpoint, ['token' => $token, 'token_type_hint' => 'access_token'])
                ->throw()
                ->json();
        } catch (Throwable) {
            throw InvalidAccessTokenException::because('The authorization server could not be asked about the access token.');
        }

        /** @var array<string, mixed> */
        return is_array($answer) ? $answer : [];
    }
}
