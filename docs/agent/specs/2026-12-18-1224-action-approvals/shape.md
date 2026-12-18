# Action approvals — Shaping Notes

## Scope

A new Guardian domain, `Approval`: step-up approval of high-consequence actions with a one-time code. Before a gated action runs, a short single-use code goes to the account holder through a channel the caller cannot reach. The code is bound to a hash of exactly what the holder is shown. The action runs only once the code is confirmed. It is ported from the legacy app's `app/Domains/Authorization`, which gates order submission and SMS-number changes. This is new ground for Guardian: today its codes only pass a sign-in challenge (`Domains\TwoFactor`), and nothing binds a code to an action.

In scope (all four parts were confirmed for this spec):

1. **Core gate.**
   - An action registry: definitions registered by the host or by a package that requires Guardian.
   - Subject hashing: canonical JSON of what is shown, hashed with HMAC.
   - Request, confirm and resend.
   - Outcomes: pending, completed, already completed, expired, invalid, nothing pending, cap refused.
   - Code policy from config, with a per-action override (length, lifetime, attempts, resend interval and limit).
   - Staff bypass through an ability.
   - When the actor differs from the subject, the gate applies if either one is gated.
2. **Send caps and channel fallback.**
   - Caps: per user per hour, per destination per hour, and failed attempts per user per hour.
   - A global SMS daily ceiling, after which codes fall back to email.
   - Channel resolution prefers a verified SMS destination over email, within each action's channel constraint.
   - Destinations are masked.
3. **Opt-outs and consent.**
   - A holder may opt out of codes for an action that offers it. The opt-out records the notice version shown and a consent record.
   - Opt-outs can be revoked.
   - The current opt-out state is listed per action.
   - This is available over HTTP and MCP.
4. **Trail and staff read API.**
   - Approval rows plus an append-only event trail (requested, code sent, delivery failed, confirmed, wrong code, killed, bypassed, skipped, completed).
   - Staff list and show over HTTP and MCP.
   - Keen audit, with codes never audited.
   - Security log entries.
   - An Atrium screen in Guardian's JS module.

Also in scope: a **Twilio `OneTimeCodeChannel` driver** in Guardian, chosen by config like the token drivers. It is used by both two-factor and approvals. Outside the `live` setting, every text is rerouted to `debug_to`, and nothing is sent when that is unset (ported from the legacy app). The email channel fails closed on the `log` and `array` mailers, as in the legacy app.

Out of scope:
- Which actions a host gates.
- The host hub push of trail events, and host notice text. Both stay in the host (the host app).
- Gating inside other packages. Each package that wants an approval-gated action shapes its own spec (for example Polycart's submit) and requires Guardian.

## Decisions

- **D-001: In Guardian, not a new package and not Keystone.**
  - Guardian already owns codes (HMAC storage, attempts, TTL, rate limits), delivery (`OneTimeCodeChannel`), masking, abilities and the security log. Step-up approval is security policy.
  - Per `architecture/dependencies`, a seam used by one package lives in that package, and siblings that integrate `require` it with a config flag. So there is no Keystone contract. Callers depend on Guardian's public `Approvals` entry point, or the host wraps the package action.
  - A separate package would make sense only if approvals were needed without Guardian, or if consent grew into its own compliance product.
- **D-002: Approval policies decide who is gated.**
  - This mirrors two-factor policies (`guardian_two_factor_policies`: scope type and id, role, required). Each policy names an action key (or `*`), a scope (global, an org through Keystone `Scope`, or a role) and a mode: required, or off.
  - It replaces the legacy app's per-user Pennant flag; per the dependencies standard, there is no flag-package requirement.
  - A host can still replace the decision by binding an `ApprovalRequirement` contract, like `TwoFactorRequirement`.
- **D-003: Reuse the TwoFactor code primitives; don't copy them.**
  - Code generation and hashing (`Support\CodeHash`), masking (`Support\Mask`) and `OneTimeCodeChannel` delivery are shared.
  - Approval codes get their own table and are bound to an approval row, not to a `TwoFactorMethodModel`. `OneTimeCodes::send()` takes a two-factor method today, so the shared part may need extracting into a code service both domains call. Settle this in write-spec.
- **D-004: Verified SMS destinations come from Guardian's confirmed SMS two-factor method** (`TwoFactorMethodModel` of type `sms`, `confirmed_at` set). Guardian offers a way to register a verified SMS number without turning on two-factor. A host can bind a `ApprovalDestinations` contract to supply its own (for example, the planned Addressbook package's verified channel).
- **D-005: MCP support is a Guardian concern.** Guardian ships a tool concern that adds the optional `authorization_code` and `resend_authorization_code` arguments and returns the `pending` response shape the legacy app's tools use. Any package's tool can use it by requiring Guardian.
- **D-006: Gated work runs inside the gate.**
  - Callers pass a closure.
  - On confirm, the gate marks the approval completed and runs the closure in one transaction, so a code can't be replayed into a second run. This is ported from the legacy app's `Produced` / `ConfirmAuthorizationAction`.
  - Results are stored only as the definition's declared result fields.
- **D-007: Kill switches are config flags**, checked strictly: `guardian.approvals.enabled`, `guardian.approvals.sms.enabled`, and the opt-out surface. There is no Pennant dependency.

## Context

- **References:** see references.md. The main source is the legacy app's `app/Domains/Authorization` (188 files including model-event boilerplate). Guardian's TwoFactor domain supplies the code and delivery patterns, and its Token drivers the driver-selection pattern.
- **Visuals:** none. The Atrium screen follows Guardian's existing JS module screens.
- **Product alignment:** Guardian's roadmap lists MFA, session policies and IP rules (all done in v2/v3). This adds step-up approval. The host application needs it to cut over order submission and SMS-number changes from the legacy app.
- **Downstream:**
  - Polycart (order submit), the planned Payments package (pay or store a card) and the planned Addressbook package (SMS verification) would each shape their own spec to call it.
  - The host app binds the hub push and its action definitions.

## Standards

- actions/actions-events: every approval write is an action with a starting/finished event pair inside `DB::transaction()`.
- actions/domain-guards: wrong code, expired code and refused cap are field-keyed `ValidationException`s where they surface through HTTP/MCP requests.
- architecture/configuration: one new `approvals` section in `config/guardian.php` (code, resend, caps, mail, sms, pagination), with safe defaults and the tables named through `guardian.tables`.
- architecture/container-bindings: the Twilio client sits behind a contract and adapter. `ApprovalRequirement` and `ApprovalDestinations` are replaceable bindings, scoped for Octane.
- architecture/dependencies: no Keystone contract and no flag-package requirement (D-001, D-007).
- architecture/domain-modules: a new `src/Domains/Approval` with its own service provider.
- architecture/naming: `ApprovalModel`, `RequestApprovalAction`, `ApprovalRequestedActionEvent`, and so on.
- architecture/public-api: a thin `Approvals` entry point and facade for callers; the definition contract is a documented extension point.
- data/data-objects: final readonly `{Action}Data` inputs.
- http/authorization, http/routes, http/resources: the staff read API and the opt-out routes.
- models/models, models/migrations, models/lifecycle-events, models/stored-identifiers: approval, event, consent and code tables; hashed subjects; no clear codes or destinations.
- testing/*: HTTP and MCP parity via Keystone `Testing\Parity`; arch rules.
