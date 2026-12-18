<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalMode;
use RefactorCircus\Guardian\Support\Tables;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;

/**
 * An approval policy (D-002, criterion 8): for an action key (or `*`, every
 * action), who it covers (everyone; a role's holders, within its scope when
 * set; a scope's members) and what it asks (`mode`, and the weakest method
 * that may approve, `min_method`).
 *
 * @property string $id
 * @property string $action
 * @property string|null $scope_type
 * @property string|null $scope_id
 * @property string|null $role
 * @property ApprovalMode $mode
 * @property string|null $min_method
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class ApprovalPolicyModel extends Model
{
    use DispatchesModelEvents;
    use HasUlids;

    public const string EVERY_ACTION = '*';

    protected $fillable = ['action', 'scope_type', 'scope_id', 'role', 'mode', 'min_method'];

    public function getTable(): string
    {
        return Tables::name('approval_policies');
    }

    protected function casts(): array
    {
        return [
            'mode' => ApprovalMode::class,
        ];
    }
}
