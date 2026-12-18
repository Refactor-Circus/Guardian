<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Guardian\Domains\OAuth\Mcp\Requests\UpdateOAuthClientMcpRequest;
use RefactorCircus\Guardian\Domains\OAuth\Resources\OAuthClientResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('update-oauth-client-tool')]
#[Description('Change an OAuth client: name, exact redirect URIs, the scopes it may be granted, whether it may introspect tokens. Needs guardian.oauth.manage.')]
final class UpdateOAuthClientTool extends Tool
{
    public function handle(UpdateOAuthClientMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'client' => $schema->string()->description('The client\'s id.')->required(),
            'name' => $schema->string()->description('A new name.'),
            'redirect_uris' => $schema->array()->items($schema->string())->description('Replaces the redirect URIs: HTTPS, loopback http, or a configured private-use scheme.'),
            'scopes' => $schema->array()->items($schema->string())->description('Replaces the scopes the client may be granted, from the scope catalog.'),
            'can_introspect' => $schema->boolean()->description('Whether it may call the introspection endpoint.'),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return OAuthClientResource::schema($schema);
    }
}
