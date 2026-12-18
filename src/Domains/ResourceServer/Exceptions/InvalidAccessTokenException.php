<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\ResourceServer\Exceptions;

use RefactorCircus\Guardian\Exceptions\GuardianException;

/**
 * A bearer token the resource server refuses (RFC 6750 §3.1): `invalid_token`
 * answers 401, `insufficient_scope` 403. The message is the
 * `error_description`; it never quotes the token.
 */
final class InvalidAccessTokenException extends GuardianException
{
    public private(set) string $error = 'invalid_token';

    public static function because(string $reason): self
    {
        return new self($reason);
    }

    public static function insufficientScope(string $reason): self
    {
        $exception = new self($reason);
        $exception->error = 'insufficient_scope';

        return $exception;
    }
}
