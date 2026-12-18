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
use RefactorCircus\Guardian\Domains\Approval\Support\ApprovalBinding;
use RefactorCircus\Guardian\Domains\TwoFactor\Models\PasskeyModel;
use RefactorCircus\Guardian\Domains\TwoFactor\Passkeys\PasskeyCeremony;
use RefactorCircus\Guardian\Domains\TwoFactor\Passkeys\PasskeysAvailable;
use RefactorCircus\Guardian\Domains\TwoFactor\Services\Factors;
use RefactorCircus\Guardian\Domains\TwoFactor\Support\UserKeys;

/**
 * A passkey assertion whose challenge carries the approval's binding
 * (criterion 12, D-004, W-2): the authenticator signs over the transaction,
 * with user verification required. Phishing-resistant, and the preferred
 * method. Needs web-auth/webauthn-lib, through `TwoFactor\Passkeys`.
 */
final class PasskeyApprovalMethod implements ApprovalMethod
{
    public function __construct(
        private readonly PasskeysAvailable $available,
        private readonly PasskeyCeremony $ceremony,
        private readonly Factors $factors,
    ) {}

    public function name(): string
    {
        return ApprovalMethodStrength::Passkey->value;
    }

    public function strength(): int
    {
        return ApprovalMethodStrength::Passkey->rank();
    }

    public function target(Authenticatable $holder): ?ApprovalTarget
    {
        return $this->available->available() && PasskeyModel::query()->ownedBy(UserKeys::of($holder))->exists()
            ? new ApprovalTarget
            : null;
    }

    public function start(ApprovalModel $approval, Authenticatable $holder, ApprovalTarget $target, ApprovalCodePolicy $policy): ApprovalChallenge
    {
        $passkeys = PasskeyModel::query()->ownedBy(UserKeys::of($holder))->get();

        return new ApprovalChallenge(passkeyOptions: $this->ceremony->approvalOptions($holder, $passkeys, $approval->id, ApprovalBinding::bytes($approval->binding)));
    }

    public function verify(ApprovalModel $approval, Authenticatable $holder, ApprovalAnswer $answer): bool
    {
        return $this->factors->verifyApprovalAssertion($holder, $answer->assertion, $approval->id, ApprovalBinding::bytes($approval->binding));
    }
}
