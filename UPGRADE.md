# Upgrade guide

## Upgrading to 4.0 from 3.x

Guardian 4 requires `refactor-circus/keystone` `^4.0` and `refactor-circus/keen` `^4.0`, and SSO and SCIM need `refactor-circus/roster` `^4.0`. Upgrade the suite packages you use together, once each has its Keystone 4 release: `composer require refactor-circus/guardian:^4.0 refactor-circus/keystone:^4.0 refactor-circus/keen:^4.0` (add `refactor-circus/roster:^4.0` with SSO or SCIM). Keystone 4 lets no package add tools to another package's MCP server; Guardian's tools are unchanged. Then follow the two sections below.

## Unreleased: Keen 4, and approvals that never run inside Guardian's transaction

- Require `refactor-circus/keen` `^4.0` with Guardian. Guardian keeps serving its history (`GET {prefix}/history`, `guardian.history.index`, and `list-guardian-history-tool`) under the same rule (`guardian.security.view` for the whole history, a record's `view` policy for its own, `viewAny` for a gone record's class): it now declares them itself. To serve neither, set `guardian.keen.history.routes` and `guardian.keen.history.mcp` (`GUARDIAN_KEEN_HISTORY_ROUTES`, `GUARDIAN_KEEN_HISTORY_MCP`) to false instead of adding `guardian` to Keen's removed `keen.history.except`, and re-run `php artisan route:cache`. Add the `keen` section to a published `config/guardian.php`.
- `Approvals::run()` uses the approval and commits that before your work runs, runs the work outside any transaction of Guardian's, then records `completed` or `work_failed`. A run whose work throws no longer leaves the approval approved for a retry: the holder approves again. If your work relied on Guardian's transaction to roll its database writes back, wrap them in your own `DB::transaction()` inside the work.
- With `guardian.oauth.enabled` on, run Laravel's scheduler: Guardian schedules `guardian:prune-oauth-resources` daily (set `guardian.oauth.prune.schedule` false to schedule it yourself).

## Unreleased: the OAuth layer

Nothing changes until you opt in. Copy the new migration (`create_guardian_oauth_tables`) into `database/migrations` with its original name, as for 3.1, and migrate. Then, to run Guardian's OAuth 2.1 authorization server on Passport:

1. Set `guardian.oauth.enabled` and list your scopes in `guardian.oauth.scopes` (packages add theirs with `Guardian::oauthScopes()`).
2. Give the Passport clients you already have a profile with explicit scopes (`POST guardian/oauth/clients/{client}/adopt` or `adopt-oauth-client-tool`), then set `guardian.oauth.clients.unprofiled_scopes` to `[]` so no client is granted every scope.
3. Register each API or MCP server that takes OAuth tokens (`guardian.resource_server.resources` or `Guardian::protectResource()`) and put `guardian.resource:{key}` in front of `auth:api` on its routes.
4. With laravel/mcp, call `Mcp::oauthRoutes(registration: false)` or not at all, so its open registration endpoint is gone; enable `guardian.oauth.registration` and/or `guardian.oauth.client_metadata_documents` instead, with the redirect hosts you trust.
5. Grant `guardian.oauth.manage` to the roles that manage clients (`php artisan guardian:sync-permissions` creates it).

## Upgrading to 3.1 from 3.0

Guardian 3.1 no longer loads its migrations from the package: an application publishes them and migrates, as it does any other package's. It requires `refactor-circus/keen` `^3.1`, which stops loading its own migrations too: hosts publish `keen-migrations`.

**A new application** publishes Keen's, then Guardian's, then migrates:

```bash
php artisan vendor:publish --tag="keen-migrations"
php artisan vendor:publish --tag="guardian-migrations"
php artisan migrate
```

