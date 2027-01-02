<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\TwoFactor\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `StartOneTimeCodeEnrolmentAction` threw after it announced
 * `OneTimeCodeEnrolmentStartingActionEvent`. Carries what that event does,
 * plus the exception, which still reaches the caller.
 */
final class OneTimeCodeEnrolmentStartingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public Model $user,
        public string $type,
    ) {}
}
