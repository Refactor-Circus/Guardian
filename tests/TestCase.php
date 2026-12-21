<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Tests;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Laravel\Mcp\Server\McpServiceProvider;
use Laravel\Passport\PassportServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use RefactorCircus\Guardian\GuardianServiceProvider;
use RefactorCircus\Guardian\Upgrade\Handover;
use RefactorCircus\Keen\KeenServiceProvider;
use RefactorCircus\Roster\RosterServiceProvider;
use RuntimeException;
use Workbench\App\Models\User;

/**
 * Guardian as an application installs it: with Roster and Keen, on an
 * in-memory database migrated per test with foreign keys enforced.
 *
 * Keen is required and package discovery always loads it (D-002), so every
 * test runs with Keen recording Guardian's changes and serving its history.
 * A test that counts queries turns `guardian.audit.enabled` off.
 *
 * Roster here may be the seams branch, which still ships its own SSO and
 * SCIM, or a Roster that has handed them over. The suite runs Guardian as it
 * will run once Roster has handed them over (`Handover` bound complete), with
 * a seams Roster's live routes moved out of the way (criterion 28), and
 * Roster's SSO and SCIM tables as Roster created them at the pinned SHA.
 * tests/Modes/HandoverPending runs Guardian before the handover.
 *
 * The `mysql` CI job runs the `upgrade-mysql` group on MySQL 8: set
 * DB_CONNECTION to use another of Testbench's connections.
 */
abstract class TestCase extends Orchestra
{
    /**
     * Whether the next application boots with Guardian's JSON API mounted.
     * On as shipped; a test that proves the API can be switched off sets
     * this to false and refreshes the application.
     */
    public static bool $apiRoutes = true;

    /**
     * Whether the next application boots with Guardian's MCP web and local
     * servers both switched on (`guardian.mcp.*`). Otherwise they follow the
     * shipped config: web on, local only while APP_ENV is `local`.
     */
    public static bool $mcpServers = false;

    /**
     * Whether the next application boots with Guardian bound as Keystone's
     * role store (`guardian.role_store.bind`, on as shipped). Roles are
     * then Guardian's own: `grant()` in tests/Pest.php assigns them.
     */
    public static bool $bindAuthorization = true;

    /**
     * Whether the next application boots with a config published before
     * v2.1, which kept the role store switch at `authorization.bind`, off.
     */
    public static bool $legacyBindOff = false;

    /**
     * Config the next application boots with, set after the suite's own: for
     * what Guardian or Keen read only at boot, such as the route group's
     * middleware. A test that sets it refreshes the application and empties
     * it again.
     *
     * @var array<string, mixed>
     */
    public static array $config = [];

