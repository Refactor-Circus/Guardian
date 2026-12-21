<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalConsentModel;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;

/**
 * A holder opted out of approvals for an action, with the notice version
 * they accepted.
 */
final class ApprovalOptOutRecordedActionEvent implements ActionFinishedEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public ApprovalConsentModel $consent,
    ) {}
}
