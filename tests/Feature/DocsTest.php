<?php

declare(strict_types=1);

/*
 * Criterion 27: the README and the Boost skill cover install, the vendors,
 * config, permissions, the API, MCP and the upgrade from
 * Roster.
 */

it('covers what an installer needs', function (string $file): void {
    $contents = (string) file_get_contents(dirname(__DIR__, 2).'/'.$file);

    foreach (['guardian:upgrade-from-roster', 'guardian.sso.manage', 'guardian:sync-permissions', 'GUARDIAN_FORCE_ROLLBACK'] as $needle) {
        expect($contents)->toContain($needle);
    }

    foreach (['Upgrading from Roster', 'Permissions', 'MCP'] as $heading) {
        expect(preg_match('/^#+ '.preg_quote($heading, '/').'$/m', $contents))->toBe(1, "{$file} has no \"{$heading}\" heading");
    }
})->with(['README.md', 'resources/boost/skills/guardian/SKILL.md']);

it('says Guardian is inactive without Roster, keeps the roster/sso prefix, and that enforcement fails open in between', function (string $file): void {
    $contents = (string) file_get_contents(dirname(__DIR__, 2).'/'.$file);

    expect($contents)->toContain('Inactive: install refactor-circus/roster')
        ->and($contents)->toContain('roster/sso')
        ->and($contents)->toContain('socialiteproviders/saml2')
        ->and($contents)->toContain('SSO enforcement fails open until Guardian is installed after Roster\'s removal');
})->with(['README.md', 'resources/boost/skills/guardian/SKILL.md']);

it('documents that OIDC needs a verified email, a change from Roster (D-039)', function (string $file): void {
    $contents = (string) file_get_contents(dirname(__DIR__, 2).'/'.$file);

    expect($contents)->toContain('email_verified')
        ->and($contents)->toContain('Changed from Roster');
})->with(['README.md', 'resources/boost/skills/guardian/SKILL.md', 'CHANGELOG.md']);

/*
 * Criterion 57: v2's docs describe the security package, how a host wires
 * it, and the move of roles from Roster.
 */

function guardianDoc(string $file): string
{
    return (string) file_get_contents(dirname(__DIR__, 2).'/'.$file);
}

/**
 * The `[v2.0.0]` section of the changelog.
 */
function unreleasedChangelog(): string
{
    $changelog = guardianDoc('CHANGELOG.md');
    $start = (int) strpos($changelog, '## [v2.0.0]');
    $end = strpos($changelog, "\n## [", $start + 1);

    return substr($changelog, $start, $end === false ? null : $end - $start);
}

it('describes Guardian as the suite\'s security package, with Atrium v2 as the optional UI', function (): void {
    expect(guardianDoc('README.md'))->toContain('security package', 'JSON API', 'MCP', 'Atrium v2');
});

it('names every middleware alias Guardian registers, in the README and the Boost skill', function (string $file): void {
    $aliases = array_keys(array_filter(app('router')->getMiddleware(), fn (string $alias): bool => str_starts_with($alias, 'guardian.'), ARRAY_FILTER_USE_KEY));

    expect($aliases)->toEqualCanonicalizing(['guardian.two-factor', 'guardian.session', 'guardian.password-fresh', 'guardian.login-throttle', 'guardian.ip', 'guardian.role', 'guardian.resource']);

    foreach ($aliases as $alias) {
        expect(guardianDoc($file))->toContain('`'.$alias.'`');
    }
})->with(['README.md', 'resources/boost/skills/guardian/SKILL.md']);

it('covers the bindings, drivers, commands, the OpenAPI document and the client', function (): void {
    expect(guardianDoc('README.md'))->toContain(
        'guardian.role_store.bind',
        'TokenDriver',
        'OneTimeCodeChannel',
        'TwoFactorRequirement',
        'web-auth/webauthn-lib',
        'guardian:adopt-roster-roles',
        'guardian:grant-super-admin',
        'guardian:sync-permissions',
        'adopt.scope_types',
        'openapi.json',
        '@refactor-circus/guardian-client',
        'createGuardianClient',
        'composer client:generate',
    );
});

it('has a section for each domain and for host wiring', function (string $heading): void {
    expect(preg_match('/^#+ '.preg_quote($heading, '/').'$/m', guardianDoc('README.md')))->toBe(1, "README.md has no \"{$heading}\" heading");
})->with([
    'Host wiring',
    'Roles and permissions',
    'Security log',
    'Two-factor authentication',
    'Sessions and devices',
    'Passwords',
    'API tokens',
    'Login protection and IP rules',
    'Action approvals',
    'Single sign-on',
    'SCIM',
    'OAuth',
    'OpenAPI and TypeScript client',
]);

it('names every ability Guardian defines', function (): void {
    foreach (['guardian.roles.view', 'guardian.roles.manage', 'guardian.roles.assign', 'guardian.sso.view', 'guardian.sso.manage', 'guardian.scim.manage', 'guardian.two-factor.manage', 'guardian.sessions.manage', 'guardian.tokens.manage', 'guardian.security.view', 'guardian.security.manage', 'guardian.approvals.view', 'guardian.approvals.bypass', 'guardian.approval-policies.manage', 'guardian.oauth.manage'] as $ability) {
        expect(guardianDoc('README.md'))->toContain('`'.$ability.'`');
    }
});

