<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use RefactorCircus\Guardian\Domains\Approval\Data\CancelApprovalData;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalEventType;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalStatus;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalCancelledActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalCancellingActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalCancellingFailedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\ApprovalFailedException;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalCodes;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalGuards;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalTrail;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * End a waiting or approved approval without using it (criterion 5): by
 * its holder or whoever asked for it, or by the gate when the action
 * changed after the approval was asked for (`parameters_changed`).
 */
final class CancelApprovalAction extends Action
{
    public function __construct(
        private readonly ApprovalCodes $codes,
        private readonly ApprovalGuards $guards,
        private readonly ApprovalTrail $trail,
    ) {}

    /**
     * @throws ApprovalFailedException
     */
    protected function handle(ApprovalModel $approval, CancelApprovalData $data = new CancelApprovalData, ?Authenticatable $actor = null): ApprovalModel
    {
        ApprovalCancellingActionEvent::dispatch($approval);

        try {
            $this->guards->ensureLive($approval);

            DB::transaction(function () use ($approval, $data, $actor): void {
                $approval->forceFill(['status' => ApprovalStatus::Cancelled, 'ended_at' => now(), 'end_reason' => $data->reason])->save();
                $this->codes->forget($approval);
                $this->trail->record($approval, ApprovalEventType::Cancelled, $actor, ['reason' => $data->reason]);
            });
        } catch (Throwable $exception) {
            ApprovalCancellingFailedActionEvent::dispatch($exception, $approval);

            throw $exception;
        }

        ApprovalCancelledActionEvent::dispatch($approval);

        return $approval;
    }
}
