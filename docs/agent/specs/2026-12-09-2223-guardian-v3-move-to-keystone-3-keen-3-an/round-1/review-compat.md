VERDICT: PASS

Compat review of the whole diff against main. The breaks (Keystone/Keen ^3.0, Keen required, Roster ^3.0, registerCortex() removed, history served by Keen, routes.middleware must be a list) are the spec's intended 3.0 breaks, decided in D-001 to D-003 and listed in CHANGELOG/UPGRADE. Config keys and defaults for audit and cortex are unchanged, the DB schema is untouched, the role store is untouched, and no src class or method was removed. Guest password routes stay open through Package::routeMiddleware(). No findings.
