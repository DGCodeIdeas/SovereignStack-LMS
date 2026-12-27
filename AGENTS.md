# AGENTS.md — SovereignStack-LMS Agent Context Initialization

**Last updated:** 2026-12-26
**Current branch:** `main`
**Current HEAD:** check `git log --oneline -5` for current local state and merge history
**Project root:** `/home/dgci/www/SovereignStack-LMS`

This file is the canonical starting context for any coding agent working in this repository, whether local CLI, IDE-integrated, cloud-hosted, or human-directed. Read it first, then read the linked project documents for the area you are changing.

---

## Agent compatibility and environment assumptions

- **Tool-agnostic rules:** the project rules below apply to every agent regardless of vendor or runtime. Tool-specific configuration folders (for example `.kilo/`, IDE agent settings, or MCP servers) are optional references and must not override this file or the project docs.
- **Inspect before assuming tools:** check for the tools you need (`php`, Composer, `vendor/`, MySQL/MariaDB, `git`, `gh`, browser automation, MCP servers, network). If a tool is unavailable, state the limitation, use the best safe fallback (usually read-only inspection or existing tests/static checks), and do not claim checks you did not run.
- **Cloud or remote agents:** rely on tracked repository files and `composer.json`/`composer.lock`; do not assume local untracked files, a preinstalled `vendor/` directory, local databases, Apache/systemd, or `gh` authentication. Run `composer install` only if package installation and network access are permitted. Do not read, print, or exfiltrate `.env.local`, local credentials, or local test accounts. Do not attempt local system administration; report the required operator steps instead.
- **Local agents:** you may use the local test database, Apache instance, and browser tooling when available, but never copy secrets into tracked files, documentation, commits, or chat output. Use `pkexec` and never `sudo` for the local server helper. Keep test data in `lms_test`; do not clobber the local `lms` development database unless the task requires local browser seeding and the user approves it.
- **Browser automation is optional:** Playwright or other browser tooling may be provided through MCP, a local package, or not at all. If you use it, follow the viewport/accessibility/security checks below. If you cannot use a browser, rely on PHP functional tests and static inspection and explicitly state that browser verification was not performed.
- **GitHub/PR tooling is conditional:** use branches, PRs, CI, and merge workflow when `gh`/push access is available. If the agent is offline, read-only, or lacks push permission, create local commits or a patch/diff and report exactly what remains for a human maintainer; never invent PR numbers, CI results, or merge states.
- **Respect permission boundaries:** never commit unless the current user/task explicitly asks for a commit; never push, merge, force-push, alter remotes, or change credentials without authorization. The standing project workflow (branch → verify → PR → CI → merge) applies only when the user has authorized that workflow or asks for it.
- **No-shell or read-only agents:** if you cannot execute commands, use repository file/search tools, report the exact verification commands a human or future agent should run, and do not fabricate test, CI, or browser results.
- **Use the current working tree as the source of truth:** check `git status --short` and `git diff` first. The working tree may contain uncommitted documentation or user work; do not discard it. `meta/docs/PROJECT-STATUS.md` records the last verified snapshot, not an excuse to skip a fresh check.
- **Keep the architecture portable:** avoid introducing agent-specific runtime dependencies, local absolute paths, personal accounts, cloud secrets, or vendor-locked conventions into application code. Use project-owned CSS/JS, Symfony/Twig/DBAL, and native PHP tooling.

---

## 1. What this project is

SovereignStack-LMS is a standalone Learning Management System extracted from DGLab. It is a modular monolith built with PHP 8.4, Symfony 7.4, Doctrine DBAL (no ORM), Twig, and owned Material Design 3 CSS.

It is **not yet production-certified** for the interoperable enterprise LMS scope. Production-readiness work is tracked in:

- `meta/docs/PRODUCTION-READINESS-PLAN.md`
- `meta/docs/PRODUCTION-READINESS-TODO.md`

Current programme status:

