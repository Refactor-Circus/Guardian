<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Guardian\Domains\Approval\Mcp\Requests\ListApprovalOptOutsMcpRequest;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalOptOutResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('List the actions the signed-in user opted out of approving, with the notice version accepted. Opting out is done by the user themselves, in the app.')]
final class ListApprovalOptOutsTool extends Tool
{
    public function handle(ListApprovalOptOutsMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ApprovalOptOutResource::collectionSchema($schema);
    }
}
