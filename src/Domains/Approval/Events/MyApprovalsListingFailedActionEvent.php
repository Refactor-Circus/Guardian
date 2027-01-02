<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Approval\Data\ListMyApprovalsData;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `ListMyApprovalsAction` threw after it announced
 * `MyApprovalsListingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class MyApprovalsListingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public ListMyApprovalsData $filters,
    ) {}
}
