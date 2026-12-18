<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Guardian\Domains\Approval\Mcp\Requests\CancelApprovalMcpRequest;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Cancel an approval the signed-in user holds or asked for, before it is used.')]
final class CancelApprovalTool extends Tool
{
    public function handle(CancelApprovalMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'approval' => $schema->string()->description('The approval id.')->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ApprovalResource::structuredSchema($schema);
    }
}
