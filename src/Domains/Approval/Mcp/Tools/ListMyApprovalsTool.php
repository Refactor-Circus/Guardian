<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Guardian\Domains\Approval\Data\ListMyApprovalsData;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalStatus;
use RefactorCircus\Guardian\Domains\Approval\Mcp\Requests\ListMyApprovalsMcpRequest;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('List the signed-in user\'s own action approvals, newest first; status pending shows what waits for their approval.')]
final class ListMyApprovalsTool extends Tool
{
    public function handle(ListMyApprovalsMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'status' => $schema->string()->enum(ApprovalStatus::values())->description('Only approvals in this status.'),
        ] + ListMyApprovalsData::pagination()->schema($schema);
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ApprovalResource::collectionSchema($schema, ListMyApprovalsData::pagination());
    }
}
