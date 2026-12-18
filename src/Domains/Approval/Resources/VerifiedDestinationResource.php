<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Guardian\Domains\Approval\Models\VerifiedDestinationModel;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * An email address or phone number a user proved for approval codes,
 * masked; or one waiting for its code.
 *
 * @mixin VerifiedDestinationModel
 */
final class VerifiedDestinationResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->required(),
            'type' => $schema->string()->enum([VerifiedDestinationModel::EMAIL, VerifiedDestinationModel::SMS])->required(),
            'destination' => $schema->string()->description('Masked.')->required(),
            'verified' => $schema->boolean()->required(),
            'verified_at' => $schema->string()->nullable()->required(),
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
            'type' => $this->type,
            'destination' => $this->destination_masked,
            'verified' => $this->verified_at !== null,
            'verified_at' => $this->verified_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
