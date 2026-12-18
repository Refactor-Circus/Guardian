<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Guardian\Domains\OAuth\Mcp\Requests\RevokeOAuthClientMcpRequest;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('revoke-oauth-client-tool')]
#[Description('Revoke an OAuth client with every token it holds and every user\'s grant to it. Needs guardian.oauth.manage.')]
final class RevokeOAuthClientTool extends Tool
{
    public function handle(RevokeOAuthClientMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'client' => $schema->string()->description('The client\'s id.')->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'revoked' => $schema->boolean()->description('Whether it was revoked.')->required(),
        ];
    }
}
