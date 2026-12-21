<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Actions;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use RefactorCircus\Guardian\Domains\Approval\Data\ListApprovalPoliciesData;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalPoliciesListedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalPoliciesListingActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalPolicyModel;
use RefactorCircus\Keystone\Actions\Action;

final class ListApprovalPoliciesAction extends Action
{
    /**
     * The approval policies, oldest first (criterion 8): for one action,
     * its own and the `*` ones.
     *
     * @return LengthAwarePaginator<int, ApprovalPolicyModel>
     */
    protected function handle(ListApprovalPoliciesData $filters = new ListApprovalPoliciesData): LengthAwarePaginator
    {
        ApprovalPoliciesListingActionEvent::dispatch($filters);

        $policies = ApprovalPolicyModel::query()
            ->when($filters->action, fn (Builder $query, string $action): Builder => $query->whereIn('action', [$action, ApprovalPolicyModel::EVERY_ACTION]))
            ->oldest()->oldest('id')
            ->paginate($filters->perPage, ['*'], 'page', $filters->page);

        ApprovalPoliciesListedActionEvent::dispatch($filters);

        return $policies;
    }
}
