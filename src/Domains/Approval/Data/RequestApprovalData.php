<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Data;

use RefactorCircus\Keystone\Data\Data;

/**
 * Input for RequestApprovalAction, built by the gate: the action key, what
 * the holder sees (`title`, `summary`), the binding of the action's content
 * and the method the caller asked for (null: the holder's preferred one).
 */
final readonly class RequestApprovalData extends Data
{
    /**
     * @param  array<string, string>  $summary
     */
    public function __construct(
        public string $action,
        public string $title,
        public array $summary,
        public string $binding,
        public ?string $method = null,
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
            'summary.*' => ['string'],
            'binding' => ['required', 'string', 'size:64'],
            'method' => ['sometimes', 'nullable', 'string', 'max:32'],
        ];
    }
}
