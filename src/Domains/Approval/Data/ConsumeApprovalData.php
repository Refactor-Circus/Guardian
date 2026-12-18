<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Data;

use RefactorCircus\Keystone\Data\Data;

/**
 * Input for ConsumeApprovalAction: the binding of the action as it is about
 * to run, compared with the approval's under the consuming update (D-004).
 */
final readonly class ConsumeApprovalData extends Data
{
    public function __construct(
        public string $binding,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'binding' => ['required', 'string', 'size:64'],
        ];
    }
}
