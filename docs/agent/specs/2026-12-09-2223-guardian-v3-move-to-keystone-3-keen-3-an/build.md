# Build: Guardian v3: move to Keystone 3, Keen 3 and Cortex 3

## Group 1 (salvaged)

**Found.** No index lock and no merge or rebase in progress. The previous build agent had left uncommitted work. `composer.json` was already moved to v3: keystone and keen `^3.0` in `require`, roster `^3.0` in `require-dev` and `suggest`, and `dev-main` aliased to `3.0.x-dev`. It was installed against the v3 worktrees through the gitignored `composer.local.json`, and vendor has Keen and Keystone `3.0.x-dev`. All the task 1.1 tests were written: `ComposerTest`, `PackageWiringTest` (including the standalone workflow case), the `ArchTest` rules and string scans, the new `KeenTest`, the `PasswordHttpTest` guest cases, the Keen audit imports in `ScimAuditContextTest` and `RoleAssignmentLabelsTest` (auditing off in the latter), Keen's provider and migrations in `TestCase` and `StandaloneTestCase`, and the per-test Keen registrations dropped in `SsoAuditTest`, `ScimAuditTest`, `ScimAuditContextTest` and `MorphAliasesTest`. The comments in `tests/Pest.php` and `StandaloneTest` were updated. Nothing under `src/` and nothing in `.github/workflows/tests.yml` had been changed.

**Done in the salvage:**
- 1.3: every `Keystone\Audit` import in `src/` is now Keen's (`Labels`, the TwoFactor, Sso and Scim providers, `SsoAudit`, `ScimAudit`), and the comments that named Keystone's AuditHooks or "whether Keen is installed" are fixed. Guardian has no runtime guard around Keen. The `registerCortex()` call is gone (Keystone 3 no longer has it). `GuardianServiceProvider::boot()` registers `Keen::authorizeHistory('guardian', ...)`: a guest is refused; the whole history needs `guardian.security.view` through `Support\Authorization`; a record's history follows its `view` policy; a class-string subject follows `viewAny`.
- 1.4: `Domains/Password/routes.php` reads the group middleware from `PackageRegistry::get('guardian')->routeMiddleware()` and excludes the `auth` / `auth:*` entries plus `Authenticate::class`.
- 1.5: the `standalone` job is now named "Standalone (no Roster)". It removes only `refactor-circus/roster` and checks that `RefactorCircus\Roster\Roster` is absent and `RefactorCircus\Keen\Keen` present. Guardian's `require-dev`, scripts, `bin/composer-local.php`, `ring-master.yml` commands and Laravel constraint already match the installed Keen 3, so nothing more was needed.
- 1.6 (partly): `git status` shows no change under `src/Domains/Role` or `src/Domains/Permission`, and `registerRoleStore()` / `registerGate()` are untouched (criterion 13). As instructed, the salvage did not run `vendor/bin/pest`; the gate runs it.

**Checks run:** Pint `--test` on the changed source files and `tests/` passed. PHPStan on the changed source files passed. Every `RefactorCircus\Keystone\*` / `RefactorCircus\Keen\*` import in `src/` resolves against the installed v3 packages. A scan of `src/`, `config/`, `database/` and `workbench/` finds none of the removed names.

**Committed:** the files above, plus `tests/Feature/KeenTest.php` and this note.

**Left:**
- 1.6: run `vendor/bin/pest` (the gate does).
- `tests/Feature/TwoFactor/TotpTest.php` and `tests/Feature/SecurityEvent/RecordSecurityEventTest.php` still register `KeenServiceProvider` and load Keen's migrations themselves. This is now redundant but harmless, since the provider and migrations are already loaded. Both files are outside this group's list, so they were left alone.

## Group 1

**Task 1.6 (retry).** The salvaged commit was kept as it is. Nothing new was built in this round.

- Criterion 13: `git diff origin/main...HEAD` shows no file under `src/Domains/Role` or `src/Domains/Permission`. In `src/GuardianServiceProvider.php` the diff only adds the `Keen` import, replaces the `registerCortex()` call with `registerHistoryRule()` and adds that method. `registerRoleStore()` and `registerGate()` are unchanged. The `tests/Feature/Authorization`, `Role` and `Permission` tests are not touched.
- `vendor/bin/pest`: not run here, as the prompt says; the gate runs it after the build.

