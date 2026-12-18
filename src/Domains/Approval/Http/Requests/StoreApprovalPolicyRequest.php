<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Guardian\Domains\Approval\Actions\CreateApprovalPolicyAction;
use RefactorCircus\Guardian\Domains\Approval\Concerns\NamesApprovalPolicies;
use RefactorCircus\Guardian\Domains\Approval\Data\CreateApprovalPolicyData;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalPolicyResource;
use RefactorCircus\Guardian\Http\Requests\Request;

final class StoreApprovalPolicyRequest extends Request
{
    use NamesApprovalPolicies;

    public function rules(): array
    {
        return CreateApprovalPolicyData::rules();
    }

    public function persist(): JsonResponse
    {
        $policy = app(CreateApprovalPolicyAction::class)->execute(CreateApprovalPolicyData::fromValidated($this->validated()));

        return (new ApprovalPolicyResource($policy))->response()->setStatusCode(201);
    }

    protected function argument(string $key): mixed
    {
        return $this->route($key) ?? $this->input($key);
    }
}
