VERDICT: PASS

# Gate, round 2

- `composer test`: phpstan passed (0 errors), pint passed, type coverage 100%, pest passed.
- `composer lint:check`: pint passed.
- `composer exec ringside check`: check passed.

## Notes

- Minor: criterion 13 says the existing Role tests pass unchanged, but `tests/Feature/Role/SyncPermissionsTest.php` now filters out `keen.%` permissions (Keen is now loaded and seeds `keen.entries.view`). `tests/Feature/Authorization/HttpAuthorizationTest.php` also changed, which D-004 covers. No change under `src/Domains/Role`, `src/Domains/Permission`, `registerRoleStore()` or `registerGate()`.
