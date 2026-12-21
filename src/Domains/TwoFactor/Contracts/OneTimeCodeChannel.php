<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\TwoFactor\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;
use SensitiveParameter;

/**
 * Delivers email and SMS one-time codes (criterion 29, D-011). Guardian
 * binds `DefaultOneTimeCodeChannel`: email, and SMS through the transport
 * `guardian.delivery.sms.driver` selects; a host binds its own to send
 * codes its own way. Approval codes need a `DescribedOneTimeCodeChannel`.
 */
interface OneTimeCodeChannel
{
    /**
     * Whether codes of this method type (`email`, `sms`) can be sent.
     */
    public function supports(string $type): bool;

    /**
     * Send a code to a destination (an email address, a phone number).
     */
    public function send(Authenticatable $user, string $type, string $destination, #[SensitiveParameter] string $code): void;
}
