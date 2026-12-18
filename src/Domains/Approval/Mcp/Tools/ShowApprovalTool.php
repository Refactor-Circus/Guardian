<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Guardian\Domains\Approval\Mcp\Requests\ShowApprovalMcpRequest;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Show one action approval with its trail. Needs guardian.approvals.view, unless it is the caller\'s own.')]
final class ShowApprovalTool extends Tool
{
    public function handle(ShowApprovalMcpRequest $request): Response|ResponseFactory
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
