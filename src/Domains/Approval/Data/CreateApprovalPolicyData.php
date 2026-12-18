<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Data;

use Illuminate\Validation\Rule;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalMode;
use RefactorCircus\Guardian\Domains\Role\Models\RoleModel;
use RefactorCircus\Guardian\Support\Scopes;
use RefactorCircus\Keystone\Data\Data;

/**
 * Input for CreateApprovalPolicyAction (D-002): the action key or `*`,
 * whom it covers (a scope by `scope_type`/`scope_id`, a role by slug, both,
 * or neither for everyone), the mode and the weakest method that may
 * approve.
 */
final readonly class CreateApprovalPolicyData extends Data
{
    public function __construct(
        public ApprovalMode $mode,
        public string $action = '*',
        public ?string $scopeType = null,
        public ?string $scopeId = null,
        public ?string $role = null,
        public ?string $minMethod = null,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return Scopes::rules() + [
            'action' => ['sometimes', 'string', 'max:64', 'regex:/^(\*|[a-z0-9]+(?:[._-][a-z0-9]+)*)$/'],
            'role' => ['sometimes', 'nullable', 'string', 'max:255', Rule::exists(RoleModel::class, 'slug')],
            'mode' => ['required', Rule::enum(ApprovalMode::class)],
            'min_method' => ['sometimes', 'nullable', 'string', 'max:32'],
        ];
    }
}
