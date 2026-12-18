<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Tests;

use Illuminate\Container\Container;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ServiceProvider;
use Laravel\Mcp\Server\McpServiceProvider;
use Laravel\Passport\PassportServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use RefactorCircus\Guardian\GuardianServiceProvider;
use RefactorCircus\Guardian\Support\Integration;
use RefactorCircus\Keen\KeenServiceProvider;

/**
 * Guardian without Roster (D-023, D-032).
 *
 * The bound Integration reports Roster missing, so this runs the same inside
 * `composer test`, where it is a dev dependency, and in the `standalone` CI
 * job, where it is uninstalled. It names no Roster class. Keen is required
 * and package discovery always loads it (D-002), so its provider and its
 * migrations are here as in any application.
 */
abstract class StandaloneTestCase extends Orchestra
{
    /**
     * The Integration the next boot binds, in place of the default one.
     */
    private static ?Integration $integration = null;

    /**
     * Publish paths are static, so forget what earlier suites' boots left:
     * this suite asserts Guardian publishes none of its Roster-backed
     * migrations.
     */
    protected function setUp(): void
    {
        self::forgetPublishedPaths();

        parent::setUp();
    }

    /**
     * Every application a test boots, the first and any refreshed one,
     * refuses an HTTP call nobody faked: no test reaches the network (the
     * breach check, Twilio, a payment provider a protected action calls).
     */
    protected function refreshApplication(): void
    {
        parent::refreshApplication();

        Http::preventStrayRequests();
    }

    /**
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [PassportServiceProvider::class, McpServiceProvider::class, KeenServiceProvider::class, GuardianServiceProvider::class];
    }

    /**
     * Keen's log, which records Guardian's changes. Guardian loads none of
     * its migrations; its tables are left for the tests to migrate from what
     * `guardian-migrations` publishes, as a host would.
     */
    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(dirname(__DIR__).'/vendor/refactor-circus/keen/database/migrations');
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('database.default', 'testing');
        $app['config']->set('cache.default', 'array');
        // Mounted if anything registered them, so their absence means something.
        $app['config']->set('guardian.routes.enabled', true);

        $app->instance(Integration::class, self::$integration ?? new Integration(fn (string $class): bool => false));
    }

    /**
     * Boot the application again with another Integration bound, for what
     * Guardian decides only at boot.
     */
    protected function bootWith(Integration $integration): void
    {
        self::$integration = $integration;
        self::forgetPublishedPaths();

        try {
            $this->refreshApplication();
        } finally {
            self::$integration = null;

            Container::setInstance($this->app);
            Facade::clearResolvedInstances();
            Facade::setFacadeApplication($this->app);
        }
    }

    /**
     * The in-memory database goes with the application, so Keen's migrations
     * are not rolled back first: after bootWith() the fresh database has no
     * migrations table to roll back from.
     */
    protected function tearDown(): void
    {
        $this->cachedTestMigratorProcessors = [];

        parent::tearDown();
    }

    private static function forgetPublishedPaths(): void
    {
        ServiceProvider::$publishes = [];
        ServiceProvider::$publishGroups = [];
    }
}
