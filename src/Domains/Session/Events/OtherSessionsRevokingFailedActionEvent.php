<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Session\Events;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Session\Data\RevokeOtherSessionsData;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `RevokeOtherSessionsAction` threw after it announced
 * `OtherSessionsRevokingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class OtherSessionsRevokingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public Authenticatable $user,
        public RevokeOtherSessionsData $data,
    ) {}
}
