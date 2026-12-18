<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Guardian\Domains\OAuth\Mcp\Requests\RevokeUserOAuthGrantsMcpRequest;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('revoke-user-oauth-grants-tool')]
#[Description('Disconnect every app of another user, revoking their OAuth grants and tokens. Needs guardian.oauth.manage.')]
final class RevokeUserOAuthGrantsTool extends Tool
{
    public function handle(RevokeUserOAuthGrantsMcpRequest $request): Response|ResponseFactory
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
        return [
            'revoked' => $schema->integer()->description('The grants revoked.')->required(),
        ];
    }
}
