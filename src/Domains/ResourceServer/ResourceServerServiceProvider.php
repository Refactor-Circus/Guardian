<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\ResourceServer;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;
use RefactorCircus\Guardian\Domains\ResourceServer\Contracts\AccessTokenVerifier;
use RefactorCircus\Guardian\Domains\ResourceServer\Contracts\RevokedAccessTokens;
use RefactorCircus\Guardian\Domains\ResourceServer\Contracts\SigningKeys;
use RefactorCircus\Guardian\Domains\ResourceServer\Exceptions\ProtectedResourceException;
use RefactorCircus\Guardian\Domains\ResourceServer\Http\Middleware\RequireAccessToken;
use RefactorCircus\Guardian\Domains\ResourceServer\Services\JwksSigningKeys;
use RefactorCircus\Guardian\Domains\ResourceServer\Services\NoRevokedAccessTokens;
use RefactorCircus\Guardian\Domains\ResourceServer\Services\ProtectedResources;
use RefactorCircus\Guardian\Domains\ResourceServer\Verifiers\IntrospectionAccessTokenVerifier;
use RefactorCircus\Guardian\Domains\ResourceServer\Verifiers\JwtAccessTokenVerifier;
use RefactorCircus\Keystone\Support\ServiceProvider;

/**
 * The resource-server half of Guardian's OAuth layer, engine-agnostic: the
 * protected-resource registry, its RFC 9728 metadata at
 * `/.well-known/oauth-protected-resource[/{path}]` (while
 * `guardian.resource_server.enabled` is on), and the `guardian.resource`
 * middleware with its verifier (`guardian.resource_server.verifier`: `jwt`,
 * `introspection` or a class). Guardian's own authorization server, when
 * on, supplies the local signing key and revocation list.
 */
class ResourceServerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ProtectedResources::class);
        $this->app->singleton(SigningKeys::class, JwksSigningKeys::class);
        $this->app->singleton(RevokedAccessTokens::class, NoRevokedAccessTokens::class);
        $this->app->bind(AccessTokenVerifier::class, fn (Application $app): AccessTokenVerifier => $this->verifier($app));
    }

    public function boot(): void
    {
        $this->app->make(Router::class)->aliasMiddleware('guardian.resource', RequireAccessToken::class);

        $config = $this->app->make(Repository::class);

        if ($config->get('guardian.resource_server.enabled') === true && ! $this->routesAreCached()) {
            Route::name('guardian.protocol.')->group(__DIR__.'/routes.php');
        }
    }

    /**
     * @throws ProtectedResourceException
     */
    private function verifier(Application $app): AccessTokenVerifier
    {
        $verifier = $app->make(Repository::class)->get('guardian.resource_server.verifier');

        return match ($verifier) {
            null, 'jwt' => $app->make(JwtAccessTokenVerifier::class),
            'introspection' => $app->make(IntrospectionAccessTokenVerifier::class),
            default => is_string($verifier) && is_a($verifier, AccessTokenVerifier::class, true)
                ? $app->make($verifier)
                : throw ProtectedResourceException::unknownVerifier(is_string($verifier) ? $verifier : get_debug_type($verifier)),
        };
    }
}
