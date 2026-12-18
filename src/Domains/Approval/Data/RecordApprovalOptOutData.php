<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Data;

use RefactorCircus\Keystone\Data\Data;

/**
 * Input for RecordApprovalOptOutAction: the action key and the version of
 * the notice the holder was shown and accepted.
 */
final readonly class RecordApprovalOptOutData extends Data
{
    public function __construct(
        public string $action,
        public string $noticeVersion,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'action' => ['required', 'string', 'max:64'],
            'notice_version' => ['required', 'string', 'max:32'],
        ];
    }
}
