<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian;

use Closure;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Guardian\Domains\OAuth\Services\ScopeCatalog;
use RefactorCircus\Guardian\Domains\ResourceServer\Services\ProtectedResources;
use RefactorCircus\Guardian\Domains\ResourceServer\Support\ProtectedResource;
use RefactorCircus\Guardian\Support\Labels;

/**
 * Guardian's entry point for application code, behind the `Guardian` facade.
 * SSO and SCIM are reached through their actions, HTTP API and MCP tools.
 */
class Guardian
{
    public function __construct(private readonly Labels $labels) {}

    /**
     * Name a model of this class, or a subclass, where Guardian's API shows
     * it (a role assignment's `user_label` and `scope_label`, D-053), from a
     * service provider's `boot()`:
     *
     *     Guardian::label(Organization::class, fn (Organization $organization) => $organization->legal_name);
     *
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $class
     * @param  Closure(TModel): mixed  $label
     */
    public function label(string $class, Closure $label): static
    {
        $this->labels->using($class, $label);

        return $this;
    }

    /**
     * Put an API behind Guardian's resource server, from a service
     * provider's `register()` or `boot()`: it gets RFC 9728 metadata at
     * `/.well-known/oauth-protected-resource/{path}`, and the
     * `guardian.resource:{key}` middleware checks tokens for it.
     *
     *     Guardian::protectResource(ProtectedResource::make('orders-api', '/api/orders')->scopes(['orders.read']));
     */
    public function protectResource(ProtectedResource $resource): static
    {
        app(ProtectedResources::class)->register($resource);

        return $this;
    }

    /**
     * Every protected resource: Guardian's own, configured and registered.
     *
     * @return array<string, ProtectedResource>
     */
    public function resources(): array
    {
        return app(ProtectedResources::class)->all();
    }

    /**
     * Add scopes to the authorization server's catalog (advertised in its
     * metadata and grantable to clients whose profile lists them).
     *
     * @param  array<string, string>  $scopes  scope => description
     */
    public function oauthScopes(array $scopes): static
    {
        app(ScopeCatalog::class)->register($scopes);

        return $this;
    }
}
