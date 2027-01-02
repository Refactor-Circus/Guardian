<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Actions;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use RefactorCircus\Guardian\Domains\Approval\Data\ListMyApprovalsData;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalStatus;
use RefactorCircus\Guardian\Domains\Approval\Events\MyApprovalsListedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\MyApprovalsListingActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\MyApprovalsListingFailedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class ListMyApprovalsAction extends Action
{
    /**
     * A holder's own approvals, newest first (criterion 23): `pending`
     * shows what waits for them, for out-of-band approval.
     *
     * @return LengthAwarePaginator<int, ApprovalModel>
     */
    protected function handle(string $holder, ListMyApprovalsData $filters = new ListMyApprovalsData): LengthAwarePaginator
    {
        MyApprovalsListingActionEvent::dispatch($filters);

        try {
            $approvals = ApprovalModel::query()->heldBy($holder)
                ->when($filters->status, fn (Builder $query, ApprovalStatus $status): Builder => $query->where('status', $status->value))
                ->latest()->latest('id')
                ->paginate($filters->perPage, ['*'], 'page', $filters->page);
        } catch (Throwable $exception) {
            MyApprovalsListingFailedActionEvent::dispatch($exception, $filters);

            throw $exception;
        }

        MyApprovalsListedActionEvent::dispatch($filters);

        return $approvals;
    }
}
