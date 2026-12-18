<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use Laravel\Passport\Passport;
use RefactorCircus\Guardian\Domains\OAuth\Models\OAuthClientModel;
use RefactorCircus\Guardian\Domains\OAuth\Passport\ClientMetadataDocuments;
use RefactorCircus\Guardian\Domains\OAuth\Support\PublicHosts;

require_once __DIR__.'/helpers.php';

const DOCUMENT_URL = 'https://mcp.client.test/oauth/client.json';

/**
 * Pretend every host but `internal.client.test` resolves to a public address.
 */
function fakeDns(): void
{
    app()->instance(PublicHosts::class, new class extends PublicHosts
    {
        protected function resolve(string $host): array
        {
            return [$host === 'internal.client.test' ? '10.0.0.5' : '203.0.113.10'];
        }
    });
    app()->forgetInstance(ClientMetadataDocuments::class);
    Passport::$clientResolver = app(ClientMetadataDocuments::class)->resolver();
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function clientDocument(array $overrides = []): array
{
    return $overrides + [
        'client_id' => DOCUMENT_URL,
        'client_name' => 'MCP Client',
        'redirect_uris' => [OAUTH_REDIRECT],
        'grant_types' => ['authorization_code', 'refresh_token'],
        'token_endpoint_auth_method' => 'none',
    ];
}

beforeEach(function (): void {
    config(['guardian.oauth.client_metadata_documents.enabled' => true, 'guardian.oauth.registration.default_scopes' => ['mcp:use']]);
    fakeDns();
});

it('completes the code flow for a client known only by its metadata document URL', function (): void {
    Http::fake([DOCUMENT_URL => Http::response(clientDocument(), 200, ['Cache-Control' => 'max-age=600'])]);
    [$verifier, $challenge] = pkce();

    test()->actingAs(user(), 'web');
    Passport::authorizationView(fn (array $parameters) => response()->json(['auth_token' => $parameters['authToken']]));

    $consent = $this->get('/oauth/authorize?'.http_build_query([
        'client_id' => DOCUMENT_URL, 'redirect_uri' => OAUTH_REDIRECT, 'response_type' => 'code', 'state' => 'xyz',
        'scope' => 'mcp:use orders.read', 'code_challenge' => $challenge, 'code_challenge_method' => 'S256',
    ]))->assertOk();

    $redirect = $this->post('/oauth/authorize', ['state' => 'xyz', 'client_id' => DOCUMENT_URL, 'auth_token' => $consent->json('auth_token')])->assertRedirect();
    parse_str((string) parse_url((string) $redirect->headers->get('Location'), PHP_URL_QUERY), $query);

    $token = tokenRequest(['grant_type' => 'authorization_code', 'client_id' => DOCUMENT_URL, 'redirect_uri' => OAUTH_REDIRECT, 'code_verifier' => $verifier, 'code' => (string) $query['code']])->assertOk();

    $claims = jwtParts((string) $token->json('access_token'))[1];
    $profile = OAuthClientModel::query()->where('metadata_document_url', DOCUMENT_URL)->sole();

    expect($claims['scope'])->toBe('mcp:use')
        ->and($claims['client_id'])->toBe(ClientMetadataDocuments::clientKey(DOCUMENT_URL))
        ->and($profile->scopes)->toBe(['mcp:use'])
        ->and($profile->registration_method->value)->toBe('metadata_document');
});

it('refuses documents that do not describe the client safely', function (array $document): void {
    Http::fake([DOCUMENT_URL => Http::response($document)]);

    expect(app(ClientMetadataDocuments::class)->resolve(DOCUMENT_URL, null))->toBeNull();
})->with([
    'another client_id' => [clientDocument(['client_id' => 'https://evil.test/c.json'])],
    'a secret-based auth method' => [clientDocument(['token_endpoint_auth_method' => 'client_secret_basic'])],
    'an http redirect' => [clientDocument(['redirect_uris' => ['http://mcp.client.test/cb']])],
    'no name' => [clientDocument(['client_name' => ''])],
    'another grant' => [clientDocument(['grant_types' => ['client_credentials']])],
]);

it('fetches nothing from private hosts, plain http, redirects, big bodies or while off', function (): void {
    Http::fake([
        'https://internal.client.test/*' => Http::response(clientDocument(['client_id' => 'https://internal.client.test/c.json'])),
        'https://mcp.client.test/moved.json' => Http::response('', 302, ['Location' => DOCUMENT_URL]),
        'https://mcp.client.test/big.json' => Http::response(str_repeat(' ', 6000).json_encode(clientDocument(['client_id' => 'https://mcp.client.test/big.json']))),
    ]);
    $documents = app(ClientMetadataDocuments::class);

    expect($documents->resolve('https://internal.client.test/c.json', null))->toBeNull()
        ->and($documents->resolve('http://mcp.client.test/c.json', null))->toBeNull()
        ->and($documents->resolve('https://mcp.client.test/', null))->toBeNull()
        ->and($documents->resolve('https://mcp.client.test/moved.json', null))->toBeNull()
        ->and($documents->resolve('https://mcp.client.test/big.json', null))->toBeNull();

    config(['guardian.oauth.client_metadata_documents.enabled' => false]);
    expect($documents->resolve(DOCUMENT_URL, null))->toBeNull();
    Http::assertSentCount(2);
});

it('limits documents to the allowed hosts', function (): void {
    config(['guardian.oauth.client_metadata_documents.allowed_hosts' => ['*.trusted.test']]);
    Http::fake();

    expect(app(ClientMetadataDocuments::class)->resolve(DOCUMENT_URL, null))->toBeNull();
    Http::assertNothingSent();
});
