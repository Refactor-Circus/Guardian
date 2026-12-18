# References

| Reference | Location | Relevance | Pattern to borrow |
| --- | --- | --- | --- |
| Keen 4 upgrade guide | `../Keen--2026-12-18-1750-history-is-opt-in-per-package/UPGRADE.md` | Steps for packages | Config flags with `filter_var`, `Keen::historyRoutes()` in the routes file, `Keen::historyTools()` spread from `TOOLS` in `createContext()`, `redactFor()` |
| `ConsumeApprovalAction` / `CompleteWithoutApprovalAction` | `src/Domains/Approval/Actions/` | The flawed transaction | The conditional update stays; the work moves out |
| `ApprovalGate::decide()` | `src/Domains/Approval/Services/ApprovalGate.php` | Orchestrates consume and run | Gate returns the approval, runs work, records outcome |
| `ApprovalModel::prunable()` / `SecurityEventModel` | `src/Domains/*/Models` | How Guardian prunes | `model:prune`; side table has no model, so a command |
| Octane `ApplicationGateway::terminate()` | laravel/octane | Flushes route controllers after each request | Documents why Passport's constructor-injected guard is per request under Octane |
