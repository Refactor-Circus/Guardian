<?php

declare(strict_types=1);

use Laravel\Passport\Passport;
use RefactorCircus\Guardian\Domains\OAuth\Exceptions\OAuthConfigurationException;
use RefactorCircus\Guardian\Domains\OAuth\Models\OAuthClientModel;
use RefactorCircus\Guardian\Domains\OAuth\OAuthServiceProvider;
use RefactorCircus\Guardian\Domains\SecurityEvent\Enums\SecurityEventType;
use RefactorCircus\Guardian\Domains\SecurityEvent\Models\SecurityEventModel;
use RefactorCircus\Guardian\Facades\Guardian;

require_once __DIR__.'/helpers.php';

it('serves RFC 8414 metadata from the scope catalog', function (): void {
    $metadata = $this->getJson('/.well-known/oauth-authorization-server')->assertOk()->assertHeader('Access-Control-Allow-Origin', '*')->json();

    expect($metadata)->toMatchArray([
        'issuer' => 'https://app.test',
        'authorization_endpoint' => 'https://app.test/oauth/authorize',
        'token_endpoint' => 'https://app.test/oauth/token',
        'jwks_uri' => 'https://app.test/oauth/jwks',
        'revocation_endpoint' => 'https://app.test/oauth/revoke',
        'introspection_endpoint' => 'https://app.test/oauth/introspect',
        'scopes_supported' => ['mcp:use', 'orders.read', 'orders.write'],
        'response_types_supported' => ['code'],
        'code_challenge_methods_supported' => ['S256'],
        'authorization_response_iss_parameter_supported' => true,
    ])->and($metadata['grant_types_supported'])->not->toContain('implicit')->not->toContain('password')
        ->and($metadata)->not->toHaveKeys(['registration_endpoint', 'client_id_metadata_document_supported']);

    config(['guardian.oauth.registration.enabled' => true, 'guardian.oauth.client_metadata_documents.enabled' => true]);

    expect($this->getJson('/.well-known/oauth-authorization-server')->json())
        ->toMatchArray(['registration_endpoint' => 'https://app.test/oauth/register', 'client_id_metadata_document_supported' => true]);

    $this->getJson('/.well-known/oauth-authorization-server/tenant')->assertNotFound();
});

it('publishes the signing key under the kid its tokens carry', function (): void {
    $tokens = issuedTokens(oauthClient());
    $keys = $this->getJson('/oauth/jwks')->assertOk()->json('keys');

    expect($keys)->toHaveCount(1)
        ->and($keys[0])->toMatchArray(['kty' => 'RSA', 'use' => 'sig', 'alg' => 'RS256'])
        ->and($keys[0]['kid'])->toBe(jwtParts($tokens['access_token'])[0]['kid']);
});

it('revokes an access token for the client that holds it, and answers 200 for anything else', function (): void {
    $client = oauthClient();
    $tokens = issuedTokens($client);
    $other = oauthClient();

    $this->postJson('/oauth/revoke', ['client_id' => (string) $other->getKey(), 'token' => $tokens['access_token']])->assertOk();
    expect(Passport::token()->newQuery()->where('revoked', true)->count())->toBe(0);

    $this->postJson('/oauth/revoke', ['client_id' => (string) $client->getKey(), 'token' => $tokens['access_token']])->assertOk();
    $this->postJson('/oauth/revoke', ['client_id' => (string) $client->getKey(), 'token' => 'garbage'])->assertOk();

    expect(Passport::token()->newQuery()->where('revoked', true)->count())->toBe(1)
        ->and(Passport::refreshToken()->newQuery()->where('revoked', true)->count())->toBe(1)
        ->and(SecurityEventModel::query()->where('type', SecurityEventType::OAuthTokenRevoked)->count())->toBe(1);
});

it('revokes a refresh token with its access token', function (): void {
    $client = oauthClient();
    $tokens = issuedTokens($client);

    $this->postJson('/oauth/revoke', ['client_id' => (string) $client->getKey(), 'token' => $tokens['refresh_token'], 'token_type_hint' => 'refresh_token'])->assertOk();

    expect(Passport::token()->newQuery()->where('revoked', true)->count())->toBe(1);
});

