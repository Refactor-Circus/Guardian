<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Mcp\Requests;

use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Guardian\Domains\Approval\Actions\ListMyApprovalsAction;
use RefactorCircus\Guardian\Domains\Approval\Concerns\NamesApprovals;
use RefactorCircus\Guardian\Domains\Approval\Data\ListMyApprovalsData;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalResource;
use RefactorCircus\Guardian\Mcp\Requests\Request;

final class ListMyApprovalsMcpRequest extends Request
{
    use NamesApprovals;

    protected function self(): ?Model
    {
        return $this->actor();
    }

    protected function rules(): array
    {
        return ListMyApprovalsData::rules();
    }

    protected function handle(array $validated): ResponseFactory
    {
        return ApprovalResource::collection(app(ListMyApprovalsAction::class)->execute($this->actorKey(), ListMyApprovalsData::fromValidated($validated)))->toStructuredResponse();
    }

    protected function argument(string $key): mixed
    {
        return $this->get($key);
    }
}
