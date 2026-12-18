<?php

declare(strict_types=1);

require_once __DIR__.'/fixtures.php';

use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;

// The SSO and SCIM cases of Roster's tests/Authorization/HttpAuthorizationTest.php at
// the pinned SHA, with Guardian's route names.

beforeEach(fn () => authorizationOn());

// A route is Guardian's when its controller is (D-004): Keen's
// `guardian.history.index`, in Guardian's group, is covered by KeenTest.
// The OAuth protocol endpoints (`guardian.protocol.*`) answer OAuth
// clients, not users, and are covered in tests/Modes/OAuth.
it('covers every guardian API route', function (): void {
    $names = collect(Route::getRoutes()->getRoutesByName())
        ->filter(fn (RoutingRoute $route): bool => str_starts_with((string) $route->getControllerClass(), 'RefactorCircus\\Guardian\\'))
        ->keys()
        ->filter(fn (string $name): bool => str_starts_with($name, 'guardian.') && ! str_starts_with($name, 'guardian.sso.') && ! str_starts_with($name, 'guardian.scim.') && ! str_starts_with($name, 'guardian.protocol.'))
        ->map(fn (string $name): string => substr($name, 9))
        ->sort()
        ->values()
        ->all();

    $covered = collect(apiRoutes())->map(fn (array $route): string => substr($route[1], 9))->sort()->values()->all();

    expect($covered)->toBe($names);
});

it('rejects guests with 401', function (string $method, string $name, Closure $parameters, array $body): void {
    $world = authorizationWorld();

    $this->json($method, route($name, $parameters($world)), $body)->assertUnauthorized();
})->with(signedInRoutes());

it('lets guests use the public routes', function (string $method, string $name, Closure $parameters, array $body): void {
    $world = authorizationWorld();

    expect($this->json($method, route($name, $parameters($world)), $body)->status())->not->toBeIn([401, 403]);
})->with(array_intersect_key(apiRoutes(), array_flip(PUBLIC_ROUTES)));

it('rejects users without the permission with 403', function (string $method, string $name, Closure $parameters, array $body): void {
    $world = authorizationWorld();

    $this->actingAs(user())->json($method, route($name, $parameters($world)), $body)->assertForbidden();
})->with(permissionRoutes());

it('lets any signed-in user use the self-service routes', function (string $method, string $name, Closure $parameters, array $body): void {
    $world = authorizationWorld();

    // Past authorization: the answer is the route's own (200, 201, 404 for
    // another user's record, 422 for a missing code).
    $status = $this->actingAs(user())->json($method, route($name, $parameters($world)), $body)->status();

    expect($status)->not->toBeIn([401, 403]);
})->with(array_intersect_key(apiRoutes(), array_flip(SELF_SERVICE_ROUTES)));

it('lets a super-admin through', function (string $method, string $name, Closure $parameters, array $body): void {
    $world = authorizationWorld();
    $admin = user();
    grant($admin, 'super-admin');

    $status = $this->actingAs($admin)->json($method, route($name, $parameters($world)), $body)->status();

    expect($status)->not->toBeIn([401, 403]);
})->with(apiRoutes());

describe('with guardian.authorization.enabled off', function (): void {
    beforeEach(fn () => config(['guardian.authorization.enabled' => false]));

    it('lets any signed-in user past the permission checks', function (string $method, string $name, Closure $parameters, array $body): void {
        $world = authorizationWorld();

        $status = $this->actingAs(user())->json($method, route($name, $parameters($world)), $body)->status();

        expect($status)->not->toBeIn([401, 403]);
    })->with(permissionRoutes());

    it('still rejects guests with 401: the route middleware authenticates', function (string $method, string $name, Closure $parameters, array $body): void {
        $world = authorizationWorld();

        $this->json($method, route($name, $parameters($world)), $body)->assertUnauthorized();
    })->with(signedInRoutes());
});

it('reads a plain authorization bool from a config published before v2.1', function (): void {
    $world = authorizationWorld();

    config(['guardian.authorization' => false]);
    $this->actingAs(user())->getJson(route('guardian.roles.index'))->assertOk();

    config(['guardian.authorization' => true]);
    $this->actingAs(user())->getJson(route('guardian.roles.index'))->assertForbidden();
});

it('checks permissions when the authorization switch is left out', function (): void {
    authorizationWorld();

    config(['guardian.authorization' => []]);

    $this->actingAs(user())->getJson(route('guardian.roles.index'))->assertForbidden();
});
