<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\ResourceResponse;
use RefactorCircus\Guardian\Domains\Approval\Http\Requests\DestroyDestinationRequest;
use RefactorCircus\Guardian\Domains\Approval\Http\Requests\IndexDestinationsRequest;
use RefactorCircus\Guardian\Domains\Approval\Http\Requests\StoreDestinationRequest;
use RefactorCircus\Guardian\Domains\Approval\Http\Requests\VerifyDestinationRequest;
use RefactorCircus\Guardian\Domains\Approval\Resources\VerifiedDestinationResource;

/**
 * The `@response` types name the payload each request's `persist()` builds,
 * for the OpenAPI document (openapi.json): the first docblock line is the
 * operation's summary.
 */
final class VerifiedDestinationController
{
    /**
     * List the caller's destinations for approval codes.
     *
     * @response AnonymousResourceCollection<VerifiedDestinationResource>
     */
    public function index(IndexDestinationsRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Send a code to prove an email address or phone number.
     *
     * @response JsonResponse<ResourceResponse<VerifiedDestinationResource>, 202>
     */
    public function store(StoreDestinationRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Prove a destination with the code sent to it.
     *
     * @response VerifiedDestinationResource
     */
    public function verify(VerifyDestinationRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Remove a destination.
     *
     * @response JsonResponse<null, 204>
     */
    public function destroy(DestroyDestinationRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
