# Remaining owner decisions

These are policy or business decisions that no engineer should invent.
Foundations exist; each item needs a value/ruling from the owner.

| # | Decision | Where it blocks | Current safe state |
| --- | --- | --- | --- |
| 1 | Subscription pricing, plans, trial lengths | Super-admin SaaS screens | Plans exist as neutral seeds (free/basic/premium); no prices are charged anywhere |
| 2 | Payment gateway (if any) | Online fee collection | Payment recording is internal-only; no gateway code is active |
| 3 | Grading formula, passing marks, promotion rules | Results/report cards | Results stored and displayed; formulas remain data-driven, no defaults invented |
| 4 | Fee categories/amounts per school | Finance module | Structures exist; values are per-school data entry |
| 5 | Records retention periods, deletion policy (minors' data) | Backups, activity logs, accounts | Retention infrastructure configurable; no durations preselected |
| 6 | Malware scanner procurement (ClamAV endpoint/VPS) | Upload scanning | Fail-safe: uploads rejected or logged NOT scanned; never marked clean without a scan |
| 7 | Production domain, Cloudflare, DNS, TRUSTED_PROXIES values | Deployment | Env-based config; proxies trusted only when explicitly listed |
| 8 | Public API consumers (mobile app, integrations) | API surface | Internal-only API kept; versioned public API deliberately deferred |
| 9 | Localization scope (languages) | UI text | Infrastructure (config, timezone, date formats) present; translations not invented |
| 10 | Demo/test data policy for any shared deployment | Seeders | Demo seeding locked to local/testing + strong password |
