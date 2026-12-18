<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalEventType;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalEventModel;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * One entry of an approval's trail. Never holds a code or challenge.
 *
 * @mixin ApprovalEventModel
 */
final class ApprovalEventResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->required(),
            'type' => $schema->string()->enum(ApprovalEventType::values())->required(),
            'method' => $schema->string()->nullable()->required(),
            'actor_id' => $schema->string()->nullable()->description('Who did it, when not the system.')->required(),
            'context' => $schema->object()->required(),
            'created_at' => $schema->string()->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'method' => $this->method,
            'actor_id' => $this->actor_id,
            /** @var array<string, mixed> */
            'context' => (object) ($this->context ?? []),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
