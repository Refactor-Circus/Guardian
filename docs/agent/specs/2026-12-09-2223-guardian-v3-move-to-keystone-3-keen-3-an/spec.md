# Guardian v3: move to Keystone 3, Keen 3 and Cortex 3

Ticket: [T-001](../../tickets/T-001.md)

## Goal

Release Guardian as **v3.0.0** on the v3 suite: Keystone 3.0 (generic helpers only), Keen 3.0 (audit and history) and Cortex 3.0 (pulls packages itself). Guardian's behaviour, API, MCP tools and role store stay the same; what changes is where the audit seams come from, that Keen becomes a requirement, and that Keen now serves Guardian's history.

## Acceptance criteria

1. `composer.json` requires `refactor-circus/keystone` `^3.0` and `refactor-circus/keen` `^3.0` (Keen no longer in `require-dev`), requires-dev `refactor-circus/roster` `^3.0`, its `suggest` entry for Roster says `^3.0`, and `extra.branch-alias.dev-main` is `3.0.x-dev`. `tests/Feature/ComposerTest.php` and `tests/Feature/PackageWiringTest.php` assert exactly that.
2. Guardian uses `RefactorCircus\Keen\Audit\AuditHooks`, `Keen\Audit\Contracts\AuditTrail` and (tests) `Keen\Audit\NullAuditTrail`. `tests/ArchTest.php` asserts `RefactorCircus\Guardian` does not use `RefactorCircus\Keystone\Audit` or `RefactorCircus\Keystone\Cortex`, and a string scan of `src/`, `config/`, `database/` and `workbench/` finds none of `Keystone\Audit\`, `Keystone\Cortex\`, `Keystone\Contracts\UnauditedActionEvent`, `registerCortex`, `loadHistoryRoutes`, `ListHistoryTool`, `withoutHistory`.
3. `GuardianServiceProvider` no longer calls `registerCortex()`, and no file in `src/` names `RefactorCircus\Cortex` (arch test).
4. `tests/TestCase.php` and `tests/StandaloneTestCase.php` register `KeenServiceProvider` and load Keen's migrations; Guardian has no runtime guard around Keen (`ArchTest` string scan: no `bound(AuditTrail` / `singletonIf(AuditHooks` in `src/`). A label registered with `app(AuditHooks::class)->label()` is what role assignments' `user_label` / `scope_label` show, with auditing turned off (`guardian.audit.enabled` false) in `tests/Feature/Http/RoleAssignmentLabelsTest.php`, whose query counts must not include audit writes (D-002).
5. With `guardian.audit.enabled` on, Guardian's changes are recorded as package `guardian` as in 2.x: the existing `Sso/SsoAuditTest`, `Scim/ScimAuditTest`, `Scim/ScimAuditContextTest` and `MorphAliasesTest` pass against Keen 3, and a two-factor enrolment's entry holds none of `secret`, `destination`, `code_hash`, `public_key`, `credential_id` (new case in `tests/Feature/KeenTest.php`).
6. `GET guardian/history` (`guardian.history.index`) exists behind `guardian.routes.middleware`, `GuardianServer`'s catalog (browsed through tool search, `tests/Pest.php` helper) includes `list-guardian-history-tool` exactly once and still every Guardian tool, and with `guardian.audit.enabled` false the route answers 404 and the tool is absent. Guardian declares no history route or tool itself (`tests/Feature/KeenTest.php`).
7. `password-policy` and `passwords/check` stay open to guests whatever `guardian.routes.middleware` holds: the shipped list, a list naming `auth:sanctum`, and a non-list value (`'auth:sanctum'`, a keyed array), for which Keystone 3 applies `api`, `auth:api` to the group. `Domains/Password/routes.php` reads the group's middleware through Guardian's `Package::routeMiddleware()`; cases in `tests/Feature/Http/PasswordHttpTest.php`.
8. `config/guardian.php` keeps the `audit` and `cortex` sections with their current keys and defaults (`ConfigTest` unchanged there, `ConfigShape::assertFollowsSuitePattern` still passes). The `audit` banner says Keen 3 serves Guardian's history (`GET {prefix}/history`, `list-guardian-history-tool`), who may read the whole history (`keen.entries.view` or `viewAuditLog`; one record's follows its `view` policy) and how to turn it off (`guardian.audit.enabled` false, or Keen's `keen.history.except`); the `cortex` banner says Cortex 3 offers Guardian's server on its own while `cortex.enabled` is on. `ConfigTest` checks those tokens.
9. `CHANGELOG.md` "Unreleased" says "To be released as v3.0.0" with `### Breaking` (Keystone and Keen `^3.0`, Keen now required, Roster `^3.0`, history served by Keen for Guardian, `routes.middleware` must be a list of strings) and `### Changed` (no `registerCortex()`; Cortex 3 pulls Guardian; OpenAPI/client 3.0.0). A new `UPGRADE.md` has "Upgrading to 3.0 from 2.x" for applications (require the suite together at `^3.0`, run Keen's migrations, grant `keen.entries.view` to roles that read Guardian's history or switch it off, keep an auth middleware in `routes.middleware` as a list, re-run `route:cache`). `tests/Feature/DocsTest.php` asserts those headings and tokens.
10. `README.md` (Keen moves from the optional table to the requirements, and its history route and tool are mentioned), `resources/boost/skills/guardian/SKILL.md` and `CLAUDE.md` ("Role in the suite": Keen required, standalone mode = no Roster) name no removed Keystone API and match criteria 1, 6 and 8: `DocsTest` asserts README and SKILL.md list `refactor-circus/keen` as required and mention `list-guardian-history-tool`, and none of the three files contains `registerCortex`, `Keystone\Audit` or "Keen is a dev dependency".
11. The OpenAPI document's `info.version` and `client/package.json`'s `version` are `3.0.0`, regenerated with `composer client:generate`; `tests/Feature/OpenApiTest.php` asserts `3.0.0` and passes and `openapi.json` has no `guardian.history.index` operation; the verify step checks with `git diff` that `openapi.json` changes only in its version.
12. The `standalone` CI job removes only `refactor-circus/roster`, checks Roster is absent and `RefactorCircus\Keen\Keen` present, and is named "Standalone (no Roster)"; `tests/StandaloneTestCase.php` registers no Roster provider but does register Keen's, and its comments and `tests/Pest.php`'s say so. A `tests/Feature/PackageWiringTest.php` case reads `.github/workflows/tests.yml` and checks the job's `composer remove` names Roster and not Keen.
13. Guardian's role store is untouched: no change under `src/Domains/Role`, `src/Domains/Permission` or in `GuardianServiceProvider::registerRoleStore()`/`registerGate()`, and the existing `tests/Feature/Authorization`, `Role` and `Permission` tests pass unchanged.
14. `docs/agent/standards-feedback.md` has a row for Keen in `require` against the installed `architecture/dependencies` ("an optional integration is never in require"), citing Standards PR #4.
15. `composer test` (PHPStan, Pint, 100% type coverage, Pest) passes against Keystone 3.0, Keen 3.0 and Roster 3.0.
16. `GuardianServiceProvider::boot()` registers Guardian's history rule with `Keen::authorizeHistory('guardian', ...)` (D-003). `tests/Feature/KeenTest.php`, over `GET guardian/history` and `list-guardian-history-tool`: a guest gets 401; a signed-in user without `guardian.security.view` gets 403 for the whole history, and 200 with it; with `subject_type`/`subject_id` of a record, the answer follows the record's `view` policy (403 without, 200 with, whatever `guardian.security.view` says); for a record that is gone (class-string subject) it follows `viewAny` on the class. `UPGRADE.md` and `README.md` state the rule (DocsTest tokens: `guardian.security.view`, `viewAny`).

## Design

- **Audit seams (criteria 2, 4, 5).** Replace the imports one for one; method names are unchanged in Keen 3 (`label()`, `context()`, `redact()`, `labelFor()`, `available()`). No guard: Keen's provider is always loaded (D-002). Tests register `KeenServiceProvider` in the base test cases and turn `guardian.audit.enabled` off where query counts matter.
- **Cortex (criterion 3).** Delete the `registerCortex()` call. Config `cortex.*` stays for Cortex 3 to read.
- **History (criteria 6, 16).** Keen 3 loads its history route into Guardian's API group and its tool through Keystone's `McpHooks`; Guardian adds only the rule, in `boot()`: `Keen::authorizeHistory('guardian', fn (?Authenticatable $user, Model|string|null $subject): bool => ...)` — false for a guest; null subject: `Support\Authorization` check of `guardian.security.view`; a model: `Gate::forUser($user)->allows('view', $subject)`; a class-string: `allows('viewAny', $subject)`. `tests/Feature/KeenTest.php` checks no route or tool clashes with Guardian's (Guardian has no `{prefix}/{param}` top-level route; check anyway via the route list).
- **Guest password routes (criterion 7).** `$middleware = PackageRegistry`-resolved Guardian `Package` `->routeMiddleware()`; keep excluding every `auth` / `auth:*` entry plus `Authenticate::class`.
- **Composer (criterion 1).** Edit `composer.json` only; `composer.lock` is not committed. `refactor-circus/keen` keeps its VCS repository.
- **Docs and versions (criteria 8–12).** Follow v2.1's CHANGELOG/DocsTest pattern. `WorkbenchServiceProvider`'s Scramble `version` and `client/package.json` to `3.0.0`, then `composer client:generate`.

## Out of scope

- Any change to the role store, abilities, policies, routes or MCP tools beyond criterion 7.
- Roster's own v3 changes: if Roster 3 changes a seam Guardian uses (`MembershipSources`, `SignInRequirement`, `ExternalSignIn`, `requireSignIn()`, `provisionedStatus()`), that is a follow-up found by criterion 15.
- Tagging or releasing (package-release does that once the suite is merged).

## Risks and open questions

- **Waits for Roster v3.** Roster has no v3 worktree; the build cannot install (Roster `^3.0` in require-dev needs Keystone 3) until it does. Build against Keystone, Keen and Roster v3 worktrees through a gitignored `composer.local.json`.
- **Keen 3's `require-dev` and scripts.** `PackageWiringTest` compares Guardian's dev tools, scripts, `bin/composer-local.php` and `ring-master.yml` `commands` with the installed Keen; Keen 3 may have changed them, so follow Keen 3, not 2.1.
- **New surface for hosts.** Keen 3 serves Guardian's history to readers with `keen.entries.view`/`viewAuditLog`; the entries hold role, permission, SSO, SCIM, two-factor and token changes (secrets redacted). Documented in criteria 8–9.
- **Standards drift.** Keen in `require` breaks the installed `architecture/dependencies` until Standards PR #4 merges (criterion 14).
- Open questions 1 and 2 were answered: D-001 (Keen required) and D-003 (Guardian history rule).
- **Audit cost in tests.** With Keen loaded everywhere, every action writes audit entries; tests counting queries turn auditing off (D-002).

## Addendum 2026-12-09: user decisions (D-001, D-002, D-003)

- D-001: Keen `^3.0` stays in `require` (criterion 1 unchanged).
- D-002: Keen's provider loads in `TestCase` and `StandaloneTestCase`; no runtime guards (`singletonIf(AuditHooks)` and the bound-`AuditTrail` check are dropped). Criterion 4 rewritten, criterion 12 changed (Standalone registers Keen's provider; the CI job still removes only Roster). Shaping note S1 is superseded.
- D-003: Guardian registers its own history rule: whole history needs `guardian.security.view`, a record's history its `view` policy, a gone record's class `viewAny`; guests refused. New criterion 16; UPGRADE.md and README document it. Decision B3 is superseded.