- Root-layout relocation complete (`src/` removed; application code at project root; docs/scripts under `meta/`), PRs #43–#45; organisation UI permission/pattern fix PR #46.
- PR #49 closes offboarded-organisation access through org-scoped role assignments: those assignments are effective only while the user has an active membership.
- PR #50 adds the agent handoff context and third-party UI references under `meta/external/`; reference assets stay out of runtime source.
- Logout requires POST and a valid Symfony CSRF token; authenticated requests to the baseline `GET /logout` route return 405 without ending the session, preserving route parity.
- Material Design 3 UI0 + UI1 complete; UI2–UI4 pending.
- Hybrid SPA SPA-0 security guardrails merged (PR #47); SPA-1 learner workspace island merged (PR #48).
- SPA-2 (Course Authoring Studio island) and SPA-3 (catalogue/organisation filtering & QA) pending.
- A mobile-first, app-like installable PWA transformation proposal and external UI reference audit are documented in `meta/docs/MOBILE-FIRST-PWA-TRANSFORMATION-PLAN.md`; implementation approval is pending.
- Maintained project status: `meta/docs/PROJECT-STATUS.md` records finished work, current focus, unfinished P0–P5/SPA/UI/mobile work, verification baseline, and open decisions.
- Maintained glossary: `meta/docs/GLOSSARY.md` defines project-wide terms across architecture, configuration, local operations, domains, security, UI/UX, SPA/PWA, testing, migration history, and production readiness.
- Documentation home: `meta/docs/README.md` maps all docs; multi-audience handbooks are `PROJECT-OVERVIEW.md`, `USER-GUIDE.md`, `TECHNICAL-MANUAL.md`, and `AI-AGENT-GUIDE.md`.
- P0-CFG (C0–C4: YAML → native PHP config + TOML app settings, including removal of the unused YAML parser dependency) complete.
- Remaining P0 operability/security/quality foundations are next; P1–P5 are gated and not yet started.
- Agent handoff context is in this file; third-party UI references are retained under `meta/external/` and excluded from runtime source.

The target production model is an SStack-hosted interoperable LMS with WCAG 2.2 AA, FERPA/GDPR, SSO/SCIM, and public API/webhooks. Commerce is deferred.

---

## 2. Non-negotiable rules

### Repository and architecture
- **Do not reintroduce `src/`.** Application PHP belongs at the project root.
- Application directories at root: `Controller/`, `Model/`, `Repository/`, `Security/`, `Service/`, `Support/`, `Command/`, `Form/`, `Integration/`, plus `Kernel.php`.
- Keep `docs/` and `scripts/` absent at root; docs live in `meta/docs/` and scripts in `meta/scripts/`.
- Keep `.github/workflows/ci.yml` as the only project YAML file. Configuration is native Symfony PHP arrays plus `config/app.toml` (via `internal/toml`).
- **Doctrine ORM must remain absent.** Use Doctrine DBAL and repositories.
- Keep all 49 baseline named routes (`app_*`) intact. `tests/Integration/RouteParityTest.php` compares them with `meta/docs/migration-baseline/routes.csv`. New `/spa-api/v1/...` routes are additive and use `spa_*` route names.
- Preserve MySQL 8.4 and MariaDB 12.3 compatibility. SQLite is not acceptable.
- Preserve PHP namespaces/class names (`SovereignStack\Lms\...`).
- Keep layers aligned with the architecture guards in `tests/Architecture/`:
  - Models remain framework/database-free.
  - Services remain HTTP/View-free.
  - Repositories remain HTTP/View-free.
  - Controllers do not use DBAL or legacy repositories.
  - Service audit writes stay inside transactions.
  - Mail sending stays confined to Services/Support.
  - Canonical service contracts have one definition.
  - Do not import legacy DGLab/SStack namespaces.
- Use PHP 8.4 syntax and project conventions. Do **not** add code comments unless they are needed to explain non-obvious behavior (being asked for a comment is the exception, not the rule).

### UI and security
- The frontend is Twig + owned Material Design 3 CSS. **No React/Vue/Bootstrap/Tailwind, no external CDNs, no build step required.**
- Do not convert auth, verification, password-reset, account-password, or platform-admin routes into client-side SPA routes.
- **Do not implement a monolithic SPA.** Continue the selective hybrid MPA + SPA islands architecture in `meta/docs/HYBRID-SPA-ARCHITECTURE-PLAN.md`. PWA implementation is not yet approved and must follow `meta/docs/MOBILE-FIRST-PWA-TRANSFORMATION-PLAN.md` after the required decisions and gates. No JWT/bearer tokens; keep the Symfony `HttpOnly`, `SameSite=Lax` cookie session.
- No user/course/enrollment data, grades, drafts, or CSRF tokens in `localStorage`, `sessionStorage`, `IndexedDB`, or Service Worker cache.
- All non-HTML fields written from JS must use `textContent`/DOM nodes, never `innerHTML` interpolation. Sanitized lesson HTML may be parsed with `DOMParser`; server-side sanitization remains mandatory.
- Respect the strict CSP emitted by `SecurityHeadersSubscriber`:
  `default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'`
  Do not add inline scripts, inline event handlers, inline styles, or external assets.
- No CORS headers for `/spa-api/`; it is same-origin only.
- Preserve CSRF protection, tenant/organisation membership checks, and service-level permission checks. Client-side permission flags are UX hints only.

### Workflow and documentation
- **User standing PR rule:** analyse and merge previous eligible PRs before pushing the next PR.
- Work on a branch from `main`; open a PR; wait for CI green on both database engines; merge when eligible.
- Commit message style: `feat:`, `fix:`, `refactor:`, `docs:`, `test:`.
- **Always update all maintained documents with the current implementation state after every change**: README, active plans/trackers, manifests, and status notes.
- Do not rewrite historical baseline/spec snapshots to change captured facts. Label them historical or add a relocation/current-state note instead. Historical docs live under `meta/docs/` and may contain pre-relocation `src/`, `docs/`, or `scripts/` paths.
- Never commit secrets, credentials, `.env.local`, or test passwords. `.env.local` is gitignored; local connection details belong there.
- Keep `meta/README.md` and `meta/docs/README.md` accurate.

---

## 3. Repository layout

```text
/
├── Controller/          Thin HTTP controllers (attributes routes)
├── Model/               Domain entities/value objects/enums (framework-free)
├── Repository/          DBAL repositories + interfaces
├── Security/            SecurityUser, firewall helpers, SPA guards/entry point
├── Service/             Application/domain services, commands, queries, contracts
├── Support/             Shared infrastructure: Http, Audit, Clock, Identifier, etc.
├── Command/             Symfony console commands
├── Form/                Symfony form types
├── Integration/SStack/  SStack seam
├── Kernel.php           Symfony kernel (Composer classmap)
├── config/
│   ├── app.toml         Application-owned TOML settings
│   ├── packages/        Native PHP Symfony config; no YAML
│   ├── routes/          PHP routes; routes/test/ contains test-only routes
│   ├── services.php     Per-directory PSR-4 service wiring
│   └── services_test.php
├── migrations/          Doctrine migrations
├── public/
│   ├── index.php
│   └── assets/
│       ├── css/         tokens.css, material-symbols.css, base.css, components.css
│       ├── fonts/       Self-hosted Roboto + Material Symbols
│       └── js/          spa-api.js + islands/*.js
├── templates/           Twig templates (M3 UI)
├── tests/
│   ├── Unit/
│   ├── Architecture/
│   ├── Integration/
│   └── Functional/      Database-backed HTTP/kernel tests + Fixtures/
├── meta/
│   ├── README.md
│   ├── docs/            Current + historical documentation
│   ├── external/        Committed third-party UI reference material
│   └── scripts/         lms-server, Apache/systemd templates
├── bin/console
├── composer.json / composer.lock
├── phpstan.neon         PHPStan level max
├── phpunit.xml.dist
├── .php-cs-fixer.php
└── README.md
```

Notes:
- `config/reference.php` is generated/ignored; do not edit or commit it.
- `meta/external/` holds committed third-party UI reference material (Material Kit template, MDB5 UI kit zip, and `mdb-ui-kit` source clone; nested `.git` metadata removed). It is **not** canonical project source; do not import it into runtime code/templates or treat it as the owned M3 design system.
- `.kilo/` contains Kilo-specific skills/agents/commands; they are useful reference for M3 conventions but are not authoritative instructions for other agents.

---

## 4. Technology and environment

| Area | Value |
|---|---|
| Language | PHP >= 8.4 (platform pinned to 8.4.27) |
| Framework | Symfony 7.4.* (currently 7.4.27) |
| Database access | Doctrine DBAL ^4.5, Doctrine Migrations ^3.8; **no ORM** |
| Databases | MySQL 8.4 LTS and MariaDB 12.3 LTS (first-class; CI matrix) |
| Tests | PHPUnit 11.5 |
| Static analysis | PHPStan ^1.12 (level max) |
| Style | PHP-CS-Fixer ^3.65 |
| Config | Native PHP config + `config/app.toml` via `internal/toml` |
| UI | Twig + owned M3 CSS; self-hosted Roboto/Material Symbols PUA; vanilla ES modules for SPA islands |
| CI | GitHub Actions `.github/workflows/ci.yml` (sole project YAML) |

Environment files:
- `.env` is committed local defaults (`APP_BASE_URL=http://localhost:8000`, DB root URL).
- `.env.local` is local-only (gitignored); currently points at the local DB and `APP_BASE_URL=http://127.0.0.1:8082`.
- `.env.test` is committed test defaults (`lms_test`, `APP_BASE_URL=http://localhost:8000`).
- Local test runs may need `DATABASE_URL` overridden with the credentials in `.env.local` and database `lms_test` (replace `/lms?` with `/lms_test?`). Do not copy credentials into tracked files.

---

## 5. Commands and verification

Run from project root.

```bash
# Composer / container / routes
composer dump-autoload --optimize
composer validate --strict --no-check-publish
composer audit
php bin/console lint:container --env=test
php bin/console lint:container --env=dev
php bin/console lint:twig templates --env=test
php bin/console debug:router --env=test

# Quality
composer static-analysis        # PHPStan level max
composer cs-check               # PHP-CS-Fixer dry run
composer cs-fix                 # apply style fixes

# Test suites
vendor/bin/phpunit --testsuite unit,architecture
vendor/bin/phpunit --testsuite unit
vendor/bin/phpunit --testsuite architecture
vendor/bin/phpunit --testsuite integration
vendor/bin/phpunit --testsuite functional

# Target one test file/method
vendor/bin/phpunit tests/Functional/EnrollmentLearningFlowTest.php --filter testSpa
```

Database-backed suites require a migrated test DB and `DATABASE_URL`, e.g.:

```bash
export DATABASE_URL="mysql://<user>:<password>@127.0.0.1:3306/lms_test?charset=utf8mb4"
php bin/console doctrine:migrations:migrate --env=test --no-interaction --allow-no-migration
vendor/bin/phpunit --testsuite integration
vendor/bin/phpunit --testsuite functional
```

Use credentials from `.env.local`; do not hardcode secrets. `pcntl` is required for the admin concurrency integration test and is present in CI/local PHP 8.4; it is skipped where unavailable.

Current expected baselines (code state merged through PR #49):
- Unit + architecture: 416 tests.
- Integration: 150 tests (includes route parity and MySQL/MariaDB migration checks).
- Functional: 89 tests.
- PHPUnit deprecation notices are pre-existing (65 unit+arch, 27 integration, 9 functional) and are not failures.
- CI matrix: **Integration Tests (MySQL 8.4)** and **Integration Tests (MariaDB 12.3)** plus **Static Analysis & Unit Tests**.
- `ConfigFormatTest` enforces no config YAML; only `.github/workflows/ci.yml` is allowed.
- Route count of `app_*` routes: 49. SPA-1 adds `spa_*` routes and a test-only `/spa-api/v1/probe` route (`spa_probe` in test env only).

### Local Apache server
- Local LMS runs at **http://127.0.0.1:8082** via a dedicated Apache/systemd instance.
- Helpers: `./meta/scripts/lms-server status|enable|toggle|logs|disable|doctor`; privileged operations use `pkexec`, never `sudo`.
- After changing PHP classes/composer autoload/templates/config, restart/reload workers. Graceful reload without pkexec:
  ```bash
  kill -USR1 "$(cat ~/.local/share/sovereignstack-lms/apache/run/apache.pid)"
  ```
- If Composer autoload changed after a class move, run `composer dump-autoload --optimize` before reloading; stale workers can otherwise include an old classmap path (this happened after the `src/` move).
- Local Apache runs `APP_ENV=dev`; it uses `.env.local` (`lms` DB). Functional tests use `lms_test`.
- After the `meta/` relocation, run `./meta/scripts/lms-server enable` once to refresh the installed systemd unit's documentation path (`meta/docs/LOCAL-SERVER.md`); the Apache `DocumentRoot` is unchanged.
- Local dev DB contains disposable demo data from browser verification (`Workspace Demo Course` courses/enrollments) and local learner/platform-admin test accounts. Credentials are not stored in this file or the repo; ask the user before using them.

---

## 6. Domain/architecture conventions

- Use cases live in `Service/<Domain>/` as commands/queries and services; controllers should stay thin and delegate to Services.
- `Controller/*` uses Symfony route attributes and `AbstractController`; do not inject DBAL or legacy repositories directly (architecture test).
- `Model/*` entities/value objects are framework/database-free; persistence mapping lives in `Repository/*` + DBAL.
- Cross-domain contracts are interfaces under `Service/<Domain>/Contract/` or similar; keep one canonical definition.
- `Support/Http/ProblemDetailsFactory` + `ProblemResponseListener` produce RFC 7807 `application/problem+json` for application/model exceptions; correlation IDs attach to requests/responses.
- Audit log writes inside services must be inside a DB transaction (`AuditTransactionRulesTest`).
- `Service/Course/SymfonyHtmlSanitizer` sanitizes lesson HTML on write; never trust HTML from the browser.
- Config/services use per-root PSR-4 mappings in `composer.json`; `Kernel.php` is in Composer `classmap`. Do not add a root `SovereignStack\\Lms\\` PSR-4 mapping.
- `config/services.php` wires root `Controller`, `Command`, `Repository`, `Security`, `Service`, `Support`; Support excludes `Contract`, `Result`, etc. Add explicit arguments there when autowiring scalar parameters (e.g. `SpaMutationGuardSubscriber` receives `%app.base_url%`).

---

## 7. UI/UX and Material Design 3

Authoritative docs:
- `meta/docs/MATERIAL-DESIGN-UI-UX-MIGRATION.md` — UI plan/status (UI0 + UI1 implemented; UI2–UI4 pending).
- `meta/docs/MATERIAL-DESIGN-TOKENS.md` — tokens, contrast, self-hosted assets, PUA icon map.
- `meta/docs/MATERIAL-DESIGN-TEMPLATE-RESEARCH.md` — research/design synthesis.
- `meta/docs/HYBRID-SPA-ARCHITECTURE-PLAN.md` — SPA/security architecture.
- `meta/docs/MOBILE-FIRST-PWA-TRANSFORMATION-PLAN.md` — app-like mobile continuity, small-phone UX, low-data resilience, external UI reference audit, and optional PWA proposal; implementation approval pending.

Current shipped design:
- CSS layers: `public/assets/css/{tokens,material-symbols,base,components}.css`; zero-build; no raw hex in components (use `--md-sys-*` / `--m3-*` tokens); light/dark via `prefers-color-scheme`.
- `templates/base.html.twig` loads only M3 CSS (legacy `app.css` unlinked, `app.css` unlinked/unreferenced), includes `.m3-top-app-bar`, skip link to `#main-content`, severity-aware `.m3-banner`, and `{% block scripts %}{% endblock %}` for islands.
- Icons: self-hosted Material Symbols Rounded PUA subset; use exact codepoints from `MATERIAL-DESIGN-TOKENS.md`, e.g. `&#xE5C4;`, `&#xF0BE;`, `&#xF047;`, `&#xE88E;`, `&#xF083;`, `&#xF8B6;`, `&#xE5CD;`. Always `aria-hidden="true"` on decorative icons.
- Standard components: `.m3-card`, `.m3-button` variants (`--filled` default, `--tonal`, `--outlined`, `--text`, `--danger`), `.m3-field`, `.m3-chip`, `.m3-form-actions`, `.m3-page-header`, `.m3-key-value-list`, `.m3-prose`, `.m3-banner` variants `--info/--success/--warning/--error`, `.m3-auth-shell`, `.m3-error-card`.
- `[hidden] { display: none !important; }` is in `base.css` reset; preserve it.
- UI touch targets: minimum 44px (48px in forms/auth); respect `prefers-reduced-motion`; focus-visible rings.
- Do not add inline style/script; CSP forbids it. Prefer server-rendered progress enhancement with native forms and optional `data-*` island hooks.

UI verification tools when available in your environment (for example MCP browser/UI tools or local scripts):
- `ui_detect_antipatterns`, `ui_a11y_audit_twig`, `ui_contrast_audit`, `ui_craft_check`.
- Required checks when running locally: `php bin/console lint:twig templates --env=test`, unit/architecture/functional, and for UI changes inspect 1280px + 390px plus 240/280/320px small-phone stress widths and light/dark token contrast.
- `DesignTokensTest` guards token light/dark pairs, WCAG AA contrast, local assets, base template links/skip link, and components token-only CSS.
- If the environment lacks browser/UI tooling, say so explicitly and rely on PHP functional tests, Twig/contrast checks, and static inspection; do not claim visual verification you did not perform.

---

## 8. Security, auth, and SPA layer (current implemented state)

### Security/identity stack
- Firewalls (`config/packages/security.php`):
  - `dev` for profiler/wdt/css/images/js.
  - `spa_api` pattern `^/spa-api/`, `lazy: true`, `provider: app_user_provider`, `context: main` (shares session with main), `entry_point: SpaAuthenticationEntryPoint`.
  - `main` form login (`email`, `password`, CSRF), logout, throttling 5 attempts/15 minutes.
- `SessionSecuritySubscriber` (`Security/Identity/SessionSecuritySubscriber.php`):
  - Revokes inactive/changed/expired sessions.
  - MPA requests redirect to `/login`.
  - `/spa-api/` returns `401 application/problem+json` with `type: https://sovereignstack.dev/problems/session-revoked`, `reason`, and `X-Auth-Redirect: /login`.
- `SpaAuthenticationEntryPoint` (`Security/SpaAuthenticationEntryPoint.php`):
  - `/spa-api/` unauth returns `401` problem JSON (`type: .../authentication-required`) + `X-Auth-Redirect: /login`.
- `SpaMutationGuardSubscriber` (`Security/SpaMutationGuardSubscriber.php`):
  - On `/spa-api/` mutating methods (anything except GET/HEAD/OPTIONS):
    1. Same-origin: if `Sec-Fetch-Site` present must be `same-origin`; if absent, `Origin` must match configured `APP_BASE_URL` origin; at least one must be present. Reject 403.
    2. `Content-Type` must be `application/json` (415 otherwise).
    3. Header `X-CSRF-Token` must validate `CsrfToken('spa_api', $token)` (403 otherwise).
  - No CORS. Body/CSRF/config tests are in `tests/Functional/SpaSecurityGuardrailsTest.php`.
- `NoStoreResponseSubscriber` (`Support/Http/NoStoreResponseSubscriber.php`):
  - Authenticated HTML and all `/spa-api/` responses get `Cache-Control: no-store, private` and `Vary: Cookie` (session/framework may append additional cache directives; test asserts contains).
- `SecurityHeadersSubscriber` (`Support/Http/SecurityHeadersSubscriber.php`):
  - Global CSP, `Referrer-Policy: strict-origin-when-cross-origin`, `no-referrer` on `/reset-password*` and `/verify/email*`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`; dev profiler paths skipped.
- `ProblemDetailsFactory` now has `create(status, type, title, detail, instance, correlationId, extra)` used by both throwable mapping and SPA 401 helpers.
- Auth/verification/reset/account/admin routes remain strict server-rendered MPA. Logout uses a CSRF-protected POST route; authenticated requests to the baseline `GET /logout` route return 405 without changing session state.
- Role codes/seed: `ROLE_USER`, `ROLE_LMS_LEARNER`, `ROLE_LMS_INSTRUCTOR` etc via seeded roles (`lms:learner`, `lms:admin`, `lms:instructor`, `platform:admin`); create organisation requires `user.manage` (platform admin) and UI now hides management controls without permission (PR #46). `DBALRoleRepository` grants organisation-scoped roles and permissions only while an active membership exists; ending membership removes those grants immediately, while global roles remain effective (PR #49). Course instructor assignments remain independent course-level grants. Service checks always enforce permissions/tenant membership server-side.

### Hybrid SPA plan status
Approved plan: `meta/docs/HYBRID-SPA-ARCHITECTURE-PLAN.md` (SS-LMS-SPA-ARCH-001). It rejects a monolithic SPA. There is **no PWA manifest, service worker, offline cache, client-side router, or Course Studio island yet.** The separate [mobile-first PWA transformation proposal](meta/docs/MOBILE-FIRST-PWA-TRANSFORMATION-PLAN.md) treats installability as a possible enhancement over this architecture; implementation approval and product decisions remain pending.

Implemented:
- **SPA-0 (PR #47):** security/HTTP guardrails above: session JSON 401, `/spa-api/` firewall entry point, JSON/same-origin/CSRF mutation guard, no-store, CSP/referrer/nosniff/DENY; 13 functional tests + test-only probe route.
- **SPA-1 (PR #48):** progressive learner workspace island.
  - Commands/BFF controller: `Controller/Enrollment/SpaEnrollmentController.php`
    - `GET /spa-api/v1/enrollments/{enrollmentId}` → workspace JSON
    - `POST /spa-api/v1/enrollments/{enrollmentId}/lessons/{lessonId}/progress` body `{"status":"in_progress"|"completed"}`
    - `POST /spa-api/v1/enrollments/{enrollmentId}/complete` body `{}`
    - `POST /spa-api/v1/enrollments/{enrollmentId}/cancel` body `{}`
    - JSON body cap 64 KiB, max depth 32, object-only, explicit status validation; service exceptions flow through `ProblemResponseListener` (400/403/404/409/422).
  - Shared workspace query: `Service/Enrollment/EnrollmentWorkspaceQuery.php`
    - Returns `enrollment`, `course` (`EnrollmentCourseView|null`), `modules` (id/title/isRequired/status/lessons with contentHtml/status), `summary` (`totalLessons`, `completedLessons`).
    - `EnrollmentController::show` now uses it and supports `?lesson=<lessonId>` deep links; all lesson panels are rendered server-side (hidden non-selected) so existing version-pinned HTML checks still see all content.
  - Template: `templates/enrollment/show.html.twig`
    - M3 workspace layout: lesson sidebar + player, enrollment details, course actions; all native POST forms remain as no-JS fallback; `data-learner-workspace`, `data-api-base`, `data-csrf-token` (`spa_api` token), `data-lesson-panel`, `data-progress-form`, `data-complete-form`, `data-cancel-form`.
    - Add `{% block scripts %}` in `base.html.twig`; module script `/assets/js/islands/learner-workspace.js?v=20261226-spa1`.
  - JS:
    - `public/assets/js/spa-api.js` — dependency-free client: `credentials:'same-origin'`, `redirect:'manual'`, timeout, JSON body, treats 401/`opaqueredirect` as session loss via `onUnauthorized`, exposes `SpaApiError`.
    - `public/assets/js/islands/learner-workspace.js` — fetches workspace on init; lesson switching with `history.pushState` + focus/heading + per-lesson scroll memory; intercepts progress/complete/cancel; disables buttons + `aria-busy`; 409 shows warning banner with “Reload latest” button; 401 hard redirects to `/login`; clears in-memory state on `pagehide`; no web storage; uses `DOMParser` for sanitized lesson HTML and `textContent` for all other fields.
  - CSS: workspace rules in `base.css` (layout/grid at 840px) and `components.css`; light/dark tokens only.
  - Tests: 5 new functional methods in `tests/Functional/EnrollmentLearningFlowTest.php` covering workspace payload, deep-link island markup, progress + malformed input, idempotent complete, cancel, foreign-learner isolation.
  - Browser verification was completed through Playwright browser automation (not a committed repo Node test harness): lesson switch/focus, progress, complete, 409 banner + reload, 401 redirect, 390px no overflow, 1280px two-column sticky nav. The plan wording mentions `learning/show` as well, but the SPA-1 island is currently mounted only on `enrollment/show`; the course preview `learning/show` remains server-rendered (consider as follow-up/SPA-3 UX).
  - Docs updated: `HYBRID-SPA-ARCHITECTURE-PLAN.md`, `MATERIAL-DESIGN-UI-UX-MIGRATION.md`, `PRODUCTION-READINESS-TODO.md`, `README.md`.
  - Local dev DB was seeded during verification with `Workspace Demo Course` demo courses/enrollments for the local learner account; not canonical fixtures.

### Remaining SPA phases
- **SPA-2 Course Authoring Studio Island** (not started): add `/spa-api/v1/courses/**` BFF over `CourseAuthoringService`/`CoursePublishingService` and M3 island on `templates/course/edit.html.twig`. 14 mutation actions: update, instructor assign, submit, reject, publish, archive, new draft, module add/remove/reorder, lesson add/remove/reorder, lesson content save. Preserve keyboard Up/Down reorder buttons, native form fallback, dirty-draft `beforeunload`/switch guard, sanitized preview via DOMParser, `versionId`/optimistic revision checks, 409 non-destructive warning, no web storage. Read plan §8/SEC-10 for details and required gates.
- **SPA-3 Catalogue/Organisation filtering & QA** (not started): progressive search/filter on `/learn/courses`, `/courses`, `/organisations/{id}/members`; full OWASP ASVS + WCAG 2.2 AA review; docs sync.
- **PWA**: a mobile-first installable PWA and shell-only offline proposal is documented, but implementation is not approved. Do not add a manifest, service worker, or offline caching until the proposal’s product, security, privacy, accessibility, and delivery decisions are explicitly approved.

---

## 9. Production readiness / known gaps

From `meta/docs/PRODUCTION-READINESS-TODO.md` and plan:
- P0-CFG complete; optional C4 (`symfony/yaml` retention) still open.
- P0 remaining: named owners, deployment topology/secrets/TLS/HSTS/WAF/least privilege, HA/backups/PITR/restore, Messenger/outbox/scheduler supervision, observability/SLO/alerting, OWASP ASVS/SAST/DAST/SBOM/pen-test, browser E2E/a11y/visual regression/load/backup-rehearsal gates, local MariaDB 11.8.6 vs CI DB-lock flake root-cause, P0 exit review.
- UI2 (organisation/admin templates), UI3, UI4 pending.
- P1–P5 must not start before entry gates are agreed.
- Auth/admin routes remain MPA forever in the current approved architecture.
- Some inherited PHPUnit deprecation notices exist; do not treat as failures.

### Outstanding task register

**SPA-1 follow-ups**
- The plan mentions mounting the learner workspace island on `learning/show` as well as `enrollment/show`; it is currently only on `enrollment/show`. The `learning/show` course preview remains server-rendered.
- Browser verification for SPA-1 was manual through Playwright browser automation. There is no committed Playwright/Node E2E package or CI browser step; existing automated coverage is PHP functional. Adding browser E2E infrastructure requires an explicit decision because the project currently has no Node toolchain/build step.

**SPA-2 — Course Authoring Studio island (not started)**
- Read `meta/docs/HYBRID-SPA-ARCHITECTURE-PLAN.md` §7.1, §8 and SEC-10.
- Add thin `/spa-api/v1/courses/{courseId}/...` BFF endpoints over `CourseAuthoringService`/`CoursePublishingService` for all 14 actions: update course metadata, assign instructor, submit, reject, publish, archive, new draft, module add/remove/reorder, lesson add/remove/reorder, and lesson content save.
- Add a dependency-free M3 island on `templates/course/edit.html.twig` while preserving native forms, keyboard Up/Down reorder controls, dirty-draft `beforeunload`/lesson-switch guard, sanitized HTML preview via `DOMParser`, optimistic `versionId`/revision conflict handling (409 non-destructive warning without discarding unsaved textarea text), and zero web storage.
- Required gates: functional + browser E2E for all 14 actions, XSS payload sanitization, concurrent publish 409, keyboard navigation, and UI craft/a11y checks.

**SPA-3 — Catalogue/organisation filtering & QA (not started)**
- Progressive client-assisted search/filter on `/learn/courses`, `/courses`, `/organisations/{id}/members`.
- Full OWASP ASVS + WCAG 2.2 AA review for SPA regions and docs sync.
- Could absorb the `learning/show` island/UX follow-up and any cross-location course preview improvements.

**UI migration remaining**
- UI2 — migrate organisation index/members and admin user index/show to M3 cards/filters/tables/chips/danger actions/pagination; preserve last-admin and permission behavior.
- UI3 — migrate course index/new/edit, learning index/show, enrollment index/show and lesson prose to M3 layout/forms; keep route/form/CSRF contracts.
- UI4 — remove legacy `app.css` classes/selectors, final accessibility/contrast/reduced-motion/zoom/dark-mode checks, update docs/README/screenshots/decision notes.

**Production-readiness P0 remaining**
- Named owners for SRE/Ops, Security, Privacy/Legal, Accessibility, Product/Instructional Design, Integrations and SStack Architecture.
- Production topology and environments, secrets/KMS, TLS/HSTS/WAF/rate limits, least-privilege service accounts.
- Data platform: DB HA/backup/PITR, restore drills, migration/rollback runbook, object storage, cache/session store, file backup.
- Async platform: supervised Messenger consumers, mail queue/retry/dead-letter, outbox relay, scheduler ownership, failed-job alerting.
- Observability: structured logs, metrics, tracing, error tracking, dashboards, SLOs/error budgets, alert routing, status page, incident/postmortem runbooks.
- Security programme: OWASP ASVS 5.0.0 mapping, SAST/DAST/dependency/SBOM gates, pen test, vulnerability SLAs, audit-log export/SIEM.
- Quality gates: automated browser E2E, automated accessibility, visual regression, load/smoke tests, backup/restore and rollback rehearsals.
- Root-cause local MariaDB 11.8.6 vs CI combined-suite DB-lock flakiness; P0 exit review.
- Open decisions from `PRODUCTION-READINESS-TODO.md`: phase owners/launch window/budget; topology/data residency/RPO-RTO/support model; SAML/OIDC/SCIM + MFA choice; standards certification scope (LTI/SCORM/xAPI/QTI); retention/legal holds/DSAR SLAs; accessibility ACR author/reviewer; commerce/entitlement ownership (deferred); ESPOKE/ISPOKE and host deployment model; UI design/accessibility review.

**P1–P5 (gated; do not start before entry gates are agreed)**
- P1 Teaching core (assessments to certificates), P2 Interoperability, P3 Identity/privacy/accessibility/localisation, P4 Analytics/support/operations maturity, P5 SStack adapter and hosted cutover. See `meta/docs/PRODUCTION-READINESS-PLAN.md` for exit gates.

**Explicitly not approved**
- Monolithic client-side SPA, JWT/bearer-token auth, and client-side routing for auth/admin/token routes remain unapproved. PWA manifest, service worker, and offline-cache implementation also remain unapproved pending review of the mobile-first PWA proposal and an explicit implementation decision.

---

## 10. Known pitfalls and operational notes

1. **Stale Composer classmap in long-running Apache workers:** after moving classes or changing autoload, run `composer dump-autoload --optimize` and gracefully reload local Apache (`kill -USR1` master PID). Symptom: `include(.../src/Kernel.php): No such file`.
2. **`config/reference.php`** is generated and ignored; it contains old example paths (`../src/`) and must not be edited/committed.
3. **Tests that seed DB before client creation:** `DatabaseWebTestCase::truncate()` boots the kernel; tests override `client()` with `self::ensureKernelShutdown(); return parent::client();` before creating fixtures/clients (see `OrganisationAccessTest`, `SpaSecurityGuardrailsTest`, `EnrollmentLearningFlowTest`).
4. **CSRF tokens in tests:** set `_csrf/<tokenId>` in the current session or read `_csrf_token` from forms. For SPA mutations the token ID is `spa_api`; header is `X-CSRF-Token`. For MPA fallback forms token IDs are `lesson_progress`, `complete_enrollment`, `cancel_enrollment`, etc.
5. **SPA mutation guard requires configured origin:** `APP_BASE_URL` origin (test env `http://localhost:8000`); tests set `HTTP_ORIGIN` to that exact origin even though KernelBrowser request host may be `localhost` without port. `Sec-Fetch-Site: same-origin` can also satisfy same-origin assurance, but at least one of `Origin`/`Sec-Fetch-Site` is required.
6. **CSP blocks inline scripts/styles:** use only self-hosted JS/CSS; external module import `../spa-api.js` works. If adding scripts, extend base `{% block scripts %}` and use module URLs. Do not add external fonts/CDNs; `DesignTokensTest` checks local assets.
7. **`VersionPinnedLearningTest` XSS assertion:** it allows the legitimate module `<script>` tag now; keep checks that injected payloads (`alert("v1")`, `<script>alert`) are absent from sanitized lesson content.
8. **`Organisation` spelling:** project code/docs use British `Organisation`; template paths and route names use `organisation`.
9. **Local PHP secrets:** `.env.local` is untracked; never copy its `DATABASE_URL` into tracked docs/commits. Test DB must be `lms_test` to avoid clobbering local dev data.
10. **No Node tooling in repo:** no `package.json`, no Playwright test package, no bundler. Vanilla ES modules are served directly; if adding automated browser tests, do not introduce a build step without user approval.
11. **CI semantic:** `composer validate`, `composer audit`, no `doctrine/orm`, CS fixer dry run, PHPStan max, unit + architecture, `ConfigFormatTest` for the YAML guard, `lint:container --env=test`, `lint:container --env=dev`, and `lint:twig templates --env=test`; integration matrix runs migrations then integration + functional on MySQL 8.4 and MariaDB 12.3. Keep both green.
12. **Local dev browser testing:** use `http://127.0.0.1:8082`; local accounts exist for learner/admin testing but credentials are not stored in the repo/AGENTS.md (ask user or inspect local setup without persisting secrets). Cache-bust CSS/JS query strings when changing assets (`?v=...`).
13. **`meta/external/` YAML guard exception:** the committed third-party reference kit contains `genezio.yaml` and a nested `.github/workflows/main.yml`; `ConfigFormatTest::testCiWorkflowIsTheOnlyProjectYaml()` excludes `meta/external/` so `.github/workflows/ci.yml` remains the sole project YAML. Do not remove that exclusion or import these reference files into the app; the nested clone `.git` was removed before commit.
14. **Maintained-doc sync:** `README.md`, `PRODUCTION-READINESS-TODO.md`, `HYBRID-SPA-ARCHITECTURE-PLAN.md`, `MATERIAL-DESIGN-UI-UX-MIGRATION.md`, and this file must be updated when implementation status changes; do not rewrite historical snapshot documents’ captured facts.

---

## 11. Documentation reading order

Start with:
1. `README.md` — top-level status, commands, doc index.
2. `meta/docs/README.md` — documentation home by audience and topic.
3. `meta/docs/PROJECT-OVERVIEW.md` — plain-language scope, users, capabilities, gaps, and roadmap.
4. `meta/docs/USER-GUIDE.md` — role-based user flows and troubleshooting (when touching user-facing behavior).
5. `meta/docs/TECHNICAL-MANUAL.md` — complete technical reference (setup, config, architecture, domains, routes, security, UI, testing, operations).
6. `meta/docs/AI-AGENT-GUIDE.md` — agent task playbooks, verification matrix, pitfalls, and handoff template.
7. `meta/docs/PROJECT-STATUS.md` — maintained finished/current/unfinished work snapshot.
8. `meta/docs/GLOSSARY.md` — maintained project terminology.
9. `meta/docs/HYBRID-SPA-ARCHITECTURE-PLAN.md` — if touching SPA/JS/SPA API/security.
10. `meta/docs/PRODUCTION-READINESS-PLAN.md` + `PRODUCTION-READINESS-TODO.md` — if touching P0/P1+ scope.
11. `meta/docs/MATERIAL-DESIGN-UI-UX-MIGRATION.md` + `MATERIAL-DESIGN-TOKENS.md` — if touching templates/CSS.
12. Domain docs:
   - `meta/docs/IDENTITY-ORGANISATION.md`
   - `meta/docs/COURSE-CONTENT.md`
   - `meta/docs/ENROLLMENT-LEARNING.md`
   - `meta/docs/SHARED-INFRASTRUCTURE.md`
   - `meta/docs/SSTACK-MVC-SERVICE-MANIFEST.md`
13. Migration/history (read-only context, historical paths preserved):
   - `meta/docs/MVC-MIGRATION-TODO.md`
   - `meta/docs/TEMPORARY-MVC-MIGRATION-ARCHITECTURE.md`
   - `meta/docs/migration-baseline/BASELINE.md`
   - `meta/docs/YAML-TO-TOML-CONFIG-MIGRATION*.md`
   - `meta/docs/SPEC-001-v2.1.md` and `DELIVERABLE-*` / `PHASE-1-*` historical docs.

When a document and current code disagree, verify against code/tests first and update the current-state document; do not silently alter historical documents’ captured facts.

---

## 12. First actions for any agent session

1. Run `git status --short`, `git log --oneline -5`, and (`if available`) `gh pr list --state open` to detect uncommitted work/open PRs. Do not discard uncommitted user or agent work.
2. Read `README.md`, `meta/docs/PROJECT-STATUS.md`, `meta/docs/GLOSSARY.md`, and the relevant doc(s) above for the requested task (including the overview/user/technical/agent guides as applicable).
3. Check architecture tests and existing test patterns before editing.
4. For UI/JS work: follow M3 tokens/CSP/no-build constraints; run Twig lint, unit/architecture/functional, and browser/manual viewport checks when tooling is available.
5. For PHP work: keep thin controllers and service-level policy; update docs/trackers; run full local checks when the environment permits.
6. If the user authorizes the PR workflow and `gh`/push access is available, create a branch, commit with a conventional prefix, push a PR, wait for both CI database jobs + quality job, merge when eligible, and update README/trackers with the merged state. If not, leave local commits or a patch/diff, state which checks ran, and report what remains for a maintainer.
