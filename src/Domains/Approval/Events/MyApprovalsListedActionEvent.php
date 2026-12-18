<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Approval\Data\ListMyApprovalsData;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;

/**
 * A holder's approvals were listed.
 */
final class MyApprovalsListedActionEvent implements ActionFinishedEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public ListMyApprovalsData $filters,
    ) {}
}
