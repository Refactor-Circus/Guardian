<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Approval\Data\RevokeApprovalOptOutData;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

/**
 * A holder's opt-out is being revoked.
 */
final class ApprovalOptOutRevokingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public RevokeApprovalOptOutData $data,
    ) {}
}
