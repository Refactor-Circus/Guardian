<?php

declare(strict_types=1);

use Illuminate\Http\Client\StrayRequestException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Laravel\Mcp\Server\Transport\FakeTransporter;
use RefactorCircus\Guardian\Domains\DomainServiceProvider;
use RefactorCircus\Guardian\Domains\Permission\Services\GuardianPermissions;
use RefactorCircus\Guardian\Domains\Role\Services\GuardianRoles;
use RefactorCircus\Guardian\Domains\Scim\ScimServiceProvider;
use RefactorCircus\Guardian\Domains\Sso\SsoServiceProvider;
use RefactorCircus\Guardian\GuardianServiceProvider;
use RefactorCircus\Guardian\Mcp\GuardianServer;
use RefactorCircus\Guardian\Support\Integration;
use RefactorCircus\Keen\KeenServiceProvider;
use RefactorCircus\Keystone\Authorization\Contracts\Permissions;
use RefactorCircus\Keystone\Authorization\Contracts\Roles;
use RefactorCircus\Keystone\Packages\PackageRegistry;

/*
 * Without Roster, Guardian works (criterion 3, D-003): it boots, migrates and
 * registers everything but SSO and SCIM, which build on Roster's users and
 * organizations, and `php artisan about` says what SSO and SCIM need. These
 * tests also run in the `standalone` CI job, with Roster uninstalled, so they
 * name none of its classes. Keen is required, so it stays installed there and
 * StandaloneTestCase loads it.
 */

/**
 * Guardian's section of `php artisan about`.
 *
 * @return array<string, mixed>
 */
function standaloneAbout(): array
{
    Artisan::call('about', ['--only' => 'guardian', '--json' => true]);

    /** @var array<string, array<string, mixed>> $about */
    $about = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);

    return $about['guardian'] ?? [];
}

/**
 * Asserts Guardian registered everything but SSO and SCIM.
 */
function assertOnlySsoAndScimSkipped(): void
{
    $routes = array_filter(
        array_keys(Route::getRoutes()->getRoutesByName()),
        fn (string $name): bool => str_starts_with($name, 'guardian.') && (str_contains($name, 'sso') || str_contains($name, 'scim')),
    );

    $tools = (new GuardianServer(new FakeTransporter))->createContext()->tools()
        ->map(fn (object $tool): string => $tool::class)
        ->all();

    expect($routes)->toBe([])
        ->and(app()->getProviders(DomainServiceProvider::class))->not->toBe([])
        ->and(app()->getProviders(SsoServiceProvider::class))->toBe([])
        ->and(app()->getProviders(ScimServiceProvider::class))->toBe([])
        ->and(array_filter($tools, fn (string $tool): bool => str_contains($tool, '\\Domains\\Sso\\') || str_contains($tool, '\\Domains\\Scim\\')))->toBe([])
        ->and(guardianLoadedMigrationPaths())->toBe([])
        ->and(guardianPublishedMigrations('guardian-migrations'))->toBe(guardianMigrationsIn('database/migrations'))
        ->and(guardianPublishedMigrations('guardian-roster-migrations'))->toBe([])
        ->and(array_keys(Artisan::all()))->not->toContain('guardian:upgrade-from-roster')
        ->and(Gate::policies())->not->toBe([]);
}

it('does not see Roster', function (): void {
    expect(app(Integration::class)->rosterInstalled())->toBeFalse()
        ->and(app(Integration::class)->rosterPresent())->toBeFalse();
});

it('is active, and says in php artisan about that SSO and SCIM need Roster', function (): void {
    expect(standaloneAbout())->toBe([
        'status' => 'Active',
        'sso_and_scim' => 'Inactive: install refactor-circus/roster',
    ]);
});

it('skips only the SSO and SCIM providers, routes, tools, migrations\' publish tag and upgrade command', function (): void {
    assertOnlySsoAndScimSkipped();
});

// Guardian loads no migrations: the host publishes `guardian-migrations`,
// which without Roster holds no SSO or SCIM migration, and migrates them.
it('migrates without Roster: the role tables and built-in roles, but no SSO or SCIM table', function (): void {
    $published = array_map(realpath(...), array_keys(ServiceProvider::pathsToPublish(GuardianServiceProvider::class, 'guardian-migrations')));

    expect(Artisan::call('migrate', ['--path' => $published, '--realpath' => true, '--force' => true]))->toBe(0)
        ->and(Schema::hasTable('guardian_roles'))->toBeTrue()
        ->and(Schema::hasTable('guardian_role_assignments'))->toBeTrue()
        ->and(DB::table('guardian_roles')->orderBy('slug')->pluck('slug')->all())->toBe(['admin', 'member', 'super-admin'])
        ->and(DB::table('guardian_permissions')->where('name', 'guardian.roles.view')->exists())->toBeTrue()
        ->and(Schema::hasTable('guardian_sso_connections'))->toBeFalse()
        ->and(Schema::hasTable('guardian_scim_tokens'))->toBeFalse()
        ->and(array_keys(Artisan::all()))->toContain('guardian:sync-permissions');
});

