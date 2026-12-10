Risk: high

## What changed
- Dependencies: `composer.json` requires Keystone `^3.0` and Keen `^3.0` (Keen moves from require-dev to require), Roster `^3.0` in require-dev, branch-alias `3.0.x-dev`.
- Audit seams: imports move from `Keystone\Audit` to `Keen\Audit` (`AuditHooks`, `AuditTrail`) in the SSO, SCIM, TwoFactor and Labels code. `registerCortex()` is gone; Cortex 3 pulls Guardian itself.
- History: Keen 3 serves `GET guardian/history` and `list-guardian-history-tool`. Guardian adds only a rule in `GuardianServiceProvider::boot()` through `Keen::authorizeHistory('guardian', ...)`.
- Guest password routes now read the group's middleware through `Package::routeMiddleware()`.
- Config banners, README, SKILL.md, AGENTS.md, CHANGELOG, a new UPGRADE.md, OpenAPI and client version 3.0.0, the standalone CI job, and a standards-feedback row.
- Tests: base test cases load Keen; new `KeenTest`, `DocsTest` and arch cases; existing tests adjusted.

## Why
Guardian has to move to the v3 suite, where Keystone has generic helpers only, Keen owns audit and history, and Cortex pulls packages itself. Behaviour, API, MCP tools and the role store stay the same.
- D-001: Keen is required, not optional.
- D-002: no runtime guards. Tests load Keen's provider and turn auditing off where query counts matter.
- D-003: Guardian registers its own history rule, so the whole history needs `guardian.security.view`.
- D-004: tests identify package routes by controller namespace, not by name prefix.
- D-005: tests no longer rely on fixed counts of the declared tools.
- D-006: `SyncPermissionsTest` keeps only `guardian.%` grants.

## Look at
- `src/GuardianServiceProvider.php:185`: the history authorization rule. Check guest, null, model and class-string subject handling.
- `src/Domains/Password/routes.php:20`: guest routes must stay open for list and non-list middleware values.
- `composer.json`: Keen now in require, which breaks the installed `architecture/dependencies` standard (recorded in standards-feedback).
- `config/guardian.php`: the `audit` and `cortex` banners. Keys and defaults should be unchanged.
- `tests/Feature/Role/SyncPermissionsTest.php`: edited although the role store is meant to be untouched.

## Tested
- Criteria 1, 12: `ComposerTest` and `PackageWiringTest`.
- Criteria 2-4: `ArchTest` and `RoleAssignmentLabelsTest`.
- Criterion 5: `SsoAuditTest`, `ScimAuditTest`, `ScimAuditContextTest`, `MorphAliasesTest` and `KeenTest`.
- Criteria 6, 16: `KeenTest`.
- Criterion 7: `PasswordHttpTest`.
- Criterion 8: `ConfigTest`.
- Criteria 9, 10: `DocsTest`.
- Criterion 11: `OpenApiTest`.
- Criterion 13: the existing Role, Permission and Authorization tests.
- Criterion 14: standards-feedback row (no automated test).
- Criterion 15: the round 2 gate passed (PASS: phpstan, pint, 100% type coverage, pest, and `ringside check`).

## Risks
- Public contract: Guardian 3.0 is breaking. Keen is required, Keystone and Keen are `^3.0`, and `routes.middleware` must be a list of strings.
- New data exposure: Keen now serves Guardian's history. Role, SSO, SCIM, two-factor and token changes are readable by users with `guardian.security.view`. Secrets are redacted, and a test covers this for two-factor.
- Standards drift: Keen in `require` conflicts with the installed standard until Standards PR #4 merges.
- Criterion 13 deviation: `SyncPermissionsTest` and `HttpAuthorizationTest` changed (D-004, D-006). The gate marked this as minor. `src/` role code is untouched.
- Build depends on Roster v3 and local Keen and Keystone worktrees. Roster seams were not checked beyond the passing gate.
- Open findings: none (nits: 0).
