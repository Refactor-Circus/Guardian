<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Approval\Data\CreateApprovalPolicyData;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `CreateApprovalPolicyAction` threw after it announced
 * `ApprovalPolicyCreatingActionEvent`. Carries what that event does, plus
 * the exception, which still reaches the caller.
 */
final class ApprovalPolicyCreatingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public CreateApprovalPolicyData $data,
    ) {}
}
