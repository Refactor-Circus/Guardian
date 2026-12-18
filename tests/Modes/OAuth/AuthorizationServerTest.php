<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\Client;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;
use RefactorCircus\Guardian\Domains\OAuth\Enums\ClientRegistration;
use RefactorCircus\Guardian\Domains\OAuth\Models\OAuthClientModel;
use RefactorCircus\Guardian\Domains\OAuth\Models\OAuthGrantModel;
use RefactorCircus\Guardian\Domains\SecurityEvent\Enums\SecurityEventType;
use RefactorCircus\Guardian\Domains\SecurityEvent\Models\SecurityEventModel;
use RefactorCircus\Guardian\Tests\Fixtures\Users\PassportUser;

require_once __DIR__.'/helpers.php';

/**
 * The code flow through to tokens, for this client.
 *
 * @param  array<string, string>  $query
 * @param  array<string, string>  $token
 */
function codeTokens(Client $client, array $query = [], array $token = [], string $scope = 'orders.read'): TestResponse
{
    [$response, $verifier] = authorizationCode(user(), $client, $query, $scope);

    return tokenRequest([
        'grant_type' => 'authorization_code',
        'client_id' => (string) $client->getKey(),
        'redirect_uri' => OAUTH_REDIRECT,
        'code_verifier' => $verifier,
        'code' => $response['code'],
    ] + $token);
}

it('refuses an authorization request without an S256 code challenge', function (?string $method): void {
    $client = oauthClient();
    $query = ['scope' => 'orders.read'] + ($method === null ? [] : ['code_challenge' => pkce()[1], 'code_challenge_method' => $method]);

    $location = (string) authorizeRequest(user(), $client, $query)->assertRedirect()->headers->get('Location');
    parse_str((string) parse_url($location, PHP_URL_QUERY), $error);

    expect($error['error'])->toBe('invalid_request')
        ->and($error['iss'])->toBe('https://app.test');
})->with([null, 'plain']);

it('requires PKCE of confidential clients too', function (): void {
    $client = oauthClient(confidential: true);

    authorizeRequest(user(), $client, ['scope' => 'orders.read'])->assertRedirect();
    expect(OAuthGrantModel::query()->count())->toBe(0);
});

it('refuses the implicit and password grants', function (): void {
    $client = oauthClient();

    $implicit = authorizeRequest(user(), $client, ['response_type' => 'token', 'scope' => 'orders.read']);
    expect($implicit->baseResponse->getStatusCode())->not->toBe(200)
        ->and((string) $implicit->baseResponse->getContent())->not->toContain('auth_token');

    tokenRequest(['grant_type' => 'password', 'client_id' => (string) $client->getKey(), 'username' => 'a', 'password' => 'b'])
        ->assertStatus(400)
        ->assertJsonPath('error', 'unsupported_grant_type');
});

it('refuses a resource that is unregistered, relative or has a fragment, with invalid_target on the redirect', function (string $resource): void {
    $client = oauthClient();
    [, $challenge] = pkce();

    $location = (string) authorizeRequest(user(), $client, ['scope' => 'orders.read', 'code_challenge' => $challenge, 'code_challenge_method' => 'S256', 'resource' => $resource])
        ->assertRedirect()->headers->get('Location');
    parse_str((string) parse_url($location, PHP_URL_QUERY), $error);

    expect($error['error'])->toBe('invalid_target')
        ->and($location)->toStartWith(OAUTH_REDIRECT);
})->with(['https://elsewhere.test/api', '/api/orders', 'https://app.test/api/orders#x']);

it('requires a resource when configured to', function (): void {
    config(['guardian.oauth.resource_indicators.required' => true]);
    $client = oauthClient();
    [, $challenge] = pkce();

    $location = (string) authorizeRequest(user(), $client, ['scope' => 'orders.read', 'code_challenge' => $challenge, 'code_challenge_method' => 'S256'])
        ->assertRedirect()->headers->get('Location');

    expect($location)->toContain('error=invalid_target');
});

it('narrows aud to the requested subset and refuses a resource outside the grant', function (): void {
    $client = oauthClient();
    $resources = '&resource='.urlencode(ORDERS_RESOURCE).'&resource='.urlencode('https://app.test/guardian');

    [$verifier, $challenge] = pkce();
    $consent = authorizeRequest(user(), $client, ['scope' => 'orders.read', 'code_challenge' => $challenge, 'code_challenge_method' => 'S256'], $resources)->assertOk();
    $code = approve($consent, $client)['code'];

    $base = ['grant_type' => 'authorization_code', 'client_id' => (string) $client->getKey(), 'redirect_uri' => OAUTH_REDIRECT, 'code_verifier' => $verifier, 'code' => $code];

    tokenRequest($base + ['resource' => 'https://elsewhere.test/api'])->assertStatus(400)->assertJsonPath('error', 'invalid_target');

    // A refused exchange spends nothing: the same code narrows to one resource.
    $token = tokenRequest($base + ['resource' => ORDERS_RESOURCE])->assertOk();

    expect((array) jwtParts((string) $token->json('access_token'))[1]['aud'])->toBe([ORDERS_RESOURCE])
        ->and(OAuthGrantModel::query()->sole()->resources)->toBe([ORDERS_RESOURCE, 'https://app.test/guardian']);

    tokenRequest(['grant_type' => 'refresh_token', 'client_id' => (string) $client->getKey(), 'refresh_token' => (string) $token->json('refresh_token'), 'resource' => 'https://app.test/guardian'])
        ->assertStatus(400)
        ->assertJsonPath('error', 'invalid_target');
});

