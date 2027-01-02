<?php

declare(strict_types=1);

use Illuminate\Routing\Route;
use Laravel\Pennant\Feature;
use RefactorCircus\Keystone\Features\Features;

it('defines a flag for each of its features', function (): void {
    expect(Feature::defined())->toContain('guardian.api', 'guardian.mcp', 'guardian.history.api', 'guardian.history.mcp', 'guardian.cortex', 'guardian.sso', 'guardian.scim', 'guardian.oauth-registration', 'guardian.oauth-client-documents');
});

it('registers the SCIM server and answers 404 before anything else runs while its flag is off', function (): void {
    $route = app('router')->getRoutes()->getByName('guardian.scim.users.index');
    $check = app(Features::class)->middleware('guardian.scim')[0];

    expect($route?->gatherMiddleware()[0])->toBe($check);

    Feature::for(null)->deactivate('guardian.scim');

    $this->getJson(route('guardian.scim.users.index', 'acme'))->assertNotFound();

    Feature::for(null)->activate('guardian.scim');

    $this->getJson(route('guardian.scim.users.index', 'acme'))->assertUnauthorized();
});

it('closes single sign-on while its flag is off', function (): void {
    $this->get(route('guardian.sso.discover'))->assertRedirect();

    Feature::for(null)->deactivate('guardian.sso');

    $this->get(route('guardian.sso.discover'))->assertNotFound();
});

it('keeps the browser routes behind the API flag', function (): void {
    $check = app(Features::class)->middleware('guardian.api')[0];
    $routes = array_filter(
        app('router')->getRoutes()->getRoutes(),
        fn (Route $route): bool => str_starts_with((string) $route->getName(), 'guardian.') && ! str_starts_with((string) $route->getName(), 'guardian.sso.') && in_array('web', $route->gatherMiddleware(), true),
    );

    expect($routes)->not->toBeEmpty();

    foreach ($routes as $route) {
        expect($route->gatherMiddleware())->toContain($check);
    }
});
