<?php

declare(strict_types=1);

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use RefactorCircus\Guardian\Domains\OAuth\Passport\ResourceBindings;
use RefactorCircus\Guardian\Tests\TestCase;

// 2026-12-18-1804 criterion 19: the side table of resource bindings is
// pruned, daily, while the authorization server is on.

/**
 * The scheduled runs of the prune command.
 *
 * @return list<Event>
 */
function pruneOAuthResourcesRuns(): array
{
    return array_values(array_filter(
        app(Schedule::class)->events(),
        fn (Event $event): bool => str_contains((string) $event->command, 'guardian:prune-oauth-resources'),
    ));
}

it('deletes the bindings of expired codes and tokens, and keeps the live ones', function (): void {
    $bindings = app(ResourceBindings::class);
    $bindings->bind(ResourceBindings::ACCESS_TOKEN, 'expired-token', ['https://app.test/api/orders'], now()->subMinute());
    $bindings->bind(ResourceBindings::CODE, 'expired-code', ['https://app.test/api/orders'], now()->subHour());
    $bindings->bind(ResourceBindings::ACCESS_TOKEN, 'live-token', ['https://app.test/api/orders'], now()->addHour());
    $bindings->bind(ResourceBindings::AUTHORIZATION, 'pending', ['https://app.test/api/orders'], null);

    $this->artisan('guardian:prune-oauth-resources')
        ->expectsOutputToContain('Pruned 2 expired OAuth resource binding(s).')
        ->assertSuccessful();

    expect(DB::table('guardian_oauth_token_resources')->orderBy('token_id')->pluck('token_id')->all())->toBe(['live-token', 'pending']);
});

it('runs the prune daily while the authorization server is on', function (): void {
    $runs = pruneOAuthResourcesRuns();

    expect($runs)->toHaveCount(1)
        ->and($runs[0]->expression)->toBe('0 0 * * *');
});

it('leaves scheduling to the host while oauth.prune.schedule is not true', function (): void {
    TestCase::$config = ['guardian.oauth.prune.schedule' => false];

    try {
        $this->refreshApplication();
    } finally {
        TestCase::$config = [];
    }

    expect(pruneOAuthResourcesRuns())->toBe([]);
});
