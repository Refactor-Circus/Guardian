<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Data;

use RefactorCircus\Keystone\Data\Data;

/**
 * Input for SendApprovalChallengeAction: the method to switch to, or null
 * to send the current one again.
 */
final readonly class SendApprovalChallengeData extends Data
{
    public function __construct(
        public ?string $method = null,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'method' => ['sometimes', 'nullable', 'string', 'max:32'],
        ];
    }
}
