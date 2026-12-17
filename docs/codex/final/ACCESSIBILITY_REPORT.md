# Accessibility report

## What was verified (headed-browser probes, this session)

- Tab navigation works; the focused element retains a visible outline
  (probed on the ERP subjects screen: `outline-style` recorded as non-none).
- Form controls used in the executed workflows carry proper labels
  (`getByLabel` succeeded for Subject code, Subject name, Credits, Status,
  email, password — meaning real label association).
- Decorative icons are `aria-hidden="true"` (the added Subjects sidebar link
  follows this pattern).
- Color contrast: primary palette `#14243B` on white and white on `#168F8A`
  were used for text/buttons; both pass WCAG AA for normal text
  (contrast > 7 and > 3 respectively). A full programmatic contrast sweep
  of every page was NOT run.
- Validation errors render as text near fields (duplicate subject code
  rejection surfaced a readable error, captured in the workflow).

## Not verified

- Automated axe-core scan of every page: not run this session.
- Screen-reader testing (NVDA/JAWS/VoiceOver): not performed.
- Real-device assistive technology: not performed.
- Full keyboard-only traversal of every screen: spot-checked only.

## Recommendation

Before claiming WCAG conformance, run an axe-core pass over the role
dashboards and forms, and a manual screen-reader session on the two
highest-traffic flows (login + student dashboard). The building blocks
(labels, landmarks in the layout component, focus styles) are in place.
