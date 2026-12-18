<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Contracts;

use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalCodePolicy;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalNotice;

/**
 * One action that needs its holder's approval, described by whoever owns
 * the action (a host, or a package that requires Guardian) and registered
 * with `Approvals::define()` from a service provider (criterion 1).
 * Definitions are resolved once and must hold no per-request state.
 */
interface ApprovalDefinition
{
    /**
     * The action key: dotted lowercase, at most 64 characters (`payout.change`).
     * Stored on every approval and its trail; policies and opt-outs name it.
     */
    public function key(): string;

    /**
     * What is being approved, in a few words (`Change the payout account`):
     * the subject of the email, the start of the text.
     */
    public function title(): string;

    /**
     * What the holder must see to approve, label => value (`Amount` =>
     * `$1,200.00`, `Payee` => `Acme Ltd`), built from the parameters the
     * work runs with. Shown in the approval's message and answer, and part
     * of its binding; keep it to what the holder needs (D-009).
     *
     * @param  array<array-key, mixed>  $parameters
     * @return array<string, string>
     */
    public function summary(array $parameters): array;

    /**
     * The methods that may approve, in order of preference (`passkey`,
     * `totp`, `email`, `sms`, or a method a host registered).
     *
     * @return list<string>
     */
    public function methods(): array;

    /**
     * The weakest method that may approve (`totp`: passkey or TOTP only);
     * null for any. A policy may ask for more, never less.
     */
    public function minimumMethod(): ?string;

    /**
     * A stronger code policy for this action (a longer code, a shorter
     * life, fewer attempts); null keeps the config's.
     */
    public function codePolicy(): ?ApprovalCodePolicy;

    /**
     * Whether staff holding `guardian.approvals.bypass` may run it for the
     * holder without their approval.
     */
    public function allowsStaffBypass(): bool;

    /**
     * The notice a holder accepts to opt out of approvals for this action,
     * or null when opting out is never offered (an action that changes
     * where approvals go, for one).
     */
    public function optOutNotice(): ?ApprovalNotice;
}
