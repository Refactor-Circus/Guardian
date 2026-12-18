<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalEventType;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\ApprovalTrailException;
use RefactorCircus\Guardian\Support\Tables;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;

/**
 * One entry of an approval's trail (criterion 22). Append-only: an entry is
 * never updated. Its context never holds a code, a challenge or a full
 * destination. A host forwards entries (a hub push, say) by listening to
 * `ApprovalEventCreatedEvent`.
 *
 * @property string $id
 * @property string $approval_id
 * @property ApprovalEventType $type
 * @property string|null $method
 * @property string|null $actor_id
 * @property array<string, mixed>|null $context
 * @property Carbon $created_at
 */
final class ApprovalEventModel extends Model
{
    use DispatchesModelEvents;
    use HasUlids;

    public const UPDATED_AT = null;

    protected $fillable = ['approval_id', 'type', 'method', 'actor_id', 'context'];

    public function getTable(): string
    {
        return Tables::name('approval_events');
    }

    /**
     * @return BelongsTo<ApprovalModel, $this>
     */
    public function approval(): BelongsTo
    {
        return $this->belongsTo(ApprovalModel::class, 'approval_id');
    }

    protected static function booted(): void
    {
        self::updating(static fn (): never => throw ApprovalTrailException::appendOnly());
    }

    protected function casts(): array
    {
        return [
            'type' => ApprovalEventType::class,
            'context' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
