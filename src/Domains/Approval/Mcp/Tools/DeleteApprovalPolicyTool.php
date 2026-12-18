<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Guardian\Domains\Approval\Mcp\Requests\DeleteApprovalPolicyMcpRequest;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Delete an approval policy. Needs guardian.approval-policies.manage.')]
final class DeleteApprovalPolicyTool extends Tool
{
    public function handle(DeleteApprovalPolicyMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'policy' => $schema->string()->description('The policy id.')->required(),
        ];
    }
}
