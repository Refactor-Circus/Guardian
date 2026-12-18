<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Guardian\Domains\OAuth\Actions\ListOAuthGrantsAction;
use RefactorCircus\Guardian\Domains\OAuth\Resources\OAuthGrantResource;

/**
 * The signed-in user's connected apps.
 */
final class IndexOAuthGrantsRequest extends OwnOAuthRequest
{
    public function rules(): array
    {
        return [];
    }

    public function persist(): JsonResponse
    {
        return OAuthGrantResource::collection(app(ListOAuthGrantsAction::class)->execute($this->signedIn()))->response();
    }
}
