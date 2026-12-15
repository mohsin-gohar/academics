# Cloudflare Configuration — Academics School Management System

## Status

Cloudflare configuration is **documented but not activated**. No DNS or nameserver changes have been made. This document provides the reference configuration for when the owner decides to onboard the domain to Cloudflare.

## Before activation: trusted proxies

Neither application currently trusts proxy headers. Once traffic is proxied through Cloudflare, PHP will see Cloudflare edge addresses as `REMOTE_ADDR`, which would break per-IP login/registration throttling and pollute audit logs. Configure trusted proxies for Cloudflare's published ranges (Laravel `TrustProxies` middleware and the root app's client-IP handling) **before** enabling the proxy, or keep the origin DNS-only. Cloudflare is not active today.

## DNS Configuration

### Required Records

| Record | Type | Name | Value | Proxy | Notes |
|--------|------|------|-------|-------|-------|
| Apex | A | `@` | Hostinger server IP | DNS-only | Do not proxy if origin IP must be preserved |
| WWW | CNAME | `www` | `@` or Hostinger target | Proxied | |
| Subdomain (SaaS) | A or CNAME | `*` | Hostinger server IP or `@` | DNS-only | Required for school subdomains (`greenvalley.your-domain.com`) |
| MX | MX | `@` | Hostinger mail server | DNS-only | **Never proxy mail records** |
| SPF | TXT | `@` | `v=spf1 mx -all` | DNS-only | |
| DKIM | TXT | `default._domainkey` | Provider DKIM value | DNS-only | |
| DMARC | TXT | `_dmarc` | `v=DMARC1; p=quarantine; rua=mailto:dmarc@your-domain.com` | DNS-only | |

### Subdomain Routing

Each school receives a unique subdomain (e.g., `greenvalley.your-domain.com`). A wildcard DNS record (`*`) is required. On Hostinger shared hosting without wildcard DNS support, use the path fallback: `?school=greenvalley` or `*.localhost` for local development.

## SSL/TLS

### Configuration

- **SSL/TLS encryption mode**: Full (Strict) — requires a valid origin certificate on the Hostinger server
- **HTTPS enforcement**: Enable "Always Use HTTPS" in Cloudflare
- **HSTS**: Enable only after verifying HTTPS is working and rollback procedure is tested. The `.htaccess` already conditionally sets `Strict-Transport-Security` when `env=HTTPS`
- **TLS 1.3**: Enable minimum TLS version 1.2, prefer 1.3

### Origin Certificate

If using Full (Strict), install an Origin CA certificate from Cloudflare on the Hostinger origin server, or use a Let's Encrypt certificate via Hostinger's SSL management.

## WAF Rules

### Protected Endpoints

| Rule | Target | Action |
|------|--------|--------|
| Login rate limit | `/auth/login.php` | Challenge or block after 5 failures/5 min |
| Registration rate limit | `/register.php` | Challenge after 3 submissions/min |
| Password reset rate limit | `/auth/forgot_password.php`, `/auth/reset_password.php` | Challenge after 5 failures/5 min |
| Admin path protection | `/admin/*`, `/super-admin/*` | Challenge for non-admin IPs |
| Sensitive file block | `/.env*`, `/.git/*`, `*.sql`, `*.log`, `*.md`, `*.txt` | Block |
| Storage block | `/storage/*`, `/tests/*`, `/config/*`, `/includes/*` | Block |
| Scratch block | `/scratch/*` | Block |

### Custom WAF Rules

```
(cf.threat_score gt 20 and http.request.uri.path contains "/auth/") → Block
(http.request.uri.path contains "/.env") → Block
(http.request.uri.path contains "/scratch/") → Block
```

## Rate Limiting

| Endpoint | Limit | Period | Action |
|----------|-------|--------|--------|
| `/auth/login.php` | 5 requests | 5 min | Challenge |
| `/register.php` | 3 requests | 1 min | Challenge |
| `/auth/forgot_password.php` | 5 requests | 15 min | Challenge |

## Cache Configuration

### Cache Rules

| Rule | Target | Cache Level | Edge TTL | Browser TTL |
|------|--------|-------------|----------|-------------|
| Static assets | `*.css`, `*.js`, `*.svg`, `*.png`, `*.jpg` | Cache Everything | 1 month | 1 month |
| Public pages | `/index.php`, `/contact.php`, `/public_events.php` | Eligible for Cache | 1 hour | 1 hour |
| Auth pages | `/auth/*` | Bypass | 0 | 0 |
| Dashboard | `/dashboard.php`, `/*/dashboard.php` | Bypass | 0 | 0 |
| API endpoints | `/ajax/*` | Bypass | 0 | 0 |

### Important

- Authenticated pages, dashboards, private APIs, student records, financial records, and personalized responses **must bypass shared caching**
- Never cache pages containing `Set-Cookie` headers or user-specific content

## Origin Protection

- Hide origin IP via Cloudflare proxying (Proxied records)
- Configure Hostinger to accept connections only from Cloudflare IPs (if supported)
- Validate `Host` header at application level
- Use Cloudflare IPs for real client IP restoration (`CF-Connecting-IP` header)

## Rollback Procedure

1. Disable Cloudflare proxying (set records to DNS-only)
2. Revert SSL/TLS to Flexible or Off
3. Remove WAF rules
4. Update DNS to point directly at Hostinger
5. Verify site functionality without Cloudflare

## Not Activated

- No Cloudflare account has been configured
- No nameserver changes have been made
- No origin certificates have been installed
- This document is a reference only
