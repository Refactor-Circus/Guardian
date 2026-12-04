<?php

declare(strict_types=1);

use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Support\Facades\Route;
use RefactorCircus\Guardian\Domains\Password\Http\Controllers\PasswordController;

// The password rules and a check against them, for anyone (a sign-up form):
// both skip the API group's authentication middleware, whichever guard it
// names (`auth:api` as shipped).
Route::get('password-policy', [PasswordController::class, 'policy'])->name('password-policy.show')->withoutMiddleware(Authenticate::class);
Route::post('passwords/check', [PasswordController::class, 'check'])->name('passwords.check')->withoutMiddleware(Authenticate::class);
