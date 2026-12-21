<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Guardian\Domains\Approval\Actions\ListApprovalOptOutsAction;
use RefactorCircus\Guardian\Domains\Approval\Concerns\NamesOwnApprovalSettings;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalOptOutResource;
use RefactorCircus\Guardian\Mcp\Requests\Request;

final class ListApprovalOptOutsMcpRequest extends Request
{
    use NamesOwnApprovalSettings;

    protected function rules(): array
    {
        return [];
    }

    protected function handle(array $validated): ResponseFactory
    {
        return ApprovalOptOutResource::collection(app(ListApprovalOptOutsAction::class)->execute($this->actorKey()))->toStructuredResponse();
    }

    protected function argument(string $key): mixed
    {
        return $this->get($key);
    }
}
