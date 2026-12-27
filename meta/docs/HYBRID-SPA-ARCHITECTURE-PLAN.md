# Hybrid SPA Transformation Architecture & Security Plan

| Field | Value |
|---|---|
| Document ID | SS-LMS-SPA-ARCH-001 |
| Version | 1.0 — implementation-ready proposal |
| Date | 2026-12-24 |
| Baseline | `main` at `9f0175b` (merge of PR #41, post-MVC/config/UI1 cleanups) |
| Scope | Selective transformation of SovereignStack-LMS into a hybrid MPA + SPA islands architecture where UX improves without weakening security, accessibility, or SStack portability |
| Status | SPA-0 security/HTTP guardrails and SPA-1 learner workspace island implemented; SPA-2–SPA-3 pending; no Course Studio island or client-side router implemented yet |
| Related documents | `meta/docs/SSTACK-MVC-SERVICE-MANIFEST.md`, `meta/docs/PRODUCTION-READINESS-PLAN.md`, `meta/docs/MATERIAL-DESIGN-UI-UX-MIGRATION.md`, `meta/docs/IDENTITY-ORGANISATION.md`, `meta/docs/MOBILE-FIRST-PWA-TRANSFORMATION-PLAN.md` |

---

## Current mobile/PWA proposal

A separate [mobile-first LMS and installable PWA transformation plan](MOBILE-FIRST-PWA-TRANSFORMATION-PLAN.md) now documents small-phone requirements, app-like shell continuity, and a possible installable, shell-only offline layer. It does not replace this approved hybrid MPA + SPA islands architecture or authorize a PWA implementation.

## 1. Executive decision

**Do not convert SovereignStack-LMS into a monolithic client-side SPA.** Instead, adopt a **Selective Hybrid MPA + SPA Islands architecture** using a **Same-Origin Cookie-Backed BFF (`/spa-api/v1/...`)** over the existing framework-neutral `Service/*` layer.

Specifically:

1. **Keep authentication, one-time tokens, account recovery, and platform administration as strict server-rendered MPA routes.** Never place `/login`, `/logout`, `/register`, `/verify/email/{token}`, `/reset-password/**`, `/account/password`, or `/admin/users/**` inside a client-side SPA router or JWT token store.
2. **Transform high-interaction, multi-mutation workspaces into Material Design 3 SPA islands:**
   - **Course Authoring Studio** (`/courses/{courseId}`): replaces 14 separate full-page POST/Redirect/GET forms (metadata, instructor assignment, lifecycle transitions, module/lesson add/reorder/remove, and rich lesson HTML editing) with instant, scroll-preserving state updates.
   - **Learner Player & Progress Workspace** (`/learn/**`, `/enrollments/**`): delivers seamless lesson-to-lesson navigation, progress marking with optimistic-lock conflict handling, and completion without jarring reloads.
   - **Catalogue & Membership Filtering** (`/learn/courses`, `/courses`, `/organisations/{id}/members`): progressive client-assisted search/filtering backed by server-rendered HTML or BFF JSON.
3. **Preserve every server security boundary:**
   - Keep Symfony's `HttpOnly`, `SameSite=Lax`, `Secure=auto` cookie session — **zero JWTs or bearer tokens in `localStorage`/`sessionStorage`**.
   - Keep all 49 existing named routes intact (`RouteParityTest` stays green); SPA islands mount onto those pages and talk to additive `/spa-api/v1/...` BFF endpoints.
   - Fix the **critical SPA security edge cases** already latent in the codebase (notably `SessionSecuritySubscriber` returning `302 /login` to `fetch()`, missing `401` JSON entry points, `Cache-Control: no-store` gaps for shared-browser bfcache, `Sec-Fetch-Site`/`Origin`/`Content-Type` CSRF defenses, and `409 Conflict` handling).

---

## 2. Why a selective hybrid instead of a full SPA

Converting all 49 routes into a monolithic client-side SPA (e.g., React/Vue Router + JWTs) would create net negative security and architectural cost in this codebase:

- **Token theft & auth complexity:** Moving away from Symfony's `HttpOnly` session cookie to browser-stored JWTs exposes credentials to any XSS gadget and forces refresh-token rotation, revocation lists, and custom password-manager workarounds.
- **URL token leakage:** `/verify/email/{token}` and `/reset-password/{token}` carry secret single-use tokens in the URL path. Rendering them inside a client-side SPA router risks leaking tokens into client error trackers, browser history state, or third-party `Referer` headers.
- **SStack reintegration (P5):** `meta/docs/SSTACK-MVC-SERVICE-MANIFEST.md` establishes `Service/*` as the portable seam for the future SStack Application Host, with HTTP/controllers as thin replaceable adapters. Rewriting the whole frontend into a separate decoupled SPA client adds a second routing/validation/state framework that has to be re-hosted later; keeping MPA shell + lightweight M3 islands directly exercises `Service/*` without coupling to an SPA monolith.
- **SSO / LTI 1.3 compatibility (P2/P3):** Planned SAML/OIDC SSO redirects and LTI 1.3 OIDC third-party launches inherently depend on full-document HTTP POST/Redirect flows.

Conversely, **two LMS surfaces suffer real UX friction as pure MPAs** and justify SPA islands:

1. `templates/course/edit.html.twig` has **14 distinct HTML `<form>` elements** (update course, assign instructor, submit/reject/publish/archive/new draft, add module, move module up/down, remove module, add lesson, move lesson up/down, remove lesson, save lesson content). Every reorder or edit currently forces a full-page reload and drops scroll/focus position.
2. `templates/learning/show.html.twig` & `templates/enrollment/show.html.twig` benefit from instant lesson switching, live completion progress updates, and graceful retry/conflict UI when `LearningService::recordLessonProgress` hits an optimistic lock conflict.

---

## 3. Route-by-route boundary matrix (all 49 routes)

Every route from `meta/docs/migration-baseline/routes.csv` is assigned to one of three execution tiers:

| Tier | Routes | Rationale |
|---|---|---|
| **MPA-Strict (never client-routed)** | `app_login`, `app_logout`, `app_register`, `app_verify_email`, `app_request_password_reset`, `app_reset_password`, `app_change_password`, `app_account`, `app_health`, `app_ready` | Credential handling, `login_throttling` (5/15m), CSRF rotation, session regeneration/invalidation, single-use URL token hygiene, WCAG 3.3.8 password-manager support, and probe endpoints. |
| **MPA-Admin (server-rendered; optional progressive confirm/filter only)** | `app_admin_users`, `app_admin_user_show`, `app_admin_user_role_assign`, `app_admin_user_role_revoke`, `app_admin_user_deactivate`, `app_admin_user_reactivate`, `app_admin_suspend_user` | High-privilege global mutations (`ROLE_PLATFORM_ADMIN`), last-admin row locks (`AdminService`), and live session revocation; full-document POST/Redirect keeps privilege audit trails simple and prevents stale admin UI state. |
| **SPA Island — Course Authoring Studio** | `app_course_edit` (shell) + 14 studio mutations (`app_course_update`, `app_course_module_add`, `app_course_module_remove`, `app_course_modules_reorder`, `app_course_lesson_add`, `app_course_lesson_remove`, `app_course_lessons_reorder`, `app_course_lesson_content`, `app_course_submit`, `app_course_reject`, `app_course_publish`, `app_course_archive`, `app_course_new_draft`, `app_course_instructor_assign`) | Eliminates 14 full-page reloads on one complex authoring screen while retaining server HTML forms as graceful fallback or progressive baseline. |
| **SPA Island — Learner Workspace & Player** | `app_learn_courses`, `app_learn_course`, `app_enrollments`, `app_enroll_course`, `app_enrollment_show`, `app_lesson_progress`, `app_complete_enrollment`, `app_cancel_enrollment` | Smooth lesson switching, reading-position preservation, optimistic-lock conflict/retry UX, and live completion status. |
| **MPA + Progressive Enhancement** | `app_dashboard`, `app_courses`, `app_course_new`, `app_organisations`, `app_organisation_create`, `app_organisation_members`, `app_organisation_member_add`, `app_organisation_member_end` | Standard server-rendered M3 pages enhanced with non-blocking client table filtering/sorting or inline form validation where helpful. |

---

## 4. Technical architecture options evaluated

| Option | Description | Verdict |
|---|---|---|
| **A. Symfony UX Turbo + Stimulus (HTML-over-the-wire)** | Server renders Twig fragments/frames via AssetMapper (`symfony/asset-mapper` already in `composer.json`). Minimal JS. | Viable fallback, **but** Turbo Drive intercepts links/forms globally unless opted out (`data-turbo="false"`), risking stale preview-cache flashes on shared computers or `SessionSecuritySubscriber` revocations unless tightly disabled on auth/admin routes. |
| **B. Same-Origin Cookie BFF + Selective M3 ESM Islands** *(Selected)* | Keep Symfony MPA for auth/admin/navigation; mount lightweight dependency-free ES module (or Preact/HTM via AssetMapper) islands **only** inside `/courses/{courseId}` and `/learn/**` + `/enrollments/**`, talking to `/spa-api/v1/...` JSON endpoints backed by `Service/*`. | **Recommended.** Zero JWT storage risks, zero global client-router interception of auth/token URLs, works natively with `public/assets/css/{tokens,base,components}.css` and `ProblemDetailsFactory` RFC 7807 JSON, and directly tests the `Service/*` boundary for SStack P5. |
| **C. Full Client-Side React/Vue SPA + JWTs** | Replace Twig entirely across all 49 routes with an SPA bundle and token auth. | **Rejected.** Unnecessary rewrite, breaks `RouteParityTest` mental model, creates `localStorage`/XSS token risks, duplicates validation/permissions, and hinders SStack P5 hosting. |

### 4.1 Target BFF + Island architecture (Option B)

```text
Browser (M3 CSS: tokens.css + base.css + components.css)
  ├── MPA Document Routes (/login, /register, /reset-password/*, /verify/*, /admin/*, /account/*)
  │     └── Full-page Twig + CSRF hidden inputs (no SPA interception)
  │
  └── Workspace Shells (/courses/{courseId}, /learn/*, /enrollments/*)
        ├── Initial HTML rendered server-side by Twig (fast first paint, no auth flash)
        ├── Mounts ES module island via <script type="module" src="/assets/js/islands/...">
        └── Same-Origin fetch('/spa-api/v1/...', { credentials: 'same-origin', redirect: 'manual' })
              ├── Headers: Accept: application/json, Content-Type: application/json, X-CSRF-Token, X-Correlation-ID
              ├── Symfony Security Firewall + SessionSecuritySubscriber (401 JSON on revocation)
              ├── Origin / Sec-Fetch-Site + CSRF validation
              ├── Thin BFF Controller -> existing Service/* (CourseAuthoringService, LearningService, etc.)
              └── Response: JSON payload or RFC 7807 application/problem+json (ProblemDetailsFactory)
```

---

## 5. Exhaustive security edge cases & mandatory mitigations

Every edge case below was verified against the actual current code in `Security/`, `Support/Http/`, `config/packages/security.php`, `config/packages/framework.php`, and `Service/`.

### SEC-01 — `SessionSecuritySubscriber` 302-redirect trap in `fetch()` calls
- **Current code hazard:** `Security/Identity/SessionSecuritySubscriber.php:86` terminates revoked sessions (`status_inactive`, `user_changed` on password change, `session_expired` after 8h) with `new RedirectResponse('/login')`. In a `fetch()` call with default `redirect: 'follow'`, the browser silently follows the `302`, receives `200 OK` HTML of the login page, fails JSON parsing (or injects login HTML into a DOM container), and leaves stale learner/course data visible in memory.
- **Mandatory mitigation:**
  1. Update `SessionSecuritySubscriber` (and register a JSON `AuthenticationEntryPoint` for `/spa-api/`): when the request path starts with `/spa-api/` or `Accept` prefers `application/json`, invalidate the session/token as today and return **`401 Unauthorized`** with `Content-Type: application/problem+json`, `type: https://sovereignstack.dev/problems/session-revoked`, `reason`, and header `X-Auth-Redirect: /login`.
  2. All client `fetch()` helpers **must** pass `redirect: 'manual'` and treat `status === 401` or `response.type === 'opaqueredirect'` as immediate session loss: clear in-memory island state and execute `window.location.replace('/login')`.

### SEC-02 — `ProblemResponseListener` vs Security entry point leaks
- **Current code:** `Support/Http/ProblemResponseListener.php` converts uncaught exceptions into RFC 7807 `application/problem+json`. For MPA routes, this returns JSON on unexpected errors when `error.html.twig` is not triggered by Symfony; for `/spa-api/`, ensure `401` / `403` / `404` / `409` / `422` are returned cleanly without leaking internal SQL, paths, or stack traces, always preserving `X-Correlation-ID`.
- **Mandatory mitigation:** Distinguish MPA HTML error rendering vs `/spa-api/` JSON problem responses explicitly via request matcher/path prefix, never exposing raw `\Throwable` messages for non-`ApplicationException`/`ModelException` errors.

### SEC-03 — One-time tokens in URLs (`/verify/email/{token}`, `/reset-password/{token}`)
- **Hazard:** Client-side SPA routing, analytics hooks, error telemetry (`window.location.href`), or external `<img>` / link `Referer` headers can leak single-use verification or password-reset tokens.
- **Mandatory mitigation:** Keep `/verify/email/{token}` and `/reset-password/{token}` strictly MPA; never mount SPA JS on those templates; serve `Referrer-Policy: no-referrer` on token-bearing routes and `Referrer-Policy: strict-origin-when-cross-origin` globally; strip path parameters from any client telemetry.

### SEC-04 — Credential, throttling, and password-manager boundaries
- **Hazard:** Rebuilding `/login`, `/register`, or `/account/password` as JS `fetch()` forms breaks browser password manager detection, autofill heuristics, and Symfony's server `form_login` `login_throttling` (`5` attempts / `15 minutes` in `config/packages/security.php:36-39`), or skips session ID regeneration on privilege change.
- **Mandatory mitigation:** Keep all auth and password forms native HTML MPA (`templates/identity/**`). Ensure logout (`app_logout`) and password changes force full-document navigation and clear all client caches. (Note: upgrading `GET /logout` to CSRF-protected `POST /logout` should be evaluated in P0 hardening.)

### SEC-05 — CSRF on state-changing BFF JSON endpoints
- **Current code:** `config/packages/framework.php` uses `SameSite=lax`, `HttpOnly`, `Secure=auto` cookies and per-action CSRF IDs (`update_course`, `lesson_progress`, `complete_enrollment`, etc.).
- **Hazard:** A `SameSite=Lax` cookie still accompanies top-level navigations, and sub-domain/misconfigured CORS or `text/plain` simple POSTs can bypass naive JSON checks if `Content-Type` isn't enforced.
- **Mandatory mitigation (3-layer defense-in-depth):**
  1. Require `Content-Type: application/json` on every mutating `/spa-api/` request (`POST`, `PUT`, `PATCH`, `DELETE`), rejecting `text/plain` or `application/x-www-form-urlencoded` with `415 Unsupported Media Type`.
  2. Enforce `Sec-Fetch-Site` (`same-origin`, or when absent on older clients, strict `Origin` == expected `APP_BASE_URL` host) on every `/spa-api/` mutation.
  3. Validate a per-session/per-capability CSRF token sent in the `X-CSRF-Token` request header via Symfony's `CsrfTokenManagerInterface`. Provide fresh CSRF tokens in the initial server-rendered page island config and refresh on `419`/`403` CSRF mismatch only after confirming active session.

### SEC-06 — CORS exposure
- **Mandatory mitigation:** **No CORS headers** (`Access-Control-Allow-Origin` must never be emitted for `/spa-api/`). The SPA islands are served from the exact same origin as Symfony. Any future public third-party API (P2) lives under a separate versioned `/api/v1/` OAuth2/OIDC boundary, never sharing cookie sessions with `/spa-api/`.

### SEC-07 — Multi-tenant IDOR & `organisation_id` tampering
- **Hazard:** In a stateful SPA store, holding `currentOrganisationId` in JS memory tempts developers to trust client-sent `organisationId` or skip reloading permissions when switching organisations/courses.
- **Mandatory mitigation:** Every `/spa-api/` endpoint passes the authenticated `$actorUserId` (from `SecurityUser::securityUserId()`) and resource ID into `Service/*` (`CourseAuthoringService`, `EnrollmentService`, `LearningService`, `OrganisationService`), where tenant membership and permissions are re-verified inside the service/repository on every call. Organisation-scoped role permissions are effective only for active members. Never accept an untrusted `organisationId` override without `PermissionChecker` validation.

### SEC-08 — Stored & DOM XSS via sanitized lesson HTML (`SymfonyHtmlSanitizer`)
- **Current code:** `Service/Course/SymfonyHtmlSanitizer.php` sanitizes lesson HTML on write (`ALLOW_ELEMENTS` allowlist, dropping `script`, `style`, `iframe`, `object`, `embed`, forcing HTTPS).
- **Hazard:** If a Course Studio or Learner Player SPA renders untrusted draft/published text via `innerHTML` or template concatenation, or trusts client-side sanitization alone, stored or reflected XSS becomes possible.
- **Mandatory mitigation:**
  1. Keep `SymfonyHtmlSanitizer` mandatory server-side on every `saveLessonContent` call; never trust pre-sanitized HTML from the browser.
  2. Escape every non-HTML field (`title`, `slug`, `displayName`, `email`, error messages) using `textContent` / DOM node APIs — never `innerHTML` interpolation.
  3. For sanitized `content.html`, either fetch a server-rendered Twig fragment (`Accept: text/html` sanitized partial) or parse via `DOMParser` / Trusted Types under strict CSP (`script-src 'self'; style-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'; img-src 'self' https:`) with zero inline `<script>` or `unsafe-inline`.

### SEC-09 — Shared-computer / Kiosk / Back-Forward Cache (bfcache) leakage
- **Hazard:** In schools, training labs, or shared kiosks, User A logs out (or is suspended) and User B presses Browser Back. Without `no-store`, bfcache or browser HTTP disk cache restores User A's last rendered SPA DOM or cached `/spa-api/` JSON payload!
- **Mandatory mitigation:**
  1. Add a response subscriber setting `Cache-Control: no-store, no-cache, must-revalidate, private`, `Pragma: no-cache`, and `Vary: Cookie` on all authenticated HTML routes and all `/spa-api/` responses.
  2. Never persist user profiles, enrollments, grades, course drafts, or CSRF tokens in `localStorage`, `sessionStorage`, `IndexedDB`, or a Service Worker cache.
  3. Clear island in-memory state on `pagehide` / `beforeunload` / logout / `401`.

### SEC-10 — Optimistic locking & concurrent edits (`409 Conflict`)
- **Current code:** `CoursePublishingService::publish()` locks the latest `course_versions` row (`FOR UPDATE`); `LearningService::recordLessonProgress()` locks the enrollment row and retries optimistic `lesson_progress` conflicts up to 3 times before throwing `ConflictException` (`409`).
- **Hazard:** A SPA holding a stale course draft or module list in memory can silently overwrite a co-instructor's reorder/edit or fail catastrophically on `409 Conflict` if the UI does not handle version staleness.
- **Mandatory mitigation:**
  1. Include `versionId` / `updatedAt` (or optimistic revision token) on Course Studio write payloads and reject stale saves with `409 Conflict` (`ProblemDetailsFactory`).
  2. On `409`, display a non-destructive M3 warning banner ("This course was updated elsewhere — reload latest changes without losing your unsaved draft text") and never discard unsaved textarea content silently.
  3. Disable submit buttons while an async mutation is in flight (`aria-busy="true"`), preventing accidental double-submits on reorder/publish/enroll/complete.

### SEC-11 — Stale client capability/permission state
- **Hazard:** Admin revokes an instructor's role or suspends a user while their Studio SPA tab is open.
- **Mandatory mitigation:** Client role/permission flags in initial page JSON are **UX hints only**. Every `/spa-api/` endpoint runs the exact service policy check; `401` triggers hard redirect to `/login`, `403` displays an M3 error banner and disables/re-syncs the stale UI action.

### SEC-12 — Payload tampering, `Content-Type` confusion, and DoS
- **Mandatory mitigation:**
  - Reject non-JSON request bodies on JSON endpoints (`415`); wrap `json_decode(..., JSON_THROW_ON_ERROR)` with explicit max depth (`32`) and body size cap (matching PHP `post_max_size` / Symfony request limit).
  - Map DTO/type errors into `ValidationException` (`400` with `errors` map) instead of `500` TypeErrors.
  - Enforce explicit allowlists for `reorder` IDs and enum values (`CourseVisibility`, progress status) inside Services as today.

### SEC-13 — Account enumeration & timing side channels
- **Mandatory mitigation:** Keep registration/reset-request generic responses and timing behavior in MPA controllers; do not expose user-lookup or email-existence endpoints on `/spa-api/` to unauthenticated or non-admin users (`UserSearchInterface` stays restricted to `ROLE_PLATFORM_ADMIN` / authorized course admins).

### SEC-14 — Security headers & frame protection
- **Mandatory mitigation:** Ship response headers globally (via Symfony subscriber or edge proxy):
  - `X-Content-Type-Options: nosniff`
  - `X-Frame-Options: DENY`
  - `Referrer-Policy: strict-origin-when-cross-origin` (and `no-referrer` on `/verify/email/*`, `/reset-password/*`)
  - `Content-Security-Policy`: `default-src 'self'; script-src 'self'; style-src 'self'; font-src 'self'; img-src 'self' https:; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'`

### SEC-15 — Open redirects & client-router URL injection
- **Mandatory mitigation:** Validate any `returnTo` / `next` URL server-side and client-side as a strict relative same-origin path (`^/[A-Za-z0-9/_-]*`), rejecting `//...`, `http:`, `javascript:`, `data:`.

### SEC-16 — SStack future host & interoperability readiness
- **Mandatory mitigation:** Keep `/spa-api/v1/` controllers thin adapters over `Service/*` (using existing `Command`/`Query` inputs and `ProblemDetailsFactory`). When SStack hosts the LMS (P5) or LTI/SSO lands (P2/P3), auth/tenancy headers or host adapters can swap at the Symfony/BFF edge without rewriting client islands or `Service/*`.

---

## 6. Non-security UX, accessibility & reliability edge cases

1. **Accessibility on SPA updates (WCAG 2.2 AA):**
   - Move focus deterministically when swapping lessons or loading views (focus the target region `<h1>`/`<h2>` with `tabindex="-1"`).
   - Replace MPA flash redirects with a polite `aria-live="polite"` status region (`.m3-banner--success`/`--info`) and `role="alert"` for errors (`.m3-banner--error`).
   - Keep **keyboard Up/Down reorder buttons** on modules and lessons even if drag-and-drop is added (WCAG 2.5.7 Dragging Movements compliance).
   - Respect `prefers-reduced-motion`, preserve `44px–48px` touch targets, and keep all Material Symbols icons subsetted (PUA) with `aria-hidden="true"`.
2. **Deep links, history & unsaved drafts:**
   - Synchronize selected lesson/tab via `history.pushState` using canonical server URLs so refreshing (`F5`) or sharing a link loads the exact server-rendered page without 404s.
   - Track dirty lesson content edits (`beforeunload` prompt + inline "Unsaved changes" badge) before switching lessons in the Studio.
3. **Resilience & progressive fallback:**
   - Keep the existing server-rendered `<form>` endpoints working so `RouteParityTest` and all 68 functional tests remain green, and users with JS blocked/failing can still fall back cleanly on critical paths.
   - Surface network timeouts/offline errors clearly with a non-destructive Retry button (never lose form input!).

---

## 7. Concrete BFF API & island design

### 7.1 Course Authoring Studio (`/spa-api/v1/courses/{courseId}/...`)

Mounted on `templates/course/edit.html.twig` via `<div id="course-studio-root" data-course-id="{{ course.id }}" ...>` (rendered initially by PHP/Twig so first paint has zero loading flash):

- `GET /spa-api/v1/courses/{courseId}` → full editable version state (`CourseAuthoringService::courseForEditing`), instructors, candidates, and fresh CSRF tokens.
- `PATCH /spa-api/v1/courses/{courseId}` → `CourseAuthoringService::update`
- `POST /spa-api/v1/courses/{courseId}/modules` → `addModule`
- `DELETE /spa-api/v1/courses/{courseId}/modules/{moduleId}` → `removeModule`
- `PUT /spa-api/v1/courses/{courseId}/modules/order` → `reorderModules`
- `POST /spa-api/v1/courses/{courseId}/modules/{moduleId}/lessons` → `addLesson`
- `DELETE /spa-api/v1/courses/{courseId}/modules/{moduleId}/lessons/{lessonId}` → `removeLesson`
- `PUT /spa-api/v1/courses/{courseId}/modules/{moduleId}/lessons/order` → `reorderLessons`
- `PUT /spa-api/v1/courses/{courseId}/lessons/{lessonId}/content` → `saveLessonContent` (returns server-sanitized HTML!)
- `POST /spa-api/v1/courses/{courseId}/instructors` → `assignInstructor`
- `POST /spa-api/v1/courses/{courseId}/lifecycle/{submit|reject|publish|archive|draft}` → `CoursePublishingService` methods

### 7.2 Learner Workspace (`/spa-api/v1/enrollments/{enrollmentId}/...`)

Mounted on `templates/enrollment/show.html.twig` & `templates/learning/show.html.twig`:

- `GET /spa-api/v1/enrollments/{enrollmentId}` → `EnrollmentService::getEnrollment` + ordered version-pinned module/lesson view + sanitized lesson HTML.
- `POST /spa-api/v1/enrollments/{enrollmentId}/lessons/{lessonId}/progress` → `LearningService::recordLessonProgress` (returns updated lesson + module progress statuses; handles `409 Conflict`).
- `POST /spa-api/v1/enrollments/{enrollmentId}/complete` → `LearningService::completeEnrollment` (idempotent).
- `POST /spa-api/v1/enrollments/{enrollmentId}/cancel` → `EnrollmentService::cancel`.

### 7.3 Asset delivery (zero Node build required)

- Serve modular ES scripts under `public/assets/js/islands/` (or via `symfony/asset-mapper` importmap, already present in `composer.json`!).
- Reuse existing `public/assets/css/tokens.css`, `base.css`, `components.css`, and `material-symbols.css` — zero duplicated CSS systems.
- Never load scripts from external CDNs (`cdn.jsdelivr.net`, `unpkg.com`, etc.).

---

## 8. Phased implementation & verification sequence

Implement incrementally; **analyse and merge each previous eligible PR before pushing the next**:

| Phase | Scope | Mandatory security & UX gates |
|---|---|---|
| **SPA-0 — Security & HTTP guardrails** | `SessionSecuritySubscriber` JSON/401 awareness, `/spa-api/` `AuthenticationEntryPoint`, `SpaMutationGuardSubscriber` (`Content-Type: application/json`, `Sec-Fetch-Site`/`Origin`, `X-CSRF-Token`), `NoStoreResponseSubscriber` (`Cache-Control: no-store` on authenticated/API responses), baseline `SecurityHeadersSubscriber` (CSP, `Referrer-Policy`, `nosniff`, `DENY`). | Unit + integration + functional tests proving: revoked session on `/spa-api/` returns `401` (not `302`); missing/bad `Origin` or `Sec-Fetch-Site` rejected (`403`); `text/plain` rejected (`415`); `no-store` present on authenticated responses; CSP headers present. |
| **SPA-1 — Learner Workspace Island** | Add `/spa-api/v1/enrollments/**` thin BFF controller over `EnrollmentService`/`LearningService` + lightweight M3 lesson-player/progress ES island on `enrollment/show` & `learning/show`. Keep existing MPA routes working. | All existing 68 functional tests + `RouteParityTest` pass; Playwright E2E tests for lesson switching, progress marking, `409 Conflict` banner, `401` revoked-session redirect, `403` foreign-learner isolation, keyboard focus, and `390px`/`1280px` dark/light layouts. |
| **SPA-2 — Course Authoring Studio Island** | Add `/spa-api/v1/courses/**` thin BFF controller over `CourseAuthoringService`/`CoursePublishingService` + Course Studio M3 island on `course/edit`. Keep keyboard Up/Down reorder buttons; dirty-draft guard; server-sanitized HTML preview. | Functional + Playwright E2E tests for all 14 authoring/lifecycle actions, XSS payload sanitization verification, concurrent publish `409` handling, keyboard navigation, and `ui-craft-mcp` checks. |
| **SPA-3 — Catalogue/Organisation filtering & QA** | Progressive search/filter on `/learn/courses`, `/courses`, `/organisations/{id}/members` + full OWASP ASVS & WCAG 2.2 AA review for SPA regions + docs sync. | Full PHPUnit suite (MySQL 8.4 + MariaDB 12.3), Playwright E2E, `DesignTokensTest`, `ConfigFormatTest`, `RouteParityTest`, PHPStan max, CS Fixer. |

**Implementation progress (2026-12-26):** **SPA-0** security and HTTP guardrails are implemented: a dedicated `/spa-api/` session firewall entry point returns `401 application/problem+json`, revoked SPA sessions return JSON 401 instead of redirects, `SpaMutationGuardSubscriber` enforces same-origin (`Sec-Fetch-Site` / configured `APP_BASE_URL` `Origin`), `application/json`, and `X-CSRF-Token`, `NoStoreResponseSubscriber` marks authenticated/SPA responses `no-store, private` + `Vary: Cookie`, and `SecurityHeadersSubscriber` sets CSP, `Referrer-Policy`, `nosniff`, and `DENY`. **SPA-1** learner workspace BFF and ES island are implemented: `GET /spa-api/v1/enrollments/{enrollmentId}` plus POST progress/complete/cancel endpoints delegate to `EnrollmentService`/`LearningService`; `EnrollmentWorkspaceQuery` shares pinned, sanitized course content and progress shaping between the MPA and BFF; `templates/enrollment/show.html.twig` mounts `assets/js/islands/learner-workspace.js` with server-rendered form fallback, deep-linked `?lesson=` selection and `history.pushState`, manual-redirect `401` handling, `409` reload UX, `aria-busy` button guards, and DOM-safe sanitized content rendering. **SPA-2–SPA-3 remain pending.**

---

## 9. Definition of done

- [ ] Auth, verification, password reset, account password, and platform admin routes remain strict server-rendered MPAs outside any SPA router.
- [ ] Zero JWTs or sensitive user/course PII stored in `localStorage`, `sessionStorage`, `IndexedDB`, or Service Worker caches.
- [ ] `SessionSecuritySubscriber` and `/spa-api/` entry point return `401 application/problem+json` (never `302` HTML) on invalid/revoked sessions; client clears memory and forces hard reload to `/login`.
- [ ] Every `/spa-api/` mutation validates `Content-Type: application/json`, `Sec-Fetch-Site`/`Origin`, `X-CSRF-Token`, server-side tenant membership, and service permissions.
- [ ] `Cache-Control: no-store, private` + `Vary: Cookie` enforced on authenticated HTML and `/spa-api/` responses.
- [ ] Strict CSP (`script-src 'self'`, `object-src 'none'`, `frame-ancestors 'none'`) + `SymfonyHtmlSanitizer` server-side enforcement verified against stored/DOM XSS payloads.
- [ ] Optimistic/row-lock `409 Conflict` handled gracefully without silent overwrite; double-submit disabled with `aria-busy`.
- [ ] All 49 existing routes pass `RouteParityTest`, all PHPUnit suites pass on MySQL 8.4 + MariaDB 12.3, and Playwright + WCAG 2.2 AA checks pass on both desktop and mobile viewports in light and dark modes.
