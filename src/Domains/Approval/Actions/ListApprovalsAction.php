<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Actions;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use RefactorCircus\Guardian\Domains\Approval\Data\ListApprovalsData;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalStatus;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalsListedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalsListingActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalsListingFailedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class ListApprovalsAction extends Action
{
    /**
     * Every holder's approvals, newest first, filtered (criterion 23).
     *
     * @return LengthAwarePaginator<int, ApprovalModel>
     */
    protected function handle(ListApprovalsData $filters = new ListApprovalsData): LengthAwarePaginator
    {
        ApprovalsListingActionEvent::dispatch($filters);

        try {
            $approvals = ApprovalModel::query()
                ->when($filters->status, fn (Builder $query, ApprovalStatus $status): Builder => $query->where('status', $status->value))
                ->when($filters->action, fn (Builder $query, string $action): Builder => $query->where('action', $action))
                ->when($filters->holder, fn (Builder $query, string $holder): Builder => $query->where('holder_id', $holder))
                ->latest()->latest('id')
                ->paginate($filters->perPage, ['*'], 'page', $filters->page);
        } catch (Throwable $exception) {
            ApprovalsListingFailedActionEvent::dispatch($exception, $filters);

            throw $exception;
        }

        ApprovalsListedActionEvent::dispatch($filters);

        return $approvals;
    }
}
