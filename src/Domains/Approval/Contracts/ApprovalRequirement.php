<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalRule;

/**
 * Whether an action needs its holder's approval, and how strongly (D-002,
 * criterion 9). Bound (scoped) to `PolicyApprovalRequirement`; a host binds
 * its own to decide another way.
 */
interface ApprovalRequirement
{
    public function for(Authenticatable $holder, ApprovalDefinition $definition): ApprovalRule;
}
