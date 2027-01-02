<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Role\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Role\Data\AssignRoleData;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `AssignRoleAction` threw after it announced `RoleAssigningActionEvent`.
 * Carries what that event does, plus the exception, which still reaches the
 * caller.
 */
final class RoleAssigningFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public AssignRoleData $data,
    ) {}
}
