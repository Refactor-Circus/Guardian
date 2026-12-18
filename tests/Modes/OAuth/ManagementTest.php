<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Laravel\Passport\Passport;
use RefactorCircus\Guardian\Domains\OAuth\Enums\ClientRegistration;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthClientCreatedActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthClientCreatingActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthGrantRevokedActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthGrantRevokingActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Mcp\Tools\AdoptOAuthClientTool;
use RefactorCircus\Guardian\Domains\OAuth\Mcp\Tools\ListOAuthClientsTool;
use RefactorCircus\Guardian\Domains\OAuth\Mcp\Tools\ListOAuthGrantsTool;
use RefactorCircus\Guardian\Domains\OAuth\Mcp\Tools\ListUserOAuthGrantsTool;
use RefactorCircus\Guardian\Domains\OAuth\Mcp\Tools\RevokeOAuthClientTool;
use RefactorCircus\Guardian\Domains\OAuth\Mcp\Tools\RevokeOAuthGrantTool;
use RefactorCircus\Guardian\Domains\OAuth\Mcp\Tools\RevokeUserOAuthGrantsTool;
use RefactorCircus\Guardian\Domains\OAuth\Mcp\Tools\UpdateOAuthClientTool;
use RefactorCircus\Guardian\Domains\OAuth\Models\OAuthClientModel;
use RefactorCircus\Guardian\Domains\OAuth\Models\OAuthGrantModel;
use RefactorCircus\Guardian\Domains\OAuth\Services\ClientScopes;
use RefactorCircus\Guardian\Domains\SecurityEvent\Enums\SecurityEventType;
use RefactorCircus\Guardian\Domains\SecurityEvent\Models\SecurityEventModel;
use RefactorCircus\Guardian\Mcp\GuardianServer;

require_once __DIR__.'/helpers.php';

it('offers the OAuth tools', function (): void {
    expect(GuardianServer::TOOLS)->toContain(
        ListOAuthGrantsTool::class, RevokeOAuthGrantTool::class, ListUserOAuthGrantsTool::class, RevokeUserOAuthGrantsTool::class,
        ListOAuthClientsTool::class, UpdateOAuthClientTool::class, AdoptOAuthClientTool::class, RevokeOAuthClientTool::class,
    );
});

it('lists and disconnects the signed-in user\'s apps, over HTTP and MCP alike', function (): void {
    $ada = user();
    $client = oauthClient();
    issuedTokens($client, user: $ada);
    $bobs = issuedTokens(oauthClient(), user: $bob = user());

    signedIn($ada);
    $listed = $this->getJson(route('guardian.oauth.grants.index'))->assertOk()->json('data');

    expect($listed)->toHaveCount(1)
        ->and($listed[0])->toMatchArray(['client_id' => (string) $client->getKey(), 'client_name' => 'Test client', 'scopes' => ['orders.read'], 'resources' => [ORDERS_RESOURCE]]);
    mcpTool(ListOAuthGrantsTool::class)->assertOk()->assertStructuredContent(['data' => $listed]);

    $bobsGrant = OAuthGrantModel::query()->where('user_id', $bob->getKey())->sole();
    $this->deleteJson(route('guardian.oauth.grants.destroy', $bobsGrant->id))->assertNotFound();

    Event::fake([OAuthGrantRevokingActionEvent::class, OAuthGrantRevokedActionEvent::class]);
    $this->deleteJson(route('guardian.oauth.grants.destroy', $listed[0]['id']))->assertNoContent();
    Event::assertDispatched(OAuthGrantRevokedActionEvent::class);

    expect(Passport::token()->newQuery()->where('user_id', $ada->getKey())->where('revoked', false)->count())->toBe(0)
        ->and(Passport::token()->newQuery()->where('user_id', $bob->getKey())->where('revoked', false)->count())->toBe(1)
        ->and(SecurityEventModel::query()->where('type', SecurityEventType::OAuthGrantRevoked)->count())->toBe(1);

    mcpTool(RevokeOAuthGrantTool::class, ['grant' => $listed[0]['id']])->assertHasErrors();
    expect($bobs['access_token'])->not->toBe('');
});

