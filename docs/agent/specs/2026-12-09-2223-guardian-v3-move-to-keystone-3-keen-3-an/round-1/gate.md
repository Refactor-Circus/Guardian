VERDICT: CHANGES

## Gate results

- `composer test`: FAILED (phpstan, pint passed; pest 1441 tests, 3 failed, 2 errors).
- `composer lint:check`: passed.
- `composer exec ringside check`: passed.

## Blockers

1. `tests/Feature/Role/SyncPermissionsTest.php:77` (built-in roles on creation): actual permissions now include `keen.entries.record`, `keen.entries.view`, `keen.entries.view-personal-data`, which the test does not expect. Keen is loaded in the base TestCase (D-002) and its abilities are granted to built-in roles. Criterion 13 requires the Role tests to pass unchanged.
2. `tests/Feature/Mcp/ScimToolsTest.php:74`: tool catalog is 52, expected 51. `list-guardian-history-tool` is now in the catalog and the test does not account for it.
3. `tests/Feature/Http/LoginProtectionHttpTest.php:150`: paged tool catalog now contains `list-guardian-history-tool`, which the expected list lacks.
4. `tests/Modes/Standalone/StandaloneTest.php`, both datasets of "a Roster without the seams Guardian uses -> it skips SSO and SCIM": `no such table: migrations`. This follows the StandaloneTestCase change that loads Keen's migrations.

## Criteria mapping

Criteria 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 14 and 16 have changed code or tests in the diff: ComposerTest, PackageWiringTest, ArchTest, KeenTest, PasswordHttpTest, ConfigTest, DocsTest, OpenApiTest, RoleAssignmentLabelsTest, and the Sso/Scim audit tests. They were not individually run to green because the suite fails as above. Criterion 13 is not proven: the SyncPermissions failure is in the Role tests. Criterion 15 fails: `composer test` is red.
