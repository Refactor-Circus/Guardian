<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Guardian\Domains\OAuth\Mcp\Requests\RevokeOAuthGrantMcpRequest;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('revoke-oauth-grant-tool')]
#[Description('Disconnect one of your apps: revokes your grant to the client and every token it holds for you.')]
final class RevokeOAuthGrantTool extends Tool
{
    public function handle(RevokeOAuthGrantMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'grant' => $schema->string()->description('The grant\'s id, from list-oauth-grants-tool.')->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'revoked' => $schema->boolean()->description('Whether it was revoked.')->required(),
        ];
    }
}
