<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;

/**
 * The ApprovalModel `saving` Eloquent event.
 */
final class ApprovalSavingEvent implements ModelLifecycleEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public ApprovalModel $approval) {}

    public function model(): Model
    {
        return $this->approval;
    }

    public function hook(): string
    {
        return 'saving';
    }
}
