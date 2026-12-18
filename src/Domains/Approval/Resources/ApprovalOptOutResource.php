<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalConsentModel;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * A holder's opt-out of approvals for one action, with the notice version
 * they accepted.
 *
 * @mixin ApprovalConsentModel
 */
final class ApprovalOptOutResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->required(),
            'action' => $schema->string()->required(),
            'notice_version' => $schema->string()->required(),
            'source' => $schema->string()->description('Where it was recorded.')->required(),
            'accepted_at' => $schema->string()->required(),
            'revoked_at' => $schema->string()->nullable()->required(),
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
            'notice_version' => $this->notice_version,
            'source' => $this->source,
            'accepted_at' => $this->accepted_at->toIso8601String(),
            'revoked_at' => $this->revoked_at?->toIso8601String(),
        ];
    }
}
