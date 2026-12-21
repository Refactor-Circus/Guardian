<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\TwoFactor\Channels;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use RefactorCircus\Guardian\Domains\TwoFactor\Contracts\SmsTransport;
use RefactorCircus\Guardian\Domains\TwoFactor\Exceptions\OneTimeCodeDeliveryException;
use SensitiveParameter;

/**
 * Twilio's Programmable Messaging REST API through Laravel's HTTP client
 * (criterion 30): `POST /2010-04-01/Accounts/{sid}/Messages.json` with basic
 * auth, the sender (`from`) or a Messaging Service (`messaging_service_sid`),
 * and a timeout. No Twilio SDK. Any refusal, timeout or connection failure is
 * a `OneTimeCodeDeliveryException`; Twilio's own error text is kept out of
 * it, so no destination or body leaks into a log.
 */
final class TwilioSmsTransport implements SmsTransport
{
    public function __construct(
        private readonly Factory $http,
        private readonly Repository $config,
    ) {}

    public function send(string $to, #[SensitiveParameter] string $body): void
    {
        $sid = $this->setting('account_sid');
        $token = $this->setting('auth_token');
        $service = $this->optional('messaging_service_sid');
        $from = $this->optional('from');

        if ($service === null && $from === null) {
            throw OneTimeCodeDeliveryException::twilioNotConfigured('from');
        }

        $base = rtrim($this->optional('base_url') ?? 'https://api.twilio.com', '/');
        $timeout = $this->config->get('guardian.delivery.sms.twilio.timeout_seconds', 10);

        $payload = ['To' => $to, 'Body' => $body] + ($service !== null ? ['MessagingServiceSid' => $service] : ['From' => (string) $from]);

        try {
            $response = $this->http
                ->asForm()
                ->acceptJson()
                ->withBasicAuth($sid, $token)
                ->timeout(is_numeric($timeout) ? max((int) $timeout, 1) : 10)
                ->post($base.'/2010-04-01/Accounts/'.rawurlencode($sid).'/Messages.json', $payload);
        } catch (ConnectionException $e) {
            throw OneTimeCodeDeliveryException::smsFailed('Twilio could not be reached.', $e);
        }

        if (! $response->successful()) {
            $code = $response->json('code');

            throw OneTimeCodeDeliveryException::smsFailed('Twilio answered '.$response->status().(is_scalar($code) ? ' (error '.$code.')' : '').'.');
        }
    }

    private function setting(string $key): string
    {
        return $this->optional($key) ?? throw OneTimeCodeDeliveryException::twilioNotConfigured($key);
    }

    private function optional(string $key): ?string
    {
        $value = $this->config->get('guardian.delivery.sms.twilio.'.$key);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
