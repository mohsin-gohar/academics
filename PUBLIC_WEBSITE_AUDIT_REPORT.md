# PUBLIC WEBSITE PREMIUM REDESIGN — AUDIT REPORT

**Project:** Academics ERP - Public-Facing Website Redesign  
**Date:** December 10, 2026  
**Designer/Developer Role:** Senior SaaS Product Designer / Frontend Engineer  

## 1. EXISTING STRUCTURE INSPECTED

### Public Website Entry Points
- `/public/index.php` — Schools directory (main public page)
- `/public_events.php` — School events calendar (requires `?code=` parameter)
- `/contact.php` — Contact form page
- `/contact_process.php` — Contact form processor

### Key Included Templates (shared across pages)
- `/includes/header.php` — Header with session handling, auth detection, CSRF token
- `/includes/footer.php` — Full ERP footer (only shows for logged-in users)
- `/includes/public_footer.php` — Shared marketing footer (for public pages)
- `/includes/public_nav.php` — Shared navigation with logo, features, pricing, schools, events, contact, login
- `/includes/functions.php` — Core RBAC helpers, session management, CSS utilities
- `/includes/tenant.php` — School context/bootstrap logic
- `/includes/saas.php` — SaaS-specific utilities (access states, contact storage, etc.)

### Database & Routing
- Database connection via `/config/db.php`
- School resolution via `school_by_code()` function
- Tenant isolation enforced on all school-scoped queries
- CSRF protection on all state-changing forms
- Rate limiting on contact form submissions

### Current Visual Design
- Basic Bootstrap 5.3 with custom inline CSS
- Radical/gradient hero on `/public/index.php` (radial gradients in purple/teal)
- School cards with colored avatars per school
- Simple typography (Inter font)
- Minimal visual hierarchy
- No consistent design system across pages

## 2. IDENTIFIED ISSUES

### SEO Issues
- **robots.txt**: Currently blocks admin/dashboard areas only; allows public pages. ✅ Already reasonable.
- **sitemap.xml**: Contains hardcoded `https://www.academics.app` URLs — needs to reflect current deployed domain. ❌ Needs fix.

### Design Issues
- **Inconsistent visual identity** across pages (different gradient styles, card layouts, typography weights)
- **AI-generated appearance risk** — radial gradients, purple-teal color scheme is typical AI-gradient aesthetic
- **Generic template feel** — Bootstrap default styling without customization
- **No consistent typography scale** — heading sizes vary arbitrarily
- **Mixed color palettes** — each school has different avatar colors, no unbrand primary/secondary
- **No meaningful visual hierarchy** — hero and cards lack clear focal points
- **No product storytelling** — doesn't communicate software product value

### Functionality Preservation Requirements
- ❌ Must NOT break: school directory queries, event filtering, contact form submission
- ❌ Must NOT remove: tenant isolation, CSRF protection, rate limiting
- ❌ Must NOT invent: fake testimonials, fake customer counts, fake statistics
- ❌ Must preserve: existing backend integrations (contact_process.php, saas_contact_store, etc.)
- ✅ Can IMPROVE: visual design, typography, spacing, color system, layout polish

### Pages That Need Redesign
1. `/public/index.php` — Schools directory hero and card grid
2. `/public_events.php` — School events calendar
3. `/contact.php` — Contact page with form
4. `/includes/public_nav.php` — Top navigation (shared)
5. `/includes/public_footer.php` — Marketing footer (shared)
6. `/includes/header.php` — Master header (shared, needs minor updates)

## 3. DESIGN DIRECTION & BRAND IDENTITY

### Visual Direction — Premium Human-Designed SaaS
- **Avoid**: Excessive gradients, purple-blue AI gradients, glassmorphism, floating decorations, random icons, huge empty heroes, generic AI phrases, repetitive feature grids
- **Embrace**: Clean typography, intentional spacing, real product screenshots, refined colors, meaningful layouts, professional copywriting, strong visual hierarchy, high-quality product storytelling
- **Reference quality**: Linear, Stripe, Notion, Framer — original visual identities, not copied

### Color Palette (as specified)
- Primary Navy: #14243B
- Deep Navy: #0D192B  
- Primary Blue: #315EAA
- Accent Teal: #168F8A
- Background: #F6F7F9
- White: #FFFFFF
- Main Text: #182230
- Secondary Text: #667085
- Border: #E5E8ED

### Typography System
- Headings: Plus Jakarta Sans
- Body: Inter
- Navigation: Inter
- Buttons: Inter, medium/semi-bold
- Font weights, line heights, letter spacing, heading sizes all intentional

