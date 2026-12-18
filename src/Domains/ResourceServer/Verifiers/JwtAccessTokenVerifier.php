<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\ResourceServer\Verifiers;

use DateTimeInterface;
use Illuminate\Contracts\Config\Repository;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Signer;
use Lcobucci\JWT\Signer\Ecdsa;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Signer\Rsa;
use Lcobucci\JWT\Token\Parser;
use Lcobucci\JWT\UnencryptedToken;
use Lcobucci\JWT\Validation\Constraint\SignedWith;
use Lcobucci\JWT\Validation\Validator;
use RefactorCircus\Guardian\Domains\ResourceServer\Contracts\AccessTokenVerifier;
use RefactorCircus\Guardian\Domains\ResourceServer\Contracts\RevokedAccessTokens;
use RefactorCircus\Guardian\Domains\ResourceServer\Contracts\SigningKeys;
use RefactorCircus\Guardian\Domains\ResourceServer\Exceptions\InvalidAccessTokenException;
use RefactorCircus\Guardian\Domains\ResourceServer\Support\AccessTokenClaims;
use Throwable;

/**
 * Verifies JWT access tokens locally (RFC 9068 §4): the `typ` header is
 * `at+jwt` (unless `jwt.require_typ` is off), the signature checks against
 * one of the signing keys with an allowed asymmetric algorithm, the token
 * is within `nbf`/`exp` (with `jwt.leeway_seconds`), and it was not
 * revoked. Audience, issuer and scope are the middleware's checks.
 */
final class JwtAccessTokenVerifier implements AccessTokenVerifier
{
    public function __construct(
        private readonly SigningKeys $keys,
        private readonly RevokedAccessTokens $revoked,
        private readonly Repository $config,
    ) {}

    public function verify(string $token): AccessTokenClaims
    {
        if ($token === '') {
            throw InvalidAccessTokenException::because('The access token is malformed.');
        }

        try {
            $parsed = (new Parser(new JoseEncoder))->parse($token);
        } catch (Throwable) {
            throw InvalidAccessTokenException::because('The access token is malformed.');
        }

        if (! $parsed instanceof UnencryptedToken) {
            throw InvalidAccessTokenException::because('The access token is malformed.');
        }

        $this->checkType($parsed);
        $this->checkSignature($parsed);

        $claims = $this->claims($parsed);
        $this->checkTimes($claims);

        $id = $claims['jti'] ?? null;

        if (is_string($id) && $this->revoked->isRevoked($id)) {
            throw InvalidAccessTokenException::because('The access token was revoked.');
        }

        return AccessTokenClaims::fromClaims($claims);
    }

    private function checkType(UnencryptedToken $token): void
    {
        if ($this->config->get('guardian.resource_server.jwt.require_typ') === false) {
            return;
        }

        $type = $token->headers()->get('typ');

        if (! is_string($type) || ! in_array(strtolower($type), ['at+jwt', 'application/at+jwt'], true)) {
            throw InvalidAccessTokenException::because('The token is not a JWT access token (typ at+jwt).');
        }
    }

    private function checkSignature(UnencryptedToken $token): void
    {
        $signer = $this->signer($token->headers()->get('alg'));
        $keys = $this->keys->keys();
        $kid = $token->headers()->get('kid');

        if (is_string($kid) && isset($keys[$kid])) {
            $keys = [$kid => $keys[$kid]];
        }

        $validator = new Validator;

        foreach ($keys as $pem) {
            if ($pem === '') {
                continue;
            }

            try {
                if ($validator->validate($token, new SignedWith($signer, InMemory::plainText($pem)))) {
                    return;
                }
            } catch (Throwable) {
                continue;
            }
        }

        throw InvalidAccessTokenException::because('The access token signature is invalid.');
    }

    /**
     * Only asymmetric algorithms: `none` and HMAC are refused (RFC 8725 §3.1).
     */
    private function signer(mixed $algorithm): Signer
    {
        return match ($algorithm) {
            'RS256' => new Rsa\Sha256,
            'RS384' => new Rsa\Sha384,
            'RS512' => new Rsa\Sha512,
            'ES256' => new Ecdsa\Sha256,
            'ES384' => new Ecdsa\Sha384,
            default => throw InvalidAccessTokenException::because('The access token algorithm is not accepted.'),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function claims(UnencryptedToken $token): array
    {
        $claims = [];

        foreach ($token->claims()->all() as $name => $value) {
            $claims[(string) $name] = $value instanceof DateTimeInterface ? $value->getTimestamp() : $value;
        }

        return $claims;
    }

    /**
     * @param  array<string, mixed>  $claims
     */
    private function checkTimes(array $claims): void
    {
        $leeway = $this->config->get('guardian.resource_server.jwt.leeway_seconds');
        $leeway = is_numeric($leeway) ? (int) $leeway : 60;
        $now = time();

        if (! is_int($claims['exp'] ?? null) || $now > $claims['exp'] + $leeway) {
            throw InvalidAccessTokenException::because('The access token expired.');
        }

        if (is_int($claims['nbf'] ?? null) && $now < $claims['nbf'] - $leeway) {
            throw InvalidAccessTokenException::because('The access token is not valid yet.');
        }
    }
}
