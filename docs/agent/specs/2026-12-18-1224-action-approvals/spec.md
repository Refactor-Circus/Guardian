# Action approvals

## Goal

Give any host or suite package step-up **transaction authorization**: before a protected action runs, its holder approves exactly that action, with a strong factor the caller cannot reach, and the approval is bound to the action's content, used once, and recorded. Built to OWASP Transaction Authorization, NIST SP 800-63B-4, PSD2 dynamic linking, WebAuthn L3 and RFC 8785/9457 (shape.md, D-001..D-010).

## Acceptance criteria

### Definitions and the gate
1. A host registers an `ApprovalDefinition` (key, title, summary, method order, minimum method, code policy, staff bypass, opt-out notice) with `Approvals::define()`; a malformed or duplicate key throws `InvalidApprovalDefinitionException`, and running an unregistered key throws `UnknownApprovalDefinitionException`.
2. `Approvals::run($action, $holder, $parameters, $work, $answer, $actor)` runs `$work` only after an approval, at most once, and returns its result; with no answer it creates a `pending` approval and throws `ApprovalRequiredException` carrying the approval id, method, usable methods, masked destination, expiry and the summary shown.
3. The approval is bound to an HMAC-SHA256 (app key) of the RFC 8785 canonical JSON of the action key, holder, summary and parameters; `CanonicalJson` sorts keys by UTF-16 code units, escapes only what RFC 8785 requires and matches the RFC's sample vectors.
4. When the approval is consumed the gate recomputes the binding from the live parameters; any change cancels the approval (`parameters_changed`) and refuses with `approval_invalid`, and the work does not run.
5. Consuming the approval and running the work share one transaction: a work failure rolls back the consumption, leaving the approval `approved` (retryable with `approval_id` alone until it expires); a consumed approval is refused (`approval_invalid`), so it cannot be replayed.
6. A request without `approval_id` while an identical (same binding) approval is pending reuses it without sending again; `resend` re-sends; an expired pending approval becomes `expired` and is refused with `approval_expired`.
7. With `guardian.approvals.enabled` off (strict: only an explicit false), or a requirement of mode `off`, the work runs ungated and nothing is recorded.

### Requirement and policies
8. Approval policies (action key or `*`; global, a Keystone scope, or a role; mode `required` / `optional_opt_out` / `off`; optional `min_method`) are listed, created and deleted over HTTP and MCP with `guardian.approval-policies.manage`; with no matching policy the mode is `guardian.approvals.default_mode` (`required`).
9. When several policies match, the most restrictive mode and the strongest `min_method` win; the definition's own minimum also applies. A host replaces the decision by binding `ApprovalRequirement` (scoped).

### Methods
10. Usable methods come from the holder's enrolled factors (passkeys, confirmed TOTP, confirmed email/SMS methods), their verified destinations (D-010), and, for email only, their verified account email; ordered by the definition's preference, limited to those at least as strong as the effective minimum (passkey > totp > email > sms), the first usable chosen unless the answer names another usable one.
11. SMS is used only while `guardian.approvals.methods.sms.enabled` is strictly true and the channel supports SMS; when the global SMS daily ceiling is reached the gate falls back to email, else refuses.
12. **Passkey:** the WebAuthn assertion challenge is 16 random bytes followed by the 32-byte binding; approval verifies the assertion against the options kept for that approval and that the challenge's tail equals the approval's binding, and moves the passkey's counter forward. An assertion made for another approval is refused.
13. **TOTP:** a current code from a confirmed authenticator approves, never twice for one time step.
14. **Email/SMS:** a code of `length` CSPRNG digits (default 6) is sent with a message stating the title and summary; it is stored only as an HMAC bound to the approval in its own table (an approval code never passes sign-in, a sign-in code never approves), compared in constant time, valid for `ttl_minutes` (default 10), with `max_attempts` (default 5) per approval, after which the approval is `denied`.
15. Code policy floors are enforced on read (length ≥ 6 and ≤ 10, ttl ≤ 10 minutes, attempts ≤ 5); a definition may lengthen the code or shorten its life or attempts but never weaken them.
16. No usable method, a channel that cannot state the transaction, a delivery failure or a misconfigured sender fails closed: no approval is usable, the approval ends `cancelled` with a `delivery_failed` event, and the gate answers `approval_unavailable`.

### Abuse controls
17. Sends are capped per holder per hour and per destination per hour, resends are limited by an interval and a count, and failed attempts are capped per holder per hour across approvals; a cap answers `approval_rate_limited` with `Retry-After`.
18. Destinations are shown masked; the full destination is stored only encrypted, for resends.

