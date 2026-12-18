<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Guardian\Domains\Approval\Models\VerifiedDestinationModel;
use RefactorCircus\Guardian\Domains\Approval\Support\ApprovalSettings;
use RefactorCircus\Guardian\Domains\TwoFactor\Enums\TwoFactorMethodType;
use RefactorCircus\Guardian\Domains\TwoFactor\Models\TwoFactorMethodModel;
use RefactorCircus\Guardian\Domains\TwoFactor\Support\UserKeys;
use RefactorCircus\Guardian\Support\Users;

/**
 * Where a holder's approval codes may go (D-003, D-010, criterion 10): their
 * confirmed two-factor email or SMS methods first, then the destinations
 * they verified for approvals, then (email only, while
 * `guardian.approvals.methods.account_email` is on) their verified account
 * email. Never an address nobody proved.
 */
final class HolderDestinations
{
    public function __construct(
        private readonly Users $users,
        private readonly ApprovalSettings $settings,
    ) {}

    /**
     * The first usable destination of a type (`email` or `sms`), or null.
     */
    public function first(Authenticatable $holder, string $type): ?string
    {
        $key = UserKeys::of($holder);
        $methodType = TwoFactorMethodType::tryFrom($type);

        if ($methodType !== null && $methodType->sendsCodes()) {
            $method = TwoFactorMethodModel::query()->ownedBy($key)->confirmed()->where('type', $methodType->value)->oldest()->first();

            if ($method !== null && is_string($method->destination) && $method->destination !== '') {
                return $method->destination;
            }
        }

        $verified = VerifiedDestinationModel::query()->ownedBy($key)->verified()->where('type', $type)->oldest('verified_at')->first();

        if ($verified !== null) {
            return $verified->destination;
        }

        if ($type === 'email' && $this->settings->accountEmail() && $holder instanceof Model && $this->users->emailVerified($holder)) {
            return $this->users->email($holder);
        }

        return null;
    }
}
