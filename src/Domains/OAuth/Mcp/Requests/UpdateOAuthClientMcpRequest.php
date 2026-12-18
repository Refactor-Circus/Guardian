<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Mcp\Requests;

use Illuminate\Support\Arr;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Guardian\Domains\OAuth\Actions\UpdateOAuthClientAction;
use RefactorCircus\Guardian\Domains\OAuth\Concerns\NamesOAuthSubjects;
use RefactorCircus\Guardian\Domains\OAuth\Data\UpdateOAuthClientData;
use RefactorCircus\Guardian\Domains\OAuth\Resources\OAuthClientResource;
use RefactorCircus\Guardian\Mcp\Requests\Request;

final class UpdateOAuthClientMcpRequest extends Request
{
    use NamesOAuthSubjects;

    protected function rules(): array
    {
        return ['client' => ['required', 'string', 'max:100'], ...UpdateOAuthClientData::rules()];
    }

    protected function handle(array $validated): ResponseFactory
    {
        $client = app(UpdateOAuthClientAction::class)->execute($this->named('client'), UpdateOAuthClientData::fromValidated(Arr::except($validated, ['client'])), $this->actingUser());

        return Response::structured((new OAuthClientResource($client))->resolve());
    }

    protected function argument(string $key): mixed
    {
        return $this->get($key);
    }
}
