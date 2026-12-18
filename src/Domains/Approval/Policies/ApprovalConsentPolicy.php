<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Policies;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Guardian\Policies\Policy;

/**
 * Opt-outs are each holder's own: every user manages theirs, and
 * `guardian.approvals.view` reads anyone's.
 */
class ApprovalConsentPolicy extends Policy
{
    public function view(?Model $user, ?Model $subject = null, ?Model $self = null): bool
    {
        return $this->permits($user, 'guardian.approvals.view', $subject, $self);
    }
}
