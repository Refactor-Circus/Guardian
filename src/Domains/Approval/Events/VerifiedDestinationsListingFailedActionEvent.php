<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `ListVerifiedDestinationsAction` threw after it announced
 * `VerifiedDestinationsListingActionEvent`. Carries what that event does,
 * plus the exception, which still reaches the caller.
 */
final class VerifiedDestinationsListingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public string $user,
    ) {}
}
