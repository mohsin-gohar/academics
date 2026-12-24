# Academics staged Clerk and Cloudflare release

## Authentication boundary

This change adds a **disabled-by-default, opt-in authentication connection**, not a replacement for the existing Laravel accounts. A verified local user ID, current school, role, permissions, suspension and session version remain authoritative. No automatic linking by email, privilege from Clerk metadata, or self-signup to an ERP account. An existing ERP user connects explicitly using their current ERP password and a verified matching primary Clerk email. A previously linked subject cannot be reassigned to another ERP account, including after revocation; a reviewed identity migration is required. Keep existing local sign-in during staging and until a separate rollout and recovery decision.

The SDK verifies a signed session token (RS256, session category, expiry, issuer, authorized origin, not-before and issue times). Staff Clerk sign-in additionally requires a verified second factor. Only an active provider session bound to the exact linked subject can establish a local session. The provider session is checked on protected requests and each provider session can establish at most one ERP login; link proof consumes its provider session as well. Revoking the connection, disabling a local user, role/school changes, provider logout/revocation, an expired session or an unavailable provider invalidates access. Local logout always clears the Laravel session, attempts to revoke that specific Clerk session, and blocks local exchange reuse. No raw JWT or password is stored in the mapping or audit log. Provider subject and session grants are retained for identity provenance and replay protection; review a safe retention plan after real load testing.

## Dedicated app/keys

An independent Academics ERP development application exists in the connected Clerk workspace. Restricted sign-up and required MFA (authenticator and backup codes) were enabled in development and read back. Do not reuse a different project's application, credentials or production instance. This does not configure a production instance or import users. A separate explicitly designated demo identity is required for actual provider QA.

In a private staging environment, after reviewing the new migration, provision:

- CLERK_ENABLED=true only for a configured, isolated test environment.
- CLERK_PUBLISHABLE_KEY and CLERK_SECRET_KEY from the **same** intended Clerk instance, never committed. The publishable key is sent only to the specific auth screen.
- CLERK_ISSUER exact HTTPS issuer, CLERK_AUTHORIZED_ORIGIN exact ERP origin matching APP_URL.
- CLERK_JWT_KEY the instance's current RSA public PEM key (2,048+ bits), kept synchronized with Clerk signing-key rotation. Do not substitute a secret key for the public key. Rotation requires a staged verifier update before key changes.
- CLERK_REQUIRE_STAFF_MFA=true. Production readiness requires production keys, HTTPS, non-development issuer and staff MFA policy.

Build with npm ci / npm run build, release the generated manifest, app assets and separate Clerk entry. Clerk's separate JavaScript bundle is relatively large; it is loaded only on the opt-in sign-in/connect page, not ordinary ERP pages. The normal Laravel login should still work when the provider is disabled. Use private secret configuration, not chat, Git, or deployment ZIPs. Verify the actual provider sign-in, MFA, correct/mismatched origin, link/unlink, fresh-session login, logout, revocation, school suspension and cross-school role tests on approved staging before any live cutover. Official references: https://clerk.com/docs/guides/sessions/manual-jwt-verification and https://clerk.com/docs/guides/development/deployment/production .

## Cloudflare and hosting

The previously supplied Academics temporary Hostinger site returns the Academics homepage, but its provider-owned temporary DNS cannot be managed as an Academics zone by the customer. A verified owned domain and exact corresponding Hostinger site are prerequisites; never repoint another project's zone. Before a real DNS change, preserve email and verification records, export existing DNS/rollback details and verify a matching valid Hostinger origin TLS certificate. Configure Cloudflare Full (strict) for the ERP hostname; review every Clerk CNAME individually and use DNS only where the Clerk verification process requires it. Bypass caching for dynamic Laravel routes, auth, dashboards, cookies and Authorization-bearing requests. Laravel web responses now send private, no-store and Vary Cookie/Authorization; only immutable, content-hashed public assets should be cached. No actual Cloudflare account change was made for Academics.

Production release requires real MySQL staging migrations and reconciliation, verified private backup/restore, exact current site document root/runtime and asset provenance, SMTP, tested rollback and explicit authorization for destructive overwrite. Do not apply Laravel migrations to the legacy schema or replace the live app until those prerequisites are satisfied. Do not import real documents, credentials, or student records for tests.

## Candidate verification

Starting exact SHA 89302a5485b444d13cd15bfc9927cada2457ae56. Fresh isolated suite **106 tests, 930 assertions**, zero failures/errors/skips (57 historical PHPUnit metadata deprecations). PHP 8.4.27 SQLite, 200 PHP lint checks, Vite production build, routes/view cache, Composer and npm audits pass (zero advisories). Official Clerk PHP SDK v3.1 and JS SDK v6.50.6 installed with lockfiles. Authentication tests actually exercise the SDK signature verification using generated synthetic RSA keys; HTTP provider session/user endpoints are **mocked**, not actual Clerk service sign-in. Tests cover malformed token, wrong issuer, origin/absent origin, expired/future, template/impersonation, unlinked user, replay, staff factor, same-email cross-school account binding denial, revoked provider session, provider outage, local suspension/deactivation/school changes, privilege claims ignored, password fallback, disconnect, rate limit, and no-store response headers.

Fresh actual Chromium with Clerk deliberately disabled: 11 role logins, 152 internal links, 8 public pages, 3 mobile checks and 3 existing actions, no remote requests or page errors. Existing authentication remains intact.

Production Clerk integration, actual provider E2E, Cloudflare DNS, Hostinger deployment, real MySQL, SMTP and legacy record mapping remain **not verified**. No live credentials, production changes, or actual data transfers performed.
