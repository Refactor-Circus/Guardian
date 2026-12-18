<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use RefactorCircus\Guardian\Domains\OAuth\Console\Commands\PruneOAuthResourcesCommand;
use RefactorCircus\Guardian\Domains\OAuth\Exceptions\OAuthConfigurationException;
use RefactorCircus\Guardian\Domains\OAuth\Passport\AuthorizationServerFactory;
use RefactorCircus\Guardian\Domains\OAuth\Passport\ClientMetadataDocuments;
use RefactorCircus\Guardian\Domains\OAuth\Passport\PassportAdapter;
use RefactorCircus\Guardian\Domains\OAuth\Passport\PassportKeys;
use RefactorCircus\Guardian\Domains\OAuth\Passport\PassportRevokedAccessTokens;
use RefactorCircus\Guardian\Domains\OAuth\Passport\PassportTokens;
use RefactorCircus\Guardian\Domains\OAuth\Passport\ResourceBindings;
use RefactorCircus\Guardian\Domains\OAuth\Passport\ResourceIndicators;
use RefactorCircus\Guardian\Domains\OAuth\Services\ClientScopes;
use RefactorCircus\Guardian\Domains\OAuth\Services\GrantLedger;
use RefactorCircus\Guardian\Domains\OAuth\Services\ScopeCatalog;
use RefactorCircus\Guardian\Domains\OAuth\Support\PublicHosts;
use RefactorCircus\Guardian\Domains\ResourceServer\Contracts\RevokedAccessTokens;
use RefactorCircus\Guardian\Domains\ResourceServer\Contracts\SigningKeys;
use RefactorCircus\Keystone\Support\ServiceProvider;

/**
 * The authorization-server half of Guardian's OAuth layer, on Passport.
 * While `guardian.oauth.enabled` is on (off by default) it rebuilds
 * Passport's `AuthorizationServer` with Guardian's OAuth 2.1 grants and its
 * `ResourceServer` with Guardian's bearer validator, sets the RFC 9068
 * token entity and the scope catalog on Passport, supplies the local
 * signing key and revocation list to the resource server, and serves the
 * protocol endpoints (metadata, JWKS, registration, revocation,
 * introspection) and the client and grant API. The extenders read the
 * config when Passport's services resolve, so the switch works in either
 * provider order.
 */
class OAuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ScopeCatalog::class);
        $this->app->singleton(PassportKeys::class);
        $this->app->singleton(PublicHosts::class);
        $this->app->singleton(ClientMetadataDocuments::class);
        $this->app->singleton(PassportAdapter::class);
        $this->app->singleton(ResourceBindings::class);
        $this->app->singleton(ResourceIndicators::class);
        $this->app->singleton(PassportTokens::class);
        $this->app->singleton(ClientScopes::class);
        $this->app->singleton(GrantLedger::class);

        AuthorizationServerFactory::extend($this->app, $this->enabled(...));

        $this->app->extend(SigningKeys::class, fn (SigningKeys $keys, Application $app): SigningKeys => $this->local()
            ? $app->make(PassportKeys::class)
            : $keys);

        $this->app->extend(RevokedAccessTokens::class, fn (RevokedAccessTokens $revoked, Application $app): RevokedAccessTokens => $this->local()
            ? $app->make(PassportRevokedAccessTokens::class)
            : $revoked);
    }

    public function boot(): void
    {
        // Staff manage Passport's clients and users their grants whether or
        // not Guardian's authorization server is on.
        $this->loadApiRoutesFrom(__DIR__.'/routes.php');

        if ($this->app->runningInConsole()) {
            $this->commands([PruneOAuthResourcesCommand::class]);
        }

        $adapter = $this->app->make(PassportAdapter::class);

        if (! $this->enabled()) {
            $adapter->uninstall();

            return;
        }

        $hosts = $this->app->make(Repository::class)->get('guardian.oauth.registration.redirect_hosts');

        if (is_array($hosts) && in_array('*', $hosts, true)) {
            throw OAuthConfigurationException::wildcardRedirectHost();
        }

        $adapter->install();
        // Packages register their scopes while they boot, after Guardian.
        $this->app->booted(fn () => $adapter->mergeScopes());

        $this->registerRateLimiter();
        $this->schedulePruning();
        $this->loadRoutes();
    }

    /**
     * Prune the expired codes' and tokens' resource bindings daily, unless
     * the host schedules `guardian:prune-oauth-resources` itself
     * (`guardian.oauth.prune.schedule` false).
     */
    private function schedulePruning(): void
    {
        if ($this->app->make(Repository::class)->get('guardian.oauth.prune.schedule') !== true) {
            return;
        }

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command(PruneOAuthResourcesCommand::class)->daily()->withoutOverlapping()->onOneServer();
        });
    }

    private function enabled(): bool
    {
        return $this->app->make(Repository::class)->get('guardian.oauth.enabled') === true;
    }

    /**
     * Whether the resource server checks Guardian's own tokens: the
     * authorization server is on and no other server's JWKS is named.
     */
    private function local(): bool
    {
        $jwks = $this->app->make(Repository::class)->get('guardian.resource_server.jwt.jwks_uri');

        return $this->enabled() && (! is_string($jwks) || $jwks === '');
    }

    /**
     * `guardian-oauth-registration`: dynamic client registration per IP.
     */
    private function registerRateLimiter(): void
    {
        RateLimiter::for('guardian-oauth-registration', function (Request $request): Limit {
            $perMinute = $this->app->make(Repository::class)->get('guardian.oauth.registration.per_minute');

            return is_numeric($perMinute) ? Limit::perMinute((int) $perMinute)->by('ip:'.$request->ip()) : Limit::none();
        });
    }

    private function loadRoutes(): void
    {
        if ($this->routesAreCached()) {
            return;
        }

        $prefix = $this->app->make(Repository::class)->get('guardian.oauth.prefix');

        Route::name('guardian.protocol.')->group(__DIR__.'/well-known.php');
        Route::prefix(is_string($prefix) && $prefix !== '' ? $prefix : 'oauth')->name('guardian.protocol.')->group(__DIR__.'/protocol.php');
    }
}
