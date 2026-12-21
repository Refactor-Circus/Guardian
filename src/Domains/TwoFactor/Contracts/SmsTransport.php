<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\TwoFactor\Contracts;

use RefactorCircus\Guardian\Domains\TwoFactor\Exceptions\OneTimeCodeDeliveryException;
use SensitiveParameter;

/**
 * Sends one text message (criterion 30): Guardian's Twilio adapter, or a
 * host's own, selected by `guardian.delivery.sms.driver`. Only the adapter
 * talks to the provider.
 */
interface SmsTransport
{
    /**
     * @param  string  $to  an E.164 phone number
     *
     * @throws OneTimeCodeDeliveryException when the provider refuses or cannot be reached
     */
    public function send(string $to, #[SensitiveParameter] string $body): void;
}
