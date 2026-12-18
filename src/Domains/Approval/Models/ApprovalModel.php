<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalStatus;
use RefactorCircus\Guardian\Support\Tables;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;

/**
 * One approval of one action by its holder (criteria 2 to 6): bound to the
 * HMAC of the action's canonical content (`binding`), shown as `title` and
 * `summary`, approved by a method, used once. The destination a code went
 * to is kept encrypted (for resends) and masked (for display); its HMAC
 * counts sends per destination. Terminal approvals are pruned after
 * `guardian.approvals.retention_days`, with their codes and trail.
 *
 * @property string $id
 * @property string $action
 * @property string $holder_id
 * @property string|null $actor_id
 * @property ApprovalStatus $status
 * @property string $binding
 * @property string $title
 * @property array<string, string> $summary
 * @property string|null $method
 * @property string|null $destination
 * @property string|null $destination_masked
 * @property string|null $destination_hash
 * @property Carbon $expires_at
 * @property int $attempts
 * @property int $max_attempts
 * @property int $sends
 * @property Carbon|null $last_sent_at
 * @property Carbon|null $approved_at
 * @property string|null $approved_method
 * @property Carbon|null $consumed_at
 * @property Carbon|null $ended_at
 * @property string|null $end_reason
 * @property string|null $consent_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class ApprovalModel extends Model
{
    use DispatchesModelEvents;
    use HasUlids;
    use Prunable;

    protected $fillable = [
        'action', 'holder_id', 'actor_id', 'status', 'binding', 'title', 'summary', 'method', 'destination',
        'destination_masked', 'destination_hash', 'expires_at', 'attempts', 'max_attempts', 'sends', 'last_sent_at',
        'approved_at', 'approved_method', 'consumed_at', 'ended_at', 'end_reason', 'consent_id',
    ];

    protected $hidden = ['binding', 'destination', 'destination_hash'];

    protected $attributes = [
        'attempts' => 0,
        'sends' => 0,
    ];

    public function getTable(): string
    {
        return Tables::name('approvals');
    }

    /**
     * @return HasMany<ApprovalEventModel, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(ApprovalEventModel::class, 'approval_id');
    }

    /**
     * @return HasOne<ApprovalCodeModel, $this>
     */
    public function code(): HasOne
    {
        return $this->hasOne(ApprovalCodeModel::class, 'approval_id');
    }

    /**
     * A holder's approvals.
     *
     * @param  Builder<self>  $query
     */
    public function scopeHeldBy(Builder $query, int|string $holder): void
    {
        $query->where('holder_id', (string) $holder);
    }

    /**
     * Whether its time ran out (it may still read `pending` until touched).
     */
    public function expired(): bool
    {
        return $this->expires_at->isPast();
    }

    /**
     * Terminal approvals past `guardian.approvals.retention_days` (null:
     * kept forever).
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        $days = config('guardian.approvals.retention_days');

        return is_numeric($days)
            ? self::query()->whereNotIn('status', [ApprovalStatus::Pending->value, ApprovalStatus::Approved->value])->where('created_at', '<', now()->subDays((int) $days))
            : self::query()->whereRaw('1 = 0');
    }

    protected function casts(): array
    {
        return [
            'status' => ApprovalStatus::class,
            'summary' => 'array',
            'destination' => 'encrypted',
            'expires_at' => 'datetime',
            'attempts' => 'integer',
            'max_attempts' => 'integer',
            'sends' => 'integer',
            'last_sent_at' => 'datetime',
            'approved_at' => 'datetime',
            'consumed_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }
}
