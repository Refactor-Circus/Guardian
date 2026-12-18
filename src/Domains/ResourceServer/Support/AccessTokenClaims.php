<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\ResourceServer\Support;

/**
 * What a verified access token says (RFC 9068 §2.2, RFC 7662 §2.2):
 * attached to the request by `guardian.resource` as `guardian.access_token`.
 * Never holds the token itself.
 */
final readonly class AccessTokenClaims
{
    /**
     * @param  list<string>  $audience
     * @param  list<string>  $scopes
     * @param  array<string, mixed>  $claims  every claim, for what is not named here
     */
    public function __construct(
        public ?string $issuer,
        public ?string $subject,
        public ?string $clientId,
        public array $audience,
        public array $scopes,
        public ?int $expiresAt,
        public ?string $id,
        public array $claims = [],
    ) {}

    /**
     * Build from a claim set (a JWT's, or an introspection answer).
     *
     * @param  array<string, mixed>  $claims
     */
    public static function fromClaims(array $claims): self
    {
        $audience = $claims['aud'] ?? [];
        $scope = $claims['scope'] ?? null;

        return new self(
            issuer: self::string($claims['iss'] ?? null),
            subject: self::string($claims['sub'] ?? null),
            clientId: self::string($claims['client_id'] ?? null),
            audience: array_values(array_filter(is_array($audience) ? $audience : [$audience], is_string(...))),
            scopes: is_string($scope)
                ? array_values(array_filter(explode(' ', $scope)))
                : array_values(array_filter(is_array($claims['scopes'] ?? null) ? $claims['scopes'] : [], is_string(...))),
            expiresAt: is_numeric($claims['exp'] ?? null) ? (int) $claims['exp'] : null,
            id: self::string($claims['jti'] ?? null),
            claims: $claims,
        );
    }

    public function hasScope(string $scope): bool
    {
        return in_array($scope, $this->scopes, true) || in_array('*', $this->scopes, true);
    }

    public function isFor(string $resource): bool
    {
        $resource = ResourceUri::canonical($resource) ?? $resource;

        foreach ($this->audience as $audience) {
            if ((ResourceUri::canonical($audience) ?? $audience) === $resource) {
                return true;
            }
        }

        return false;
    }

    private static function string(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : (is_int($value) ? (string) $value : null);
    }
}
