<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Concerns;

use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalPolicyModel;

/**
 * Approval policies need `guardian.approval-policies.manage`.
 */
trait NamesApprovalPolicies
{
    abstract protected function argument(string $key): mixed;

    protected function ability(): string
    {
        return 'guardian.approval-policies.manage';
    }

    protected function policy(): ApprovalPolicyModel
    {
        $id = $this->argument('policy');

        return ApprovalPolicyModel::query()->whereKey(is_scalar($id) ? (string) $id : '')->firstOrFail();
    }
}
