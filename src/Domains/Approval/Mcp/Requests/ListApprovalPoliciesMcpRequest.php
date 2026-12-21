<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Guardian\Domains\Approval\Actions\ListApprovalPoliciesAction;
use RefactorCircus\Guardian\Domains\Approval\Concerns\NamesApprovalPolicies;
use RefactorCircus\Guardian\Domains\Approval\Data\ListApprovalPoliciesData;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalPolicyResource;
use RefactorCircus\Guardian\Mcp\Requests\Request;

final class ListApprovalPoliciesMcpRequest extends Request
{
    use NamesApprovalPolicies;

    protected function rules(): array
    {
        return ListApprovalPoliciesData::rules();
    }

    protected function handle(array $validated): ResponseFactory
    {
        return ApprovalPolicyResource::collection(app(ListApprovalPoliciesAction::class)->execute(ListApprovalPoliciesData::fromValidated($validated)))->toStructuredResponse();
    }

    protected function argument(string $key): mixed
    {
        return $this->get($key);
    }
}
