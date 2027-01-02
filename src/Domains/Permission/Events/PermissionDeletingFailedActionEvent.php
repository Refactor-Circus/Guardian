<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Permission\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Permission\Models\PermissionModel;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `DeletePermissionAction` threw after it announced
 * `PermissionDeletingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class PermissionDeletingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public PermissionModel $permission,
    ) {}
}
