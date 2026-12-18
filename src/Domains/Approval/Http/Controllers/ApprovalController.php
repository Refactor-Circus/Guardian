<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use RefactorCircus\Guardian\Domains\Approval\Http\Requests\ApproveApprovalRequest;
use RefactorCircus\Guardian\Domains\Approval\Http\Requests\CancelApprovalRequest;
use RefactorCircus\Guardian\Domains\Approval\Http\Requests\DenyApprovalRequest;
use RefactorCircus\Guardian\Domains\Approval\Http\Requests\IndexApprovalsRequest;
use RefactorCircus\Guardian\Domains\Approval\Http\Requests\IndexMyApprovalsRequest;
use RefactorCircus\Guardian\Domains\Approval\Http\Requests\SendApprovalChallengeRequest;
use RefactorCircus\Guardian\Domains\Approval\Http\Requests\ShowApprovalRequest;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalChallengeResource;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalResource;

/**
 * The `@response` types name the payload each request's `persist()` builds,
 * for the OpenAPI document (openapi.json): the first docblock line is the
 * operation's summary.
 */
final class ApprovalController
{
    /**
     * List approvals, newest first.
     *
     * @response AnonymousResourceCollection<LengthAwarePaginator<ApprovalResource>>
     */
    public function index(IndexApprovalsRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Show an approval with its trail.
     *
     * @response ApprovalResource
     */
    public function show(ShowApprovalRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * List the caller's own approvals, newest first.
     *
     * @response AnonymousResourceCollection<LengthAwarePaginator<ApprovalResource>>
     */
    public function mine(IndexMyApprovalsRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Approve one of your approvals with its code or a passkey assertion.
     *
     * @response ApprovalResource
     */
    public function approve(ApproveApprovalRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Refuse one of your approvals.
     *
     * @response ApprovalResource
     */
    public function deny(DenyApprovalRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Send an approval's code again, or switch its method.
     *
     * @response ApprovalChallengeResource
     */
    public function challenge(SendApprovalChallengeRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Cancel an approval you hold or asked for.
     *
     * @response ApprovalResource
     */
    public function cancel(CancelApprovalRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
