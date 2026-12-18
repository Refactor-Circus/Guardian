<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Services;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use RefactorCircus\Guardian\Domains\Approval\Actions\ApproveApprovalAction;
use RefactorCircus\Guardian\Domains\Approval\Actions\CancelApprovalAction;
use RefactorCircus\Guardian\Domains\Approval\Actions\CompleteWithoutApprovalAction;
use RefactorCircus\Guardian\Domains\Approval\Actions\ConsumeApprovalAction;
use RefactorCircus\Guardian\Domains\Approval\Actions\RecordApprovalOutcomeAction;
use RefactorCircus\Guardian\Domains\Approval\Actions\RequestApprovalAction;
use RefactorCircus\Guardian\Domains\Approval\Actions\SendApprovalChallengeAction;
use RefactorCircus\Guardian\Domains\Approval\Contracts\ApprovalDefinition;
use RefactorCircus\Guardian\Domains\Approval\Contracts\ApprovalRequirement;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalAnswer;
use RefactorCircus\Guardian\Domains\Approval\Data\ApproveApprovalData;
use RefactorCircus\Guardian\Domains\Approval\Data\CancelApprovalData;
use RefactorCircus\Guardian\Domains\Approval\Data\CompleteWithoutApprovalData;
use RefactorCircus\Guardian\Domains\Approval\Data\ConsumeApprovalData;
use RefactorCircus\Guardian\Domains\Approval\Data\PendingApproval;
use RefactorCircus\Guardian\Domains\Approval\Data\RecordApprovalOutcomeData;
use RefactorCircus\Guardian\Domains\Approval\Data\RequestApprovalData;
use RefactorCircus\Guardian\Domains\Approval\Data\SendApprovalChallengeData;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalMode;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalStatus;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\ApprovalException;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\ApprovalFailedException;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\ApprovalRequiredException;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalConsentModel;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Guardian\Domains\Approval\Support\ApprovalBinding;
use RefactorCircus\Guardian\Domains\Approval\Support\ApprovalPayload;
use RefactorCircus\Guardian\Domains\Approval\Support\ApprovalSettings;
use RefactorCircus\Guardian\Domains\TwoFactor\Support\UserKeys;
use RefactorCircus\Keystone\Authorization\Contracts\Permissions;
use Throwable;

/**
 * The approval gate (D-001, criteria 1 to 7, 19 to 21): decides whether a
 * protected action runs now, waits for its holder, or is refused. In
 * order: the definition must be registered; the kill switch or an `off`
 * requirement runs it untouched; staff with `guardian.approvals.bypass`
 * acting for someone else run it, recorded as bypassed; a holder who opted
 * out (under `optional_opt_out`, with opt-outs on and the current notice
 * accepted) runs it, recorded as skipped; otherwise the caller's answer is
 * checked against an approval bound to this exact action, or one is asked
 * for.
 *
 * Running is three steps, never one transaction: the approval is used (or
 * the bypass or skip recorded) and committed; the work runs, outside any
 * transaction Guardian opens, so its side effects (a payment provider's
 * call, a message) are never "undone" by a rollback that leaves the
 * approval reusable; then the outcome, `completed` or `work_failed`, is
 * recorded. A failed run leaves the approval used: it is never replayed.
 * Callers that want their own database writes atomic wrap them in their own
 * transaction inside the work, and call `run()` outside theirs (a 403 asking
 * for approval would otherwise roll back the approval it asked for).
 */
final class ApprovalGate
{
    public function __construct(
        private readonly ApprovalDefinitions $definitions,
        private readonly ApprovalRequirement $requirement,
        private readonly ApprovalSettings $settings,
        private readonly ApprovalChallenges $challenges,
        private readonly ApprovalGuards $guards,
    ) {}

    /**
     * @template TResult
     *
     * @param  array<string, mixed>  $parameters
     * @param  Closure(): TResult  $work
     * @return TResult
     *
     * @throws ApprovalException
     */
    public function run(string $action, Authenticatable $holder, array $parameters, Closure $work, ?ApprovalAnswer $answer = null, ?Authenticatable $actor = null): mixed
    {
        $approval = $this->decide($action, $holder, $parameters, $answer, $actor);

        if ($approval === null) {
            return $work();
        }

        try {
            $result = $work();
        } catch (Throwable $exception) {
            $this->recordOutcome($approval, new RecordApprovalOutcomeData(RecordApprovalOutcomeData::WORK_FAILED, $exception::class));

            throw $exception;
        }

        $this->recordOutcome($approval, new RecordApprovalOutcomeData(RecordApprovalOutcomeData::COMPLETED));

        return $result;
    }

