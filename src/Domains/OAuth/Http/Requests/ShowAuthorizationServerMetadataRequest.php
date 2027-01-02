<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Http\Requests;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;
use RefactorCircus\Guardian\Domains\OAuth\Passport\AuthorizationServerFactory;
use RefactorCircus\Guardian\Domains\OAuth\Passport\ClientMetadataDocuments;
use RefactorCircus\Guardian\Domains\OAuth\Services\ScopeCatalog;
use RefactorCircus\Guardian\Support\Issuer;
use RefactorCircus\Keystone\Packages\PackageRegistry;

/**
 * RFC 8414 authorization server metadata, public and cacheable. The path
 * after the well-known prefix must be the issuer's own (§3.1), so a
 * request for another path is 404.
 */
final class ShowAuthorizationServerMetadataRequest extends ProtocolRequest
{
    public function persist(): JsonResponse
    {
        $path = $this->route('path');
        abort_unless(trim(is_string($path) ? $path : '', '/') === trim(Issuer::path(), '/'), 404);

        $authMethods = ['none', 'client_secret_basic', 'client_secret_post'];
        $scopes = array_keys(app(ScopeCatalog::class)->all());

        $metadata = array_filter([
            'issuer' => Issuer::url(),
            'authorization_endpoint' => self::endpoint('passport.authorizations.authorize'),
            'token_endpoint' => self::endpoint('passport.token'),
            'jwks_uri' => self::endpoint('guardian.protocol.jwks'),
            'registration_endpoint' => app(PackageRegistry::class)->get('guardian')->active('oauth-registration') ? self::endpoint('guardian.protocol.register') : null,
            'revocation_endpoint' => self::endpoint('guardian.protocol.revoke'),
            'introspection_endpoint' => self::endpoint('guardian.protocol.introspect'),
            'device_authorization_endpoint' => self::endpoint('passport.device.code'),
            'scopes_supported' => $scopes === [] ? null : $scopes,
            'response_types_supported' => ['code'],
            'response_modes_supported' => ['query'],
            'grant_types_supported' => AuthorizationServerFactory::grantTypes(),
            'code_challenge_methods_supported' => ['S256'],
            'token_endpoint_auth_methods_supported' => $authMethods,
            'revocation_endpoint_auth_methods_supported' => $authMethods,
            'introspection_endpoint_auth_methods_supported' => ['client_secret_basic', 'client_secret_post'],
            'authorization_response_iss_parameter_supported' => true,
            'client_id_metadata_document_supported' => app(ClientMetadataDocuments::class)->enabled() ? true : null,
        ], fn (mixed $value): bool => $value !== null);

        return new JsonResponse($metadata, 200, [
            'Cache-Control' => 'public, max-age=3600',
            'Access-Control-Allow-Origin' => '*',
        ], JSON_UNESCAPED_SLASHES);
    }

    private static function endpoint(string $name): ?string
    {
        return Route::has($name) ? route($name) : null;
    }
}
