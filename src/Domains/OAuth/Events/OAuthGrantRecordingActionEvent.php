<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\OAuth\Data\RecordOAuthGrantData;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

/**
 * A user's approval of a client is about to be recorded.
 */
final class OAuthGrantRecordingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public RecordOAuthGrantData $data,
    ) {}
}
