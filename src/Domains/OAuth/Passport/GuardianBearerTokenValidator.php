<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Passport;

use League\OAuth2\Server\AuthorizationValidators\BearerTokenValidator;
use Psr\Http\Message\ServerRequestInterface;

/**
 * league reads the client from `aud[0]`; RFC 9068 tokens carry the
 * resource there and the client in `client_id`. This reads `client_id`
 * when the (already verified) token has one, so Passport's guard finds the
 * right client, and `aud[0]` for tokens issued before Guardian's profile.
 */
final class GuardianBearerTokenValidator extends BearerTokenValidator
{
    public function validateAuthorization(ServerRequestInterface $request): ServerRequestInterface
    {
        $request = parent::validateAuthorization($request);

        $header = $request->getHeader('authorization')[0] ?? '';
        $jwt = trim((string) preg_replace('/^\s*Bearer\s/i', '', $header));
        $payload = explode('.', $jwt)[1] ?? '';
        $claims = json_decode((string) base64_decode(strtr($payload, '-_', '+/'), true), true);

        if (is_array($claims) && is_string($claims['client_id'] ?? null)) {
            return $request->withAttribute('oauth_client_id', $claims['client_id']);
        }

        return $request;
    }
}