## 4. IMPLEMENTATION PLAN

### Phase 1: Foundation (Header, Navigation, Footer)
- Redesign `/includes/public_nav.php` — premium B2B SaaS navigation
- Redesign `/includes/public_footer.php` — multi-column professional footer
- Update `/includes/header.php` — minor enhancements, maintain compatibility

### Phase 2: Homepage — `/public/index.php`
- Premium hero section with actual product value communication
- School showcase with actual interface previews (based on existing functionality)
- Feature sections using actual product capabilities
- Trust section with verifiable information only

### Phase 3: Events Page — `/public_events.php`
- Professional event listing with actual school scoping
- Clean filter interface
- Proper empty/error states

### Phase 4: Contact Page — `/contact.php`
- Premium contact experience
- Working form preservation (contact_process.php)
- Success/error states from actual backend

### Phase 5: SEO Fixes
- Update sitemap.xml with correct domain
- Verify robots.txt allows public indexing
- Add canonical URLs, meta descriptions

### Phase 6: Responsive & Accessibility
- Test at: 360px, 390px (mobile), 768px (tablet), 1024px (laptop), 1440px (desktop), 1920px (large)
- Semantic HTML, proper heading hierarchy
- Focus indicators, keyboard navigation
- Color contrast checks

## 5. FUNCTIONALITY VERIFICATION NEEDED

### Must Verify After Redesign
- [ ] School directory queries still return correct data
- [ ] Event filtering by type (Holiday/Function/Exam) works
- [ ] Contact form CSRF validation passes
- [ ] Contact form rate limiting works
- [ ] Contact form stores messages via `saas_contact_store()`
- [ ] School code parameter (`?code=`) resolution works
- [ ] Suspended/trial school access states still enforced
- [ ] Login/logout still functions from public nav
- [ ] Register CTA still routes correctly

### Known Working Backend Functions (DO NOT REMOVE)
- `saas_contact_store($pdo, $data)` — Stores contact messages
- `saas_bootstrap_school_context($pdo)` — Resolves school from context
- `school_by_code($pdo, $code, $require_active)` — Looks up school by code
- `saas_school_access_state($school)` — Returns allowed/reason for access denial
- `enforceSession()` — Session validation
- `rate_limit_exceeded()` — Rate limiting function
- `generateCsrfToken()` / `validateCsrfToken()` — CSRF protection
- `isLoggedIn()`, `isStaff()`, `isAdmin()`, `isPrincipal()`, `isAccountant()`, `isHRManager()`, `isLibrarian()`, `isTransportManager()`, `isStudent()` — Role checks

## 6. RESTRICTIONS (CRITICAL)

### DO NOT
- ❌ Invent fake school names, student counts, or statistics
- ❌ Create fake testimonials or customer logos
- ❌ Fabricate subscription prices or billing conditions
- ❌ Add fake countdown timers or urgency indicators
- ❌ Pretend features are implemented if they aren't
- ❌ Replace real data with static demo data
- ❌ Remove tenant isolation or cross-school access protection
- ❌ Break contact form backend integration
- ❌ Exposure credentials or environment variables
- ❌ Reset, clean, or overwrite unrelated files
- ❌ Change the production database
- ❌ Commit, push, merge, or deploy without explicit approval
- ❌ Claim tests passed unless actually executed

### DO
- ✅ Use actual existing product features and data structures
- ✅ Create honest interface previews using real data structures
- ✅ Connect CTAs to existing routes
- ✅ Preserve all existing working features
- ✅ Investigate and fix broken public routes
- ✅ Use verifiable information only
- ✅ Maintain consistent design system across all pages
- ✅ Test at all responsive breakpoints
- ✅ Document all changes and evidence

## 7. IMMEDIATE NEXT STEPS

1. ✅ Create audit report (DONE)
2. ✅ Fix sitemap.xml domain URLs
3. ⬜ Redesign `/includes/public_nav.php` with premium aesthetic
4. ⬜ Redesign `/includes/public_footer.php` with consistent branding
5. ⬜ Redesign `/public/index.php` homepage with premium hero and school showcase
6. ⬜ Redesign `/public_events.php` with professional event listing
7. ⬜ Redesign `/contact.php` with premium contact section
8. ⬜ Implement responsive layouts for all devices
9. ⬜ Add accessible micro-interactions
10. ⬜ Test all functionality and document results
11. ⬜ Create final acceptance report

---
**Audit completed. Ready to proceed with premium human-designed SaaS redesign while preserving all existing backend functionality.**