# Decisions

## D-001: Keen in `require`, or optional behind `class_exists()` guards?
- Choice: require `refactor-circus/keen` `^3.0` (option a).
- Rationale: user direction for the suite (2026-12-09): packages require the siblings they integrate with; Guardian registers audit hooks and asks the audit trail.
- Date: 2026-12-09
- Raised by: spec-review

## D-002: How does Guardian's test suite deal with Keen's provider?
- Choice: the base `TestCase` and `StandaloneTestCase` register `KeenServiceProvider` (and Keen's migrations); tests where query counts matter turn auditing off (`guardian.audit.enabled` false). No runtime guards: no `singletonIf(AuditHooks::class)` in Guardian, no "ask `AuditTrail` only while bound". The `standalone` CI job still removes only Roster.
- Rationale: user decision for every package: Keen is required and package discovery always loads it, so a guard would only cover a setup that cannot happen in an app.
- Date: 2026-12-09
- Raised by: spec-review (replaces shaping note S1)

## D-003: Does Guardian register a history rule with Keen?
- Choice: yes (option b). `GuardianServiceProvider::boot()` calls `Keen::authorizeHistory('guardian', $rule)`: the whole history (subject null) needs `guardian.security.view`; one record's history needs that record's `view` policy; a class-string subject (record gone) needs `viewAny` on the class. Guests are refused.
- Rationale: user: "every package should have its own permissions".
- Date: 2026-12-09
- Raised by: spec-review (replaces decision B3)
