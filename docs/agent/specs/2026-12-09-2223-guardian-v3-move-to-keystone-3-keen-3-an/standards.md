# Standards for Guardian v3: move to Keystone 3, Keen 3 and Cortex 3

| Standard | File | Source | Why it applies |
| --- | --- | --- | --- |
| architecture/dependencies | vendor/refactor-circus/standards/standards/architecture/dependencies.md | refactor-circus/standards@dev-main | Keen moves to `require` (departs from the installed text, allowed by the Standards PR #4 rewrite; criterion 14); shared runtime still only from Keystone; Roster stays optional and guarded |
| architecture/service-providers | vendor/refactor-circus/standards/standards/architecture/service-providers.md | refactor-circus/standards@dev-main | `registerCortex()` leaves `boot()`; the `AuditHooks` binding goes in `register()` |
| architecture/container-bindings | vendor/refactor-circus/standards/standards/architecture/container-bindings.md | refactor-circus/standards@dev-main | `singletonIf(AuditHooks::class)` (code-registered state, shared with Keen) |
| architecture/configuration | vendor/refactor-circus/standards/standards/architecture/configuration.md | refactor-circus/standards@dev-main | `audit`/`cortex` banners describe what Keen 3 and Cortex 3 now do with them; `routes.middleware` read with Keystone's cast-plus-default |
| architecture/public-api | vendor/refactor-circus/standards/standards/architecture/public-api.md | refactor-circus/standards@dev-main | A breaking major: requirements and served surface change, documented in CHANGELOG/UPGRADE |
| http/routes | vendor/refactor-circus/standards/standards/http/routes.md | refactor-circus/standards@dev-main | Guest password routes in the shared group; Keen's history route joins the group with Guardian's name prefix |
| testing/arch-tests | vendor/refactor-circus/standards/standards/testing/arch-tests.md | refactor-circus/standards@dev-main | Arch rules: no `Keystone\Audit`, `Keystone\Cortex` or `RefactorCircus\Cortex` |
| testing/test-layers | vendor/refactor-circus/standards/standards/testing/test-layers.md | refactor-circus/standards@dev-main | Wiring tests only (provider, routes, tool catalog, docs); no new action behaviour |
