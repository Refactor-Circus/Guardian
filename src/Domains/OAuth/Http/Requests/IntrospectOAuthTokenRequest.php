<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Guardian\Domains\OAuth\Actions\IntrospectOAuthTokenAction;
use RefactorCircus\Guardian\Domains\OAuth\Data\IntrospectOAuthTokenData;
use RefactorCircus\Guardian\Domains\OAuth\Models\OAuthClientModel;

/**
 * RFC 7662 token introspection, for confidential clients whose profile
 * may introspect (resource servers); §4 forbids answering just anyone.
 */
final class IntrospectOAuthTokenRequest extends ClientAuthenticatedRequest
{
    public function rules(): array
    {
        return IntrospectOAuthTokenData::rules();
    }

    public function persist(): JsonResponse
    {
        return new JsonResponse(
            app(IntrospectOAuthTokenAction::class)->execute($this->client(), IntrospectOAuthTokenData::fromValidated($this->validated())),
            200,
            ['Cache-Control' => 'no-store'],
            JSON_UNESCAPED_SLASHES,
        );
    }

    protected function allowsPublicClients(): bool
    {
        return false;
    }

    protected function permits(string $clientId, bool $confidential): bool
    {
        return $confidential && OAuthClientModel::query()->active()->where('client_id', $clientId)->where('can_introspect', true)->exists();
    }
}
