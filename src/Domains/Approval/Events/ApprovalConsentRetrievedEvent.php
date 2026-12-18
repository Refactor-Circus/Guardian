<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalConsentModel;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;

/**
 * The ApprovalConsentModel `retrieved` Eloquent event.
 */
final class ApprovalConsentRetrievedEvent implements ModelLifecycleEvent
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
        return 'retrieved';
    }
}
