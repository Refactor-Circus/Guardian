<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use RefactorCircus\Guardian\Domains\OAuth\Http\Requests\DestroyOAuthGrantRequest;
use RefactorCircus\Guardian\Domains\OAuth\Http\Requests\DestroyUserOAuthGrantsRequest;
use RefactorCircus\Guardian\Domains\OAuth\Http\Requests\IndexOAuthGrantsRequest;
use RefactorCircus\Guardian\Domains\OAuth\Http\Requests\IndexUserOAuthGrantsRequest;
use RefactorCircus\Guardian\Domains\OAuth\Resources\OAuthGrantResource;

/**
 * The `@response` types name the payload each request's `persist()` builds,
 * for the OpenAPI document (openapi.json): the first docblock line is the
 * operation's summary.
 */
final class OAuthGrantController
{
    /**
     * List the caller's connected apps.
     *
     * @response AnonymousResourceCollection<OAuthGrantResource>
     */
    public function index(IndexOAuthGrantsRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Disconnect one of the caller's apps.
     *
     * @response JsonResponse<null, 204>
     */
    public function destroy(DestroyOAuthGrantRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * List a user's connected apps.
     *
     * @response AnonymousResourceCollection<OAuthGrantResource>
     */
    public function indexForUser(IndexUserOAuthGrantsRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Disconnect every app of a user.
     *
     * @response JsonResponse<array{revoked: int}, 200>
     */
    public function destroyForUser(DestroyUserOAuthGrantsRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
