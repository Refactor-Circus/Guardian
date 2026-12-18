<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

/**
 * An approval is being shown with its trail.
 */
final class ApprovalShowingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public ApprovalModel $approval,
    ) {}
}
