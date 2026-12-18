<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalCodeModel;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;

/**
 * The ApprovalCodeModel `replicating` Eloquent event.
 */
final class ApprovalCodeReplicatingEvent implements ModelLifecycleEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public ApprovalCodeModel $approvalCode) {}

    public function model(): Model
    {
        return $this->approvalCode;
    }

    public function hook(): string
    {
        return 'replicating';
    }
}
