<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalPolicyModel;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;

/**
 * The ApprovalPolicyModel `replicating` Eloquent event.
 */
final class ApprovalPolicyReplicatingEvent implements ModelLifecycleEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public ApprovalPolicyModel $approvalPolicy) {}

    public function model(): Model
    {
        return $this->approvalPolicy;
    }

    public function hook(): string
    {
        return 'replicating';
    }
}
