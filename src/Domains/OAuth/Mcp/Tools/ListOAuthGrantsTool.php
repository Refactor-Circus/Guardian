<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Guardian\Domains\OAuth\Mcp\Requests\ListOAuthGrantsMcpRequest;
use RefactorCircus\Guardian\Domains\OAuth\Resources\OAuthGrantResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('list-oauth-grants-tool')]
#[Description('List your connected apps: the OAuth clients you approved, with their scopes and resources.')]
final class ListOAuthGrantsTool extends Tool
{
    public function handle(ListOAuthGrantsMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return OAuthGrantResource::listSchema($schema);
    }
}
