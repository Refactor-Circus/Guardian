<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Role\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RefactorCircus\Keystone\Authorization\Contracts\Permissions;
use RefactorCircus\Keystone\Authorization\Contracts\Roles;
use Symfony\Component\HttpFoundation\Response;

/**
 * `guardian.role:{role}[,{role}...]`: the user must hold one of the listed
 * roles globally, or be a super-admin; without a role, only super-admins pass.
 *
 * A role held in an organization or team does not count, whatever it grants
 * there, so a customer's organization admin is not an admin of the app. The
 * check runs before route model binding, so a refused user learns nothing
 * about which records exist.
 */
final class EnsureGlobalRole
{
    public const string ALIAS = 'guardian.role';

    public function __construct(
        private readonly Permissions $permissions,
        private readonly Roles $roles,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user instanceof Authenticatable) {
            return new JsonResponse(['message' => __('Unauthenticated.')], 401);
        }

        if ($this->permissions->isSuperAdmin($user) || array_intersect($roles, $this->roles->of($user)) !== []) {
            return $next($request);
        }

        return new JsonResponse(['message' => __('guardian::guardian.global_role_required'), 'code' => 'global_role_required'], 403);
    }

    /**
     * Whether a route's middleware entry is this one, by its alias or class.
     */
    public static function is(string $entry): bool
    {
        return in_array(explode(':', $entry, 2)[0], [self::ALIAS, self::class], true);
    }
}
