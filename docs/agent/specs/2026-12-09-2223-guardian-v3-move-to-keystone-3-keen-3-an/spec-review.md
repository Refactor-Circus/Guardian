# Spec review

Fallback mode: one reviewer, three lenses in turn (scope, risk, testability). No questions.yml; the two open questions go to the user in the job report.

## Round 1

- Scope: kept the OpenAPI/client version bump (criterion 11) because v2.1 set the precedent and a v3.0.0 release with a 2.1.0 document would be inconsistent; kept the role store explicitly out (criterion 13) since the Keystone authorization contracts are unchanged (empty diff in the Keystone worktree). Moved Roster 3 seam changes to Out of scope.
- Risk: added Design S1 after reading Keen 3's `AuditServiceProvider`: Keystone 2 bound `AuditHooks` and `AuditTrail` for everyone, Keen 3 only in its own provider, so Guardian's default test case (no Keen provider) would hit an unbound `AuditTrail` in `ScimServiceProvider` and an unshared `AuditHooks` in `Labels`. Criterion 4 covers it. Added criterion 7 after finding `Domains/Password/routes.php` reads `routes.middleware` raw: with a non-list value Keystone 3 applies `auth:api` while the file would exclude nothing, locking guests out. Added the `PackageWiringTest`/Keen 3 drift and history-exposure risks.
- Testability: criterion 2 was "nothing under tests/ names ...", which a scan inside the tests would trip on itself; now an arch rule plus a string scan of `src/`, `config/`, `database/`, `workbench/` with named tokens. Criterion 10 now names the `DocsTest` tokens. Criterion 12 now has a `PackageWiringTest` case reading the workflow. Criterion 11's "no other change" moved to a `git diff` check in verify. Criterion 5 gained a concrete redaction case.
