<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\OAuth\Data\AdoptOAuthClientData;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

/**
 * An OAuth client is about to get a Guardian profile.
 */
final class OAuthClientAdoptingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public AdoptOAuthClientData $data,
    ) {}
}