it('refuses revocation to a client that fails authentication', function (): void {
    [$client] = resourceServerClient();

    $this->postJson('/oauth/revoke', ['client_id' => (string) $client->getKey(), 'client_secret' => 'wrong', 'token' => 'x'])
        ->assertUnauthorized()
        ->assertJsonPath('error', 'invalid_client');

    $this->withHeader('Authorization', 'Basic '.base64_encode($client->getKey().':wrong'))->postJson('/oauth/revoke', ['token' => 'x'])
        ->assertUnauthorized()
        ->assertHeader('WWW-Authenticate', 'Basic realm="oauth"');
});

it('introspects a token for a resource server that may', function (): void {
    $user = user();
    $client = oauthClient();
    $tokens = issuedTokens($client, user: $user);
    [$server, $secret] = resourceServerClient();

    $answer = $this->withHeader('Authorization', 'Basic '.base64_encode($server->getKey().':'.$secret))
        ->postJson('/oauth/introspect', ['token' => $tokens['access_token']])
        ->assertOk()
        ->json();

    expect($answer)->toMatchArray([
        'active' => true,
        'scope' => 'orders.read',
        'client_id' => (string) $client->getKey(),
        'sub' => (string) $user->getKey(),
        'aud' => [ORDERS_RESOURCE],
        'iss' => 'https://app.test',
        'token_type' => 'Bearer',
    ])->and($answer['exp'])->toBeInt()->and($answer['iat'])->toBeInt();

    $this->postJson('/oauth/introspect', ['client_id' => (string) $server->getKey(), 'client_secret' => $secret, 'token' => $tokens['refresh_token']])
        ->assertOk()
        ->assertJsonPath('active', true)
        ->assertJsonPath('client_id', (string) $client->getKey());

    Passport::token()->newQuery()->update(['revoked' => true]);

    $this->postJson('/oauth/introspect', ['client_id' => (string) $server->getKey(), 'client_secret' => $secret, 'token' => $tokens['access_token']])
        ->assertOk()
        ->assertExactJson(['active' => false]);
});

it('refuses introspection to public clients and to confidential ones without the right', function (): void {
    $public = oauthClient();
    [$server, $secret] = resourceServerClient();
    OAuthClientModel::query()->where('client_id', $server->getKey())->update(['can_introspect' => false]);

    $this->postJson('/oauth/introspect', ['client_id' => (string) $public->getKey(), 'token' => 'x'])->assertUnauthorized()->assertJsonPath('error', 'invalid_client');
    $this->postJson('/oauth/introspect', ['client_id' => (string) $server->getKey(), 'client_secret' => $secret, 'token' => 'x'])->assertUnauthorized();
});

