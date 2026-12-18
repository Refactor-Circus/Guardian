<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Guardian\Domains\Approval\Mcp\Requests\RevokeApprovalOptOutMcpRequest;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalOptOutResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Revoke the signed-in user\'s opt-out of an action: it needs their approval again from the next call.')]
final class RevokeApprovalOptOutTool extends Tool
{
    public function handle(RevokeApprovalOptOutMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'action' => $schema->string()->description('The action key.')->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ApprovalOptOutResource::structuredSchema($schema);
    }
}
