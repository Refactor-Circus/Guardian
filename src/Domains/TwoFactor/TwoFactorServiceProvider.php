<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\TwoFactor;

use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use RefactorCircus\Guardian\Domains\TwoFactor\Channels\DefaultOneTimeCodeChannel;
use RefactorCircus\Guardian\Domains\TwoFactor\Contracts\OneTimeCodeChannel;
use RefactorCircus\Guardian\Domains\TwoFactor\Contracts\TwoFactorRequirement;
use RefactorCircus\Guardian\Domains\TwoFactor\Listeners\MarkSessionPending;
use RefactorCircus\Guardian\Domains\TwoFactor\Models\OneTimeCodeModel;
use RefactorCircus\Guardian\Domains\TwoFactor\Models\PasskeyModel;
use RefactorCircus\Guardian\Domains\TwoFactor\Models\RecoveryCodeModel;
use RefactorCircus\Guardian\Domains\TwoFactor\Models\TwoFactorMethodModel;
use RefactorCircus\Guardian\Domains\TwoFactor\Passkeys\PasskeysAvailable;
use RefactorCircus\Guardian\Domains\TwoFactor\Services\PolicyTwoFactorRequirement;
use RefactorCircus\Guardian\Domains\TwoFactor\Services\SmsTransports;
use RefactorCircus\Guardian\Support\Authorization;
use RefactorCircus\Guardian\Support\Concerns\LoadsSessionRoutes;
use RefactorCircus\Keen\Audit\AuditHooks;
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

        // Email, and SMS through `guardian.delivery.sms.driver`; a host binds
        // its own to send codes another way.
        $this->app->bindIf(OneTimeCodeChannel::class, DefaultOneTimeCodeChannel::class);
        $this->app->singletonIf(SmsTransports::class);

        // Whether web-auth/webauthn-lib is installed; tests bind their own.
        $this->app->singletonIf(PasskeysAvailable::class);
    }

    public function boot(): void
    {
        // Keen's audit log keeps no factor secret, destination, code hash or
        // passkey key, each on the model whose field it is.
        $this->app->make(AuditHooks::class)
            ->redactFor(TwoFactorMethodModel::class, 'secret', 'destination')
            ->redactFor(RecoveryCodeModel::class, 'code_hash')
            ->redactFor(OneTimeCodeModel::class, 'code_hash')
            ->redactFor(PasskeyModel::class, 'public_key', 'credential_id');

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
