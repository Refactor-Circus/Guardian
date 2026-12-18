<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\TwoFactor\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;
use RefactorCircus\Guardian\Domains\TwoFactor\Data\OneTimeCodeMessage;
use RefactorCircus\Guardian\Domains\TwoFactor\Exceptions\OneTimeCodeDeliveryException;
use SensitiveParameter;

/**
 * A `OneTimeCodeChannel` that also says what a code approves (PSD2 dynamic
 * linking, OWASP "what you see is what you sign"): approval codes travel
 * only through a channel that implements this, so the person sees the
 * transaction on the separate channel. Guardian's default channel does.
 */
interface DescribedOneTimeCodeChannel extends OneTimeCodeChannel
{
    /**
     * Send a code with the message that states what it is for.
     *
     * @throws OneTimeCodeDeliveryException when it cannot be sent
     */
    public function sendDescribed(Authenticatable $user, string $type, string $destination, #[SensitiveParameter] string $code, OneTimeCodeMessage $message): void;
}
