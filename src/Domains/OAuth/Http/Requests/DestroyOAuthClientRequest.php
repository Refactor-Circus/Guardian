<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Guardian\Domains\OAuth\Actions\RevokeOAuthClientAction;
use RefactorCircus\Guardian\Domains\OAuth\Concerns\NamesOAuthSubjects;
use RefactorCircus\Guardian\Http\Requests\Request;

/**
 * Revoke a client with its tokens and grants: `guardian.oauth.manage`.
 */
final class DestroyOAuthClientRequest extends Request
{
    use NamesOAuthSubjects;

    public function rules(): array
    {
        return [];
    }

    public function persist(): JsonResponse
    {
        app(RevokeOAuthClientAction::class)->execute($this->named('client'), $this->actingUser());

        return new JsonResponse(null, 204);
    }

    protected function argument(string $key): mixed
    {
        return $this->route($key) ?? $this->input($key);
    }
}
