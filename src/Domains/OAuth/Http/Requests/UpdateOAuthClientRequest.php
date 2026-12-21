<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Guardian\Domains\OAuth\Actions\UpdateOAuthClientAction;
use RefactorCircus\Guardian\Domains\OAuth\Concerns\NamesOAuthSubjects;
use RefactorCircus\Guardian\Domains\OAuth\Data\UpdateOAuthClientData;
use RefactorCircus\Guardian\Domains\OAuth\Resources\OAuthClientResource;
use RefactorCircus\Guardian\Http\Requests\Request;

/**
 * Change a client: `guardian.oauth.manage`.
 */
final class UpdateOAuthClientRequest extends Request
{
    use NamesOAuthSubjects;

    public function rules(): array
    {
        return UpdateOAuthClientData::rules();
    }

    public function persist(): JsonResponse
    {
        return (new OAuthClientResource(app(UpdateOAuthClientAction::class)->execute($this->named('client'), UpdateOAuthClientData::fromValidated($this->validated()), $this->actingUser())))->response();
    }

    protected function argument(string $key): mixed
    {
        return $this->route($key) ?? $this->input($key);
    }
}
