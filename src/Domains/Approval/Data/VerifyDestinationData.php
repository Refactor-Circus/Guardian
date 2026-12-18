<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Data;

use RefactorCircus\Keystone\Data\Data;
use SensitiveParameter;

/**
 * Input for VerifyDestinationAction: the code that was sent.
 */
final readonly class VerifyDestinationData extends Data
{
    public function __construct(
        #[SensitiveParameter] public string $code,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:16'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function __debugInfo(): array
    {
        return ['code' => '[redacted]'];
    }
}
