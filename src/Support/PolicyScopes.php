<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Guardian\Domains\Role\Models\RoleAssignmentModel;
use RefactorCircus\Guardian\Domains\TwoFactor\Support\UserKeys;
use RefactorCircus\Keystone\Authorization\Contracts\Scope;
use RefactorCircus\Keystone\Authorization\ScopeChain;

/**
 * Who a policy row covers, shared by two-factor and approval policies: with
 * no scope and no role, everyone; with a role, that role's holders (within
 * its scope when it has one); with a scope, the users assigned there or in
 * a scope beneath it.
 */
final class PolicyScopes
{
    public function __construct(private readonly Scopes $scopes) {}

    /**
     * The user's role assignments: the role's slug, and the assignment's
     * scope with the scopes above it (`type|id`; none for a global one).
     *
     * @return list<array{role: string, chain: list<string>}>
     */
    public function assignments(Authenticatable $user): array
    {
        $assignments = [];

        foreach (RoleAssignmentModel::query()->with('role')->where('user_id', UserKeys::of($user))->get() as $assignment) {
            $role = $assignment->role;

            if ($role === null) {
                continue;
            }

            $assignments[] = ['role' => $role->slug, 'chain' => $this->chain($assignment->scope_type, $assignment->scope_id)];
        }

        return $assignments;
    }

    /**
     * Whether a policy with this scope and role covers a user with these
     * assignments.
     *
     * @param  list<array{role: string, chain: list<string>}>  $assignments
     */
    public function covers(?string $scopeType, ?string $scopeId, ?string $role, array $assignments): bool
    {
        $scope = $scopeType === null || $scopeId === null ? null : $scopeType.'|'.$scopeId;

        if ($role === null && $scope === null) {
            return true;
        }

        foreach ($assignments as $assignment) {
            $roleMatches = $role === null || $assignment['role'] === $role;
            $scopeMatches = $scope === null || in_array($scope, $assignment['chain'], true);

            if ($roleMatches && $scopeMatches) {
                return true;
            }
        }

        return false;
    }

    /**
     * A scope and the scopes above it, as `type|id`.
     *
     * @return list<string>
     */
    private function chain(?string $type, ?string $id): array
    {
        if ($type === null || $id === null) {
            return [];
        }

        $scope = $this->scopes->find($type, $id);

        if (! $scope instanceof Scope) {
            return [$type.'|'.$id];
        }

        $chain = [];

        foreach (ScopeChain::of($scope) as $link) {
            if ($link instanceof Model) {
                $chain[] = $link->getMorphClass().'|'.Scopes::key($link);
            }
        }

        return $chain === [] ? [$type.'|'.$id] : $chain;
    }
}
