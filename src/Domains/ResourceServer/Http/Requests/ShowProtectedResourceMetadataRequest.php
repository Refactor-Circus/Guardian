<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\ResourceServer\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Guardian\Domains\ResourceServer\Services\ProtectedResources;
use RefactorCircus\Keystone\Http\Requests\Request;

/**
 * RFC 9728 §3: a protected resource's metadata, public and cacheable, found
 * by the path inserted after the well-known prefix; 404 for a path no
 * resource has.
 */
final class ShowProtectedResourceMetadataRequest extends Request
{
    public function authorize(): bool
    {
        return true;
    }

    public function persist(): JsonResponse
    {
        $path = $this->route('path');
        $resources = app(ProtectedResources::class);
        $resource = $resources->forMetadataPath(is_string($path) ? $path : '');

        abort_if($resource === null, 404);

        return new JsonResponse($resource->metadata($resources->defaultAuthorizationServers()), 200, [
            'Cache-Control' => 'public, max-age=3600',
            'Access-Control-Allow-Origin' => '*',
        ], JSON_UNESCAPED_SLASHES);
    }
}
