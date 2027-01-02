<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Approval\Data\RequestApprovalData;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `RequestApprovalAction` threw after it announced
 * `ApprovalRequestingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class ApprovalRequestingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public RequestApprovalData $data,
    ) {}
}
