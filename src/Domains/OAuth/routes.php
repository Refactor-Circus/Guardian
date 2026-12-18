<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use RefactorCircus\Guardian\Domains\OAuth\Http\Controllers\OAuthClientController;
use RefactorCircus\Guardian\Domains\OAuth\Http\Controllers\OAuthGrantController;

// The signed-in user's connected apps.
Route::get('oauth/grants', [OAuthGrantController::class, 'index'])->name('oauth.grants.index');
Route::delete('oauth/grants/{grant}', [OAuthGrantController::class, 'destroy'])->name('oauth.grants.destroy');

// Another user's connected apps, for staff.
Route::get('users/{user}/oauth-grants', [OAuthGrantController::class, 'indexForUser'])->name('users.oauth-grants.index');
Route::delete('users/{user}/oauth-grants', [OAuthGrantController::class, 'destroyForUser'])->name('users.oauth-grants.destroy');

// OAuth clients, for staff.
Route::get('oauth/clients', [OAuthClientController::class, 'index'])->name('oauth.clients.index');
Route::post('oauth/clients', [OAuthClientController::class, 'store'])->name('oauth.clients.store');
Route::patch('oauth/clients/{client}', [OAuthClientController::class, 'update'])->name('oauth.clients.update');
Route::post('oauth/clients/{client}/adopt', [OAuthClientController::class, 'adopt'])->name('oauth.clients.adopt');
Route::delete('oauth/clients/{client}', [OAuthClientController::class, 'destroy'])->name('oauth.clients.destroy');
