<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Approval\Data\StartDestinationVerificationData;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `StartDestinationVerificationAction` threw after it announced
 * `DestinationVerificationStartingActionEvent`. Carries what that event
 * does, plus the exception, which still reaches the caller.
 */
final class DestinationVerificationStartingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public StartDestinationVerificationData $data,
    ) {}
}
