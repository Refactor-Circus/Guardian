<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Services;

use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalCodePolicy;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalCodeModel;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Guardian\Domains\TwoFactor\Support\CodeHash;
use RefactorCircus\Guardian\Domains\TwoFactor\Support\Digits;
use SensitiveParameter;

/**
 * Approval codes (criterion 14, W-1): CSPRNG digits, kept only as an HMAC
 * under the context `approval:{id}`, so a code approves that approval and
 * nothing else (and never passes sign-in, whose codes use another context
 * and table). One live code per approval: a resend replaces it. Attempts
 * are counted on the approval, across resends.
 */
final class ApprovalCodes
{
    /**
     * Make the approval's code, replacing any earlier one; answers it for
     * sending, never to keep.
     */
    public function issue(ApprovalModel $approval, ApprovalCodePolicy $policy): string
    {
        $code = Digits::random($policy->length);

        ApprovalCodeModel::query()->where('approval_id', $approval->id)->get()->each->delete();

        ApprovalCodeModel::query()->create([
            'approval_id' => $approval->id,
            'code_hash' => CodeHash::of($code, self::context($approval)),
            'expires_at' => $approval->expires_at,
        ]);

        return $code;
    }

    /**
     * Whether the code is the approval's current one and still valid,
     * compared in constant time.
     */
    public function matches(ApprovalModel $approval, #[SensitiveParameter] string $code): bool
    {
        $code = preg_replace('/\s+/', '', $code) ?? '';
        $stored = ApprovalCodeModel::query()->where('approval_id', $approval->id)->first();

        if ($stored === null || $stored->expires_at->isPast() || ! ctype_digit($code)) {
            return false;
        }

        return CodeHash::matches($stored->code_hash, $code, self::context($approval));
    }

    /**
     * Forget the approval's code once it is no longer needed.
     */
    public function forget(ApprovalModel $approval): void
    {
        ApprovalCodeModel::query()->where('approval_id', $approval->id)->get()->each->delete();
    }

    private static function context(ApprovalModel $approval): string
    {
        return 'approval:'.$approval->id;
    }
}
