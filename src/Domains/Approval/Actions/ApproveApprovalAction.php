<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalAnswer;
use RefactorCircus\Guardian\Domains\Approval\Data\ApproveApprovalData;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalEventType;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalStatus;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalApprovedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalApprovingActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalApprovingFailedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\ApprovalFailedException;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalCodes;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalGuards;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalLimits;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalMethods;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalTrail;
use RefactorCircus\Guardian\Domains\Approval\Support\ApprovalPayload;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * The holder answers a pending approval with its method's proof (criteria
 * 3, 12 to 16): a code compared in constant time, or a passkey assertion
 * over the approval's binding. A wrong answer counts against the
 * approval's attempts and the holder's hourly failures; the last allowed
 * wrong answer denies it. A right one approves it for one use before it
 * expires; the action itself runs only when it is consumed.
 */
final class ApproveApprovalAction extends Action
{
    public function __construct(
        private readonly ApprovalMethods $methods,
        private readonly ApprovalCodes $codes,
        private readonly ApprovalGuards $guards,
        private readonly ApprovalLimits $limits,
        private readonly ApprovalTrail $trail,
    ) {}

    /**
     * @throws ApprovalFailedException
     */
    protected function handle(Authenticatable $holder, ApprovalModel $approval, ApproveApprovalData $data): ApprovalModel
    {
        ApprovalApprovingActionEvent::dispatch($approval);

        try {
            $this->guards->ensurePending($approval);
            $this->limits->ensureCanAttempt($approval->holder_id);

            $method = $approval->method === null ? null : $this->methods->get($approval->method);
            $proved = $method !== null && $method->verify($approval, $holder, new ApprovalAnswer(code: $data->code, assertion: $data->assertion));

            if (! $proved) {
                $this->wrong($approval, $holder, $data);
            }

            $approved = DB::transaction(function () use ($approval, $holder): bool {
                $updated = ApprovalModel::query()->whereKey($approval->id)->where('status', ApprovalStatus::Pending->value)
                    ->update(['status' => ApprovalStatus::Approved->value, 'approved_at' => now(), 'approved_method' => $approval->method, 'updated_at' => now()]);

                if ($updated !== 1) {
                    return false;
                }

                $approval->refresh();
                $this->codes->forget($approval);
                $this->trail->record($approval, ApprovalEventType::Approved, $holder);

                return true;
            });

            if (! $approved) {
                throw ApprovalFailedException::invalid(__('guardian::guardian.approval_not_pending'), ApprovalPayload::of($approval->refresh()));
            }
        } catch (Throwable $exception) {
            ApprovalApprovingFailedActionEvent::dispatch($exception, $approval);

            throw $exception;
        }

        ApprovalApprovedActionEvent::dispatch($approval);

        return $approval;
    }

    /**
     * Count a wrong answer, denying the approval at its last allowed one.
     *
     * @throws ApprovalFailedException
     */
    private function wrong(ApprovalModel $approval, Authenticatable $holder, ApproveApprovalData $data): never
    {
        $this->limits->failed($approval->holder_id);

        $denied = DB::transaction(function () use ($approval, $holder): bool {
            ApprovalModel::query()->whereKey($approval->id)->increment('attempts');
            $approval->refresh();
            $this->trail->record($approval, ApprovalEventType::WrongCode, $holder, ['attempt' => $approval->attempts]);

            if ($approval->attempts < $approval->max_attempts) {
                return false;
            }

            $approval->forceFill(['status' => ApprovalStatus::Denied, 'ended_at' => now(), 'end_reason' => 'too_many_attempts'])->save();
            $this->codes->forget($approval);
            $this->trail->record($approval, ApprovalEventType::Denied, null, ['reason' => 'too_many_attempts']);

            return true;
        });

        throw ApprovalFailedException::invalid(match (true) {
            $denied => __('guardian::guardian.approval_too_many_attempts'),
            $data->code !== null => __('guardian::guardian.approval_wrong_code'),
            default => __('guardian::guardian.approval_not_proved'),
        }, ApprovalPayload::of($approval));
    }
}
