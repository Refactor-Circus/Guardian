<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalMode;
use RefactorCircus\Guardian\Domains\Approval\Mcp\Requests\CreateApprovalPolicyMcpRequest;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalPolicyResource;
use RefactorCircus\Guardian\Mcp\Concerns\DescribesScope;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Make an approval policy: for one action key or * (every action), covering everyone (no scope, no role), a role\'s holders, a scope\'s members (and below), or a role within a scope; mode required, optional_opt_out or off; and the weakest method that may approve. Of several matching policies the most restrictive wins. Needs guardian.approval-policies.manage.')]
final class CreateApprovalPolicyTool extends Tool
{
    use DescribesScope;

    public function handle(CreateApprovalPolicyMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return $this->scopeSchema($schema, 'The scope whose members it covers; omit both for any.') + [
            'action' => $schema->string()->description('The action key, or * (default) for every action.'),
            'role' => $schema->string()->description('The role slug whose holders it covers.'),
            'mode' => $schema->string()->enum(ApprovalMode::values())->description('required, optional_opt_out (holders may opt out) or off.')->required(),
            'min_method' => $schema->string()->enum(['passkey', 'totp', 'email', 'sms'])->description('The weakest method that may approve; omit for any.'),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ApprovalPolicyResource::structuredSchema($schema);
    }
}
