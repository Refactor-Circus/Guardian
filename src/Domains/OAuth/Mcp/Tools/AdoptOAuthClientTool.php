<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Guardian\Domains\OAuth\Mcp\Requests\AdoptOAuthClientMcpRequest;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('adopt-oauth-client-tool')]
#[Description('Give an existing OAuth client a Guardian profile, so it is granted only the listed scopes. Needs guardian.oauth.manage.')]
final class AdoptOAuthClientTool extends Tool
{
    public function handle(AdoptOAuthClientMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'client' => $schema->string()->description('The client\'s id.')->required(),
            'scopes' => $schema->array()->items($schema->string())->description('The scopes it may be granted, from the scope catalog; may be empty.')->required(),
            'can_introspect' => $schema->boolean()->description('Whether it may call the introspection endpoint.'),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'client_id' => $schema->string()->required(),
            'scopes' => $schema->array()->items($schema->string())->required(),
        ];
    }
}
