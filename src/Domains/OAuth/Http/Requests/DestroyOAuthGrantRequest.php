<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Guardian\Domains\OAuth\Actions\RevokeOAuthGrantAction;

/**
 * Disconnect one of the signed-in user's apps.
 */
final class DestroyOAuthGrantRequest extends OwnOAuthRequest
{
    public function rules(): array
    {
        return [];
    }

    public function persist(): JsonResponse
    {
        app(RevokeOAuthGrantAction::class)->execute($this->signedIn(), $this->named('grant'), $this->signedIn());

        return new JsonResponse(null, 204);
    }
}
