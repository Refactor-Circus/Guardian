<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use RefactorCircus\Guardian\Domains\Approval\Contracts\ApprovalDefinition;
use RefactorCircus\Guardian\Domains\Approval\Contracts\ApprovalRequirement;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalRule;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalPolicyModel;
use RefactorCircus\Guardian\Domains\Approval\Support\ApprovalSettings;
use RefactorCircus\Guardian\Support\PolicyScopes;

/**
 * Guardian's default `ApprovalRequirement` (D-002, criteria 8 and 9): the
 * approval policies for the action's key or `*` that cover the holder
 * (everyone, a role's holders, a scope's members). Of several, the most
 * restrictive mode and the strongest `min_method` win (W-3); with none,
 * `guardian.approvals.default_mode` applies. The definition's own minimum
 * is applied by the gate on top.
 */
final class PolicyApprovalRequirement implements ApprovalRequirement
{
    public function __construct(
        private readonly ApprovalSettings $settings,
        private readonly PolicyScopes $scopes,
        private readonly ApprovalMethods $methods,
    ) {}

    public function for(Authenticatable $holder, ApprovalDefinition $definition): ApprovalRule
    {
        $policies = ApprovalPolicyModel::query()
            ->whereIn('action', [$definition->key(), ApprovalPolicyModel::EVERY_ACTION])
            ->oldest()->oldest('id')
            ->get();

        if ($policies->isEmpty()) {
            return new ApprovalRule($this->settings->defaultMode());
        }

        $assignments = $this->scopes->assignments($holder);
        $matching = $policies->filter(fn (ApprovalPolicyModel $policy): bool => $this->scopes->covers($policy->scope_type, $policy->scope_id, $policy->role, $assignments));

        if ($matching->isEmpty()) {
            return new ApprovalRule($this->settings->defaultMode());
        }

        $mode = null;
        $minimum = null;

        foreach ($matching as $policy) {
            if ($mode === null || $policy->mode->rank() > $mode->rank()) {
                $mode = $policy->mode;
            }

            if ($policy->min_method !== null && ($minimum === null || $this->strength($policy->min_method) > $this->strength($minimum))) {
                $minimum = $policy->min_method;
            }
        }

        return new ApprovalRule($mode ?? $this->settings->defaultMode(), $minimum);
    }

    private function strength(string $method): int
    {
        return $this->methods->get($method)?->strength() ?? 0;
    }
}
