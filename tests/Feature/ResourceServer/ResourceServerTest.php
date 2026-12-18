<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Laravel\Passport\Bridge\AccessToken;
use Laravel\Passport\Passport;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Encoding\ChainedFormatter;
use Lcobucci\JWT\Signer\Hmac\Sha256 as HmacSha256;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Signer\Rsa\Sha256;
use RefactorCircus\Guardian\Domains\ResourceServer\Exceptions\ProtectedResourceException;
use RefactorCircus\Guardian\Domains\ResourceServer\Services\ProtectedResources;
use RefactorCircus\Guardian\Domains\ResourceServer\Support\Jwk;
use RefactorCircus\Guardian\Domains\ResourceServer\Support\ProtectedResource;
use RefactorCircus\Guardian\Facades\Guardian;

/**
 * An RSA key pair standing in for another authorization server's.
 *
 * @return array{private: string, public: string}
 */
function foreignKeys(): array
{
    static $keys = null;

    if ($keys === null) {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $private);
        $keys = ['private' => (string) $private, 'public' => (string) openssl_pkey_get_details($key)['key']];
    }

    return $keys;
}

/**
 * A JWT access token from `https://as.test`, signed with foreignKeys().
 *
 * @param  array<string, mixed>  $claims
 */
function foreignToken(array $claims = [], string $typ = 'at+jwt', ?string $kid = null): string
{
    $keys = foreignKeys();
    $config = Configuration::forAsymmetricSigner(new Sha256, InMemory::plainText($keys['private']), InMemory::plainText($keys['public']));
    $now = new DateTimeImmutable;
    $builder = $config->builder(ChainedFormatter::withUnixTimestampDates())
        ->withHeader('typ', $typ)
        ->withHeader('kid', $kid ?? Jwk::fromPem($keys['public'])['kid'])
        ->issuedBy((string) ($claims['iss'] ?? 'https://as.test'))
        ->permittedFor(...(array) ($claims['aud'] ?? ['http://localhost/api/reports']))
        ->relatedTo('42')
        ->identifiedBy('jti-1')
        ->issuedAt($now)
        ->expiresAt($now->modify((string) ($claims['expires'] ?? '+1 hour')))
        ->withClaim('client_id', 'client-1')
        ->withClaim('scope', (string) ($claims['scope'] ?? 'reports.read'));

    return $builder->getToken($config->signer(), $config->signingKey())->toString();
}

beforeEach(function (): void {
    config([
        'guardian.resource_server.jwt.jwks_uri' => 'https://as.test/jwks',
    ]);
    Http::fake(['https://as.test/jwks' => Http::response(['keys' => [Jwk::fromPem(foreignKeys()['public'])]])]);

    Guardian::protectResource(ProtectedResource::make('reports', '/api/reports')->scopes(['reports.read'])->authorizationServers(['https://as.test'])->covers('api/reports'));
    Route::middleware('guardian.resource:reports,reports.read')->get('api/reports', fn () => ['ok' => true]);
    Route::middleware('guardian.resource')->get('api/reports/latest', fn () => ['ok' => true]);
});

it('keeps Passport as it is while the authorization server is off', function (): void {
    expect(Passport::$accessTokenEntity)->toBe(AccessToken::class)
        ->and(Route::has('guardian.protocol.authorization-server'))->toBeFalse()
        ->and(Route::has('guardian.protocol.revoke'))->toBeFalse()
        ->and(Route::has('guardian.protocol.protected-resource.path'))->toBeTrue();
});

it('accepts another server\'s token checked against its JWKS', function (): void {
    $this->withToken(foreignToken())->getJson('api/reports')->assertOk();
    $this->withToken(foreignToken())->getJson('api/reports/latest')->assertOk();
});

it('refuses an expired token, a wrong typ, an untrusted issuer, an HMAC token and a missing scope', function (): void {
    $this->withToken(foreignToken(['expires' => '-5 minutes']))->getJson('api/reports')->assertUnauthorized();
    $this->withToken(foreignToken(typ: 'JWT'))->getJson('api/reports')->assertUnauthorized();
    $this->withToken(foreignToken(['iss' => 'https://evil.test']))->getJson('api/reports')->assertUnauthorized();
    $this->withToken(foreignToken(['scope' => 'other']))->getJson('api/reports')->assertForbidden();

    $hmac = Configuration::forSymmetricSigner(new HmacSha256, InMemory::plainText(str_repeat('k', 32)));
    $forged = $hmac->builder()->withHeader('typ', 'at+jwt')->issuedBy('https://as.test')->permittedFor('http://localhost/api/reports')
        ->withClaim('scope', 'reports.read')->expiresAt(new DateTimeImmutable('+1 hour'))->getToken($hmac->signer(), $hmac->signingKey())->toString();

    $this->withToken($forged)->getJson('api/reports')->assertUnauthorized();
});

it('asks the authorization server when configured to introspect', function (): void {
    config([
        'guardian.resource_server.verifier' => 'introspection',
        'guardian.resource_server.introspection' => ['endpoint' => 'https://as.test/introspect', 'client_id' => 'rs', 'client_secret' => 'secret', 'cache_seconds' => 60],
    ]);
    Http::fake([
        'https://as.test/introspect' => Http::sequence()
            ->push(['active' => true, 'iss' => 'https://as.test', 'aud' => 'http://localhost/api/reports', 'scope' => 'reports.read', 'sub' => '42', 'exp' => time() + 600])
            ->push(['active' => false]),
    ]);

    $this->withToken('opaque-1')->getJson('api/reports')->assertOk();
    $this->withToken('opaque-1')->getJson('api/reports')->assertOk();
    $this->withToken('opaque-2')->getJson('api/reports')->assertUnauthorized();

    Http::assertSent(fn ($request): bool => $request->url() === 'https://as.test/introspect' && $request->hasHeader('Authorization', 'Basic '.base64_encode('rs:secret')));
    Http::assertSentCount(2);
});

it('fails loud for a resource nobody registered or an unknown verifier', function (): void {
    Route::middleware('guardian.resource:nope')->get('api/nope', fn () => []);
    $this->withoutExceptionHandling();

    expect(fn () => $this->getJson('api/nope'))->toThrow(ProtectedResourceException::class);

    config(['guardian.resource_server.verifier' => 'magic']);
    expect(fn () => $this->withToken('x')->getJson('api/reports'))->toThrow(ProtectedResourceException::class);
});

it('fails loud for a configured resource without a uri, and serves no root document nobody registered', function (): void {
    $this->getJson('/.well-known/oauth-protected-resource')->assertNotFound();

    config(['guardian.resource_server.resources' => ['broken' => ['name' => 'No URI']]]);
    app()->forgetInstance(ProtectedResources::class);

    expect(fn () => Guardian::resources())->toThrow(ProtectedResourceException::class);
});
