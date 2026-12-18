<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalStatus;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * One approval: what it is for, as the holder saw it, and how it ended.
 * The destination appears only masked; the binding never.
 *
 * @mixin ApprovalModel
 */
final class ApprovalResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->required(),
            'action' => $schema->string()->description('The protected action\'s key.')->required(),
            'holder_id' => $schema->string()->description('Whose approval it needs.')->required(),
            'actor_id' => $schema->string()->nullable()->description('Who asked, when not the holder.')->required(),
            'status' => $schema->string()->enum(ApprovalStatus::values())->required(),
            'title' => $schema->string()->required(),
            'summary' => $schema->object()->description('What the holder approves, label to value.')->required(),
            'method' => $schema->string()->nullable()->description('How it is (or was) approved: passkey, totp, email or sms.')->required(),
            'destination' => $schema->string()->nullable()->description('Where the code went, masked.')->required(),
            'expires_at' => $schema->string()->required(),
            'attempts' => $schema->integer()->required(),
            'max_attempts' => $schema->integer()->required(),
            'approved_at' => $schema->string()->nullable()->required(),
            'consumed_at' => $schema->string()->nullable()->required(),
            'ended_at' => $schema->string()->nullable()->required(),
            'end_reason' => $schema->string()->nullable()->required(),
            'created_at' => $schema->string()->required(),
            'events' => $schema->array()->items($schema->object(ApprovalEventResource::schema($schema)))->nullable()->description('The trail, oldest first; only when one approval is shown.')->required(),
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
            'holder_id' => $this->holder_id,
            'actor_id' => $this->actor_id,
            'status' => $this->status->value,
            'title' => $this->title,
            /** @var array<string, string> */
            'summary' => (object) $this->summary,
            'method' => $this->method,
            'destination' => $this->destination_masked,
            'expires_at' => $this->expires_at->toIso8601String(),
            'attempts' => $this->attempts,
            'max_attempts' => $this->max_attempts,
            'approved_at' => $this->approved_at?->toIso8601String(),
            'consumed_at' => $this->consumed_at?->toIso8601String(),
            'ended_at' => $this->ended_at?->toIso8601String(),
            'end_reason' => $this->end_reason,
            'created_at' => $this->created_at->toIso8601String(),
            /** @var list<ApprovalEventResource>|null */
            'events' => $this->resource->relationLoaded('events') ? ApprovalEventResource::collection($this->resource->events)->resolve($request) : null,
        ];
    }
}
