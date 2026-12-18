<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Mcp\Requests;

use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Guardian\Domains\OAuth\Actions\RevokeOAuthClientAction;
use RefactorCircus\Guardian\Domains\OAuth\Concerns\NamesOAuthSubjects;
use RefactorCircus\Guardian\Mcp\Requests\Request;

final class RevokeOAuthClientMcpRequest extends Request
{
    use NamesOAuthSubjects;

    protected function rules(): array
    {
        return ['client' => ['required', 'string', 'max:100']];
    }

    protected function handle(array $validated): ResponseFactory
    {
        app(RevokeOAuthClientAction::class)->execute($this->named('client'), $this->actingUser());

        return Response::structured(['revoked' => true]);
    }

    protected function argument(string $key): mixed
    {
        return $this->get($key);
    }
}
