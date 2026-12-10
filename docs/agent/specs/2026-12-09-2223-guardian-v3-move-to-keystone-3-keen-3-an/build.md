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
