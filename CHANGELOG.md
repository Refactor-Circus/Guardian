# Release Notes

## [Unreleased](https://github.com/Refactor-Circus/Guardian/compare/v4.0.0...HEAD)

To be released as v4.0.0, a major release: Guardian moves to Keystone 4 and Keen 4, adds the OAuth layer and action approvals. See [UPGRADE.md](UPGRADE.md).

### Added

- **OAuth resource server.** A registry of protected resources (Guardian's API and MCP server, configured ones, and `Guardian::protectResource()`), each with RFC 9728 metadata at `/.well-known/oauth-protected-resource/{path}`, and the `guardian.resource[:{key}[,{scope}...]]` middleware: it checks an access token's signature (local JWKS, `jwt`) or asks the authorization server (RFC 7662, `introspection`), its expiry, issuer, audience and scopes, and answers 401/403 with `WWW-Authenticate: Bearer resource_metadata=...`. Config: `guardian.resource_server`.
- **OAuth 2.1 authorization server on Passport**, off by default (`guardian.oauth.enabled`): S256 PKCE for every client, no implicit or password grant, RFC 8707 resource indicators (`aud`), RFC 9068 JWT access tokens, RFC 9207 `iss`, refresh-token rotation with reuse detection, RFC 8414 metadata from a scope catalog (`guardian.oauth.scopes`, `Guardian::oauthScopes()`), a JWKS, RFC 7009 revocation, RFC 7662 introspection, RFC 7591 dynamic registration under a policy (default scopes, listed redirect hosts, rate limit, optional initial access token) and Client ID Metadata Documents. Clients are granted only the scopes in their Guardian profile.
- Connected apps and OAuth clients: users list and revoke their grants (`guardian.oauth.grants.*`), staff with the new `guardian.oauth.manage` ability manage other users' grants and the clients (`guardian.users.oauth-grants.*`, `guardian.oauth.clients.*`), over HTTP, MCP (eight new tools) and Atrium. New security event types `oauth.*`.
- A migration creating `guardian_oauth_clients`, `guardian_oauth_grants` and `guardian_oauth_token_resources`: publish it with `guardian-migrations` and migrate.
- Requires `lcobucci/jwt` `^5.3` directly (already installed through Passport).
- Action approvals (transaction authorization): `Approvals::define()` and `Approvals::run()` gate an action on its holder's approval, bound to an HMAC of the action's RFC 8785 canonical content and used once. Passkey (transaction-bound challenge), authenticator app, email and SMS methods; approval policies by action, role and scope; staff bypass (`guardian.approvals.bypass`) and holder opt-outs, both recorded; send and failure caps; an append-only trail and security log entries; RFC 9457 problem responses. Routes `guardian.approvals.*`, `guardian.approval-policies.*`, `guardian.me.approvals.index`, `guardian.me.approval-opt-outs.*` and `guardian.me.destinations.*`; 14 MCP tools and the `RequiresApproval` concern for host tools; abilities `guardian.approvals.view`, `guardian.approvals.bypass` and `guardian.approval-policies.manage`; the `approvals` config section and six tables.
- Verified destinations: a user proves an email address or phone number for approval codes without enabling two-factor (`me/destinations`), with `DestinationVerifiedActionEvent` and `DestinationRemovedActionEvent` for mirrors.
- An "Action approvals" screen in Guardian's Atrium module (`guardian.approvals`, `/guardian/approvals`, Security nav sort 70): every holder's approvals, newest first, filtered by status, read-only. Its tests cover the WCAG 2.2 AA checks a component test can make.
- SMS delivery: the default `OneTimeCodeChannel` texts codes through `delivery.sms.driver` (`twilio`, over Twilio's REST API with Laravel's HTTP client, or a class implementing `SmsTransport`), rerouted to `delivery.sms.debug_to` outside production. `DescribedOneTimeCodeChannel` sends a code with what it approves.

### Changed

- Requires `laravel/passport` `^13.13`, the first release with `Passport::$clientResolver`, which the client metadata documents resolve through.
- In production, the default channel refuses to send codes through a `log` or `array` mailer (`delivery.email.refuse_mailers`).
- Run `php artisan migrate` and `php artisan guardian:sync-permissions` after upgrading. The three new abilities are granted to no role.
- `Approvals::run()` no longer runs the protected work inside the transaction that uses the approval: it uses the approval and commits that, runs the work outside any transaction of Guardian's, then records the outcome (`end_reason` `completed` or `work_failed`, trail entries `completed` / `work_failed` with the exception's class only, `RecordApprovalOutcomeAction` and its `ApprovalOutcomeRecording`/`RecordedActionEvent`). A failed run leaves the approval used and is never replayed. Staff bypasses and opt-out skips follow the same steps. `ApprovalGate::decide()` returns the approval and no longer takes the work; `ApprovalOutcome` is gone.
- **Requires `refactor-circus/keen` `^4.0`.** Guardian declares its own history: `Keen::historyRoutes('guardian')` in its route group and `Keen::historyTools('guardian')` on `GuardianServer`, behind the new `keen.history.routes` / `keen.history.mcp` config (`GUARDIAN_KEEN_HISTORY_ROUTES`, `GUARDIAN_KEEN_HISTORY_MCP`, on by default, strict booleans). Redaction is per model (`AuditHooks::redactFor()`) instead of the removed global `redact()`.
- `php artisan guardian:prune-oauth-resources` deletes the resource bindings of expired OAuth codes and tokens; Guardian schedules it daily while `oauth.enabled` is on (`oauth.prune.schedule`).
- **Requires `refactor-circus/keystone` `^4.0`**, and develops against `refactor-circus/roster` `^4.0` (still optional, for SSO and SCIM). Keystone 4 lets no package add tools to another package's MCP server; Guardian's server already declared its own.
- `dev-main` is now aliased to `4.0.x-dev`, so the suite's `^4.0` constraints resolve `main`.
- The Atrium module builds against the Atrium 4 SDK, whose fixture has all 17 Guardian screens and 11 nav items.
- Every test case base refuses stray HTTP requests (`Http::preventStrayRequests()`), in every suite.

