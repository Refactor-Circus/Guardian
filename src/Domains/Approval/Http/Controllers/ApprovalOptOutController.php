<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\ResourceResponse;
use RefactorCircus\Guardian\Domains\Approval\Http\Requests\DestroyApprovalOptOutRequest;
use RefactorCircus\Guardian\Domains\Approval\Http\Requests\IndexApprovalOptOutsRequest;
use RefactorCircus\Guardian\Domains\Approval\Http\Requests\StoreApprovalOptOutRequest;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalOptOutResource;

/**
 * The `@response` types name the payload each request's `persist()` builds,
 * for the OpenAPI document (openapi.json): the first docblock line is the
 * operation's summary.
 */
final class ApprovalOptOutController
{
    /**
     * List the caller's approval opt-outs.
     *
     * @response AnonymousResourceCollection<ApprovalOptOutResource>
     */
    public function index(IndexApprovalOptOutsRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Opt out of approvals for an action, accepting its notice.
     *
     * @response JsonResponse<ResourceResponse<ApprovalOptOutResource>, 201>
     */
    public function store(StoreApprovalOptOutRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Revoke an opt-out: the action needs approval again.
     *
     * @response JsonResponse<null, 204>
     */
    public function destroy(DestroyApprovalOptOutRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
