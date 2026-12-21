<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Mcp\Requests;

use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Guardian\Domains\OAuth\Actions\AdoptOAuthClientAction;
use RefactorCircus\Guardian\Domains\OAuth\Concerns\NamesOAuthSubjects;
use RefactorCircus\Guardian\Domains\OAuth\Data\AdoptOAuthClientData;
use RefactorCircus\Guardian\Mcp\Requests\Request;

final class AdoptOAuthClientMcpRequest extends Request
{
    use NamesOAuthSubjects;

    protected function rules(): array
    {
        return AdoptOAuthClientData::rules();
    }

    protected function handle(array $validated): ResponseFactory
    {
        $profile = app(AdoptOAuthClientAction::class)->execute(AdoptOAuthClientData::fromValidated($validated), $this->actingUser());

        return Response::structured(['client_id' => $profile->client_id, 'scopes' => $profile->scopes]);
    }

    protected function argument(string $key): mixed
    {
        return $this->get($key);
    }
}
