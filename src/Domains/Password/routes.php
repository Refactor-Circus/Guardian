<?php

declare(strict_types=1);

use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Support\Facades\Route;
use RefactorCircus\Guardian\Domains\Password\Http\Controllers\PasswordController;

// The password rules and a check against them, for anyone (a sign-up form):
// both skip the API group's authentication middleware, whichever guard it
// names (`auth:api` as shipped). Laravel matches an exclusion against the
// resolved middleware string (`Authenticate:api`), not its class, so the
// configured `auth` entries are excluded as written, with the class for an
// app that names it directly.
$middleware = config('guardian.routes.middleware');
$authentication = array_values(array_filter(
    is_array($middleware) ? $middleware : [],
    fn (mixed $entry): bool => is_string($entry) && ($entry === 'auth' || str_starts_with($entry, 'auth:')),
));
$guest = [...$authentication, Authenticate::class];

Route::get('password-policy', [PasswordController::class, 'policy'])->name('password-policy.show')->withoutMiddleware($guest);
Route::post('passwords/check', [PasswordController::class, 'check'])->name('passwords.check')->withoutMiddleware($guest);
