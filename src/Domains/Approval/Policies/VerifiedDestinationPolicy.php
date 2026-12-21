<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Policies;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Guardian\Policies\Policy;

/**
 * Verified destinations are each user's own: every user manages theirs, and
 * `guardian.approvals.view` reads anyone's.
 */
class VerifiedDestinationPolicy extends Policy
{
    public function view(?Model $user, ?Model $subject = null, ?Model $self = null): bool
    {
        return $this->permits($user, 'guardian.approvals.view', $subject, $self);
    }
}
