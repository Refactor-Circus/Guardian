<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Approval\Data\ListApprovalsData;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;

/**
 * Approvals were listed.
 */
final class ApprovalsListedActionEvent implements ActionFinishedEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public ListApprovalsData $filters,
    ) {}
}
