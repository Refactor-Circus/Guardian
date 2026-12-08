<?php

declare(strict_types=1);

// The signed-in user's sessions, told apart from the one the call is made
// from, and signing out the others: they read the session, so they run
// behind `guardian.routes.session_middleware`.

use Illuminate\Support\Facades\Route;
use RefactorCircus\Guardian\Domains\Session\Http\Controllers\SessionController;

Route::get('sessions', [SessionController::class, 'index'])->name('sessions.index');
Route::delete('sessions/others', [SessionController::class, 'destroyOthers'])->name('sessions.others.destroy');