## [v4.0.0](https://github.com/Refactor-Circus/Guardian/compare/v3.1.0...v4.0.0) - 2026-12-21

Released as v4.0.0, a major release: Guardian moves to Keystone 4 and Keen 4, adds the OAuth layer and action approvals. See [UPGRADE.md](UPGRADE.md).

### Added

- **OAuth resource server.** A registry of protected resources (Guardian's API and MCP server, configured ones, and `Guardian::protectResource()`), each with RFC 9728 metadata at `/.well-known/oauth-protected-resource/{path}`, and the `guardian.resource[:{key}[,{scope}...]]` middleware: it checks an access token's signature (local JWKS, `jwt`) or asks the authorization server (RFC 7662, `introspection`), its expiry, issuer, audience and scopes, and answers 401/403 with `WWW-Authenticate: Bearer resource_metadata=...`. Config: `guardian.resource_server`.
- **OAuth 2.1 authorization server on Passport**, off by default (`guardian.oauth.enabled`): S256 PKCE for every client, no implicit or password grant, RFC 8707 resource indicators (`aud`), RFC 9068 JWT access tokens, RFC 9207 `iss`, refresh-token rotation with reuse detection, RFC 8414 metadata from a scope catalog (`guardian.oauth.scopes`, `Guardian::oauthScopes()`), a JWKS, RFC 7009 revocation, RFC 7662 introspection, RFC 7591 dynamic registration under a policy (default scopes, listed redirect hosts, rate limit, optional initial access token) and Client ID Metadata Documents. Clients are granted only the scopes in their Guardian profile.
- Connected apps and OAuth clients: users list and revoke their grants (`guardian.oauth.grants.*`), staff with the new `guardian.oauth.manage` ability manage other users' grants and the clients (`guardian.users.oauth-grants.*`, `guardian.oauth.clients.*`), over HTTP, MCP (eight new tools) and Atrium. New security event types `oauth.*`.
- A migration creating `guardian_oauth_clients`, `guardian_oauth_grants` and `guardian_oauth_token_resources`: publish it with `guardian-migrations` and migrate.
- Requires `lcobucci/jwt` `^5.3` directly (already installed through Passport).
- Action approvals (transaction authorization): `Approvals::define()` and `Approvals::run()` gate an action on its holder's approval, bound to an HMAC of the action's RFC 8785 canonical content and used once. Passkey (transaction-bound challenge), authenticator app, email and SMS methods; approval policies by action, role and scope; staff bypass (`guardian.approvals.bypass`) and holder opt-outs, both recorded; send and failure caps; an append-only trail and security log entries; RFC 9457 problem responses. Routes `guardian.approvals.*`, `guardian.approval-policies.*`, `guardian.me.approvals.index`, `guardian.me.approval-opt-outs.*` and `guardian.me.destinations.*`; 14 MCP tools and the `RequiresApproval` concern for host tools; abilities `guardian.approvals.view`, `guardian.approvals.bypass` and `guardian.approval-policies.manage`; the `approvals` config section and six tables.
- Verified destinations: a user proves an email address or phone number for approval codes without enabling two-factor (`me/destinations`), with `DestinationVerifiedActionEvent` and `DestinationRemovedActionEvent` for mirrors.
- An "Action approvals" screen in Guardian's Atrium module (`guardian.approvals`, `/guardian/approvals`, Security nav sort 70): every holder's approvals, newest first, filtered by status, read-only. Its tests cover the WCAG 2.2 AA checks a component test can make.
- SMS delivery: the default `OneTimeCodeChannel` texts codes through `delivery.sms.driver` (`twilio`, over Twilio's REST API with Laravel's HTTP client, or a class implementing `SmsTransport`), rerouted to `delivery.sms.debug_to` outside production. `DescribedOneTimeCodeChannel` sends a code with what it approves.

### Changed

- Requires `laravel/passport` `^13.13`, the first release with `Passport::$clientResolver`, which the client metadata documents resolve through.
- In production, the default channel refuses to send codes through a `log` or `array` mailer (`delivery.email.refuse_mailers`).
- Run `php artisan migrate` and `php artisan guardian:sync-permissions` after upgrading. The three new abilities are granted to no role.
- `Approvals::run()` no longer runs the protected work inside the transaction that uses the approval: it uses the approval and commits that, runs the work outside any transaction of Guardian's, then records the outcome (`end_reason` `completed` or `work_failed`, trail entries `completed` / `work_failed` with the exception's class only, `RecordApprovalOutcomeAction` and its `ApprovalOutcomeRecording`/`RecordedActionEvent`). A failed run leaves the approval used and is never replayed. Staff bypasses and opt-out skips follow the same steps. `ApprovalGate::decide()` returns the approval and no longer takes the work; `ApprovalOutcome` is gone.
- **Requires `refactor-circus/keen` `^4.0`.** Guardian declares its own history: `Keen::historyRoutes('guardian')` in its route group and `Keen::historyTools('guardian')` on `GuardianServer`, behind the new `keen.history.routes` / `keen.history.mcp` config (`GUARDIAN_KEEN_HISTORY_ROUTES`, `GUARDIAN_KEEN_HISTORY_MCP`, on by default, strict booleans). Redaction is per model (`AuditHooks::redactFor()`) instead of the removed global `redact()`.
- `php artisan guardian:prune-oauth-resources` deletes the resource bindings of expired OAuth codes and tokens; Guardian schedules it daily while `oauth.enabled` is on (`oauth.prune.schedule`).
- **Requires `refactor-circus/keystone` `^4.0`**, and develops against `refactor-circus/roster` `^4.0` (still optional, for SSO and SCIM). Keystone 4 lets no package add tools to another package's MCP server; Guardian's server already declared its own.
- `dev-main` is now aliased to `4.0.x-dev`, so the suite's `^4.0` constraints resolve `main`.
- The Atrium module builds against the Atrium 4 SDK, whose fixture has all 17 Guardian screens and 11 nav items.
- Every test case base refuses stray HTTP requests (`Http::preventStrayRequests()`), in every suite.

