<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Guardian\Domains\OAuth\Mcp\Requests\ListUserOAuthGrantsMcpRequest;
use RefactorCircus\Guardian\Domains\OAuth\Resources\OAuthGrantResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('list-user-oauth-grants-tool')]
#[Description('List another user\'s connected apps. Needs guardian.oauth.manage.')]
final class ListUserOAuthGrantsTool extends Tool
{
    public function handle(ListUserOAuthGrantsMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'user' => $schema->string()->description('The user\'s id.')->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return OAuthGrantResource::listSchema($schema);
    }
}
