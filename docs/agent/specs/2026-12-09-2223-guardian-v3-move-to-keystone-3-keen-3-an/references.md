# References

| Location | Relevance | Pattern to borrow |
| --- | --- | --- |
| `/Users/jay/Projects/packages/Keystone--2026-12-09-1718-keystone-v3-keep-only-generic-helpers/UPGRADE.md`, `CHANGELOG.md` (Unreleased) | What Keystone 3 removes and the steps for packages | Steps 1, 2, 5, 6, 7, 9 apply to Guardian |
| `/Users/jay/Projects/packages/Keen--2026-12-09-1728-keen-v3-own-audit-and-serve-every-packag/UPGRADE.md` | Namespace table, steps for packages and applications | `RefactorCircus\Keen\Audit\AuditHooks`, `Keen\Audit\Contracts\AuditTrail`, `Keen\Audit\NullAuditTrail`; history now served for Guardian |
| `Keen--.../src/Domains/Audit/AuditServiceProvider.php` | Keen binds `AuditTrail` (singleton) and `singletonIf(AuditHooks)` only in its own provider | Why Guardian needs S1 |
| `Keen--.../src/Keen.php` | `Keen::audits($package)` = `audit.enabled` flag and `AuditTrail::available()` | Same rule Guardian's SCIM context check follows |
| `/Users/jay/Projects/packages/Cortex--2026-12-09-1729-cortex-v3-pull-suite-packages-audit-thro/UPGRADE.md` | "Suite packages" table | Drop `registerCortex()`; keep `cortex` config |
| `src/GuardianServiceProvider.php` | `boot()` calls `registerCortex()` | Delete the call |
| `src/Support/Labels.php`, `src/Domains/TwoFactor/TwoFactorServiceProvider.php`, `src/Domains/Sso/SsoServiceProvider.php`, `src/Domains/Sso/Support/SsoAudit.php`, `src/Domains/Scim/ScimServiceProvider.php`, `src/Domains/Scim/Support/ScimAudit.php` | Every Keystone audit import | Switch to Keen; `ScimServiceProvider::registerAuditContext()` checks `AuditTrail` only while bound |
| `src/Domains/Password/routes.php` | Reads `guardian.routes.middleware` raw to exclude auth from the guest routes | Use `Package::routeMiddleware()` so it matches the group Keystone 3 builds |
| `tests/Feature/Scim/ScimAuditContextTest.php`, `tests/Feature/Http/RoleAssignmentLabelsTest.php`, `tests/Feature/Sso/SsoAuditTest.php`, `tests/Feature/Scim/ScimAuditTest.php`, `tests/Feature/MorphAliasesTest.php` | Audit tests | Imports move; Keen provider registered per test as today |
| `tests/Feature/ComposerTest.php`, `tests/Feature/PackageWiringTest.php`, `tests/Feature/DocsTest.php`, `tests/Feature/OpenApiTest.php`, `tests/Feature/ConfigTest.php` | Composer, docs, OpenAPI and config promises | Update constraints, alias, version tokens |
| `tests/StandaloneTestCase.php`, `tests/Modes/Standalone/StandaloneTest.php`, `.github/workflows/tests.yml` (`standalone` job) | "No Roster or Keen" mode | Becomes "no Roster"; still no Keen provider |
| `workbench/app/Providers/WorkbenchServiceProvider.php`, `client/package.json`, `bin/client-stamp.php` | OpenAPI and client version `2.1.0` | Move to `3.0.0`, `composer client:generate` |
| `config/guardian.php` (`audit`, `cortex` banners) | Describe Keen/Cortex reach | Name Keen's history route and tool and Cortex 3's automatic pull |
| `README.md`, `resources/boost/skills/guardian/SKILL.md`, `CLAUDE.md`, `CHANGELOG.md` | Say Keen is optional / a dev dependency | Keen required, history served by Keen |
