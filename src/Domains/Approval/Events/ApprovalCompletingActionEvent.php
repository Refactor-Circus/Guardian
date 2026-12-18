<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Approval\Data\CompleteWithoutApprovalData;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

/**
 * A protected action is running without the holder's approval (staff bypass
 * or the holder's opt-out).
 */
final class ApprovalCompletingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public CompleteWithoutApprovalData $data,
    ) {}
}
