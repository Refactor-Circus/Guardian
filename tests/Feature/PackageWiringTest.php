<?php

declare(strict_types=1);

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\StrayRequestException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Yaml\Yaml;

/*
 * Guardian is wired into the suite the way Keen is (criteria 1, 2 and 4).
 * Keen's files are read from its installed copy, so a change there shows up
 * here. Roster's SSO vendor wording is pinned to the Roster commit the move
 * is taken from, because Roster drops those entries once it hands SSO over.
 */

const GUARDIAN_ROOT = __DIR__.'/../..';

const KEEN_ROOT = GUARDIAN_ROOT.'/vendor/refactor-circus/keen';

/** Roster `auth-extension-seams` (PR #11), the source of the moved SSO and SCIM code. */
const ROSTER_PINNED_SHA = '6b1833dae7ed21ba352612a13693d662bc7354cc';

/** Roster's composer.json `suggest` values for the SSO vendors at ROSTER_PINNED_SHA. */
const ROSTER_SSO_VENDOR_SUGGESTIONS = [
    'laravel/socialite' => 'Required for SSO login (^5.31).',
    'socialiteproviders/saml2' => 'Required for SAML SSO connections (^4.10).',
    'firebase/php-jwt' => 'Required for OIDC SSO connections, to verify id_tokens (^7.2).',
    'socialiteproviders/microsoft-azure' => 'Required for Microsoft Entra ID (Azure) SSO connections (^5.2).',
];

/**
 * @return array<string, mixed>
 */
function wiringJson(string $path): array
{
    /** @var array<string, mixed> */
    return json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
}

/**
 * @return array<string, mixed>
 */
function guardianComposer(): array
{
    return wiringJson(GUARDIAN_ROOT.'/composer.json');
}

/**
 * @return array<string, mixed>
 */
function keenComposer(): array
{
    return wiringJson(KEEN_ROOT.'/composer.json');
}

describe('composer.json', function (): void {
    it('names the package', function (): void {
        expect(guardianComposer()['name'])->toBe('refactor-circus/guardian');
    });

    // Requirements, suggestions and the branch alias: tests/Feature/ComposerTest.php.
    // The installed Keen is its latest release, which may trail main's floor.
    it('requires at least Keen\'s Laravel floor', function (): void {
        $floor = fn (array $composer): string => ltrim((string) $composer['require']['laravel/framework'], '^');

        expect(version_compare($floor(guardianComposer()), $floor(keenComposer()), '>='))->toBeTrue();
    });

    it('words the SSO vendor suggestions as Roster does at the pinned commit', function (): void {
        $suggest = guardianComposer()['suggest'];

        foreach (ROSTER_SSO_VENDOR_SUGGESTIONS as $package => $wording) {
            expect($suggest[$package])->toBe($wording, $package.' differs from Roster at '.ROSTER_PINNED_SHA);
        }
    });

    it('requires Keen and develops against Roster, Ringside, Standards, the SSO vendors and Keen\'s dev tools', function (): void {
        $composer = guardianComposer();
        $requireDev = $composer['require-dev'];

        // Keen is required from v3 (criterion 1, D-001), so not a dev dependency;
        // ^4.0, as Guardian declares its own history route and tool.
        expect($composer['require']['refactor-circus/keen'] ?? null)->toBe('^4.0')
            ->and($requireDev)->not->toHaveKey('refactor-circus/keen');

        foreach (['roster' => '^3.0', 'ringside' => 'dev-main', 'standards' => 'dev-main'] as $package => $constraint) {
            expect($requireDev['refactor-circus/'.$package] ?? null)->toBe($constraint, 'refactor-circus/'.$package);
        }

        // socialiteproviders/saml2 stays out until its chain allows patched
        // xmlseclibs 4 beside Socialite's phpseclib 4; it is still suggested.
        expect($requireDev)->toHaveKeys(array_keys(array_diff_key(ROSTER_SSO_VENDOR_SUGGESTIONS, ['socialiteproviders/saml2' => true])))
            ->not->toHaveKey('socialiteproviders/saml2');

        // laravel/mcp ^1.3: the suite's floor (1.1 added the title annotation the tool snapshots carry).
        expect($requireDev['laravel/mcp'] ?? null)->toBe('^1.3');

        // Pint 1.32.2 crashes `pint --parallel` on Windows; Keen's released tag predates the exclusion.
        expect($requireDev['laravel/pint'] ?? null)->toBe('^1.32.1, !=1.32.2');

        foreach (keenComposer()['require-dev'] as $package => $constraint) {
            // v2 has no browser suite (criterion 2).
            if (! str_starts_with($package, 'refactor-circus/') && ! in_array($package, ['laravel/mcp', 'laravel/pint', 'pestphp/pest-plugin-browser'], true)) {
                expect($requireDev[$package] ?? null)->toBe($constraint, $package);
            }
        }
    });

    // Composer reads repositories from the root package only, so Roster 3's
    // own requirement on Impex needs Impex's repository here too.
    it('has a VCS repository for every suite package it installs', function (): void {
        $composer = guardianComposer();

        $urls = array_map(
            fn (array $repository): string => $repository['url'],
            array_filter($composer['repositories'], fn (array $repository): bool => $repository['type'] === 'vcs'),
        );

        expect(array_values($urls))->toEqualCanonicalizing(array_map(
            fn (string $repo): string => 'https://github.com/Refactor-Circus/'.$repo.'.git',
            ['Keystone', 'Roster', 'Keen', 'Impex', 'Ringside', 'Standards'],
        ));

        $suite = array_filter(
            array_keys([...$composer['require'], ...$composer['require-dev']]),
            fn (string $package): bool => str_starts_with($package, 'refactor-circus/'),
        );

        $named = array_map(fn (string $url): string => strtolower(basename($url, '.git')), $urls);

        foreach ($suite as $package) {
            expect($named)->toContain(substr($package, strlen('refactor-circus/')));
        }
    });

    it('registers the service provider and the Guardian facade alias', function (): void {
        expect(guardianComposer()['extra']['laravel'])->toBe([
            'providers' => ['RefactorCircus\\Guardian\\GuardianServiceProvider'],
            'aliases' => ['Guardian' => 'RefactorCircus\\Guardian\\Facades\\Guardian'],
        ]);
    });
});