## [v3.1.0](https://github.com/Refactor-Circus/Guardian/compare/v3.0.2...v3.1.0) - 2026-12-18

### Changed

- **Guardian no longer loads its migrations; applications publish them.** The service provider registers no migration path, the Roster-backed ones (`database/migrations/roster`) included. `php artisan vendor:publish --tag="guardian-migrations"` copies them flat into `database/migrations` (with Roster installed, the SSO, SCIM and upgrade migrations too, and never as a `roster/` subfolder), then `php artisan migrate`. The new `guardian-roster-migrations` tag publishes only the Roster-backed ones, while Roster is installed.
- Require `refactor-circus/keen` `^3.1`, up from `^3.0`. Keen 3.1 no longer loads its migrations either: publish them with `php artisan vendor:publish --tag="keen-migrations"` before Guardian's, then `php artisan migrate`.
- `main` is aliased as `3.1.x-dev`.

### Upgrading to v3.1.0

- An application that already ran Guardian's migrations from the package must **not** run `vendor:publish` for `guardian-migrations` or `guardian-roster-migrations`: publishing re-dates every file and `php artisan migrate` would try to create tables that already exist. Copy them with their original names instead, so the `migrations` table already lists them: `cp vendor/refactor-circus/guardian/database/migrations/*.php database/migrations/`, plus `cp vendor/refactor-circus/guardian/database/migrations/roster/*.php database/migrations/` if Roster was installed when you migrated. Keen 3.1's migrations likewise: an application that already ran them copies `vendor/refactor-circus/keen/database/migrations/*.php` the same way instead of publishing `keen-migrations`. New applications publish `keen-migrations`, then `guardian-migrations`, and migrate. See UPGRADE.md.

