# Approvals transaction, Keen 4 adoption, redaction — Shaping Notes

## Scope

Follow-up to the unmerged `2026-12-18-1224-action-approvals` and `2026-12-18-1305-oauth-authorization-and-resource-server` builds, which this job's branch merges first (owner brief, 2026-12-18). Guardian only; no backwards compatibility is needed (owner).

1. **Approval transaction flaw.** `ConsumeApprovalAction` ran the host's approved work inside the DB transaction that consumed the approval, so an external side effect (a PSP call from BoxOffice, an email) could succeed and then be "undone" in the database by a later rollback, leaving the approval approved and the action replayable. Redesign: consume atomically in its own short transaction, run the work outside any Guardian transaction, then record the outcome (completed / failed) in a second transaction. A failed run leaves the approval consumed with the failure recorded: no replay. Same for runs without approval (bypass, opt-out skip).
2. **Keen 4 adoption.** Keen 4 stops injecting history into packages. Guardian declares its own: `guardian.keen.history.routes` / `.mcp` (strict booleans, default true: Guardian's surfaces are authenticated or staff), `Keen::historyRoutes('guardian')` inside Guardian's route group, `Keen::historyTools('guardian')` in `GuardianServer::createContext()`. Require `refactor-circus/keen ^4.0`.
3. **Redaction.** `AuditHooks::redact()` is gone in Keen 4: `redactFor()` per model, on the model whose fields they are; `redactEverywhere()` only for exact dotted paths that cross subjects (none found).
4. **Stray-request guard** in every test case's base, not only the Feature and OAuth suites.
5. **Housekeeping.** `ResourceBindings::prune()` was never run: schedule it. Passport's authorize controller takes its guard in its constructor: document how that behaves under Octane.

Out: the Atrium staff Approvals screen (stays drafted in the approvals spec's `drafts/`, waiting on an Atrium fixture change in progress elsewhere); Roster/Impex Keen 4 adoption (their own specs).

## Decisions

All decided during build, pending owner review:

- **D-1 Outcome record.** The outcome is an approval trail entry (`completed` or `work_failed`, the latter with the exception's class only, never its message) and the approval's `end_reason` (`completed` / `work_failed`). No new columns: `end_reason` already says why an approval ended, and the trail is the record.
- **D-2 Recording never masks the work.** If recording the outcome itself fails, the gate reports that error (`report()`) and still returns the work's result, or rethrows the work's own exception.
- **D-3 No transaction guard.** `run()` does not refuse to run inside a caller's transaction (test suites wrap every test in one); the README states the guarantee instead: Guardian runs no transaction around the work, so call `run()` outside your transactions and wrap your own DB work in yours.
- **D-4 Bypass and skip follow the same three steps** (record the bypassed/skipped approval, run, record the outcome).
- **D-5 Redaction follows `$hidden`.** Each model's redacted fields are the secret columns it already hides, plus `credential_id` on passkeys; nothing needs `redactEverywhere()`.
- **D-6 Pruning.** A `guardian:prune-oauth-resources` command, scheduled daily while `guardian.oauth.enabled` and `guardian.oauth.prune.schedule` (default true) are strictly true.
- **D-7 Local dependency linking.** Keen 4 and Keystone's latest are linked from their job worktrees through a gitignored local manifest; `bin/composer-local.php` must stay byte-for-byte Keen's (`PackageWiringTest`), so it is not changed here.

## Context

- Keen 4 `UPGRADE.md` "Upgrading to 4.0 from 3.x" (worktree `Keen--2026-12-18-1750-history-is-opt-in-per-package`).
- BoxOffice v0.1 calls `Approvals::run()` around Adyen calls: the motivating caller.
- Roster and Impex `main` still require `keen ^3.0` and Roster calls `redact()`: local installs alias Keen 4 as 3.99 until they adopt it.

## Standards

| Key | Why |
| --- | --- |
| actions/actions-events | Consume and record-outcome are separate actions, each with its own transaction and event pair |
| architecture/configuration | New `keen` section and `oauth.prune` keys with banners and strict booleans |
| architecture/service-providers | History route/tool registration, redaction and the scheduled prune live in providers |
| data/data-objects | `RecordApprovalOutcomeData` |
| testing/test-layers | Feature tests through the gate; stray-request guard in the test base |
| testing/arch-tests | Parity exception for the gate-only action |
