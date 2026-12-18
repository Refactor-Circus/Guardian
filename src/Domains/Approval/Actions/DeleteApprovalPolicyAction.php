<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Actions;

use Illuminate\Support\Facades\DB;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalPolicyDeletedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalPolicyDeletingActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalPolicyModel;
use RefactorCircus\Keystone\Actions\Action;

final class DeleteApprovalPolicyAction extends Action
{
    /**
     * Remove an approval policy (criterion 8).
     */
    protected function handle(ApprovalPolicyModel $policy): void
    {
        ApprovalPolicyDeletingActionEvent::dispatch($policy);

        DB::transaction(fn (): ?bool => $policy->delete());

        ApprovalPolicyDeletedActionEvent::dispatch($policy);
    }
}