## [v3.0.2](https://github.com/Refactor-Circus/Guardian/compare/v3.0.1...v3.0.2) - 2026-12-10

### Changed

- Require `laravel/mcp` `^1.3`, up from its earlier minimum: past both fixed advisories (the OAuth redirect, fixed in 1.0.1, and the client redirect SSRF, fixed in 1.2.1).

### Fixed

- Composer no longer ignores `PKSA-4hy6-m98j-dz9f`, `PKSA-8qx3-n5y5-vvnd`, `PKSA-88pq-9bwm-q4nh`: Packagist has corrected those advisories' version ranges, so the ignore entries are no longer needed.

## [v3.0.1](https://github.com/Refactor-Circus/Guardian/compare/v3.0.0...v3.0.1) - 2026-12-10

### Changed

- Require Laravel `^13.46` (`laravel/framework`), up from `^13.35`.

### Fixed

- Composer could not install any Laravel 13 release: Packagist lists two advisories, `PKSA-4hy6-m98j-dz9f` and `PKSA-8qx3-n5y5-vvnd`, with version ranges that match every later release. `composer.json` now ignores those two IDs; the issues they describe were fixed in Laravel 13.27.0 and 12.1.1.

### Removed

- `socialiteproviders/saml2` is no longer a dev dependency. Every release of it needs `robrichards/xmlseclibs` 3.x, which has seven security advisories (signature forgery, XXE, verification bypass) and which Composer refuses to install. It is still suggested, and Guardian still enables SAML connections when an app installs it. It comes back once the patched chain works with `laravel/socialite` ^5.31 (ticket).

## [v3.0.0](https://github.com/Refactor-Circus/Guardian/compare/v2.1.0...v3.0.0) - 2026-12-09

Released as v3.0.0. Guardian 3.0 runs on Keystone 3.0, Keen 3.0 and Cortex 3.0. Keystone 3 keeps only generic helpers: the audit seams Guardian used move to Keen, Keen becomes a requirement and serves Guardian's history, and Cortex picks Guardian up by itself. Guardian's behaviour, JSON API, MCP tools and role store are unchanged. [UPGRADE.md](UPGRADE.md) has the steps.

### Breaking

