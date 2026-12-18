<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use RefactorCircus\Guardian\Domains\SecurityEvent\Actions\RecordSecurityEventAction;
use RefactorCircus\Guardian\Domains\SecurityEvent\Data\RecordSecurityEventData;
use RefactorCircus\Guardian\Domains\SecurityEvent\Enums\SecurityEventType;
use RefactorCircus\Guardian\Domains\TwoFactor\Support\UserKeys;

/**
 * Records the OAuth domain's security events: the client's id, scopes and
 * who acted, never a token, code or secret. The user is the token's or
 * grant's owner, by key, when there is one.
 */
final class OAuthLog
{
    public function __construct(private readonly RecordSecurityEventAction $record) {}

    /**
     * @param  array<string, int|string|bool>  $context
     */
    public function record(SecurityEventType $type, int|string|null $user, array $context, ?Authenticatable $actor = null): void
    {
        $request = app()->bound('request') ? app('request') : null;

        $this->record->execute(new RecordSecurityEventData(
            type: $type,
            user: $user === null ? null : (string) $user,
            ip: $request instanceof Request ? $request->ip() : null,
            userAgent: $request instanceof Request ? $request->userAgent() : null,
            context: $context + ($actor === null ? [] : ['by' => (string) UserKeys::of($actor)]),
        ));
    }
}
