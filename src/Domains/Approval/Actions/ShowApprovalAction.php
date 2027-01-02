<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Actions;

use Illuminate\Database\Eloquent\Relations\HasMany;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalShowingActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalShowingFailedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalShownActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class ShowApprovalAction extends Action
{
    /**
     * An approval with its trail, oldest entry first (criteria 22, 23).
     */
    protected function handle(ApprovalModel $approval): ApprovalModel
    {
        ApprovalShowingActionEvent::dispatch($approval);

        try {
            $approval->load(['events' => fn (HasMany $query): HasMany => $query->oldest()->oldest('id')]);
        } catch (Throwable $exception) {
            ApprovalShowingFailedActionEvent::dispatch($exception, $approval);

            throw $exception;
        }

        ApprovalShownActionEvent::dispatch($approval);

        return $approval;
    }
}