it('lists SSO and SCIM\'s use of Roster as an existing cross-package reference', function (): void {
    expect(guardianDoc('README.md'))->toContain('cross-package reference');
});

it('mentions neither the Atrium plugin hook nor the removed UI config', function (string $file): void {
    expect(guardianDoc($file))->not->toContain('registerAtriumPlugin')
        ->not->toContain('guardian.ui');
})->with(['README.md', 'CHANGELOG.md', 'resources/boost/skills/guardian/SKILL.md', 'CLAUDE.md', 'AGENTS.md']);

it('has the Breaking, Added and Upgrading to v2.0.0 sections under [v2.0.0]', function (): void {
    $unreleased = unreleasedChangelog();

    foreach (['### Breaking', '### Added', '### Upgrading to v2.0.0'] as $heading) {
        expect(preg_match('/^'.preg_quote($heading, '/').'$/m', $unreleased))->toBe(1, "[v2.0.0] has no \"{$heading}\"");
    }
});

it('gives the upgrade steps: Atrium, Keystone ^2.0 and adopting Roster\'s roles', function (): void {
    $upgrade = substr(unreleasedChangelog(), (int) strpos(unreleasedChangelog(), '### Upgrading to v2.0.0'));

    expect($upgrade)->toContain('Atrium', 'refactor-circus/keystone', '^2.0', 'Roster v2', 'php artisan migrate', 'guardian:adopt-roster-roles', 'adoption report', 'by hand')
        ->and($upgrade)->toContain('roster_permissions', 'roster_roles', 'roster_permission_role', 'roster_role_assignments')
        ->and(strpos($upgrade, 'php artisan migrate'))->toBeLessThan((int) strpos($upgrade, 'adoption report'))
        ->and(strpos($upgrade, 'adoption report'))->toBeLessThan((int) strpos($upgrade, 'by hand'));
});

it('describes v2 in the Boost skill, CLAUDE.md and AGENTS.md', function (string $file): void {
    expect(guardianDoc($file))->toContain('security package', 'two-factor', 'role store', 'openapi.json');
})->with(['resources/boost/skills/guardian/SKILL.md', 'CLAUDE.md', 'AGENTS.md']);

it('no longer calls two-factor, sessions or IP rules planned', function (string $file): void {
    expect(guardianDoc($file))->not->toContain('are planned');
})->with(['CLAUDE.md', 'AGENTS.md']);

it('records v2.1.0: Atrium 2.1, Passport by default, and how to upgrade', function (): void {
    $changelog = guardianDoc('CHANGELOG.md');
    $start = (int) strpos($changelog, '## [v2.1.0]');
    $section = substr($changelog, $start, (int) strpos($changelog, '## [v2.0.0]') - $start);

    expect($changelog)->toContain('## [v3.0.0](https://github.com/Refactor-Circus/Guardian/compare/v2.1.0...v3.0.0)')
        ->and($start)->toBeGreaterThan(0)
        ->and($section)->toContain('### Breaking', '### Upgrading to v2.1.0', 'Atrium 2.1', '`shared_api` `2.0`', 'auth:api', 'laravel/passport', 'php artisan passport:install', 'HasApiTokens');
});

it('explains the Passport install and how to keep another guard', function (string $file): void {
    expect(guardianDoc($file))->toContain('passport:install', 'auth:api', 'HasApiTokens', 'laravel_token', 'auth:sanctum');
})->with(['README.md', 'resources/boost/skills/guardian/SKILL.md']);

/*
 * Criteria 9, 10 and 16: v3's docs describe the move to Keystone 3, Keen 3
 * and Cortex 3, Keen as a requirement serving Guardian's history, and the
 * rule Guardian sets for reading it (D-003).
 */

/**
 * The text under a markdown heading, down to the next heading of the same
 * or a higher level; null without the heading.
 */
function guardianDocSection(string $contents, string $heading): ?string
{
    if (preg_match('/^(#+) '.preg_quote($heading, '/').'$/m', $contents, $match, PREG_OFFSET_CAPTURE) !== 1) {
        return null;
    }

    $start = $match[0][1];
    $rest = substr($contents, $start + strlen($match[0][0]));
    $end = preg_match('/^#{1,'.strlen($match[1][0]).'} /m', $rest, $next, PREG_OFFSET_CAPTURE) === 1 ? $next[0][1] : strlen($rest);

    return substr($contents, $start, strlen($match[0][0]) + $end);
}

/**
 * The lines of a document that hold every needle.
 *
 * @param  list<string>  $needles
 * @return list<string>
 */
function guardianDocLinesWith(string $contents, array $needles): array
{
    return array_values(array_filter(
        explode("\n", $contents),
        fn (string $line): bool => array_all($needles, fn (string $needle): bool => str_contains($line, $needle)),
    ));
}

