<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Actions;

use Illuminate\Database\Eloquent\Collection;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalOptOutsListedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalOptOutsListingActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalOptOutsListingFailedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalConsentModel;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class ListApprovalOptOutsAction extends Action
{
    /**
     * A user's current opt-outs, newest first (criterion 20).
     *
     * @return Collection<int, ApprovalConsentModel>
     */
    protected function handle(string $user): Collection
    {
        ApprovalOptOutsListingActionEvent::dispatch($user);

        try {
            $consents = ApprovalConsentModel::query()->activeFor($user)->latest('accepted_at')->latest('id')->get();
        } catch (Throwable $exception) {
            ApprovalOptOutsListingFailedActionEvent::dispatch($exception, $user);

            throw $exception;
        }

        ApprovalOptOutsListedActionEvent::dispatch($user);

        return $consents;
    }
}
