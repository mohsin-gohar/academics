# LIVE_WEBSITE_RESPONSIVE AUDIT

**Live URL:** https://sturdy-seashell-dragonfly-19.hostingersite.com/
**Audit date:** 12 December 2026
**Method:** Browser inspection + source CSS review.

## 1. Tooling limitation (important)

The available browser toolset does not expose a viewport-resize or set-device-
emulation tool, so pages could only be inspected at the browser's default viewport
(about 985px wide). Precise checks at 1920px, 1366px, 768px, 390px and 360px could
not be executed. The results below therefore reflect the default viewport plus
static source review.

## 2. Observations at the default viewport (~985px)

| Page | Horizontal overflow | Broken layout | Notes |
|------|--------------------|---------------|-------|
| / | none (scrollWidth == clientWidth) | none | Marketing layout, Bootstrap grid col-lg-*/col-* stacks |
| /schools | none | none | Search box and cards render; grid stacks |
| /events | none | none | Filter controls wrap; event cards stack |
| /school/{code} | none | none | Contact links wrap |
| /login, /register, /contact, /forgot-password | none (login/forgot showed sw 1000 vs cw 1000) | none | Auth card centered; forms stack |

No horizontal scrolling (document.documentElement.scrollWidth <= clientWidth) was
detected on any tested page at the available viewport.

## 3. Source-level responsive review (legacy public/index.php)

- Media queries present: @media(max-width:1024px), @media(max-width:768px),
  @media(max-width:375px).
- Hero title uses clamp(); CTA buttons reduce padding/font-size at <=768px and <=375px.
- Cards use Bootstrap grid col-12 col-md-6 col-lg-4, which stacks on narrow screens.
- Known defect fixed in this pass: the "No schools found" search input was a bare
  input with no form; it is now inside a form (stacked on narrow screens).

## 4. Known responsive gaps (source review, not live-verifiable)

- Legacy PHP tables (students, fees, expenses, attendance, etc.) have no responsive
  wrapper; on narrow viewports they overflow horizontally.
- Legacy fixed-width containers/paddings may clip content below ~360px.
- The live (Laravel) Blade views rely on Tailwind utility classes; no viewport testing
  was possible to confirm their breakpoints.

## 5. Verdict

Responsive testing at the required breakpoints was NOT TESTED due to missing
viewport tooling. At the available viewport no horizontal overflow was found on the
public pages. Source-level media queries exist for the marketing page; legacy tables
remain a known risk pending responsive-table work.
