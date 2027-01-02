<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\ResourceServer\Services;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Request;
use RefactorCircus\Guardian\Domains\ResourceServer\Exceptions\ProtectedResourceException;
use RefactorCircus\Guardian\Domains\ResourceServer\Support\ProtectedResource;
use RefactorCircus\Guardian\Domains\ResourceServer\Support\ResourceUri;
use RefactorCircus\Guardian\Support\Issuer;
use RefactorCircus\Keystone\Features\Features;

/**
 * Every protected resource the application serves (RFC 9728): those in
 * `guardian.resource_server.resources`, Guardian's own JSON API and MCP
 * server while they are on, and those packages and the host register with
 * `Guardian::protectResource()`. Registered resources are code state, so
 * the registry is a singleton; config is read on each call.
 */
final class ProtectedResources
{
    /**
     * @var array<string, ProtectedResource>
     */
    private array $registered = [];

    public function __construct(private readonly Repository $config) {}

    public function register(ProtectedResource $resource): void
    {
        $this->registered[$resource->key] = $resource;
    }

    /**
     * @return array<string, ProtectedResource>
     */
    public function all(): array
    {
        return [...$this->builtIn(), ...$this->configured(), ...$this->registered];
    }

    public function find(string $key): ?ProtectedResource
    {
        return $this->all()[$key] ?? null;
    }

    /**
     * @throws ProtectedResourceException
     */
    public function findOrFail(string $key): ProtectedResource
    {
        return $this->find($key) ?? throw ProtectedResourceException::unknown($key);
    }

    /**
     * The resource a resource indicator names, compared canonically.
     */
    public function forIdentifier(string $uri): ?ProtectedResource
    {
        $canonical = ResourceUri::canonical($uri);

        foreach ($this->all() as $resource) {
            if ($canonical !== null && $resource->identifier() === $canonical) {
                return $resource;
            }
        }

        return null;
    }

    /**
     * The resource whose metadata path (RFC 9728 §3.1) is this one: '' for
     * the root document.
     */
    public function forMetadataPath(string $path): ?ProtectedResource
    {
        $path = trim($path, '/');

        foreach ($this->all() as $resource) {
            if (ResourceUri::path($resource->identifier()) === $path) {
                return $resource;
            }
        }

        return null;
    }

    /**
     * The resource covering a request's path, the longest match winning.
     */
    public function forRequest(Request $request): ?ProtectedResource
    {
        $best = null;
        $length = -1;

        foreach ($this->all() as $resource) {
            $covered = $resource->coveredPathLength($request->path());

            if ($covered > $length) {
                [$best, $length] = [$resource, $covered];
            }
        }

        return $best;
    }

    /**
     * The authorization servers a resource trusts when it names none:
     * `guardian.resource_server.authorization_servers`, or Guardian's issuer.
     *
     * @return list<string>
     */
    public function defaultAuthorizationServers(): array
    {
        $configured = $this->config->get('guardian.resource_server.authorization_servers');
        $servers = is_array($configured) ? array_values(array_filter($configured, is_string(...))) : [];

        return $servers === [] ? [Issuer::url()] : $servers;
    }

    /**
     * Guardian's JSON API and web MCP server, while each is on.
     *
     * @return array<string, ProtectedResource>
     */
    private function builtIn(): array
    {
        // Listed whenever their routes exist: with Pennant a flag may be on
        // for one user only, whose token must still name the resource.
        $features = app(Features::class);
        $resources = [];

        if ($features->registers('guardian.api')) {
            $prefix = trim((string) $this->stringConfig('guardian.routes.prefix', 'guardian'), '/');
            $resources['guardian-api'] = ProtectedResource::make('guardian-api', '/'.$prefix)->name('Guardian API')->covers($prefix);
        }

        if ($features->registers('guardian.mcp')) {
            $route = trim((string) $this->stringConfig('guardian.mcp.web.route', 'mcp/guardian'), '/');
            $resources['guardian-mcp'] = ProtectedResource::make('guardian-mcp', '/'.$route)->name('Guardian MCP server')->covers($route);
        }

        return $resources;
    }

    /**
     * @return array<string, ProtectedResource>
     *
     * @throws ProtectedResourceException
     */
    private function configured(): array
    {
        $configured = $this->config->get('guardian.resource_server.resources');
        $resources = [];

        foreach (is_array($configured) ? $configured : [] as $key => $entry) {
            if (! is_array($entry) || ! is_string($entry['uri'] ?? null)) {
                throw ProtectedResourceException::invalidConfig((string) $key);
            }

            $key = is_string($key) ? $key : (string) ($entry['key'] ?? $entry['uri']);

            $resources[$key] = ProtectedResource::make($key, $entry['uri'])
                ->name(is_string($entry['name'] ?? null) ? $entry['name'] : null)
                ->scopes(array_values(array_filter((array) ($entry['scopes'] ?? []), is_string(...))))
                ->authorizationServers(array_values(array_filter((array) ($entry['authorization_servers'] ?? []), is_string(...))))
                ->documentation(is_string($entry['documentation'] ?? null) ? $entry['documentation'] : null)
                ->covers(...array_values(array_filter((array) ($entry['paths'] ?? []), is_string(...))));
        }

        return $resources;
    }

    private function stringConfig(string $key, string $default): string
    {
        $value = $this->config->get($key);

        return is_string($value) && $value !== '' ? $value : $default;
    }
}
