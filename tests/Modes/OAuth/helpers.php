<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\Client;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;
use RefactorCircus\Guardian\Domains\OAuth\Enums\ClientRegistration;
use RefactorCircus\Guardian\Domains\OAuth\Models\OAuthClientModel;
use Workbench\App\Models\User;

const OAUTH_REDIRECT = 'https://client.test/callback';

const ORDERS_RESOURCE = 'https://app.test/api/orders';

/**
 * A Passport authorization-code client with a Guardian profile allowing
 * the given scopes (none: no profile).
 *
 * @param  list<string>|null  $scopes
 */
function oauthClient(?array $scopes = ['orders.read', 'orders.write', 'mcp:use'], bool $confidential = false): Client
{
    $client = app(ClientRepository::class)->createAuthorizationCodeGrantClient('Test client', [OAUTH_REDIRECT], $confidential);

    if ($scopes !== null) {
        OAuthClientModel::query()->create(['client_id' => $client->getKey(), 'scopes' => $scopes, 'registration_method' => ClientRegistration::Staff]);
    }

    return $client;
}

/**
 * A PKCE verifier and its S256 challenge.
 *
 * @return array{0: string, 1: string}
 */
function pkce(): array
{
    $verifier = bin2hex(random_bytes(32));

    return [$verifier, rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=')];
}

/**
 * GET /oauth/authorize as the user, with Passport's consent screen
 * answering its auth token as JSON.
 *
 * @param  array<string, string>  $query
 */
function authorizeRequest(User $user, Client $client, array $query, string $extra = ''): TestResponse
{
    Passport::authorizationView(fn (array $parameters) => response()->json(['auth_token' => $parameters['authToken']]));

    // Passport's authorization controller holds the guard it was built
    // with, and the router keeps the controller: a second user in one test
    // needs both fresh, as a new request in a real app has.
    app('auth')->forgetGuards();
    foreach (Route::getRoutes()->getRoutes() as $route) {
        if (str_starts_with((string) $route->getName(), 'passport.authorizations.')) {
            $route->flushController();
        }
    }
    test()->flushSession();
    test()->actingAs($user, 'web');

    return test()->get('/oauth/authorize?'.http_build_query([
        'client_id' => $client->getKey(),
        'redirect_uri' => OAUTH_REDIRECT,
        'response_type' => 'code',
        'state' => 'xyz',
    ] + $query).$extra);
}

/**
 * Approve on the consent screen; the redirect's query.
 *
 * @return array<string, string>
 */
function approve(TestResponse $consent, Client $client): array
{
    $redirect = test()->post('/oauth/authorize', ['state' => 'xyz', 'client_id' => $client->getKey(), 'auth_token' => $consent->json('auth_token')]);
    $redirect->assertRedirect();
    parse_str((string) parse_url((string) $redirect->headers->get('Location'), PHP_URL_QUERY), $query);

    /** @var array<string, string> */
    return $query;
}

/**
 * The full code flow: authorize (with these extra query parameters),
 * approve, and the authorization response's query.
 *
 * @param  array<string, string>  $query
 * @return array{0: array<string, string>, 1: string}
 */
function authorizationCode(User $user, Client $client, array $query = [], string $scope = 'orders.read'): array
{
    [$verifier, $challenge] = pkce();
    $consent = authorizeRequest($user, $client, ['scope' => $scope, 'code_challenge' => $challenge, 'code_challenge_method' => 'S256'] + $query);

    // Passport skips the consent screen when the user already approved
    // these scopes for this client.
    if ($consent->isRedirect()) {
        parse_str((string) parse_url((string) $consent->headers->get('Location'), PHP_URL_QUERY), $approved);

        /** @var array<string, string> $approved */
        return [$approved, $verifier];
    }

    $consent->assertOk();

    return [approve($consent, $client), $verifier];
}

/**
 * POST /oauth/token.
 *
 * @param  array<string, string>  $parameters
 */
function tokenRequest(array $parameters, string $extra = ''): TestResponse
{
    return test()->call('POST', '/oauth/token', $parameters, [], [], ['CONTENT_TYPE' => 'application/x-www-form-urlencoded', 'HTTP_ACCEPT' => 'application/json'], http_build_query($parameters).$extra);
}

/**
 * A JWT's header and claims, unverified.
 *
 * @return array{0: array<string, mixed>, 1: array<string, mixed>}
 */
function jwtParts(string $jwt): array
{
    [$header, $claims] = explode('.', $jwt);

    /** @var array{0: array<string, mixed>, 1: array<string, mixed>} */
    return [
        json_decode((string) base64_decode(strtr($header, '-_', '+/')), true),
        json_decode((string) base64_decode(strtr($claims, '-_', '+/')), true),
    ];
}

/**
 * An access token from the code flow: for these resources and scopes.
 *
 * @return array{access_token: string, refresh_token: string}
 */
function issuedTokens(Client $client, ?string $resource = ORDERS_RESOURCE, string $scope = 'orders.read', ?User $user = null): array
{
    [$response, $verifier] = authorizationCode($user ?? user(), $client, $resource === null ? [] : ['resource' => $resource], $scope);

    $token = tokenRequest([
        'grant_type' => 'authorization_code',
        'client_id' => (string) $client->getKey(),
        'redirect_uri' => OAUTH_REDIRECT,
        'code_verifier' => $verifier,
        'code' => $response['code'],
    ])->assertOk();

    app('auth')->forgetGuards();

    return ['access_token' => (string) $token->json('access_token'), 'refresh_token' => (string) $token->json('refresh_token')];
}

/**
 * A confidential client whose profile may introspect, and its secret.
 *
 * @return array{0: Client, 1: string}
 */
function resourceServerClient(): array
{
    $client = app(ClientRepository::class)->createClientCredentialsGrantClient('Resource server');
    OAuthClientModel::query()->create(['client_id' => $client->getKey(), 'scopes' => [], 'registration_method' => ClientRegistration::Staff, 'can_introspect' => true]);

    return [$client, (string) $client->plain_secret];
}
