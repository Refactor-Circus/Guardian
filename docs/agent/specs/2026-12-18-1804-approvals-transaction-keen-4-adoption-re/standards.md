# Standards for Approvals transaction, Keen 4 adoption, redaction

| Standard | File | Source | Why it applies |
| --- | --- | --- | --- |
| actions/actions-events | vendor/refactor-circus/standards/standards/actions/actions-events.md | refactor-circus/standards@dev-main | Consume and RecordApprovalOutcome are separate actions with their own transaction and event pair; the work runs between them |
| architecture/configuration | vendor/refactor-circus/standards/standards/architecture/configuration.md | refactor-circus/standards@dev-main | New `keen` section and `oauth.prune.schedule`, banners, `filter_var` booleans |
| architecture/service-providers | vendor/refactor-circus/standards/standards/architecture/service-providers.md | refactor-circus/standards@dev-main | Redaction, history route, command and schedule wiring with strict `=== true` checks |
| architecture/naming | vendor/refactor-circus/standards/standards/architecture/naming.md | refactor-circus/standards@dev-main | `RecordApprovalOutcomeAction`, `ApprovalOutcomeRecordingActionEvent`, `PruneOAuthResourcesCommand` |
| data/data-objects | vendor/refactor-circus/standards/standards/data/data-objects.md | refactor-circus/standards@dev-main | `RecordApprovalOutcomeData` |
| testing/arch-tests | vendor/refactor-circus/standards/standards/testing/arch-tests.md | refactor-circus/standards@dev-main | Parity exception for the gate-only action; event pairs enforced |
| testing/test-layers | vendor/refactor-circus/standards/standards/testing/test-layers.md | refactor-circus/standards@dev-main | Feature tests through `Approvals::run()`; network guard in the test base |
