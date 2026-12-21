<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Data;

/**
 * What starting a method gives the caller to show: the masked destination
 * a code went to, or the passkey assertion options to hand the browser.
 * Never the code.
 */
final readonly class ApprovalChallenge
{
    /**
     * @param  array<string, mixed>|null  $passkeyOptions
     */
    public function __construct(
        public ?string $destination = null,
        public ?array $passkeyOptions = null,
    ) {}
}
