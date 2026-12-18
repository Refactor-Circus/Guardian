<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Mcp\Requests;

use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Guardian\Domains\OAuth\Actions\RevokeUserOAuthGrantsAction;
use RefactorCircus\Guardian\Domains\OAuth\Concerns\NamesOAuthSubjects;
use RefactorCircus\Guardian\Mcp\Requests\Request;

final class RevokeUserOAuthGrantsMcpRequest extends Request
{
    use NamesOAuthSubjects;

    protected function rules(): array
    {
        return ['user' => ['required', 'regex:/^[\w\-]{1,64}$/']];
    }

    protected function handle(array $validated): ResponseFactory
    {
        return Response::structured(['revoked' => app(RevokeUserOAuthGrantsAction::class)->execute($this->namedUser(), $this->actingUser())]);
    }

    protected function argument(string $key): mixed
    {
        return $this->get($key);
    }
}
