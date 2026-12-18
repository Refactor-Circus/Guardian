<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use RefactorCircus\Guardian\Domains\OAuth\Http\Controllers\OAuthProtocolController;

Route::get('jwks', [OAuthProtocolController::class, 'jwks'])->name('jwks');
Route::post('revoke', [OAuthProtocolController::class, 'revoke'])->name('revoke');
Route::post('introspect', [OAuthProtocolController::class, 'introspect'])->name('introspect');

// 404 while `guardian.oauth.registration.enabled` is off.
Route::post('register', [OAuthProtocolController::class, 'register'])
    ->middleware('throttle:guardian-oauth-registration')
    ->name('register');
