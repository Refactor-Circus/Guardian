<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\ResourceResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use RefactorCircus\Guardian\Domains\Approval\Http\Requests\DestroyApprovalPolicyRequest;
use RefactorCircus\Guardian\Domains\Approval\Http\Requests\IndexApprovalPoliciesRequest;
use RefactorCircus\Guardian\Domains\Approval\Http\Requests\StoreApprovalPolicyRequest;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalPolicyResource;

/**
 * The `@response` types name the payload each request's `persist()` builds,
 * for the OpenAPI document (openapi.json): the first docblock line is the
 * operation's summary.
 */
final class ApprovalPolicyController
{
    /**
     * List approval policies.
     *
     * @response AnonymousResourceCollection<LengthAwarePaginator<ApprovalPolicyResource>>
     */
    public function index(IndexApprovalPoliciesRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Create an approval policy.
     *
     * @response JsonResponse<ResourceResponse<ApprovalPolicyResource>, 201>
     */
    public function store(StoreApprovalPolicyRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Delete an approval policy.
     *
     * @response JsonResponse<null, 204>
     */
    public function destroy(DestroyApprovalPolicyRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
