<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Mcp\Requests;

use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Guardian\Domains\Approval\Actions\CancelApprovalAction;
use RefactorCircus\Guardian\Domains\Approval\Concerns\NamesApprovals;
use RefactorCircus\Guardian\Domains\Approval\Data\CancelApprovalData;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalResource;
use RefactorCircus\Guardian\Mcp\Requests\Request;

final class CancelApprovalMcpRequest extends Request
{
    use NamesApprovals;

    protected function self(): ?Model
    {
        return $this->actor();
    }

    protected function rules(): array
    {
        return ['approval' => ['required', 'string']];
    }

    protected function handle(array $validated): ResponseFactory
    {
        return (new ApprovalResource(app(CancelApprovalAction::class)->execute($this->approvalHeldOrAsked(), new CancelApprovalData, $this->holder())))->toStructuredResponse();
    }

    protected function argument(string $key): mixed
    {
        return $this->get($key);
    }
}
