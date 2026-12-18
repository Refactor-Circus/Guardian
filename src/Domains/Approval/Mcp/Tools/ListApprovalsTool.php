<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Guardian\Domains\Approval\Data\ListApprovalsData;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalStatus;
use RefactorCircus\Guardian\Domains\Approval\Mcp\Requests\ListApprovalsMcpRequest;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('List every holder\'s action approvals, newest first, by status, action key or holder. Needs guardian.approvals.view.')]
final class ListApprovalsTool extends Tool
{
    public function handle(ListApprovalsMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'status' => $schema->string()->enum(ApprovalStatus::values())->description('Only approvals in this status.'),
            'action' => $schema->string()->description('Only approvals of this action key.'),
            'holder' => $schema->string()->description('Only approvals this user (by key) holds.'),
        ] + ListApprovalsData::pagination()->schema($schema);
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ApprovalResource::collectionSchema($schema, ListApprovalsData::pagination());
    }
}
