<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Data;

use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalMode;

/**
 * What an `ApprovalRequirement` answers for one holder and action (D-002):
 * the mode and the weakest method that may approve (null: any).
 */
final readonly class ApprovalRule
{
    public function __construct(
        public ApprovalMode $mode = ApprovalMode::Required,
        public ?string $minimumMethod = null,
    ) {}
}
