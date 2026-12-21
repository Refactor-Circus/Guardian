<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Tests\Fixtures;

use RefactorCircus\Guardian\Domains\TwoFactor\Contracts\SmsTransport;

/**
 * An `SmsTransport` a host could name in `guardian.delivery.sms.driver`,
 * keeping the texts it would send.
 */
final class FakeSmsTransport implements SmsTransport
{
    /**
     * @var list<array{to: string, body: string}>
     */
    public static array $sent = [];

    public function send(string $to, string $body): void
    {
        self::$sent[] = ['to' => $to, 'body' => $body];
    }
}