- **Guardian requires `refactor-circus/keystone` `^3.0` and `refactor-circus/keen` `^3.0`.** Guardian now requires `refactor-circus/keen` (it was a dev dependency and a suggestion), so Composer installs Keen with Guardian; run its migrations (`php artisan migrate`). Upgrade every suite package of the application to its Keystone 3 release in the same deploy. `guardian.audit.enabled` (`GUARDIAN_AUDIT_ENABLED`, on by default) is the switch: off, Keen records nothing of Guardian's.
- **Develops against `refactor-circus/roster` `^3.0`**, and suggests it at `^3.0` for SSO and SCIM. Without Roster, SSO and SCIM stay inactive and everything else works, as before.
- **Keen serves Guardian's history.** Keen registers `GET {prefix}/history` (`guardian.history.index`) in Guardian's route group, behind `guardian.routes.middleware`, and adds `list-guardian-history-tool` to `GuardianServer`, while `guardian.audit.enabled` is on; off, the route answers 404 and the tool is not offered. Guardian declares neither itself, and `openapi.json` does not document the route (Keen does). Guardian registers its own rule with `Keen::authorizeHistory('guardian', ...)`: the whole history needs the global `guardian.security.view`, one record's history follows that record's `view` policy, a record that is gone follows `viewAny` on its class, and guests are refused. Keen's `keen.entries.view` and `viewAuditLog` do not open it. Add `guardian` to `keen.history.except` to keep recording but serve no history.
- **`guardian.routes.middleware` must be a list of strings.** The API group runs what Guardian's Keystone `Package::routeMiddleware()` answers: a string (`'auth:sanctum'`) or a keyed array is not a list, and Keystone 3 then puts `api`, `auth:api` on the group instead. `password-policy` and `passwords/check` read the group's middleware from the same place, so they stay open to guests whatever the value.
- **The audit imports moved to Keen.** Code that adds audit context or labels for Guardian's entries imports `RefactorCircus\Keen\Audit\AuditHooks` (was Keystone's) and asks `RefactorCircus\Keen\Audit\Contracts\AuditTrail`. Method names are unchanged.

### Changed

- **Cortex pulls Guardian.** Guardian no longer calls Keystone's `registerCortex()` (Keystone 3 removes it); Cortex 3 finds Guardian's server (`guardian`) and tools in Keystone's package registry, with Keen's `list-guardian-history-tool` while Guardian audits. `guardian.cortex.enabled`, `guardian.cortex.server` and `guardian.cortex.tools` are read by Cortex as before.
- `openapi.json` and `@refactor-circus/guardian-client` are version `3.0.0`; their operations are unchanged.
- `extra.branch-alias.dev-main` is `3.0.x-dev`.
- The `audit` and `cortex` config banners describe Keen 3's history and Cortex 3; their keys and defaults are unchanged.
- The test suite loads Keen's provider and migrations in every test, and the `Standalone (no Roster)` CI job removes only Roster.

## [v2.1.0](https://github.com/Refactor-Circus/Guardian/compare/v2.0.0...v2.1.0) - 2026-12-09

Guardian v2.1.0 works with Atrium 2.1. Atrium 2.1 rebuilds its front end on Nuxt 4, which moves the shared module API to `2.0`, and signs its API calls in through Laravel Passport. Guardian's Atrium module is rebuilt against the 2.1 SDK, and Guardian's JSON API and MCP endpoint now default to Passport's `auth:api`, so the Atrium page's Passport cookie signs Guardian's calls in too.

### Breaking

