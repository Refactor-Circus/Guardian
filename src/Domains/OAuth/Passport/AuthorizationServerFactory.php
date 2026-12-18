<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Passport;

use Closure;
use DateInterval;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Laravel\Passport\Bridge;
use Laravel\Passport\Passport;
use League\OAuth2\Server\AuthorizationServer;
use League\OAuth2\Server\Grant\DeviceCodeGrant;
use League\OAuth2\Server\ResourceServer;
use RefactorCircus\Guardian\Domains\OAuth\Passport\Grants\GuardianAuthCodeGrant;
use RefactorCircus\Guardian\Domains\OAuth\Passport\Grants\GuardianClientCredentialsGrant;
use RefactorCircus\Guardian\Domains\OAuth\Passport\Grants\GuardianRefreshTokenGrant;
use RefactorCircus\Guardian\Domains\OAuth\Services\GrantLedger;

/**
 * Builds Passport's `AuthorizationServer` as Passport does (its
 * repositories, keys, encryption key, TTLs, default scope and refresh
 * rotation), but with only the OAuth 2.1 grants, each Guardian's: the
 * authorization code (S256 PKCE, resource indicators, RFC 9207), refresh
 * token (resources kept, reuse detection), client credentials (resource
 * indicators) and, while Passport serves it, the device code. Implicit and
 * password are never enabled. Also builds the `ResourceServer` with
 * Guardian's bearer validator.
 */
final class AuthorizationServerFactory
{
    public function __construct(
        private readonly Application $app,
        private readonly PassportKeys $keys,
    ) {}

    /**
     * Rebuild Passport's `AuthorizationServer` and `ResourceServer` with
     * Guardian's grants and bearer validator while `$enabled()` says so;
     * read as they resolve, so provider order does not matter.
     *
     * @param  Closure(): bool  $enabled
     */
    public static function extend(Application $app, Closure $enabled): void
    {
        $app->extend(AuthorizationServer::class, fn (AuthorizationServer $server, Application $app): AuthorizationServer => $enabled()
            ? $app->make(self::class)->authorizationServer()
            : $server);

        $app->extend(ResourceServer::class, fn (ResourceServer $server, Application $app): ResourceServer => $enabled()
            ? $app->make(self::class)->resourceServer()
            : $server);
    }

    public function authorizationServer(): AuthorizationServer
    {
        $server = new AuthorizationServer(
            $this->app->make(Bridge\ClientRepository::class),
            $this->app->make(Bridge\AccessTokenRepository::class),
            $this->app->make(GuardianScopeRepository::class),
            $this->keys->cryptKey('private'),
            Passport::tokenEncryptionKey($this->app->make('encrypter')),
            Passport::$authorizationServerResponseType,
        );

        $server->setDefaultScope(Passport::$defaultScope);
        $server->revokeRefreshTokens(Passport::$revokeRefreshTokenAfterUse);

        $indicators = $this->app->make(ResourceIndicators::class);
        $bindings = $this->app->make(ResourceBindings::class);

        $authCode = new GuardianAuthCodeGrant(
            $this->app->make(Bridge\AuthCodeRepository::class),
            $this->app->make(Bridge\RefreshTokenRepository::class),
            new DateInterval('PT10M'),
            $indicators,
            $bindings,
            $this->app->make(GrantLedger::class),
        );
        $authCode->setRefreshTokenTTL(Passport::refreshTokensExpireIn());
        $server->enableGrantType($authCode, Passport::tokensExpireIn());

        $refresh = new GuardianRefreshTokenGrant(
            $this->app->make(Bridge\RefreshTokenRepository::class),
            $indicators,
            $bindings,
            $this->app->make(RefreshTokenReuse::class),
        );
        $refresh->setRefreshTokenTTL(Passport::refreshTokensExpireIn());
        $server->enableGrantType($refresh, Passport::tokensExpireIn());

        $server->enableGrantType(new GuardianClientCredentialsGrant($indicators, $bindings), Passport::clientCredentialsTokensExpireIn());

        if (Passport::$deviceCodeGrantEnabled && Route::has('passport.device')) {
            $device = new DeviceCodeGrant(
                $this->app->make(Bridge\DeviceCodeRepository::class),
                $this->app->make(Bridge\RefreshTokenRepository::class),
                new DateInterval('PT10M'),
                route('passport.device'),
                5,
            );
            $device->setRefreshTokenTTL(Passport::refreshTokensExpireIn());
            $device->setIncludeVerificationUriComplete(true);
            $device->setIntervalVisibility(true);
            $server->enableGrantType($device, Passport::tokensExpireIn());
        }

        return $server;
    }

    public function resourceServer(): ResourceServer
    {
        $tokens = $this->app->make(Bridge\AccessTokenRepository::class);

        return new ResourceServer($tokens, $this->keys->cryptKey('public'), new GuardianBearerTokenValidator($tokens));
    }

    /**
     * The grant types the server enables, for the metadata document.
     *
     * @return list<string>
     */
    public static function grantTypes(): array
    {
        return [
            'authorization_code',
            'refresh_token',
            'client_credentials',
            ...(Passport::$deviceCodeGrantEnabled && Route::has('passport.device') ? ['urn:ietf:params:oauth:grant-type:device_code'] : []),
        ];
    }
}
