<?php

declare(strict_types=1);

// The signed-in user's own two-factor and the sign-in challenge: they read
// and write the session (the challenge marker), so they run behind
// `guardian.routes.session_middleware`.

use Illuminate\Support\Facades\Route;
use RefactorCircus\Guardian\Domains\TwoFactor\Http\Controllers\ChallengeController;
use RefactorCircus\Guardian\Domains\TwoFactor\Http\Controllers\PasskeyController;
use RefactorCircus\Guardian\Domains\TwoFactor\Http\Controllers\TwoFactorController;

// The signed-in user's own two-factor.
Route::get('two-factor', [TwoFactorController::class, 'show'])->name('two-factor.show');
Route::post('two-factor/totp', [TwoFactorController::class, 'storeTotp'])->name('two-factor.totp.store');
Route::post('two-factor/totp/confirm', [TwoFactorController::class, 'confirmTotp'])->name('two-factor.totp.confirm');
Route::post('two-factor/one-time-codes', [TwoFactorController::class, 'storeOneTimeCode'])->name('two-factor.one-time-codes.store');
Route::post('two-factor/one-time-codes/confirm', [TwoFactorController::class, 'confirmOneTimeCode'])->name('two-factor.one-time-codes.confirm');
Route::post('two-factor/passkeys/options', [PasskeyController::class, 'options'])->name('two-factor.passkeys.options');
Route::get('two-factor/passkeys', [PasskeyController::class, 'index'])->name('two-factor.passkeys.index');
Route::post('two-factor/passkeys', [PasskeyController::class, 'store'])->name('two-factor.passkeys.store');
Route::delete('two-factor/passkeys/{passkey}', [PasskeyController::class, 'destroy'])->name('two-factor.passkeys.destroy');
Route::post('two-factor/recovery-codes', [TwoFactorController::class, 'storeRecoveryCodes'])->name('two-factor.recovery-codes.store');
Route::delete('two-factor/methods/{method}', [TwoFactorController::class, 'destroyMethod'])->name('two-factor.methods.destroy');

// The challenge after signing in.
Route::post('two-factor/challenge', [ChallengeController::class, 'pass'])->name('two-factor.challenge');
Route::post('two-factor/challenge/send', [ChallengeController::class, 'send'])->name('two-factor.challenge.send');
Route::post('two-factor/challenge/passkey-options', [ChallengeController::class, 'passkeyOptions'])->name('two-factor.challenge.passkey-options');