- **The API and web MCP are on by default.** `guardian.routes.enabled` and `guardian.mcp.web.enabled` now default to `true` (`GUARDIAN_ROUTES_ENABLED`, `GUARDIAN_MCP_WEB_ENABLED`), both behind `auth:api`. Local MCP (`guardian.mcp.local.enabled`, `GUARDIAN_MCP_LOCAL_ENABLED`) defaults to on only while `APP_ENV` is `local`. The guest routes (`password-policy`, `passwords/check`), the SSO sign-in routes and the SCIM server are unchanged.
- **`guardian.authorization.bind` is now `guardian.role_store.bind`** (`GUARDIAN_ROLE_STORE_BIND`). A published config that still sets `authorization.bind` to false keeps Guardian unbound as the role store. `guardian.authorization` now holds only `enabled` (`GUARDIAN_AUTHORIZATION_ENABLED`), with the meaning every suite package shares: on, abilities are checked; off, any signed-in caller passes Guardian's ability checks. A plain bool `authorization` is read too.
- **The shared config sections move together**, in the suite's order after Guardian's own: `routes`, `mcp`, `authorization`, `role_store`, `policies`, `audit`, `cortex`, then `migrations`. Every switch among them reads an env variable (`GUARDIAN_AUDIT_ENABLED`, `GUARDIAN_CORTEX_ENABLED` too). Switches are read as booleans through Keystone (`Package::authorizes()`, `Package::flag()`), so `"false"` from an env file reads as false.
- **The Atrium module needs Atrium 2.1.** `dist/atrium/` is built against the Atrium 2.1 SDK and records `shared_api` `2.0` in `build.json`. Atrium 2.0 refuses it (the rest of Guardian is unaffected); Atrium 2.1 refuses the v2.0.0 build.
- **The API and MCP routes need Passport's `auth:api`.** `guardian.routes.middleware` changes from `['api', 'throttle:guardian']` to `['api', 'auth:api', 'throttle:guardian']`, and `guardian.mcp.web.middleware` from `['api']` to `['api', 'auth:api']`. The `password-policy` and `passwords/check` routes still serve guests: they skip the group's authentication middleware, whichever guard it names. The SSO sign-in routes (`guardian.sso.middleware`, `['web']`) and the SCIM server (`guardian.scim.middleware`, with its own SCIM token auth) are unchanged.
- **The session routes have their own middleware, `guardian.routes.session_middleware`** (default `['web', 'auth', 'throttle:guardian']`). The browser-only routes that read or write the session run behind it: the signed-in user's own two-factor (`guardian.two-factor.*`: status, enrolment, passkeys, recovery codes, removing a method, and the challenge with `challenge/send` and `challenge/passkey-options`), `guardian.sessions.index` (which flags "this session") and `guardian.sessions.others.destroy`. Same prefix, names and URLs as before. They sign in with the session guard, not `auth:api`: inside `web`, `EncryptCookies` decrypts Passport's `laravel_token` cookie before Passport's guard, which decrypts it again (`Passport::$decryptsCookies`) and refuses it. Token and MCP callers cannot use them (`web` checks CSRF: 419). Every other route stays behind `guardian.routes.middleware`.
- **Requires `laravel/passport` `^13.12`** (it was a dev dependency and a suggestion, for the `passport` token driver).
- Requires `refactor-circus/keystone` `^2.1`; develops against `refactor-circus/roster` `^2.1` and `refactor-circus/keen` `^2.1`. `dev-main` is aliased to `2.1.x-dev`.

### Changed

- The Atrium module's SDK pin moves to Atrium 2.1 (`github:refactor-circus/atrium#71c347dd9be4c39da38fa43f0fdec7f84e96ea76&path:ui/sdk`); the module's code is unchanged.
- `openapi.json` and `@refactor-circus/guardian-client` list a `401` (`AuthenticationException`) response on every operation.
- The `routes` and `mcp` config banners explain the Passport install and how to keep another guard.

### Upgrading to v2.1.0

1. **Atrium.** Upgrade Atrium to 2.1 (`composer require refactor-circus/atrium:^2.1`) together with Guardian: Guardian's module and Atrium 2.0 no longer load each other's.
2. **Dependencies.** `composer require refactor-circus/guardian:^2.1 refactor-circus/keystone:^2.1` (and `refactor-circus/roster:^2.1` for SSO and SCIM). This brings `laravel/passport`.
3. **Install Passport** as its docs say: run `php artisan passport:install` (the keys and the OAuth tables), give the `api` guard the `passport` driver in `config/auth.php` (`'api' => ['driver' => 'passport', 'provider' => 'users']`), and add `HasApiTokens` (and the `OAuthenticatable` contract) to your user model. Atrium 2.1's page runs Passport's `CreateFreshApiToken`, so its calls to Guardian sign in with the `laravel_token` cookie; scripts send a Passport access token in the `Authorization` header.
4. **Published config.** A published `config/guardian.php` keeps its v2.0 middleware. Set `routes.middleware` to `['api', 'auth:api', 'throttle:guardian']` and `mcp.web.middleware` to `['api', 'auth:api']`, or keep another token guard on purpose (for example `['api', 'auth:sanctum', 'throttle:guardian']`), and add `routes.session_middleware` (`['web', 'auth', 'throttle:guardian']`; it defaults to that when absent). An app that had set `routes.middleware` to `['web', 'auth', ...]` so the two-factor challenge had a session should return it to the default: the session routes now carry the session themselves, through `session_middleware`.
5. **Tests.** Tests that call Guardian's API sign in to the `api` guard: `Passport::actingAs($user)` or `$this->actingAs($user, 'api')`. Tests that assumed the API or web MCP off set `guardian.routes.enabled` / `guardian.mcp.web.enabled` to false.
6. **Shared config sections.** Republish the config (`php artisan vendor:publish --tag=guardian-config --force`) or edit it: set `routes.enabled` and `mcp.web.enabled` (they default on when absent; set them false to keep the API or web MCP off), move `authorization.bind` to `role_store.bind`, and leave `authorization` as `['enabled' => true]`.

