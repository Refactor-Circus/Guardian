<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Policies;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Guardian\Policies\Policy;

/**
 * Who may see and change approval policies: `guardian.approval-
 * policies.manage`, globally.
 */
class ApprovalPolicyPolicy extends Policy
{
    public function manage(?Model $user, ?Model $subject = null, ?Model $self = null): bool
    {
        return $this->permits($user, 'guardian.approval-policies.manage', $subject, $self);
    }
}
