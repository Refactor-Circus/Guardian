<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Passport;

use Laravel\Passport\Passport;
use League\OAuth2\Server\CryptKey;
use RefactorCircus\Guardian\Domains\ResourceServer\Contracts\SigningKeys;
use RefactorCircus\Guardian\Domains\ResourceServer\Support\Jwk;

/**
 * Passport's RSA key pair as Passport itself loads it (`passport.*_key`
 * config, else `oauth-*.key` files): the private key signs, the public key
 * is the resource server's local signing key and the JWKS.
 */
final class PassportKeys implements SigningKeys
{
    public function cryptKey(string $type): CryptKey
    {
        $configured = config("passport.{$type}_key");
        $key = str_replace('\\n', "\n", is_string($configured) ? $configured : '');

        if ($key === '') {
            $key = 'file://'.Passport::keyPath('oauth-'.$type.'.key');
        }

        return new CryptKey($key, null, Passport::$validateKeyPermissions);
    }

    public function keys(): array
    {
        $pem = $this->cryptKey('public')->getKeyContents();
        $jwk = Jwk::fromPem($pem);

        return $jwk === null ? [] : [$jwk['kid'] => $pem];
    }

    /**
     * The JWKS (RFC 7517 §5) of the public key.
     *
     * @return array{keys: list<array<string, string>>}
     */
    public function jwks(): array
    {
        $jwk = Jwk::fromPem($this->cryptKey('public')->getKeyContents());

        return ['keys' => $jwk === null ? [] : [$jwk]];
    }
}
