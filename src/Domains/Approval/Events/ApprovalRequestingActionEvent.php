<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Approval\Data\RequestApprovalData;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

/**
 * An approval is being asked for.
 */
final class ApprovalRequestingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public RequestApprovalData $data,
    ) {}
}