With Roster installed, `guardian-migrations` also copies the SSO and SCIM migrations and the upgrade from Roster (the package's `database/migrations/roster`); `guardian-roster-migrations` publishes only those.

**An application that already ran Guardian's migrations from the package must not run `vendor:publish` for these tags.** Publishing re-dates every file, so `php artisan migrate` would take them for new migrations and try to create tables that already exist. Copy the files with their original names instead, so the `migrations` table already lists them and `migrate` has nothing to do:

```bash
cp vendor/refactor-circus/guardian/database/migrations/*.php database/migrations/
# Only if Roster was installed when you migrated:
cp vendor/refactor-circus/guardian/database/migrations/roster/*.php database/migrations/
```

Keen's migrations need the same care: an application that already ran them from the package copies them by name too (`cp vendor/refactor-circus/keen/database/migrations/*.php database/migrations/`) rather than publishing `keen-migrations`, as Keen's own upgrade notes for 3.1 say.

Run `php artisan migrate:status` afterwards: every Guardian and Keen migration should show as ran. Do the same with each Guardian release that adds a migration, or publish only the new ones.

## Upgrading to 3.0 from 2.x

Guardian 3.0 runs on Keystone 3.0, Keen 3.0 and Cortex 3.0. Keystone 3 keeps only generic helpers: the audit seams Guardian used (audit hooks, the audit trail) now live in Keen, Keen is installed with Guardian and serves Guardian's history route and MCP tool, and Cortex picks Guardian up by itself. Guardian's JSON API, MCP tools, abilities, config keys and role store are unchanged.

Guardian 3.0 needs `refactor-circus/keystone` `^3.0`, so an application upgrades in lockstep: every suite package it uses must have a release on Keystone 3 first.

### What moved

| Guardian 2.x | Guardian 3.0 |
| --- | --- |
| `refactor-circus/keen` a dev dependency and a suggestion: Guardian audited only when the app installed it | Required: `refactor-circus/keen` `^3.0` is installed with Guardian; `guardian.audit.enabled` (`GUARDIAN_AUDIT_ENABLED`) keeps Guardian out of it |
| `refactor-circus/roster` `^2.1` for SSO and SCIM | `refactor-circus/roster` `^3.0`, still optional: without it SSO and SCIM stay inactive |
| Keystone's `AuditHooks` | `RefactorCircus\Keen\Audit\AuditHooks` (same methods) |
| Keystone's `AuditTrail` contract | `RefactorCircus\Keen\Audit\Contracts\AuditTrail` |
| No history route or tool for Guardian | Keen serves `GET {prefix}/history` (`guardian.history.index`) in Guardian's route group and `list-guardian-history-tool` on `GuardianServer`, while Guardian audits |
| Guardian registered itself with Cortex | Cortex 3 pulls Guardian from Keystone's package registry |
| A non-list `routes.middleware` was read loosely | `routes.middleware` must be a list of strings; anything else gets Keystone 3's `api`, `auth:api` |

### Steps for applications

1. **Upgrade together**, once every suite package you use has a release on Keystone 3: `composer require refactor-circus/guardian:^3.0`. Composer installs `refactor-circus/keystone` and `refactor-circus/keen` `^3.0` with it; if your `composer.json` requires either directly, or `refactor-circus/roster` for SSO and SCIM, move them to `^3.0` in the same command (`composer require refactor-circus/guardian:^3.0 refactor-circus/keystone:^3.0 refactor-circus/keen:^3.0 refactor-circus/roster:^3.0`). With Cortex, require `refactor-circus/cortex:^3.0` too.
2. **Run Keen's migrations.** They load on their own: `php artisan migrate`. An app that already ran Keen 2.x keeps its tables; follow Keen's own upgrade guide.
3. **Keen is installed with Guardian, so Guardian audits by default.** An app that left Keen out to keep Guardian out of an audit log sets `guardian.audit.enabled` (`GUARDIAN_AUDIT_ENABLED`) to `false`: Keen then records nothing of Guardian's, `guardian.history.index` answers 404 and `list-guardian-history-tool` is not offered.
4. **Decide who reads Guardian's history.** Keen now serves it (`GET /guardian/history`, `list-guardian-history-tool`), holding role, permission, SSO, SCIM, two-factor, session and token changes with secrets redacted. Guardian's own rule decides who may read its history: guests never; the whole history needs the global `guardian.security.view`; one record's history (`subject_type`, `subject_id`) follows that record's `view` policy, and a record that is gone `viewAny` on its class. Grant `guardian.security.view` to the roles that should read Guardian's whole history (Keen's `keen.entries.view` and `viewAuditLog` do not open Guardian's route or tool, though `keen.entries.view` still reads every entry, Guardian's too, through Keen's own API), or switch it off: `guardian.audit.enabled` false stops recording too, while adding `guardian` to Keen's `keen.history.except` keeps recording and serves no history.
5. **Keep an authentication middleware in `routes.middleware`, as a list.** Keen's history route runs behind `guardian.routes.middleware`, as every API route does. It must be a list of strings, such as `['api', 'auth:api', 'throttle:guardian']`; a string (`'auth:sanctum'`) or a keyed array is not, and Keystone 3 then puts `api`, `auth:api` on the group instead. To keep another guard, list it: `['api', 'auth:sanctum', 'throttle:guardian']`. `password-policy` and `passwords/check` still serve guests whatever the value.
6. **Re-run `php artisan route:cache`** after upgrading if you cache routes: the history route is new.
7. **Cortex is automatic.** Cortex 3 picks up Guardian's server (`guardian`) and tools, with Keen's `list-guardian-history-tool` while Guardian audits. Keep `guardian.cortex.enabled` (`GUARDIAN_CORTEX_ENABLED`), `guardian.cortex.server` and `guardian.cortex.tools` as they are: Cortex reads them, and `guardian.cortex.enabled` false keeps Guardian out of Cortex.
8. **Tests.** Tests that read Guardian's history call Keen's route or tool (`RefactorCircus\Keen\Domains\Audit\Mcp\Tools\ListHistoryTool`) with `guardian.audit.enabled` on. Tests that count queries turn `guardian.audit.enabled` off, since Keen writes an entry for every change. Tests that pick Guardian's routes by the `guardian.` name prefix also get `guardian.history.index`, which is Keen's.

### Steps for packages

For packages and apps that extend Guardian's audit entries:

1. Switch the imports: Keystone's `AuditHooks` becomes `RefactorCircus\Keen\Audit\AuditHooks`, and Keystone's `AuditTrail` contract becomes `RefactorCircus\Keen\Audit\Contracts\AuditTrail`. There are no aliases for the old names. A package that registers audit hooks requires `refactor-circus/keen` `^3.0` itself.
2. Labels registered with `app(AuditHooks::class)->label()` still name role assignments' `user_label` and `scope_label`, whether or not Guardian audits.
3. Nothing else in Guardian's public API changes: actions, data, events, routes, MCP tools, abilities and config keys are the same.

### Stored data

No data upgrade. Keen stores Guardian's entries under the package key `guardian` and Guardian's morph names, so entries written under Keen 2.x read unchanged.
