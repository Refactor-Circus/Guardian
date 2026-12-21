<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use RefactorCircus\Guardian\Domains\ResourceServer\Http\Controllers\ProtectedResourceMetadataController;

// RFC 9728 §3.1: the root document, and each resource's at its own path.
Route::get('.well-known/oauth-protected-resource', ProtectedResourceMetadataController::class)
    ->name('protected-resource');
Route::get('.well-known/oauth-protected-resource/{path}', ProtectedResourceMetadataController::class)
    ->where('path', '.*')
    ->name('protected-resource.path');
