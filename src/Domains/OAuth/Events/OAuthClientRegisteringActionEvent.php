<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\OAuth\Data\RegisterOAuthClientData;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

/**
 * A client is about to register itself (RFC 7591).
 */
final class OAuthClientRegisteringActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public RegisterOAuthClientData $data,
    ) {}
}
