<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Support\Concerns;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Facades\Route;
use RefactorCircus\Keystone\Features\Features;

/**
 * Loads a domain's browser-only routes - those that read or write the
 * session - in their own group behind `guardian.routes.session_middleware`,
 * with the same prefix and `guardian.` names as the JSON API's other routes.
 *
 * They sign in with the session guard (`web`, `auth`), not `auth:api`:
 * inside `web`, `EncryptCookies` decrypts Passport's `laravel_token` cookie
 * before Passport's guard, which decrypts it again and fails.
 */
trait LoadsSessionRoutes
{
    /**
     * The middleware the session routes run behind when the config leaves
     * `routes.session_middleware` out.
     *
     * @var list<string>
     */
    private static array $sessionMiddleware = ['web', 'auth', 'throttle:guardian'];

    protected function loadSessionRoutesFrom(string $routes): void
    {
        $package = $this->package();

        $features = $this->app->make(Features::class);
        $feature = $package->key.'.api';

        if (! $features->registers($feature) || $this->routesAreCached()) {
            return;
        }

        $config = $this->app->make(Repository::class);

        $prefix = $config->get($package->configKey('routes.prefix'));
        $configured = $config->get($package->configKey('routes.session_middleware'));
        $middleware = is_array($configured) ? array_values(array_filter($configured, is_string(...))) : self::$sessionMiddleware;

        Route::prefix(is_string($prefix) ? $prefix : $package->key)
            ->middleware($features->guard($middleware, [$feature]))
            ->name($package->key.'.')
            ->group($routes);
    }
}
