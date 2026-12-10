VERDICT: PASS

Round 2 review of 455c15b. All four round-1 findings are fixed. composer test passes: phpstan, pint and pest (1441 of 1441).

- SyncPermissionsTest: grantsOf() now also excludes keen.% permissions.
- ScimToolsTest and LoginProtectionHttpTest: the catalog expectations include list-guardian-history-tool.
- StandaloneTestCase: tearDown() clears cachedTestMigratorProcessors, a real Testbench property, so there is no rollback without a migrations table.

No findings.
