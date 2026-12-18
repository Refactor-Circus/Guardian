<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use RefactorCircus\Guardian\Domains\OAuth\Enums\ClientRegistration;
use RefactorCircus\Guardian\Support\Tables;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;

/**
 * Guardian's policy for one OAuth client (the client itself is Passport's,
 * found by `client_id`): the scopes it may ever be granted, a list that is
 * never null (an empty list grants nothing), how it was registered, and
 * whether it may introspect tokens (RFC 7662).
 *
 * @property string $id
 * @property string $client_id
 * @property list<string> $scopes
 * @property ClientRegistration $registration_method
 * @property bool $can_introspect
 * @property string|null $client_uri
 * @property string|null $logo_uri
 * @property string|null $metadata_document_url
 * @property Carbon|null $revoked_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class OAuthClientModel extends Model
{
    use DispatchesModelEvents;
    use HasUlids;

    protected $fillable = ['client_id', 'scopes', 'registration_method', 'can_introspect', 'client_uri', 'logo_uri', 'metadata_document_url', 'revoked_at'];

    protected $attributes = ['scopes' => '[]', 'can_introspect' => false];

    public function getTable(): string
    {
        return Tables::name('oauth_clients');
    }

    public function getRouteKeyName(): string
    {
        return 'client_id';
    }

    /**
     * Clients not revoked.
     *
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('revoked_at');
    }

    protected function casts(): array
    {
        return [
            'scopes' => 'array',
            'registration_method' => ClientRegistration::class,
            'can_introspect' => 'boolean',
            'revoked_at' => 'datetime',
        ];
    }
}
