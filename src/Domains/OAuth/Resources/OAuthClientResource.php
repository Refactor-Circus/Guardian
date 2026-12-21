<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Guardian\Domains\OAuth\Data\OAuthClientSummary;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * One OAuth client, never with its secret. `scopes` is null for a client
 * with no Guardian profile (granted `guardian.oauth.clients.unprofiled_scopes`).
 *
 * @mixin OAuthClientSummary
 */
final class OAuthClientResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->required(),
            'name' => $schema->string()->required(),
            'redirect_uris' => $schema->array()->items($schema->string())->required(),
            'grant_types' => $schema->array()->items($schema->string())->required(),
            'confidential' => $schema->boolean()->required(),
            'revoked' => $schema->boolean()->required(),
            'scopes' => $schema->array()->items($schema->string())->nullable()->required(),
            'registration_method' => $schema->string()->nullable()->required(),
            'can_introspect' => $schema->boolean()->required(),
            'metadata_document_url' => $schema->string()->nullable()->required(),
            'created_at' => $schema->string()->nullable()->required(),
        ];
    }

    /**
     * The tools' output for a list of clients.
     *
     * @return array<string, Type>
     */
    public static function listSchema(JsonSchema $schema): array
    {
        return ['data' => $schema->array()->items($schema->object(self::schema($schema)))->required()];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $profile = $this->profile;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'redirect_uris' => $this->redirectUris,
            'grant_types' => $this->grantTypes,
            'confidential' => $this->confidential,
            'revoked' => $this->revoked || $profile?->revoked_at !== null,
            'scopes' => $profile?->scopes,
            'registration_method' => $profile?->registration_method->value,
            'can_introspect' => $profile !== null && $profile->can_introspect,
            'metadata_document_url' => $profile?->metadata_document_url,
            'created_at' => $this->createdAt?->toIso8601String(),
        ];
    }
}
