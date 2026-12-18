<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Data;

/**
 * An approval code's length, life and attempts (D-006, criterion 15). The
 * config and a definition each give one; the effective policy takes the
 * stronger of each value, and never below NIST SP 800-63B-4's floors: at
 * least 6 digits (at most 10), at most 10 minutes, at most 5 attempts.
 */
final readonly class ApprovalCodePolicy
{
    public const int MIN_LENGTH = 6;

    public const int MAX_LENGTH = 10;

    public const int MAX_TTL_MINUTES = 10;

    public const int MAX_ATTEMPTS = 5;

    public function __construct(
        public int $length = 6,
        public int $ttlMinutes = 10,
        public int $maxAttempts = 5,
    ) {}

    /**
     * The policy with every value held to the floors.
     */
    public function floored(): self
    {
        return new self(
            length: min(max($this->length, self::MIN_LENGTH), self::MAX_LENGTH),
            ttlMinutes: min(max($this->ttlMinutes, 1), self::MAX_TTL_MINUTES),
            maxAttempts: min(max($this->maxAttempts, 1), self::MAX_ATTEMPTS),
        );
    }

    /**
     * The stronger of this policy and another, value by value, floored: the
     * longer code, the shorter life, the fewer attempts.
     */
    public function strengthenedBy(?self $other): self
    {
        if ($other === null) {
            return $this->floored();
        }

        return (new self(
            length: max($this->length, $other->length),
            ttlMinutes: min($this->ttlMinutes, $other->ttlMinutes),
            maxAttempts: min($this->maxAttempts, $other->maxAttempts),
        ))->floored();
    }
}
