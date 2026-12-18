<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Exceptions;

use RefactorCircus\Guardian\Exceptions\GuardianException;

/**
 * A definition Guardian will not register (criterion 1): a malformed key,
 * an empty title, an unknown minimum method, or a key another definition
 * already holds.
 */
final class InvalidApprovalDefinitionException extends GuardianException
{
    protected int $status = 500;

    public static function badKey(string $key): self
    {
        return new self("The approval action key [{$key}] must be dotted lowercase letters, digits, '-' or '_', at most 64 characters.");
    }

    public static function noTitle(string $key): self
    {
        return new self("The approval definition [{$key}] needs a title.");
    }

    public static function unknownMethod(string $key, string $method): self
    {
        return new self("The approval definition [{$key}] names the unknown method [{$method}].");
    }

    public static function taken(string $key, string $class): self
    {
        return new self("The approval action key [{$key}] is already registered by [{$class}].");
    }
}
