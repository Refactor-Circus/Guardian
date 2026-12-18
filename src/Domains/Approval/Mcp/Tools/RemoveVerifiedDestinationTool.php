<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Guardian\Domains\Approval\Mcp\Requests\RemoveVerifiedDestinationMcpRequest;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Remove one of the signed-in user\'s destinations for approval codes.')]
final class RemoveVerifiedDestinationTool extends Tool
{
    public function handle(RemoveVerifiedDestinationMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'destination' => $schema->string()->description('The destination id.')->required(),
        ];
    }
}
