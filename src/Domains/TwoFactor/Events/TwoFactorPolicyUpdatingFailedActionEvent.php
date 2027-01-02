<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\TwoFactor\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\TwoFactor\Data\UpdateTwoFactorPolicyData;
use RefactorCircus\Guardian\Domains\TwoFactor\Models\TwoFactorPolicyModel;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `UpdateTwoFactorPolicyAction` threw after it announced
 * `TwoFactorPolicyUpdatingActionEvent`. Carries what that event does, plus
 * the exception, which still reaches the caller.
 */
final class TwoFactorPolicyUpdatingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public TwoFactorPolicyModel $policy,
        public UpdateTwoFactorPolicyData $data,
    ) {}
}
