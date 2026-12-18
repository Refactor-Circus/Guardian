<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Policies;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Guardian\Policies\Policy;

/**
 * Who may see approvals and their trail: `guardian.approvals.view`, globally
 * (every holder their own). Staff bypass is not a policy question: the gate
 * asks Keystone's `Permissions` for `guardian.approvals.bypass` directly, so
 * a swapped policy or `guardian.authorization.enabled` off never opens it.
 */
class ApprovalPolicy extends Policy
{
    public function view(?Model $user, ?Model $subject = null, ?Model $self = null): bool
    {
        return $this->permits($user, 'guardian.approvals.view', $subject, $self);
    }
}
