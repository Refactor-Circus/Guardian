<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `IntrospectOAuthTokenAction` threw after it announced
 * `OAuthTokenIntrospectingActionEvent`. Carries what that event does, plus
 * the exception, which still reaches the caller.
 */
final class OAuthTokenIntrospectingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public string $clientId,
    ) {}
}
