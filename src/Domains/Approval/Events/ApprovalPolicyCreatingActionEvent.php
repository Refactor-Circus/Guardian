<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Approval\Data\CreateApprovalPolicyData;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

/**
 * An approval policy is being created.
 */
final class ApprovalPolicyCreatingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public CreateApprovalPolicyData $data,
    ) {}
}
