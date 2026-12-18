<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Guardian\Domains\OAuth\Actions\ListUserOAuthGrantsAction;
use RefactorCircus\Guardian\Domains\OAuth\Concerns\NamesOAuthSubjects;
use RefactorCircus\Guardian\Domains\OAuth\Resources\OAuthGrantResource;
use RefactorCircus\Guardian\Http\Requests\Request;

/**
 * Another user's connected apps: `guardian.oauth.manage`.
 */
final class IndexUserOAuthGrantsRequest extends Request
{
    use NamesOAuthSubjects;

    public function rules(): array
    {
        return [];
    }

    public function persist(): JsonResponse
    {
        return OAuthGrantResource::collection(app(ListUserOAuthGrantsAction::class)->execute($this->namedUser()))->response();
    }

    protected function argument(string $key): mixed
    {
        return $this->route($key) ?? $this->input($key);
    }
}
