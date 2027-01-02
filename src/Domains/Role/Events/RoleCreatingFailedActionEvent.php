<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Role\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Role\Data\CreateRoleData;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `CreateRoleAction` threw after it announced `RoleCreatingActionEvent`.
 * Carries what that event does, plus the exception, which still reaches the
 * caller.
 */
final class RoleCreatingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public CreateRoleData $data,
    ) {}
}
