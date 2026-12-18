<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Guardian\Domains\OAuth\Models\OAuthGrantModel;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * One connected app: a user's grant to an OAuth client, with what they
 * approved and when.
 *
 * @mixin OAuthGrantModel
 */
final class OAuthGrantResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->required(),
            'client_id' => $schema->string()->required(),
            'client_name' => $schema->string()->nullable()->required(),
            'scopes' => $schema->array()->items($schema->string())->required(),
            'resources' => $schema->array()->items($schema->string())->required(),
            'first_approved_at' => $schema->string()->required(),
            'last_approved_at' => $schema->string()->required(),
        ];
    }

    /**
     * The tools' output for a list of grants.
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
        $name = $this->resource->getAttribute('client_name');

        return [
            'id' => $this->id,
            'client_id' => $this->client_id,
            'client_name' => is_string($name) ? $name : null,
            'scopes' => $this->scopes,
            'resources' => $this->resources,
            'first_approved_at' => $this->first_approved_at->toIso8601String(),
            'last_approved_at' => $this->last_approved_at->toIso8601String(),
        ];
    }
}
