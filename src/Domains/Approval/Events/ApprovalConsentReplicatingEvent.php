<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalConsentModel;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;

/**
 * The ApprovalConsentModel `replicating` Eloquent event.
 */
final class ApprovalConsentReplicatingEvent implements ModelLifecycleEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public ApprovalConsentModel $approvalConsent) {}

    public function model(): Model
    {
        return $this->approvalConsent;
    }

    public function hook(): string
    {
        return 'replicating';
    }
}
