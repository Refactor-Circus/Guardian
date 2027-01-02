<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\OAuth\Data\RecordOAuthGrantData;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `RecordOAuthGrantAction` threw after it announced
 * `OAuthGrantRecordingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class OAuthGrantRecordingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public RecordOAuthGrantData $data,
    ) {}
}
