# 12 — SEO and GEO Audit

## Root application

| Item | Status | Evidence |
|---|---|---|
| Unique titles/descriptions on public pages | PARTIAL | `$page_title`/`$page_description` set on home, contact, events, directory, per-school page; register is noindex by design |
| Canonical URLs | PARTIAL | Generated from `HTTP_HOST` + `REQUEST_URI` in `includes/header.php:103`, so query strings are included; no canonical on auth pages (noindex instead) |
| Open Graph / Twitter cards | PASS (public pages) | `header.php:108-119` |
| Structured data | PASS | JSON-LD `Organization` + `WebSite` with `SearchAction`, escaped via `json_encode(... JSON_HEX_*)` |
| Private pages noindex | PASS | `noindex, nofollow` for every non-public page |
| robots.txt | PARTIAL | Disallows all private paths; **`Sitemap: /sitemap.xml` is a relative URL**, which the robots standard does not accept (must be absolute) |
| XML sitemap | FAIL | `sitemap.xml` contains the unresolved literal `{APP_DOMAIN}` on every URL |
| HTTPS URLs | PARTIAL | Sitemap hardcodes `https://`; canonical uses the actual scheme |
| Redirect behavior / status codes | NOT TESTED | No live server crawl |
| Duplicate content | PARTIAL RISK | Canonical includes query strings on filtered public pages |
| Meta uniqueness/accuracy | PARTIAL | Defaults shared across pages without `$page_description` |
| Indexing evidence | NOT TESTED | No Search Console/Bing evidence exists |

## Laravel application

- Public layout (`resources/views/public/layout.blade.php`) sets title and meta description only. **No canonical, no Open Graph/Twitter, no robots meta, no JSON-LD.**
- No `robots.txt` or `sitemap.xml` is shipped for the Laravel app (`laravel/public` has only `.htaccess`/`index.php`).
- Private Laravel pages rely on session auth; no crawl directives are defined.
- **MEDIUM:** SEO for the Laravel ERP is essentially unimplemented compared with the root app.

## GEO / AEO

| Asset | Status |
|---|---|
| `llms.txt` | EXISTS, truthful organization/features/privacy content; **NOT SERVED** (blocked by `.htaccess`) |
| `index.md` | EXISTS, truthful; **NOT SERVED** (blocked by `.htaccess`) |
| Public docs/FAQ | Partial marketing copy on the home page; no FAQ structured data |
| Structured data | Organization/WebSite only |
| Fabricated claims | None found in `llms.txt`/`index.md`; README marketing copy is more promotional than the GEO files |
| Private-data exposure to AI crawlers | No student/parent data in the GEO files; private routes are noindex |

**GEO technical correctness:** content is accurate, but delivery fails because Apache denies both files. External discovery (AI crawlers actually ingesting the files) has not been verified and cannot be from the repository.

## Confirmed findings

| Severity | Finding |
|---|---|
| MEDIUM | `sitemap.xml` `{APP_DOMAIN}` placeholder unresolved → invalid sitemap if deployed as-is. |
| MEDIUM | `llms.txt` and `index.md` blocked by root `.htaccess`. |
| MEDIUM | Laravel public pages lack canonical/OG/Twitter/robots/sitemap. |
| LOW | `robots.txt` sitemap directive is relative. |
| LOW | Canonicals include query strings. |

## Verdict

SEO readiness: **PARTIAL**. GEO readiness: **PARTIAL (content correct, delivery blocked)**. No search-engine or AI-crawler indexing claim can be made without external evidence.
