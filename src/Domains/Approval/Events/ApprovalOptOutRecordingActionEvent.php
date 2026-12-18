<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Approval\Data\RecordApprovalOptOutData;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

/**
 * A holder is opting out of approvals for an action.
 */
final class ApprovalOptOutRecordingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public RecordApprovalOptOutData $data,
    ) {}
}