## [v2.0.0](https://github.com/Refactor-Circus/Guardian/compare/v0.1.0...v2.0.0) - 2026-11-28

Guardian v2.0.0 is the suite's security package: a JSON API and MCP tools, with no PHP UI; it ships its Atrium front-end module.

### Breaking

- The Atrium UI is gone: the Atrium plugin, its pages and views, and the `ui` and `atrium` config sections are removed, and Guardian no longer registers with Atrium. Atrium v2, or any front end, uses the JSON API (`openapi.json`, `@refactor-circus/guardian-client`) and MCP.
- Requires `refactor-circus/keystone` `^2.0`; works with `refactor-circus/roster` `^2.0` (for SSO and SCIM) and `refactor-circus/keen` `^2.0`. Guardian requires no other suite package.
- Guardian is the suite's role store: with `authorization.bind` on (the default) it binds Keystone's `Permissions` and `Roles` and registers a `Gate::before`, so every package's permission checks are answered from Guardian's role tables. Roster v2 no longer stores roles; Roster's `roster.roles.*` permissions become `guardian.roles.*`.
- SSO and SCIM check their abilities through Keystone's contract and assign the default member role through Keystone's `Roles`.
- New tables: roles and permissions, security events, two-factor (methods, recovery codes, passkeys, one-time codes, policies), devices, sessions, password histories and IP rules, all named through `tables`. Set `users.key_type` (`int`, `ulid` or `uuid`) before migrating when your users' keys are not integers.

### Added

- Roles and permissions, moved from Roster: `GuardianPermissions` and `GuardianRoles` (scope chains, owned roles, super roles, configured `super_admins`, a request memo and an optional cache), the escalation guard, the `guardian.roles.*`, `guardian.permissions.*`, `guardian.role-assignments.*` and `guardian.users.abilities.index` routes and their MCP tools, `php artisan guardian:sync-permissions` and `php artisan guardian:grant-super-admin {email}`.
- `php artisan guardian:adopt-roster-roles` and the `adopt_roster_role_tables` migration: copy Roster v0.1's role tables into Guardian's once, keeping every ULID and every user's answers.
- Abilities `guardian.roles.view`, `guardian.roles.manage`, `guardian.roles.assign`, `guardian.two-factor.manage`, `guardian.sessions.manage`, `guardian.tokens.manage`, `guardian.security.view` and `guardian.security.manage`.
- A security log (`guardian.security-events.*`, `guardian.me.security-events.index`) of sign-ins, failures, lockouts, sign-outs, password, two-factor, session, token and IP events, with identifiers stored only as HMACs and no secrets; pruned after `security_log.retention_days`.
- Two-factor authentication: TOTP, email and SMS codes through the `OneTimeCodeChannel` contract (mail by default), passkeys with `web-auth/webauthn-lib`, recovery codes, the sign-in challenge, the `guardian.two-factor` middleware, two-factor policies by role and scope with grace days, and the `TwoFactorRequirement` contract.
- Sessions and devices: the `guardian.session` middleware, session and device lists, signing out one or every other session (optionally with API tokens), admin revocation, and a new-device notification.
- A password policy: `PasswordPolicy::rules()`, breach screening through HIBP's range API, password history, the `guardian.password-fresh` middleware, and the `password-policy` and `passwords/check` routes.
- API tokens through the `TokenDriver` contract, with Sanctum and Passport drivers (`tokens.driver`): list, issue (HTTP only) and revoke, with ability and lifetime limits.
- Login protection: the `guardian.login-throttle` middleware (lockouts by identifier and address), clearing lockouts, suspicious sign-in alerts, and IP allow and deny rules enforced by the `guardian.ip` middleware.
- `openapi.json`, the OpenAPI 3.1 document of the API, and `@refactor-circus/guardian-client` 2.0.0 (`createGuardianClient`), regenerated by `composer client:generate`.
- Ships its Atrium module: Guardian's Atrium front end (pages and screen tabs) as a prebuilt JavaScript module in `dist/atrium/`, declared in composer.json's `extra.atrium` and injected by Atrium v2 into its page. Guardian declares its Atrium integration (nav, screens, hook tabs and section) in a manifest, `dist/atrium/integration.json`. No Composer dependency on Atrium.
- The Atrium module's pages and components compose Nuxt UI (`UTable`, `USelect`, `UCheckbox`, `USwitch`, `ULink`, `AtriumState`) with no raw interactive HTML, enforced by `atrium/test/nuxt-ui-guard.test.ts`.
- Role assignments name their user and scope for people to read: `user_label` and `scope_label` beside `user_id` and `scope_id` (HTTP, MCP and the client), resolved for any host model through `Guardian::label()`, the `labels` config, Keystone audit labels or a `name`-like attribute, and loaded in one query per model type a page names. The Atrium Access lists show them in place of ids.
- Config sections `authorization`, `users`, `labels`, `roles`, `super_admins`, `permission_cache`, `adopt`, `security_log`, `two_factor`, `sessions`, `devices`, `passwords`, `tokens`, `login` and `ip_rules`.

