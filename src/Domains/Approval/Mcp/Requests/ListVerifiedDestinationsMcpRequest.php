<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Guardian\Domains\Approval\Actions\ListVerifiedDestinationsAction;
use RefactorCircus\Guardian\Domains\Approval\Concerns\NamesOwnApprovalSettings;
use RefactorCircus\Guardian\Domains\Approval\Resources\VerifiedDestinationResource;
use RefactorCircus\Guardian\Mcp\Requests\Request;

final class ListVerifiedDestinationsMcpRequest extends Request
{
    use NamesOwnApprovalSettings;

    protected function rules(): array
    {
        return [];
    }

    protected function handle(array $validated): ResponseFactory
    {
        return VerifiedDestinationResource::collection(app(ListVerifiedDestinationsAction::class)->execute($this->actorKey()))->toStructuredResponse();
    }

    protected function argument(string $key): mixed
    {
        return $this->get($key);
    }
}
