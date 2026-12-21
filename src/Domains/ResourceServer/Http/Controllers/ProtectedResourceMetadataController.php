<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\ResourceServer\Http\Controllers;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Guardian\Domains\ResourceServer\Http\Requests\ShowProtectedResourceMetadataRequest;

final class ProtectedResourceMetadataController
{
    /**
     * A protected resource's RFC 9728 metadata.
     *
     * @unauthenticated
     *
     * @response JsonResponse<array{resource: string, authorization_servers: list<string>, scopes_supported?: list<string>, bearer_methods_supported: list<string>, resource_name?: string}, 200>
     */
    public function __invoke(ShowProtectedResourceMetadataRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