describe('local install', function (): void {
    it('has Keen\'s scripts, with Keen\'s local:install and local:update, and no without-Atrium suite', function (): void {
        $scripts = guardianComposer()['scripts'];
        $keen = keenComposer()['scripts'];

        // v2 has no Atrium, so no without-Atrium suite (criterion 2). Both
        // have a client generator, compared on its own (OpenApiTest), as
        // each exports its document its own way (criterion 55).
        unset($keen['test:without-atrium'], $keen['client:generate']);

        expect($scripts)->toHaveKey('client:generate');
        unset($scripts['client:generate']);

        expect(array_keys($scripts))->toBe(array_keys($keen))
            ->and($scripts['local:install'])->toBe($keen['local:install'])
            ->and($scripts['local:update'])->toBe($keen['local:update']);
    });

    it('ships Keen\'s bin/composer-local.php byte for byte', function (): void {
        expect(file_get_contents(GUARDIAN_ROOT.'/bin/composer-local.php'))
            ->toBe(file_get_contents(KEEN_ROOT.'/bin/composer-local.php'));
    });

    it('runs the Arch, Feature and Modes suites', function (): void {
        $phpunit = simplexml_load_file(GUARDIAN_ROOT.'/phpunit.xml.dist');

        expect($phpunit)->not->toBeFalse();

        $suites = array_map(fn (SimpleXMLElement $suite): string => (string) $suite['name'], $phpunit->xpath('//testsuite') ?: []);

        expect($suites)->toBe(['Arch', 'Feature', 'Modes'])
            ->and((string) $phpunit['defaultTestSuite'])->toBe('Arch,Feature,Modes');
    });

    it('keeps the generated local manifest out of git', function (): void {
        $ignored = file(GUARDIAN_ROOT.'/.gitignore', FILE_IGNORE_NEW_LINES);

        expect($ignored)->toContain('composer.local.json', 'composer.local.lock');
    });

    it('checks the Ring Master files in CI', function (): void {
        $workflow = Yaml::parseFile(GUARDIAN_ROOT.'/.github/workflows/tests.yml');

        $runs = array_column($workflow['jobs']['tests']['steps'], 'run');

        expect($runs)->toContain('vendor/bin/ringside check');
    });

    // Criterion 12: Keen is required, so the standalone job removes only
    // Roster, and checks Roster is gone and Keen still there.
    it('runs the standalone suite with only Roster removed', function (): void {
        $workflow = Yaml::parseFile(GUARDIAN_ROOT.'/.github/workflows/tests.yml');
        $job = $workflow['jobs']['standalone'];
        $runs = array_values(array_filter(array_map(
            fn (array $step): string => is_string($step['run'] ?? null) ? $step['run'] : '',
            $job['steps'],
        )));

        $removes = array_values(array_filter(
            array_merge(...array_map(fn (string $run): array => explode("\n", $run), $runs)),
            fn (string $line): bool => str_contains($line, 'composer remove'),
        ));

        $checks = array_values(array_filter($runs, fn (string $run): bool => str_contains($run, 'class_exists')));

        expect($job['name'])->toBe('Standalone (no Roster)')
            ->and($removes)->toHaveCount(1)
            ->and($removes[0])->toContain('refactor-circus/roster')
            ->and($removes[0])->not->toContain('refactor-circus/keen')
            ->and($checks)->toHaveCount(1)
            ->and(stripslashes($checks[0]))->toContain('RefactorCircus\Roster\Roster', 'RefactorCircus\Keen\Keen')
            ->and($runs)->toContain('vendor/bin/pest tests/Modes/Standalone');
    });
});

