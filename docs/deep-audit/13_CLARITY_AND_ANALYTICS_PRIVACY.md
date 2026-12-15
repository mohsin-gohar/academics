# 13 — Clarity and Analytics Privacy

## Current implementation

- **Microsoft Clarity: NOT IMPLEMENTED.** A repository search for "clarity" across PHP,
  JS, Blade, MD, YAML, JSON and TXT found only marketing copy ("Run your school with clarity")
  in `index.php`. There is no Clarity script, no project ID, no configuration flag.
- **Vercel Web Analytics:** `includes/vercel_analytics.php` renders the Vercel insights
  script only when `VERCEL === '1'`, and `includes/header.php` includes it only on public
  marketing pages (`$is_analytics_page`). It is cookieless and does not run in
  development/testing by default.
- No Google Analytics, Facebook Pixel, session replay or other tracking script was found.

## Expected privacy position vs actual

| Requirement | Status |
|---|---|
| Disabled by default | VERIFIED PASS (absent entirely) |
| Environment-based configuration | VERIFIED (Vercel analytics is env-gated) |
| Consent-gated activation | NOT APPLICABLE for Clarity (absent); Vercel analytics has no consent banner |
| No tracking in development/testing | VERIFIED PASS (requires `VERCEL=1`) |
| No duplicate scripts | VERIFIED PASS |
| No password/token collection | VERIFIED PASS (nothing collects inputs) |
| Sensitive fields masked | N/A |
| Dashboards excluded | VERIFIED PASS (analytics rendered only on public pages) |
| Privacy policy disclosure | PARTIAL: disclosures exist in docs, but no in-app privacy policy page was found in the inspected root/public pages |
| Can it be enabled accidentally? | Clarity cannot be enabled at all; Vercel analytics activates automatically on Vercel deployments without a consent gate |

## Documentation

`docs/production/ANALYTICS_PRIVACY.md` documents the decision not to enable Clarity
because the platform processes minors' educational data. That decision is consistent
with the code.

## Findings

| Severity | Finding |
|---|---|
| LOW | If Vercel Analytics is deployed, it runs on public pages with no consent UI. Cookieless analytics is lower risk, but a consent/notice decision belongs to the owner. |
| LOW | No public privacy policy page or data-retention statement was found in-app. |

## Owner decisions

1. Approve or reject Vercel Analytics on public pages.
2. Approve a privacy policy/notice and contact-message retention period.
3. If Clarity is ever approved, require consent, environment gating, input masking and exclusion of authenticated dashboards (documented expectation).

## Verdict

Analytics privacy readiness: **PASS for the no-tracking default**, with minor consent/notice gaps if Vercel Analytics is used.
