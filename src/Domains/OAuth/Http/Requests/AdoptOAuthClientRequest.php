<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Http\Requests;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use RefactorCircus\Guardian\Domains\OAuth\Actions\AdoptOAuthClientAction;
use RefactorCircus\Guardian\Domains\OAuth\Concerns\NamesOAuthSubjects;
use RefactorCircus\Guardian\Domains\OAuth\Data\AdoptOAuthClientData;
use RefactorCircus\Guardian\Domains\OAuth\Passport\PassportClients;
use RefactorCircus\Guardian\Domains\OAuth\Resources\OAuthClientResource;
use RefactorCircus\Guardian\Http\Requests\Request;

/**
 * Give an existing client Guardian's profile with explicit scopes:
 * `guardian.oauth.manage`.
 */
final class AdoptOAuthClientRequest extends Request
{
    use NamesOAuthSubjects;

    public function rules(): array
    {
        return Arr::except(AdoptOAuthClientData::rules(), ['client']);
    }

    public function persist(): JsonResponse
    {
        app(AdoptOAuthClientAction::class)->execute(AdoptOAuthClientData::fromValidated(['client' => $this->named('client'), ...$this->validated()]), $this->actingUser());

        return (new OAuthClientResource(app(PassportClients::class)->find($this->named('client'))))->response()->setStatusCode(201);
    }

    protected function argument(string $key): mixed
    {
        return $this->route($key) ?? $this->input($key);
    }
}
