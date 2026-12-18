# Tasks: Approvals transaction, Keen 4 adoption, redaction

## Group 1: Approval transaction redesign
depends on: none
files: src/Domains/Approval/Actions/ConsumeApprovalAction.php, src/Domains/Approval/Actions/CompleteWithoutApprovalAction.php, src/Domains/Approval/Actions/RecordApprovalOutcomeAction.php, src/Domains/Approval/Data/RecordApprovalOutcomeData.php, src/Domains/Approval/Data/ApprovalOutcome.php, src/Domains/Approval/Events/ApprovalOutcomeRecordingActionEvent.php, src/Domains/Approval/Events/ApprovalOutcomeRecordedActionEvent.php, src/Domains/Approval/Enums/ApprovalEventType.php, src/Domains/Approval/Services/ApprovalGate.php, src/Domains/Approval/Approvals.php, tests/Feature/Approval/GateTest.php, tests/Feature/Approval/RunOutcomeTest.php, tests/Feature/Approval/BypassAndOptOutTest.php, tests/Pest.php
criteria: 1, 2, 3, 4, 5, 6, 7, 8, 9

- [ ] 1.1 Write tests: consume committed before work, no Guardian transaction around work, completed/work_failed outcome, external side effect + DB failure not replayed, concurrent use refused, host's own transaction, bypass/skip, recording failure reported
- [ ] 1.2 Split consume / run / record outcome; add RecordApprovalOutcomeAction, data, events, trail types; parity exception
- [ ] 1.3 Run composer test:unit; all green

## Group 2: Keen 4 adoption and redaction
depends on: 1
files: composer.json, config/guardian.php, src/Domains/SecurityEvent/routes.php, src/Mcp/GuardianServer.php, src/Domains/TwoFactor/TwoFactorServiceProvider.php, src/Domains/Approval/ApprovalServiceProvider.php, tests/Feature/KeenTest.php, tests/Feature/ConfigTest.php, tests/Feature/ComposerTest.php
criteria: 11, 12, 13, 14, 15, 16, 17

- [ ] 2.1 Write tests: history route and tool follow the flags; per-model redaction keeps secrets out of approvals' and destinations' audit entries
- [ ] 2.2 Require keen ^4.0, add the `keen` config section, register the route and tool, switch to redactFor()
- [ ] 2.3 Run composer test:unit; all green

## Group 3: Housekeeping, docs and generated files
depends on: 2
files: tests/TestCase.php, tests/StandaloneTestCase.php, tests/Pest.php, tests/Feature/PackageWiringTest.php, src/Domains/OAuth/Console/PruneOAuthResourcesCommand.php, src/Domains/OAuth/OAuthServiceProvider.php, config/guardian.php, tests/Feature/OAuth/PruneOAuthResourcesTest.php, README.md, CHANGELOG.md, UPGRADE.md, AGENTS.md, resources/boost/skills/guardian/SKILL.md, openapi.json, client/, dist/atrium/, docs/agent/standards-feedback.md
criteria: 10, 18, 19, 20, 21

- [ ] 3.1 Write tests: stray requests refused in every suite; prune command and schedule
- [ ] 3.2 Move the stray-request guard into the test bases; add the prune command and schedule; docs; regenerate OpenAPI, client and Atrium build
- [ ] 3.3 Run composer test; all green
