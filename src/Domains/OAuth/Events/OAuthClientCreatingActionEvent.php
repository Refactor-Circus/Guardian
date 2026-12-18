<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\OAuth\Data\CreateOAuthClientData;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

/**
 * Staff are about to create an OAuth client.
 */
final class OAuthClientCreatingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public CreateOAuthClientData $data,
    ) {}
}
