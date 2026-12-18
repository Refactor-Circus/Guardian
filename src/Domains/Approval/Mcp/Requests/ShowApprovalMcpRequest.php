<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Mcp\Requests;

use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Guardian\Domains\Approval\Actions\ShowApprovalAction;
use RefactorCircus\Guardian\Domains\Approval\Concerns\NamesApprovals;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalResource;
use RefactorCircus\Guardian\Mcp\Requests\Request;

final class ShowApprovalMcpRequest extends Request
{
    use NamesApprovals;

    protected function self(): ?Model
    {
        return $this->holdsNamedApproval() ? $this->actor() : null;
    }

    protected function rules(): array
    {
        return ['approval' => ['required', 'string']];
    }

    protected function handle(array $validated): ResponseFactory
    {
        return (new ApprovalResource(app(ShowApprovalAction::class)->execute($this->approval())))->toStructuredResponse();
    }

    protected function argument(string $key): mixed
    {
        return $this->get($key);
    }
}
