<?php

declare(strict_types=1);

use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Support\Facades\Route;
use RefactorCircus\Guardian\Domains\Password\Http\Controllers\PasswordController;
use RefactorCircus\Guardian\Domains\Role\Http\Middleware\EnsureGlobalRole;
use RefactorCircus\Keystone\Packages\PackageRegistry;

// The password rules and a check against them, for anyone (a sign-up form):
// both skip the API group's authentication middleware, whichever guard it
// names (`auth:api` as shipped). The group runs what Guardian's Package
// answers (Keystone 3 puts `api`, `auth:api` on it when
// `guardian.routes.middleware` is not a list of strings), so the exclusions
// are read from the same place. Laravel matches an exclusion against the
// resolved middleware string (`Authenticate:api`), not its class, so the
// `auth` entries are excluded as written, with the class for an app that
// names it directly. A global role the host asks of the API goes the same way:
// it cannot be held by a guest.
$authentication = array_values(array_filter(
    app(PackageRegistry::class)->get('guardian')->routeMiddleware(),
    fn (string $entry): bool => $entry === 'auth' || str_starts_with($entry, 'auth:') || EnsureGlobalRole::is($entry),
));
$guest = [...$authentication, Authenticate::class];

Route::get('password-policy', [PasswordController::class, 'policy'])->name('password-policy.show')->withoutMiddleware($guest);
Route::post('passwords/check', [PasswordController::class, 'check'])->name('passwords.check')->withoutMiddleware($guest);
