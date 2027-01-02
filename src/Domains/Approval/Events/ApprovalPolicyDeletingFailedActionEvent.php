<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalPolicyModel;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `DeleteApprovalPolicyAction` threw after it announced
 * `ApprovalPolicyDeletingActionEvent`. Carries what that event does, plus
 * the exception, which still reaches the caller.
 */
final class ApprovalPolicyDeletingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public ApprovalPolicyModel $policy,
    ) {}
}
