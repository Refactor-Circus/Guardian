<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Approval\Data\RecordApprovalOutcomeData;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `RecordApprovalOutcomeAction` threw after it announced
 * `ApprovalOutcomeRecordingActionEvent`. Carries what that event does, plus
 * the exception, which still reaches the caller.
 */
final class ApprovalOutcomeRecordingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public ApprovalModel $approval,
        public RecordApprovalOutcomeData $data,
    ) {}
}
