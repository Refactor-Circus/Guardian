<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalMode;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalPolicyModel;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * One approval policy: which action, whom it covers, the mode and the
 * weakest method that may approve.
 *
 * @mixin ApprovalPolicyModel
 */
final class ApprovalPolicyResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->required(),
            'action' => $schema->string()->description('The action key, or * for every action.')->required(),
            'scope_type' => $schema->string()->nullable()->description('The scope it covers (with scope_id); null for none.')->required(),
            'scope_id' => $schema->string()->nullable()->required(),
            'role' => $schema->string()->nullable()->description('The role slug whose holders it covers; null for none.')->required(),
            'mode' => $schema->string()->enum(ApprovalMode::values())->required(),
            'min_method' => $schema->string()->nullable()->description('The weakest method that may approve; null for any.')->required(),
            'created_at' => $schema->string()->required(),
            'updated_at' => $schema->string()->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'action' => $this->action,
            'scope_type' => $this->scope_type,
            'scope_id' => $this->scope_id,
            'role' => $this->role,
            'mode' => $this->mode->value,
            'min_method' => $this->min_method,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
