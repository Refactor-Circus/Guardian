<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use RefactorCircus\Guardian\Support\Tables;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;

/**
 * The current email or SMS code of an approval (criterion 14), kept only as
 * an HMAC bound to the approval, so it can approve nothing else and never
 * pass sign-in. A resend replaces it; attempts count on the approval.
 *
 * @property string $id
 * @property string $approval_id
 * @property string $code_hash
 * @property Carbon $expires_at
 * @property Carbon $created_at
 */
final class ApprovalCodeModel extends Model
{
    use DispatchesModelEvents;
    use HasUlids;

    public const UPDATED_AT = null;

    protected $fillable = ['approval_id', 'code_hash', 'expires_at'];

    protected $hidden = ['code_hash'];

    public function getTable(): string
    {
        return Tables::name('approval_codes');
    }

    /**
     * @return BelongsTo<ApprovalModel, $this>
     */
    public function approval(): BelongsTo
    {
        return $this->belongsTo(ApprovalModel::class, 'approval_id');
    }

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
