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
 * An email address or phone number a user proved they control with a code
 * (D-010, criterion 29), without enrolling it as a sign-in factor.
 * Guardian is the authority: hosts mirror its events as a display hint. The
 * destination is encrypted, its HMAC keeps each one once per user, and the
 * pending check's code is kept only as an HMAC.
 *
 * @property string $id
 * @property string $user_id
 * @property string $type
 * @property string $destination
 * @property string $destination_masked
 * @property string $destination_hash
 * @property string|null $code_hash
 * @property Carbon|null $code_expires_at
 * @property int $attempts
 * @property Carbon|null $verified_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class VerifiedDestinationModel extends Model
{
    use DispatchesModelEvents;
    use HasUlids;

    public const string EMAIL = 'email';

    public const string SMS = 'sms';

    protected $fillable = ['user_id', 'type', 'destination', 'destination_masked', 'destination_hash', 'code_hash', 'code_expires_at', 'attempts', 'verified_at'];

    protected $hidden = ['destination', 'destination_hash', 'code_hash'];

    protected $attributes = [
        'attempts' => 0,
    ];

    public function getTable(): string
    {
        return Tables::name('verified_destinations');
    }

    /**
     * A user's destinations.
     *
     * @param  Builder<self>  $query
     */
    public function scopeOwnedBy(Builder $query, int|string $user): void
    {
        $query->where('user_id', (string) $user);
    }

    /**
     * Verified destinations only.
     *
     * @param  Builder<self>  $query
     */
    public function scopeVerified(Builder $query): void
    {
        $query->whereNotNull('verified_at');
    }

    protected function casts(): array
    {
        return [
            'destination' => 'encrypted',
            'code_expires_at' => 'datetime',
            'attempts' => 'integer',
            'verified_at' => 'datetime',
        ];
    }
}
