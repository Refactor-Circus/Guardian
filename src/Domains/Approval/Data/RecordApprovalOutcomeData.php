<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Data;

use RefactorCircus\Keystone\Data\Data;

/**
 * Input for RecordApprovalOutcomeAction: whether the protected work
 * completed, and when it failed, the class of what it threw (never the
 * message, which may carry what the work was given).
 */
final readonly class RecordApprovalOutcomeData extends Data
{
    public const string COMPLETED = 'completed';

    public const string WORK_FAILED = 'work_failed';

    public function __construct(
        public string $outcome,
        public ?string $error = null,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'outcome' => ['required', 'string', 'in:completed,work_failed'],
            'error' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function completed(): bool
    {
        return $this->outcome === self::COMPLETED;
    }
}
