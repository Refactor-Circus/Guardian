<?php

declare(strict_types=1);

require_once __DIR__.'/../TwoFactor/helpers.php';

use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Laravel\Passport\ClientRepository;
use RefactorCircus\Guardian\Domains\TwoFactor\Services\TwoFactorSession;
use RefactorCircus\Guardian\Tests\Fixtures\Users\PassportUser;
use Workbench\App\Models\User;

// The JSON API runs in two groups: the browser-only routes that read or
// write the session behind `guardian.routes.session_middleware` (`web`, the
// session guard), every other behind `guardian.routes.middleware`
// (`api`, Passport's `auth:api`). Same prefix, names and URLs in both.

/**
 * The routes that read or write the session.
 */
const SESSION_ROUTES = [
    'guardian.two-factor.show',
    'guardian.two-factor.totp.store',
    'guardian.two-factor.totp.confirm',
    'guardian.two-factor.one-time-codes.store',
    'guardian.two-factor.one-time-codes.confirm',
    'guardian.two-factor.passkeys.options',
    'guardian.two-factor.passkeys.index',
    'guardian.two-factor.passkeys.store',
    'guardian.two-factor.passkeys.destroy',
    'guardian.two-factor.recovery-codes.store',
    'guardian.two-factor.methods.destroy',
    'guardian.two-factor.challenge',
    'guardian.two-factor.challenge.send',
    'guardian.two-factor.challenge.passkey-options',
    'guardian.sessions.index',
    'guardian.sessions.others.destroy',
];

/**
 * Every JSON API route: named `guardian.*` under the routes prefix (not the
 * SSO sign-in routes or the SCIM server, configured on their own).
 *
 * @return array<string, RoutingRoute>
 */
function guardianApiRoutes(): array
{
    $prefix = trim((string) config('guardian.routes.prefix'), '/').'/';
    $routes = [];

    foreach (Route::getRoutes() as $route) {
        $name = (string) $route->getName();

        if (str_starts_with($name, 'guardian.') && str_starts_with($route->uri(), $prefix)) {
            $routes[$name] = $route;
        }
    }

    return $routes;
}

/**
 * A Passport access token for the user, as a script or MCP client sends.
 */
function accessToken(User $user): string
{
    return PassportUser::query()->findOrFail($user->getKey())->createToken('script')->accessToken;
}

it('puts the session routes behind session_middleware and every other API route behind middleware', function (): void {
    $routes = guardianApiRoutes();
    $session = config('guardian.routes.session_middleware');
    $api = config('guardian.routes.middleware');

    expect(array_keys($routes))->toContain(...SESSION_ROUTES)
        ->and(count($routes))->toBeGreaterThan(count(SESSION_ROUTES));

    foreach ($routes as $name => $route) {
        $expected = in_array($name, SESSION_ROUTES, true) ? $session : $api;

        expect(array_slice($route->middleware(), 0, count($expected)))->toBe($expected, "{$name} runs behind the wrong group")
            ->and($route->middleware())->not->toContain(...($expected === $session ? ['api', 'auth:api'] : ['web', 'auth']));
    }
});

it('keeps the session routes\' URLs under the routes prefix', function (): void {
    expect(route('guardian.two-factor.challenge', absolute: false))->toBe('/guardian/two-factor/challenge')
        ->and(route('guardian.sessions.others.destroy', absolute: false))->toBe('/guardian/sessions/others')
        ->and(route('guardian.sessions.index', absolute: false))->toBe('/guardian/sessions');
});

it('routes sessions/others to signing out the others, not to one session', function (): void {
    expect(Route::getRoutes()->match(request()->create('/guardian/sessions/others', 'DELETE'))->getName())->toBe('guardian.sessions.others.destroy');
});

it('lets a browser signed in to the session pass the two-factor challenge through session_middleware', function (): void {
    $this->travelTo(now()->startOfMinute()->addSeconds(10));
    $ada = user();
    [$phone, $secret] = enrolTotp($ada);

    Route::middleware('web')->post('test-session-login', function () use ($ada): string {
        Auth::guard('web')->login($ada);

        return 'signed in';
    });

    // Signed in to the session only: no Passport cookie, no token.
    $this->post('test-session-login')->assertOk();
    expect(Auth::guard('api')->user())->toBeNull();

    $this->getJson(route('guardian.two-factor.show'))->assertOk();
    $this->deleteJson(route('guardian.two-factor.methods.destroy', $phone->id), ['code' => totpCode($secret)])
        ->assertForbidden()
        ->assertJsonPath('code', 'two_factor_challenge_required');

    $this->postJson(route('guardian.two-factor.challenge'), ['method' => 'totp', 'code' => totpCode($secret, 1)])->assertNoContent();

    expect(app('session.store')->get(TwoFactorSession::CONFIRMED))->toBe((string) $ada->getKey());
    $this->getJson(route('guardian.sessions.index'))->assertOk();
});

it('answers a guest on a session route with a 401', function (): void {
    $this->postJson(route('guardian.two-factor.challenge'), ['method' => 'totp', 'code' => '123456'])->assertUnauthorized();
});

describe('with a Passport access token', function (): void {
    beforeEach(function (): void {
        $this->artisan('migrate', ['--path' => dirname(__DIR__, 3).'/vendor/laravel/passport/database/migrations', '--realpath' => true])->assertSuccessful();
        app(ClientRepository::class)->createPersonalAccessGrantClient('Guardian tests', 'users');
        // The host's user model has Passport's `HasApiTokens`.
        config()->set('auth.providers.users.model', PassportUser::class);
    });

    it('works on the routes behind middleware', function (): void {
        $ada = user();

        $this->withToken(accessToken($ada))->getJson(route('guardian.roles.index'))->assertOk();
        $this->withToken(accessToken($ada))->getJson(route('guardian.devices.index'))->assertOk();
    });

    it('gets a clean 401, never a 500, on the session routes', function (): void {
        $ada = user();
        enrolTotp($ada);

        $this->withToken(accessToken($ada))->postJson(route('guardian.two-factor.challenge'), ['method' => 'totp', 'code' => '123456'])->assertUnauthorized();
        $this->withToken(accessToken($ada))->getJson(route('guardian.sessions.index'))->assertUnauthorized();
    });
});
