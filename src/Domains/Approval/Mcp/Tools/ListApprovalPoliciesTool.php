<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Guardian\Domains\Approval\Data\ListApprovalPoliciesData;
use RefactorCircus\Guardian\Domains\Approval\Mcp\Requests\ListApprovalPoliciesMcpRequest;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalPolicyResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('List the approval policies, oldest first; with action, that action\'s and the * ones. Needs guardian.approval-policies.manage.')]
final class ListApprovalPoliciesTool extends Tool
{
    public function handle(ListApprovalPoliciesMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'action' => $schema->string()->description('Only policies for this action key (and *).'),
        ] + ListApprovalPoliciesData::pagination()->schema($schema);
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ApprovalPolicyResource::collectionSchema($schema, ListApprovalPoliciesData::pagination());
    }
}
