<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use RefactorCircus\Guardian\Support\Tables;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;

/**
 * A user's grant to an OAuth client: the consent record behind "connected
 * apps". Holds every scope and resource the user approved for the client,
 * and when; revoking it revokes every token of that user and client.
 *
 * @property string $id
 * @property int|string $user_id
 * @property string $client_id
 * @property list<string> $scopes
 * @property list<string> $resources
 * @property Carbon $first_approved_at
 * @property Carbon $last_approved_at
 * @property Carbon|null $revoked_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class OAuthGrantModel extends Model
{
    use DispatchesModelEvents;
    use HasUlids;

    protected $fillable = ['user_id', 'client_id', 'scopes', 'resources', 'first_approved_at', 'last_approved_at', 'revoked_at'];

    /**
     * A user's grants.
     *
     * @param  Builder<self>  $query
     */
    public function scopeOwnedBy(Builder $query, int|string $user): void
    {
        $query->where('user_id', $user);
    }

    /**
     * Grants not revoked.
     *
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('revoked_at');
    }

    public function getTable(): string
    {
        return Tables::name('oauth_grants');
    }

    protected function casts(): array
    {
        return [
            'scopes' => 'array',
            'resources' => 'array',
            'first_approved_at' => 'datetime',
            'last_approved_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }
}
