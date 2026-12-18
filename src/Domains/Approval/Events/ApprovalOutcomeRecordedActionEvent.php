<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;

/**
 * The outcome of the work an approval let run (`end_reason` `completed` or
 * `work_failed`) was recorded on the approval and its trail.
 */
final class ApprovalOutcomeRecordedActionEvent implements ActionFinishedEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public ApprovalModel $approval,
    ) {}
}
