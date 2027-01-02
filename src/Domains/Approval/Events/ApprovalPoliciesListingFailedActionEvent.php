<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Approval\Data\ListApprovalPoliciesData;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `ListApprovalPoliciesAction` threw after it announced
 * `ApprovalPoliciesListingActionEvent`. Carries what that event does, plus
 * the exception, which still reaches the caller.
 */
final class ApprovalPoliciesListingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public ListApprovalPoliciesData $filters,
    ) {}
}
