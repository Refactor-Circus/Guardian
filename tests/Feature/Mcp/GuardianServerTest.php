<?php

declare(strict_types=1);

use Laravel\Mcp\Server\Registrar;
use RefactorCircus\Guardian\Tests\TestCase;

// Criterion 26: the web and local MCP servers follow `guardian.mcp.*`, as in
// every suite package: web on as shipped, local only while APP_ENV is
// `local`, served at the configured route and handle.

/**
 * Run `$boot` (refreshing the application) with environment variables set,
 * the way the shipped config reads them, then put them back.
 *
 * @param  array<string, string>  $variables
 */
function withGuardianEnv(array $variables, Closure $boot): void
{
    $saved = [];

    foreach ($variables as $name => $value) {
        $saved[$name] = [$_SERVER[$name] ?? null, $_ENV[$name] ?? null, getenv($name)];
        $_SERVER[$name] = $_ENV[$name] = $value;
        putenv($name.'='.$value);
    }

    try {
        $boot();
    } finally {
        foreach ($saved as $name => [$server, $env, $putenv]) {
            if ($server === null) {
                unset($_SERVER[$name]);
            } else {
                $_SERVER[$name] = $server;
            }

            if ($env === null) {
                unset($_ENV[$name]);
            } else {
                $_ENV[$name] = $env;
            }

            putenv($putenv === false ? $name : $name.'='.$putenv);
        }
    }
}

it('serves GuardianServer over HTTP by default, and no local server outside APP_ENV=local, as shipped', function (): void {
    withGuardianEnv(['APP_ENV' => 'production'], fn () => $this->refreshApplication());

    $mcp = app(Registrar::class);

    expect(config('guardian.mcp.web.enabled'))->toBeTrue()
        ->and(config('guardian.mcp.local.enabled'))->toBeFalse()
        ->and($mcp->getWebServer('mcp/guardian'))->not->toBeNull()
        ->and($mcp->getLocalServer('guardian'))->toBeNull();
});

it('serves GuardianServer locally while APP_ENV is local, as shipped', function (): void {
    withGuardianEnv(['APP_ENV' => 'local'], fn () => $this->refreshApplication());

    expect(config('guardian.mcp.local.enabled'))->toBeTrue()
        ->and(app(Registrar::class)->getLocalServer('guardian'))->not->toBeNull();
});

it('serves no web MCP server with GUARDIAN_MCP_WEB_ENABLED=false', function (): void {
    withGuardianEnv(['APP_ENV' => 'production', 'GUARDIAN_MCP_WEB_ENABLED' => 'false'], fn () => $this->refreshApplication());

    expect(config('guardian.mcp.web.enabled'))->toBeFalse()
        ->and(app(Registrar::class)->getWebServer('mcp/guardian'))->toBeNull();
});

it('serves GuardianServer over HTTP and locally once guardian.mcp is on', function (): void {
    TestCase::$mcpServers = true;

    try {
        $this->refreshApplication();
    } finally {
        TestCase::$mcpServers = false;
    }

    $mcp = app(Registrar::class);

    expect($mcp->getWebServer('mcp/guardian'))->not->toBeNull()
        ->and($mcp->getLocalServer('guardian'))->not->toBeNull();
});
