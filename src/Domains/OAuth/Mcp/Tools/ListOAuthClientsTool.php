<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Guardian\Domains\OAuth\Mcp\Requests\ListOAuthClientsMcpRequest;
use RefactorCircus\Guardian\Domains\OAuth\Resources\OAuthClientResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('list-oauth-clients-tool')]
#[Description('List OAuth clients with their Guardian profile (scopes, how registered), never secrets. Needs guardian.oauth.manage.')]
final class ListOAuthClientsTool extends Tool
{
    public function handle(ListOAuthClientsMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return OAuthClientResource::listSchema($schema);
    }
}
