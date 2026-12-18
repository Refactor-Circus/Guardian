<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Actions;

use Closure;
use Illuminate\Support\Facades\DB;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalOutcome;
use RefactorCircus\Guardian\Domains\Approval\Data\ConsumeApprovalData;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalEventType;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalStatus;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalConsumedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalConsumingActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\ApprovalFailedException;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalTrail;
use RefactorCircus\Guardian\Domains\Approval\Support\ApprovalPayload;
use RefactorCircus\Keystone\Actions\Action;

/**
 * Use an approved approval to run its action (criteria 3 and 6, D-004):
 * one conditional update moves it from approved to consumed only while
 * its binding still matches and it has not expired, and the action's work
 * runs in the same transaction. Two callers racing get one run; if the
 * work throws, the approval stays approved. Called by the gate.
 */
final class ConsumeApprovalAction extends Action
{
    public function __construct(private readonly ApprovalTrail $trail) {}

    /**
     * @throws ApprovalFailedException when it was used, changed or ran out meanwhile
     */
    protected function handle(ApprovalModel $approval, ConsumeApprovalData $data, Closure $work): ApprovalOutcome
    {
        ApprovalConsumingActionEvent::dispatch($approval);

        $result = DB::transaction(function () use ($approval, $data, $work): mixed {
            $updated = ApprovalModel::query()->whereKey($approval->id)
                ->where('status', ApprovalStatus::Approved->value)
                ->where('binding', $data->binding)
                ->where('expires_at', '>', now())
                ->update(['status' => ApprovalStatus::Consumed->value, 'consumed_at' => now(), 'ended_at' => now(), 'updated_at' => now()]);

            if ($updated !== 1) {
                throw ApprovalFailedException::invalid(__('guardian::guardian.approval_used'), ApprovalPayload::of($approval->refresh()));
            }

            $approval->refresh();
            $result = $work();
            $this->trail->record($approval, ApprovalEventType::Consumed);

            return $result;
        });

        ApprovalConsumedActionEvent::dispatch($approval);

        return new ApprovalOutcome($approval, $result);
    }
}
