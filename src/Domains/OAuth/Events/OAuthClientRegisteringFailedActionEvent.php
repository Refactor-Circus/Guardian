<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\OAuth\Data\RegisterOAuthClientData;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `RegisterOAuthClientAction` threw after it announced
 * `OAuthClientRegisteringActionEvent`. Carries what that event does, plus
 * the exception, which still reaches the caller.
 */
final class OAuthClientRegisteringFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public RegisterOAuthClientData $data,
    ) {}
}
