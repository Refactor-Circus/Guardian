<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalEventType;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalStatus;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalDeniedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalDenyingActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalDenyingFailedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\ApprovalFailedException;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalCodes;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalGuards;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalTrail;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * The holder refuses an approval (criterion 4) that is waiting or approved
 * but not yet used: it ends as denied and the action never runs with it.
 */
final class DenyApprovalAction extends Action
{
    public function __construct(
        private readonly ApprovalCodes $codes,
        private readonly ApprovalGuards $guards,
        private readonly ApprovalTrail $trail,
    ) {}

    /**
     * @throws ApprovalFailedException
     */
    protected function handle(Authenticatable $holder, ApprovalModel $approval): ApprovalModel
    {
        ApprovalDenyingActionEvent::dispatch($approval);

        try {
            $this->guards->ensureLive($approval);

            DB::transaction(function () use ($approval, $holder): void {
                $approval->forceFill(['status' => ApprovalStatus::Denied, 'ended_at' => now(), 'end_reason' => 'denied'])->save();
                $this->codes->forget($approval);
                $this->trail->record($approval, ApprovalEventType::Denied, $holder, ['reason' => 'denied']);
            });
        } catch (Throwable $exception) {
            ApprovalDenyingFailedActionEvent::dispatch($exception, $approval);

            throw $exception;
        }

        ApprovalDeniedActionEvent::dispatch($approval);

        return $approval;
    }
}
