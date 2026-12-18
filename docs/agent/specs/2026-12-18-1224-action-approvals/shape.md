# Action approvals — Shaping Notes

## Scope

A new Guardian domain, `Approval`: **transaction authorization (step-up approval) of high-risk actions**. Before a protected action runs, the account holder approves exactly what will happen, using a factor the caller cannot reach. The approval is cryptographically bound to the action's content ("what you see is what you approve"). The action runs once, only after approval.

The legacy app's one-time-code gate (`app/Domains/Authorization`) is a source of requirements, not a contract. This design generalises it and follows published guidance where the legacy app falls short (see "Industry standards").

In scope:

1. **Core.**
   - **Action registry.** The host, or a package that requires Guardian, registers action definitions.
   - **Approval requests bound to the action.** Each approval is bound to a canonical JSON hash of the action's display content and parameters (dynamic linking).
   - **Lifecycle.** An approval moves through `pending → approved → consumed`, or ends `denied`, `expired` or `cancelled`. The protected work runs in the same transaction that consumes the approval.
   - **Single use.** An approval is time-limited and cannot be replayed.
   - **Code policy.** Set in config, with a per-action override.
   - **Staff bypass** through an ability, always recorded.
   - **Actor and subject.** A staff member acting for a customer needs the customer's approval unless bypassed.
2. **Approval methods. Any of the holder's strong factors can approve, in preference order set per action:**
   - **Passkey (WebAuthn).** The assertion challenge is derived from the approval's hash, so the signature covers the transaction. This is the preferred method: phishing-resistant, with transaction binding.
   - **TOTP.** Approves after the holder is shown the transaction details in-app. The code is not itself bound to the content.
   - **Email or SMS one-time code.** The message states what is being approved (amount, recipient or target), so the holder sees the transaction on the separate channel.
   - **Limits.** An action may set a minimum method strength. Example: "passkey or TOTP only" for changing a payout account. Following NIST guidance, SMS is treated as a restricted authenticator.
3. **Delivery and abuse controls.**
   - Send caps per user and per destination.
   - A global SMS daily cost ceiling that falls back to email.
   - A failed-attempt cap per user across pending approvals.
   - Resend interval and limit.
   - Destination masking.
   - Constant-time comparison.
4. **Opt-outs and consent.**
   - Opt-outs are offered only for actions that allow them.
   - Each opt-out records the version of the notice shown, the time, the actor and the source.
   - An opt-out can be revoked, and its state can be listed.
   - Actions that set "approval required" ignore opt-outs.
5. **Trail and staff surfaces.**
   - Every approval and its events are kept append-only: requested, challenge sent, delivery failed, approved, wrong code, denied, expired, bypassed, skipped, consumed.
   - Staff list and show over HTTP and MCP.
   - Keen audit, which never holds codes or challenges.
   - Security log entries.
   - An Atrium screen.
   - Domain events a host can forward, such as a hub push.
6. **MCP and API ergonomics.**
   - A tool concern adds approval handling to any tool. It takes `approval_id`, `approval_code` and `resend`.
   - While an approval is outstanding, the tool returns a structured `approval_required` result. The result carries the approval id, the method, the masked destination, the expiry and the summary shown.
   - The HTTP equivalent answers `403` with an RFC 9457 problem document of type `approval_required` and the same fields.
7. **Twilio `OneTimeCodeChannel` driver.**
   - Selected by config, like Guardian's token drivers. Two-factor uses it too.
   - In non-production environments, a `debug_to` setting reroutes every text to one test number; with none set, nothing is sent.
   - The email channel fails closed on the `log` and `array` mailers.

Out of scope:
- Which actions a host protects.
- Host-specific notice text and the host's hub push. Both are host glue, done by listening to Guardian's events.
- Gating inside other packages. Each package shapes its own spec and requires Guardian (see the dependencies standard).
- Out-of-band push approval to a mobile app, and W3C Secure Payment Confirmation. These are noted as later methods; the method contract leaves room for them.

