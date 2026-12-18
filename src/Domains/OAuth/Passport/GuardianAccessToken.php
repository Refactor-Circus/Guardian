<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Passport;

use DateTimeImmutable;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Facades\URL;
use Laravel\Passport\Bridge\AccessToken;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Encoding\ChainedFormatter;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Signer\Rsa\Sha256;
use League\OAuth2\Server\CryptKeyInterface;
use League\OAuth2\Server\Entities\ScopeEntityInterface;
use RefactorCircus\Guardian\Domains\ResourceServer\Support\Jwk;
use RefactorCircus\Guardian\Domains\ResourceServer\Support\ResourceUri;
use RefactorCircus\Guardian\Support\Issuer;
use RuntimeException;
use SensitiveParameter;

/**
 * Passport's access-token entity, serialised as an RFC 9068 JWT access
 * token: header `typ: at+jwt` and the key's RFC 7638 `kid`; claims `iss`,
 * `exp`, `iat`, `nbf`, `jti`, `sub`, `client_id`, `scope`, and `aud` = the
 * resource indicators the grant bound (RFC 8707), or the default audience.
 * League's `scopes` array claim stays, for Passport's guard.
 *
 * Registered with `Passport::useAccessTokenEntity()`. league builds its JWT
 * in a private trait method, so this overrides the public `toString()` and
 * keeps its own copy of the signing key.
 */
class GuardianAccessToken extends AccessToken
{
    /**
     * `kid` per key contents, computed once per process.
     *
     * @var array<string, string>
     */
    private static array $keyIds = [];

    private ?CryptKeyInterface $signingKey = null;

    /**
     * @var list<string>
     */
    private array $audiences = [];

    public function setPrivateKey(#[SensitiveParameter] CryptKeyInterface $privateKey): void
    {
        parent::setPrivateKey($privateKey);

        $this->signingKey = $privateKey;
    }

    /**
     * @param  list<string>  $audiences
     */
    public function setAudiences(array $audiences): void
    {
        $this->audiences = array_values(array_unique($audiences));
    }

    /**
     * The token's audience: its resource indicators, or
     * `guardian.oauth.tokens.default_audience` (the application URL) when
     * none was asked for (RFC 9068 §3).
     *
     * @return list<string>
     */
    public function getAudiences(): array
    {
        if ($this->audiences !== []) {
            return $this->audiences;
        }

        $configured = app(Repository::class)->get('guardian.oauth.tokens.default_audience');

        return [ResourceUri::resolve(is_string($configured) && $configured !== '' ? $configured : URL::to('/'))];
    }

    public function toString(): string
    {
        $key = $this->signingKey ?? throw new RuntimeException('The access token has no signing key.');
        $contents = $key->getKeyContents();
        $issuer = Issuer::url();

        if ($contents === '' || $issuer === '') {
            throw new RuntimeException('The access token needs a signing key and an issuer.');
        }

        $configuration = Configuration::forAsymmetricSigner(
            new Sha256,
            InMemory::plainText($contents, $key->getPassPhrase() ?? ''),
            InMemory::plainText('empty', 'empty'),
        );

        $now = new DateTimeImmutable;
        $scopes = array_values(array_map(fn (ScopeEntityInterface $scope): string => $scope->getIdentifier(), $this->getScopes()));
        $clientId = $this->getClient()->getIdentifier();

        $builder = $configuration->builder(ChainedFormatter::withUnixTimestampDates())
            ->withHeader('typ', 'at+jwt')
            ->issuedBy($issuer)
            ->permittedFor(...array_filter($this->getAudiences(), fn (string $audience): bool => $audience !== ''))
            ->identifiedBy($this->getIdentifier())
            ->issuedAt($now)
            ->canOnlyBeUsedAfter($now)
            ->expiresAt($this->getExpiryDateTime())
            ->relatedTo($this->getUserIdentifier() ?? $clientId)
            ->withClaim('client_id', $clientId)
            ->withClaim('scope', implode(' ', $scopes))
            ->withClaim('scopes', $scopes);

        $kid = self::$keyIds[hash('sha256', $contents)] ??= (Jwk::fromPem($contents, $key->getPassPhrase())['kid'] ?? '');

        if ($kid !== '') {
            $builder = $builder->withHeader('kid', $kid);
        }

        return $builder->getToken($configuration->signer(), $configuration->signingKey())->toString();
    }
}