### Upgrading to v2.0.0

1. **Atrium.** Remove any Atrium v1 wiring of Guardian's pages and the published `guardian.php` `ui` / `atrium` keys; use Atrium v2, which reads Guardian's API.
2. **Dependencies.** Require `refactor-circus/keystone` `^2.0`, `refactor-circus/guardian` `^2.0` and, for SSO and SCIM, Roster v2 (`refactor-circus/roster` `^2.0`), together: `composer require refactor-circus/guardian:^2.0 refactor-circus/roster:^2.0 refactor-circus/keystone:^2.0`.
3. **Config.** Re-publish or merge `config/guardian.php` for the new sections. If you map Roster's organization or team models to morph aliases, set `adopt.scope_types` to those aliases before migrating.
4. **Migrate.** Run `php artisan migrate`. It creates Guardian's new tables and adopts Roster's roles: while Guardian holds only its seeded built-in roles, `roster_permissions`, `roster_roles`, `roster_permission_role` and `roster_role_assignments` are copied into Guardian's tables, with organization and team scopes, owned roles and `roster.roles.*` / `roster.sso.*` / `roster.scim.manage` permissions mapped to Guardian's.
5. **Check the adoption report.** The migration writes it to your log; `php artisan guardian:adopt-roster-roles` prints it again (it reports "already adopted" after the first run, and "nothing to adopt" without Roster's tables). Check that your users hold the roles you expect.
6. **Drop Roster's role tables by hand** once you are satisfied: Guardian never alters or drops the four `roster_*` role tables.
7. **Wire the middleware** you want (`guardian.login-throttle`, `guardian.two-factor`, `guardian.session`, `guardian.password-fresh`, `guardian.ip`) and, for API tokens, set `tokens.driver`. See the README's Host wiring.

## [v0.1.0](https://github.com/Refactor-Circus/Guardian/commits/v0.1.0) - 2026-10-30

### Added

- SSO (OIDC, SAML, Microsoft Entra ID) and SCIM 2.0 provisioning, moved from refactor-circus/roster with their behaviour unchanged: HTTP API, ten MCP tools, `guardian.*` permissions and Keen auditing as package `guardian`.
- `php artisan guardian:upgrade-from-roster` and the `2026_11_01_000000` upgrade migration: rename Roster's SSO and SCIM tables and permissions to Guardian's, keeping rows and grants, once Roster has handed SSO and SCIM over. Leftover `roster.sso.*` / `roster.scim.*` config is listed.
- Stranded-data warning on `php artisan about` and a reported exception per boot.
- Create-migration rollback refuses to drop tables with rows unless `GUARDIAN_FORCE_ROLLBACK=true`; each migration checks only the tables it drops.

### Changed

- Changed from Roster: OIDC sign-in links an existing account by email, or creates one just in time, only when the id_token's `email_verified` claim is `true`. Otherwise the sign-in is refused (reason `unverified_email`). Identities already linked, SAML and Microsoft Entra ID are unchanged.
