<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\ResourceServer\Support;

use Illuminate\Support\Facades\URL;

/**
 * One protected resource (RFC 9728): an MCP server, an API prefix, any
 * service that accepts the authorization server's access tokens. Its URI
 * is the resource indicator clients ask tokens for (RFC 8707) and the
 * audience those tokens carry (RFC 9068).
 *
 *     ProtectedResource::make('orders-api', '/api/orders')
 *         ->name('Orders API')
 *         ->scopes(['orders.read', 'orders.write'])
 *         ->covers('api/orders');
 *
 * A path is resolved against the application URL when it is read.
 */
final class ProtectedResource
{
    public private(set) string $key;

    public private(set) string $uri;

    public private(set) ?string $name = null;

    /**
     * The scopes a client needs for basic use (`scopes_supported`).
     *
     * @var list<string>
     */
    public private(set) array $scopes = [];

    /**
     * Issuer URLs of the authorization servers trusted for this resource;
     * none means Guardian's own.
     *
     * @var list<string>
     */
    public private(set) array $authorizationServers = [];

    /**
     * Request paths (no leading slash) the resource answers under, so the
     * `guardian.resource` middleware can find it without a key.
     *
     * @var list<string>
     */
    public private(set) array $paths = [];

    public private(set) ?string $documentation = null;

    private function __construct(string $key, string $uri)
    {
        $this->key = $key;
        $this->uri = $uri;
    }

    public static function make(string $key, string $uri): self
    {
        return new self($key, $uri);
    }

    public function name(?string $name): self
    {
        $this->name = $name;

        return $this;
    }

    /**
     * @param  list<string>  $scopes
     */
    public function scopes(array $scopes): self
    {
        $this->scopes = array_values(array_unique($scopes));

        return $this;
    }

    /**
     * @param  list<string>  $authorizationServers
     */
    public function authorizationServers(array $authorizationServers): self
    {
        $this->authorizationServers = $authorizationServers;

        return $this;
    }

    public function covers(string ...$paths): self
    {
        $this->paths = array_values(array_unique([...$this->paths, ...array_map(fn (string $path): string => trim($path, '/'), $paths)]));

        return $this;
    }

    public function documentation(?string $documentation): self
    {
        $this->documentation = $documentation;

        return $this;
    }

    /**
     * The canonical absolute URI: the resource indicator.
     */
    public function identifier(): string
    {
        return ResourceUri::resolve($this->uri);
    }

    /**
     * Where its RFC 9728 metadata is served: the well-known path inserted
     * before the resource's own path (§3.1).
     */
    public function metadataUrl(): string
    {
        $path = ResourceUri::path($this->identifier());

        return URL::to('/.well-known/oauth-protected-resource'.($path === '' ? '' : '/'.$path));
    }

    /**
     * The RFC 9728 §2 document.
     *
     * @param  list<string>  $defaultAuthorizationServers
     * @return array<string, mixed>
     */
    public function metadata(array $defaultAuthorizationServers): array
    {
        return array_filter([
            'resource' => $this->identifier(),
            'authorization_servers' => $this->authorizationServers === [] ? $defaultAuthorizationServers : $this->authorizationServers,
            'scopes_supported' => $this->scopes === [] ? null : $this->scopes,
            'bearer_methods_supported' => ['header'],
            'resource_name' => $this->name,
            'resource_documentation' => $this->documentation,
        ], fn (mixed $value): bool => $value !== null && $value !== []);
    }

    /**
     * Whether a request path (no leading slash) lies under one of its paths.
     * The longest match wins in the registry.
     */
    public function coveredPathLength(string $path): int
    {
        $path = trim($path, '/');
        $longest = -1;

        foreach ($this->paths as $prefix) {
            if ($prefix === '' || $path === $prefix || str_starts_with($path, $prefix.'/')) {
                $longest = max($longest, strlen($prefix));
            }
        }

        return $longest;
    }
}
