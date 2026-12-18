<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Services;

use Illuminate\Support\Facades\RateLimiter;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\ApprovalFailedException;
use RefactorCircus\Guardian\Domains\Approval\Support\ApprovalSettings;

/**
 * The abuse controls (criterion 17): code sends per holder and per
 * destination per hour, texts per day across the app, and wrong answers
 * per holder per hour across their approvals. Counters live in Laravel's
 * rate limiter under hashed keys; a cap set to null is off.
 */
final class ApprovalLimits
{
    private const int HOUR = 3600;

    private const int DAY = 86400;

    public function __construct(private readonly ApprovalSettings $settings) {}

    /**
     * @throws ApprovalFailedException 429 when the holder or the destination had its sends this hour
     */
    public function ensureCanSend(int|string $holder, ?string $destinationHash): void
    {
        $this->ensure($this->holderSendsKey($holder), $this->settings->cap('per_user_hourly', 10));

        if ($destinationHash !== null) {
            $this->ensure($this->destinationSendsKey($destinationHash), $this->settings->cap('per_destination_hourly', 5));
        }
    }

    public function sent(int|string $holder, ?string $destinationHash, bool $sms): void
    {
        RateLimiter::hit($this->holderSendsKey($holder), self::HOUR);

        if ($destinationHash !== null) {
            RateLimiter::hit($this->destinationSendsKey($destinationHash), self::HOUR);
        }

        if ($sms) {
            RateLimiter::hit($this->smsKey(), self::DAY);
        }
    }

    /**
     * Whether a text may still go out today (the cost ceiling).
     */
    public function smsAvailable(): bool
    {
        $cap = $this->settings->cap('sms_daily', 500);

        return $cap === null || ! RateLimiter::tooManyAttempts($this->smsKey(), $cap);
    }

    /**
     * @throws ApprovalFailedException 429 when the holder answered wrong too often this hour
     */
    public function ensureCanAttempt(int|string $holder): void
    {
        $this->ensure($this->failuresKey($holder), $this->settings->cap('failed_attempts_hourly', 10));
    }

    public function failed(int|string $holder): void
    {
        RateLimiter::hit($this->failuresKey($holder), self::HOUR);
    }

    /**
     * @throws ApprovalFailedException
     */
    private function ensure(string $key, ?int $cap): void
    {
        if ($cap !== null && RateLimiter::tooManyAttempts($key, $cap)) {
            $seconds = max(RateLimiter::availableIn($key), 1);

            throw ApprovalFailedException::rateLimited(__('guardian::guardian.approval_rate_limited', ['seconds' => $seconds]), $seconds);
        }
    }

    private function holderSendsKey(int|string $holder): string
    {
        return 'guardian-approval-sends:'.hash('sha256', (string) $holder);
    }

    private function destinationSendsKey(string $destinationHash): string
    {
        return 'guardian-approval-destination:'.$destinationHash;
    }

    private function failuresKey(int|string $holder): string
    {
        return 'guardian-approval-failures:'.hash('sha256', (string) $holder);
    }

    private function smsKey(): string
    {
        return 'guardian-approval-sms:'.now()->toDateString();
    }
}
