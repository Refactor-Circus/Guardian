<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Events;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `RevokeUserOAuthGrantsAction` threw after it announced
 * `UserOAuthGrantsRevokingActionEvent`. Carries what that event does, plus
 * the exception, which still reaches the caller.
 */
final class UserOAuthGrantsRevokingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public Authenticatable $user,
    ) {}
}
