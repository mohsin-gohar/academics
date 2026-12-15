# Owner Decisions Required — Academics School Management System

The following decisions must be made by the project owner before any push to GitHub or production deployment. No assumptions have been made and no application changes depend on these decisions.

## 1. Hosting Provider

**Options:**
- **Hostinger** — intended target per project requirements. Deployment guide at `docs/production/HOSTINGER_DEPLOYMENT.md`. Requires verification of PHP 8.2+, SSH/Composer access (for Laravel), MySQL, and document root configuration.
- **InfinityFree** — current CI FTP deploy target (`.github/workflows/deploy.yml`). Requires secret rotation and target confirmation.

**Decision needed:** Select Hostinger or InfinityFree. Provide deployment credentials/secrets (never commit to repository).

## 2. Credential Rotation Plan

**Finding:** Seeded lab credentials were historically exposed in webroot files (`full_test_output.txt`, `database/seed.sql` comments). These should be treated as compromised.

**Decision needed:** Approve rotation of all seeded/demo passwords at first production setup. Values must never be committed to the repository. Rotation script: `database/create_super_admin.php` for super admin; school admin passwords reset via email verification flow.

## 3. Fee-Structure Module

**Status:** `FeeStructure` model and migration exist but have NO HTTP surface. Invoice creation is ad-hoc (controller creates invoices directly without a fee structure reference). Invoices carry nullable `fee_structure_id`.

**Decision needed:** Confirm ad-hoc invoicing is acceptable for launch, OR schedule the fee-structure management module (UI + HTTP routes + validation + tests).

## 4. Production Domain for SEO

**Finding:** `sitemap.xml` and canonical URLs use `{APP_DOMAIN}` placeholder. This must be replaced with the actual production domain before deployment.

**Decision needed:** Provide the production domain (e.g., `academics.app` or `your-school-platform.com`). Update `sitemap.xml` and `.env` `APP_DOMAIN`/`APP_URL` accordingly.

## 5. Cloudflare Activation and DNS Approval

**Status:** Cloudflare configuration documented at `docs/production/CLOUDFLARE_CONFIGURATION.md` but NOT activated. No DNS or nameserver changes have been made.

**Decision needed:** Approve Cloudflare onboarding (DNS record changes, nameserver update, SSL/TLS mode, WAF rules). Provide domain and Cloudflare account access. Do not activate without explicit approval.

## Git / Push / Deploy Status

- Branch: `repair/wave-1` (unpushed, 13 commits ahead of audit base)
- No push, no deploy, no DNS changes performed
- All changes uncommitted in working tree awaiting owner approval
