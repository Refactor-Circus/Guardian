<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Mcp\Requests;

use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Guardian\Domains\Approval\Actions\DenyApprovalAction;
use RefactorCircus\Guardian\Domains\Approval\Concerns\NamesApprovals;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalResource;
use RefactorCircus\Guardian\Mcp\Requests\Request;

final class DenyApprovalMcpRequest extends Request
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
        return (new ApprovalResource(app(DenyApprovalAction::class)->execute($this->holder(), $this->ownApproval())))->toStructuredResponse();
    }

    protected function argument(string $key): mixed
    {
        return $this->get($key);
    }
}
