<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalEventModel;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;

/**
 * The ApprovalEventModel `deleted` Eloquent event.
 */
final class ApprovalEventDeletedEvent implements ModelLifecycleEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public ApprovalEventModel $approvalEvent) {}

    public function model(): Model
    {
        return $this->approvalEvent;
    }

    public function hook(): string
    {
        return 'deleted';
    }
}
