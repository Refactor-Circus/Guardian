<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalAnswer;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalChallenge;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalCodePolicy;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalTarget;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Guardian\Domains\TwoFactor\Exceptions\OneTimeCodeDeliveryException;

/**
 * One way a holder approves (criterion 10): Guardian registers `passkey`,
 * `totp`, `email` and `sms`; a later method (an app push, Secure Payment
 * Confirmation) registers through `Approvals::method()`.
 */
interface ApprovalMethod
{
    /**
     * The name definitions and policies use.
     */
    public function name(): string;

    /**
     * How strong it is: passkey 40, TOTP 30, email 20, SMS 10. A minimum
     * allows every method at least as strong.
     */
    public function strength(): int;

    /**
     * Where the holder can be reached this way now, or null when they
     * cannot approve this way (no factor enrolled, the channel is off).
     */
    public function target(Authenticatable $holder): ?ApprovalTarget;

    /**
     * Start the challenge: send the code, or issue passkey options bound to
     * the approval. Fails closed by throwing.
     *
     * @throws OneTimeCodeDeliveryException when a code cannot be sent
     */
    public function start(ApprovalModel $approval, Authenticatable $holder, ApprovalTarget $target, ApprovalCodePolicy $policy): ApprovalChallenge;

    /**
     * Whether the answer proves the holder approves this approval.
     */
    public function verify(ApprovalModel $approval, Authenticatable $holder, ApprovalAnswer $answer): bool;
}
