<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\TwoFactor;

use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use RefactorCircus\Guardian\Domains\TwoFactor\Channels\MailOneTimeCodeChannel;
use RefactorCircus\Guardian\Domains\TwoFactor\Contracts\OneTimeCodeChannel;
use RefactorCircus\Guardian\Domains\TwoFactor\Contracts\TwoFactorRequirement;
use RefactorCircus\Guardian\Domains\TwoFactor\Listeners\MarkSessionPending;
use RefactorCircus\Guardian\Domains\TwoFactor\Models\TwoFactorMethodModel;
use RefactorCircus\Guardian\Domains\TwoFactor\Passkeys\PasskeysAvailable;
use RefactorCircus\Guardian\Domains\TwoFactor\Services\PolicyTwoFactorRequirement;
use RefactorCircus\Guardian\Support\Authorization;
use RefactorCircus\Guardian\Support\Concerns\LoadsSessionRoutes;
use RefactorCircus\Keystone\Audit\AuditHooks;
use RefactorCircus\Keystone\Support\ServiceProvider;

/**
 * Two-factor authentication (criteria 26 to 34): TOTP, recovery codes,
 * email and SMS codes, passkeys, the sign-in challenge and enforcement.
 * Needs nothing from Roster.
 */
class TwoFactorServiceProvider extends ServiceProvider
{
    use LoadsSessionRoutes;

    public function register(): void
    {
        // A host binds its own to decide who must use two-factor.
        $this->app->bindIf(TwoFactorRequirement::class, PolicyTwoFactorRequirement::class);

        // A host binds its own to send SMS codes, or email its own way.
        $this->app->bindIf(OneTimeCodeChannel::class, MailOneTimeCodeChannel::class);

        // Whether web-auth/webauthn-lib is installed; tests bind their own.
        $this->app->singletonIf(PasskeysAvailable::class);
    }

    public function boot(): void
    {
        // An installed audit log keeps no secret, destination or code hash.
        $this->app->make(AuditHooks::class)->redact('secret', 'destination', 'code_hash', 'public_key', 'credential_id');

        // The method policy (from `guardian.policies`) answers the
        // `guardian.two-factor.*` checks the API and MCP tools make.
        $this->app->make(Authorization::class)->resource('guardian.two-factor', TwoFactorMethodModel::class);

        // A sign-in by a user with a factor leaves the session pending.
        Event::listen(Login::class, MarkSessionPending::class);

        // The own two-factor and the challenge need the session.
        $this->loadSessionRoutesFrom(__DIR__.'/session.php');
        $this->loadApiRoutesFrom(__DIR__.'/routes.php');
    }
}