it('writes the v3.0.0 notes in the CHANGELOG, with Breaking and Changed', function (): void {
    $unreleased = (string) guardianDocSection(guardianDoc('CHANGELOG.md'), '[v3.0.0](https://github.com/Refactor-Circus/Guardian/compare/v2.1.0...v3.0.0) - 2026-12-09');
    $breaking = (string) guardianDocSection($unreleased, 'Breaking');
    $changed = (string) guardianDocSection($unreleased, 'Changed');

    expect($unreleased)->toContain('Released as v3.0.0', 'UPGRADE.md')
        ->and($breaking)->not->toBe('', 'v3.0.0 has no "### Breaking"')
        ->and($changed)->not->toBe('', 'v3.0.0 has no "### Changed"')
        ->and($breaking)->toContain(
            '`refactor-circus/keystone`',
            '`refactor-circus/keen`',
            '`refactor-circus/roster`',
            '`^3.0`',
            'requires `refactor-circus/keen`',
            '`GET {prefix}/history`',
            '`guardian.history.index`',
            '`list-guardian-history-tool`',
            '`guardian.security.view`',
            'routes.middleware` must be a list of strings',
        )
        ->and($changed)->toContain('`registerCortex()`', 'Cortex 3', '`3.0.0`', 'openapi.json', '@refactor-circus/guardian-client', '`3.0.x-dev`');
});

it('writes the 3.0 upgrade guide for applications in UPGRADE.md', function (): void {
    $section = guardianDocSection(guardianDoc('UPGRADE.md'), 'Upgrading to 3.0 from 2.x');

    expect($section)->not->toBeNull('UPGRADE.md has no "Upgrading to 3.0 from 2.x" heading')
        ->and($section)->toContain(
            '`refactor-circus/keystone`',
            '`refactor-circus/keen`',
            '`refactor-circus/roster`',
            '`^3.0`',
            'php artisan migrate',
            '`keen.entries.view`',
            '`guardian.security.view`',
            '`guardian.audit.enabled`',
            '`keen.history.except`',
            'routes.middleware`',
            'list of strings',
            '`auth:api`',
            'route:cache',
            'RefactorCircus\\Keen\\Audit\\AuditHooks',
        );
});

it('states Guardian\'s history rule in UPGRADE.md and the README (D-003)', function (string $file): void {
    $rule = guardianDocLinesWith(guardianDoc($file), ['history', '`guardian.security.view`', '`view`', '`viewAny`']);

    expect($rule)->not->toBe([], "{$file} does not state who may read Guardian's history");
})->with(['UPGRADE.md', 'README.md']);

it('lists refactor-circus/keen as required, and its history route and tool', function (string $file): void {
    $contents = guardianDoc($file);

    expect(guardianDocLinesWith($contents, ['requires', 'refactor-circus/keen']))->not->toBe([], "{$file} does not say Guardian requires refactor-circus/keen")
        ->and(guardianDocLinesWith($contents, ['Optional', 'refactor-circus/keen']))->toBe([])
        ->and(guardianDocLinesWith($contents, ['| `refactor-circus/keen`']))->toBe([])
        ->and($contents)->toContain('`list-guardian-history-tool`', '`guardian.history.index`', 'version 3.0.0');
})->with(['README.md', 'resources/boost/skills/guardian/SKILL.md']);

it('names no removed Keystone API and does not call Keen a dev dependency', function (string $file): void {
    expect(guardianDoc($file))->not->toContain('registerCortex')
        ->not->toContain('Keystone\\Audit')
        ->not->toContain('Keen is a dev dependency');
})->with(['README.md', 'resources/boost/skills/guardian/SKILL.md', 'CLAUDE.md']);

// Criterion 14: Keen in `require` departs from the installed standard.
it('logs Keen in require against architecture/dependencies, citing Standards PR #4', function (): void {
    $rows = guardianDocLinesWith(guardianDoc('docs/agent/standards-feedback.md'), [
        '2026-12-09-2223-guardian-v3-move-to-keystone-3-keen-3-an',
        '| architecture/dependencies |',
        '`refactor-circus/keen`',
        'an optional integration is never in `require`',
        'Standards PR #4',
    ]);

    expect($rows)->toHaveCount(1);
});

it('says in CLAUDE.md\'s role in the suite that Keen is required and standalone means no Roster', function (): void {
    $role = (string) guardianDocSection(guardianDoc('CLAUDE.md'), 'Role in the suite');

    expect(guardianDocLinesWith($role, ['requires', 'refactor-circus/keen']))->not->toBe([])
        ->and($role)->toContain('Guardian v4', 'Standalone (no Roster)', '`list-guardian-history-tool`', 'Keen::authorizeHistory');
});

it('documents the OAuth servers and how they sit beside laravel/mcp', function (string $file): void {
    expect(guardianDoc($file))->toContain(
        'guardian.oauth.enabled',
        'Mcp::oauthRoutes(registration: false)',
        'resource_metadata',
        'unprofiled_scopes',
        'Guardian::protectResource',
    );
})->with(['README.md', 'resources/boost/skills/guardian/SKILL.md']);
