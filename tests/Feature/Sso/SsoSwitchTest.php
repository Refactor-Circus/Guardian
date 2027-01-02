<?php

declare(strict_types=1);

use Illuminate\Routing\RouteCollection;
use RefactorCircus\Guardian\Domains\Sso\SsoServiceProvider;

it('serves no sign-in route while guardian.sso.enabled is false', function (bool $enabled): void {
    config()->set('guardian.sso.enabled', $enabled);
    app('router')->setRoutes(new RouteCollection);

    (new SsoServiceProvider(app()))->boot();
    app('router')->getRoutes()->refreshNameLookups();

    expect(app('router')->has('guardian.sso.discover'))->toBe($enabled);
})->with([true, false]);
