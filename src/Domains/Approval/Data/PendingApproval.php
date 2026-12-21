<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Data;

use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;

/**
 * An approval waiting for its holder, with what to show the caller: the
 * challenge (masked destination, passkey options) and the methods the
 * holder could switch to.
 */
final readonly class PendingApproval
{
    /**
     * @param  list<string>  $methods
     */
    public function __construct(
        public ApprovalModel $approval,
        public ApprovalChallenge $challenge,
        public array $methods = [],
    ) {}
}
