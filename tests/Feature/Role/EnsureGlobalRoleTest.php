<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use RefactorCircus\Guardian\Domains\Role\Http\Middleware\EnsureGlobalRole;
use RefactorCircus\Guardian\Domains\Role\Models\RoleModel;

beforeEach(function (): void {
    foreach (['developer', 'support'] as $slug) {
        RoleModel::query()->create(['slug' => $slug, 'name' => ucfirst($slug), 'scope' => 'any']);
    }

    Route::middleware(['api', 'auth:api', 'guardian.role:developer,admin'])->get('staff', fn (): string => 'in');
    Route::middleware(['api', 'auth:api', 'guardian.role'])->get('operators', fn (): string => 'in');
    Route::middleware(['api', 'auth:api', 'guardian.role:developer'])->get('staff/roles/{role}', fn (RoleModel $role): string => $role->slug);
    Route::middleware(['guardian.role:developer'])->get('unguarded', fn (): string => 'in');
});

it('registers the guardian.role alias', function (): void {
    expect(Route::getMiddleware()['guardian.role'] ?? null)->toBe(EnsureGlobalRole::class);
});

it('admits a user who holds one of the roles globally', function (string $role): void {
    $user = user();
    grant($user, $role);

    $this->actingAs($user)->getJson('staff')->assertOk();
    $this->actingAs($user)->getJson('operators')->assertForbidden();
})->with(['developer', 'admin']);

it('admits a super-admin everywhere, by role or by verified email', function (): void {
    $super = user();
    grant($super, 'super-admin');
    config(['guardian.super_admins' => ['root@example.com']]);
    $listed = user(['email' => 'root@example.com', 'email_verified_at' => now()]);

    foreach ([$super, $listed] as $user) {
        $this->actingAs($user)->getJson('staff')->assertOk();
        $this->actingAs($user)->getJson('operators')->assertOk();
    }
});

it('refuses a role held only in an organization', function (string $role): void {
    $organization = organization();
    $user = user();
    grant($user, $role, $organization);

    $this->actingAs($user)->getJson('staff')->assertForbidden()->assertExactJson([
        'message' => 'Your account does not have access to this.',
        'code' => 'global_role_required',
    ]);
})->with(['developer', 'admin']);

it('refuses the owner of an organization, another role and no role', function (): void {
    $owner = user();
    organization($owner);
    $support = user();
    grant($support, 'support');

    foreach ([$owner, $support, user()] as $user) {
        $this->actingAs($user)->getJson('staff')->assertForbidden();
    }
});

it('answers a guest 401', function (string $path): void {
    $this->getJson($path)->assertUnauthorized();
})->with(['staff', 'operators', 'unguarded']);

it('refuses before it looks a record up', function (): void {
    $role = RoleModel::query()->where('slug', 'support')->sole();
    $customer = user();

    $this->actingAs($customer)->getJson('staff/roles/'.$role->getKey())->assertForbidden();
    $this->actingAs($customer)->getJson('staff/roles/missing')->assertForbidden();

    $developer = user();
    grant($developer, 'developer');

    $this->actingAs($developer)->getJson('staff/roles/'.$role->getKey())->assertOk();
    $this->actingAs($developer)->getJson('staff/roles/missing')->assertNotFound();
});
