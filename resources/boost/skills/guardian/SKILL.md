---
name: guardian
description: >
  The Refactor Circus suite's security package, refactor-circus/guardian: roles and permissions (Keystone's role
  store), two-factor, sessions and devices, passwords, API tokens, login protection and IP rules, the security log,
  SSO and SCIM; its middleware, contracts, config, JSON API, TypeScript client, MCP tools, and the upgrade from Roster.
license: MIT
metadata:
  author: Jay Fletcher
---

# Guardian

Use this skill when a Laravel application uses `refactor-circus/guardian` v3, the security package of the Refactor Circus suite. It serves a JSON API and MCP tools and has no PHP UI: Atrium v2, or any front end, builds on the API (`openapi.json`, `@refactor-circus/guardian-client`). Guardian ships its own Atrium module (JavaScript only, `dist/atrium/`, declared in composer.json's `extra.atrium`), which Atrium injects into its page.

## Install

- `composer require refactor-circus/guardian`, then `php artisan passport:install`, `php artisan vendor:publish --tag="keen-migrations"`, `php artisan vendor:publish --tag="guardian-migrations"` (Guardian loads no migrations itself; with Roster installed this includes the SSO/SCIM ones, also under `guardian-roster-migrations`) and `php artisan migrate` (creates the tables, the built-in roles `super-admin`, `admin` and `member`, and a permission per ability), then `php artisan guardian:grant-super-admin you@example.com`.
- Guardian requires refactor-circus/keystone, refactor-circus/keen and laravel/passport (the suite at `^3.0`, Keen at `^4.0`). Keen records Guardian's changes as package `guardian`, redacting each model's secrets with `redactFor()` (Keen loads none of its migrations: publish `keen-migrations` before `guardian-migrations`, then migrate; `guardian.audit.enabled` false keeps Guardian out). Its API and MCP endpoint default to Passport's `auth:api`: give the `api` guard the `passport` driver in `config/auth.php` and add `HasApiTokens` to the user model; Atrium 2.1's page signs in with Passport's `laravel_token` cookie. Only SSO and SCIM need refactor-circus/roster: without it `php artisan about` shows them as "Inactive: install refactor-circus/roster" and they are skipped; everything else works.
- Optional: `web-auth/webauthn-lib` (passkeys; without it passkey endpoints answer 501), `laravel/sanctum` (the `sanctum` token driver), `laravel/mcp`, and for SSO `laravel/socialite` plus `firebase/php-jwt` (OIDC), `socialiteproviders/saml2` (SAML) or `socialiteproviders/microsoft-azure` (Entra ID).
- Set `guardian.users.key_type` (`int`, `ulid`, `uuid`) before migrating when user keys are not integers.

## Host wiring

- The API is on as shipped (`guardian.routes.enabled`), web MCP too (`guardian.mcp.web.enabled`); local MCP (`mcp:start guardian`) only while `APP_ENV=local`. `guardian.routes.middleware` is `['api', 'auth:api', 'throttle:guardian']` and `guardian.mcp.web.middleware` `['api', 'auth:api']`. Keep another guard by overriding them (e.g. `auth:sanctum`). The browser-only routes that need the session (own `guardian.two-factor.*` with the challenge, `guardian.sessions.index`, `guardian.sessions.others.destroy`) run behind `guardian.routes.session_middleware`, `['web', 'auth', 'throttle:guardian']`: the session guard, because inside `web` Passport's `laravel_token` cookie is decrypted twice (`Passport::$decryptsCookies`) and refused; token and MCP callers get a 419 (CSRF) there. Keep `routes.middleware` on a token guard. `password-policy` and `passwords/check` skip the authentication middleware. Tests sign in to the `api` guard (`Passport::actingAs()` or `actingAs($user, 'api')`), and to the session (`actingAs($user)`) for the session routes.
- `guardian.login-throttle` on the login route (429 lockouts by identifier and address).
- `guardian.two-factor` on authenticated routes (403 `two_factor_enrollment_required` / `two_factor_challenge_required`).
- `guardian.session` on authenticated routes with a session (tracks sessions; 401 `session_revoked`).
- `guardian.password-fresh` on authenticated routes when `passwords.max_age_days` is set (403 `password_expired`).
- `guardian.ip` where IP rules should apply (403 `ip_denied`).
- `guardian.role` (`guardian.role:{role},{role}`) on staff routes, after authentication: the role must be held globally, or the user a super-admin (403 `global_role_required`). A role held in an organization or team does not pass.
- `guardian.resource` (`guardian.resource:{key},{scope}`) on routes that take OAuth access tokens (401 with `WWW-Authenticate: Bearer resource_metadata="…"`, 403 `insufficient_scope`). Register resources in `guardian.resource_server.resources` or with `Guardian::protectResource(ProtectedResource::make($key, $uri))`.
- Contracts a host may bind: `Domains\TwoFactor\Contracts\TwoFactorRequirement` (who must use two-factor), `Domains\TwoFactor\Contracts\OneTimeCodeChannel` (mail by default; bind one for SMS), `Domains\Token\Contracts\TokenDriver` (or set `guardian.tokens.driver` to `sanctum`, `passport` or a class).

## Permissions

- `guardian.authorization.enabled` (on) makes every API route and MCP tool check abilities; off, any signed-in caller passes (guests still get 401). A legacy plain bool `authorization` is read too.
- Guardian is Keystone's role store: with `guardian.role_store.bind` on (default; legacy `guardian.authorization.bind` false still unbinds) it answers `app(Permissions::class)->allows($user, $ability, $scope)` and `Roles` for every package, from its role tables, over scope chains, plus a `Gate::before` for super-admins. Set it false to keep Keystone's defaults.
- Abilities: `guardian.roles.view`, `guardian.roles.manage`, `guardian.roles.assign`, `guardian.sso.view`, `guardian.sso.manage`, `guardian.scim.manage`, `guardian.two-factor.manage`, `guardian.sessions.manage`, `guardian.tokens.manage`, `guardian.security.view`, `guardian.security.manage`, `guardian.oauth.manage`. `admin` gets the roles view/assign, SSO and SCIM ones.
- Existing built-in roles do not gain new abilities automatically: run `php artisan guardian:sync-permissions`, then grant them by hand.
- `guardian.super_admins` lists verified emails that may do anything. Escalation is guarded: assigning a role needs all its permissions in that scope.

## Domains

- Roles and permissions: `guardian.roles.*`, `guardian.permissions.*`, `guardian.role-assignments.*`, `guardian.users.abilities.index`.
- Security log: `guardian.security-events.*` (`guardian.security.view`), `guardian.me.security-events.index`; identifiers stored only as HMACs; prune with `model:prune`.
- Audit history: Guardian declares it (Keen 4 injects none) and Keen serves it: `GET {prefix}/history` (`guardian.history.index`, `Keen::historyRoutes('guardian')` in Guardian's group, behind `guardian.routes.middleware`) and `list-guardian-history-tool` (`Keen::historyTools('guardian')` in `GuardianServer::createContext()`), filtered by `subject_type`/`subject_id`; `guardian.keen.history.routes` / `.mcp` (strict booleans, on by default) turn each off. Guardian's rule (`Keen::authorizeHistory('guardian', ...)`): guests never; the whole history needs global `guardian.security.view`; a record's history its `view` policy; a gone record's class `viewAny`. Keen's `keen.entries.view` and `viewAuditLog` do not open it. `guardian.audit.enabled` false: nothing recorded, the route answers 404 and the tool is hidden; the two `guardian.keen.history.*` flags false serve no history but keep recording.
- Two-factor: `guardian.two-factor.*` (TOTP, email/SMS codes, passkeys, recovery codes, the challenge), `guardian.two-factor-policies.*`, admin reset `DELETE users/{user}/two-factor`.
- Sessions and devices: `guardian.sessions.*`, `guardian.devices.*`, `guardian.users.sessions.*`.
- Passwords: `PasswordPolicy::rules($user)` in the host's own requests; `guardian.password-policy.show`, `guardian.passwords.check`.
- API tokens: `guardian.tokens.*`, `guardian.users.tokens.*`; the plain token is shown once.
- Login protection: `guardian.lockouts.destroy`, `guardian.ip-rules.*` (`guardian.security.manage`).
- OAuth: `guardian.oauth.enabled` (off) makes Passport an OAuth 2.1 server (S256 PKCE for all, RFC 8707 `resource`, RFC 9068 JWTs, RFC 9207 `iss`, refresh reuse detection; RFC 8414 metadata, JWKS, RFC 7009 revoke, RFC 7662 introspect, optional RFC 7591 register and Client ID Metadata Documents, as `guardian.protocol.*`). Clients get only their profile's scopes; set `oauth.clients.unprofiled_scopes` to `[]` for Passport clients made before Guardian. `guardian.oauth.grants.*` (own connected apps), `guardian.users.oauth-grants.*` and `guardian.oauth.clients.*` (`guardian.oauth.manage`). Scopes: `oauth.scopes` and `Guardian::oauthScopes()`. With laravel/mcp, call `Mcp::oauthRoutes(registration: false)` or not at all.
- SSO and SCIM: `guardian.organizations.sso-connections.*`, `guardian.sso-connections.*`, `guardian.users.sso-identities.index`, `guardian.sso-identities.destroy`, `guardian.organizations.scim-tokens.*`, `guardian.scim-tokens.destroy`; sign-in routes under `guardian.sso.prefix` (`roster/sso`, kept from Roster); SCIM 2.0 server at `/scim/v2/{organization}` (`guardian.scim.*`).

## OpenAPI and client

- `openapi.json` (OpenAPI 3.1, version 3.0.0, `operationId` = route name) documents every `guardian.*` API route of Guardian's (not Keen's `guardian.history.index`).
- `@refactor-circus/guardian-client`: `createGuardianClient({ baseUrl: 'https://app.test/guardian' })`, a typed openapi-fetch client. Contributors regenerate both with `composer client:generate`.

### MCP

- `GuardianServer` has 73 tools (roles, permissions, security log, two-factor status and policies, sessions, devices, password policy, token list/revoke, lockouts, IP rules, SSO, SCIM, action approvals and approval policies, connected apps, OAuth clients), found through `search_tools`, plus Keen's `list-guardian-history-tool` while Guardian audits. Enrolment, challenges and token issuing and OAuth client creation are HTTP-only. Enable `mcp.web` or `mcp.local` in config. Cortex 3 picks the server and tools up on its own while `guardian.cortex.enabled` is on.
- Upgrading to Keen 4 (unreleased): require `refactor-circus/keen` `^4.0`; Guardian declares its history route and tool itself (turn them off with `guardian.keen.history.routes` / `.mcp`, not Keen's removed `keen.history.except`), and `Approvals::run()` no longer leaves a failed run's approval reusable. See `UPGRADE.md`.
- Upgrading to 3.1: Guardian stops loading its migrations. Apps that already ran them copy the files with their original names (`cp vendor/refactor-circus/guardian/database/migrations/*.php database/migrations/`, plus `roster/*.php` if Roster was installed), and Keen's the same way (`cp vendor/refactor-circus/keen/database/migrations/*.php database/migrations/`, Keen 3.1); never `vendor:publish` them, which re-dates them. See `UPGRADE.md`.
- Upgrading to 3.0 from 2.x: see `UPGRADE.md`. Require the suite together at `^3.0`, run Keen's migrations, grant `guardian.security.view` to roles that read Guardian's whole history (or switch it off), keep `guardian.routes.middleware` a list of strings with an auth middleware, re-run `route:cache`. Audit imports are `RefactorCircus\Keen\Audit\AuditHooks` and `RefactorCircus\Keen\Audit\Contracts\AuditTrail`.

## Upgrading from Roster

- Roles: install Guardian with Roster (v2 or later), set `guardian.adopt.scope_types` if Roster's models use morph aliases, publish `guardian-migrations` and run `php artisan migrate`, check the adoption report (`php artisan guardian:adopt-roster-roles` prints it), then drop `roster_permissions`, `roster_roles`, `roster_permission_role` and `roster_role_assignments` by hand.
- Changed from Roster: an OIDC sign-in links an account by email or creates one just in time only when the id_token's `email_verified` claim is `true`; otherwise it is refused with reason `unverified_email`. Identities already linked, SAML and Entra ID are unchanged.
- SSO and SCIM: install Guardian, then upgrade Roster to the release without SSO and SCIM. Until Roster lets go, Guardian loads no sign-in or SCIM server routes and the upgrade changes nothing.
- SSO enforcement fails open until Guardian is installed after Roster's removal: a Roster without SSO enforces nothing, so enforced domains can sign in with a password until Guardian is installed and the upgrade has run.
- `php artisan guardian:upgrade-from-roster` renames the `roster_*` SSO and SCIM tables to `guardian_*` and the `roster.sso.*` / `roster.scim.*` permissions to `guardian.*`, keeping grants. It is idempotent and never deletes rows.
- Rename published `roster.sso.*` / `roster.scim.*` config and env keys to `guardian.*` by hand: Guardian never reads the old keys. The command lists leftovers.
- Audit entries move from package `roster` to `guardian`, with new event class names.
- If `php artisan about` reports stranded tables, run the command: SSO enforcement is off for those connections until then.
- Rolling back the create migrations over rows needs `GUARDIAN_FORCE_ROLLBACK=true`.
- Action approvals (transaction authorization): register an `ApprovalDefinition` with `Approvals::define()` and run the protected work through `Approvals::run($action, $holder, $parameters, $work, ApprovalAnswer::fromRequest($request), $actor)`. The first call throws `ApprovalRequiredException` (403 `approval_required`, RFC 9457); call again with the same parameters plus `approval_id` and `approval_code`. MCP tools use the `RequiresApproval` concern. `run()` uses the approval and commits that, runs the work outside any transaction of Guardian's, then records `completed` or `work_failed`; a failed run is never replayed. Call it outside your own transactions and wrap your own DB writes in your own transaction inside the work.
