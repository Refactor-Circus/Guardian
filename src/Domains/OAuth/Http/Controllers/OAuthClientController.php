<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use RefactorCircus\Guardian\Domains\OAuth\Http\Requests\AdoptOAuthClientRequest;
use RefactorCircus\Guardian\Domains\OAuth\Http\Requests\DestroyOAuthClientRequest;
use RefactorCircus\Guardian\Domains\OAuth\Http\Requests\IndexOAuthClientsRequest;
use RefactorCircus\Guardian\Domains\OAuth\Http\Requests\StoreOAuthClientRequest;
use RefactorCircus\Guardian\Domains\OAuth\Http\Requests\UpdateOAuthClientRequest;
use RefactorCircus\Guardian\Domains\OAuth\Resources\OAuthClientResource;

/**
 * The `@response` types name the payload each request's `persist()` builds,
 * for the OpenAPI document (openapi.json): the first docblock line is the
 * operation's summary.
 */
final class OAuthClientController
{
    /**
     * List OAuth clients.
     *
     * @response AnonymousResourceCollection<OAuthClientResource>
     */
    public function index(IndexOAuthClientsRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Register an OAuth client; a confidential client's secret is answered once.
     *
     * @response JsonResponse<array{data: OAuthClientResource, client_secret: string|null}, 201>
     */
    public function store(StoreOAuthClientRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Change an OAuth client.
     *
     * @response JsonResponse<array{data: OAuthClientResource}, 200>
     */
    public function update(UpdateOAuthClientRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Give an existing OAuth client a Guardian profile.
     *
     * @response JsonResponse<array{data: OAuthClientResource}, 201>
     */
    public function adopt(AdoptOAuthClientRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Revoke an OAuth client with its tokens and grants.
     *
     * @response JsonResponse<null, 204>
     */
    public function destroy(DestroyOAuthClientRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
