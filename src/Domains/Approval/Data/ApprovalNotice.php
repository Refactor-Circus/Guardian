<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Data;

/**
 * The warning a holder accepts to opt out of approvals for one action
 * (criteria 20, 21), with its version. Consent counts only for the version
 * it was given to: a new version needs fresh consent.
 */
final readonly class ApprovalNotice
{
    public function __construct(
        public string $version,
        public string $text,
    ) {}
}
