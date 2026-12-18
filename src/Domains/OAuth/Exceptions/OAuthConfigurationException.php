<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Exceptions;

use RefactorCircus\Guardian\Exceptions\GuardianException;

/**
 * An authorization-server setting that would open it wider than intended:
 * a wiring mistake, so it fails loud at boot.
 */
final class OAuthConfigurationException extends GuardianException
{
    public static function wildcardRedirectHost(): self
    {
        return new self("guardian.oauth.registration.redirect_hosts may not contain '*': list the hosts clients may redirect to (`*.example.com` is allowed).");
    }
}
