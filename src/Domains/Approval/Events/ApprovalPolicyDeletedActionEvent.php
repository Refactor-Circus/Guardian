<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalPolicyModel;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;

/**
 * An approval policy was deleted.
 */
final class ApprovalPolicyDeletedActionEvent implements ActionFinishedEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public ApprovalPolicyModel $policy,
    ) {}
}
