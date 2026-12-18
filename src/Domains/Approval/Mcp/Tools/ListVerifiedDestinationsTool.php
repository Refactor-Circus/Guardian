<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Guardian\Domains\Approval\Mcp\Requests\ListVerifiedDestinationsMcpRequest;
use RefactorCircus\Guardian\Domains\Approval\Resources\VerifiedDestinationResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('List the signed-in user\'s email addresses and phone numbers for approval codes, masked. Adding one is done by the user in the app.')]
final class ListVerifiedDestinationsTool extends Tool
{
    public function handle(ListVerifiedDestinationsMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return VerifiedDestinationResource::collectionSchema($schema);
    }
}
