<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Guardian\Domains\Approval\Mcp\Requests\SendApprovalChallengeMcpRequest;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalChallengeResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Send the code for one of the signed-in user\'s own pending approvals again, or by another method they can use (email, sms, totp). Resends are limited and spaced.')]
final class SendApprovalChallengeTool extends Tool
{
    public function handle(SendApprovalChallengeMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'approval' => $schema->string()->description('The approval id.')->required(),
            'method' => $schema->string()->description('The method to switch to; omit to send the same one again.'),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ApprovalChallengeResource::structuredSchema($schema);
    }
}
