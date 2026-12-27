# SovereignStack-LMS — Security

## Supported Versions

| Version | Supported | Notes |
|---|---|---|
| `main` (current) | Yes | Active development; security fixes applied here |
| Older releases | No | Standalone LMS extracts from DGLab; no long-term support for historical snapshots |

---

## Reporting a Vulnerability

**Do not disclose security vulnerabilities publicly.**

Report security issues to the project maintainer through the repository contact (GitHub Issues or repository contact information). Include:

- A clear description of the vulnerability
- Steps to reproduce
- Potential impact
- Affected versions/components
- Suggested mitigation, if any

All reports will be acknowledged and investigated promptly. Security researchers who follow responsible disclosure will be credited in release notes or release notes adjacent to the fix, unless they prefer to remain anonymous.

## Security Model

- **Authentication:** Symfony form login with email/password, CSRF protection, session throttling (5 attempts / 15 minutes), session revocation on inactivity/change/expiry.
- **Session security:** `HttpOnly`, `SameSite=Lax` cookie session. No JWT/bearer tokens; no client-side routing for auth/admin/token routes.
- **Session revocation:** `SessionSecuritySubscriber` revokes inactive/changed/expired sessions. MPA requests redirect to `/login`; `/spa-api/` requests return `401 application/problem+json` with `X-Auth-Redirect: /login`.
- **CSRF protection:** MPA forms use Symfony CSRF tokens; `/spa-api/` mutations require `X-CSRF-Token` with token ID `spa_api`.
- **Same-origin assurance:** `/spa-api/` mutating requests require `Sec-Fetch-Site: same-origin` (or matching `Origin` when absent) and reject with 403 otherwise.
- **Content-Type:** `/spa-api/` mutations require `application/json`; 415 otherwise.
- **No CORS:** `/spa-api/` is same-origin only.
- **Cache control:** Authenticated HTML and all `/spa-api/` responses get `Cache-Control: no-store, private` and `Vary: Cookie`.
- **Security headers:** Strict CSP, `Referrer-Policy: strict-origin-when-cross-origin`, `nosniff`, `DENY`. `/reset-password*` and `/verify/email*` use `Referrer-Policy: no-referrer`.
- **CSRF tokens:** Never log, log to browser storage, or expose CSRF tokens outside the request/session context.
- **Problem details:** RFC 7807 `application/problem+json`; no internal details (stack traces, SQL, DSN, file paths) are returned to clients.

## Permissions

- Role-based access control with seeded roles: `ROLE_USER`, `ROLE_LMS_LEARNER`, `ROLE_LMS_INSTRUCTOR`, `ROLE_LMS_ADMIN` (mapped to platform:admin / lms:admin / lms:instructor / lms:learner).
- Organisation-scoped roles and permissions are granted only while an active membership exists; ending membership removes those grants immediately.
- Course instructor assignments remain independent course-level grants.
- Service-level checks always enforce permissions and tenant membership server-side; client-side permission flags are UX hints only.

## Data Handling

- Lesson HTML is sanitized on write via `Service/Course/SymfonyHtmlSanitizer`; never trust HTML from the browser.
- Audit log writes inside services are inside DB transactions (`AuditTransactionRulesTest`).
- Mail sending is confined to `Service/Support`.
- Application/model exceptions produce RFC 7807 `application/problem+json` via `ProblemResponseListener`; correlation IDs attach to requests/responses.
- File storage writes stay inside services; file uploads are not yet a user-facing UI feature.

## Disclosure Policy

Security advisories will be published in release notes or a security advisory document once a fix is released. Reporters will be notified before public disclosure when possible, and reasonable time will be given to remediate.