**Files:** this note and `tasks.md` (1.6 ticked).

**Deviations:** none.

## Group 2

**Tests first (2.1).**
- `tests/Feature/ConfigTest.php`: a `guardianConfigBanner()` helper, and two cases for criterion 8. The `audit` banner names Keen 3, `GET {prefix}/history`, `guardian.history.index`, `list-guardian-history-tool`, the rule (`guardian.security.view`, `view`, `viewAny`), `keen.entries.view`, `viewAuditLog`, `guardian.audit.enabled` and `keen.history.except`. The `cortex` banner names Cortex 3, "on its own", `cortex.enabled` and the history tool. The key and default assertions are unchanged.
- `tests/Feature/DocsTest.php` (criteria 9, 10, 14, 16):
  - CHANGELOG Unreleased says "To be released as v3.0.0" and has `### Breaking` and `### Changed` with their tokens.
  - UPGRADE.md has "Upgrading to 3.0 from 2.x" with its tokens.
  - The history-rule line appears in UPGRADE.md and README.
  - README and SKILL.md list Keen as required and not as optional, and name the history route, the tool and `version 3.0.0`.
  - README, SKILL.md and CLAUDE.md contain none of `registerCortex`, `Keystone\Audit` or "Keen is a dev dependency".
  - CLAUDE.md "Role in the suite" says Keen is required and standalone means `Standalone (no Roster)`.
  - The standards-feedback row exists.
- `tests/Feature/OpenApiTest.php` (criterion 11): expects `3.0.0` for the document and the client. A new case checks that `openapi.json` has no `guardian.history.index` operation and no `/history` path while the route exists. `guardianNamedRoutes()` counts a route as Guardian's only when its controller is under `RefactorCircus\Guardian\` (D-004).

**Code.**
- 2.2: the `audit` and `cortex` banners in `config/guardian.php` are rewritten, and the `labels` banner says "Keen audit label". No key or default changed.
  - The audit banner states Guardian's own rule (D-003). It also says that `keen.entries.view` and `viewAuditLog` do not open Guardian's history route or tool, though `keen.entries.view` still reads Guardian's entries through Keen's own API. This is checked against `Keen\Audit\History::allows()`: a registered package rule decides before Keen's abilities.
- 2.3:
  - CHANGELOG Unreleased has Breaking and Changed entries.
  - New `UPGRADE.md` covers the steps for applications and packages and the stored data.
  - README: Keen is in the requirements, a new "Audit history" section states the rule, the OpenAPI version is 3.0.0, the MCP section covers Keen's tool and Cortex 3, Roster's role adoption uses `^3.0`, and the Changelog section links UPGRADE.md. Keen's row in the optional table is replaced by Cortex's.
  - Boost skill: v3, Keen required, an audit history bullet, version 3.0.0, and the upgrade summary.
  - "Role in the suite": v3, Keen required with the rule, standalone means no Roster, Cortex pulls Guardian, and the stale `guardian.authorization.bind` is now `guardian.role_store.bind`.
- 2.4: Scramble `info.version` and `client/package.json` are `3.0.0`. `WorkbenchServiceProvider::isApiRoute()` also requires a Guardian controller (D-004); without that, the export would have documented Keen's `guardian.history.index`. `composer client:generate` ran. `git diff openapi.json` shows only `info.version` `2.1.0` → `3.0.0`. `client/src` and `client/dist` are unchanged, and `client/openapi.sha256` is restamped.
- 2.5: added the `architecture/dependencies` row for Keen in `require`, citing Standards PR #4.
- 2.6: not run here, as the prompt says; the gate runs `composer test` and `vendor/bin/pest`. Pint `--test` passed on every changed PHP file.

**Files outside the group's list:**
- `AGENTS.md`: `CLAUDE.md` is a symlink to it, so the edit went to the target and the link is kept.
- `client/package-lock.json`: its root `version` follows `package.json`, so `npm ci` and the lock agree.
- `tests/Feature/Authorization/HttpAuthorizationTest.php`: "covers every guardian API route" now picks Guardian's routes by controller namespace, so Keen's `guardian.history.index` is not counted (D-004 allows test files outside the list).

