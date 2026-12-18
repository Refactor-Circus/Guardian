<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Tests;

use Laravel\Passport\Bridge\AccessToken;
use Laravel\Passport\Passport;

/**
 * Guardian with its OAuth authorization server on (`guardian.oauth.enabled`)
 * over Passport's tables, with the scopes the tests ask for and a
 * protected resource at `/api/orders`. Passport's statics are put back
 * after each test, so other suites in the process see Passport as shipped.
 */
abstract class OAuthTestCase extends TestCase
{
    protected function resolveApplicationConfiguration($app): void
    {
        parent::resolveApplicationConfiguration($app);

        $app['config']->set('app.url', 'https://app.test');
        $app['config']->set('guardian.oauth.enabled', true);
        $app['config']->set('guardian.oauth.scopes', ['orders.read' => 'Read orders', 'orders.write' => 'Change orders', 'mcp:use' => 'Use MCP servers']);
        $app['config']->set('guardian.resource_server.resources', [
            'orders-api' => ['uri' => '/api/orders', 'name' => 'Orders API', 'scopes' => ['orders.read'], 'paths' => ['api/orders']],
        ]);
    }

    protected function defineDatabaseMigrations(): void
    {
        parent::defineDatabaseMigrations();

        $this->loadMigrationsFrom(dirname(__DIR__).'/vendor/laravel/passport/database/migrations');
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        Passport::$scopes = [];
        Passport::resolveClientsUsing(null);
        Passport::useAccessTokenEntity(AccessToken::class);
    }
}
