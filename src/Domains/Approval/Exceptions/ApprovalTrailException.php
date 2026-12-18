<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Exceptions;

use RefactorCircus\Guardian\Exceptions\GuardianException;

/**
 * An attempt to change an approval's trail, which is append-only
 * (criterion 22).
 */
final class ApprovalTrailException extends GuardianException
{
    public static function appendOnly(): self
    {
        return new self('An approval trail entry is never changed: append a new one.');
    }
}
