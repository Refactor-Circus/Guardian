<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use RefactorCircus\Guardian\Domains\OAuth\Http\Controllers\OAuthProtocolController;

// RFC 8414 §3: the issuer's metadata, with its path (if any) inserted.
Route::get('.well-known/oauth-authorization-server/{path?}', [OAuthProtocolController::class, 'metadata'])
    ->where('path', '.*')
    ->name('authorization-server');
