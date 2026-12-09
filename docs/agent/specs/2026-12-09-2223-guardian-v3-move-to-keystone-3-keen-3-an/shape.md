# Guardian v3: move to Keystone 3, Keen 3 and Cortex 3 — Shaping Notes

Ticket: [T-001](../../tickets/T-001.md) (file tracker, per `ring-master.yml` `tickets.default: file`)

## Scope

A breaking major release, **v3.0.0**, released with the rest of the suite. Guardian moves to Keystone 3.0, which keeps only generic helpers (Keystone #21); audit and history now live in Keen 3.0 (Keen #15) and the Cortex integration in Cortex 3.0 (Cortex #24).

- Composer: `refactor-circus/keystone ^3.0`; `refactor-circus/keen ^3.0` moves from `require-dev` to `require`; `refactor-circus/roster ^3.0` (require-dev, suggest); `dev-main` aliased to `3.0.x-dev`.
- Code: drop `registerCortex()` from `GuardianServiceProvider::boot()`; switch the `Keystone\Audit\AuditHooks` / `Audit\Contracts\AuditTrail` / `Audit\NullAuditTrail` imports to Keen's namespace (src: `Support\Labels`, `Domains\TwoFactor\TwoFactorServiceProvider`, `Domains\Sso\SsoServiceProvider`, `Domains\Sso\Support\SsoAudit`, `Domains\Scim\ScimServiceProvider`, `Domains\Scim\Support\ScimAudit`; tests: `Scim\ScimAuditContextTest`, `Http\RoleAssignmentLabelsTest`); make `Domains/Password/routes.php` read the group middleware through Keystone 3's `Package::routeMiddleware()`.
- Docs: CHANGELOG, a new UPGRADE.md, README, config banners (`audit`, `cortex`), the Boost skill, CLAUDE.md; OpenAPI document and client version 3.0.0.
- CI: the `standalone` job removes only Roster (Keen is now required).

Not affected (checked with the brief's grep and by reading): Guardian has no `loadHistoryRoutes()`, no history tool, no `withoutHistory()`, no `authorizeHistory()`, no `->audits()`, no `UnauditedActionEvent` or `Auditable`. `Testing\ConfigShape` stays (Keystone 3 only stops checking `audit`/`cortex`). Guardian's default `routes.middleware` is already a list.

Keystone's authorization contracts Guardian implements (`Authorization\Contracts\Permissions`, `Roles`, `Scope`, `ScopeChain`, `Abilities`, `Authorizer`, `Policy`, `Testing\FakePermissions`/`FakeRoles`) are unchanged in Keystone 3: `git diff origin/main...HEAD -- src/Authorization src/Auth src/Policies src/Testing/FakePermissions.php src/Testing/FakeRoles.php` in the Keystone worktree is empty, and the `KeystoneServiceProvider` diff only rewords a docblock about them. Guardian's role store is out of scope.

## Decisions

From the suite brief (binding):

- B1. Every suite constraint moves to `^3.0`, including Roster in require-dev, which is not built at v3 yet: the build waits for Roster's v3 worktree.
- B2. Keen goes in `require`, because Guardian uses Keen's API: it registers audit hooks (`redact()`, `context()`, `label()`, `labelFor()`) and asks `AuditTrail::available()`. Keystone's UPGRADE step 6 and Keen's "steps for packages" step 1.
- B3 (superseded by D-003). No history rule is added: Guardian had no `authorizeHistory()` in 2.x, so Keen's default applies (whole history needs `keen.entries.view`, `viewAuditLog` or a rule; one record's history follows its `view` policy).
- B4. Keep the `audit` and `cortex` config sections as they are (Keystone UPGRADE step 7): Keen and Cortex read them.

Taken while shaping (open for review):

- S1 (superseded by D-002). Guardian must boot when Keen is installed but its provider is not registered (Guardian's own default `TestCase` and `StandaloneTestCase` list no Keen provider; Testbench discovers no packages). Keystone 2 bound `AuditHooks` and `AuditTrail` (`NullAuditTrail`) for everyone; Keen 3 binds them only in its `AuditServiceProvider`. So Guardian registers `singletonIf(AuditHooks::class)` (Keen does the same, either order wins with the same concrete) and asks `AuditTrail` only while it is bound. The alternative, registering Keen's provider in every test, would add Keen's history route and tool to every route/tool-catalog test.
- S2. The `standalone` CI job and `tests/Modes/Standalone` become "no Roster": Keen can no longer be removed. Per D-002 the mode registers Keen's provider.
- S3. The OpenAPI `info.version` and `@refactor-circus/guardian-client` version move to `3.0.0`, as they moved to `2.1.0` for v2.1. The API itself is unchanged; Keen's `guardian/history` route is Keen's and stays out of Guardian's document (the workbench registers no Keen provider).
- S4. Keen in `require` departs from the installed `architecture/dependencies` ("an optional integration is never in require"); the rewrite in Standards PR #4 allows it. Recorded in `docs/agent/standards-feedback.md`.

## Context

- Upgrade guides read: Keystone `UPGRADE.md` and CHANGELOG "Unreleased", Keen `UPGRADE.md`, Cortex `UPGRADE.md` (worktrees listed in references.md).
- Keen 3 serves `GET {prefix}/history` (`{key}.history.index`) and `list-{key}-history-tool` for every registered package, Guardian included ("including packages that never served history (Guardian, ...)"); it is new surface for Guardian's users and goes in the upgrade notes.
- Cortex 3 offers every package's MCP server unless `{key}.cortex.enabled` is false; Guardian's `cortex` section already has `enabled`, `server`, `tools`.
- Precedent: Guardian v2.1 (CHANGELOG "Upgrading to v2.1.0", `DocsTest`, `ComposerTest`, `PackageWiringTest`, `OpenApiTest`).

## Standards

architecture/dependencies, architecture/service-providers, architecture/container-bindings, architecture/configuration, architecture/public-api, http/routes, testing/arch-tests, testing/test-layers. See standards.md.