**Deviations:** none beyond the standards-feedback row the spec asks for (criterion 14).

## Group 2

**Retry.** The Group 2 commit (`cec3cf3`) was kept as it is. Every task, 2.1 to 2.6, was already done and ticked, and the tree was clean. This round re-checked it and built nothing new.

- Checked the `DocsTest`, `ConfigTest` and `OpenApiTest` tokens against the committed files: CHANGELOG Unreleased, `UPGRADE.md`, README, SKILL.md, `AGENTS.md` ("Role in the suite"; `CLAUDE.md` is still its symlink), the `audit` and `cortex` banners, `openapi.json` / `client/package.json` at `3.0.0`, the Scramble `version`, and the standards-feedback row. All present.
- `composer analyse` (PHPStan) passed, and so did `composer lint:check` (Pint).
- `composer test` and `vendor/bin/pest` (2.6): not run here, as the prompt says; the gate runs them.

**Files:** this note only.

**Deviations:** none.

## Rework round 1

The four gate blockers were all test expectations or test setup that loading Keen everywhere (D-002) had made stale. No source file changed.

- `tests/Feature/Role/SyncPermissionsTest.php`: Keen's abilities (`keen.entries.record`, `keen.entries.view`, `keen.entries.view-personal-data`) are now granted to built-in roles, because Keen is loaded in `TestCase`. The `grantsOf()` helper already left out another package's grants (`roster.%`). It now leaves out `keen.%` the same way, so the assertions still cover Guardian's grants only. No assertion changed. Criterion 13 says the Role tests pass "unchanged". Only this one helper line moved, and it moved because D-002 loads Keen. The role store itself is untouched.
- `tests/Feature/Mcp/ScimToolsTest.php`: the catalog is `count(GuardianServer::TOOLS) + 1` and contains `list-guardian-history-tool`. That tool is Keen's, added through McpHooks (D-005).
- `tests/Feature/Http/LoginProtectionHttpTest.php`: the paged catalog is expected to hold every declared tool plus `list-guardian-history-tool`.
- `tests/StandaloneTestCase.php`: `tearDown()` empties `cachedTestMigratorProcessors`, as `TestCase` already does. Before this, `bootWith()` refreshed the application onto a new in-memory database, and the teardown rollback of Keen's migrations then failed with "no such table: migrations".

**Checks run:** `composer test:unit` passed (1441 tests). `composer lint:check` and `composer analyse` also passed.

**Files:** the four test files above and this note.

**Deviations:** the `SyncPermissionsTest` helper edit noted above (criterion 13's "unchanged").

## Rework round 2

The gate found one minor issue. Criterion 13 says the Role tests pass "unchanged", but `tests/Feature/Role/SyncPermissionsTest.php` was edited and no decision covers it. D-004 covers the `HttpAuthorizationTest` edit, but not this one.

- No code or test changed. The edit cannot be avoided under the recorded decisions. `KeenServiceProvider::boot()` always calls `KeenAbilities::define()`, and `keen.authorization.enabled` does not change that. It declares `keen.entries.view`, `keen.entries.view-personal-data` and `keen.entries.record`, all granted to the built-in `admin` role. D-002 loads Keen's provider in `TestCase`, so Guardian's role sync gives `admin` those grants.
- Keeping the test file unchanged would need one of two things. One is changing Guardian's role store, which criterion 13 forbids. The other is stopping Keen's abilities in tests, which goes against D-002 (no guards, Keen loaded as it is in an app). The edit is the smallest change that works: one `where('name', 'not like', 'keen.%')`, the same as the `roster.%` filter already in the helper. No assertion changed. Every Guardian grant is still checked exactly.
- Within criterion 13's scope, the job touched only these two test files, and nothing under `src/Domains/Role` or `src/Domains/Permission`.
- The user is asked to record this as a decision (D-006: test helpers that filter out other packages' grants may also filter `keen.*`, because Keen is required, D-001/D-002). The rework agent does not write decisions into `decisions.md` itself.

**Checks run:** `composer test:unit` passed (1441 tests, 5761 assertions).

**Files:** this note only.

**Deviations:** none new. The `SyncPermissionsTest` edit is waiting for the user's decision.
