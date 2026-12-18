<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Passport;

use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use RefactorCircus\Guardian\Support\Tables;

/**
 * The resource indicators (RFC 8707) bound to an authorization code or an
 * access token, in Guardian's `oauth_token_resources` table beside
 * Passport's own tables, which stay as Passport made them. A code's row
 * goes once the code is exchanged; a token's stays until pruned after it
 * expires.
 */
final class ResourceBindings
{
    public const string AUTHORIZATION = 'authorization';

    public const string CODE = 'auth_code';

    public const string ACCESS_TOKEN = 'access_token';

    /**
     * @param  list<string>  $resources
     */
    public function bind(string $type, string $tokenId, array $resources, ?DateTimeInterface $expiresAt): void
    {
        if ($resources === []) {
            return;
        }

        DB::table(Tables::name('oauth_token_resources'))->updateOrInsert(
            ['token_type' => $type, 'token_id' => $tokenId],
            ['resources' => json_encode($resources, JSON_UNESCAPED_SLASHES), 'expires_at' => $expiresAt],
        );
    }

    /**
     * @return list<string>
     */
    public function resources(string $type, string $tokenId): array
    {
        $stored = DB::table(Tables::name('oauth_token_resources'))
            ->where('token_type', $type)
            ->where('token_id', $tokenId)
            ->value('resources');

        $resources = is_string($stored) ? json_decode($stored, true) : null;

        return is_array($resources) ? array_values(array_filter($resources, is_string(...))) : [];
    }

    public function forget(string $type, string $tokenId): void
    {
        DB::table(Tables::name('oauth_token_resources'))->where('token_type', $type)->where('token_id', $tokenId)->delete();
    }

    /**
     * Drop bindings whose code or token expired before the given time.
     */
    public function prune(DateTimeInterface $before): int
    {
        return DB::table(Tables::name('oauth_token_resources'))->whereNotNull('expires_at')->where('expires_at', '<', $before)->delete();
    }
}
