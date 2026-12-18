<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Enums;

/**
 * Where an approval is in its lifecycle: `pending → approved → consumed`, or
 * it ends `denied`, `expired` or `cancelled`. `bypassed` (staff ran it for
 * the holder) and `skipped` (the holder opted out) are approvals that never
 * needed a code; both end consumed with the work.
 */
enum ApprovalStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Consumed = 'consumed';
    case Denied = 'denied';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
    case Bypassed = 'bypassed';
    case Skipped = 'skipped';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $status): string => $status->value, self::cases());
    }

    /**
     * Whether nothing more can happen to the approval.
     */
    public function terminal(): bool
    {
        return ! in_array($this, [self::Pending, self::Approved], true);
    }
}
