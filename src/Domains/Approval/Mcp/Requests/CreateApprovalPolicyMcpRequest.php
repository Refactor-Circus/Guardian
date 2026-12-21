<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Guardian\Domains\Approval\Actions\CreateApprovalPolicyAction;
use RefactorCircus\Guardian\Domains\Approval\Concerns\NamesApprovalPolicies;
use RefactorCircus\Guardian\Domains\Approval\Data\CreateApprovalPolicyData;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalPolicyResource;
use RefactorCircus\Guardian\Mcp\Requests\Request;

final class CreateApprovalPolicyMcpRequest extends Request
{
    use NamesApprovalPolicies;

    protected function rules(): array
    {
        return CreateApprovalPolicyData::rules();
    }

    protected function handle(array $validated): ResponseFactory
    {
        return (new ApprovalPolicyResource(app(CreateApprovalPolicyAction::class)->execute(CreateApprovalPolicyData::fromValidated($validated))))->toStructuredResponse();
    }

    protected function argument(string $key): mixed
    {
        return $this->get($key);
    }
}