describe('Ring Master files', function (): void {
    it('has the Ring Master layout', function (string $path): void {
        expect(file_exists(GUARDIAN_ROOT.'/'.$path))->toBeTrue($path.' is missing');
    })->with([
        'ring-master.yml',
        'pint.json',
        'docs/agent/product',
        'docs/agent/specs',
        'docs/agent/standards',
        'docs/agent/standards-feedback.md',
        'docs/agent/product/roadmap.md',
        'AGENTS.md',
        'CLAUDE.md',
    ]);

    it('uses Keen\'s commands block', function (): void {
        expect(Yaml::parseFile(GUARDIAN_ROOT.'/ring-master.yml')['commands'])
            ->toBe(Yaml::parseFile(KEEN_ROOT.'/ring-master.yml')['commands']);
    });

    it('ignores the generated files', function (): void {
        $ignored = file(GUARDIAN_ROOT.'/.gitignore', FILE_IGNORE_NEW_LINES);

        expect($ignored)->toContain(
            '/docs/agent/standards.index.yml',
            '/docs/agent/standards.summary.md',
            '/.claude/skills/ring-master-*/',
            '/.claude/agents/ring-master-*.md',
            '/.agents/skills/ring-master-*/',
            '/.agents/agents/ring-master-*.md',
        );
    });

    it('carries the generated Ring Master block in AGENTS.md', function (): void {
        expect(file_get_contents(GUARDIAN_ROOT.'/AGENTS.md'))
            ->toContain('<!-- ring-master:start -->', '<!-- ring-master:end -->');
    });

    it('describes Guardian\'s role in the suite in CLAUDE.md', function (): void {
        expect(file_get_contents(GUARDIAN_ROOT.'/CLAUDE.md'))
            ->toContain('## Role in the suite', 'refactor-circus/keystone', 'refactor-circus/roster');
    });

    it('lists SSO and SCIM as done, and MFA, session policies and IP rules as planned', function (): void {
        $roadmap = (string) file_get_contents(GUARDIAN_ROOT.'/docs/agent/product/roadmap.md');

        $done = str($roadmap)->after('## Done')->before('## Planned')->toString();
        $planned = str($roadmap)->after('## Planned')->toString();

        expect($done)->toContain('**SSO**', '**SCIM**')
            ->and($planned)->toContain('**MFA**', '**Session policies**', '**IP rules**')
            ->and($planned)->not->toContain('**SSO**')
            ->and($planned)->not->toContain('**SCIM**');
    });
});

// 2026-12-18-1804 criterion 18: the test case base, not a per-suite hook,
// keeps every suite off the network.
it('refuses an HTTP call nobody faked, even after booting again', function (): void {
    expect(fn () => Http::get('https://example.com'))->toThrow(StrayRequestException::class);

    $this->refreshApplication();

    expect(fn () => Http::get('https://example.com'))->toThrow(StrayRequestException::class);
});

it('schedules no OAuth pruning while the authorization server is off', function (): void {
    $runs = array_filter(app(Schedule::class)->events(), fn ($event): bool => str_contains((string) $event->command, 'guardian:prune-oauth-resources'));

    expect($runs)->toBe([])
        ->and(Artisan::all())->toHaveKey('guardian:prune-oauth-resources');
});
