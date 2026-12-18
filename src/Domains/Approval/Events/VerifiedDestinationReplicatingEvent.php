<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Approval\Models\VerifiedDestinationModel;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;

/**
 * The VerifiedDestinationModel `replicating` Eloquent event.
 */
final class VerifiedDestinationReplicatingEvent implements ModelLifecycleEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public VerifiedDestinationModel $verifiedDestination) {}

    public function model(): Model
    {
        return $this->verifiedDestination;
    }

    public function hook(): string
    {
        return 'replicating';
    }
}
