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

## D-004: Tests that pick the package's routes by name prefix count Keen's `{key}.history.index`; how do they tell them apart?
- Choice: A route belongs to the package when its controller class is under the package's namespace, not when its name starts with `{key}.`. No hard-coded exclusion of Keen's route. Test files that need this change may be edited even when outside the group's file list.
- Rationale: user asked for the root fix across the suite (Atrium D-004, PennantPlus D-010): Keen registers routes in each package's group, so name prefixes no longer mean ownership.
- Date: 2026-12-09
- Raised by: build (Atrium, applied suite-wide)

## D-005: Tests that assert a fixed count of the server's declared tools break when the history tool class goes; how to fix them?
- Choice: Drop fixed counts of `TOOLS` where the count only guards against an empty selection (use `->not->toBeEmpty()` or assert the real property); where the count is the point, update it and say the history tool is now Keen's.
- Rationale: user asked for the root fix (Impex D-003): the history tool is still served, by Keen through McpHooks; only the declared list shrinks.
- Date: 2026-12-09
- Raised by: build (Impex, applied suite-wide)

## D-006: SyncPermissionsTest's grantsOf() filters out other packages' grants by listing them (`roster.%`, now `keen.%`); how should it be fixed?
- Choice: grantsOf() keeps only Guardian's own `guardian.%` grants instead of excluding a list of other packages; the assertions stay unchanged.
- Rationale: user chose the root fix: no other package's abilities, now or later, can break the test.
- Date: 2026-12-09
- Raised by: build (rework round 2)
