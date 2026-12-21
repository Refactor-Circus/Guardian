<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Enums;

/**
 * Every entry an approval's append-only trail can hold (criterion 22).
 */
enum ApprovalEventType: string
{
    case Requested = 'requested';
    case ChallengeSent = 'challenge_sent';
    case DeliveryFailed = 'delivery_failed';
    case Approved = 'approved';
    case WrongCode = 'wrong_code';
    case Denied = 'denied';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
    case Bypassed = 'bypassed';
    case Skipped = 'skipped';
    case Consumed = 'consumed';
    case Completed = 'completed';
    case WorkFailed = 'work_failed';
    case RateLimited = 'rate_limited';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $type): string => $type->value, self::cases());
    }
}
