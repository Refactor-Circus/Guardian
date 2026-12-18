<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Approval\Models\VerifiedDestinationModel;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;

/**
 * A user proved they control an email address or phone number (D-010). Hosts
 * and sibling packages mirror it as a display hint; only Guardian proves
 * destinations.
 */
final class DestinationVerifiedActionEvent implements ActionFinishedEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public VerifiedDestinationModel $destination,
    ) {}
}
