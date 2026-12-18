<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Mcp\Requests;

use Laravel\Mcp\Response;
use RefactorCircus\Guardian\Domains\Approval\Actions\RemoveVerifiedDestinationAction;
use RefactorCircus\Guardian\Domains\Approval\Concerns\NamesOwnApprovalSettings;
use RefactorCircus\Guardian\Mcp\Requests\Request;

final class RemoveVerifiedDestinationMcpRequest extends Request
{
    use NamesOwnApprovalSettings;

    protected function rules(): array
    {
        return ['destination' => ['required', 'string']];
    }

    protected function handle(array $validated): Response
    {
        app(RemoveVerifiedDestinationAction::class)->execute($this->destination());

        return Response::text('Destination removed.');
    }

    protected function argument(string $key): mixed
    {
        return $this->get($key);
    }
}
