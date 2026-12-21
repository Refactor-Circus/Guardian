<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\TwoFactor\Services;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Container\Container;
use RefactorCircus\Guardian\Domains\TwoFactor\Channels\TwilioSmsTransport;
use RefactorCircus\Guardian\Domains\TwoFactor\Contracts\SmsTransport;
use RefactorCircus\Guardian\Domains\TwoFactor\Exceptions\OneTimeCodeDeliveryException;

/**
 * Picks the SMS transport from `guardian.delivery.sms.driver`, as
 * `TokenManager` picks a token driver (criterion 30): null (the default)
 * sends no SMS; `twilio` is `TwilioSmsTransport`; any other value is a class
 * implementing `SmsTransport`, resolved from the container. An unknown value
 * throws when a transport is first asked for, never while the app boots.
 */
final class SmsTransports
{
    public function __construct(
        private readonly Container $container,
        private readonly Repository $config,
    ) {}

    public function configured(): bool
    {
        $driver = $this->config->get('guardian.delivery.sms.driver');

        return is_string($driver) && $driver !== '';
    }

    /**
     * @throws OneTimeCodeDeliveryException
     */
    public function transport(): SmsTransport
    {
        $driver = $this->config->get('guardian.delivery.sms.driver');

        $class = match (true) {
            $driver === null || $driver === '' => throw OneTimeCodeDeliveryException::noSmsTransport(),
            $driver === 'twilio' => TwilioSmsTransport::class,
            is_string($driver) && class_exists($driver) && is_subclass_of($driver, SmsTransport::class) => $driver,
            default => throw OneTimeCodeDeliveryException::unknownSmsDriver(is_scalar($driver) ? (string) $driver : get_debug_type($driver)),
        };

        $transport = $this->container->make($class);

        return $transport instanceof SmsTransport ? $transport : throw OneTimeCodeDeliveryException::unknownSmsDriver($class);
    }
}
