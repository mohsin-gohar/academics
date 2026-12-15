# 14 — Cloudflare and Edge Security

## Status distinction (important)

| Item | Documented | Configured | Active |
|---|---|---|---|
| DNS records / proxy | Yes (`docs/production/CLOUDFLARE_CONFIGURATION.md`) | No | No |
| SSL/TLS Full (strict), HTTPS redirect, HSTS | Yes | No | No |
| WAF rules | Yes | No | No |
| Rate limiting | Yes | No | No |
| Cache rules | Yes | No | No |
| Origin protection / trusted proxies | Yes | No | No |

No zone file, Terraform, API token or configuration export exists in the repository. The
document is guidance only. No DNS or nameserver change was made during this audit.

## Application-side edge considerations (verified from source)

- **Trusted proxies / real client IP:** neither app configures trusted proxies
  (Laravel has no `TrustProxies` configuration in `bootstrap/app.php`; root reads
  `REMOTE_ADDR` directly). Behind Cloudflare, rate limiting and audit logs would record
  Cloudflare edge IPs unless proxy trust is configured. This is a real integration risk:
  login/registration throttles could become shared across all users.
- **`X-Forwarded-Proto`:** root `startSecureSession()` honors it for Secure cookies, which
  is good behind a TLS-terminating proxy.
- **Cache/privacy:** no cache headers were found protecting authenticated pages at the app
  layer; Cloudflare cache rules must bypass cookies/auth paths. The documented guidance
  covers this, but it is not enforced in code.
- **HSTS:** both apps emit HSTS only over HTTPS (root `.htaccess` `env=HTTPS`, Laravel
  `$request->isSecure()`). Safe.
- **Uploads:** stored on Laravel's private local disk, not web-served; Cloudflare cannot expose them. Good.

## Findings

| Severity | Finding |
|---|---|
| MEDIUM | No trusted-proxy configuration for Cloudflare in either app → incorrect client IPs in rate limits and audit logs once proxied. |
| LOW | Cloudflare protections cannot be claimed as active; documentation ≠ activation. |
| INFO | WAF rules for login/API endpoints and cache bypass rules are documented but unverified. |

## Verdict

Cloudflare readiness: **DOCUMENTED ONLY (not configured, not active)**. Owner approval and DNS access are required. Before activation, configure trusted proxies so throttling keeps working per real client.
