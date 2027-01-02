<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use RefactorCircus\Guardian\Domains\Approval\Data\CompleteWithoutApprovalData;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalEventType;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalStatus;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalCompletedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalCompletingActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalCompletingFailedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalTrail;
use RefactorCircus\Guardian\Domains\TwoFactor\Support\UserKeys;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Run a protected action without its holder's approval, and say so
 * (criteria 19 to 21): `bypassed` when staff with
 * `guardian.approvals.bypass` act for another user, `skipped` when the
 * holder opted out (with the consent and notice version). The record, its
 * trail entry and the security log entry commit in one short transaction
 * before the action's work runs, outside any transaction of Guardian's;
 * RecordApprovalOutcomeAction records how the work went. Called by the
 * gate.
 */
final class CompleteWithoutApprovalAction extends Action
{
    public function __construct(private readonly ApprovalTrail $trail) {}

    protected function handle(Authenticatable $holder, CompleteWithoutApprovalData $data, ?Authenticatable $actor = null): ApprovalModel
    {
        ApprovalCompletingActionEvent::dispatch($data);

        try {
            $approval = DB::transaction(function () use ($holder, $data, $actor): ApprovalModel {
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

                return $approval;
            });
        } catch (Throwable $exception) {
            ApprovalCompletingFailedActionEvent::dispatch($exception, $data);

            throw $exception;
        }

        ApprovalCompletedActionEvent::dispatch($approval);

        return $approval;
    }
}
