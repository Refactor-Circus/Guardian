<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Guardian\Domains\Approval\Data\CreateApprovalPolicyData;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalPolicyCreatedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalPolicyCreatingActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalPolicyCreatingFailedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalPolicyModel;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalMethods;
use RefactorCircus\Guardian\Support\Scopes;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class CreateApprovalPolicyAction extends Action
{
    public function __construct(
        private readonly Scopes $scopes,
        private readonly ApprovalMethods $methods,
    ) {}

    /**
     * Make an approval policy (D-002, criterion 8): for an action key or
     * `*`, covering everyone, a role's holders or a scope's members. Its
     * `min_method` must be a registered method.
     *
     * @throws ValidationException
     */
    protected function handle(CreateApprovalPolicyData $data): ApprovalPolicyModel
    {
        ApprovalPolicyCreatingActionEvent::dispatch($data);

        try {
            if ($data->minMethod !== null && ! $this->methods->has($data->minMethod)) {
                throw ValidationException::withMessages(['min_method' => __('guardian::guardian.approval_policy_unknown_method')]);
            }

            $scope = $this->scopes->resolve($data->scopeType, $data->scopeId);

            $policy = DB::transaction(fn (): ApprovalPolicyModel => ApprovalPolicyModel::query()->create([
                'action' => $data->action,
                'scope_type' => $scope?->getMorphClass(),
                'scope_id' => Scopes::key($scope),
                'role' => $data->role,
                'mode' => $data->mode,
                'min_method' => $data->minMethod,
            ]));
        } catch (Throwable $exception) {
            ApprovalPolicyCreatingFailedActionEvent::dispatch($exception, $data);

            throw $exception;
        }

        ApprovalPolicyCreatedActionEvent::dispatch($policy);

        return $policy;
    }
}
