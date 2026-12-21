<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\ResourceServer\Services;

use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Client\Factory as Http;
use RefactorCircus\Guardian\Domains\ResourceServer\Contracts\SigningKeys;
use RefactorCircus\Guardian\Domains\ResourceServer\Support\Jwk;
use Throwable;

/**
 * Signing keys fetched from an authorization server's JWKS
 * (`guardian.resource_server.jwt.jwks_uri`, RFC 7517), cached for
 * `jwt.cache_seconds`. Without a URI there are none: Guardian's own
 * authorization server supplies its key in place of this one.
 */
final class JwksSigningKeys implements SigningKeys
{
    public function __construct(
        private readonly Http $http,
        private readonly Cache $cache,
        private readonly Repository $config,
    ) {}

    public function keys(): array
    {
        $uri = $this->config->get('guardian.resource_server.jwt.jwks_uri');

        if (! is_string($uri) || $uri === '') {
            return [];
        }

        $seconds = $this->config->get('guardian.resource_server.jwt.cache_seconds');

        /** @var array<string, string> */
        return $this->cache->remember('guardian:jwks:'.hash('sha256', $uri), is_numeric($seconds) ? (int) $seconds : 3600, fn (): array => $this->fetch($uri));
    }

    /**
     * @return array<string, string>
     */
    private function fetch(string $uri): array
    {
        try {
            $document = $this->http->timeout(5)->acceptJson()->get($uri)->throw()->json();
        } catch (Throwable) {
            return [];
        }

        $keys = [];

        foreach (is_array($document['keys'] ?? null) ? $document['keys'] : [] as $index => $jwk) {
            if (! is_array($jwk) || (isset($jwk['use']) && $jwk['use'] !== 'sig')) {
                continue;
            }

            $pem = Jwk::toPem($jwk);

            if ($pem !== null) {
                $keys[is_string($jwk['kid'] ?? null) ? $jwk['kid'] : (string) $index] = $pem;
            }
        }

        return $keys;
    }
}
