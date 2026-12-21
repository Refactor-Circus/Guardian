<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Guardian\Domains\OAuth\Actions\RevokeUserOAuthGrantsAction;
use RefactorCircus\Guardian\Domains\OAuth\Concerns\NamesOAuthSubjects;
use RefactorCircus\Guardian\Http\Requests\Request;

/**
 * Disconnect every app of another user: `guardian.oauth.manage`.
 */
final class DestroyUserOAuthGrantsRequest extends Request
{
    use NamesOAuthSubjects;

    public function rules(): array
    {
        return [];
    }

    public function persist(): JsonResponse
    {
        return new JsonResponse(['revoked' => app(RevokeUserOAuthGrantsAction::class)->execute($this->namedUser(), $this->actingUser())]);
    }

    protected function argument(string $key): mixed
    {
        return $this->route($key) ?? $this->input($key);
    }
}
