<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Data;

use RefactorCircus\Keystone\Data\Data;

/**
 * Input for RevokeApprovalOptOutAction: the action key whose opt-out to
 * revoke.
 */
final readonly class RevokeApprovalOptOutData extends Data
{
    public function __construct(
        public string $action,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'action' => ['required', 'string', 'max:64'],
        ];
    }
}
