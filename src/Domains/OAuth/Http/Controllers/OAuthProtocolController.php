<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Http\Controllers;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Guardian\Domains\OAuth\Http\Requests\IntrospectOAuthTokenRequest;
use RefactorCircus\Guardian\Domains\OAuth\Http\Requests\RegisterOAuthClientRequest;
use RefactorCircus\Guardian\Domains\OAuth\Http\Requests\RevokeOAuthTokenRequest;
use RefactorCircus\Guardian\Domains\OAuth\Http\Requests\ShowAuthorizationServerMetadataRequest;
use RefactorCircus\Guardian\Domains\OAuth\Http\Requests\ShowJwksRequest;

/**
 * The authorization server's own protocol endpoints, beside Passport's
 * `/oauth/authorize` and `/oauth/token`.
 */
final class OAuthProtocolController
{
    /**
     * The authorization server's RFC 8414 metadata.
     *
     * @unauthenticated
     *
     * @response JsonResponse<array{issuer: string, authorization_endpoint: string, token_endpoint: string, jwks_uri: string, revocation_endpoint: string, introspection_endpoint: string, registration_endpoint?: string, scopes_supported?: list<string>, response_types_supported: list<string>, grant_types_supported: list<string>, code_challenge_methods_supported: list<string>, authorization_response_iss_parameter_supported: bool}, 200>
     */
    public function metadata(ShowAuthorizationServerMetadataRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * The access-token signing key as a JWK set.
     *
     * @unauthenticated
     *
     * @response JsonResponse<array{keys: list<array<string, string>>}, 200>
     */
    public function jwks(ShowJwksRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Register a client (RFC 7591).
     *
     * @unauthenticated
     *
     * @response JsonResponse<array{client_id: string, client_secret?: string, client_id_issued_at: int, client_name: string, redirect_uris: list<string>, grant_types: list<string>, response_types: list<string>, token_endpoint_auth_method: string, scope: string}, 201>
     */
    public function register(RegisterOAuthClientRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Revoke a token (RFC 7009).
     *
     * @unauthenticated
     *
     * @response JsonResponse<null, 200>
     */
    public function revoke(RevokeOAuthTokenRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Introspect a token (RFC 7662).
     *
     * @unauthenticated
     *
     * @response JsonResponse<array{active: bool, scope?: string, client_id?: string, sub?: string, aud?: list<string>, iss?: string, exp?: int, iat?: int, jti?: string, token_type?: string}, 200>
     */
    public function introspect(IntrospectOAuthTokenRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
