<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use RefactorCircus\Guardian\Support\Tables;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;

/**
 * A holder's opt-out of approvals for one action (criterion 20): the
 * version of the notice they were shown, when, who recorded it and through
 * which surface. Revoking keeps the row and stamps `revoked_at`.
 *
 * @property string $id
 * @property string $user_id
 * @property string $action
 * @property string $notice_version
 * @property string $source
 * @property string|null $actor_id
 * @property Carbon $accepted_at
 * @property Carbon|null $revoked_at
 * @property string|null $revoked_by
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class ApprovalConsentModel extends Model
{
    use DispatchesModelEvents;
    use HasUlids;

    protected $fillable = ['user_id', 'action', 'notice_version', 'source', 'actor_id', 'accepted_at', 'revoked_at', 'revoked_by'];

    public function getTable(): string
    {
        return Tables::name('approval_consents');
    }

    /**
     * A user's consents that are not revoked.
     *
     * @param  Builder<self>  $query
     */
    public function scopeActiveFor(Builder $query, int|string $user): void
    {
        $query->where('user_id', (string) $user)->whereNull('revoked_at');
    }

    protected function casts(): array
    {
        return [
            'accepted_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }
}
