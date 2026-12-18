# Approvals transaction, Keen 4 adoption, redaction

## Goal

Make `Approvals::run()` safe around external side effects (an approval is used once, whatever the work does), move Guardian onto Keen 4 (Guardian declares its own history route and tool, and scopes its redaction to its models), and close two housekeeping gaps left by the OAuth build.

## Acceptance criteria

### Approval transaction

1. Using an approval is one conditional update (approved, same binding, not expired → consumed) in its own short transaction, committed before the work runs; its `consumed` trail entry is written in that transaction.
2. The protected work runs outside any transaction Guardian opens: inside the work, `DB::transactionLevel()` is what the caller had before `run()`.
3. After the work returns, the approval's `end_reason` is `completed` and its trail gains a `completed` entry, written in a second transaction; `run()` answers the work's result.
4. When the work throws, the approval stays `consumed`, its `end_reason` is `work_failed`, its trail gains a `work_failed` entry holding only the exception's class, and `run()` rethrows the work's exception.
5. An external side effect made by the work survives a database failure after it: the side effect happened once, the approval is consumed with `work_failed`, and calling again with the same approval refuses (`approval_invalid`) without running the work or the side effect again.
6. A second caller using the same approval while the first one's work is running is refused (`approval_invalid`) and its work never runs.
7. A host's own DB work wrapped in its own transaction inside the work rolls back on its own failure while the approval stays consumed.
8. Runs without an approval (staff bypass, holder opt-out) follow the same steps: the `bypassed`/`skipped` record is committed before the work, and the outcome is recorded after it.
9. If recording the outcome fails, the error is reported and the work's result (or its exception) still reaches the caller.
10. The README states the guarantee: Guardian opens no transaction around the work, a failed run is never replayed, and callers wanting DB atomicity wrap their own DB work.

### Keen 4

11. `composer.json` requires `refactor-circus/keen` `^4.0`.
12. `config/guardian.php` has a `keen` section with a banner: `keen.history.routes` and `keen.history.mcp`, booleans coerced with `filter_var`, default true.
13. `GET guardian/history` (`guardian.history.index`, Keen's controller) is registered inside Guardian's route group, behind `guardian.routes.middleware`, while `guardian.keen.history.routes` is true; not registered while it is false.
14. `GuardianServer` offers `list-guardian-history-tool` once while `guardian.keen.history.mcp` is true and Guardian audits, and not while the flag is false or auditing is off; with and without Roster.
15. Guardian's history rule (`Keen::authorizeHistory('guardian', ...)`) still decides who reads it (existing KeenTest cases pass on Keen 4).

### Redaction

16. No `AuditHooks::redact()` call remains; each domain provider calls `redactFor()` per model for that model's secret fields: two-factor methods (`secret`, `destination`), recovery and one-time codes (`code_hash`), passkeys (`public_key`, `credential_id`), approvals (`binding`, `destination`, `destination_hash`), approval codes (`code_hash`), verified destinations (`destination`, `destination_hash`, `code_hash`).
17. Audit entries for two-factor enrolment, approvals and destinations hold none of those values.

### Housekeeping

18. Every test case base prevents stray HTTP requests (`Http::preventStrayRequests()`), in every suite.
19. `php artisan guardian:prune-oauth-resources` deletes `oauth_token_resources` rows whose code or token expired; it is scheduled daily while `guardian.oauth.enabled` and `guardian.oauth.prune.schedule` (default true) are strictly true.
20. The README notes how Passport's authorize controller's constructor-injected guard behaves under Octane.

### Gate

21. `composer test` passes; `openapi.json`, `client/` and `dist/atrium` are regenerated where the API's types changed; docs (README, CHANGELOG, UPGRADE, AGENTS.md, boost skill) describe Keen 4 and the new run semantics.

## Design

- `ConsumeApprovalAction::handle(ApprovalModel, ConsumeApprovalData): ApprovalModel` — the conditional update and `consumed` trail entry in `DB::transaction()`; no closure.
- `CompleteWithoutApprovalAction::handle(Authenticatable, CompleteWithoutApprovalData, ?Authenticatable): ApprovalModel` — creates the bypassed/skipped record and its trail entry; no closure.
- New `RecordApprovalOutcomeAction::handle(ApprovalModel, RecordApprovalOutcomeData): ApprovalModel` with `RecordApprovalOutcomeData(bool $completed, ?string $error = null)`; sets `end_reason` and appends the trail entry (`ApprovalEventType::Completed` / `WorkFailed`) in a transaction; events `ApprovalOutcomeRecordingActionEvent` / `ApprovalOutcomeRecordedActionEvent`. Gate-only: listed in `PARITY_EXCEPTIONS` for HTTP and MCP.
- `ApprovalGate::decide()` returns the consumed/bypassed/skipped `?ApprovalModel` (null when ungated) and no longer takes the work; `run()` calls it, runs the work, and records the outcome (D-2). `ApprovalOutcome` is removed.
- Keen: `guardian.keen.history.*` config; `Keen::historyRoutes('guardian')` at the end of `Domains/SecurityEvent/routes.php` (the security log's routes, loaded in Guardian's group); `GuardianServer::createContext()` builds `[ToolSearch::class => [...tools, ...Keen::historyTools('guardian')]]` from `TOOLS` (filtered without Roster).
- Redaction in `TwoFactorServiceProvider` and `ApprovalServiceProvider` with `redactFor()`.
- `Domains/OAuth/Console/PruneOAuthResourcesCommand` (`guardian:prune-oauth-resources`), registered in console; scheduled through `callAfterResolving(Schedule::class)` in `OAuthServiceProvider`.
- `TestCase::setUp()` and `StandaloneTestCase::setUp()` call `Http::preventStrayRequests()`; `tests/Pest.php` drops its per-suite hooks.

Departures: the gate runs a caller's closure between two Guardian actions, outside any transaction, on purpose (actions/actions-events assumes all of an action's work is DB writes in one transaction) — recorded in `standards-feedback.md`.

## Out of scope

- Atrium staff Approvals screen (draft kept in the approvals spec's `drafts/`).
- Roster's and Impex's Keen 4 adoption.
- A compensating-action API (hosts decide what to do about a `work_failed` approval).

## Risks and open questions

- Keen 4 is not tagged; CI on the committed manifest cannot resolve `^4.0` until it is. Local installs link the Keen worktree and alias it for Roster/Impex.
- Roster `main` still calls `AuditHooks::redact()`; Guardian's suite loads Roster, so it needs a Roster that adopted Keen 4 (or the alias + a Roster build that does) before the gate can be green against Keen 4.
