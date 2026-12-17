# API verification report

## Current state (honest)

Neither application ships a public REST API. The ERP exposes internal JSON
endpoints (e.g. notifications polling, push subscription registration) that
are CSRF-protected, session-authenticated, and tenant-scoped; they are not
versioned public APIs and are not documented as such.

## What this session verified

- All browser-driven requests during QA (hundreds across 20 sessions)
  produced zero unexpected failed network requests and zero HTTP >= 400
  responses — the internal JSON endpoints behave under real usage.
- Tenant scoping applies to the models behind the JSON endpoints
  (defense-in-depth trait), so a leaked endpoint cannot return another
  school's rows.

## What was deliberately NOT built

A versioned public API, OpenAPI specification, and token authentication
were considered and **not implemented**: the instruction set requires
preparing architecture "where justified" and forbids exposing internal
functionality unnecessarily. There is no owner-approved consumer (mobile
app or third-party integration) yet, so the priority was tenant-safety of
the existing surface, not new API surface.

## Ready-for-API foundations already in place

- Session auth + role middleware + policies.
- Tenant binding + model scopes (the hard part of API tenancy).
- Consistent JSON error handling via Laravel exception rendering.
- Rate limiting infrastructure from the security phases (root app
  rate-limit tables + middleware).

When the owner approves a real API consumer, the remaining work is: version
prefix, Sanctum/token auth, API resources, OpenAPI doc, and an integration
test suite — scoped and listed here so it is not silently skipped.