## Decisions

- **D-001: In Guardian, not a new package and not Keystone.**
  - Guardian already owns factors, codes, delivery, abilities and the security log, and transaction authorization is security policy.
  - Per `architecture/dependencies`, the seam lives in the package that owns it, and a consumer `require`s Guardian behind a `{package}.guardian.enabled` flag.
  - There is no Keystone contract.
- **D-002: Approval policies decide who is gated.**
  - This mirrors two-factor policies. Each policy has an action key or `*`, a scope (global, an org through Keystone `Scope`, or a role), a mode (`required`, `optional_opt_out`, `off`) and an optional `min_method`.
  - A host can replace the decision by binding `ApprovalRequirement`, a scoped binding.
  - No Pennant.
- **D-003: Approving uses the holder's enrolled two-factor methods.** There are no separate approval credentials.
  - Passkeys, TOTP, email and SMS come from `Domains\TwoFactor`.
  - A holder with no enrolled method falls back to their verified account email, as long as the action's `min_method` allows email.
  - The shared code primitives (`Support\CodeHash`, `Support\Mask`, `OneTimeCodeChannel`) are reused. Approval codes get their own table bound to the approval, so a sign-in code can never approve an action and an approval code can never pass sign-in.
- **D-010: Guardian is the authority for verified destinations.**
  - Guardian proves control of an email address or phone number with a one-time code, and records the result as a verified destination.
  - This works without enrolling the destination as a two-factor sign-in method, so a user can verify an SMS number for approvals only.
  - Guardian emits `DestinationVerifiedActionEvent` and `DestinationRemovedActionEvent`. Hosts and sibling packages, such as the planned Addressbook, mirror these as a display hint; they never prove a destination themselves.
  - This replaces the earlier idea of a host-bound `ApprovalDestinations` source.
- **D-004: Transaction binding.**
  - **Hash.** The approval hash is an HMAC-SHA256, under an app key, of the canonical JSON of the definition's `summary()` and `parameters()`. Canonical JSON follows the RFC 8785 JSON Canonicalization Scheme.
  - **Passkey.** The WebAuthn challenge is random bytes plus the hash, so the signed challenge commits to the transaction.
  - **Consume check.** When the approval is consumed, the gate recomputes the hash from the live parameters. If anything changed, it refuses, and the caller must request a new approval.
- **D-005: Fail closed.**
  - Delivery failure, a missing channel, a cap hit or a misconfigured mailer or SMS sender all end with no approval and a recorded event.
  - The protected work never runs on error.
- **D-006: Code parameters follow NIST SP 800-63B-4.**
  - The default is 6 digits from a CSPRNG, valid for 10 minutes, with 5 attempts per code and failed attempts capped per user.
  - Codes are stored only as keyed hashes and compared in constant time.
  - An action can lengthen the code or shorten its life, but not weaken either below these floors.
- **D-007: Kill switches are config flags, checked strictly:** `guardian.approvals.enabled`, `guardian.approvals.methods.sms.enabled` and `guardian.approvals.opt_outs.enabled`.
- **D-008: Errors and responses.**
  - HTTP uses RFC 9457 problem details for `approval_required`, `approval_invalid`, `approval_expired` and `approval_rate_limited`. Rate limits also send `Retry-After`.
  - MCP returns structured tool results with the same fields.
  - Each action has a field-keyed `ValidationException` per the domain-guards standard.
- **D-009: Privacy.**
  - Destinations are stored masked for display, and in full only where delivery needs them, encrypted.
  - Summaries hold only what the holder must see.
  - Retention is set in config, with a prune command.

## Revision 2 (2026-12-18)

Reason: the product owner asked that packages be agnostic and follow industry practice rather than the legacy app parity.

