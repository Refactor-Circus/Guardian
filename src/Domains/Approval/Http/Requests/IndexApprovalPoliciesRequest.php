<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Guardian\Domains\Approval\Actions\ListApprovalPoliciesAction;
use RefactorCircus\Guardian\Domains\Approval\Concerns\NamesApprovalPolicies;
use RefactorCircus\Guardian\Domains\Approval\Data\ListApprovalPoliciesData;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalPolicyResource;
use RefactorCircus\Guardian\Http\Requests\Request;

final class IndexApprovalPoliciesRequest extends Request
{
    use NamesApprovalPolicies;

    public function rules(): array
    {
        return ListApprovalPoliciesData::rules();
    }

    public function persist(): JsonResponse
    {
        return ApprovalPolicyResource::collection(app(ListApprovalPoliciesAction::class)->execute(ListApprovalPoliciesData::fromValidated($this->validated())))->response();
    }

    protected function argument(string $key): mixed
    {
        return $this->route($key) ?? $this->input($key);
    }
}
