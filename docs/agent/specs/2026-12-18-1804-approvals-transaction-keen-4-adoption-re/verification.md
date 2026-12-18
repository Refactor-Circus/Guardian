# Verification: Approvals transaction, Keen 4 adoption, redaction

Date: 2026-12-18 · Result: PASS

Environment: local install linking Keen 4 (`Keen--2026-12-18-1750-history-is-opt-in-per-package`, as 4.0.0, aliased 3.99.0 for siblings still on `^3.0`) and Keystone (`Keystone--2026-12-18-1414-mcp-schemas-accept-json-objects`). Roster `main` still calls Keen 3's `AuditHooks::redact()`, which Keen 4 removed; the gate ran against a scratch copy of Roster `main` with that one call changed to `redactEverywhere()` (not committed anywhere). Guardian's own code has no Keen 3 call.

| Check | Result | Detail |
| --- | --- | --- |
| Criterion 1: consume in its own transaction, committed before work | pass | `tests/Feature/Approval/RunOutcomeTest.php` "uses the approval, and commits that, before the work runs, outside any transaction of Guardian's"; `ConsumeApprovalAction` |
| Criterion 2: work outside Guardian transactions | pass | RunOutcomeTest "uses the approval, and commits that, before the work runs, ..." (`DB::transactionLevel()` unchanged inside the work) |
| Criterion 3: completed outcome in a second transaction | pass | RunOutcomeTest "records the outcome after the work completes, in its own transaction"; GateTest "keeps a trail and logs approvals and failures, never the code" |
| Criterion 4: failure stays consumed, work_failed, class only, rethrown | pass | GateTest "leaves the approval used when the work fails, recording the failure, and never runs it again"; RunOutcomeTest "keeps a payment provider's call ..." (context `['error' => QueryException::class]`) |
| Criterion 5: external side effect + DB failure, no replay | pass | RunOutcomeTest "keeps a payment provider's call that succeeded before a database failure, and never makes it again" (`Http::assertSentCount(1)` before and after the refused replay) |
| Criterion 6: concurrent use refused | pass | RunOutcomeTest "refuses a second caller using the same approval while the first one's work runs", "lets only one of two racing consumes use the approval" |
| Criterion 7: host's own transaction | pass | RunOutcomeTest "leaves the host's own transaction to the host: its writes roll back, the approval stays used" |
| Criterion 8: bypass/skip same steps | pass | RunOutcomeTest "records a bypass before the work and its outcome after, the same way"; `CompleteWithoutApprovalAction`; BypassAndOptOutTest (skips) |
| Criterion 9: recording failure reported | pass | RunOutcomeTest "reports a failure to record the outcome, and still answers the work's result" |
| Criterion 10: README guarantee | pass | README "Action approvals": "Guardian runs your work outside any transaction of its own." |
| Criterion 11: keen ^4.0 | pass | `tests/Feature/ComposerTest.php` "requires php, Laravel, Keystone ^3.0 and Keen ^4.0, ..."; PackageWiringTest |
| Criterion 12: `keen` config section | pass | ConfigTest "has exactly the documented sections, each under a banner", "says in the keen banner ...", "serves the history on both surfaces by default, as strict booleans from the environment" |
| Criterion 13: history route in Guardian's group, flag | pass | KeenTest "is GET guardian/history, guardian.history.index, behind guardian.routes.middleware", "registers no history route while guardian.keen.history.routes is not true" |
| Criterion 14: history tool, flag, with/without Roster | pass | KeenTest "offers list-guardian-history-tool on GuardianServer once ...", "offers no history tool while guardian.keen.history.mcp is not true", "answers 404 and hides the tool while guardian.audit.enabled is off"; `tests/Modes/Standalone/StandaloneTest.php` "has Keen serve its history without Roster" |
| Criterion 15: history rule | pass | KeenTest "who may read Guardian's history" (5 tests) on Keen 4 |
| Criterion 16: redactFor per model | pass | KeenTest "redacts each model's own secret fields, and none of them everywhere" (7 data sets); no `redact(` call in `src/` |
| Criterion 17: no secrets in audit entries | pass | KeenTest "records two-factor enrolments as Guardian's, holding none of the factors' secrets", "records approvals and verified destinations without their bindings, codes or destinations" |
| Criterion 18: stray-request guard everywhere | pass | `tests/TestCase.php`, `tests/StandaloneTestCase.php` `refreshApplication()`; PackageWiringTest and StandaloneTest "refuses an HTTP call nobody faked, even after booting again" |
| Criterion 19: prune command and schedule | pass | `tests/Modes/OAuth/PruneOAuthResourcesTest.php` (3 tests); PackageWiringTest "schedules no OAuth pruning while the authorization server is off" |
| Criterion 20: Octane note | pass | README "Authorization server": "Under Octane: Passport's authorize controllers ..." |
| Criterion 21: gate, generated files, docs | pass | `composer test` green; `openapi.json`/`client/` regenerated (trail types `completed`, `work_failed`); `dist/atrium` rebuilt; Atrium `typecheck`, `test` (273) and `build` clean, no drift; CHANGELOG, UPGRADE, AGENTS, boost skill updated |
| Tasks | pass | every box ticked |
| Full gate | pass | `composer test`: phpstan 0 errors, pint passed, type coverage 100%, pest 1868 tests (1867 passed, 1 skipped) |
| Standards drift | pass | `vendor/bin/ringside check`: passed |

## Failures

None.

## Notes

- CI on the committed `composer.json` cannot resolve `refactor-circus/keen ^4.0` until Keen 4 is tagged, nor pass until Roster (and Impex for its `keen ^3.0` constraint) adopt Keen 4.
