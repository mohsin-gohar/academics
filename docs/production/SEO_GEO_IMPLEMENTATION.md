# SEO & GEO Implementation — Academics School Management System

## Phase 7 — Technical SEO

### Public Pages Identified

The following pages are genuinely public and indexable:

| Page | URL | Purpose |
|------|-----|---------|
| Homepage | `/index.php` | Platform overview, features, pricing, sign-up |
| School Directory | `/public/index.php` | List of active schools |
| Public Events | `/public_events.php` | Public academic calendar (per school) |
| Contact | `/contact.php` | Contact form |
| School Registration | `/register.php` | Register a new school |
| Per-School Portal | `/public/school.php?code={CODE}` | Individual school homepage |

### Private Pages (Noindex)

All authenticated pages are excluded from indexing via `robots.txt` and `meta robots=noindex`:

- `/admin/*`, `/super-admin/*`, `/school-admin/*` — Administration
- `/auth/*` — Login, register, password reset
- `/dashboard.php` — User dashboard
- `/profile.php` — User profile
- `/students/*`, `/teachers/*`, `/courses/*`, `/tasks/*`, etc. — Academic modules
- `/ajax/*`, `/storage/*`, `/config/*`, `/includes/*`, `/database/*`, `/tests/*` — Internal

### Robots.txt

`robots.txt` disallows all private paths and allows only public pages. References `sitemap.xml`.

### Sitemap.xml

`sitemap.xml` lists all public URLs. It is a template containing `{APP_DOMAIN}`; the domain is rendered at deployment by `scripts/configure_public_domain.php` from the owner-provided `APP_DOMAIN` (GitHub repository variable or environment). The deploy workflow refuses to publish while the placeholder remains. No production domain is hardcoded in the repository.

### Public resource access

`.htaccess` denies private `.md`/`.txt`/`.sql`/`.log`/`.env` files but explicitly allows `robots.txt`, `llms.txt` and `index.md`. `scripts/` is denied (the domain renderer and deployment manifest are CLI-only).

### Meta Tags (header.php)

All public pages include:
- Unique `<title>` with `APP_NAME` suffix
- `<meta name="description">`
- `<link rel="canonical">`
- Open Graph: `og:type`, `og:site_name`, `og:title`, `og:description`, `og:url`, `og:image`
- Twitter Card: `twitter:card`, `twitter:title`, `twitter:description`
- JSON-LD structured data: `Organization` + `WebSite` with `SearchAction`

Private pages receive `<meta name="robots" content="noindex, nofollow">`.

### Structured Data

- `Organization`: name, url, logo
- `WebSite`: name, url, potentialAction (site search)
- No `EducationalOrganization` or `School` schema added (would require verified school data — avoids fake/misleading structured data)
- No fake reviews, ratings, or business addresses

### Canonical URLs

Canonical URLs are built dynamically from `HTTP_HOST` + `REQUEST_URI`, preventing duplicate content issues.

## Phase 8 — GEO / AEO (Generative Engine Optimization)

### llms.txt

Created at `/llms.txt` — AI-readable summary of:
- Organization description
- Public pages and URLs
- Feature list (truthful, no invented claims)
- Authentication boundaries
- Privacy statement (no student data on public pages)
- Contact information

### index.md

Created at `/index.md` — AI-readable documentation covering:
- What Academics does (feature list)
- Role definitions
- Public information boundaries
- Privacy statement
- Contact

### AI Crawler Boundaries

- No private APIs, internal endpoints, or admin routes exposed
- No student, teacher, or parent personal data included
- No authentication information leaked
- No false claims about certifications, customers, or capabilities

## Search Engine Verification (Pending Owner Action)

- Submit sitemap to Google Search Console
- Submit sitemap to Bing Webmaster Tools
- Verify domain ownership (manual — requires DNS TXT or HTML file)
- Monitor indexing errors in Search Console
- No indexing claims made without actual evidence
