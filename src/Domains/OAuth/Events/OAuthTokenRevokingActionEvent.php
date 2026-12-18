<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

/**
 * A client is about to revoke a token (RFC 7009); never holds the token.
 */
final class OAuthTokenRevokingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public string $clientId,
    ) {}
}