### Staff bypass, actor and subject, opt-outs
19. An actor other than the holder who holds `guardian.approvals.bypass` (checked through Keystone's `Permissions`, even with `guardian.authorization.enabled` off) runs a definition that allows bypass without the holder's approval, recorded as `bypassed`; without the ability, the actor must present the holder's approval.
20. The holder records an opt-out for an action whose definition offers a notice, naming the notice version shown; the opt-out stores the version, time, actor and source, can be listed and revoked, and cannot be recorded over MCP.
21. A holder acting for themselves with a current opt-out (same notice version, not revoked), under a policy of mode `optional_opt_out` and with `guardian.approvals.opt_outs.enabled` strictly true, runs the action without a code, recorded as `skipped` with the consent; `required` actions, other actors and withdrawn notices ignore opt-outs.

### Trail, staff surfaces, responses
22. Every approval keeps an append-only trail of events (`requested`, `challenge_sent`, `delivery_failed`, `approved`, `wrong_code`, `denied`, `expired`, `cancelled`, `bypassed`, `skipped`, `consumed`, `rate_limited`); no code, challenge or full destination is ever stored in the trail, an event, the security log or Keen's audit.
23. Staff with `guardian.approvals.view` list approvals (filter by status, action, holder) and show one with its trail over HTTP and MCP; a holder lists and shows their own (`me/approvals`).
24. The holder approves (code or passkey assertion), denies, re-sends the challenge (optionally switching method) or cancels a pending approval over HTTP and MCP; only the holder may approve, deny or re-send, and the holder or the requesting actor may cancel.
25. Gate failures render RFC 9457 `application/problem+json`: `approval_required` (403), `approval_invalid` (422), `approval_expired` (410), `approval_rate_limited` (429, `Retry-After`), `approval_unavailable` (503), each with the approval fields.
26. The MCP concern `RequiresApproval` adds `approval_id`, `approval_code`, `approval_method` and `resend` to a host tool's schema and turns the gate's outcomes into a structured `approval_required` result (not an error) or a structured tool error with the same fields.
27. Approved, denied, bypassed, skipped and failed approvals, opt-out changes and destination changes are recorded in the security log.
28. Approvals older than `guardian.approvals.retention_days` (terminal ones only) are pruned by `model:prune`, with their codes and events.

### Verified destinations (D-010)
29. A signed-in user verifies an email address or phone number with a one-time code (HTTP only) without enrolling a two-factor method; verified destinations are listed and removed over HTTP and MCP, and `DestinationVerifiedActionEvent` / `DestinationRemovedActionEvent` fire for hosts to mirror.

### Delivery (Twilio, mailers)
30. `guardian.delivery.sms.driver` selects the SMS transport (`null`: none, `twilio`, or a class implementing `SmsTransport`); the Twilio transport posts to Twilio's Messages REST API with the Laravel HTTP client (no SDK), basic auth and a timeout, and wraps failures in `OneTimeCodeDeliveryException`. Two-factor codes use the same channel.
31. Outside production, `guardian.delivery.sms.debug_to` reroutes every text to one number; with none set nothing is sent.
32. In production the email channel refuses to send a code through a mailer whose transport is `log` or `array` (`guardian.delivery.email.refuse_mailers`), failing closed.

### Package wiring
33. Three new abilities (`guardian.approvals.view`, `guardian.approvals.bypass`, `guardian.approval-policies.manage`), six new tables in `guardian.tables`, six models with policies in `guardian.policies`, the `approvals` and `delivery` config sections with banners, the new routes in `openapi.json` and the TypeScript client, the new MCP tools in `GuardianServer`, an Atrium Approvals screen, and the README, CHANGELOG, CLAUDE.md/AGENTS.md documentation are in place; every new action is reachable over HTTP and MCP or listed in `PARITY_EXCEPTIONS` with its reason.

## Design

### Domain `src/Domains/Approval`

- **Extension points.** `Contracts\ApprovalDefinition` (`key()`, `title()`, `summary(array $parameters): array<string,string>`, `methods(): list<string>`, `minimumMethod(): ?string`, `codePolicy(): ?ApprovalCodePolicy`, `allowsStaffBypass(): bool`, `optOutNotice(): ?ApprovalNotice`). `Contracts\ApprovalMethod` (`name()`, `strength()`, `usableFor($holder)`, `start($approval, $holder)`, `verify($approval, $holder, $answer)`), built-ins `Methods\PasskeyApprovalMethod`, `TotpApprovalMethod`, `EmailApprovalMethod`, `SmsApprovalMethod`, registered in the `ApprovalMethods` registry (singleton); a later push or Secure Payment Confirmation method registers the same way. `Contracts\ApprovalRequirement` → `Services\PolicyApprovalRequirement` (scoped).
- **Entry point.** `Approvals` (facade `Facades\Approvals`): `define()`, `definitions()`, `run()`. It delegates to `Services\ApprovalGate`, which decides in order: definition registered → kill switch / requirement `off` → staff bypass → opt-out → existing approval by id (expire, re-bind, approve, consume) → pending reuse → request.
- **Binding.** `Support\CanonicalJson` (RFC 8785) and `Support\ApprovalBinding` (HMAC-SHA256 under the app key, context `guardian-approval`). Parameters should be strings, integers, booleans, null and nested arrays; floats are canonicalised as RFC 8785 numbers for the common cases (money belongs in integer minor units or strings).
- **Passkey binding.** `TwoFactor\Passkeys\PasskeyCeremony` gains `approvalOptions()` / `verifyApprovalAssertion()` (the library's `PublicKeyCredentialRequestOptions::create()` takes the caller's challenge bytes, confirmed in write-spec); `Factors::verifyApprovalAssertion()` moves the counter. WebAuthn stays inside `TwoFactor\Passkeys`.
- **Codes.** `Services\ApprovalCodes` (table `approval_codes`, context `approval:{id}`), generated by the shared `TwoFactor\Support\Digits` (also used by `OneTimeCodes`), hashed by `CodeHash`, masked by `Mask`. The `OneTimeCodes` service is not generalised: it is bound to two-factor methods' table, and D-003 wants separate tables. Write-spec decision: share the primitives, not the service.
- **Delivery.** `TwoFactor\Contracts\DescribedOneTimeCodeChannel extends OneTimeCodeChannel` adds `sendDescribed(..., OneTimeCodeMessage $message)`; approvals use email/SMS only through a channel that implements it (dynamic linking), else those methods are unusable. `TwoFactor\Channels\DefaultOneTimeCodeChannel` (the new default binding) sends email through `MailOneTimeCodeChannel` and SMS through the `SmsTransport` chosen by `TwoFactor\Services\SmsTransports` from `guardian.delivery.sms.driver`; `Channels\TwilioSmsTransport` is the Twilio adapter.
- **Limits.** `Services\ApprovalLimits` (Laravel `RateLimiter` keys hashed per holder/destination/day).
- **Trail.** `Services\ApprovalTrail` appends `ApprovalEventModel` rows; security log through `TwoFactor\Services\SecurityLog` with new `SecurityEventType` cases (`approval.approved`, `approval.denied`, `approval.bypassed`, `approval.skipped`, `approval.failed`, `approval.opt_out_recorded`, `approval.opt_out_revoked`, `destination.verified`, `destination.removed`). Keen redacts `code_hash`, `destination`, `destination_hash`, `binding`.
- **Models / tables** (`guardian.tables`): `ApprovalModel` (`approvals`), `ApprovalEventModel` (`approval_events`), `ApprovalCodeModel` (`approval_codes`), `ApprovalPolicyModel` (`approval_policies`), `ApprovalConsentModel` (`approval_consents`), `VerifiedDestinationModel` (`verified_destinations`). Statuses: `pending`, `approved`, `consumed`, `denied`, `expired`, `cancelled`, `bypassed`, `skipped`.
- **Actions.** Gate-only (`PARITY_EXCEPTIONS`, both surfaces: they run inside the host's own gated route or tool): `RequestApprovalAction`, `ConsumeApprovalAction`, `CompleteWithoutApprovalAction`. HTTP and MCP: `ListApprovalsAction`, `ListMyApprovalsAction`, `ShowApprovalAction`, `ApproveApprovalAction`, `DenyApprovalAction`, `SendApprovalChallengeAction`, `CancelApprovalAction`, `ListApprovalPoliciesAction`, `CreateApprovalPolicyAction`, `DeleteApprovalPolicyAction`, `ListApprovalOptOutsAction`, `RevokeApprovalOptOutAction`, `ListVerifiedDestinationsAction`, `RemoveVerifiedDestinationAction`. HTTP only (D-021 precedent: an agent must not consent for the holder nor read back a code): `RecordApprovalOptOutAction`, `StartDestinationVerificationAction`, `VerifyDestinationAction`.
- **Routes** (API group, `auth:api`): `approvals` (index), `approvals/{approval}` (show), `approvals/{approval}/approve|deny|challenge|cancel` (POST), `me/approvals`, `approval-policies` (index, store, destroy), `me/approval-opt-outs` (index, store), `me/approval-opt-outs/{action}` (destroy), `me/destinations` (index, store), `me/destinations/{destination}/verify` (POST), `me/destinations/{destination}` (destroy).
- **Errors.** `Exceptions\ApprovalException` (abstract, on `GuardianException`) with `ApprovalRequiredException` and `ApprovalFailedException` (`invalid`, `expired`, `rate_limited`, `unavailable`); `render()` answers `application/problem+json` with `type` `urn:guardian:problem:{code}`. Actions keep field-keyed `ValidationException`s; the gate translates them.
- **MCP.** `Mcp\Concerns\RequiresApproval` for host tools; Guardian's own tools for the actions above join `GuardianServer::TOOLS`.
- **Abilities.** `guardian.approvals.view`, `guardian.approvals.bypass`, `guardian.approval-policies.manage` (none granted to built-in roles).
- **Policy matching** shared with two-factor: the role/scope matching in `PolicyTwoFactorRequirement` moves to `Support\PolicyScopes`, used by both requirements.

### Config

```php
'approvals' => [
    'enabled' => true,                 // GUARDIAN_APPROVALS_ENABLED; off only when strictly false
    'default_mode' => 'required',
    'methods' => ['order' => ['passkey','totp','email','sms'], 'sms' => ['enabled' => true], 'account_email' => true],
    'code' => ['length' => 6, 'ttl_minutes' => 10, 'max_attempts' => 5],
    'resend' => ['interval_seconds' => 60, 'limit' => 3],
    'caps' => ['per_user_hourly' => 10, 'per_destination_hourly' => 5, 'sms_daily' => 500, 'failed_attempts_hourly' => 10],
    'opt_outs' => ['enabled' => false],  // GUARDIAN_APPROVALS_OPT_OUTS_ENABLED
    'retention_days' => 365,
],
'delivery' => [
    'email' => ['refuse_mailers' => ['log', 'array']],
    'sms' => ['driver' => null, 'debug_to' => null, 'twilio' => [account_sid, auth_token, from, messaging_service_sid, timeout_seconds, base_url]],
],
```

### Decisions taken in write-spec (decided during build, pending owner review)

- **W-1 Shared code primitives, not a shared service** (shape asked whether to extract one from `OneTimeCodes`): approval codes live in `approval_codes` bound to the approval; only `Digits`, `CodeHash`, `Mask` and the channel are shared.
- **W-2 Passkey binding is supported**: web-auth/webauthn-lib's `PublicKeyCredentialRequestOptions::create()` accepts caller-built challenge bytes, so passkey approval ships with the binding in the challenge (no fallback needed).
- **W-3 Most restrictive policy wins** across matching approval policies (like two-factor's intersection), not "most specific".
- **W-4 Staff bypass only for another user's action**; a staff member approving their own action uses their own factor. The bypass ability is read from `Permissions` directly so `guardian.authorization.enabled` off never opens it.
- **W-5 Opt-out consent is tied to the notice version**: a new version needs fresh consent (stricter than the legacy app, where consent survived a version bump).
- **W-6 Kill switches:** `approvals.enabled` is off only when explicitly false (fail closed); `methods.sms.enabled` and `opt_outs.enabled` are on only when strictly true; `opt_outs.enabled` defaults to false per the configuration standard's safe default.
- **W-7 Problem types** add `approval_unavailable` (503) to the four in D-008, for D-005's fail-closed outcomes; `approval_expired` answers 410.
- **W-8 Dynamic linking needs a describing channel:** email/SMS approval needs a `DescribedOneTimeCodeChannel`; a host's plain `OneTimeCodeChannel` keeps working for two-factor but cannot deliver approvals.
- **W-9 Production-only mailer refusal:** the `log`/`array` mailer check applies in production, so local development and tests keep working.
- **W-10 An approved but unconsumed approval** can be consumed by any surface that presents its id with the same parameters before expiry; this makes out-of-band approval (the holder approves in the app, the agent retries) work.

## Out of scope

- Which actions a host protects, host notice text, the host's hub push (host glue listens to Guardian's events).
- Gating inside other packages and Guardian's own actions (token minting, factor changes): separate specs.
- Push approval to a mobile app and W3C Secure Payment Confirmation (later `ApprovalMethod`s).
- Wire compatibility with the legacy app's `authorization_code` names.

## Risks and open questions

- RFC 8785 number canonicalisation in PHP is exact for integers and common floats; exotic floats (exponents) follow ECMAScript formatting rules as far as PHP's shortest round-trip repr allows. Documented: send money as integer minor units or strings.
- TOTP approval is not content-bound (it relies on the holder seeing the summary in a trusted UI); hosts that need binding set `min_method: passkey` for those actions.
- Email is not a NIST-recognised out-of-band authenticator; hosts needing AAL2 transaction authorization set `min_method: totp` or `passkey`.
