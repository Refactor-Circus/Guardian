<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Token\Events;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `RevokeTokenAction` threw after it announced `TokenRevokingActionEvent`.
 * Carries what that event does, plus the exception, which still reaches the
 * caller.
 */
final class TokenRevokingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public Authenticatable $user,
        public string $tokenId,
    ) {}
}