it('uses the default audience when no resource was asked for', function (): void {
    $token = codeTokens(oauthClient())->assertOk();

    expect((array) jwtParts((string) $token->json('access_token'))[1]['aud'])->toBe(['https://app.test']);
});

it('stamps the requested resource on client credentials tokens', function (): void {
    $client = app(ClientRepository::class)->createClientCredentialsGrantClient('Service');
    OAuthClientModel::query()->create(['client_id' => $client->getKey(), 'scopes' => ['orders.read'], 'registration_method' => ClientRegistration::Staff]);

    $token = tokenRequest(['grant_type' => 'client_credentials', 'client_id' => (string) $client->getKey(), 'client_secret' => (string) $client->plain_secret, 'scope' => 'orders.read', 'resource' => ORDERS_RESOURCE])->assertOk();

    $claims = jwtParts((string) $token->json('access_token'))[1];

    expect((array) $claims['aud'])->toBe([ORDERS_RESOURCE])
        ->and($claims['client_id'])->toBe((string) $client->getKey())
        ->and($claims['scope'])->toBe('orders.read');
});

it('grants no scope beyond the client profile', function (): void {
    $token = codeTokens(oauthClient(['orders.read']), scope: 'orders.read orders.write')->assertOk();

    expect(jwtParts((string) $token->json('access_token'))[1]['scope'])->toBe('orders.read');
});

it('narrows clients without a profile to unprofiled_scopes', function (): void {
    config(['guardian.oauth.clients.unprofiled_scopes' => ['orders.read']]);

    $token = codeTokens(oauthClient(null), scope: 'orders.read orders.write')->assertOk();

    expect(jwtParts((string) $token->json('access_token'))[1]['scope'])->toBe('orders.read');
});

it('authenticates its tokens on Passport\'s guard, with the right client', function (): void {
    config(['auth.providers.users.model' => PassportUser::class]);
    Route::middleware('auth:api')->get('test-oauth-me', fn () => ['user' => request()->user()?->getAuthIdentifier(), 'client' => request()->user()?->token()?->client_id]);
    $client = oauthClient();
    $user = user();
    [$response, $verifier] = authorizationCode($user, $client);
    $token = tokenRequest(['grant_type' => 'authorization_code', 'client_id' => (string) $client->getKey(), 'redirect_uri' => OAUTH_REDIRECT, 'code_verifier' => $verifier, 'code' => $response['code']])->assertOk();

    $this->app['auth']->forgetGuards();

    $this->withToken((string) $token->json('access_token'))->getJson('test-oauth-me')
        ->assertOk()
        ->assertJsonPath('user', $user->getKey())
        ->assertJsonPath('client', (string) $client->getKey());
});

it('records the grant and its approval', function (): void {
    $user = user();
    $client = oauthClient();
    authorizationCode($user, $client, ['resource' => ORDERS_RESOURCE]);

    $grant = OAuthGrantModel::query()->sole();

    expect($grant->user_id)->toEqual($user->getKey())
        ->and($grant->client_id)->toBe((string) $client->getKey())
        ->and($grant->scopes)->toBe(['orders.read'])
        ->and($grant->resources)->toBe([ORDERS_RESOURCE])
        ->and(SecurityEventModel::query()->where('type', SecurityEventType::OAuthGrantApproved)->count())->toBe(1);
});

it('revokes the token family and the grant when a rotated refresh token comes back', function (): void {
    $client = oauthClient();
    $first = codeTokens($client)->assertOk();
    $refresh = ['grant_type' => 'refresh_token', 'client_id' => (string) $client->getKey(), 'refresh_token' => (string) $first->json('refresh_token')];

    $second = tokenRequest($refresh)->assertOk();

    tokenRequest($refresh)->assertStatus(400)->assertJsonPath('error', 'invalid_grant');

    expect(OAuthGrantModel::query()->sole()->revoked_at)->not->toBeNull()
        ->and(SecurityEventModel::query()->where('type', SecurityEventType::OAuthRefreshTokenReused)->count())->toBe(1)
        ->and(Passport::token()->newQuery()->where('revoked', false)->count())->toBe(0);

    // The rotated-to token went with the family.
    tokenRequest(['refresh_token' => (string) $second->json('refresh_token')] + $refresh)->assertStatus(400);
});

it('records every access token it issues', function (): void {
    codeTokens(oauthClient())->assertOk();

    expect(SecurityEventModel::query()->where('type', SecurityEventType::OAuthTokenIssued)->count())->toBe(1);
});

it('narrows on refresh to a resource the grant holds', function (): void {
    $client = oauthClient();
    $resources = '&resource='.urlencode(ORDERS_RESOURCE).'&resource='.urlencode('https://app.test/guardian');
    [$verifier, $challenge] = pkce();
    $consent = authorizeRequest(user(), $client, ['scope' => 'orders.read', 'code_challenge' => $challenge, 'code_challenge_method' => 'S256'], $resources)->assertOk();
    $code = approve($consent, $client)['code'];

    $token = tokenRequest(['grant_type' => 'authorization_code', 'client_id' => (string) $client->getKey(), 'redirect_uri' => OAUTH_REDIRECT, 'code_verifier' => $verifier, 'code' => $code])->assertOk();
    expect((array) jwtParts((string) $token->json('access_token'))[1]['aud'])->toBe([ORDERS_RESOURCE, 'https://app.test/guardian']);

    $refreshed = tokenRequest(['grant_type' => 'refresh_token', 'client_id' => (string) $client->getKey(), 'refresh_token' => (string) $token->json('refresh_token'), 'resource' => 'https://app.test/guardian'])->assertOk();

    expect((array) jwtParts((string) $refreshed->json('access_token'))[1]['aud'])->toBe(['https://app.test/guardian']);
});