// Criterion 12: Keen is required, so it records and serves Guardian's history
// without Roster too.
it('has Keen serve its history without Roster', function (): void {
    expect(app()->getProviders(KeenServiceProvider::class))->not->toBe([])
        ->and(Schema::hasTable('keen_entries'))->toBeTrue()
        ->and(Route::has('guardian.history.index'))->toBeTrue()
        ->and(toolCatalog())->toContain('list-guardian-history-tool');
});

it('is Keystone\'s role store without Roster', function (): void {
    expect(app(Permissions::class))->toBeInstanceOf(GuardianPermissions::class)
        ->and(app(Roles::class))->toBeInstanceOf(GuardianRoles::class);
});

it('boots its config, translations, package entry and rate limiter', function (): void {
    expect(config('guardian.sso.prefix'))->toBe('roster/sso')
        ->and(config('guardian.scim.middleware'))->toBe(['api', 'throttle:guardian'])
        ->and(__('guardian::guardian.sso_not_found'))->toBe('No single sign-on is set up for this email domain.')
        ->and(app(PackageRegistry::class)->has('guardian'))->toBeTrue()
        ->and(RateLimiter::limiter('guardian'))->not->toBeNull()
        ->and(ServiceProvider::pathsToPublish(GuardianServiceProvider::class, 'guardian-config'))->toHaveCount(1);
});

describe('a Roster without the seams Guardian uses', function (): void {
    it('skips SSO and SCIM, saying a newer Roster is needed', function (Integration $integration): void {
        $this->bootWith($integration);

        expect(app(Integration::class)->rosterInstalled())->toBeFalse()
            ->and(app(Integration::class)->rosterPresent())->toBeTrue()
            ->and(standaloneAbout())->toBe([
                'status' => 'Active',
                'sso_and_scim' => 'Inactive: needs a newer refactor-circus/roster',
            ]);

        assertOnlySsoAndScimSkipped();
    })->with([
        // Roster's class is there, but neither requireSignIn() nor provisionedStatus().
        'without the seam methods' => fn (): Integration => new Integration(
            fn (string $class): bool => true,
            fn (string $class, string $method): bool => false,
        ),
        // Roster and its methods are there, but not the membership sources seam.
        'without the seam classes' => fn (): Integration => new Integration(
            fn (string $class): bool => $class === 'RefactorCircus\\Roster\\Roster',
            fn (string $class, string $method): bool => true,
        ),
    ]);
});

it('serves the role, permission and security log API without Roster (criterion 3)', function (): void {
    $names = array_values(array_filter(
        array_keys(Route::getRoutes()->getRoutesByName()),
        fn (string $name): bool => str_starts_with($name, 'guardian.roles.') || str_starts_with($name, 'guardian.permissions.') || str_contains($name, 'security-events'),
    ));

    $tools = toolCatalog();

    expect($names)->toContain('guardian.roles.index', 'guardian.roles.store', 'guardian.roles.show', 'guardian.roles.update', 'guardian.roles.destroy')
        ->and($names)->toContain('guardian.permissions.index', 'guardian.security-events.index', 'guardian.security-events.show', 'guardian.me.security-events.index')
        ->and($tools)->toContain('list-roles-tool', 'show-role-tool', 'create-role-tool', 'update-role-tool', 'delete-role-tool')
        ->and($tools)->toContain('list-permissions-tool', 'list-role-assignments-tool', 'list-security-events-tool', 'list-my-security-events-tool')
        ->and(array_filter($tools, fn (string $tool): bool => str_contains($tool, 'sso') || str_contains($tool, 'scim')))->toBe([]);
});

it('registers every documented non-SSO/SCIM route and every non-SSO/SCIM tool without Roster', function (): void {
    /** @var array<string, array<string, array{operationId?: string}>> $paths */
    $paths = json_decode((string) file_get_contents(dirname(__DIR__, 3).'/openapi.json'), true, flags: JSON_THROW_ON_ERROR)['paths'];
    $documented = [];

    foreach ($paths as $item) {
        foreach ($item as $operation) {
            $documented[] = (string) ($operation['operationId'] ?? '');
        }
    }

    $standalone = array_values(array_filter($documented, fn (string $name): bool => preg_match('/(^|\.)(sso|scim)[-.]/', $name) !== 1));
    $expectedTools = array_values(array_filter(
        GuardianServer::TOOLS,
        fn (string $tool): bool => ! str_contains($tool, '\\Domains\\Sso\\') && ! str_contains($tool, '\\Domains\\Scim\\'),
    ));

    expect(count($standalone))->toBeGreaterThan(40)
        ->and(array_diff($standalone, array_keys(Route::getRoutes()->getRoutesByName())))->toBe([])
        ->and(array_diff(array_map(fn (string $tool): string => app($tool)->name(), $expectedTools), toolCatalog()))->toBe([]);
});

// 2026-12-18-1804 criterion 18: no suite reaches the network.
it('refuses an HTTP call nobody faked, even after booting again', function (): void {
    expect(fn () => Http::get('https://example.com'))->toThrow(StrayRequestException::class);

    $this->refreshApplication();

    expect(fn () => Http::get('https://example.com'))->toThrow(StrayRequestException::class);
});
