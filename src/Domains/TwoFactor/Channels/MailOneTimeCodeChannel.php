<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\TwoFactor\Channels;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Notification;
use RefactorCircus\Guardian\Domains\TwoFactor\Contracts\DescribedOneTimeCodeChannel;
use RefactorCircus\Guardian\Domains\TwoFactor\Data\OneTimeCodeMessage;
use RefactorCircus\Guardian\Domains\TwoFactor\Exceptions\OneTimeCodeDeliveryException;
use RefactorCircus\Guardian\Domains\TwoFactor\Notifications\DescribedOneTimeCodeNotification;
use RefactorCircus\Guardian\Domains\TwoFactor\Notifications\OneTimeCodeNotification;
use SensitiveParameter;

/**
 * Email codes as a mail notification to the address; no SMS. In production
 * it refuses a mailer whose transport only logs or holds mail
 * (`guardian.delivery.email.refuse_mailers`, `log` and `array` by default),
 * failing closed rather than writing a code to a log (criterion 32).
 */
final class MailOneTimeCodeChannel implements DescribedOneTimeCodeChannel
{
    public function __construct(
        private readonly Repository $config,
        private readonly Application $app,
    ) {}

    public function supports(string $type): bool
    {
        return $type === 'email';
    }

    public function send(Authenticatable $user, string $type, string $destination, #[SensitiveParameter] string $code): void
    {
        $this->ensureSafeMailer();

        $minutes = $this->config->get('guardian.two_factor.one_time_codes.ttl_minutes', 10);

        Notification::route('mail', $destination)->notifyNow(new OneTimeCodeNotification($code, is_numeric($minutes) ? (int) $minutes : 10));
    }

    public function sendDescribed(Authenticatable $user, string $type, string $destination, #[SensitiveParameter] string $code, OneTimeCodeMessage $message): void
    {
        $this->ensureSafeMailer();

        Notification::route('mail', $destination)->notifyNow(new DescribedOneTimeCodeNotification($code, $message));
    }

    /**
     * @throws OneTimeCodeDeliveryException in production, for a mailer that would log or drop the code
     */
    private function ensureSafeMailer(): void
    {
        if (! $this->app->isProduction()) {
            return;
        }

        $refused = $this->config->get('guardian.delivery.email.refuse_mailers', ['log', 'array']);
        $mailer = $this->config->get('mail.default');
        $transport = is_string($mailer) ? $this->config->get('mail.mailers.'.$mailer.'.transport', $mailer) : null;

        if (is_string($transport) && in_array($transport, is_array($refused) ? $refused : ['log', 'array'], true)) {
            throw OneTimeCodeDeliveryException::unsafeMailer($transport);
        }
    }
}
