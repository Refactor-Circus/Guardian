<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Actions;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalOutcome;
use RefactorCircus\Guardian\Domains\Approval\Data\CompleteWithoutApprovalData;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalEventType;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalStatus;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalCompletedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalCompletingActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalTrail;
use RefactorCircus\Guardian\Domains\TwoFactor\Support\UserKeys;
use RefactorCircus\Keystone\Actions\Action;

/**
 * Run a protected action without its holder's approval, and say so
 * (criteria 19 to 21): `bypassed` when staff with
 * `guardian.approvals.bypass` act for another user, `skipped` when the
 * holder opted out (with the consent and notice version). The record, its
 * trail entry, the security log entry and the work share one transaction.
 * Called by the gate.
 */
final class CompleteWithoutApprovalAction extends Action
{
    public function __construct(private readonly ApprovalTrail $trail) {}

    protected function handle(Authenticatable $holder, CompleteWithoutApprovalData $data, Closure $work, ?Authenticatable $actor = null): ApprovalOutcome
    {
        ApprovalCompletingActionEvent::dispatch($data);

        [$approval, $result] = DB::transaction(function () use ($holder, $data, $work, $actor): array {
            $approval = ApprovalModel::query()->create([
                'action' => $data->action,
                'holder_id' => (string) UserKeys::of($holder),
                'actor_id' => $actor === null ? null : (string) UserKeys::of($actor),
                'status' => $data->status,
                'binding' => $data->binding,
                'title' => $data->title,
                'summary' => $data->summary,
                'expires_at' => now(),
                'max_attempts' => 0,
                'ended_at' => now(),
                'end_reason' => $data->status->value,
                'consent_id' => $data->consentId,
            ]);

            $this->trail->record(
                $approval,
                $data->status === ApprovalStatus::Bypassed ? ApprovalEventType::Bypassed : ApprovalEventType::Skipped,
                $actor ?? $holder,
                array_filter(['consent_id' => $data->consentId, 'notice_version' => $data->noticeVersion]),
            );

            return [$approval, $work()];
        });

        ApprovalCompletedActionEvent::dispatch($approval);

        return new ApprovalOutcome($approval, $result);
    }
}
