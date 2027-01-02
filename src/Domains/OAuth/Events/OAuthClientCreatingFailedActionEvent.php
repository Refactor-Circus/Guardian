<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\OAuth\Data\CreateOAuthClientData;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `CreateOAuthClientAction` threw after it announced
 * `OAuthClientCreatingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class OAuthClientCreatingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public CreateOAuthClientData $data,
    ) {}
}
