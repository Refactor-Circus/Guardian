<?php

declare(strict_types=1);

use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalApprovedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalCancelledActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalDeniedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalPolicyCreatedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalPolicyDeletedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalRequestedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\DestinationRemovedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\DestinationVerifiedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalCodeModel;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalConsentModel;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalEventModel;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalPolicyModel;
use RefactorCircus\Guardian\Domains\Approval\Models\VerifiedDestinationModel;
use RefactorCircus\Guardian\Domains\Approval\Policies\ApprovalConsentPolicy;
use RefactorCircus\Guardian\Domains\Approval\Policies\ApprovalPolicy;
use RefactorCircus\Guardian\Domains\Approval\Policies\ApprovalPolicyPolicy;
use RefactorCircus\Guardian\Domains\Approval\Policies\VerifiedDestinationPolicy;
use RefactorCircus\Guardian\Domains\LoginProtection\Events\IpRuleCreatedActionEvent;
use RefactorCircus\Guardian\Domains\LoginProtection\Events\IpRuleDeletedActionEvent;
use RefactorCircus\Guardian\Domains\LoginProtection\Events\LockoutClearedActionEvent;
use RefactorCircus\Guardian\Domains\LoginProtection\Models\IpRuleModel;
use RefactorCircus\Guardian\Domains\LoginProtection\Policies\IpRulePolicy;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthClientCreatedActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthClientRevokedActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthClientUpdatedActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthGrantRevokedActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Models\OAuthClientModel;
use RefactorCircus\Guardian\Domains\OAuth\Models\OAuthGrantModel;
use RefactorCircus\Guardian\Domains\OAuth\Policies\OAuthClientPolicy;
use RefactorCircus\Guardian\Domains\OAuth\Policies\OAuthGrantPolicy;
use RefactorCircus\Guardian\Domains\Password\Models\PasswordHistoryModel;
use RefactorCircus\Guardian\Domains\Password\Policies\PasswordHistoryPolicy;
use RefactorCircus\Guardian\Domains\Permission\Events\PermissionCreatedActionEvent;
use RefactorCircus\Guardian\Domains\Permission\Events\PermissionDeletedActionEvent;
use RefactorCircus\Guardian\Domains\Permission\Events\PermissionUpdatedActionEvent;
use RefactorCircus\Guardian\Domains\Permission\Models\PermissionModel;
use RefactorCircus\Guardian\Domains\Permission\Policies\PermissionPolicy;
use RefactorCircus\Guardian\Domains\Role\Events\RoleAssignedActionEvent;
use RefactorCircus\Guardian\Domains\Role\Events\RoleCreatedActionEvent;
use RefactorCircus\Guardian\Domains\Role\Events\RoleDeletedActionEvent;
use RefactorCircus\Guardian\Domains\Role\Events\RoleRevokedActionEvent;
use RefactorCircus\Guardian\Domains\Role\Events\RoleUpdatedActionEvent;
use RefactorCircus\Guardian\Domains\Role\Models\RoleAssignmentModel;
use RefactorCircus\Guardian\Domains\Role\Models\RoleModel;
use RefactorCircus\Guardian\Domains\Role\Policies\RoleAssignmentPolicy;
use RefactorCircus\Guardian\Domains\Role\Policies\RolePolicy;
use RefactorCircus\Guardian\Domains\Scim\Events\ScimTokenCreatedActionEvent;
use RefactorCircus\Guardian\Domains\Scim\Events\ScimTokenRevokedActionEvent;
use RefactorCircus\Guardian\Domains\Scim\Models\ScimGroupModel;
use RefactorCircus\Guardian\Domains\Scim\Models\ScimTokenModel;
use RefactorCircus\Guardian\Domains\Scim\Models\ScimUserModel;
use RefactorCircus\Guardian\Domains\Scim\Policies\ScimGroupPolicy;
use RefactorCircus\Guardian\Domains\Scim\Policies\ScimTokenPolicy;
use RefactorCircus\Guardian\Domains\Scim\Policies\ScimUserPolicy;
use RefactorCircus\Guardian\Domains\SecurityEvent\Models\SecurityEventModel;
use RefactorCircus\Guardian\Domains\SecurityEvent\Policies\SecurityEventPolicy;
use RefactorCircus\Guardian\Domains\Session\Events\DeviceForgottenActionEvent;
use RefactorCircus\Guardian\Domains\Session\Events\OtherSessionsRevokedActionEvent;
use RefactorCircus\Guardian\Domains\Session\Events\SessionRevokedActionEvent;
use RefactorCircus\Guardian\Domains\Session\Events\UserSessionsRevokedActionEvent;
use RefactorCircus\Guardian\Domains\Session\Models\DeviceModel;
use RefactorCircus\Guardian\Domains\Session\Models\SessionModel;
use RefactorCircus\Guardian\Domains\Session\Policies\SessionPolicy;
use RefactorCircus\Guardian\Domains\Sso\Events\SsoConnectionCreatedActionEvent;
use RefactorCircus\Guardian\Domains\Sso\Events\SsoConnectionDeletedActionEvent;
use RefactorCircus\Guardian\Domains\Sso\Events\SsoConnectionUpdatedActionEvent;
use RefactorCircus\Guardian\Domains\Sso\Events\SsoIdentityLinkedActionEvent;
use RefactorCircus\Guardian\Domains\Sso\Events\SsoIdentityUnlinkedActionEvent;
use RefactorCircus\Guardian\Domains\Sso\Models\SsoConnectionModel;
use RefactorCircus\Guardian\Domains\Sso\Models\SsoIdentityModel;
use RefactorCircus\Guardian\Domains\Sso\Policies\SsoConnectionPolicy;
use RefactorCircus\Guardian\Domains\Sso\Policies\SsoIdentityPolicy;
use RefactorCircus\Guardian\Domains\Token\Events\TokenIssuedActionEvent;
use RefactorCircus\Guardian\Domains\Token\Events\TokenRevokedActionEvent;
use RefactorCircus\Guardian\Domains\Token\Events\UserTokensRevokedActionEvent;
use RefactorCircus\Guardian\Domains\TwoFactor\Events\OneTimeCodeConfirmedActionEvent;
use RefactorCircus\Guardian\Domains\TwoFactor\Events\PasskeyRegisteredActionEvent;
use RefactorCircus\Guardian\Domains\TwoFactor\Events\PasskeyRemovedActionEvent;
use RefactorCircus\Guardian\Domains\TwoFactor\Events\RecoveryCodesRegeneratedActionEvent;
use RefactorCircus\Guardian\Domains\TwoFactor\Events\TotpConfirmedActionEvent;
use RefactorCircus\Guardian\Domains\TwoFactor\Events\TwoFactorMethodRemovedActionEvent;
use RefactorCircus\Guardian\Domains\TwoFactor\Events\TwoFactorPolicyCreatedActionEvent;
use RefactorCircus\Guardian\Domains\TwoFactor\Events\TwoFactorPolicyDeletedActionEvent;
use RefactorCircus\Guardian\Domains\TwoFactor\Events\TwoFactorPolicyUpdatedActionEvent;
use RefactorCircus\Guardian\Domains\TwoFactor\Events\TwoFactorResetActionEvent;
use RefactorCircus\Guardian\Domains\TwoFactor\Models\OneTimeCodeModel;
use RefactorCircus\Guardian\Domains\TwoFactor\Models\PasskeyModel;
use RefactorCircus\Guardian\Domains\TwoFactor\Models\RecoveryCodeModel;
use RefactorCircus\Guardian\Domains\TwoFactor\Models\TwoFactorMethodModel;
use RefactorCircus\Guardian\Domains\TwoFactor\Models\TwoFactorPolicyModel;
use RefactorCircus\Guardian\Domains\TwoFactor\Policies\TwoFactorMethodPolicy;
use RefactorCircus\Guardian\Domains\TwoFactor\Policies\TwoFactorPolicyPolicy;

