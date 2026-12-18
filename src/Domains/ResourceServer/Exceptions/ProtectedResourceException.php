<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\ResourceServer\Exceptions;

use RefactorCircus\Guardian\Exceptions\GuardianException;

/**
 * A protected resource that is not registered, or one the config describes
 * wrongly: both are wiring mistakes, so they fail loud.
 */
final class ProtectedResourceException extends GuardianException
{
    public static function unknown(string $key): self
    {
        return new self("[{$key}] is not a registered protected resource: add it to guardian.resource_server.resources or register it with Guardian::protectResource().");
    }

    public static function uncovered(string $path): self
    {
        return new self("No registered protected resource covers [/{$path}]: name one in the middleware (guardian.resource:{key}) or give a resource that path.");
    }

    public static function unknownVerifier(string $verifier): self
    {
        return new self("The access token verifier [{$verifier}] is not 'jwt', 'introspection' or a class implementing AccessTokenVerifier.");
    }

    public static function invalidConfig(string $key): self
    {
        return new self("guardian.resource_server.resources.{$key} needs at least a string 'uri'.");
    }
}
