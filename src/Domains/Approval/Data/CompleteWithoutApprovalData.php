<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Data;

use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalStatus;
use RefactorCircus\Keystone\Data\Data;

/**
 * Input for CompleteWithoutApprovalAction, built by the gate: the action
 * and what it would have shown, its binding, `bypassed` (staff) or
 * `skipped` (the holder's opt-out), and the consent that allowed a skip.
 */
final readonly class CompleteWithoutApprovalData extends Data
{
    /**
     * @param  array<string, string>  $summary
     */
    public function __construct(
        public string $action,
        public string $title,
        public array $summary,
        public string $binding,
        public ApprovalStatus $status,
        public ?string $consentId = null,
        public ?string $noticeVersion = null,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'action' => ['required', 'string', 'max:64'],
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['present', 'array'],
            'binding' => ['required', 'string', 'size:64'],
            'status' => ['required', 'in:bypassed,skipped'],
            'consent_id' => ['sometimes', 'nullable', 'string', 'size:26'],
            'notice_version' => ['sometimes', 'nullable', 'string', 'max:32'],
        ];
    }
}
