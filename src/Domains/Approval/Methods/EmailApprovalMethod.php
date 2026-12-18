<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Methods;

use RefactorCircus\Guardian\Domains\Approval\Contracts\ApprovalMethod;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalMethodStrength;

/**
 * A code by email, in a message that states the title and summary.
 */
final class EmailApprovalMethod implements ApprovalMethod
{
    use SendsApprovalCodes;

    public function name(): string
    {
        return ApprovalMethodStrength::Email->value;
    }

    public function strength(): int
    {
        return ApprovalMethodStrength::Email->rank();
    }

    protected function usable(): bool
    {
        return true;
    }
}
