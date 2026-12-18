<?php

declare(strict_types=1);

require_once __DIR__.'/helpers.php';

/*
 * The spike (task 1.1): RFC 8707 resource indicators on Passport 13 and
 * league/oauth2-server 9.5 without forking either, through grant subclasses
 * and Passport::useAccessTokenEntity().
 */

it('carries resource from /authorize through the consent screen to the token aud', function (): void {
    $client = oauthClient();
    [$response, $verifier] = authorizationCode(user(), $client, ['resource' => ORDERS_RESOURCE]);

    expect($response)->toHaveKey('code')->and($response['iss'])->toBe('https://app.test');

    $token = tokenRequest([
        'grant_type' => 'authorization_code',
        'client_id' => (string) $client->getKey(),
        'redirect_uri' => OAUTH_REDIRECT,
        'code_verifier' => $verifier,
        'code' => $response['code'],
        'resource' => ORDERS_RESOURCE,
    ])->assertOk();

    [$header, $claims] = jwtParts((string) $token->json('access_token'));

    expect($header['typ'])->toBe('at+jwt')
        ->and((array) $claims['aud'])->toBe([ORDERS_RESOURCE])
        ->and($claims['iat'])->toBeInt()
        ->and($claims['client_id'])->toBe((string) $client->getKey())
        ->and($claims['iss'])->toBe('https://app.test')
        ->and($claims['scope'])->toBe('orders.read');

    $refreshed = tokenRequest([
        'grant_type' => 'refresh_token',
        'client_id' => (string) $client->getKey(),
        'refresh_token' => (string) $token->json('refresh_token'),
    ])->assertOk();

    expect((array) jwtParts((string) $refreshed->json('access_token'))[1]['aud'])->toBe([ORDERS_RESOURCE]);
});
