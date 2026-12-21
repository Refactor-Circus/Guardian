<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Guardian\Domains\Approval\Actions\ListApprovalsAction;
use RefactorCircus\Guardian\Domains\Approval\Concerns\NamesApprovals;
use RefactorCircus\Guardian\Domains\Approval\Data\ListApprovalsData;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalResource;
use RefactorCircus\Guardian\Mcp\Requests\Request;

final class ListApprovalsMcpRequest extends Request
{
    use NamesApprovals;

    protected function rules(): array
    {
        return ListApprovalsData::rules();
    }

    protected function handle(array $validated): ResponseFactory
    {
        return ApprovalResource::collection(app(ListApprovalsAction::class)->execute(ListApprovalsData::fromValidated($validated)))->toStructuredResponse();
    }

    protected function argument(string $key): mixed
    {
        return $this->get($key);
    }
}
