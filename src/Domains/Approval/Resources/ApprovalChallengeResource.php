<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Guardian\Domains\Approval\Data\PendingApproval;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * A waiting approval's challenge, sent again or by another method: the
 * approval, the methods the holder could switch to and, for a passkey, the
 * assertion options to hand to `navigator.credentials.get()`.
 *
 * @property PendingApproval $resource
 */
final class ApprovalChallengeResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'approval' => $schema->object(ApprovalResource::schema($schema))->required(),
            'methods' => $schema->array()->items($schema->string())->description('The methods the holder can approve this with.')->required(),
            'passkey_options' => $schema->object()->nullable()->description('WebAuthn assertion options, for a passkey.')->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            /** @var ApprovalResource */
            'approval' => (new ApprovalResource($this->resource->approval))->resolve($request),
            /** @var list<string> */
            'methods' => $this->resource->methods,
            /** @var array<string, mixed>|null */
            'passkey_options' => $this->resource->challenge->passkeyOptions,
        ];
    }
}
