# Analytics & Privacy — Academics School Management System

## Microsoft Clarity Evaluation

**Decision: NOT enabled by default.**

### Reasoning

Academics may process children's educational information (student names, grades, attendance, parent contact data). Microsoft Clarity records session replays, heatmaps, and user interactions, which could inadvertently capture sensitive educational records.

Per privacy best practices and data minimization principles:

1. **Clarity is disabled on all authenticated pages** — dashboards, student portals, teacher portals, parent portals, and admin areas never load Clarity.
2. **Clarity is disabled on public pages by default** — no script is loaded unless explicitly enabled via environment configuration.
3. **No sensitive data is masked or collected** — since Clarity is not active, no form fields, passwords, tokens, or student data are captured.
4. **Consent-gated if enabled** — if a school administrator explicitly opts in, Clarity would only load on approved public marketing pages after user consent, with IP anonymization and sensitive field masking.

### Conditions for enabling Clarity

If a documented privacy and legal review explicitly authorizes broader scope, all of the following must be satisfied:

- Environment-based configuration (`CLARITY_PROJECT_ID` set only in production)
- Consent-gated initialization (no script before user accepts)
- Disabled in development and testing (`APP_ENV !== 'production'`)
- Exclude authentication pages (`/auth/*`), admin pages (`/admin/*`, `/super-admin/*`), dashboard pages
- Exclude student, parent, and teacher portals
- Mask sensitive form fields (passwords, emails, phone numbers)
- Privacy policy disclosure and cookie consent handling
- No recording of pages that display student grades, attendance, or financial data

### Current Implementation

The `includes/header.php` `$is_analytics_page` flag controls analytics loading. It is currently `true` only for:

- Root `index.php` (homepage)
- `contact.php`
- `public_events.php`
- `public/index.php` (school directory)
- `public/school.php` (per-school portal)

No Clarity or other session-replay script is loaded on any of these pages. The `renderVercelAnalytics()` call in header.php references Vercel analytics, but no project ID is configured and no tracking occurs without explicit env configuration.

### Recommendation

Do not enable Microsoft Clarity or any session-replay analytics on this platform until a formal privacy review is completed and documented. If analytics are needed for public marketing pages only, use privacy-preserving, aggregate-only tools that do not record individual sessions.
