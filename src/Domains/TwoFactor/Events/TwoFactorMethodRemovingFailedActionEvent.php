<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\TwoFactor\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\TwoFactor\Models\TwoFactorMethodModel;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `RemoveTwoFactorMethodAction` threw after it announced
 * `TwoFactorMethodRemovingActionEvent`. Carries what that event does, plus
 * the exception, which still reaches the caller.
 */
final class TwoFactorMethodRemovingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public TwoFactorMethodModel $method,
    ) {}
}
