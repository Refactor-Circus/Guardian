<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use RefactorCircus\Guardian\Domains\Approval\Http\Controllers\ApprovalController;
use RefactorCircus\Guardian\Domains\Approval\Http\Controllers\ApprovalOptOutController;
use RefactorCircus\Guardian\Domains\Approval\Http\Controllers\ApprovalPolicyController;
use RefactorCircus\Guardian\Domains\Approval\Http\Controllers\VerifiedDestinationController;

// Approvals: staff read every holder's; a holder answers their own.
Route::get('approvals', [ApprovalController::class, 'index'])->name('approvals.index');
Route::get('approvals/{approval}', [ApprovalController::class, 'show'])->name('approvals.show');
Route::post('approvals/{approval}/approve', [ApprovalController::class, 'approve'])->name('approvals.approve');
Route::post('approvals/{approval}/deny', [ApprovalController::class, 'deny'])->name('approvals.deny');
Route::post('approvals/{approval}/challenge', [ApprovalController::class, 'challenge'])->name('approvals.challenge');
Route::post('approvals/{approval}/cancel', [ApprovalController::class, 'cancel'])->name('approvals.cancel');
Route::get('me/approvals', [ApprovalController::class, 'mine'])->name('me.approvals.index');

// Who must approve what, and how strongly.
Route::get('approval-policies', [ApprovalPolicyController::class, 'index'])->name('approval-policies.index');
Route::post('approval-policies', [ApprovalPolicyController::class, 'store'])->name('approval-policies.store');
Route::delete('approval-policies/{policy}', [ApprovalPolicyController::class, 'destroy'])->name('approval-policies.destroy');

// A holder's own opt-outs and destinations for codes.
Route::get('me/approval-opt-outs', [ApprovalOptOutController::class, 'index'])->name('me.approval-opt-outs.index');
Route::post('me/approval-opt-outs', [ApprovalOptOutController::class, 'store'])->name('me.approval-opt-outs.store');
Route::delete('me/approval-opt-outs/{action}', [ApprovalOptOutController::class, 'destroy'])->name('me.approval-opt-outs.destroy');
Route::get('me/destinations', [VerifiedDestinationController::class, 'index'])->name('me.destinations.index');
Route::post('me/destinations', [VerifiedDestinationController::class, 'store'])->name('me.destinations.store');
Route::post('me/destinations/{destination}/verify', [VerifiedDestinationController::class, 'verify'])->name('me.destinations.verify');
Route::delete('me/destinations/{destination}', [VerifiedDestinationController::class, 'destroy'])->name('me.destinations.destroy');
