<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Data;

use RefactorCircus\Keystone\Data\Data;

/**
 * Input for CancelApprovalAction: why (`cancelled` by a person, or
 * `parameters_changed` when the gate found the action changed).
 */
final readonly class CancelApprovalData extends Data
{
    public const string CANCELLED = 'cancelled';

    public const string PARAMETERS_CHANGED = 'parameters_changed';

    public function __construct(
        public string $reason = self::CANCELLED,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'reason' => ['sometimes', 'string', 'in:cancelled,parameters_changed'],
        ];
    }
}
