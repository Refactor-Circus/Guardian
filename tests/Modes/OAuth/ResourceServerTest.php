<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Passport\Passport;
use RefactorCircus\Guardian\Domains\ResourceServer\Http\Middleware\RequireAccessToken;
use RefactorCircus\Guardian\Domains\ResourceServer\Services\ProtectedResources;
use RefactorCircus\Guardian\Domains\ResourceServer\Support\AccessTokenClaims;
use RefactorCircus\Guardian\Domains\ResourceServer\Support\ProtectedResource;
use RefactorCircus\Guardian\Facades\Guardian;

require_once __DIR__.'/helpers.php';

beforeEach(function (): void {
    Route::middleware('guardian.resource:orders-api,orders.read')->get('api/orders', function (Request $request): array {
        $claims = $request->attributes->get(RequireAccessToken::ATTRIBUTE);

        return ['sub' => $claims instanceof AccessTokenClaims ? $claims->subject : null];
    });
});

it('serves RFC 9728 metadata for a registered resource at its path', function (): void {
    $this->getJson('/.well-known/oauth-protected-resource/api/orders')
        ->assertOk()
        ->assertHeader('Access-Control-Allow-Origin', '*')
        ->assertExactJson([
            'resource' => ORDERS_RESOURCE,
            'authorization_servers' => ['https://app.test'],
            'scopes_supported' => ['orders.read'],
            'bearer_methods_supported' => ['header'],
            'resource_name' => 'Orders API',
        ]);

    $this->getJson('/.well-known/oauth-protected-resource/api/unknown')->assertNotFound();
});

it('lists resources registered through the facade', function (): void {
    Guardian::protectResource(ProtectedResource::make('reports', '/api/reports')->scopes(['orders.read']));

    $this->getJson('/.well-known/oauth-protected-resource/api/reports')->assertOk()->assertJsonPath('resource', 'https://app.test/api/reports');
    expect(Guardian::resources())->toHaveKeys(['orders-api', 'reports', 'guardian-api']);
});

it('challenges a request without a token, pointing at the metadata', function (): void {
    $response = $this->getJson('api/orders')->assertUnauthorized();

    expect($response->headers->get('WWW-Authenticate'))
        ->toBe('Bearer resource_metadata="https://app.test/.well-known/oauth-protected-resource/api/orders", scope="orders.read"');
});

it('accepts a token for this resource with the scope', function (): void {
    $user = user();
    $tokens = issuedTokens(oauthClient(), user: $user);

    $this->withToken($tokens['access_token'])->getJson('api/orders')->assertOk()->assertJsonPath('sub', (string) $user->getKey());
});

it('refuses a token for another audience, a malformed one and a revoked one', function (): void {
    $client = oauthClient();
    $elsewhere = issuedTokens($client, resource: null);

    $this->withToken($elsewhere['access_token'])->getJson('api/orders')->assertUnauthorized()
        ->assertHeader('WWW-Authenticate', 'Bearer resource_metadata="https://app.test/.well-known/oauth-protected-resource/api/orders", error="invalid_token", error_description="The access token was not issued for this resource."');

    $this->withToken('not-a-jwt')->getJson('api/orders')->assertUnauthorized();

    $tokens = issuedTokens($client);
    Passport::token()->newQuery()->update(['revoked' => true]);

    $this->withToken($tokens['access_token'])->getJson('api/orders')->assertUnauthorized();
});

it('answers 403 insufficient_scope with the scope to ask for', function (): void {
    $tokens = issuedTokens(oauthClient(), scope: 'mcp:use');

    $response = $this->withToken($tokens['access_token'])->getJson('api/orders')->assertForbidden();

    expect($response->headers->get('WWW-Authenticate'))->toContain('error="insufficient_scope"')
        ->toContain('scope="orders.read"');
});

it('refuses a token from an issuer the resource does not trust', function (): void {
    config(['guardian.resource_server.resources.orders-api.authorization_servers' => ['https://other.test']]);
    app()->forgetInstance(ProtectedResources::class);
    $tokens = issuedTokens(oauthClient());

    $this->withToken($tokens['access_token'])->getJson('api/orders')->assertUnauthorized();
});
