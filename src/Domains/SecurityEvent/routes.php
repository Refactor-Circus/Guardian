<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use RefactorCircus\Guardian\Domains\SecurityEvent\Http\Controllers\SecurityEventController;
use RefactorCircus\Keen\Facades\Keen;

Route::get('security-events', [SecurityEventController::class, 'index'])->name('security-events.index');
Route::get('security-events/{event}', [SecurityEventController::class, 'show'])->name('security-events.show');
Route::get('me/security-events', [SecurityEventController::class, 'mine'])->name('me.security-events.index');

// Guardian's history, served by Keen 4 in Guardian's own group (prefix,
// `routes.middleware`, `guardian.` names): `GET {prefix}/history`
// (`guardian.history.index`) while `guardian.keen.history.routes` is true.
Keen::historyRoutes('guardian');