    /**
     * The RSA key pair Passport signs and checks access tokens with, made
     * once per process (`passport:keys` writes one to storage/).
     *
     * @var array{private: string, public: string}|null
     */
    private static ?array $passportKeys = null;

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
     * Guardian, with Passport and Keen (which a host gets through package
     * discovery once Guardian is required: its API answers behind
     * `auth:api`, and Keen records and serves its history).
     *
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            PassportServiceProvider::class,
            McpServiceProvider::class,
            RosterServiceProvider::class,
            KeenServiceProvider::class,
            GuardianServiceProvider::class,
        ];
    }

    /**
     * Guardian decides its bindings while providers register, which
     * Testbench does before `defineEnvironment()`: set what it reads there
     * first, as an app's config file would.
     */
    protected function resolveApplicationConfiguration($app): void
    {
        parent::resolveApplicationConfiguration($app);

        $app['config']->set('guardian.role_store.bind', self::$bindAuthorization);

        if (self::$legacyBindOff) {
            $app['config']->set('guardian.authorization', ['enabled' => true, 'bind' => false]);
        }
        // The host's user model, as an app's auth config names it: Guardian
        // watches it for password changes while providers boot.
        $app['config']->set('auth.providers.users.model', User::class);
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('database.default', self::connection());
        $app['config']->set('database.connections.testing.foreign_key_constraints', true);
        $app['config']->set('cache.default', 'array');
        $app['config']->set('hashing.bcrypt.rounds', 4);
        $app['config']->set('roster.users.model', User::class);

        // Routes follow the shipped default (on) unless a test turns them off.
        if (! self::$apiRoutes) {
            $app['config']->set('guardian.routes.enabled', false);
        }

        // Passport's install: the API's `auth:api` guard on the `passport`
        // driver, and the keys `passport:keys` would write.
        $keys = self::passportKeys();

        $app['config']->set('auth.guards.api', ['driver' => 'passport', 'provider' => 'users']);
        $app['config']->set('passport.private_key', $keys['private']);
        $app['config']->set('passport.public_key', $keys['public']);

        if (self::$mcpServers) {
            $app['config']->set('guardian.mcp.web.enabled', true);
            $app['config']->set('guardian.mcp.local.enabled', true);
        }
        // Surface tests cover behaviour; tests/Feature/Authorization turns
        // Guardian's back on, as Roster's suite does.
        $app['config']->set('roster.authorization', false);
        $app['config']->set('guardian.authorization.enabled', false);
        // Roster at the seams branch still ships SSO and SCIM: keep its live
        // routes off Guardian's identical URIs (criterion 28).
        $app['config']->set('roster.sso.prefix', 'roster-legacy/sso');
        $app['config']->set('roster.scim.enabled', false);

        $app->instance(Handover::class, new Handover(fn (string $class): bool => false));

        // Roster's role-assignment unique key, named from its default table,
        // is longer than MySQL's 64-character limit: a shorter table name
        // keeps Roster's migrations running in the `mysql` CI job.
        if (self::connection() === 'mysql') {
            $app['config']->set('roster.tables.role_assignments', 'roster_grants');
        }

        foreach (self::$config as $key => $value) {
            $app['config']->set($key, $value);
        }
    }

    /**
     * Sign the user in as a host's browser is: to the session and, through
     * the Passport cookie Atrium's page sets, to the API's `api` guard
     * (`auth:api`). A named guard signs in to that guard alone.
     *
     * @param  string|null  $guard
     */
    public function be(Authenticatable $user, $guard = null): static
    {
        parent::be($user, $guard);

        if ($guard === null) {
            $this->app?->make(AuthFactory::class)->guard('api')->setUser($user);
        }

        return $this;
    }

    /**
     * @return array{private: string, public: string}
     */
    private static function passportKeys(): array
    {
        if (self::$passportKeys !== null) {
            return self::$passportKeys;
        }

        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $details = $key === false ? false : openssl_pkey_get_details($key);

        if ($key === false || $details === false || ! openssl_pkey_export($key, $private) || ! is_string($private) || ! is_string($details['key'] ?? null)) {
            throw new RuntimeException('Could not make an RSA key pair for Passport: '.openssl_error_string());
        }

        return self::$passportKeys = ['private' => $private, 'public' => $details['key']];
    }

    /**
     * The database connection the suite runs on: Testbench's in-memory
     * SQLite `testing` connection unless DB_CONNECTION names another.
     */
    protected static function connection(): string
    {
        $connection = getenv('DB_CONNECTION');

        return is_string($connection) && $connection !== '' ? $connection : 'testing';
    }

    /**
     * Guardian's create migrations run last, in a batch of their own, so a
     * test can roll back just them.
     *
     * The upgrade migration is left out here: with the handover complete it
     * would rename the empty legacy SSO and SCIM tables (tests/Fixtures).
     * tests/Feature/Upgrade runs it on the states it handles, and
     * tests/Modes/HandoverPending runs every migration.
     */
    protected function defineDatabaseMigrations(): void
    {
        // A server database outlives the test: start each one empty.
        if (self::connection() !== 'testing') {
            Artisan::call('db:wipe', ['--force' => true]);
        }

        $this->loadLaravelMigrations();
        $this->loadMigrationsFrom(dirname(__DIR__).'/vendor/refactor-circus/roster/database/migrations');
        // Keen's log, before Guardian's migrations, which it records.
        $this->loadMigrationsFrom(dirname(__DIR__).'/vendor/refactor-circus/keen/database/migrations');
        // Roster's SSO and SCIM tables as Roster created them at the pinned
        // SHA, so the upgrade has something to move whichever Roster is
        // installed: one that still ships SSO and SCIM has made them already.
        $this->loadMigrationsFrom(__DIR__.'/Fixtures/roster-sso-scim');
        $this->loadMigrationsFrom(['--path' => $this->guardianMigrations()]);
    }

    /**
     * @return list<string>
     */
    protected function guardianMigrations(): array
    {
        return array_values(array_filter(
            [...(array) glob(dirname(__DIR__).'/database/migrations/*.php'), ...(array) glob(dirname(__DIR__).'/database/migrations/roster/*.php')],
            fn (mixed $path): bool => is_string($path) && ! str_ends_with($path, '_upgrade_guardian_from_roster.php'),
        ));
    }

    /**
     * The in-memory database goes with the application, so it is not rolled
     * back first: Guardian's down() would refuse the rows a test left.
     */
    protected function tearDown(): void
    {
        $this->cachedTestMigratorProcessors = [];

        parent::tearDown();
    }
}
