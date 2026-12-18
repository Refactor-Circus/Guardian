<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Guardian\Domains\Approval\Mcp\Requests\ApproveApprovalMcpRequest;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Approve one of the signed-in user\'s own pending approvals with the code they received (email, SMS or authenticator app). Only for the holder\'s own approval, with a code the holder gave; never guess or reuse a code. The protected action runs when its caller retries with approval_id.')]
final class ApproveApprovalTool extends Tool
{
    public function handle(ApproveApprovalMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'approval' => $schema->string()->description('The approval id.')->required(),
            'code' => $schema->string()->description('The code the holder received.')->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ApprovalResource::structuredSchema($schema);
    }
}
