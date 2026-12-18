<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Guardian\Domains\Approval\Actions\DeleteApprovalPolicyAction;
use RefactorCircus\Guardian\Domains\Approval\Concerns\NamesApprovalPolicies;
use RefactorCircus\Guardian\Http\Requests\Request;

final class DestroyApprovalPolicyRequest extends Request
{
    use NamesApprovalPolicies;

    public function rules(): array
    {
        return [];
    }

    public function persist(): JsonResponse
    {
        app(DeleteApprovalPolicyAction::class)->execute($this->policy());

        return new JsonResponse(null, 204);
    }

    protected function argument(string $key): mixed
    {
        return $this->route($key) ?? $this->input($key);
    }
}
