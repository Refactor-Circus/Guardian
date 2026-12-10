<?php

declare(strict_types=1);

require_once __DIR__.'/Permission/helpers.php';
require_once __DIR__.'/TwoFactor/helpers.php';

use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use RefactorCircus\Guardian\Domains\Role\Models\RoleModel;
use RefactorCircus\Guardian\Domains\TwoFactor\Models\PasskeyModel;
use RefactorCircus\Guardian\Mcp\GuardianServer;
use RefactorCircus\Keen\Domains\Audit\Mcp\Tools\ListHistoryTool;
use RefactorCircus\Keen\Domains\Audit\Models\AuditEntryModel;
use RefactorCircus\Keen\Keen;
use RefactorCircus\Keen\KeenServiceProvider;
use RefactorCircus\Keystone\Packages\PackageRegistry;
use Workbench\App\Models\User;

/*
 * Guardian on Keen 3 (criteria 4, 5, 6 and 16). Keen is required, and the
 * base TestCase loads it as package discovery does (D-002): it records
 * Guardian's changes as package `guardian`, with the factors' secrets
 * redacted, and serves Guardian's history, `GET guardian/history` and
 * `list-guardian-history-tool`, under the rule Guardian sets (D-003).
 */

/**
 * The fields TwoFactorServiceProvider has Keen redact.
 */
const TWO_FACTOR_SECRETS = ['secret', 'destination', 'code_hash', 'public_key', 'credential_id'];

/**
 * Who may read a user's history in these tests: its `view` lets in readers
 * named Reader, its `viewAny` (the user is gone) readers named Lister.
 */
final class GuardianHistorySubjectPolicy
{
    public function view(User $user, User $subject): bool
    {
        return $user->name === 'Reader';
    }

    public function viewAny(User $user): bool
    {
        return $user->name === 'Lister';
    }
}

/**
 * Each path under the values where a two-factor secret field holds anything
 * but `[redacted]`.
 *
 * @param  array<array-key, mixed>  $values
 * @return list<string>
 */
function unredactedFactorFields(array $values, string $path = ''): array
{
    $found = [];

    foreach ($values as $key => $value) {
        $at = $path === '' ? (string) $key : $path.'.'.$key;

        if (is_string($key) && in_array($key, TWO_FACTOR_SECRETS, true)) {
            foreach ((array) $value as $held) {
                if ($held !== '[redacted]') {
                    $found[] = $at;
                }
            }

            continue;
        }

        if (is_array($value)) {
            $found = [...$found, ...unredactedFactorFields($value, $at)];
        }
    }

    return $found;
}

/**
 * The history tool Keen adds to GuardianServer.
 */
function guardianHistoryTool(): ListHistoryTool
{
    return new ListHistoryTool(app(PackageRegistry::class)->get('guardian'));
}

/**
 * Give the user `guardian.security.view`, globally.
 */
function withSecurityView(User $user): User
{
    assignDirectly($user, roleGranting('history-reader', ['guardian.security.view'], RoleModel::GLOBAL));

    return $user;
}

it('loads Keen\'s provider and migrations in the base test case', function (): void {
    expect(app()->getProviders(KeenServiceProvider::class))->not->toBe([])
        ->and(Schema::hasTable((new AuditEntryModel)->getTable()))->toBeTrue();
});

// Criterion 5: the two-factor domain's hooks reach Keen 3.
it('records two-factor enrolments as Guardian\'s, holding none of the factors\' secrets', function (): void {
    $ada = user();
    [, $secret] = enrolTotp($ada);
    enrolOneTimeCode($ada, fakeOneTimeCodeChannel(), destination: 'ada.private@example.com');
    registerPasskey($ada);
    $passkey = PasskeyModel::query()->where('user_id', $ada->getKey())->sole();

    $entries = AuditEntryModel::query()->where('source', 'guardian')->get();
    $recorded = $entries->map(fn (AuditEntryModel $entry): array => ['changes' => $entry->changes, 'context' => $entry->context])->all();
    $log = (string) json_encode(AuditEntryModel::query()->get()->toArray());

    expect($entries)->not->toBeEmpty()
        ->and(unredactedFactorFields($recorded))->toBe([]);

    foreach ([$secret, 'ada.private@example.com', (string) $passkey->credential_id] as $value) {
        expect($log)->not->toContain($value);
    }
});