    /**
     * The approval the action may run under, already used and committed (or
     * the bypass or skip already recorded), or null when it runs ungated
     * (the kill switch or an `off` requirement). The caller runs the work
     * next and records its outcome.
     *
     * @param  array<string, mixed>  $parameters
     *
     * @throws ApprovalException
     */
    public function decide(string $action, Authenticatable $holder, array $parameters, ?ApprovalAnswer $answer = null, ?Authenticatable $actor = null): ?ApprovalModel
    {
        $definition = $this->definitions->get($action);

        if (! $this->settings->enabled()) {
            return null;
        }

        $rule = $this->requirement->for($holder, $definition);

        if ($rule->mode === ApprovalMode::Off) {
            return null;
        }

        $holderKey = (string) UserKeys::of($holder);
        $actorKey = $actor === null ? $holderKey : (string) UserKeys::of($actor);
        $title = $definition->title();
        $summary = $definition->summary($parameters);
        $binding = ApprovalBinding::of($action, $holderKey, $title, $summary, $parameters);

        if ($actor !== null && $actorKey !== $holderKey && $definition->allowsStaffBypass() && $this->mayBypass($actor)) {
            return app(CompleteWithoutApprovalAction::class)->execute($holder, new CompleteWithoutApprovalData($action, $title, $summary, $binding, ApprovalStatus::Bypassed), $actor);
        }

        $consent = $actorKey === $holderKey && $rule->mode === ApprovalMode::OptionalOptOut ? $this->consent($definition, $holderKey) : null;

        if ($consent !== null) {
            return app(CompleteWithoutApprovalAction::class)->execute($holder, new CompleteWithoutApprovalData($action, $title, $summary, $binding, ApprovalStatus::Skipped, $consent->id, $consent->notice_version), $holder);
        }

        $answer ??= new ApprovalAnswer;

        if ($answer->approvalId === null) {
            $this->ask($holder, $actor, $definition, $binding, $title, $summary, $answer, $actorKey !== $holderKey);
        }

        $approval = ApprovalModel::query()->heldBy($holderKey)->where('action', $action)->whereKey($answer->approvalId)->first()
            ?? throw ApprovalFailedException::invalid(__('guardian::guardian.approval_not_found'));

        $this->guards->ensureLive($approval);

        if (! hash_equals($approval->binding, $binding)) {
            app(CancelApprovalAction::class)->execute($approval, new CancelApprovalData(CancelApprovalData::PARAMETERS_CHANGED), $actor ?? $holder);

            throw ApprovalFailedException::invalid(__('guardian::guardian.approval_changed'), ApprovalPayload::of($approval));
        }

        if ($approval->status === ApprovalStatus::Pending) {
            if (! $answer->answers()) {
                $pending = $answer->resend || $answer->method !== null
                    ? app(SendApprovalChallengeAction::class)->execute($holder, $approval, new SendApprovalChallengeData($answer->method))
                    : new PendingApproval($approval, $this->challenges->reissue($approval, $holder, $definition), array_keys($this->challenges->candidates($holder, $definition)));

                throw $this->required($pending, $actorKey !== $holderKey);
            }

            app(ApproveApprovalAction::class)->execute($holder, $approval, new ApproveApprovalData($answer->code, $answer->assertion));
        }

        return app(ConsumeApprovalAction::class)->execute($approval, new ConsumeApprovalData($binding));
    }

    /**
     * Ask for an approval of this exact action (reusing one already waiting
     * for it) and answer that it is required.
     *
     * @param  array<string, string>  $summary
     *
     * @throws ApprovalException
     */
    private function ask(Authenticatable $holder, ?Authenticatable $actor, ApprovalDefinition $definition, string $binding, string $title, array $summary, ApprovalAnswer $answer, bool $forSomeoneElse): never
    {
        $waiting = ApprovalModel::query()->heldBy(UserKeys::of($holder))
            ->where('action', $definition->key())
            ->where('binding', $binding)
            ->where('status', ApprovalStatus::Pending->value)
            ->where('expires_at', '>', now())
            ->latest()
            ->first();

        if ($waiting !== null && ! $answer->resend && $answer->method === null) {
            throw $this->required(new PendingApproval($waiting, $this->challenges->reissue($waiting, $holder, $definition), array_keys($this->challenges->candidates($holder, $definition))), $forSomeoneElse);
        }

        $pending = $waiting !== null
            ? app(SendApprovalChallengeAction::class)->execute($holder, $waiting, new SendApprovalChallengeData($answer->method))
            : app(RequestApprovalAction::class)->execute($holder, new RequestApprovalData($definition->key(), $title, $summary, $binding, $answer->method), $actor);

        throw $this->required($pending, $forSomeoneElse);
    }

    /**
     * Record how the work went. A failure to record it is reported, never
     * thrown: the work already ran, and its result or its own exception is
     * what the caller must see.
     */
    private function recordOutcome(ApprovalModel $approval, RecordApprovalOutcomeData $data): void
    {
        try {
            app(RecordApprovalOutcomeAction::class)->execute($approval, $data);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function required(PendingApproval $pending, bool $forSomeoneElse): ApprovalRequiredException
    {
        $approval = $pending->approval;
        $detail = match (true) {
            $forSomeoneElse => __('guardian::guardian.approval_required_elsewhere'),
            $approval->destination_masked !== null => __('guardian::guardian.approval_required_code', ['destination' => $approval->destination_masked]),
            $approval->method === 'totp' => __('guardian::guardian.approval_required_totp'),
            $approval->method === 'passkey' => __('guardian::guardian.approval_required_passkey'),
            default => __('guardian::guardian.approval_required_other'),
        };

        return ApprovalRequiredException::for(ApprovalPayload::of($approval, $pending->methods, $pending->challenge->passkeyOptions), $detail);
    }

    /**
     * The holder's current opt-out of this action, when opt-outs are on and
     * the definition offers one with the notice they accepted.
     */
    private function consent(ApprovalDefinition $definition, string $holder): ?ApprovalConsentModel
    {
        $notice = $definition->optOutNotice();

        if ($notice === null || ! $this->settings->optOutsEnabled()) {
            return null;
        }

        return ApprovalConsentModel::query()->activeFor($holder)
            ->where('action', $definition->key())
            ->where('notice_version', $notice->version)
            ->latest('accepted_at')
            ->first();
    }

    /**
     * Staff bypass is read from the role store whether or not Guardian's
     * own route authorization is on (W-4): it is never granted by default.
     */
    private function mayBypass(Authenticatable $actor): bool
    {
        return app()->bound(Permissions::class) && app(Permissions::class)->allows($actor, 'guardian.approvals.bypass');
    }
}
