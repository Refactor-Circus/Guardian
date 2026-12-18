<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Passport;

use Illuminate\Contracts\Config\Repository;
use League\OAuth2\Server\Exception\OAuthServerException;
use Psr\Http\Message\ServerRequestInterface;
use RefactorCircus\Guardian\Domains\ResourceServer\Services\ProtectedResources;
use RefactorCircus\Guardian\Domains\ResourceServer\Support\ResourceUri;

/**
 * RFC 8707 for the grants: reads every `resource` parameter (PHP's own
 * parser keeps only the last of a repeated one), checks each is an
 * absolute URI with no fragment naming a registered protected resource
 * (unless `guardian.oauth.resource_indicators.allow_unregistered` is on),
 * and narrows a token request to resources already granted. A refusal is
 * the `invalid_target` error.
 */
final class ResourceIndicators
{
    public function __construct(
        private readonly ProtectedResources $resources,
        private readonly Repository $config,
    ) {}

    /**
     * The canonical resources of an authorization request's query.
     *
     * @return list<string>
     *
     * @throws OAuthServerException
     */
    public function fromQuery(ServerRequestInterface $request, ?string $redirectUri = null): array
    {
        $values = self::parameters($request->getUri()->getQuery());

        if ($values === [] && $this->config->get('guardian.oauth.resource_indicators.required') === true) {
            throw self::invalidTarget('The resource parameter is required.', $redirectUri);
        }

        return $this->validate($values, $redirectUri);
    }

    /**
     * The canonical resources of a token request's body.
     *
     * @return list<string>
     *
     * @throws OAuthServerException
     */
    public function fromBody(ServerRequestInterface $request): array
    {
        $body = (string) $request->getBody();
        $values = $body !== '' ? self::parameters($body) : [];

        if ($values === []) {
            $parsed = $request->getParsedBody();
            $value = is_array($parsed) ? ($parsed['resource'] ?? null) : null;
            $values = array_values(array_filter(is_array($value) ? $value : [$value], is_string(...)));
        }

        return $this->validate($values);
    }

    /**
     * What a token may be for: the resources asked for at the token
     * endpoint, each of which must already be granted, or every granted
     * one when none is asked for (RFC 8707 §2.2).
     *
     * @param  list<string>  $granted
     * @param  list<string>  $requested
     * @return list<string>
     *
     * @throws OAuthServerException
     */
    public function narrow(array $granted, array $requested): array
    {
        if ($requested === []) {
            return $granted;
        }

        if ($granted !== [] && array_diff($requested, $granted) !== []) {
            throw self::invalidTarget('The resource was not part of the authorization grant.');
        }

        return $requested;
    }

    public static function invalidTarget(string $message, ?string $redirectUri = null): OAuthServerException
    {
        return new OAuthServerException($message, 3, 'invalid_target', 400, null, $redirectUri);
    }

    /**
     * Every `resource` (or `resource[]`) value of a query string.
     *
     * @return list<string>
     */
    public static function parameters(string $query): array
    {
        $values = [];

        foreach ($query === '' ? [] : explode('&', $query) as $pair) {
            [$name, $value] = array_pad(explode('=', $pair, 2), 2, '');

            if (in_array(urldecode($name), ['resource', 'resource[]'], true)) {
                $values[] = urldecode($value);
            }
        }

        return $values;
    }

    /**
     * @param  list<string>  $values
     * @return list<string>
     *
     * @throws OAuthServerException
     */
    private function validate(array $values, ?string $redirectUri = null): array
    {
        $resources = [];

        foreach ($values as $value) {
            $canonical = ResourceUri::canonical($value);

            if ($canonical === null) {
                throw self::invalidTarget('The resource must be an absolute URI without a fragment.', $redirectUri);
            }

            if ($this->resources->forIdentifier($canonical) === null && $this->config->get('guardian.oauth.resource_indicators.allow_unregistered') !== true) {
                throw self::invalidTarget('The resource is not one this authorization server issues tokens for.', $redirectUri);
            }

            $resources[] = $canonical;
        }

        return array_values(array_unique($resources));
    }
}
