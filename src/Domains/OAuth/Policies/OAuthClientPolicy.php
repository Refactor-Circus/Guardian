<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Policies;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Guardian\Policies\Policy;

/**
 * Who may see and manage OAuth clients: `guardian.oauth.manage`.
 */
class OAuthClientPolicy extends Policy
{
    public function manage(?Model $user, ?Model $subject = null, ?Model $self = null): bool
    {
        return $this->permits($user, 'guardian.oauth.manage', $subject, $self);
    }
}