describe('Guardian\'s history, served by Keen', function (): void {
    it('is GET guardian/history, guardian.history.index, behind guardian.routes.middleware', function (): void {
        /** @var list<string> $middleware */
        $middleware = config('guardian.routes.middleware');
        $route = Route::getRoutes()->getByName('guardian.history.index');

        expect($route)->toBeInstanceOf(RoutingRoute::class)
            ->and($route?->uri())->toBe('guardian/history')
            ->and($route?->methods())->toContain('GET')
            ->and(array_slice($route?->gatherMiddleware() ?? [], 0, count($middleware)))->toBe($middleware)
            ->and((string) $route?->getControllerClass())->toStartWith('RefactorCircus\\Keen\\');
    });

    it('clashes with no route of Guardian\'s, which declares no history route itself', function (): void {
        $routes = Route::getRoutes()->getRoutes();

        $clashing = array_filter($routes, fn (RoutingRoute $route): bool => in_array('GET', $route->methods(), true)
            && $route->getName() !== 'guardian.history.index'
            && preg_match('#^guardian/(history|\{[^/]+\})$#', $route->uri()) === 1);

        $guardians = array_filter($routes, fn (RoutingRoute $route): bool => str_starts_with((string) $route->getControllerClass(), 'RefactorCircus\\Guardian\\')
            && str_contains($route->uri(), 'history'));

        expect($clashing)->toBe([])
            ->and($guardians)->toBe([]);
    });

    it('adds list-guardian-history-tool to GuardianServer once, beside every tool Guardian declares', function (): void {
        $declared = array_map(fn (string $tool): string => app($tool)->name(), GuardianServer::TOOLS);
        $catalog = toolCatalog();

        expect($declared)->not->toContain('list-guardian-history-tool')
            ->and(array_count_values($catalog)['list-guardian-history-tool'] ?? 0)->toBe(1)
            ->and(array_diff($declared, $catalog))->toBe([]);
    });

    it('answers with Guardian\'s entries', function (): void {
        signedIn();

        $this->postJson(route('guardian.roles.store'), ['name' => 'Editor'])->assertCreated();

        $entries = $this->getJson(route('guardian.history.index'))
            ->assertOk()
            ->assertJsonStructure(['data', 'next_cursor'])
            ->json('data');

        expect(array_column($entries, 'source'))->each->toBe('guardian')
            ->and(array_column($entries, 'action'))->toContain('role.created');

        mcpTool(guardianHistoryTool())->assertOk()->assertSee('role.created');
    });

    it('answers 404 and hides the tool while guardian.audit.enabled is off', function (): void {
        config(['guardian.audit.enabled' => false]);
        signedIn();

        $this->getJson(route('guardian.history.index'))->assertNotFound();

        expect(toolCatalog())->not->toContain('list-guardian-history-tool');
    });
});

// Criterion 16, D-003: Guardian's own rule decides who reads its history.
describe('who may read Guardian\'s history', function (): void {
    beforeEach(function (): void {
        config(['guardian.authorization.enabled' => true]);
        Gate::policy(User::class, GuardianHistorySubjectPolicy::class);
    });

    it('is decided by the rule Guardian registers with Keen', function (): void {
        expect(app(Keen::class)->decidesHistory('guardian'))->toBeTrue();
    });

    it('refuses a guest with 401', function (): void {
        $this->getJson(route('guardian.history.index'))->assertUnauthorized();

        mcpTool(guardianHistoryTool())->assertHasErrors(['Unauthorized.']);
    });

    it('needs guardian.security.view for the whole history: 403 without, 200 with', function (): void {
        $this->actingAs(user());

        $this->getJson(route('guardian.history.index'))->assertForbidden();
        mcpTool(guardianHistoryTool())->assertHasErrors(['Unauthorized.']);

        $this->actingAs(withSecurityView(user()));

        $this->getJson(route('guardian.history.index'))->assertOk();
        mcpTool(guardianHistoryTool())->assertOk();
    });

    it('follows a record\'s view policy for its history, whatever guardian.security.view says', function (): void {
        $subject = user(['name' => 'Subject']);
        $query = ['subject_type' => $subject->getMorphClass(), 'subject_id' => (string) $subject->getKey()];

        $this->actingAs(user(['name' => 'Reader']));

        $this->getJson(route('guardian.history.index', $query))->assertOk();
        mcpTool(guardianHistoryTool(), $query)->assertOk();

        $this->actingAs(withSecurityView(user(['name' => 'Auditor'])));

        $this->getJson(route('guardian.history.index', $query))->assertForbidden();
        mcpTool(guardianHistoryTool(), $query)->assertHasErrors(['Unauthorized.']);
    });

    it('follows viewAny on the class for a record that is gone', function (): void {
        $query = ['subject_type' => (new User)->getMorphClass(), 'subject_id' => '999999'];

        $this->actingAs(user(['name' => 'Lister']));

        $this->getJson(route('guardian.history.index', $query))->assertOk();
        mcpTool(guardianHistoryTool(), $query)->assertOk();

        // `view` on a record lets nobody read about one that is gone.
        $this->actingAs(withSecurityView(user(['name' => 'Reader'])));

        $this->getJson(route('guardian.history.index', $query))->assertForbidden();
        mcpTool(guardianHistoryTool(), $query)->assertHasErrors(['Unauthorized.']);
    });
});
