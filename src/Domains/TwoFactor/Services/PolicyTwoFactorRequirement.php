<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\TwoFactor\Services;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Config\Repository;
use RefactorCircus\Guardian\Domains\SecurityEvent\Enums\SecurityEventType;
use RefactorCircus\Guardian\Domains\TwoFactor\Contracts\TwoFactorRequirement;
use RefactorCircus\Guardian\Domains\TwoFactor\Data\Requirement;
use RefactorCircus\Guardian\Domains\TwoFactor\Models\TwoFactorPolicyModel;
use RefactorCircus\Guardian\Domains\TwoFactor\Support\UserKeys;
use RefactorCircus\Guardian\Support\PolicyScopes;

/**
 * Guardian's default `TwoFactorRequirement` (criterion 34, D-013): required
 * when `guardian.two_factor.required` is on or a matching policy requires
 * it. A policy matches everyone when it has no scope and no role; the
 * holders of its role (anywhere, or within its scope when it has one); or
 * the users assigned in its scope or a scope beneath it. The allowed methods
 * are the intersection of the matching policies' lists; an empty one falls
 * back to `totp` and `passkey` and records `two_factor.policy_conflict` once a
 * day. The deadline is the earliest requiring policy's creation plus its
 * grace days (none, so due at once, under the config switch).
 */
final class PolicyTwoFactorRequirement implements TwoFactorRequirement
{
    /**
     * The methods an empty intersection falls back to.
     *
     * @var list<string>
     */
    public const array FALLBACK_METHODS = ['totp', 'passkey'];

    public function __construct(
        private readonly Repository $config,
        private readonly PolicyScopes $policyScopes,
        private readonly Cache $cache,
        private readonly SecurityLog $log,
    ) {}

    public function for(Authenticatable $user): Requirement
    {
        $configured = $this->config->get('guardian.two_factor.required') === true;
        $matching = $this->matching($user);

        if (! $configured && $matching === []) {
            return new Requirement;
        }

        $requiring = array_values(array_filter($matching, fn (TwoFactorPolicyModel $policy): bool => $policy->required));

        return new Requirement(
            required: $configured || $requiring !== [],
            methods: $this->methods($user, $matching),
            deadline: $configured ? null : $this->deadline($requiring),
        );
    }

    /**
     * The policies that apply to the user.
     *
     * @return list<TwoFactorPolicyModel>
     */
    private function matching(Authenticatable $user): array
    {
        $policies = TwoFactorPolicyModel::query()->oldest()->oldest('id')->get();

        if ($policies->isEmpty()) {
            return [];
        }

        $assignments = $this->policyScopes->assignments($user);

        return array_values($policies->filter(fn (TwoFactorPolicyModel $policy): bool => $this->policyScopes->covers($policy->scope_type, $policy->scope_id, $policy->role, $assignments))->all());
    }

    /**
     * The intersection of the matching policies' method lists; any method
     * when none lists them; the fallback (recorded once a day) when they
     * share none.
     *
     * @param  list<TwoFactorPolicyModel>  $matching
     * @return list<string>
     */
    private function methods(Authenticatable $user, array $matching): array
    {
        $methods = Requirement::ALL_METHODS;
        $limited = [];

        foreach ($matching as $policy) {
            if ($policy->methods !== null) {
                $methods = array_values(array_intersect($methods, $policy->methods));
                $limited[] = $policy->id;
            }
        }

        if ($methods !== []) {
            return $methods;
        }

        if ($this->cache->add('guardian:two-factor:policy-conflict:'.hash('sha256', (string) UserKeys::of($user)).':'.now()->toDateString(), true, 86400)) {
            $this->log->record(SecurityEventType::TwoFactorPolicyConflict, $user, ['policies' => $limited]);
        }

        return self::FALLBACK_METHODS;
    }

    /**
     * @param  list<TwoFactorPolicyModel>  $requiring
     */
    private function deadline(array $requiring): ?CarbonImmutable
    {
        $deadline = null;

        foreach ($requiring as $policy) {
            $due = CarbonImmutable::instance($policy->created_at)->addDays($policy->grace_days);
            $deadline = $deadline === null || $due->lessThan($deadline) ? $due : $deadline;
        }

        return $deadline;
    }
}
