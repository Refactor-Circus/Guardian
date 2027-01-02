<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\TwoFactor\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\TwoFactor\Models\TwoFactorPolicyModel;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `DeleteTwoFactorPolicyAction` threw after it announced
 * `TwoFactorPolicyDeletingActionEvent`. Carries what that event does, plus
 * the exception, which still reaches the caller.
 */
final class TwoFactorPolicyDeletingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public TwoFactorPolicyModel $policy,
    ) {}
}
