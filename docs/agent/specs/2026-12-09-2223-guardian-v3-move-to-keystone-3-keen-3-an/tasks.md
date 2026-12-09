# Tasks: Guardian v3: move to Keystone 3, Keen 3 and Cortex 3

Build against the Keystone, Keen and Roster v3 worktrees through a gitignored `composer.local.json` (path repositories, `options.versions` `3.0.x-dev`, before the VCS ones); never `composer local:install`. If a design question comes up, choose the most conservative option consistent with spec.md, record it in decisions.md, and continue. Never edit `vendor/`.

## Group 1: Move to Keystone 3 and Keen 3
depends on: none
files: composer.json, src/GuardianServiceProvider.php, tests/TestCase.php, src/Support/Labels.php, src/Domains/TwoFactor/TwoFactorServiceProvider.php, src/Domains/Sso/SsoServiceProvider.php, src/Domains/Sso/Support/SsoAudit.php, src/Domains/Scim/ScimServiceProvider.php, src/Domains/Scim/Support/ScimAudit.php, src/Domains/Password/routes.php, tests/ArchTest.php, tests/Pest.php, tests/StandaloneTestCase.php, tests/Modes/Standalone/StandaloneTest.php, tests/Feature/ComposerTest.php, tests/Feature/PackageWiringTest.php, tests/Feature/KeenTest.php, tests/Feature/Scim/ScimAuditContextTest.php, tests/Feature/Http/RoleAssignmentLabelsTest.php, tests/Feature/Http/PasswordHttpTest.php, tests/Feature/Sso/SsoAuditTest.php, tests/Feature/Scim/ScimAuditTest.php, tests/Feature/MorphAliasesTest.php, .github/workflows/tests.yml
criteria: 1, 2, 3, 4, 5, 6, 7, 12, 13, 16

- [ ] 1.1 Write tests: `ComposerTest`/`PackageWiringTest` for the constraints, suggest text and `3.0.x-dev` alias (criterion 1) and the standalone workflow step (criterion 12); `ArchTest` rules and string scan (criteria 2, 3); new `tests/Feature/KeenTest.php` for the two-factor redaction (criterion 5), the history route/tool and `guardian.audit.enabled` off (criterion 6), and the history rule: guest 401, 403 without `guardian.security.view`, 200 with it, a record's `view` policy, a gone record's `viewAny` (criterion 16); `PasswordHttpTest` guest cases for the shipped list, `['api', 'auth:sanctum']`, `'auth:sanctum'` and a keyed array (criterion 7); switch the audit imports in `ScimAuditContextTest` and `RoleAssignmentLabelsTest` with auditing off in the latter where it counts queries; register `KeenServiceProvider` and Keen's migrations in `TestCase` and `StandaloneTestCase` and drop the per-test registrations that become redundant (criterion 4).
- [ ] 1.2 `composer.json`: keystone `^3.0`, keen `^3.0` in `require` (out of `require-dev`), roster `^3.0` in `require-dev` and `suggest`, `dev-main` → `3.0.x-dev`. Install against the v3 worktrees.
- [ ] 1.3 Switch every `Keystone\Audit` import to Keen's namespace; no runtime guard around Keen (D-002); delete `registerCortex()`; register `Keen::authorizeHistory('guardian', ...)` in `GuardianServiceProvider::boot()` (D-003).
- [ ] 1.4 `Domains/Password/routes.php`: read the group middleware through Guardian's `Package::routeMiddleware()`.
- [ ] 1.5 Standalone: `.github/workflows/tests.yml` job removes only Roster, checks Roster absent and Keen present, renamed "Standalone (no Roster)"; Standalone registers Keen's provider; update comments in `StandaloneTestCase`, `StandaloneTest`, `tests/Pest.php`. Follow Keen 3's `require-dev`, scripts and `ring-master.yml` commands where `PackageWiringTest` compares them.
- [ ] 1.6 Run `vendor/bin/pest`; confirm no file under `src/Domains/Role`, `src/Domains/Permission` or the role-store/gate methods changed (criterion 13).

## Group 2: Docs, config banners, versions and the release gate
depends on: Group 1
files: config/guardian.php, CHANGELOG.md, UPGRADE.md, README.md, resources/boost/skills/guardian/SKILL.md, CLAUDE.md, workbench/app/Providers/WorkbenchServiceProvider.php, client/package.json, openapi.json, client/src/**, tests/Feature/ConfigTest.php, tests/Feature/DocsTest.php, tests/Feature/OpenApiTest.php, docs/agent/standards-feedback.md
criteria: 8, 9, 10, 11, 14, 15

- [ ] 2.1 Write tests: `ConfigTest` banner tokens (criterion 8); `DocsTest` for CHANGELOG Unreleased, `UPGRADE.md`, README, SKILL.md and CLAUDE.md tokens, including the history rule in UPGRADE.md and README (criteria 9, 10, 16); `OpenApiTest` expects `3.0.0` (criterion 11).
- [ ] 2.2 Rewrite the `audit` and `cortex` banners in `config/guardian.php` without changing keys or defaults.
- [ ] 2.3 CHANGELOG "Unreleased" (To be released as v3.0.0; Breaking, Changed), new `UPGRADE.md` "Upgrading to 3.0 from 2.x", README (with the history rule), Boost skill, CLAUDE.md "Role in the suite".
- [ ] 2.4 Scramble `version` and `client/package.json` to `3.0.0`; `composer client:generate`; check `git diff openapi.json` shows only the version.
- [ ] 2.5 Add the `architecture/dependencies` row to `docs/agent/standards-feedback.md` (criterion 14).
- [ ] 2.6 Run `composer test` (criterion 15), then `vendor/bin/pest`.
