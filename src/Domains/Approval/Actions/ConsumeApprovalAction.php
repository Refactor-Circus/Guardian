<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Actions;

use Illuminate\Support\Facades\DB;
use RefactorCircus\Guardian\Domains\Approval\Data\ConsumeApprovalData;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalEventType;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalStatus;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalConsumedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalConsumingActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalConsumingFailedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\ApprovalFailedException;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalTrail;
use RefactorCircus\Guardian\Domains\Approval\Support\ApprovalPayload;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Use an approved approval, once (criteria 3 and 6, D-004): one
 * conditional update moves it from approved to consumed only while its
 * binding still matches and it has not expired, in a short transaction of
 * its own that commits before the action's work runs. Two callers racing
 * get one consumed approval; the other is refused. The work runs after,
 * outside any transaction of Guardian's, and its outcome is recorded by
 * RecordApprovalOutcomeAction. Called by the gate.
 */
final class ConsumeApprovalAction extends Action
{
    public function __construct(private readonly ApprovalTrail $trail) {}

    /**
     * @throws ApprovalFailedException when it was used, changed or ran out meanwhile
     */
    protected function handle(ApprovalModel $approval, ConsumeApprovalData $data): ApprovalModel
    {
        ApprovalConsumingActionEvent::dispatch($approval);

        try {
            DB::transaction(function () use ($approval, $data): void {
                $updated = ApprovalModel::query()->whereKey($approval->id)
                    ->where('status', ApprovalStatus::Approved->value)
                    ->where('binding', $data->binding)
                    ->where('expires_at', '>', now())
                    ->update(['status' => ApprovalStatus::Consumed->value, 'consumed_at' => now(), 'ended_at' => now(), 'updated_at' => now()]);

                if ($updated !== 1) {
                    throw ApprovalFailedException::invalid(__('guardian::guardian.approval_used'), ApprovalPayload::of($approval->refresh()));
                }

                $this->trail->record($approval->refresh(), ApprovalEventType::Consumed);
            });
        } catch (Throwable $exception) {
            ApprovalConsumingFailedActionEvent::dispatch($exception, $approval);

            throw $exception;
        }

        ApprovalConsumedActionEvent::dispatch($approval);

        return $approval;
    }
}