describe('dynamic client registration', function (): void {
    beforeEach(fn () => config([
        'guardian.oauth.registration.enabled' => true,
        'guardian.oauth.registration.redirect_hosts' => ['*.client.test'],
        'guardian.oauth.registration.default_scopes' => ['mcp:use'],
        'guardian.oauth.registration.allowed_scopes' => ['orders.read'],
    ]));

    it('is not found while off', function (): void {
        config(['guardian.oauth.registration.enabled' => false]);

        $this->postJson('/oauth/register', ['redirect_uris' => ['https://app.client.test/cb']])->assertNotFound();
    });

    it('registers a public client with the default scopes, never all of them', function (): void {
        $answer = $this->postJson('/oauth/register', ['client_name' => 'Claude', 'redirect_uris' => ['https://app.client.test/cb', 'http://127.0.0.1:3000/cb']])
            ->assertCreated()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->json();

        expect($answer)->toMatchArray([
            'client_name' => 'Claude',
            'redirect_uris' => ['https://app.client.test/cb', 'http://127.0.0.1:3000/cb'],
            'grant_types' => ['authorization_code', 'refresh_token'],
            'response_types' => ['code'],
            'token_endpoint_auth_method' => 'none',
            'scope' => 'mcp:use',
        ])->and($answer)->not->toHaveKey('client_secret')
            ->and(OAuthClientModel::query()->where('client_id', $answer['client_id'])->sole()->scopes)->toBe(['mcp:use'])
            ->and(SecurityEventModel::query()->where('type', SecurityEventType::OAuthClientRegistered)->count())->toBe(1);
    });

    it('keeps requested scopes within the allowed ones', function (): void {
        $this->postJson('/oauth/register', ['redirect_uris' => ['https://app.client.test/cb'], 'scope' => 'orders.read orders.write'])
            ->assertCreated()
            ->assertJsonPath('scope', 'orders.read');

        $this->postJson('/oauth/register', ['redirect_uris' => ['https://app.client.test/cb'], 'scope' => 'orders.write'])
            ->assertStatus(400)
            ->assertJsonPath('error', 'invalid_client_metadata');
    });

    it('refuses redirect URIs on unlisted hosts, and confidential clients unless allowed', function (): void {
        $this->postJson('/oauth/register', ['redirect_uris' => ['https://evil.test/cb']])->assertStatus(400)->assertJsonPath('error', 'invalid_redirect_uri');
        $this->postJson('/oauth/register', ['redirect_uris' => ['http://app.client.test/cb']])->assertStatus(400)->assertJsonPath('error', 'invalid_redirect_uri');
        $this->postJson('/oauth/register', ['redirect_uris' => ['https://app.client.test/cb'], 'token_endpoint_auth_method' => 'client_secret_basic'])
            ->assertStatus(400)->assertJsonPath('error', 'invalid_client_metadata');

        config(['guardian.oauth.registration.confidential' => true]);

        $this->postJson('/oauth/register', ['redirect_uris' => ['https://app.client.test/cb'], 'token_endpoint_auth_method' => 'client_secret_basic'])
            ->assertCreated()
            ->assertJsonPath('token_endpoint_auth_method', 'client_secret_basic')
            ->assertJsonPath('client_secret_expires_at', 0)
            ->assertJsonStructure(['client_secret']);
    });

    it('requires the initial access token when one is set', function (): void {
        config(['guardian.oauth.registration.initial_access_token' => 'let-me-in']);

        $this->postJson('/oauth/register', ['redirect_uris' => ['https://app.client.test/cb']])->assertUnauthorized()->assertJsonPath('error', 'invalid_token');
        $this->withToken('let-me-in')->postJson('/oauth/register', ['redirect_uris' => ['https://app.client.test/cb']])->assertCreated();
    });

    it('is rate limited per address', function (): void {
        config(['guardian.oauth.registration.per_minute' => 1]);

        $this->postJson('/oauth/register', ['redirect_uris' => ['https://app.client.test/cb']])->assertCreated();
        $this->postJson('/oauth/register', ['redirect_uris' => ['https://app.client.test/cb']])->assertTooManyRequests();
    });
});

it('refuses to boot with a wildcard redirect host', function (): void {
    config(['guardian.oauth.registration.redirect_hosts' => ['*']]);

    (new OAuthServiceProvider(app()))->boot();
})->throws(OAuthConfigurationException::class);

it('advertises scopes other packages register and, when asked, every ability', function (): void {
    Guardian::oauthScopes(['invoices.read' => 'Read invoices']);

    expect($this->getJson('/.well-known/oauth-authorization-server')->json('scopes_supported'))->toContain('invoices.read')->not->toContain('guardian.oauth.manage');

    config(['guardian.oauth.scopes_from_abilities' => true]);

    expect($this->getJson('/.well-known/oauth-authorization-server')->json('scopes_supported'))->toContain('guardian.oauth.manage', 'invoices.read');
});

it('accepts a private-use redirect scheme only when configured', function (): void {
    config(['guardian.oauth.registration.enabled' => true]);

    $this->postJson('/oauth/register', ['redirect_uris' => ['com.example.app:/callback']])->assertStatus(400)->assertJsonPath('error', 'invalid_redirect_uri');

    config(['guardian.oauth.registration.custom_schemes' => ['com.example.app']]);

    $this->postJson('/oauth/register', ['redirect_uris' => ['com.example.app:/callback']])->assertCreated();
});
