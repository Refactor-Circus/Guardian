<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Mcp\Requests;

use Laravel\Mcp\Response;
use RefactorCircus\Guardian\Domains\Approval\Actions\DeleteApprovalPolicyAction;
use RefactorCircus\Guardian\Domains\Approval\Concerns\NamesApprovalPolicies;
use RefactorCircus\Guardian\Mcp\Requests\Request;

final class DeleteApprovalPolicyMcpRequest extends Request
{
    use NamesApprovalPolicies;

    protected function rules(): array
    {
        return ['policy' => ['required', 'string']];
    }

    protected function handle(array $validated): Response
    {
        app(DeleteApprovalPolicyAction::class)->execute($this->policy());

        return Response::text('Approval policy deleted.');
    }

    protected function argument(string $key): mixed
    {
        return $this->get($key);
    }
}
