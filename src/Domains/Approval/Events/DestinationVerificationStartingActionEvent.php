<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Approval\Data\StartDestinationVerificationData;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

/**
 * A check of an email address or phone number is starting.
 */
final class DestinationVerificationStartingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public StartDestinationVerificationData $data,
    ) {}
}
