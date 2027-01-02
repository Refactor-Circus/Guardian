<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `RevokeOAuthTokenAction` threw after it announced
 * `OAuthTokenRevokingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class OAuthTokenRevokingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public string $clientId,
    ) {}
}
