<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Approval\Data\ListApprovalPoliciesData;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;

/**
 * Approval policies were listed.
 */
final class ApprovalPoliciesListedActionEvent implements ActionFinishedEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public ListApprovalPoliciesData $filters,
    ) {}
}
