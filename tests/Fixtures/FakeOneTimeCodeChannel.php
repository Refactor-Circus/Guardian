<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Tests\Fixtures;

use Illuminate\Contracts\Auth\Authenticatable;
use RefactorCircus\Guardian\Domains\TwoFactor\Contracts\DescribedOneTimeCodeChannel;
use RefactorCircus\Guardian\Domains\TwoFactor\Data\OneTimeCodeMessage;
use RefactorCircus\Guardian\Domains\TwoFactor\Exceptions\OneTimeCodeDeliveryException;

/**
 * A `OneTimeCodeChannel` that keeps what it would send, for tests: email
 * and SMS, or only the types given. Described sends (approvals) keep their
 * message; `$fail` makes every send fail as a provider outage would.
 */
final class FakeOneTimeCodeChannel implements DescribedOneTimeCodeChannel
{
    /**
     * @var list<array{type: string, destination: string, code: string, user: int|string, message: OneTimeCodeMessage|null}>
     */
    public array $sent = [];

    public bool $fail = false;

    /**
     * @param  list<string>  $types
     */
    public function __construct(private readonly array $types = ['email', 'sms']) {}

    public function supports(string $type): bool
    {
        return in_array($type, $this->types, true);
    }

    public function send(Authenticatable $user, string $type, string $destination, string $code): void
    {
        $this->keep($user, $type, $destination, $code, null);
    }

    public function sendDescribed(Authenticatable $user, string $type, string $destination, string $code, OneTimeCodeMessage $message): void
    {
        $this->keep($user, $type, $destination, $code, $message);
    }

    /**
     * The last code sent.
     */
    public function lastCode(): string
    {
        return $this->sent[array_key_last($this->sent)]['code'] ?? '';
    }

    /**
     * The last message sent with a code.
     */
    public function lastMessage(): ?OneTimeCodeMessage
    {
        return $this->sent[array_key_last($this->sent)]['message'] ?? null;
    }

    private function keep(Authenticatable $user, string $type, string $destination, string $code, ?OneTimeCodeMessage $message): void
    {
        if ($this->fail) {
            throw OneTimeCodeDeliveryException::smsFailed('The fake channel is down.');
        }

        $key = $user->getAuthIdentifier();

        $this->sent[] = ['type' => $type, 'destination' => $destination, 'code' => $code, 'user' => is_int($key) ? $key : (string) $key, 'message' => $message];
    }
}
