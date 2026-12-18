<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Methods;

use Illuminate\Contracts\Auth\Authenticatable;
use RefactorCircus\Guardian\Domains\Approval\Contracts\ApprovalMethod;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalAnswer;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalChallenge;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalCodePolicy;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalTarget;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalMethodStrength;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Guardian\Domains\TwoFactor\Enums\TwoFactorMethodType;
use RefactorCircus\Guardian\Domains\TwoFactor\Models\TwoFactorMethodModel;
use RefactorCircus\Guardian\Domains\TwoFactor\Services\Factors;
use RefactorCircus\Guardian\Domains\TwoFactor\Support\UserKeys;

/**
 * A code from the holder's authenticator app (criterion 13), once per time
 * step. The code is not bound to the transaction: the holder approves what
 * the app showing the approval states.
 */
final class TotpApprovalMethod implements ApprovalMethod
{
    public function __construct(private readonly Factors $factors) {}

    public function name(): string
    {
        return ApprovalMethodStrength::Totp->value;
    }

    public function strength(): int
    {
        return ApprovalMethodStrength::Totp->rank();
    }

    public function target(Authenticatable $holder): ?ApprovalTarget
    {
        return TwoFactorMethodModel::query()->ownedBy(UserKeys::of($holder))->confirmed()->where('type', TwoFactorMethodType::Totp->value)->exists()
            ? new ApprovalTarget
            : null;
    }

    public function start(ApprovalModel $approval, Authenticatable $holder, ApprovalTarget $target, ApprovalCodePolicy $policy): ApprovalChallenge
    {
        return new ApprovalChallenge;
    }

    public function verify(ApprovalModel $approval, Authenticatable $holder, ApprovalAnswer $answer): bool
    {
        $code = $answer->code === null ? '' : (preg_replace('/\s+/', '', $answer->code) ?? '');

        if ($code === '') {
            return false;
        }

        $methods = TwoFactorMethodModel::query()->ownedBy(UserKeys::of($holder))->confirmed()->where('type', TwoFactorMethodType::Totp->value)->get();

        foreach ($methods as $method) {
            if ($this->factors->useTotp($method, $code)) {
                return true;
            }
        }

        return false;
    }
}
