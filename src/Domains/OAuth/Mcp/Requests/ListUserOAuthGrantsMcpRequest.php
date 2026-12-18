<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Guardian\Domains\OAuth\Actions\ListUserOAuthGrantsAction;
use RefactorCircus\Guardian\Domains\OAuth\Concerns\NamesOAuthSubjects;
use RefactorCircus\Guardian\Domains\OAuth\Resources\OAuthGrantResource;
use RefactorCircus\Guardian\Mcp\Requests\Request;

final class ListUserOAuthGrantsMcpRequest extends Request
{
    use NamesOAuthSubjects;

    protected function rules(): array
    {
        return ['user' => ['required', 'regex:/^[\w\-]{1,64}$/']];
    }

    protected function handle(array $validated): ResponseFactory
    {
        return OAuthGrantResource::collection(app(ListUserOAuthGrantsAction::class)->execute($this->namedUser()))->toStructuredResponse();
    }

    protected function argument(string $key): mixed
    {
        return $this->get($key);
    }
}
