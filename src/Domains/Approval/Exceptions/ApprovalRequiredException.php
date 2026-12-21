<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Exceptions;

/**
 * The action waits for its holder's approval (criterion 2): `403
 * approval_required`, with the approval to answer. Call again with
 * `approval_id` and the code (or passkey assertion), or once the holder has
 * approved elsewhere, with `approval_id` alone.
 */
final class ApprovalRequiredException extends ApprovalException
{
    /**
     * @param  array<string, mixed>  $approval
     */
    public static function for(array $approval, string $detail): self
    {
        return new self($detail, 'approval_required', 403, $approval);
    }
}
