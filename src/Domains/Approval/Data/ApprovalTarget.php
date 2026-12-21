<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Data;

use SensitiveParameter;

/**
 * Where a method reaches the holder: the address or number a code goes to,
 * or none for a passkey or an authenticator app.
 */
final readonly class ApprovalTarget
{
    public function __construct(
        #[SensitiveParameter] public ?string $destination = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return ['destination' => $this->destination === null ? null : '[redacted]'];
    }
}
