<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Guardian\Domains\OAuth\Actions\CreateOAuthClientAction;
use RefactorCircus\Guardian\Domains\OAuth\Concerns\NamesOAuthSubjects;
use RefactorCircus\Guardian\Domains\OAuth\Data\CreateOAuthClientData;
use RefactorCircus\Guardian\Domains\OAuth\Resources\OAuthClientResource;
use RefactorCircus\Guardian\Http\Requests\Request;

/**
 * Register a client for staff: `guardian.oauth.manage`. A confidential
 * client's secret is in this answer only.
 */
final class StoreOAuthClientRequest extends Request
{
    use NamesOAuthSubjects;

    public function rules(): array
    {
        return CreateOAuthClientData::rules();
    }

    public function persist(): JsonResponse
    {
        $registered = app(CreateOAuthClientAction::class)->execute(CreateOAuthClientData::fromValidated($this->validated()), $this->actingUser());

        return (new OAuthClientResource($registered->client))->additional(['client_secret' => $registered->plainSecret])->response()->setStatusCode(201);
    }

    protected function argument(string $key): mixed
    {
        return $this->route($key) ?? $this->input($key);
    }
}
