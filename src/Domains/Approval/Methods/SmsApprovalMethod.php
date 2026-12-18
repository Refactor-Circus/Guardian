<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Methods;

use RefactorCircus\Guardian\Domains\Approval\Contracts\ApprovalMethod;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalMethodStrength;
use RefactorCircus\Guardian\Domains\Approval\Support\ApprovalSettings;

/**
 * A code by text, stating the title and summary (criterion 11): a
 * restricted authenticator under NIST SP 800-63B-4, offered only while
 * `guardian.approvals.methods.sms.enabled` is strictly true.
 */
final class SmsApprovalMethod implements ApprovalMethod
{
    use SendsApprovalCodes;

    public function name(): string
    {
        return ApprovalMethodStrength::Sms->value;
    }

    public function strength(): int
    {
        return ApprovalMethodStrength::Sms->rank();
    }

    protected function usable(): bool
    {
        return app(ApprovalSettings::class)->smsEnabled();
    }
}
