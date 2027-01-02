<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use RefactorCircus\Guardian\Domains\Approval\Data\PendingApproval;
use RefactorCircus\Guardian\Domains\Approval\Data\SendApprovalChallengeData;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalEventType;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalChallengeSendingActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalChallengeSendingFailedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalChallengeSentActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\ApprovalFailedException;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalChallenges;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalDefinitions;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalGuards;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalTrail;
use RefactorCircus\Guardian\Domains\Approval\Support\ApprovalPayload;
use RefactorCircus\Guardian\Domains\Approval\Support\ApprovalSettings;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Send a pending approval's challenge again, or by another usable method
 * (criterion 15): at most `guardian.approvals.resend.limit` sends, at least
 * `resend.interval_seconds` apart for the same method. A passkey challenge
 * is only reissued, so it is not counted against the interval.
 */
final class SendApprovalChallengeAction extends Action
{
    public function __construct(
        private readonly ApprovalDefinitions $definitions,
        private readonly ApprovalChallenges $challenges,
        private readonly ApprovalGuards $guards,
        private readonly ApprovalSettings $settings,
        private readonly ApprovalTrail $trail,
    ) {}

    /**
     * @throws ApprovalFailedException
     */
    protected function handle(Authenticatable $holder, ApprovalModel $approval, SendApprovalChallengeData $data = new SendApprovalChallengeData): PendingApproval
    {
        ApprovalChallengeSendingActionEvent::dispatch($approval);

        try {
            $this->guards->ensurePending($approval);

            $method = $data->method ?? $approval->method;
            $resending = $method === $approval->method && $method !== 'passkey' && $method !== 'totp';

            if ($resending && $approval->sends >= $this->settings->resendLimit()) {
                throw ApprovalFailedException::invalid(__('guardian::guardian.approval_resend_limit'), ApprovalPayload::of($approval));
            }

            $wait = $approval->last_sent_at === null ? 0 : $this->settings->resendInterval() - (int) $approval->last_sent_at->diffInSeconds(now(), true);

            if ($resending && $wait > 0) {
                DB::transaction(fn () => $this->trail->record($approval, ApprovalEventType::RateLimited, null, ['retry_after' => $wait]));

                throw ApprovalFailedException::rateLimited(__('guardian::guardian.approval_rate_limited', ['seconds' => $wait]), $wait, ApprovalPayload::of($approval));
            }

            [$challenge, $methods] = $this->challenges->start($approval, $holder, $this->definitions->get($approval->action), $method);

            $pending = new PendingApproval($approval, $challenge, $methods);
        } catch (Throwable $exception) {
            ApprovalChallengeSendingFailedActionEvent::dispatch($exception, $approval);

            throw $exception;
        }

        ApprovalChallengeSentActionEvent::dispatch($approval);

        return $pending;
    }
}
