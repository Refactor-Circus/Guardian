<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use RefactorCircus\Guardian\Domains\Approval\Data\PendingApproval;
use RefactorCircus\Guardian\Domains\Approval\Data\RequestApprovalData;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalEventType;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalStatus;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalRequestedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalRequestingActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalRequestingFailedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\ApprovalFailedException;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalChallenges;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalDefinitions;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalTrail;
use RefactorCircus\Guardian\Domains\TwoFactor\Support\UserKeys;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Ask a holder to approve an action (criteria 2, 10, 14): the approval is
 * recorded, bound to the action, then its challenge goes out by the
 * holder's preferred usable method. Called by the gate, not a surface.
 */
final class RequestApprovalAction extends Action
{
    public function __construct(
        private readonly ApprovalDefinitions $definitions,
        private readonly ApprovalChallenges $challenges,
        private readonly ApprovalTrail $trail,
    ) {}

    /**
     * @throws ApprovalFailedException when no method can approve, a cap is reached or the send fails
     */
    protected function handle(Authenticatable $holder, RequestApprovalData $data, ?Authenticatable $actor = null): PendingApproval
    {
        ApprovalRequestingActionEvent::dispatch($data);

        try {
            $definition = $this->definitions->get($data->action);
            $policy = $this->challenges->codePolicy($definition);

            $approval = DB::transaction(function () use ($holder, $data, $actor, $policy): ApprovalModel {
                $approval = ApprovalModel::query()->create([
                    'action' => $data->action,
                    'holder_id' => (string) UserKeys::of($holder),
                    'actor_id' => $actor === null ? null : (string) UserKeys::of($actor),
                    'status' => ApprovalStatus::Pending,
                    'binding' => $data->binding,
                    'title' => $data->title,
                    'summary' => $data->summary,
                    'expires_at' => now()->addMinutes($policy->ttlMinutes),
                    'max_attempts' => $policy->maxAttempts,
                ]);

                $this->trail->record($approval, ApprovalEventType::Requested, $actor);

                return $approval;
            });

            [$challenge, $methods] = $this->challenges->start($approval, $holder, $definition, $data->method);

            $pending = new PendingApproval($approval, $challenge, $methods);
        } catch (Throwable $exception) {
            ApprovalRequestingFailedActionEvent::dispatch($exception, $data);

            throw $exception;
        }

        ApprovalRequestedActionEvent::dispatch($approval);

        return $pending;
    }
}
