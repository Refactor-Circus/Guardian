<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Policies;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Guardian\Policies\Policy;

/**
 * Who may see and revoke OAuth grants (connected apps): everyone their
 * own, and `guardian.oauth.manage` for another user's.
 */
class OAuthGrantPolicy extends Policy
{
    public function manage(?Model $user, ?Model $subject = null, ?Model $self = null): bool
    {
        return $this->permits($user, 'guardian.oauth.manage', $subject, $self);
    }
}
