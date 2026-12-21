<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Data;

use Illuminate\Support\Fluent;
use Illuminate\Validation\Rule;
use RefactorCircus\Keystone\Data\Data;
use SensitiveParameter;

/**
 * Input for StartDestinationVerificationAction (D-010): `email` with an
 * address, or `sms` with an E.164 phone number.
 */
final readonly class StartDestinationVerificationData extends Data
{
    public function __construct(
        public string $type,
        #[SensitiveParameter] public string $destination,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'type' => ['required', 'string', 'in:email,sms'],
            'destination' => ['required', 'string', 'max:255', Rule::when(
                fn (Fluent $input): bool => $input->get('type') === 'sms',
                ['regex:/^\+[1-9]\d{6,14}$/'],
                ['email:strict'],
            )],
        ];
    }

    /**
     * Never dumped with the destination in it.
     *
     * @return array<string, string>
     */
    public function __debugInfo(): array
    {
        return ['type' => $this->type, 'destination' => '[redacted]'];
    }
}
