<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Data;

use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;

/**
 * What running a protected action gave: the approval it used and the work's
 * own result, which the gate hands back to its caller.
 */
final readonly class ApprovalOutcome
{
    public function __construct(
        public ApprovalModel $approval,
        public mixed $result,
    ) {}
}
