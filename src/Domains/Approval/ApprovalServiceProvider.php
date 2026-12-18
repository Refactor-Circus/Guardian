<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval;

use Illuminate\Contracts\Foundation\Application;
use RefactorCircus\Guardian\Domains\Approval\Contracts\ApprovalRequirement;
use RefactorCircus\Guardian\Domains\Approval\Methods\EmailApprovalMethod;
use RefactorCircus\Guardian\Domains\Approval\Methods\PasskeyApprovalMethod;
use RefactorCircus\Guardian\Domains\Approval\Methods\SmsApprovalMethod;
use RefactorCircus\Guardian\Domains\Approval\Methods\TotpApprovalMethod;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalCodeModel;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalPolicyModel;
use RefactorCircus\Guardian\Domains\Approval\Models\VerifiedDestinationModel;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalDefinitions;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalMethods;
use RefactorCircus\Guardian\Domains\Approval\Services\PolicyApprovalRequirement;
use RefactorCircus\Guardian\Support\Authorization;
use RefactorCircus\Keen\Audit\AuditHooks;
use RefactorCircus\Keystone\Support\ServiceProvider;

/**
 * Action approvals (transaction authorization, criteria 1 to 33): the
 * definition and method registries and the `Approvals` entry point (all
 * singletons: registered at boot, read per request, holding no request
 * state), the policy-based requirement (scoped, per request), the
 * `guardian.approvals.*` and `guardian.approval-policies.*` checks, and the
 * routes. A host replaces `ApprovalRequirement` to decide with its own
 * rules.
 */
class ApprovalServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singletonIf(ApprovalDefinitions::class);
        $this->app->singletonIf(ApprovalMethods::class, function (Application $app): ApprovalMethods {
            $methods = new ApprovalMethods($app);
            $methods->register('passkey', PasskeyApprovalMethod::class);
            $methods->register('totp', TotpApprovalMethod::class);
            $methods->register('email', EmailApprovalMethod::class);
            $methods->register('sms', SmsApprovalMethod::class);

            return $methods;
        });
        $this->app->singletonIf(Approvals::class);
        $this->app->scopedIf(ApprovalRequirement::class, PolicyApprovalRequirement::class);
    }

    public function boot(): void
    {
        // Never written to the audit log: an approval's binding and code
        // HMACs, and where a code went, each on the model whose field it is.
        $this->app->make(AuditHooks::class)
            ->redactFor(ApprovalModel::class, 'binding', 'destination', 'destination_hash')
            ->redactFor(ApprovalCodeModel::class, 'code_hash')
            ->redactFor(VerifiedDestinationModel::class, 'destination', 'destination_hash', 'code_hash');

        $this->app->make(Authorization::class)
            ->resource('guardian.approvals', ApprovalModel::class)
            ->resource('guardian.approval-policies', ApprovalPolicyModel::class);

        $this->loadApiRoutesFrom(__DIR__.'/routes.php');
    }
}