**What changed from the first shaping:**
- **The legacy app no longer sets the model.** The legacy app's gate is OTP-only, enabled by a per-user flag, with code-shaped outcomes. The domain is now *transaction authorization* with pluggable approval methods. Passkey approval is preferred, with the challenge bound to the transaction (D-003, D-004).
- **Lifecycle and errors redesigned.** An explicit approval lifecycle and RFC 9457 errors replace the legacy app's ad-hoc outcomes (D-008). The legacy app's names (`authorization_code`) are dropped for `approval_*`; the host app can alias them if it must stay wire-compatible.
- **Minimum method strength per action**, with SMS treated as a restricted authenticator (NIST).
- **Hash binding** uses an HMAC over RFC 8785 canonical JSON, and is re-checked when the approval is consumed (D-004).
- **Code floors** follow NIST (D-006), and the privacy and retention rules are explicit (D-009).
- **Consent and opt-outs** are kept, but only where an action allows them; `required` actions ignore opt-outs.

## Industry standards

- OWASP Transaction Authorization Cheat Sheet: what you see is what you sign, binding to transaction data, server-side enforcement, replay protection, rate limiting, re-authentication to change authorization methods.
- OWASP ASVS 5.0: V6 (authentication), and step-up for sensitive operations.
- NIST SP 800-63B-4 (Digital Identity Guidelines, Authentication): OTP entropy and lifetime, rate limiting, SMS/PSTN as a restricted authenticator, phishing resistance.
- PSD2 RTS on SCA, Commission Delegated Regulation (EU) 2018/389, Art. 5 "dynamic linking": the code is tied to the amount and payee, and the payer is made aware of them.
- W3C Web Authentication Level 3: assertion challenges, user verification. W3C Secure Payment Confirmation is a later method.
- RFC 8785 (JSON Canonicalization Scheme), RFC 2104 (HMAC), RFC 9457 (Problem Details for HTTP APIs), RFC 9110 `Retry-After`.
- MCP specification: structured tool results for the `approval_required` response.

## Context

- **References:** see references.md. The main requirements source is the legacy app's `app/Domains/Authorization`. Guardian's TwoFactor domain supplies factors, codes, delivery and policies; its Token drivers supply the driver-selection pattern; its Passkeys sub-domain supplies the WebAuthn plumbing.
- **Visuals:** none. The Atrium screen follows Guardian's JS module screens.
- **Product alignment:** this adds step-up transaction authorization to Guardian's security platform. The host application needs it for order submission, payments and contact-channel changes.
- **Downstream specs:** Polycart (submit), the planned Payments package (pay, store or remove a payment method, refund), the planned Addressbook package (change a verified channel) and Guardian itself (mint an API token, change factors). The host app supplies definitions, notice text and the hub forwarding.

## Standards

- actions/actions-events: every approval write is an action with a starting/finished pair in `DB::transaction()`. Consuming the approval and running the protected work share one transaction.
- actions/domain-guards: invalid, expired and rate-limited outcomes surface as field-keyed `ValidationException`s through requests.
- architecture/configuration: a new `approvals` section in `config/guardian.php`, with safe defaults, the D-006 floors enforced on read, and tables named through `guardian.tables`.
- architecture/container-bindings: the Twilio client behind a contract and adapter. `ApprovalRequirement` is a scoped, replaceable binding.
- architecture/dependencies: no Keystone contract, no flag package (D-001, D-007).
- architecture/domain-modules: `src/Domains/Approval` with its own service provider.
- architecture/naming: `ApprovalModel`, `RequestApprovalAction`, `ApprovalRequestedActionEvent`, …
- architecture/public-api: a thin `Approvals` entry point and facade; `ApprovalDefinition` and `ApprovalMethod` are documented extension points.
- data/data-objects: final readonly `{Action}Data`.
- http/authorization, http/routes, http/resources: the staff read API, the approve and opt-out routes, problem-details responses.
- models/models, models/migrations, models/lifecycle-events, models/stored-identifiers: the approval, event, code and consent tables, keyed hashes, no clear codes.
- testing/*: HTTP and MCP parity (Keystone `Testing\Parity`), arch rules, a test that the hash is re-checked when the approval is consumed, and a test that challenges are bound.
