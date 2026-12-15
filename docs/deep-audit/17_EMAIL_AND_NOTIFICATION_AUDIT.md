# 17 — Email and Notification Audit

## Transports

| App | Implementation | Status |
|---|---|---|
| Root | Native SMTP client (STARTTLS/SMTPS, AUTH LOGIN, TLS peer verification) with `mail()` fallback in `sendAppEmail()` | VERIFIED by source inspection |
| Laravel | Standard Laravel mailer, `.env.example` defaults to `MAIL_MAILER=log` | CONFIGURED, NOT VERIFIED for delivery |

## Flows

| Flow | Root | Laravel |
|---|---|---|
| Password reset email | Implemented, hashed token, absolute APP_URL link | Laravel broker notification |
| New-account setup link | Implemented (`deliverAccountSetupLink`) | Not found (registration logs user in) |
| Email verification | Implemented (school-admin registration) | Not implemented |
| In-app notifications | `notifyUser`/`notifyRole` + notifications table | `Notification` model, paginated inbox |
| Announcements | Root admin module | School-admin module (Laravel) |
| Messaging | School-confined chat | Staff inbox + parent messages |
| Delivery failures | Logged (no secrets), user sees generic message | Laravel logs |
| Retry/queue | None — synchronous send | None (queue configured but unused) |
| Rate limits | Reset: 3/15 min per email hash, 15/15 min per IP; verification resend 3/h | Login only; no email-send throttle beyond password broker |

## SPF / DKIM / DMARC

No DNS records are in the repository. `docs/production/CLOUDFLARE_CONFIGURATION.md` covers
DNS planning, but no SPF/DKIM/DMARC values exist because the sending domain and provider
are not chosen. **STATUS: NOT CONFIGURED (owner-dependent).**

## Privacy

- Reset links are never written to logs or the page (verified in code comments and behavior).
- Email bodies contain the reset/verification link only, no student data.
- Notification titles/messages may contain student names (e.g. leave requests) and are stored in the DB; retention policy undocumented.

## Findings

| Severity | Finding |
|---|---|
| MEDIUM | Synchronous SMTP delivery blocks requests and has no retry; a slow/unreachable SMTP server degrades the UI (root). |
| LOW | No outbound email throttling/queue in either app beyond password reset. |
| INFO | No test email was sent during this audit (no authorization, no credentials). Delivery is unverified. |

## Verdict

Email **code** exists and is reasonably safe; email **delivery** is not verified. SPF/DKIM/DMARC require the production domain and provider.