/*
 * Guardian is the suite's security package: roles and permissions (the role
 * store behind Keystone's contract), two-factor, sessions and devices,
 * passwords, API tokens, login protection, the security log, SSO and SCIM,
 * served as a JSON API and MCP tools. Only SSO and SCIM build on
 * refactor-circus/roster's users and organizations: without Roster they are
 * skipped, `php artisan about` says so, and everything else works.
 */

return [

    /*
    |--------------------------------------------------------------------------
    | Single Sign-On
    |--------------------------------------------------------------------------
    |
    | Organizations can sign their people in through their own identity
    | provider (OIDC, SAML or Microsoft Entra ID), configured per
    | organization via the API or MCP. Requires the optional package
    | laravel/socialite plus, per protocol, firebase/php-jwt (OIDC),
    | socialiteproviders/saml2 (SAML) or socialiteproviders/microsoft-azure
    | (Entra ID).
    |
    | enabled:                 Serve the sign-in routes at all. On unless you
    |                          add `'enabled' => false`.
    | redirect:                Where a successful sign-in lands.
    | discovery_cache_seconds: How long OIDC discovery documents and signing
    |                          keys are cached.
    | prefix / middleware:     Where the sign-in routes live. `roster/sso` is
    |                          kept from Roster so identity providers' callback
    |                          URLs keep working; change it if you like, and
    |                          update the URLs at each identity provider.
    |
    | SECURITY: serve the callback over HTTPS. An identity provider is only
    | trusted for its organization's own domains: new accounts and automatic
    | linking happen only for those emails.
    |
    */

    'sso' => [
        'redirect' => '/',
        'discovery_cache_seconds' => 3600,
        'prefix' => 'roster/sso',
        'middleware' => ['web'],
    ],

    /*
    |--------------------------------------------------------------------------
    | SCIM Provisioning
    |--------------------------------------------------------------------------
    |
    | A SCIM 2.0 server per organization at /{prefix}/{organization}, so
    | identity providers (Okta, Microsoft Entra ID, ...) can create, update
    | and deprovision its members (Users) and teams (Groups).
    |
    | enabled:                Serve the SCIM endpoints at all.
    | middleware:             `throttle:guardian` is the limiter under Rate
    |                         Limiting below.
    | default_count:          Results per page when the client asks for none.
    | max_count:              The most results one page returns.
    | bulk.max_operations:    The most operations one Bulk request may carry.
    | bulk.max_payload_bytes: The largest Bulk request body accepted.
    | audit_context_packages: Package keys whose audit entries record the
    |                         SCIM token a change came through.
    |
    | Each request needs one of the organization's SCIM tokens (issued via
    | the API or MCP, shown once, revocable). SECURITY: a token can
    | change the organization's membership; treat it like a password. It
    | only ever reaches its own organization, and only claims existing
    | accounts on the organization's own domains.
    |
    */

    'scim' => [
        'enabled' => true,
        'prefix' => 'scim/v2',
        'middleware' => ['api', 'throttle:guardian'],
        'default_count' => 100,
        'max_count' => 500,
        'bulk' => [
            'max_operations' => 100,
            'max_payload_bytes' => 1048576,
        ],
        'audit_context_packages' => ['guardian', 'roster'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Super Admins
    |--------------------------------------------------------------------------
    |
    | Emails of users who may do anything, everywhere, without holding a
    | super role: a way back in when nobody holds one. Each counts only once
    | its email is verified.
    |
    | SECURITY: list only addresses you control, and keep the list short.
    |
    */

    'super_admins' => [],

    /*
    |--------------------------------------------------------------------------
    | Permission Cache
    |--------------------------------------------------------------------------
    |
    | Answers are remembered for the request. With a TTL, the permission
    | names and each user's grants are kept in a cache store between
    | requests too; Guardian forgets them whenever it changes a role,
    | assignment or permission.
    |
    | ttl:   Seconds to keep them; 0 turns the cache off.
    | store: The cache store; null uses the default store. Use a store every
    |        server shares, or changes reach other servers only on expiry.
    |
    */

    'permission_cache' => [
        'ttl' => 0,
        'store' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting
    |--------------------------------------------------------------------------
    |
    | The `throttle:guardian` limiter in the default API and SCIM middleware:
    | requests per minute, per signed-in user (or per IP for guests). Null
    | turns the limiter off; you can also drop it from the middleware lists.
    |
    */

    'rate_limit' => [
        'per_minute' => 120,
    ],

    /*
    |--------------------------------------------------------------------------
    | Users
    |--------------------------------------------------------------------------
    |
    | The user model every domain but SSO and SCIM works with (those use
    | Roster's `roster.users.*`).
    |
    | model:    The Eloquent user model. Null uses the `users` auth
    |           provider's model (`auth.providers.users.model`).
    | key_type: The type of your users' primary key, for the columns that
    |           point at users: `int`, `ulid` or `uuid`. Set it before
    |           running the migrations.
    |
    */

    'users' => [
        'model' => null,
        'key_type' => 'int',
    ],

    /*
    |--------------------------------------------------------------------------
    | Labels
    |--------------------------------------------------------------------------
    |
    | What the API calls your records for people to read: a role
    | assignment's `user_label` and `scope_label`, which the Access lists
    | show in place of ids. Map a model class (or its morph alias) to an
    | attribute name, or to an invokable class that takes the model and
    | returns its label. Without an entry Guardian asks a closure from
    | `Guardian::label()`, then the model's Keen audit label, then its
    | `name`, `title`, `label`, `display_name` or `email` attribute.
    |
    */

    'labels' => [
        // App\Models\Organization::class => 'legal_name',
    ],

    /*
    |--------------------------------------------------------------------------
    | Roles
    |--------------------------------------------------------------------------
    |
    | built_in: The roles `php artisan guardian:sync-permissions` (also run
    |           by the role tables migration) creates when they are missing,
    |           by slug. `scope` is where the role may be assigned: `global`
    |           (only with no scope), `any`, or a scope model's morph type.
    |           A `super` role may do anything. Each role is granted the
    |           abilities whose packages name it (`grantTo`) only when it is
    |           created, so your edits survive every sync.
    |
    | SECURITY: holders of a super role may do anything, everywhere.
    |
    */

    'roles' => [
        'built_in' => [
            'super-admin' => ['name' => 'Super admin', 'scope' => 'global', 'super' => true],
            'admin' => ['name' => 'Admin', 'scope' => 'any', 'super' => false],
            'member' => ['name' => 'Member', 'scope' => 'any', 'super' => false],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Adopting Roster's Roles
    |--------------------------------------------------------------------------
    |
    | Roster v0.1 kept roles, permissions and assignments in its own tables.
    | The `adopt_roster_role_tables` migration (and `php artisan
    | guardian:adopt-roster-roles`) copies them into Guardian's once, while
    | Guardian holds nothing but its seeded built-in roles, and never alters
    | or drops Roster's tables: drop them by hand once you are done.
    |
    | roster_tables: Where Roster kept them (its `roster.tables.*` names).
    | scope_types:   The morph type Roster's `organization` and `team`
    |                scopes become: a model class, or the alias your morph
    |                map gives it. Set these before migrating when you map
    |                Roster's models to aliases.
    |
    */

    'adopt' => [
        'roster_tables' => [
            'permissions' => 'roster_permissions',
            'roles' => 'roster_roles',
            'permission_role' => 'roster_permission_role',
            'role_assignments' => 'roster_role_assignments',
        ],
        'scope_types' => [
            'organization' => 'RefactorCircus\\Roster\\Domains\\Organization\\Models\\OrganizationModel',
            'team' => 'RefactorCircus\\Roster\\Domains\\Team\\Models\\TeamModel',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Security Log
    |--------------------------------------------------------------------------
    |
    | Guardian records security events (sign-ins, failures, lockouts,
    | sign-outs, password resets, and the two-factor, session, token and IP
    | events of its other domains) in its own table, readable through the
    | `guardian.security-events.*` routes and MCP tools with
    | `guardian.security.view`; every signed-in user may read their own.
    |
    | enabled:        Record Laravel's Login, Failed, Lockout, Logout and
    |                 PasswordReset events. Guardian's own events are always
    |                 recorded.
    | retention_days: Rows older than this are pruned by `php artisan
    |                 model:prune` (schedule it). Null keeps them forever.
    | identifier_keys: The credential keys a failed sign-in's identifier is
    |                 read from, in order.
    |
    | SECURITY: a failed attempt's identifier is stored only as an HMAC
    | keyed by the app key, never as typed; passwords, codes, secrets and
    | tokens are never stored.
    |
    */

    'security_log' => [
        'enabled' => true,
        'retention_days' => 90,
        'identifier_keys' => ['email', 'username'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Two-Factor Authentication
    |--------------------------------------------------------------------------
    |
    | Users enrol an authenticator app (TOTP) or an email address or phone
    | number codes are sent to, and get ten single-use
    | recovery codes with their first factor, through the
    | `guardian.two-factor.*` routes. Secrets are encrypted at rest, codes
    | are kept only as HMACs, and a TOTP code is never accepted twice.
    |
    | required: Require two-factor of every user. With the
    |           `guardian.two-factor` middleware on your routes, a user
    |           without a factor is refused until they enrol. Policies
    |           (the `guardian.two-factor-policies.*` routes and tools)
    |           require it of a role's holders or a scope's members, with
    |           allowed methods and days of grace; bind your own
    |           `TwoFactorRequirement` to decide another way.
    | issuer:   The name authenticator apps show; null uses `app.name`.
    | one_time_codes.ttl_minutes: How long an email or SMS code is valid.
    |           Each code is six digits, single use, with five attempts;
    |           at most one is sent per minute per user. Codes go out
    |           through Code Delivery below (SMS needs a driver there), or
    |           your own bound `OneTimeCodeChannel`.
    | passkeys: Need web-auth/webauthn-lib (without it every passkey
    |           endpoint answers 501). `rp_id` is the relying party id
    |           (null: the host of `app.url`), `rp_name` the name shown
    |           (null: `app.name`), and `origins` the origins a browser
    |           may answer from (null: the origin of `app.url`).
    |
    | SECURITY: removing a factor needs a code from another one, or a
    | recovery code; an admin with `guardian.two-factor.manage` can reset a
    | user who lost theirs.
    |
    */

    'two_factor' => [
        'required' => false,
        'issuer' => null,
        'one_time_codes' => [
            'ttl_minutes' => 10,
        ],
        'passkeys' => [
            'rp_id' => null,
            'rp_name' => null,
            'origins' => null,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Code Delivery
    |--------------------------------------------------------------------------
    |
    | How one-time codes reach people: two-factor sign-in codes, approval
    | codes and destination checks all go through the bound
    | `OneTimeCodeChannel` (Guardian's default sends email as a mail
    | notification and SMS through the transport below).
    |
    | email.refuse_mailers: In production, a code is never sent through a
    |           mailer whose transport is one of these (`log` and `array`
    |           would write the code to a log or drop it): the send fails
    |           closed instead. Outside production they work, for local
    |           development.
    | sms.driver: null (no SMS: SMS methods are not offered), 'twilio'
    |           (Twilio's Messages REST API through Laravel's HTTP client,
    |           no SDK), or the class name of your own `SmsTransport`.
    | sms.debug_to: Outside production every text goes to this number
    |           instead (GUARDIAN_SMS_DEBUG_TO); with none set, nothing is
    |           sent. Ignored in production.
    | sms.twilio: The account SID and auth token (TWILIO_ACCOUNT_SID,
    |           TWILIO_AUTH_TOKEN), the sender (`from`, an E.164 number or
    |           alphanumeric id) or a Messaging Service SID (which wins),
    |           the request timeout and the API base URL.
    |
    | SECURITY: keep the Twilio auth token in the environment, never in the
    | file. Guardian never logs a code, a message body or a full number; a
    | failed send fails closed (the code is not usable).
    |
    */

    'delivery' => [
        'email' => [
            'refuse_mailers' => ['log', 'array'],
        ],
        'sms' => [
            'driver' => env('GUARDIAN_SMS_DRIVER'),
            'debug_to' => env('GUARDIAN_SMS_DEBUG_TO'),
            'twilio' => [
                'account_sid' => env('TWILIO_ACCOUNT_SID'),
                'auth_token' => env('TWILIO_AUTH_TOKEN'),
                'from' => env('TWILIO_FROM'),
                'messaging_service_sid' => env('TWILIO_MESSAGING_SERVICE_SID'),
                'timeout_seconds' => 10,
                'base_url' => 'https://api.twilio.com',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Action Approvals
    |--------------------------------------------------------------------------
    |
    | Transaction authorization: before an action you protect runs (a
    | payment, a payout change, an API token), its holder approves exactly
    | that action with a factor the caller cannot reach. Register each
    | action with `Approvals::define()` and run it through
    | `Approvals::run()`; the approval is bound to an HMAC of the action's
    | canonical content (RFC 8785), checked again when it is used, and used
    | once. Staff read approvals and their trail through the
    | `guardian.approvals.*` routes and MCP tools (`guardian.approvals.view`)
    | and set policies (`guardian.approval-policies.manage`).
    |
    | enabled:      Off only when strictly false (GUARDIAN_APPROVALS_ENABLED):
    |               every protected action then runs without approval.
    | default_mode: For an action no policy covers: `required`,
    |               `optional_opt_out` (unless the holder opted out) or
    |               `off`.
    | methods.order: The preference among `passkey` (bound to the
    |               transaction, phishing-resistant), `totp`, `email` and
    |               `sms`; a definition may reorder or narrow it.
    | methods.sms.enabled: SMS approvals, only when strictly true
    |               (GUARDIAN_APPROVALS_SMS_ENABLED). SMS also needs a
    |               driver under Code Delivery; NIST treats it as restricted.
    | methods.account_email: Let a holder with no enrolled method approve
    |               by a code to their verified account email.
    | code:         Email and SMS codes: digits (6 to 10), minutes valid (at
    |               most 10) and wrong answers allowed (at most 5). Values
    |               past these NIST SP 800-63B-4 floors are held to them.
    | resend:       Seconds between sends of one approval's code, and how
    |               many sends it gets.
    | caps:         Sends per holder and per destination per hour, texts
    |               per day across the app (past it, email is used, or the
    |               approval is refused), and wrong answers per holder per
    |               hour. Null turns a cap off.
    | opt_outs.enabled: Honour holders' opt-outs for actions under an
    |               `optional_opt_out` policy whose definition offers a
    |               notice. Off unless strictly true
    |               (GUARDIAN_APPROVALS_OPT_OUTS_ENABLED).
    | retention_days: Ended approvals older than this are pruned with their
    |               trail by `php artisan model:prune`. Null keeps them.
    |
    | SECURITY: codes are kept only as HMACs bound to their approval and
    | compared in constant time; destinations are stored encrypted and
    | shown masked; the trail, events, security log and audit never hold a
    | code or challenge. Delivery failures fail closed. Staff bypass needs
    | `guardian.approvals.bypass`, read from the role store even when
    | Authorization is off, and is always recorded.
    |
    */

    'approvals' => [
        'enabled' => filter_var(env('GUARDIAN_APPROVALS_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'default_mode' => 'required',
        'methods' => [
            'order' => ['passkey', 'totp', 'email', 'sms'],
            'sms' => [
                'enabled' => filter_var(env('GUARDIAN_APPROVALS_SMS_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
            ],
            'account_email' => true,
        ],
        'code' => [
            'length' => 6,
            'ttl_minutes' => 10,
            'max_attempts' => 5,
        ],
        'resend' => [
            'interval_seconds' => 60,
            'limit' => 3,
        ],
        'caps' => [
            'per_user_hourly' => 10,
            'per_destination_hourly' => 5,
            'sms_daily' => 500,
            'failed_attempts_hourly' => 10,
        ],
        'opt_outs' => [
            'enabled' => filter_var(env('GUARDIAN_APPROVALS_OPT_OUTS_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
        ],
        'retention_days' => 365,
    ],

    /*
    |--------------------------------------------------------------------------
    | Sessions
    |--------------------------------------------------------------------------
    |
    | Guardian records every signed-in session (on Laravel's `Login` event)
    | so users can see where they are signed in and sign other sessions out
    | through the `guardian.sessions.*` routes and tools. Put the
    | `guardian.session` middleware on your authenticated routes: it keeps
    | the record's activity current and signs a revoked session out with a
    | 401 `session_revoked`. Works with every session driver; Guardian keeps
    | a random key in the session and stores only its hash, never the
    | session id.
    |
    | touch_seconds: How often, at most, a request updates the session's
    |                last activity.
    |
    */

    'sessions' => [
        'touch_seconds' => 60,
    ],

    /*
    |--------------------------------------------------------------------------
    | Devices
    |--------------------------------------------------------------------------
    |
    | The browsers a user signs in from, told apart by an HMAC of the user
    | agent. The first sign-in from a new device, for a user who already
    | has another, is recorded as `device.new` and the user is told.
    |
    | notify:     Send the new-device notice.
    | notify_via: The notification channels it goes through.
    |
    */

    'devices' => [
        'notify' => true,
        'notify_via' => ['mail'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Passwords
    |--------------------------------------------------------------------------
    |
    | The password policy. Use `PasswordPolicy::rules($user)` in your own
    | registration, reset and change requests; `GET password-policy` answers
    | the rules for UIs and `POST passwords/check` checks one. Defaults follow
    | NIST SP 800-63B: length and breach screening, no composition rules and
    | no forced rotation.
    |
    | column:           The user model's password column, watched for changes.
    | min_length, max_length: Allowed lengths.
    | mixed_case, numbers, symbols, letters: Require these characters.
    | uncompromised:    Refuse passwords found in data breaches (HIBP range
    |                   API: only the first 5 characters of the SHA-1 leave
    |                   the app). If HIBP cannot be reached the check passes
    |                   and `password.breach_check_unavailable` is recorded.
    | uncompromised_threshold: Breaches a password may appear in and pass.
    | history:          Previous passwords that cannot be reused (0: none).
    | max_age_days:     With the `guardian.password-fresh` middleware, refuse
    |                   users whose password is older than this (403
    |                   `password_expired`). Null: never.
    | check_per_minute: Password checks allowed per user, or per address.
    |
    | SECURITY: passwords are never stored, logged or put in an event; the
    | history keeps only the hashes your user model stores.
    |
    */

    'passwords' => [
        'column' => 'password',
        'min_length' => 12,
        'max_length' => 128,
        'mixed_case' => false,
        'numbers' => false,
        'symbols' => false,
        'letters' => false,
        'uncompromised' => true,
        'uncompromised_threshold' => 0,
        'history' => 5,
        'max_age_days' => null,
        'check_per_minute' => 10,
    ],

    /*
    |--------------------------------------------------------------------------
    | API Tokens
    |--------------------------------------------------------------------------
    |
    | Users list, issue and revoke their API tokens through the
    | `guardian.tokens.*` routes (MCP may list and revoke, never issue).
    | Guardian stores no token itself: a driver does.
    |
    | driver:            null (no driver: the token routes answer 501),
    |                    'sanctum' (laravel/sanctum, users with its
    |                    HasApiTokens), 'passport' (laravel/passport, users
    |                    that are OAuthenticatable; abilities are scopes),
    |                    or the class name of your own TokenDriver.
    | abilities:         The abilities a token may be given; a token asked
    |                    for without any gets all of these.
    | max_lifetime_days: The longest a token may live, and the expiry of a
    |                    token asked for without one. Null: no limit.
    |
    | SECURITY: a token's value is answered once, when it is issued, and
    | never stored, logged or recorded by Guardian.
    |
    */

    'tokens' => [
        'driver' => null,
        'abilities' => ['*'],
        'max_lifetime_days' => 365,
    ],

    /*
    |--------------------------------------------------------------------------
    | Login Protection
    |--------------------------------------------------------------------------
    |
    | Put the `guardian.login-throttle` middleware on your login route.
    | Guardian counts failed sign-ins (Laravel's `Failed` event) by the
    | identifier typed and by address; once either has failed too often the
    | route answers 429 with `Retry-After` and Laravel's `Lockout` fires. A
    | sign-in clears the identifier's count; an admin can clear a lockout
    | through `DELETE lockouts`. A sign-in from a new device after three
    | failures in the past hour, or from a network (/24, /48) never seen for
    | the user, is recorded as suspicious and the user told; it is never
    | blocked.
    |
    | identifier_field: The credential that identifies the account.
    | max_attempts:     Failures allowed per identifier...
    | decay_minutes:    ...within this window, after which they are forgotten.
    | ip_max_attempts:  Failures allowed per address in the same window.
    |
    | SECURITY: identifiers are counted and recorded only as HMACs.
    |
    */

    'login' => [
        'identifier_field' => 'email',
        'max_attempts' => 5,
        'decay_minutes' => 15,
        'ip_max_attempts' => 50,
    ],

    /*
    |--------------------------------------------------------------------------
    | IP Rules
    |--------------------------------------------------------------------------
    |
    | Addresses and ranges (IPv4 or IPv6 CIDR) allowed or denied through the
    | `guardian.ip-rules.*` routes and tools, enforced by the `guardian.ip`
    | middleware with a 403 `ip_denied`. A deny rule always wins; expired
    | rules are ignored. Rules are cached and refreshed on every change.
    |
    | mode: 'denylist' refuses only denied addresses. 'allowlist' also
    |       refuses every address no allow rule matches. SECURITY: add an
    |       allow rule for your own network before switching to allowlist.
    |
    */

    'ip_rules' => [
        'mode' => 'denylist',
    ],

    /*
    |--------------------------------------------------------------------------
    | Tables
    |--------------------------------------------------------------------------
    |
    | The table each of Guardian's records is stored in. Set these before
    | running the migrations: the migrations, models, validation rules and
    | queries all read them. Keys left out keep their default.
    |
    */

    'tables' => [
        'sso_connections' => 'guardian_sso_connections',
        'sso_identities' => 'guardian_sso_identities',
        'scim_tokens' => 'guardian_scim_tokens',
        'scim_users' => 'guardian_scim_users',
        'scim_groups' => 'guardian_scim_groups',
        'permissions' => 'guardian_permissions',
        'roles' => 'guardian_roles',
        'permission_role' => 'guardian_permission_role',
        'role_assignments' => 'guardian_role_assignments',
        'security_events' => 'guardian_security_events',
        'two_factor_methods' => 'guardian_two_factor_methods',
        'recovery_codes' => 'guardian_recovery_codes',
        'passkeys' => 'guardian_passkeys',
        'one_time_codes' => 'guardian_one_time_codes',
        'two_factor_policies' => 'guardian_two_factor_policies',
        'devices' => 'guardian_devices',
        'sessions' => 'guardian_sessions',
        'password_histories' => 'guardian_password_histories',
        'ip_rules' => 'guardian_ip_rules',
        'approvals' => 'guardian_approvals',
        'approval_events' => 'guardian_approval_events',
        'approval_codes' => 'guardian_approval_codes',
        'approval_policies' => 'guardian_approval_policies',
        'approval_consents' => 'guardian_approval_consents',
        'verified_destinations' => 'guardian_verified_destinations',
        'oauth_clients' => 'guardian_oauth_clients',
        'oauth_grants' => 'guardian_oauth_grants',
        'oauth_token_resources' => 'guardian_oauth_token_resources',
    ],

    /*
    |--------------------------------------------------------------------------
    | HTTP API Routes
    |--------------------------------------------------------------------------
    |
    | The JSON API: roles and permissions, the security log, two-factor,
    | sessions and devices, the password policy, API tokens, lockouts and IP
    | rules, SSO connections and SCIM tokens, all named `guardian.*` under
    | `prefix`. `openapi.json` describes it, and
    | `@refactor-circus/guardian-client` is its typed client.
    |
    | enabled:    On by default (GUARDIAN_ROUTES_ENABLED). Set to false to
    |             serve no API routes.
    | prefix:     The URL prefix of every route, in both groups below.
    | middleware: Every route but the session routes. Passport's `auth:api`
    |             by default: run `php artisan passport:install`, give the
    |             `api` guard the `passport` driver in config/auth.php and
    |             add `HasApiTokens` to your user model. A page that runs
    |             Passport's `CreateFreshApiToken` signs its calls in with
    |             the `laravel_token` cookie; scripts and MCP clients send a
    |             Passport access token. To keep another guard, replace it
    |             here (e.g. `['api', 'auth:sanctum', 'throttle:guardian']`).
    |             Keep this on a token guard: the session routes have their
    |             own key, so it needs no `web` or `auth`.
    | session_middleware:
    |             The browser-only routes that read or write the session:
    |             the signed-in user's own two-factor (the `two-factor`
    |             routes, with the sign-in challenge and its marker), the
    |             list of their sessions (which tells "this session"
    |             apart) and signing out their other sessions. `web` gives
    |             them the session, and they sign in with the session
    |             guard (`auth`), not `auth:api`: inside `web`,
    |             `EncryptCookies` decrypts Passport's `laravel_token`
    |             cookie before Passport's guard, which decrypts it again
    |             (`Passport::$decryptsCookies`) and refuses it. Token and
    |             MCP callers cannot use these routes: `web` checks CSRF,
    |             so they get a 419.
    |
    | SECURITY: every route checks the caller's permissions (see
    | Authorization below): keep an authentication middleware in both lists
    | (`auth:api` in `middleware`, `auth` or another session guard in
    | `session_middleware`). Only `password-policy` and `passwords/check`
    | serve guests: they skip the authentication middleware. The SSO sign-in
    | routes and the SCIM server are configured under Single Sign-On and
    | SCIM Provisioning above, not here.
    |
    */

    'routes' => [
        'enabled' => filter_var(env('GUARDIAN_ROUTES_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'prefix' => 'guardian',
        'middleware' => ['api', 'auth:api', 'throttle:guardian'],
        'session_middleware' => ['web', 'auth', 'throttle:guardian'],
    ],

    /*
    |--------------------------------------------------------------------------
    | MCP Server
    |--------------------------------------------------------------------------
    |
    | Exposes Guardian's actions as MCP tools: roles and permissions, the
    | security log, two-factor status and policies, sessions and devices,
    | the password policy, API tokens (list and revoke), lockouts and IP
    | rules, SSO connections and SCIM tokens. Enrolment, challenges and
    | token issuing stay HTTP-only.
    |
    | web:   An HTTP MCP endpoint at `route`, wrapped in `middleware`. On by
    |        default (GUARDIAN_MCP_WEB_ENABLED). Passport's `auth:api` by
    |        default (see HTTP API Routes above); replace it to keep another
    |        guard (e.g. `auth:sanctum`).
    | local: A stdio server started with `php artisan mcp:start guardian`.
    |        On only while APP_ENV is `local` (GUARDIAN_MCP_LOCAL_ENABLED
    |        overrides).
    |
    | SECURITY: web MCP runs behind `auth:api` (Passport) by default and its
    | tools check the caller's permissions: keep an authentication
    | middleware in the list. The local server runs as whoever starts it, so
    | leave it off outside local development.
    |
    */

    'mcp' => [
        'web' => [
            'enabled' => filter_var(env('GUARDIAN_MCP_WEB_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
            'route' => 'mcp/guardian',
            'middleware' => ['api', 'auth:api'],
        ],
        'local' => [
            'enabled' => filter_var(env('GUARDIAN_MCP_LOCAL_ENABLED', env('APP_ENV') === 'local'), FILTER_VALIDATE_BOOLEAN),
            'handle' => 'guardian',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Authorization
    |--------------------------------------------------------------------------
    |
    | Every API route and MCP tool checks the caller's abilities (such as
    | `guardian.sso.manage`) in the scope it is about, through Keystone's
    | permissions contract: whichever role store is bound answers (Guardian's
    | own, see Role Store below), or the host's Gate when none is.
    |
    | enabled: On by default (GUARDIAN_AUTHORIZATION_ENABLED). Set to false
    |          to leave the route middleware as the only check, as suits an
    |          operator API or a trusted server-to-server integration.
    |
    | SECURITY: with authorization off, every signed-in caller may do
    | everything Guardian's API and MCP tools offer. Authentication from
    | the route middleware still applies.
    |
    */

    'authorization' => [
        'enabled' => filter_var(env('GUARDIAN_AUTHORIZATION_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    ],

    /*
    |--------------------------------------------------------------------------
    | Role Store
    |--------------------------------------------------------------------------
    |
    | bind: Guardian is the role store: it answers Keystone's `Permissions`
    |       and `Roles` for every installed package from its role tables,
    |       and Laravel's Gate for super-admins and the abilities it knows.
    |       On by default (GUARDIAN_ROLE_STORE_BIND). Set to false to keep
    |       Keystone's defaults (the Gate decides, and no roles are stored).
    |       Before v2.1 this was `authorization.bind`; a published config
    |       that still sets that to false keeps the store unbound.
    |
    */

    'role_store' => [
        'bind' => filter_var(env('GUARDIAN_ROLE_STORE_BIND', true), FILTER_VALIDATE_BOOLEAN),
    ],

    /*
    |--------------------------------------------------------------------------
    | Policies
    |--------------------------------------------------------------------------
    |
    | The policy the Gate uses for each Guardian model. Point a model at a
    | class of your own (extending the bundled one, or not) to change who may
    | do what. The bundled policies answer with Keystone's permissions
    | contract: `guardian.sso.*` and `guardian.scim.manage` in the record's
    | organization, `guardian.roles.*` in the scope a call is about, and
    | `guardian.two-factor.manage`, `guardian.sessions.manage`,
    | `guardian.security.view` and `guardian.security.manage` globally.
    |
    */

    'policies' => [
        SsoConnectionModel::class => SsoConnectionPolicy::class,
        SsoIdentityModel::class => SsoIdentityPolicy::class,
        ScimTokenModel::class => ScimTokenPolicy::class,
        ScimUserModel::class => ScimUserPolicy::class,
        ScimGroupModel::class => ScimGroupPolicy::class,
        RoleModel::class => RolePolicy::class,
        RoleAssignmentModel::class => RoleAssignmentPolicy::class,
        PermissionModel::class => PermissionPolicy::class,
        SecurityEventModel::class => SecurityEventPolicy::class,
        TwoFactorMethodModel::class => TwoFactorMethodPolicy::class,
        RecoveryCodeModel::class => TwoFactorMethodPolicy::class,
        OneTimeCodeModel::class => TwoFactorMethodPolicy::class,
        PasskeyModel::class => TwoFactorMethodPolicy::class,
        TwoFactorPolicyModel::class => TwoFactorPolicyPolicy::class,
        DeviceModel::class => SessionPolicy::class,
        SessionModel::class => SessionPolicy::class,
        PasswordHistoryModel::class => PasswordHistoryPolicy::class,
        IpRuleModel::class => IpRulePolicy::class,
        ApprovalModel::class => ApprovalPolicy::class,
        ApprovalEventModel::class => ApprovalPolicy::class,
        ApprovalCodeModel::class => ApprovalPolicy::class,
        ApprovalPolicyModel::class => ApprovalPolicyPolicy::class,
        ApprovalConsentModel::class => ApprovalConsentPolicy::class,
        VerifiedDestinationModel::class => VerifiedDestinationPolicy::class,
        OAuthClientModel::class => OAuthClientPolicy::class,
        OAuthGrantModel::class => OAuthGrantPolicy::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Auditing
    |--------------------------------------------------------------------------
    |
    | Guardian keeps no audit log of its own: refactor-circus/keen (Keen 4),
    | installed with Guardian, records every change Guardian makes as
    | package `guardian`, with each model's secrets (two-factor secrets and
    | destinations, code hashes, passkey keys, approval bindings and
    | destinations) redacted. Run Keen's migrations (`php artisan migrate`)
    | for its tables. Guardian serves its history through Keen (see Keen
    | History below).
    |
    | enabled: On by default (GUARDIAN_AUDIT_ENABLED). Set
    |          `guardian.audit.enabled` to false to keep Guardian out of the
    |          audit log: Keen records nothing of Guardian's, the history
    |          route answers 404 and the tool is not offered. To keep
    |          recording but serve no history, turn off the flags under
    |          `keen.history` below.
    |
    | SECURITY: the history holds role, permission, SSO, SCIM, two-factor,
    | session, token and approval changes. Guardian sets its own rule for
    | reading it (Keen::authorizeHistory): the whole history needs the
    | global `guardian.security.view`; one record's history follows that
    | record's `view` policy, and a record that is gone `viewAny` on its
    | class; guests never read it. Keen's `keen.entries.view` and
    | `viewAuditLog` do not open Guardian's history route or tool, but
    | `keen.entries.view` still reads every entry, Guardian's too, through
    | Keen's own API. Keep an authentication middleware in
    | `routes.middleware`.
    |
    | With Laravel Pennant, `audit.enabled` is only the starting value of the
    | `guardian.keen` flag, which then decides, for everyone.
    |
    */

    'audit' => [
        'enabled' => filter_var(env('GUARDIAN_AUDIT_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    ],

    /*
    |--------------------------------------------------------------------------
    | Spotlight
    |--------------------------------------------------------------------------
    |
    | refactor-circus/spotlight, the suite's analytics, tracks these events
    | for signed-in users when it is installed. Without it, nothing reads
    | this section.
    |
    | enabled: On by default (GUARDIAN_SPOTLIGHT_ENABLED). With Laravel Pennant
    |          this is only the starting value of `guardian.spotlight`.
    | events:  The events to track, by class, and the name of each in your
    |          analytics. Each stores the keys of its models and its enums,
    |          numbers and booleans, never text. Remove a line to stop
    |          tracking it, or add any other event of Guardian's, such as a
    |          failed one (`...FailedActionEvent`). `spotlight.events` in
    |          Spotlight's own config wins over this list.
    |
    */

    'spotlight' => [
        'enabled' => filter_var(env('GUARDIAN_SPOTLIGHT_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'events' => [
            ApprovalRequestedActionEvent::class => 'Approval Requested',
            ApprovalApprovedActionEvent::class => 'Approval Approved',
            ApprovalDeniedActionEvent::class => 'Approval Denied',
            ApprovalCancelledActionEvent::class => 'Approval Cancelled',
            ApprovalPolicyCreatedActionEvent::class => 'Approval Policy Created',
            ApprovalPolicyDeletedActionEvent::class => 'Approval Policy Deleted',
            DestinationVerifiedActionEvent::class => 'Two Factor Destination Verified',
            DestinationRemovedActionEvent::class => 'Two Factor Destination Removed',
            IpRuleCreatedActionEvent::class => 'IP Rule Created',
            IpRuleDeletedActionEvent::class => 'IP Rule Deleted',
            LockoutClearedActionEvent::class => 'Lockout Cleared',
            OAuthClientCreatedActionEvent::class => 'OAuth Client Created',
            OAuthClientUpdatedActionEvent::class => 'OAuth Client Updated',
            OAuthClientRevokedActionEvent::class => 'OAuth Client Revoked',
            OAuthGrantRevokedActionEvent::class => 'OAuth Grant Revoked',
            PermissionCreatedActionEvent::class => 'Permission Created',
            PermissionUpdatedActionEvent::class => 'Permission Updated',
            PermissionDeletedActionEvent::class => 'Permission Deleted',
            RoleCreatedActionEvent::class => 'Role Created',
            RoleUpdatedActionEvent::class => 'Role Updated',
            RoleDeletedActionEvent::class => 'Role Deleted',
            RoleAssignedActionEvent::class => 'Role Assigned',
            RoleRevokedActionEvent::class => 'Role Revoked',
            ScimTokenCreatedActionEvent::class => 'SCIM Token Created',
            ScimTokenRevokedActionEvent::class => 'SCIM Token Revoked',
            SessionRevokedActionEvent::class => 'Session Revoked',
            OtherSessionsRevokedActionEvent::class => 'Other Sessions Revoked',
            UserSessionsRevokedActionEvent::class => 'User Sessions Revoked',
            DeviceForgottenActionEvent::class => 'Device Forgotten',
            SsoConnectionCreatedActionEvent::class => 'SSO Connection Created',
            SsoConnectionUpdatedActionEvent::class => 'SSO Connection Updated',
            SsoConnectionDeletedActionEvent::class => 'SSO Connection Deleted',
            SsoIdentityLinkedActionEvent::class => 'SSO Identity Linked',
            SsoIdentityUnlinkedActionEvent::class => 'SSO Identity Unlinked',
            TokenIssuedActionEvent::class => 'Token Issued',
            TokenRevokedActionEvent::class => 'Token Revoked',
            UserTokensRevokedActionEvent::class => 'User Tokens Revoked',
            OneTimeCodeConfirmedActionEvent::class => 'One Time Code Confirmed',
            TotpConfirmedActionEvent::class => 'Authenticator App Confirmed',
            PasskeyRegisteredActionEvent::class => 'Passkey Registered',
            PasskeyRemovedActionEvent::class => 'Passkey Removed',
            RecoveryCodesRegeneratedActionEvent::class => 'Recovery Codes Regenerated',
            TwoFactorMethodRemovedActionEvent::class => 'Two Factor Method Removed',
            TwoFactorPolicyCreatedActionEvent::class => 'Two Factor Policy Created',
            TwoFactorPolicyUpdatedActionEvent::class => 'Two Factor Policy Updated',
            TwoFactorPolicyDeletedActionEvent::class => 'Two Factor Policy Deleted',
            TwoFactorResetActionEvent::class => 'Two Factor Reset',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Keen History
    |--------------------------------------------------------------------------
    |
    | Keen 4 serves a package's history only where the package asks for it.
    | Guardian asks on both of its surfaces, which are signed-in or staff
    | only: the HTTP route `GET {prefix}/history` (`guardian.history.index`,
    | in Guardian's route group, behind the HTTP API Routes middleware) and
    | `list-guardian-history-tool` on Guardian's MCP server. Both serve only
    | while `audit.enabled` is on, and Keen's `keen.history.enabled` is the
    | host's switch for every package's history.
    |
    | history.routes: Serve the history route (GUARDIAN_KEEN_HISTORY_ROUTES,
    |                 on by default). Read strictly: only true serves it. Re-run
    |                 `php artisan route:cache` after changing it.
    | history.mcp:    Offer the history tool (GUARDIAN_KEEN_HISTORY_MCP, on by
    |                 default). Read strictly: only true offers it.
    |
    | SECURITY: who may read it is Guardian's rule above (Auditing), on both
    | surfaces; keep an authentication middleware in `routes.middleware`.
    |
    */

    'keen' => [
        'history' => [
            'routes' => filter_var(env('GUARDIAN_KEEN_HISTORY_ROUTES', true), FILTER_VALIDATE_BOOLEAN),
            'mcp' => filter_var(env('GUARDIAN_KEEN_HISTORY_MCP', true), FILTER_VALIDATE_BOOLEAN),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Cortex
    |--------------------------------------------------------------------------
    |
    | When refactor-circus/cortex (Cortex 3) is installed, it picks Guardian
    | up on its own while `cortex.enabled` is on: Guardian's MCP server is
    | registered with it under the `server` name (`guardian`), and its tools
    | (roles, two-factor policies, sessions, tokens, the security log, IP
    | rules, SSO and SCIM, with Keen's `list-guardian-history-tool` while
    | Guardian audits) join Cortex's registry. Agents act as the signed-in
    | user, so Guardian's permission checks apply. Without Cortex these keys
    | are not read.
    |
    | enabled: On by default (GUARDIAN_CORTEX_ENABLED). Set to false to offer
    |          Cortex none of Guardian's tools.
    | server:  The name Guardian's server is registered with Cortex under.
    | tools:   Limits which tools are offered (null offers all).
    |
    */

    'cortex' => [
        'enabled' => filter_var(env('GUARDIAN_CORTEX_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'server' => 'guardian',
        'tools' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Resource Server
    |--------------------------------------------------------------------------
    |
    | Guardian protects resources with OAuth access tokens, whoever issued
    | them (Guardian's own authorization server below, or another one). Each
    | protected resource (an MCP server, an API prefix) publishes RFC 9728
    | metadata at /.well-known/oauth-protected-resource/{its path}, and the
    | `guardian.resource[:{key}[,{scope},...]]` middleware checks the bearer
    | token: signature, expiry, issuer, audience (the resource) and scopes,
    | answering 401/403 with a `WWW-Authenticate` challenge that points at the
    | metadata. Guardian's own JSON API (`guardian-api`) and web MCP server
    | (`guardian-mcp`) are registered while they are on; packages and the host
    | add theirs here or with Guardian::protectResource().
    |
    | enabled:               Serve the metadata routes (public, read-only).
    | resources:             key => [uri, name, scopes, paths,
    |                        authorization_servers, documentation]. `uri` is
    |                        the resource indicator (a path is resolved
    |                        against APP_URL); `paths` are the request paths
    |                        it covers, for the middleware without a key.
    | authorization_servers: Issuers trusted when a resource names none
    |                        (empty: Guardian's own issuer).
    | verifier:              `jwt` (local signature check), `introspection`
    |                        (RFC 7662, asks the authorization server) or a
    |                        class implementing AccessTokenVerifier.
    | jwt.jwks_uri:          Another server's JWKS; null uses Guardian's own
    |                        key while its authorization server is on.
    | introspection.*:       The endpoint and this resource server's client
    |                        credentials, and how long an answer is cached.
    |
    | SECURITY: put `guardian.resource` before `auth:api` on routes that
    | accept OAuth tokens, so a token minted for another resource is refused.
    |
    */

    'resource_server' => [
        'enabled' => filter_var(env('GUARDIAN_RESOURCE_SERVER_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'resources' => [],
        'authorization_servers' => [],
        'verifier' => env('GUARDIAN_RESOURCE_SERVER_VERIFIER', 'jwt'),
        'jwt' => [
            'jwks_uri' => env('GUARDIAN_RESOURCE_SERVER_JWKS_URI'),
            'require_typ' => true,
            'leeway_seconds' => 60,
            'cache_seconds' => 3600,
        ],
        'introspection' => [
            'endpoint' => env('GUARDIAN_INTROSPECTION_ENDPOINT'),
            'client_id' => env('GUARDIAN_INTROSPECTION_CLIENT_ID'),
            'client_secret' => env('GUARDIAN_INTROSPECTION_CLIENT_SECRET'),
            'cache_seconds' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | OAuth Authorization Server
    |--------------------------------------------------------------------------
    |
    | With `enabled` on, Guardian runs Passport's authorization server the
    | OAuth 2.1 way: authorization code with S256 PKCE for every client,
    | refresh tokens rotated with reuse detection, client credentials and
    | device code; never implicit or password. Access tokens are RFC 9068
    | JWTs whose `aud` is the resource the client asked for (RFC 8707);
    | authorization responses carry `iss` (RFC 9207). It serves RFC 8414
    | metadata at /.well-known/oauth-authorization-server, a JWKS, token
    | revocation (RFC 7009) and introspection (RFC 7662), and optionally
    | dynamic client registration (RFC 7591) and Client ID Metadata
    | Documents. Users list and revoke their connected apps; staff with
    | `guardian.oauth.manage` manage clients, through the API under
    | `routes.prefix` and MCP.
    |
    | enabled:     Off by default: Passport keeps its own behaviour.
    | issuer:      This server's identifier; null uses APP_URL.
    | prefix:      Where the protocol endpoints live, beside Passport's
    |              `oauth/token` and `oauth/authorize`.
    | scopes:      scope => description offered to clients, merged into
    |              Passport::tokensCan(). Packages add theirs with
    |              Guardian::oauthScopes().
    | scopes_from_abilities: Offer every Keystone ability as a scope too.
    | tokens.default_audience: `aud` when a client names no resource; null
    |              uses APP_URL.
    | resource_indicators.required: Refuse /authorize without `resource`.
    | resource_indicators.allow_unregistered: Accept resources not in the
    |              registry (off: unknown ones are `invalid_target`).
    | clients.unprofiled_scopes: Scopes for clients Guardian never
    |              registered (made by passport:client). null keeps
    |              Passport's rule, where a client without a scope list
    |              may be granted every scope; set [] to close that.
    | registration.*: RFC 7591 dynamic registration, off by default. Public
    |              clients only unless `confidential`; redirect hosts must
    |              be listed (`*` is refused; loopback is always allowed);
    |              `default_scopes` when a client asks none, never more
    |              than `allowed_scopes`; `per_minute` per IP;
    |              `initial_access_token` required when set.
    | client_metadata_documents.*: Accept HTTPS client ids whose JSON
    |              document describes the client (MCP's preferred way).
    |              `allowed_hosts` limits where (empty: any public host).
    | prune.schedule: While `enabled` is on, run
    |              `guardian:prune-oauth-resources` daily (on by default,
    |              GUARDIAN_OAUTH_PRUNE_SCHEDULE): it deletes the resource
    |              bindings of expired codes and access tokens. Set false to
    |              schedule the command yourself.
    |
    | SECURITY: clients get only the scopes their profile allows. Never list
    | `*` in redirect hosts. Keep `initial_access_token` secret.
    |
    */

    'oauth' => [
        'enabled' => filter_var(env('GUARDIAN_OAUTH_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
        'issuer' => env('GUARDIAN_OAUTH_ISSUER'),
        'prefix' => 'oauth',
        'scopes' => [],
        'scopes_from_abilities' => false,
        'tokens' => [
            'default_audience' => null,
        ],
        'resource_indicators' => [
            'required' => false,
            'allow_unregistered' => false,
        ],
        'clients' => [
            'unprofiled_scopes' => null,
        ],
        'registration' => [
            'enabled' => filter_var(env('GUARDIAN_OAUTH_REGISTRATION_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
            'confidential' => false,
            'redirect_hosts' => [],
            'custom_schemes' => [],
            'default_scopes' => [],
            'allowed_scopes' => [],
            'per_minute' => 10,
            'initial_access_token' => env('GUARDIAN_OAUTH_INITIAL_ACCESS_TOKEN'),
        ],
        'client_metadata_documents' => [
            'enabled' => filter_var(env('GUARDIAN_OAUTH_CLIENT_METADATA_DOCUMENTS', false), FILTER_VALIDATE_BOOLEAN),
            'allowed_hosts' => [],
            'allow_private_hosts' => false,
        ],
        'prune' => [
            'schedule' => filter_var(env('GUARDIAN_OAUTH_PRUNE_SCHEDULE', true), FILTER_VALIDATE_BOOLEAN),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Migrations
    |--------------------------------------------------------------------------
    |
    | Rolling back Guardian's create migrations refuses to drop a table that
    | holds rows, and names the tables: they hold your roles and grants,
    | factors, sessions and security log, and after an upgrade from Roster
    | your connections, identities and tokens.
    |
    | force_rollback: Drop them anyway. SECURITY: this deletes every row
    |                 in those tables (roles, grants, factors, SSO
    |                 connections, SCIM tokens, ...). Set
    |                 GUARDIAN_FORCE_ROLLBACK=true only for the rollback you
    |                 mean, never in a routine deploy.
    |
    */

    'migrations' => [
        'force_rollback' => (bool) env('GUARDIAN_FORCE_ROLLBACK', false),
    ],

];
