<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\TwoFactor\Actions;

use Illuminate\Support\Facades\DB;
use RefactorCircus\Guardian\Domains\TwoFactor\Events\TwoFactorPolicyDeletedActionEvent;
use RefactorCircus\Guardian\Domains\TwoFactor\Events\TwoFactorPolicyDeletingActionEvent;
use RefactorCircus\Guardian\Domains\TwoFactor\Events\TwoFactorPolicyDeletingFailedActionEvent;
use RefactorCircus\Guardian\Domains\TwoFactor\Models\TwoFactorPolicyModel;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class DeleteTwoFactorPolicyAction extends Action
{
    protected function handle(TwoFactorPolicyModel $policy): void
    {
        TwoFactorPolicyDeletingActionEvent::dispatch($policy);

        try {
            DB::transaction(fn (): ?bool => $policy->delete());
        } catch (Throwable $exception) {
            TwoFactorPolicyDeletingFailedActionEvent::dispatch($exception, $policy);

            throw $exception;
        }

        TwoFactorPolicyDeletedActionEvent::dispatch($policy);
    }
}
