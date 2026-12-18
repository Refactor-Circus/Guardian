<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Guardian\Domains\OAuth\Actions\ListOAuthClientsAction;
use RefactorCircus\Guardian\Domains\OAuth\Concerns\NamesOAuthSubjects;
use RefactorCircus\Guardian\Domains\OAuth\Resources\OAuthClientResource;
use RefactorCircus\Guardian\Http\Requests\Request;

/**
 * Every OAuth client with its profile: `guardian.oauth.manage`.
 */
final class IndexOAuthClientsRequest extends Request
{
    use NamesOAuthSubjects;

    public function rules(): array
    {
        return [];
    }

    public function persist(): JsonResponse
    {
        return OAuthClientResource::collection(app(ListOAuthClientsAction::class)->execute($this->actingUser()))->response();
    }

    protected function argument(string $key): mixed
    {
        return $this->route($key) ?? $this->input($key);
    }
}
