<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Guardian\Domains\OAuth\Actions\RevokeOAuthTokenAction;
use RefactorCircus\Guardian\Domains\OAuth\Data\RevokeOAuthTokenData;

/**
 * RFC 7009 token revocation: 200 with an empty body whether or not the
 * token was found (§2.2).
 */
final class RevokeOAuthTokenRequest extends ClientAuthenticatedRequest
{
    public function rules(): array
    {
        return RevokeOAuthTokenData::rules();
    }

    public function persist(): JsonResponse
    {
        app(RevokeOAuthTokenAction::class)->execute($this->client(), RevokeOAuthTokenData::fromValidated($this->validated()));

        return new JsonResponse(null, 200, ['Cache-Control' => 'no-store']);
    }

    protected function allowsPublicClients(): bool
    {
        return true;
    }
}
