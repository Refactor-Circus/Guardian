<?php

declare(strict_types=1);

// The routes that need no session, behind `guardian.routes.middleware`; the
// signed-in user's own two-factor and the challenge are in session.php.

use Illuminate\Support\Facades\Route;
use RefactorCircus\Guardian\Domains\TwoFactor\Http\Controllers\TwoFactorController;
use RefactorCircus\Guardian\Domains\TwoFactor\Http\Controllers\TwoFactorPolicyController;

// Enforcement policies.
Route::get('two-factor-policies', [TwoFactorPolicyController::class, 'index'])->name('two-factor-policies.index');
Route::post('two-factor-policies', [TwoFactorPolicyController::class, 'store'])->name('two-factor-policies.store');
Route::patch('two-factor-policies/{policy}', [TwoFactorPolicyController::class, 'update'])->name('two-factor-policies.update');
Route::delete('two-factor-policies/{policy}', [TwoFactorPolicyController::class, 'destroy'])->name('two-factor-policies.destroy');

// An admin's reset of another user's two-factor.
Route::delete('users/{user}/two-factor', [TwoFactorController::class, 'reset'])->name('users.two-factor.destroy');
