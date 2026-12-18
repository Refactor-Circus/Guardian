<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Exceptions;

/**
 * The gate refused (criteria 4 to 6, 16, 17): `approval_invalid` (422: a
 * wrong code, a changed action, an approval already used or ended),
 * `approval_expired` (410), `approval_rate_limited` (429, with
 * `Retry-After`) or `approval_unavailable` (503: no usable method, or the
 * code could not be delivered). The work did not run.
 */
final class ApprovalFailedException extends ApprovalException
{
    /**
     * @param  array<string, mixed>|null  $approval
     */
    public static function invalid(string $detail, ?array $approval = null): self
    {
        return new self($detail, 'approval_invalid', 422, $approval);
    }

    /**
     * @param  array<string, mixed>|null  $approval
     */
    public static function expired(string $detail, ?array $approval = null): self
    {
        return new self($detail, 'approval_expired', 410, $approval);
    }

    /**
     * @param  array<string, mixed>|null  $approval
     */
    public static function rateLimited(string $detail, int $retryAfter, ?array $approval = null): self
    {
        return new self($detail, 'approval_rate_limited', 429, $approval, max($retryAfter, 1));
    }

    /**
     * @param  array<string, mixed>|null  $approval
     */
    public static function unavailable(string $detail, ?array $approval = null): self
    {
        return new self($detail, 'approval_unavailable', 503, $approval);
    }
}
