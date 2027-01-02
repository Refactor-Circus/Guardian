<div align="center">
    <h1>Guardian</h1>
</div>

<p align="center">
    <a href="https://packagist.org/packages/refactor-circus/guardian"><img src="https://img.shields.io/packagist/v/refactor-circus/guardian.svg?style=flat-square" alt="Packagist"></a>
    <a href="https://packagist.org/packages/refactor-circus/guardian"><img src="https://img.shields.io/packagist/php-v/refactor-circus/guardian.svg?style=flat-square" alt="PHP from Packagist"></a>
    <a href="https://packagist.org/packages/refactor-circus/guardian"><img src="https://badge.laravel.cloud/badge/refactor-circus/guardian?style=flat" alt="Laravel versions"></a>
    <a href="https://github.com/refactor-circus/guardian/actions"><img alt="GitHub Workflow Status (main)" src="https://img.shields.io/github/actions/workflow/status/refactor-circus/guardian/tests.yml?branch=main&label=Tests&style=flat-square"></a>
    <a href="https://packagist.org/packages/refactor-circus/guardian"><img src="https://img.shields.io/packagist/dt/refactor-circus/guardian.svg?style=flat-square" alt="Total Downloads"></a>
</p>

Guardian is the security package of the Refactor Circus suite: roles and permissions, two-factor authentication, sessions and devices, a password policy, API tokens, login protection and a security log, plus single sign-on (OIDC, SAML, Microsoft Entra ID) and SCIM 2.0 provisioning for [refactor-circus/roster](https://github.com/refactor-circus/roster)'s organizations. It is the role store behind Keystone's authorization contract, so every installed suite package checks its permissions through Guardian.

Guardian has no PHP UI. It serves a JSON API and MCP tools; [Atrium v2](https://github.com/refactor-circus/atrium), or any front end, is the optional UI and builds on the API through the committed `openapi.json` and the `@refactor-circus/guardian-client` TypeScript client. Guardian ships its own Atrium front-end module (see [Atrium module](#atrium-module)).

## Installation

Guardian requires refactor-circus/keystone, refactor-circus/keen and Laravel Passport:

```bash
composer require refactor-circus/guardian
php artisan passport:install
php artisan vendor:publish --tag="keen-migrations"
php artisan vendor:publish --tag="guardian-migrations"
php artisan migrate
```

Guardian does not load its migrations from the package: publish them into your app, then migrate. `guardian-migrations` copies every migration flat into `database/migrations`, with new dates. With Roster installed it also copies the SSO and SCIM migrations and the upgrade from Roster (the package's `database/migrations/roster`); `php artisan vendor:publish --tag="guardian-roster-migrations"` publishes only those, for an app that installs Roster after publishing Guardian's migrations or that is upgrading from Roster (see [Upgrading from Roster](#upgrading-from-roster)). An app that already ran Guardian's migrations from the package, before v3.1, must not publish them: see [UPGRADE.md](UPGRADE.md).

Keen is installed with Guardian: it records every change Guardian makes as package `guardian` and serves the history Guardian declares (see [Audit history](#audit-history)). Keen 4, which Guardian requires, does not load its migrations from the package either: publish `keen-migrations` before `guardian-migrations`, as above, so Keen's tables exist before Guardian's migrations run. Set `guardian.audit.enabled` (`GUARDIAN_AUDIT_ENABLED`) to false to keep Guardian out of the audit log.

Guardian's JSON API and MCP endpoint sign callers in through Passport (`auth:api`), as Atrium 2.1 does. Finish Passport's install as its docs say: give the `api` guard the `passport` driver in `config/auth.php`, and add `HasApiTokens` (with the `OAuthenticatable` contract) to your user model:

```php
// config/auth.php
'guards' => [
    'api' => ['driver' => 'passport', 'provider' => 'users'],
],
```

Atrium 2.1's page runs Passport's `CreateFreshApiToken`, so its calls to Guardian sign in with Passport's `laravel_token` cookie: there is nothing to configure in the front end. Scripts and other origins send a Passport access token in the `Authorization` header. To keep another guard, override the middleware in `config/guardian.php` (`routes.middleware`, `mcp.web.middleware`), for example `['api', 'auth:sanctum', 'throttle:guardian']`.

The migrations create Guardian's tables and the built-in roles (`super-admin`, `admin`, `member`), with a permission for every ability the installed packages define. Grant yourself the super role:

```bash
php artisan guardian:grant-super-admin you@example.com
```

Only SSO and SCIM need Roster (`composer require refactor-circus/roster`). Without it they are skipped: `php artisan about` shows them as "Inactive: install refactor-circus/roster" (or "Inactive: needs a newer refactor-circus/roster" for a Roster without the sign-in and provisioning seams), and their routes, tools and the upgrade command are not registered, nor their migrations published. Everything else works.

You may publish the config and translations:

```bash
php artisan vendor:publish --tag="guardian-config"
php artisan vendor:publish --tag="guardian-lang"
```

Optional packages, each needed only for its feature:

| Package | For |
|---|---|
| `refactor-circus/roster` | SSO and SCIM |
| `web-auth/webauthn-lib` | Passkeys as a second factor (without it every passkey endpoint answers 501) |
| `laravel/sanctum` | The `sanctum` API token driver (the `passport` driver uses the Passport Guardian requires) |
| `laravel/mcp` | The MCP server |
| `laravel/socialite`, plus `firebase/php-jwt` (OIDC), `socialiteproviders/saml2` (SAML) or `socialiteproviders/microsoft-azure` (Entra ID) | SSO sign-in |
| `refactor-circus/cortex` (`^3.0`) | Guardian's tools for Cortex agents |

## Host wiring

The API is on as shipped (`routes.enabled`, `GUARDIAN_ROUTES_ENABLED`); put Guardian's middleware on your own routes. The API runs in two groups, under the same `routes.prefix`:

```php
// config/guardian.php
'routes' => [
    'enabled' => true,
    'prefix' => 'guardian',
    // Every route but the session routes: Passport (Atrium 2.1's cookie,
    // or an access token from a script or MCP client).
    'middleware' => ['api', 'auth:api', 'throttle:guardian'],
    // The browser-only routes that need the session, on the session guard.
    'session_middleware' => ['web', 'auth', 'throttle:guardian'],
],
```

The session routes are the signed-in user's own two-factor (the `guardian.two-factor.*` routes, with the sign-in challenge, whose marker lives in the session), their session list (`guardian.sessions.index`, which flags "this session") and signing out their other sessions (`guardian.sessions.others.destroy`). They sign in with the session guard rather than `auth:api` because, inside `web`, `EncryptCookies` decrypts Passport's `laravel_token` cookie before Passport's guard, which decrypts it again (`Passport::$decryptsCookies`) and refuses it. Token and MCP callers cannot use them: `web` checks CSRF, so they get a 419 (a 401 without a session). Keep an authentication middleware in both lists. Leave `routes.middleware` on a token guard: there is no need to put `web` or `auth` there for the two-factor challenge any more.

| Alias | Class | Put it on |
|---|---|---|
| `guardian.login-throttle` | `ThrottleLogins` | Your login route: 429 with `Retry-After` once an identifier or address has failed too often |
| `guardian.two-factor` | `EnsureTwoFactor` | Authenticated routes: 403 `two_factor_enrollment_required` past a requirement's deadline, 403 `two_factor_challenge_required` while the session owes a challenge |
| `guardian.session` | `TrackSession` | Authenticated routes with a session: keeps the session record current, signs a revoked session out with 401 `session_revoked` |
| `guardian.password-fresh` | `EnsurePasswordFresh` | Authenticated routes, when `passwords.max_age_days` is set: 403 `password_expired` |
| `guardian.ip` | `EnforceIpRules` | Any routes you want behind the IP rules: 403 `ip_denied` |

```php
Route::post('login', LoginController::class)->middleware('guardian.login-throttle');

Route::middleware(['auth', 'guardian.session', 'guardian.two-factor', 'guardian.password-fresh'])->group(function () {
    // ...
});

Route::middleware('guardian.ip')->prefix('admin')->group(function () {
    // ...
});
```

Guardian's own two-factor enrolment, challenge and status routes are never blocked by `guardian.two-factor`.

The bindings a host may replace:

| Contract | Default | Replace it to |
|---|---|---|
| Keystone's `Permissions` and `Roles` | `GuardianPermissions`, `GuardianRoles` (with `guardian.role_store.bind` on) | Keep Keystone's defaults: set `guardian.role_store.bind` to false |
| `Domains\TwoFactor\Contracts\TwoFactorRequirement` | `PolicyTwoFactorRequirement` (config and two-factor policies) | Decide who must use two-factor, with which methods and by when |
| `Domains\TwoFactor\Contracts\OneTimeCodeChannel` | `MailOneTimeCodeChannel` (email codes as a mail notification, no SMS) | Send SMS codes, or email them another way |
| `Domains\Token\Contracts\TokenDriver` | none (`guardian.tokens.driver` null) | Issue tokens through Sanctum, Passport or your own store |

## Roles and permissions

Guardian is Keystone's role store. With `guardian.role_store.bind` on (the default; before v2.1 it was `guardian.authorization.bind`, and a published config that still sets that to false keeps the store unbound) it binds Keystone's `Permissions` to `GuardianPermissions` and `Roles` to `GuardianRoles`, both scoped to the request, and registers a `Gate::before` that answers `true` for super-admins and for abilities it holds a permission for (never `false`). Every package that checks `app(Permissions::class)->allows($user, $ability, $scope)` is answered from Guardian's tables:

- A role has a `scope` where it may be assigned: `global`, `any`, or a scope model's morph type, and optionally an owner (a role of one organization's own). A `super` role may do anything.
- An assignment gives a user a role globally or in a scope. A grant in a scope counts in its child scopes too (Keystone's `ScopeChain`), so an organization admin is an admin of its teams.
- `super_admins` lists emails that may do anything once verified: a way back in when nobody holds a super role.
- Answers are remembered for the request; `permission_cache.ttl` keeps them between requests, forgotten whenever Guardian changes a role, assignment or permission.
- Escalation is guarded: assigning, revoking or editing a role needs every permission it grants, in that scope, and only super-admins touch `super` roles.

Guardian's abilities, defined in Keystone's `Abilities`:

| Ability | Allows | Granted to |
|---|---|---|
| `guardian.roles.view` | Viewing roles, permissions and who holds them | `admin` |
| `guardian.roles.manage` | Creating, editing and deleting roles and permissions | |
| `guardian.roles.assign` | Assigning and revoking roles | `admin` |
| `guardian.sso.view` | Viewing an organization's single sign-on connections | `admin` |
| `guardian.sso.manage` | Configuring single sign-on connections | `admin` |
| `guardian.scim.manage` | Issuing and revoking SCIM provisioning tokens | `admin` |
| `guardian.two-factor.manage` | Two-factor policies, and resetting another user's two-factor | |
| `guardian.sessions.manage` | Listing and revoking other users' sessions | |
| `guardian.tokens.manage` | Listing and revoking other users' API tokens | |
| `guardian.security.view` | Reading the security log | |
| `guardian.security.manage` | IP rules and clearing lockouts | |
| `guardian.approvals.view` | Reading every user's action approvals and their trail | |
| `guardian.approvals.bypass` | Running an approval-protected action for another user without their approval (always recorded) | |
| `guardian.approval-policies.manage` | Setting which actions need approval, from whom and how strongly | |
| `guardian.oauth.manage` | Managing OAuth clients and other users' connected apps | |

`php artisan guardian:sync-permissions` (also run by the migration) creates a permission for every ability any package defines and any missing built-in role (`roles.built_in`). A role is granted its packages' `grantTo` abilities only when it is created, so your edits survive: grant new abilities to existing roles by hand. `php artisan guardian:grant-super-admin {email}` assigns `super-admin` to an existing user.

Routes: `guardian.roles.*`, `guardian.permissions.*`, `guardian.role-assignments.*` and `guardian.users.abilities.index` (`GET users/{user}/abilities?scope_type=&scope_id=`). A `system` permission or role cannot be deleted.

## Failed actions and analytics

Every action that fires an event when it starts and when it finishes also fires one when it fails: `...FailedActionEvent`, named after the starting event. It carries the exception first, then what the starting event carried, and the exception still reaches the caller. Failed events fire at once, not after a commit, since the action's own work was rolled back.

```php
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalPolicyCreatingFailedActionEvent;

Event::listen(function (ApprovalPolicyCreatingFailedActionEvent $event): void {
    report_to_ops($event->exception);
});
```

An exception often cannot be serialized, so in a queued listener copy what you need from it first. Listen for every failure in the suite with `RefactorCircus\Keystone\Contracts\ActionFailedEvent`.

With `keen.failures` on, [Keen](https://github.com/Refactor-Circus/Keen) records failed actions in the audit log too, without the message or the input.

With [Spotlight](https://github.com/Refactor-Circus/Spotlight) installed, the events named in `guardian.spotlight.events` are tracked for signed-in users. Set `GUARDIAN_SPOTLIGHT_ENABLED=false`, or turn off the `guardian.spotlight` flag, to stop. Guardian does not require Spotlight.

## Security log

Guardian records security events in its own table (`guardian_security_events`): sign-ins and failures, lockouts, suspicious sign-ins, sign-outs, password resets and changes, every two-factor, session, token and IP event. A failed sign-in's identifier is stored only as an HMAC; passwords, codes, secrets and tokens never are. Read it through `guardian.security-events.index` (filters `type`, `user`, `from`, `to`, by cursor) and `.show` with `guardian.security.view`; every signed-in user may read their own at `guardian.me.security-events.index`. `security_log.enabled` turns off recording Laravel's auth events; rows older than `security_log.retention_days` (90) are pruned by `php artisan model:prune`, which you should schedule.

## Audit history

Guardian keeps no audit log of its own: Keen records every change Guardian makes (roles, permissions and assignments, SSO and SCIM, two-factor, sessions, tokens and approvals) as package `guardian`, with each model's secrets redacted on that model (`AuditHooks::redactFor()`: two-factor secrets and destinations, code hashes, passkey keys and credential ids, approval bindings and destinations). Guardian declares its history and Keen 4 serves it: `GET {prefix}/history` (`guardian.history.index`, `GET /guardian/history` as shipped), registered with `Keen::historyRoutes('guardian')` in Guardian's route group behind `routes.middleware`, and `list-guardian-history-tool`, added with `Keen::historyTools('guardian')` to `GuardianServer`. Both filter by `subject_type` and `subject_id` and page by cursor. `keen.history.routes` and `keen.history.mcp` in Guardian's config (`GUARDIAN_KEEN_HISTORY_ROUTES`, `GUARDIAN_KEEN_HISTORY_MCP`, on by default, read strictly: only `true` serves) turn each off. `openapi.json` does not document the route (Keen's controller answers it).

Guardian sets the history rule itself (`Keen::authorizeHistory('guardian', ...)`): guests get 401; reading the whole history needs the global `guardian.security.view`; one record's history follows that record's `view` policy, and a record that is gone follows `viewAny` on its class, whatever `guardian.security.view` says. Keen's `keen.entries.view` and `viewAuditLog` do not open Guardian's history route or tool; `keen.entries.view` still reads every entry, Guardian's too, through Keen's own API.

With `audit.enabled` (`GUARDIAN_AUDIT_ENABLED`) false Keen records nothing of Guardian's, the route answers 404 and the tool is not offered. To keep recording but serve no history, set `guardian.keen.history.routes` and `guardian.keen.history.mcp` to false (and re-run `route:cache`).

## Two-factor authentication

Users enrol through the `guardian.two-factor.*` routes:

- **Authenticator apps (TOTP).** `POST two-factor/totp` answers the secret and an `otpauth://` URI (issuer `two_factor.issuer`, or the app name); `POST two-factor/totp/confirm` with a code confirms it. Codes are accepted one step either side and never twice.
- **Email and SMS codes.** `POST two-factor/one-time-codes` (`{type, destination}`) sends a six-digit code, `.../confirm` confirms it. Codes expire after `two_factor.one_time_codes.ttl_minutes`, allow five attempts, and are sent at most once a minute. The default `OneTimeCodeChannel` emails codes as a mail notification and texts them through the SMS driver in `delivery.sms.driver` (`twilio`, over Twilio's REST API with Laravel's HTTP client, or a class implementing `SmsTransport`); with no driver it sends no SMS. Outside production, texts go to `delivery.sms.debug_to` or nowhere, and in production a `log` or `array` mailer is refused (`delivery.email.refuse_mailers`) so codes never land in a log. Bind your own channel to deliver another way:

  ```php
  use RefactorCircus\Guardian\Domains\TwoFactor\Contracts\OneTimeCodeChannel;

  $this->app->bind(OneTimeCodeChannel::class, SmsAndMailChannel::class);
  ```

- **Passkeys.** Install `web-auth/webauthn-lib` (suggested, not required) to register passkeys (`two-factor/passkeys/options`, then `two-factor/passkeys`). The relying party comes from `two_factor.passkeys` (`rp_id`, `rp_name`, `origins`), defaulting to `app.url` and `app.name`.
- **Recovery codes.** Ten single-use codes come with the first factor, shown once; `POST two-factor/recovery-codes` replaces them.

`GET two-factor` answers the user's status (factors with masked destinations, passkeys, remaining recovery codes, the requirement and its deadline). Removing a factor needs a code from another factor or a recovery code, and the last factor cannot be removed while two-factor is required. An admin with `guardian.two-factor.manage` resets a user who lost theirs (`DELETE users/{user}/two-factor`).

**The challenge.** When a user with a factor signs in, the session owes a challenge: `POST two-factor/challenge` with `method` (`totp`, `recovery`, `email`, `sms` or `passkey`) and the `code` or `assertion` confirms it (codes are sent by `two-factor/challenge/send`, passkey options come from `two-factor/challenge/passkey-options`). Five failures a minute answer 429. `guardian.two-factor` refuses the session's other requests until then.

**Requiring it.** `two_factor.required` requires it of everyone. Two-factor policies (`guardian.two-factor-policies.*`, with `guardian.two-factor.manage`) require it of a role's holders, of a scope's members, or of everyone, with allowed methods and days of grace. Bind your own `TwoFactorRequirement` to decide another way:

```php
use Illuminate\Contracts\Auth\Authenticatable;
use RefactorCircus\Guardian\Domains\TwoFactor\Contracts\TwoFactorRequirement;
use RefactorCircus\Guardian\Domains\TwoFactor\Data\Requirement;

$this->app->bind(TwoFactorRequirement::class, fn () => new class implements TwoFactorRequirement {
    public function for(Authenticatable $user): Requirement
    {
        return new Requirement(required: $user->is_staff, methods: ['totp', 'passkey']);
    }
});
```

## Action approvals

Transaction authorization (OWASP's Transaction Authorization cheat sheet, NIST SP 800-63B-4, PSD2 dynamic linking): before an action you protect runs (changing a payout account, a large refund, creating an API token), its holder approves exactly that action with a factor the caller cannot reach. Register the action, then run it through the gate:

```php
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalAnswer;
use RefactorCircus\Guardian\Facades\Approvals;

Approvals::define(ChangePayoutAccount::class); // implements ApprovalDefinition: key, title, summary, methods, minimum, code policy, bypass, opt-out notice

return Approvals::run('payouts.account.change', $user, $parameters,
    fn () => $this->changeAccount($user, $parameters),
    ApprovalAnswer::fromRequest($request), $request->user());
```

The first call answers `403 approval_required` as an RFC 9457 problem (`application/problem+json`, `type` `urn:guardian:problem:approval_required`) with the approval: its `id`, the method, where the code went (masked), the expiry, and the `title` and `summary` the holder is shown. Call again with the same parameters plus `approval_id` and `approval_code` (or `approval_assertion` for a passkey), or with `approval_id` alone once the holder approved out of band (`POST approvals/{approval}/approve`). The other answers are `approval_invalid` (422), `approval_expired` (410), `approval_rate_limited` (429, with `Retry-After`) and `approval_unavailable` (503).

**Guardian runs your work outside any transaction of its own.** `run()` takes three steps: it uses the approval (one conditional update) and commits that; it runs your work; it records the outcome on the approval (`end_reason` `completed` or `work_failed`, and a `completed` or `work_failed` trail entry naming only the exception's class). So a payment provider's call, an email or any other side effect your work makes is never "undone" by a rollback that leaves the approval usable again, and a run that failed is never replayed: the approval stays used, and the holder approves again if you retry. When your own database writes must be atomic, wrap them in your own `DB::transaction()` inside the work, and call `run()` outside your transactions (a 403 asking for approval would otherwise roll back the approval it asked for). If recording the outcome fails, the error is reported and your work's result, or its exception, still reaches you.

- **Bound and single-use.** The approval holds an HMAC of the action's canonical content (RFC 8785 JSON of the key, holder, title, summary and parameters). A call whose parameters changed cancels it and asks again. Using it is one conditional update, committed before the work runs, so it runs once; a failure in the work leaves it used, with the failure recorded.
- **Methods**, strongest first: a passkey (its challenge carries the binding, user verification required), an authenticator app, an email code, an SMS code (only while `approvals.methods.sms.enabled` is strictly true). A definition narrows or reorders them and sets a minimum; so can a policy. Codes go to the holder's confirmed two-factor destination, then a destination they verified for approvals (`me/destinations`, without enabling two-factor), then their verified account email. Codes are 6 to 10 digits, live at most 10 minutes and allow at most 5 wrong answers, whatever the config says.
- **Limits.** Sends per holder and per destination an hour, texts a day across the app (past it, email takes over), wrong answers per holder an hour, and spaced, limited resends (`approvals.caps`, `approvals.resend`).
- **Policies** (`guardian.approval-policies.*`, with `guardian.approval-policies.manage`) set the mode for an action or `*`, for everyone, a role's holders or a scope's members: `required`, `optional_opt_out` or `off`, and the weakest method allowed. The most restrictive matching policy wins; with none, `approvals.default_mode`. Bind your own `ApprovalRequirement` to decide another way.
- **Staff bypass.** A caller with `guardian.approvals.bypass` (granted to no role by default, and read from the role store even with `authorization.enabled` off) acting for another user runs the action without their approval, where the definition allows it. It is recorded as `bypassed`, before the work runs, with the work's outcome after it.
- **Opt-outs.** Under an `optional_opt_out` policy, with `approvals.opt_outs.enabled` strictly true and a definition that offers a notice, a holder may opt out (`me/approval-opt-outs`, HTTP only, tied to the notice version). The action then runs and is recorded as `skipped`.
- **The record.** Every approval keeps an append-only trail (`approvals/{approval}`, with `guardian.approvals.view`; a holder lists their own at `me/approvals`), and approvals, denials, failures, bypasses, skips, opt-outs and destination changes go to the security log. Codes are stored only as HMACs; destinations are encrypted and shown masked. `approvals.enabled` set to false turns the gate off. Ended approvals are pruned after `approvals.retention_days` by `php artisan model:prune`.
- **MCP.** Holders list, show, approve, deny, resend and cancel their own approvals through tools; staff list and manage policies. A host's tool adds the `RequiresApproval` concern: `approvalSchema()` for its arguments and `withApproval()` around its work, which answers the problem document as the tool's structured error.

## Sessions and devices

With `guardian.session` on your authenticated routes, Guardian records every signed-in session and device (by an HMAC of the user agent; it never stores a session id). Users list theirs (`guardian.sessions.index`, the current one flagged), sign one out (`guardian.sessions.destroy`) or all the others (`guardian.sessions.others.destroy`, with `tokens: true` to revoke their API tokens too), and list or forget devices (`guardian.devices.*`). Admins with `guardian.sessions.manage` list and revoke another user's sessions (`guardian.users.sessions.*`). A first sign-in from a new device, for a user who has another, sends `NewDeviceSignInNotification` through `devices.notify_via` (turn it off with `devices.notify`).

## Passwords

`PasswordPolicy::rules($user)` gives your registration, reset and change requests the policy in `passwords`: length 12 to 128, a breach check (HIBP's range API: only five characters of the SHA-1 leave the app; when HIBP is unreachable the check passes and `password.breach_check_unavailable` is recorded), optional complexity rules, and the last `history` (5) passwords refused:

```php
use RefactorCircus\Guardian\Domains\Password\PasswordPolicy;

$request->validate(['password' => ['required', 'confirmed', ...PasswordPolicy::rules($user)]]);
```

Guardian records each password change from your user model. `GET password-policy` answers the rules for UIs and `POST passwords/check` checks one (`{valid, errors}`, rate limited); both serve guests. With `passwords.max_age_days` set, `guardian.password-fresh` refuses users whose password is older.

## API tokens

Guardian stores no tokens: a `TokenDriver` does. Set `tokens.driver`:

| Value | Driver |
|---|---|
| `null` (default) | None: the token routes answer 501 |
| `'sanctum'` | `SanctumTokenDriver`, for users with Sanctum's `HasApiTokens` |
| `'passport'` | `PassportTokenDriver`, for Passport users; abilities are scopes (define them with `Passport::tokensCan()`) |
| A class name | Your own implementation of `RefactorCircus\Guardian\Domains\Token\Contracts\TokenDriver` (`issue()`, `tokens()`, `revoke()`, `revokeAll()`) |

Users list, issue and revoke their tokens (`guardian.tokens.*`); the plain token is answered once, at issue. Abilities must come from `tokens.abilities` and no token outlives `tokens.max_lifetime_days`. Admins with `guardian.tokens.manage` list and revoke another user's tokens (`guardian.users.tokens.*`). MCP lists and revokes, never issues.

## Login protection and IP rules

`guardian.login-throttle` counts failed sign-ins (Laravel's `Failed` event) by the identifier (`login.identifier_field`, stored only as an HMAC) and by address: after `login.max_attempts` (5) for an identifier, or `login.ip_max_attempts` (50) for an address, within `login.decay_minutes` (15), the login route answers 429 and Laravel's `Lockout` fires. A sign-in clears the identifier; an admin with `guardian.security.manage` clears a lockout through `DELETE lockouts`. A sign-in from a new device after three recent failures, or from a network never seen for the user, is recorded as `login.suspicious` and the user is told; it is never blocked.

IP rules (`guardian.ip-rules.*`, with `guardian.security.manage`) allow or deny IPv4 and IPv6 addresses and CIDR ranges, optionally until a date. `guardian.ip` enforces them: in `ip_rules.mode` `denylist` (the default) only denied addresses are refused; in `allowlist` every address no allow rule matches is too. A deny always wins. Add an allow rule for your own network before switching to `allowlist`.

## Single sign-on

Organizations sign their people in through their own identity provider. Connections are managed through `guardian.organizations.sso-connections.*`, `guardian.sso-connections.*`, `guardian.users.sso-identities.index` and `guardian.sso-identities.destroy` (`guardian.sso.view`, `guardian.sso.manage`, in the organization). The sign-in routes (`guardian.sso.discover`, `start`, `callback`, `metadata`, `link`) live under `sso.prefix`, which stays `roster/sso`, Roster's, so the callback URLs registered at your identity providers keep working.

SSO and SCIM work on Roster's users and organizations: they are an existing cross-package reference, reached only through Roster's public seams, and the only part of Guardian that knows Roster. Every other domain is Roster-free.

**Changed from Roster: OIDC needs a verified email.** An OIDC sign-in links an existing account by email, or creates one just in time, only when the id_token's `email_verified` claim is `true`. A false, missing or non-boolean claim refuses the sign-in ("Your identity provider has not verified this email address."), and the failed sign-in is recorded with the reason `unverified_email`. Roster trusted the email alone. Identities already linked keep signing in, and SAML and Microsoft Entra ID are unchanged. If your provider omits the claim, turn it on there (most send it with the `email` scope), or have users link their identity from their account.

## SCIM

Each organization has a SCIM 2.0 server at `/scim/v2/{organization}` (`Users`, `Groups`, `Bulk`, `ServiceProviderConfig`, `ResourceTypes`, `Schemas`; routes `guardian.scim.*`). Requests need one of the organization's SCIM tokens, issued through `guardian.organizations.scim-tokens.store` or MCP with `guardian.scim.manage`, and shown once. Members SCIM provisions join with the membership source `scim`.

## OAuth

Guardian has both halves of OAuth for the suite's APIs and MCP servers. The resource server works with any authorization server; the authorization server is Passport's, run the OAuth 2.1 way.

### Resource server

Every API that takes OAuth access tokens is a *protected resource* with a URI (its resource indicator, RFC 8707) and RFC 9728 metadata at `/.well-known/oauth-protected-resource/{its path}`, public and cacheable. Guardian registers its JSON API (`guardian-api`) and web MCP server (`guardian-mcp`) while they are on; add yours in `guardian.resource_server.resources` or from a service provider:

```php
use RefactorCircus\Guardian\Domains\ResourceServer\Support\ProtectedResource;
use RefactorCircus\Guardian\Facades\Guardian;

Guardian::protectResource(ProtectedResource::make('orders-api', '/api/orders')->name('Orders API')->scopes(['orders.read'])->covers('api/orders'));
```

Put `guardian.resource:{key}[,{scope}...]` on the routes (without a key it takes the resource covering the path). It checks the bearer token's signature, expiry, issuer (the resource's `authorization_servers`, else `resource_server.authorization_servers`, else Guardian's own issuer), audience (`aud` must name the resource) and scopes. A missing token answers 401 with `WWW-Authenticate: Bearer resource_metadata="…"`, so a client (an MCP client, say) can discover where to get one; a bad token answers 401 `invalid_token`, a missing scope 403 `insufficient_scope` with the `scope` to ask for. The claims are on the request as `guardian.access_token` (`AccessTokenClaims`). Tokens are checked locally (`verifier` `jwt`: RFC 9068 JWTs, `typ` `at+jwt`, RS/ES algorithms only, keys from `jwt.jwks_uri` or Guardian's own while its authorization server is on) or by asking the authorization server (`introspection`, RFC 7662, with this resource server's client credentials); bind your own `AccessTokenVerifier` by naming its class.

### Authorization server

`guardian.oauth.enabled` (off by default) turns Passport into an OAuth 2.1 authorization server; off, Passport keeps its own behaviour and none of these routes exist. On:

- Grants: authorization code with PKCE `S256` required of every client, refresh tokens (rotated; a rotated token presented again revokes every token of that user and client and the grant, recorded as `oauth.refresh_token_reused`), client credentials and, if Passport enables it, device code. Implicit and password are never offered.
- `resource` (RFC 8707) at `/oauth/authorize` and `/oauth/token`: unknown or relative resources are `invalid_target`, a token request may narrow the approved resources, never widen them, and refresh keeps them. `resource_indicators.required` refuses requests without one.
- Access tokens are RFC 9068 JWTs (`typ` `at+jwt`, `iss`, `aud` = the resources or `tokens.default_audience`, `sub`, `client_id`, `jti`, `scope`), still accepted by Passport's `auth:api` guard. Authorization responses carry `iss` (RFC 9207).
- Endpoints: `/.well-known/oauth-authorization-server` (RFC 8414, `scopes_supported` from the scope catalog), `{oauth.prefix}/jwks`, `/revoke` (RFC 7009) and `/introspect` (RFC 7662, for confidential clients whose profile has `can_introspect`), and `/register` (RFC 7591) while `registration.enabled`. They are named `guardian.protocol.*`.
- The scope catalog is `oauth.scopes`, plus `Guardian::oauthScopes([...])` from other packages, plus every ability while `scopes_from_abilities` is on; it is merged into `Passport::tokensCan()`.
- Each client has a Guardian profile listing the scopes it may be granted. A client Passport made before Guardian has none: `clients.unprofiled_scopes` decides what it gets (null keeps Passport's rule, every scope; set `[]` to close that, and adopt clients with explicit scopes).
- Dynamic registration (RFC 7591, off by default) makes public clients only unless `registration.confidential`; redirect URIs must be HTTPS on a `registration.redirect_hosts` host (`*.example.com` works, `*` alone is refused at boot), loopback `http`, or a `custom_schemes` scheme; a client asking no scope gets `default_scopes`, never more than `allowed_scopes`, and never every scope; `per_minute` per address; `initial_access_token` when set.
- Client ID Metadata Documents (MCP's preferred registration, off by default): an HTTPS `client_id` is fetched (5 s, 5 KB, no redirects, public addresses only, `allowed_hosts` when set), must name itself and use auth method `none`, and is profiled with `default_scopes`.
- Users list and disconnect their connected apps (`guardian.oauth.grants.*`, `list-oauth-grants-tool`, `revoke-oauth-grant-tool`); each approval is recorded as a grant (consent) and `oauth.grant_approved`. Staff with `guardian.oauth.manage` list and revoke a user's (`guardian.users.oauth-grants.*`), and list, create (HTTP only: it answers the secret once), update, adopt and revoke clients (`guardian.oauth.clients.*` and the MCP tools). Token issue, revocation and client registration are in the security log, and the actions in Keen's history.
- The resource indicators bound to codes and access tokens (`guardian_oauth_token_resources`) are pruned once they expire by `php artisan guardian:prune-oauth-resources`, which Guardian schedules daily (`oauth.prune.schedule`, `GUARDIAN_OAUTH_PRUNE_SCHEDULE`; set it false to schedule the command yourself). Run Laravel's scheduler (`schedule:run` or `schedule:work`).
- Under Octane: Passport's authorize controllers take the session guard in their constructor, and Laravel keeps a route's controller instance; Octane flushes route controllers after every request, so each request builds them, and their guard, again. Guardian's grants are singletons that hold no request state past the call that sets it. Keep Octane's default listeners; a host that flushes nothing between requests would serve one request's guard to the next.

### Beside laravel/mcp

laravel/mcp's `Mcp::oauthRoutes()` registers its own `/.well-known/oauth-*` metadata (with only `mcp:use`) and an open registration endpoint that makes clients with every scope and any redirect host. Guardian's well-known routes are registered first and laravel/mcp skips a well-known route that already exists, but its registration endpoint would still be live: with Guardian's authorization server on, call `Mcp::oauthRoutes(registration: false)` or not at all, and protect MCP routes with `guardian.resource` in front of `auth:api`.

## Configuration

`config/guardian.php` has a section per feature, each explained in its banner: `sso`, `scim`, `super_admins`, `permission_cache`, `rate_limit` (the `guardian` limiter, 120 a minute), `users` (`model`, and `key_type` for the user columns: `int`, `ulid` or `uuid`, set before migrating), `labels` (what role assignments' `user_label` and `scope_label` call your models: an attribute or an invokable class per model; `Guardian::label(Model::class, fn ($model) => ...)` takes a closure, and without either Guardian uses the model's Keen audit label (`AuditHooks::label()`), then its `name`, `title`, `label`, `display_name` or `email`), `roles`, `adopt`, `security_log`, `two_factor`, `delivery` (how codes are sent: the SMS driver and Twilio, `debug_to`, the refused mailers), `approvals`, `sessions`, `devices`, `passwords`, `tokens`, `login`, `ip_rules`, `tables`, then the sections every suite package shares, in the suite's order: `routes` (the JSON API under `guardian`), `mcp`, `authorization`, `role_store` (Guardian's own: `bind`), `policies`, `audit`, `keen` (which of Guardian's surfaces serve its Keen history) and `cortex`; then `resource_server` and `oauth`; and last `migrations`.

| Switch | Default | Env |
|---|---|---|
| `routes.enabled` | on | `GUARDIAN_ROUTES_ENABLED` |
| `mcp.web.enabled` | on | `GUARDIAN_MCP_WEB_ENABLED` |
| `mcp.local.enabled` | on only while `APP_ENV=local` | `GUARDIAN_MCP_LOCAL_ENABLED` |
| `authorization.enabled` | on | `GUARDIAN_AUTHORIZATION_ENABLED` |
| `role_store.bind` | on | `GUARDIAN_ROLE_STORE_BIND` |
| `audit.enabled` | on | `GUARDIAN_AUDIT_ENABLED` |
| `cortex.enabled` | on | `GUARDIAN_CORTEX_ENABLED` |

Routes and web MCP run behind Passport's `auth:api` as shipped (the session routes behind the session guard, `routes.session_middleware`) and must keep an authentication middleware. Local MCP (`php artisan mcp:start guardian`) is on only while `APP_ENV` is `local`.

### Authorization

`authorization.enabled` means what it means in every suite package. On (the default), every API route and MCP tool checks the caller's abilities through Keystone's permissions contract. Off, any signed-in caller passes those checks; the route middleware still authenticates them, so guests still get 401. SECURITY: turning it off lets every signed-in caller do everything Guardian's API and MCP tools offer. A plain `'authorization' => false` from an older published config is still read. Whether Guardian is the role store that answers those checks is a separate switch, `role_store.bind`.

## Features

Each of these can be turned on and off. With [Laravel Pennant](https://laravel.com/docs/pennant) installed the flag decides, for everyone or for one user, and the config switch is only its starting value: once Pennant has stored a flag, change the flag and not the config. Without Pennant the config switch decides.

| Flag | Config switch in `config/guardian.php` | Default | What it covers |
|---|---|---|---|
| `guardian.api` | `routes.enabled` | on | The JSON API |
| `guardian.mcp` | `mcp.web.enabled` | on | The web MCP server |
| `guardian.history.api` | `keen.history.routes` | on | The route that lists this package's history, served through Keen |
| `guardian.history.mcp` | `keen.history.mcp` | on | The history tool on the MCP server |
| `guardian.cortex` | `cortex.enabled` | on | Offering the MCP server and its tools to agents, with Cortex installed. One value for everyone |
| `guardian.sso` | `sso.enabled` | on | The single sign-on routes |
| `guardian.scim` | `scim.enabled` | on | The SCIM 2.0 server |
| `guardian.oauth-registration` | `oauth.registration.enabled` | off | Dynamic client registration |
| `guardian.oauth-client-documents` | `oauth.client_metadata_documents.enabled` | off | Clients described by a metadata document at their own URL |
| `guardian.keen` | `audit.enabled` | on | Keen recording this package's changes, and serving their history. One value for everyone |
| `guardian.spotlight` | `spotlight.enabled` | on | Tracking this package's events with Spotlight, when it is installed |

`Feature::for(null)->activate('guardian.api')` sets a flag for everyone, and `Feature::for($user)->activate(...)` for one user. Pennant's own `database` store keeps what it has already given each user, so there also call `Feature::activateForEveryone('guardian.api')`. With Pennant every route is registered and answers 404 while its flag is off. A flag says whether a feature exists; permissions still decide who may use it. `sso`, `scim`, `oauth-registration` and `oauth-client-documents` have one value for everyone, because their callers are not signed-in users: a value set for one user is ignored.

`guardian.oauth.enabled` and `guardian.resource_server.enabled` stay config switches, because they set up Passport and the token checks when the application boots. So do the approval, second-factor and security-log settings: turning a protection off should take a deployment, not a flag.

## HTTP API

With `routes.enabled` on (as shipped, behind `auth:api`, and the session routes behind `routes.session_middleware`; keep an authentication middleware in both), every route is named `guardian.*` and lives under `routes.prefix` (`/guardian`). Each checks the caller's ability in the scope it is about, through Keystone's contract, so the API and MCP make the same check; a guest gets 401 and a caller without the ability 403. Self-service routes (your own two-factor, sessions, devices, tokens and security events) need only a signed-in user. `password-policy` and `passwords/check` serve guests: they skip the group's authentication middleware. `openapi.json` lists every operation, under its route name.

## OpenAPI and TypeScript client

`openapi.json`, committed at the package root, is the OpenAPI 3.1 document of the JSON API (version 3.0.0, one operation per `guardian.*` API route of Guardian's, `operationId` = route name; the SCIM protocol server, the SSO sign-in pages and Keen's `guardian.history.index` are not in it). Its paths are relative to your `routes.prefix`.

`client/` is `@refactor-circus/guardian-client`, a typed [openapi-fetch](https://openapi-ts.dev/openapi-fetch/) client generated from it:

```ts
import { createGuardianClient } from '@refactor-circus/guardian-client';

const guardian = createGuardianClient({ baseUrl: 'https://app.test/guardian', credentials: 'include' });

const { data } = await guardian.GET('/two-factor');
await guardian.POST('/two-factor/totp/confirm', { body: { code: '123456' } });
```

It exports `createGuardianClient`, `GuardianClient`, `GuardianClientOptions` and the generated `paths` and `components` types. Contributors regenerate the document and the client with `composer client:generate` (Node required); `composer test` fails, without Node, when either is stale.

## Atrium module

Guardian ships its Atrium front end as a JavaScript module: its pages (security, where a user also approves or refuses the actions waiting for them, two-factor setup and challenge, roles, permissions, role assignments, users, SSO connections, the security log, lockouts, IP rules, OAuth clients, action approvals (staff's read-only list of every holder's approvals), the password policy and two-factor policies) and its tabs on Roster's screens. It is built into `dist/atrium/` (committed, so hosts never run Node) and declared in `composer.json`:

```json
"extra": {
    "atrium": {
        "key": "guardian",
        "scripts": ["dist/atrium/atrium.js"],
        "styles": ["dist/atrium/atrium.css"],
        "integration": "dist/atrium/integration.json"
    }
}
```

With Atrium v2 installed (2.1 or later: the module is built against the Atrium 2.1 SDK, shared module API `2.0`, which Atrium 2.0 refuses), `php artisan atrium:discover` finds it and Atrium injects the script and stylesheet into its page while the `guardian` integration is active. Guardian has no Composer dependency on Atrium and no PHP of its own knows it.

Guardian declares its integration in a static JSON manifest, `atrium/src/integration.json` (validated against Atrium's schema and copied to `dist/atrium/integration.json` by the build): the `guardian.atrium` feature, the eleven Security nav items, its screens (with options read from `guardian.tokens.*`, `guardian.ip_rules.mode` and the scope-type map, `atrium.integrations.guardian.scope_types` falling back to `guardian.adopt.scope_types`), and the tabs and section it adds to Roster's screens (`guardian.access`, `guardian.user-security`, `guardian.sso`, `guardian.scim`, and the `guardian.sso-identities` aside; a host moves them with `atrium.integrations.guardian.screens`). To change what Guardian declares, edit `atrium/src/integration.json` and rebuild.

Contributors edit the Vue sources in `atrium/` (not in the dist archive) and rebuild with pnpm:

```bash
cd atrium
pnpm install
pnpm typecheck && pnpm test && pnpm build
```

then commit `dist/atrium/`. `composer test` fails, without Node, when the build is older than its sources (`atrium/src`, which holds the manifest, `client/src`, `package.json`, `vite.config.ts`, `pnpm-lock.yaml`).

The module's components compose Nuxt UI (`UTable`, `USelect`, `UCheckbox`, `UButton`, ...) and the SDK's `Atrium*` components, never raw `<button>`, `<input>`, `<select>`, `<textarea>`, `<table>`, `<details>` or `<a href>`; `atrium/test/nuxt-ui-guard.test.ts` enforces it.

## MCP

`GuardianServer` offers 73 tools, one per action that suits an agent: roles, assignments, user abilities and permissions; the security log; two-factor status, removal, reset and policies; sessions and devices; the password policy; listing and revoking API tokens; lockouts and IP rules; SSO connections and identities; SCIM tokens; action approvals, approval policies, and a user's own opt-outs and destinations; connected apps and OAuth clients. Enrolment, challenges, token issuing, OAuth client creation (it answers a secret), the password check, opting out and verifying a destination stay HTTP-only. Clients find tools through `search_tools`. The web endpoint (`mcp.web`, at `mcp/guardian`, behind `['api', 'auth:api']`) is on as shipped; the local server (`mcp.local`, `php artisan mcp:start guardian`) is on only while `APP_ENV` is `local`. Turn either off in config. Each tool checks the same permissions as the API. The server offers Keen's `list-guardian-history-tool` while Guardian audits and `keen.history.mcp` is on (see [Audit history](#audit-history)). With refactor-circus/cortex 3 installed, Cortex picks Guardian's server and tools up on its own while `cortex.enabled` is on, and Cortex agents see them too.

## Permissions

Guardian's abilities are listed under [Roles and permissions](#roles-and-permissions). New installs get them with the built-in roles. On an existing install, built-in roles do not gain new ones automatically: run `php artisan guardian:sync-permissions` to create them, then grant them to the roles that need them by hand. The upgrade from Roster moves the grants of Roster's old `roster.sso.*` / `roster.scim.*` permissions for you, and the role adoption moves `roster.roles.*`.

## Upgrading from Roster

Two things moved from Roster to Guardian: SSO and SCIM (Guardian v0.1), and roles and permissions (v2.0.0).

### Roles and permissions

Roster v2 no longer stores roles. Guardian v2 adopts Roster v0.1's role tables once, on install:

1. Install Guardian with Roster (`composer require refactor-circus/roster:^3.0 refactor-circus/guardian:^3.0`).
2. If you map Roster's organization or team models to morph aliases, set `adopt.scope_types` to those aliases first.
3. Publish Guardian's migrations (`php artisan vendor:publish --tag="guardian-migrations"`) and run `php artisan migrate`. The `adopt_roster_role_tables` migration copies `roster_permissions`, `roster_roles`, `roster_permission_role` and `roster_role_assignments` into Guardian's tables, keeping every ULID, while Guardian holds nothing but its seeded built-in roles. Organization and team scopes become those models' morph types, a custom role's organization becomes its owner, and `roster.roles.*`, `roster.sso.*` and `roster.scim.manage` become their `guardian.*` names. Every user keeps the answers Roster gave.
4. Check the adoption report in your log (or run `php artisan guardian:adopt-roster-roles`, which prints it; a second run says "already adopted").
5. Drop the four `roster_*` role tables by hand once you are satisfied: Guardian never alters or drops them.

### SSO and SCIM


SSO and SCIM used to ship with Roster. Guardian takes them over; your connections, linked identities, tokens and role grants come with them.

1. **Install order.** Install Guardian, then upgrade Roster to the release that removes SSO and SCIM. Guardian can be installed first: while Roster still ships SSO and SCIM, Guardian serves neither the sign-in routes nor the SCIM server routes, so it never shadows Roster's identical URLs. Upgrading Roster first leaves nothing to enforce single sign-on: SSO enforcement fails open until Guardian is installed after Roster's removal and the upgrade has run: enforced domains can sign in with a password in between.
2. **The handover rule.** Guardian moves the data only once Roster no longer declares SSO and SCIM. Until then the upgrade changes nothing and says "Roster still owns SSO and SCIM; run `php artisan guardian:upgrade-from-roster` after upgrading Roster."
3. **Run the upgrade.** With Roster installed, publish the Roster-backed migrations (`guardian-migrations` includes them; if you published Guardian's migrations before installing Roster, run `php artisan vendor:publish --tag="guardian-roster-migrations"`), then `php artisan migrate` runs Guardian's upgrade migration. If Roster was still on the old release then, the migration is recorded but skipped; run `php artisan guardian:upgrade-from-roster` once Roster is upgraded. The command is safe to run again and from a deploy script, never deletes a table that holds rows, and prints what it did:
   - renames `roster_sso_connections`, `roster_sso_identities`, `roster_scim_tokens`, `roster_scim_users` and `roster_scim_groups` to their `guardian_*` names (dropping an empty `guardian_*` table in the way first). Where a `guardian_*` table already holds rows, it changes neither table and tells you.
   - renames the permissions `roster.sso.view`, `roster.sso.manage` and `roster.scim.manage` to `guardian.*`, keeping every role's grant.
   - lists leftover config (below).
4. **Config and env keys.** Rename published `roster.sso.*` / `roster.scim.*` config keys and their env variables to `guardian.sso.*` / `guardian.scim.*` in `config/guardian.php`. There is no automated config or env key migration, and Guardian never reads the old keys as a fallback. The upgrade lists every `roster.sso.*` / `roster.scim.*` value still set that differs from Guardian's, with the `guardian.*` key to move it to.
5. **Other renames.** Route names (`roster.sso.*` to `guardian.sso.*`, `roster.scim.*` to `guardian.scim.*`, the API's `roster.*` to `guardian.*`, table names and resource keys change. URLs, payloads and MCP tool names do not.
6. **Audit history.** With Keen, SSO and SCIM entries are recorded as package `guardian` instead of `roster`, under Guardian's event class names. History queries, filters and exports by package or event show a break at the handover. Entries stored with Roster's model class names still resolve to Guardian's models.
7. **Stranded data.** If Roster is upgraded before the upgrade runs, Guardian's migrations create empty tables while Roster's still hold the rows. Guardian then warns: `php artisan about` names the tables and the command, and each boot reports one exception. SSO enforcement is off for those connections until you run `php artisan guardian:upgrade-from-roster`.

### Rolling back

Rolling back Guardian's create migrations refuses to drop a table that holds rows, names the tables, and drops nothing: after the upgrade those tables hold your SSO and SCIM data. To drop them anyway, set `GUARDIAN_FORCE_ROLLBACK=true` (`migrations.force_rollback`) for that rollback only. Deploy scripts that roll back routinely must set it deliberately. Rolling back the upgrade migration does nothing.

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently, and [UPGRADE](UPGRADE.md) for upgrading to 3.0 from 2.x.

## Contributing

Thank you for considering contributing to Guardian! Please review our [contributing guide](.github/CONTRIBUTING.md) to get started.

## Security Vulnerabilities

Please review [our security policy](.github/SECURITY.md) on how to report security vulnerabilities.

## Credits

- [Jay Fletcher](https://github.com/refactor-circus)
- [All Contributors](../../contributors)

## License

Guardian is open-sourced software licensed under the [MIT license](LICENSE.md).
