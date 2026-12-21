<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\TwoFactor\Channels;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use RefactorCircus\Guardian\Domains\TwoFactor\Contracts\DescribedOneTimeCodeChannel;
use RefactorCircus\Guardian\Domains\TwoFactor\Data\OneTimeCodeMessage;
use RefactorCircus\Guardian\Domains\TwoFactor\Exceptions\OneTimeCodeDeliveryException;
use RefactorCircus\Guardian\Domains\TwoFactor\Services\SmsTransports;
use SensitiveParameter;

/**
 * Guardian's default `OneTimeCodeChannel` (criteria 30 and 31): email
 * through `MailOneTimeCodeChannel`, and SMS through the transport
 * `guardian.delivery.sms.driver` selects (none by default, so no SMS).
 * Two-factor, approvals and destination checks all send through it.
 *
 * Outside production every text goes to `guardian.delivery.sms.debug_to`
 * instead of the real number, and with none set nothing is sent: a staging
 * install never texts a customer.
 */
final class DefaultOneTimeCodeChannel implements DescribedOneTimeCodeChannel
{
    public function __construct(
        private readonly MailOneTimeCodeChannel $mail,
        private readonly SmsTransports $sms,
        private readonly Repository $config,
        private readonly Application $app,
    ) {}

    public function supports(string $type): bool
    {
        return match ($type) {
            'email' => true,
            'sms' => $this->sms->configured(),
            default => false,
        };
    }

    public function send(Authenticatable $user, string $type, string $destination, #[SensitiveParameter] string $code): void
    {
        if ($type === 'email') {
            $this->mail->send($user, $type, $destination, $code);

            return;
        }

        $minutes = $this->config->get('guardian.two_factor.one_time_codes.ttl_minutes', 10);

        $this->text($destination, __('guardian::guardian.one_time_code_sms', [
            'app' => $this->appName(),
            'code' => $code,
            'minutes' => is_numeric($minutes) ? (int) $minutes : 10,
        ]));
    }

    public function sendDescribed(Authenticatable $user, string $type, string $destination, #[SensitiveParameter] string $code, OneTimeCodeMessage $message): void
    {
        if ($type === 'email') {
            $this->mail->sendDescribed($user, $type, $destination, $code, $message);

            return;
        }

        $this->text($destination, __('guardian::guardian.described_code_sms', [
            'app' => $this->appName(),
            'code' => $code,
            'title' => $message->title,
            'summary' => $message->summary(),
            'minutes' => $message->minutes,
        ]));
    }

    /**
     * @throws OneTimeCodeDeliveryException
     */
    private function text(string $destination, #[SensitiveParameter] string $body): void
    {
        if (! $this->sms->configured()) {
            throw OneTimeCodeDeliveryException::noSmsTransport();
        }

        $to = $destination;

        if (! $this->app->isProduction()) {
            $debug = $this->config->get('guardian.delivery.sms.debug_to');

            if (! is_string($debug) || $debug === '') {
                return;
            }

            $to = $debug;
        }

        $this->sms->transport()->send($to, $body);
    }

    private function appName(): string
    {
        $name = $this->config->get('app.name');

        return is_string($name) && $name !== '' ? $name : 'Laravel';
    }
}
