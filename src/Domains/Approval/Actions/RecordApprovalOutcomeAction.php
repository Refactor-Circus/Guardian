<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Actions;

use Illuminate\Support\Facades\DB;
use RefactorCircus\Guardian\Domains\Approval\Data\RecordApprovalOutcomeData;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalEventType;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalOutcomeRecordedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalOutcomeRecordingActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalOutcomeRecordingFailedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalTrail;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Record what became of the work an approval let run, after it ran and
 * outside its transaction: `end_reason` `completed` or `work_failed`, and
 * the matching trail entry (with only the class of what the work threw).
 * The approval stays used either way, so a failed run is never replayed.
 * Called by the gate.
 */
final class RecordApprovalOutcomeAction extends Action
{
    public function __construct(private readonly ApprovalTrail $trail) {}

    protected function handle(ApprovalModel $approval, RecordApprovalOutcomeData $data): ApprovalModel
    {
        ApprovalOutcomeRecordingActionEvent::dispatch($approval, $data);

        try {
            DB::transaction(function () use ($approval, $data): void {
                $approval->forceFill(['end_reason' => $data->outcome])->save();

                $this->trail->record(
                    $approval,
                    $data->completed() ? ApprovalEventType::Completed : ApprovalEventType::WorkFailed,
                    context: $data->error === null ? [] : ['error' => $data->error],
                );
            });
        } catch (Throwable $exception) {
            ApprovalOutcomeRecordingFailedActionEvent::dispatch($exception, $approval, $data);

            throw $exception;
        }

        ApprovalOutcomeRecordedActionEvent::dispatch($approval);

        return $approval;
    }
}
