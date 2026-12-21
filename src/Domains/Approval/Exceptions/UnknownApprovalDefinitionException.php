<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Exceptions;

use RefactorCircus\Guardian\Exceptions\GuardianException;

/**
 * An action key no definition was registered for (criterion 1): the gate
 * refuses to run it rather than run it ungated.
 */
final class UnknownApprovalDefinitionException extends GuardianException
{
    protected int $status = 500;

    public static function forKey(string $key): self
    {
        return new self("No approval definition is registered for [{$key}]: register it with Approvals::define().");
    }
}
