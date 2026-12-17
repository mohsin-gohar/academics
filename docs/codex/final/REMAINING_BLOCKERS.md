# Remaining blockers

Items that prevent calling the project "fully complete", each with the
unblocking action.

| # | Blocker | Type | Unblocking action |
| --- | --- | --- | --- |
| 1 | Local commits (`0e2385d`, `149f03c`) not pushed; branch not merged | Authorization | Owner says "push" / "merge" — then `git push origin repair/deep-audit-phase-1` and PR to `main` |
| 2 | No deployment performed | Authorization | Owner approval + hosting credentials; artifact is verified and ready |
| 3 | No malware scanner available in the environment | External dependency | Provide a ClamAV endpoint (or accept fail-safe NOT-scanned logging); ERP wires to it via `config/security.php` |
| 4 | Large-scale load test not re-run on current HEAD | Time/environment | Owner-scheduled session with a seeded 100k-student dataset; benchmark dashboards/reports, capture EXPLAIN |
| 5 | Screen-reader and real-device testing not performed | Environment/hardware | Manual pass with NVDA/JAWS + a physical device; building blocks (labels, focus, landmarks) verified programmatically |
| 6 | Full-programmatic contrast/axe sweep not run | Time | Run axe-core over the 20 role dashboards; spot-checks passed |
| 7 | XAMPP MariaDB migration re-run not repeated this session | Isolation rules (XAMPP data dir off-limits; XAMPP MySQL stopped) | Owner grants a disposable MariaDB instance or approves starting XAMPP MySQL read-only |
| 8 | Production secrets/domain | Owner-owned | Supplied at deployment time; never stored in the repo |
