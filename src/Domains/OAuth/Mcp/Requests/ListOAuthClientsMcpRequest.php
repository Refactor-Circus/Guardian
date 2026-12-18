<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Guardian\Domains\OAuth\Actions\ListOAuthClientsAction;
use RefactorCircus\Guardian\Domains\OAuth\Concerns\NamesOAuthSubjects;
use RefactorCircus\Guardian\Domains\OAuth\Resources\OAuthClientResource;
use RefactorCircus\Guardian\Mcp\Requests\Request;

final class ListOAuthClientsMcpRequest extends Request
{
    use NamesOAuthSubjects;

    protected function handle(array $validated): ResponseFactory
    {
        return OAuthClientResource::collection(app(ListOAuthClientsAction::class)->execute($this->actingUser()))->toStructuredResponse();
    }

    protected function argument(string $key): mixed
    {
        return $this->get($key);
    }
}
