<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Data;

use Illuminate\Validation\Rule;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalStatus;
use RefactorCircus\Keystone\Data\Data;
use RefactorCircus\Keystone\Pagination\Pagination;

/**
 * Input for ListMyApprovalsAction: a status to filter by (`pending` shows
 * what waits for the holder) and the page. Newest first.
 */
final readonly class ListMyApprovalsData extends Data
{
    public function __construct(
        public ?ApprovalStatus $status = null,
        public int $perPage = 50,
        public ?int $page = null,
    ) {}

    /**
     * How the list pages; its tool states the same limits.
     */
    public static function pagination(): Pagination
    {
        return Pagination::pages(default: 50, max: 200);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'status' => ['sometimes', 'nullable', Rule::enum(ApprovalStatus::class)],
        ] + self::pagination()->rules();
    }
}