it('lets staff list and disconnect another user\'s apps', function (): void {
    $ada = user();
    issuedTokens(oauthClient(), user: $ada);
    issuedTokens(oauthClient(), user: $ada);
    signedIn();

    $this->getJson(route('guardian.users.oauth-grants.index', $ada->getKey()))->assertOk()->assertJsonCount(2, 'data');
    mcpTool(ListUserOAuthGrantsTool::class, ['user' => (string) $ada->getKey()])->assertOk();

    $this->deleteJson(route('guardian.users.oauth-grants.destroy', $ada->getKey()))->assertOk()->assertExactJson(['revoked' => 2]);
    mcpTool(RevokeUserOAuthGrantsTool::class, ['user' => (string) $ada->getKey()])->assertOk()->assertStructuredContent(['revoked' => 0]);
});

it('creates a client for staff with explicit scopes, answering its secret once', function (): void {
    signedIn();
    Event::fake([OAuthClientCreatingActionEvent::class, OAuthClientCreatedActionEvent::class]);

    $answer = $this->postJson(route('guardian.oauth.clients.store'), [
        'name' => 'Reporting',
        'redirect_uris' => ['https://reports.example.com/callback'],
        'confidential' => true,
        'scopes' => ['orders.read'],
    ])->assertCreated()->json();

    expect($answer['client_secret'])->toBeString()
        ->and($answer['data'])->toMatchArray(['name' => 'Reporting', 'confidential' => true, 'scopes' => ['orders.read'], 'registration_method' => 'staff']);
    Event::assertDispatched(OAuthClientCreatedActionEvent::class);

    $this->postJson(route('guardian.oauth.clients.store'), ['name' => 'X', 'redirect_uris' => ['https://x.example.com/cb'], 'scopes' => ['everything']])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('scopes.0');
    $this->postJson(route('guardian.oauth.clients.store'), ['name' => 'X', 'redirect_uris' => ['http://x.example.com/cb']])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('redirect_uris.0');
});

it('lists, updates, adopts and revokes clients over HTTP and MCP', function (): void {
    $profiled = oauthClient(['orders.read']);
    $legacy = oauthClient(null);
    issuedTokens($profiled);
    signedIn();

    $clients = $this->getJson(route('guardian.oauth.clients.index'))->assertOk()->json('data');
    expect(collect($clients)->firstWhere('id', (string) $legacy->getKey())['scopes'])->toBeNull();
    mcpTool(ListOAuthClientsTool::class)->assertOk()->assertStructuredContent(['data' => $clients]);

    $this->patchJson(route('guardian.oauth.clients.update', $profiled->getKey()), ['scopes' => ['orders.read', 'orders.write'], 'name' => 'Renamed'])
        ->assertOk()
        ->assertJsonPath('data.scopes', ['orders.read', 'orders.write'])
        ->assertJsonPath('data.name', 'Renamed');
    mcpTool(UpdateOAuthClientTool::class, ['client' => (string) $profiled->getKey(), 'can_introspect' => true])->assertOk();
    expect(OAuthClientModel::query()->where('client_id', $profiled->getKey())->sole()->can_introspect)->toBeTrue();

    $this->postJson(route('guardian.oauth.clients.adopt', $legacy->getKey()), ['scopes' => ['mcp:use']])
        ->assertCreated()
        ->assertJsonPath('data.scopes', ['mcp:use'])
        ->assertJsonPath('data.registration_method', 'adopted');
    mcpTool(AdoptOAuthClientTool::class, ['client' => (string) $legacy->getKey(), 'scopes' => []])->assertHasErrors();

    mcpTool(RevokeOAuthClientTool::class, ['client' => (string) $profiled->getKey()])->assertOk()->assertStructuredContent(['revoked' => true]);

    expect(Passport::token()->newQuery()->where('client_id', $profiled->getKey())->where('revoked', false)->count())->toBe(0)
        ->and(OAuthGrantModel::query()->active()->count())->toBe(0)
        ->and(OAuthClientModel::query()->where('client_id', $profiled->getKey())->sole()->revoked_at)->not->toBeNull()
        ->and(SecurityEventModel::query()->where('type', SecurityEventType::OAuthClientRevoked)->count())->toBe(1);

    $this->deleteJson(route('guardian.oauth.clients.destroy', 'nope'))->assertUnprocessable();
});

it('grants a revoked client nothing should it come back', function (): void {
    $client = oauthClient();
    OAuthClientModel::query()->where('client_id', $client->getKey())->update(['revoked_at' => now(), 'registration_method' => ClientRegistration::Staff]);

    expect(app(ClientScopes::class)->allowed((string) $client->getKey()))->toBe([]);
});
