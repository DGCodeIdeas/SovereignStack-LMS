# SovereignStack-LMS — Technical Manual

| Field | Value |
|---|---|
| Document ID | SS-LMS-TECH-MANUAL-001 |
| Version | 1.0 — complete technical reference |
| Date | 2026-12-27 |
| Audience | Developers, architects, technical leads, operators, security reviewers, QA engineers |
| Code baseline | `main` at `a2470da`; application features merged through PR #53 |
| Related docs | [Project overview](PROJECT-OVERVIEW.md), [User guide](USER-GUIDE.md), [AI agent guide](AI-AGENT-GUIDE.md), [Project status](PROJECT-STATUS.md), [Glossary](GLOSSARY.md), [Shared infrastructure](SHARED-INFRASTRUCTURE.md), [Identity and organisation](IDENTITY-ORGANISATION.md), [Course content](COURSE-CONTENT.md), [Enrollment and learning](ENROLLMENT-LEARNING.md), [Hybrid SPA plan](HYBRID-SPA-ARCHITECTURE-PLAN.md), [Mobile-first PWA plan](MOBILE-FIRST-PWA-TRANSFORMATION-PLAN.md), [Production readiness plan](PRODUCTION-READINESS-PLAN.md) |

This manual describes the repository as implemented and tested. Planned or gated work is labelled as such.

---

## 1. System summary and constraints

### 1.1 Technology stack

| Area | Implementation |
|---|---|
| Language | PHP `>=8.4` (platform pinned to `8.4.27`) |
| Framework | Symfony `7.4.*` (currently `7.4.27`) |
| Persistence | Doctrine DBAL `^4.5`, Doctrine Migrations `^3.8`; **no Doctrine ORM** |
| Databases | MySQL 8.4 LTS and MariaDB 12.3 LTS (both required in CI; SQLite not supported) |
| Templates | Twig (`symfony/twig-bundle`) |
| Config | Native Symfony PHP arrays + `config/app.toml` via `internal/toml`; no project config YAML |
| UI | Owned Material Design 3 CSS, self-hosted Roboto/Material Symbols, vanilla ES modules for islands |
| Tests | PHPUnit `^11.5` |
| Static analysis | PHPStan `^1.12`, level max (with Symfony/Doctrine extensions) |
| Style | PHP-CS-Fixer `^3.65` |
| HTML sanitization | `symfony/html-sanitizer` behind `SymfonyHtmlSanitizer` |
| Mail | Symfony Mailer (`MAILER_DSN`) through `SymfonyAccountMailer` |
| Async prototype | Symfony Messenger with Doctrine transport and prototype handlers |
| CI | GitHub Actions `.github/workflows/ci.yml` (only project YAML) |
| License | Apache-2.0 |

### 1.2 Non-negotiable architectural constraints

- Application code lives at the project root; `src/` must remain absent.
- `meta/docs/` and `meta/scripts/` hold non-runtime material; docs/scripts must not return to the root.
- All 49 baseline `app_*` routes remain intact and route-parity tested.
- Auth, verification, password-reset, account-password, admin, and token routes remain server-rendered MPA.
- No monolithic SPA, no JWT/bearer browser authentication, no PWA manifest/service worker/offline cache (PWA implementation is not approved).
- No React/Vue/Bootstrap/Tailwind, no external CDNs, no JavaScript build step required.
- Services are HTTP/View-free; Models are framework/database-free; Repositories are HTTP/View-free; Controllers do not use DBAL directly.
- Audit log writes in services stay inside the transaction.
- Strict CSP forbids inline scripts/styles and external assets. No user/course/enrollment data, grades, drafts, or CSRF tokens may be placed in `localStorage`, `sessionStorage`, `IndexedDB`, or service-worker cache.
- No secrets, credentials, or `.env.local` content may be committed.

### 1.3 Current feature status

| Area | Status |
|---|---|
| Identity, account, verification, login/logout, password reset/change | Implemented |
| Organisation membership, RBAC, admin role/status management | Implemented |
| Course authoring/versioning/publishing and HTML sanitization | Implemented |
| Learner catalogue, enrolment, progress, completion, cancellation | Implemented |
| SPA-0 `/spa-api/` guardrails | Implemented (PR #47) |
| SPA-1 learner workspace island and BFF | Implemented (PR #48) |
| Material Design 3 UI0 + UI1 | Implemented |
| UI2–UI4 | Pending |
| SPA-2 Course Studio / SPA-3 filtering & QA | Pending |
| Mobile-first/PWA implementation | Proposal only; not approved |
| P0-CFG configuration cutover C0–C4 | Complete |
| Remaining P0 and P1–P5 | Pending/gated; see §13 |

---

## 2. Repository layout

```text
/
├── Controller/              Thin HTTP controllers (attribute routes)
├── Model/                   Framework-free entities, value objects, enums, exceptions
├── Repository/              DBAL repository interfaces/implementations
├── Security/                Symfony Security adapters, permission checker, SPA guards
├── Service/                 Use cases, commands, queries, contracts, policies, sanitization
├── Support/                 Transactions, audit, outbox, problem JSON, correlation, storage, mail
├── Command/                 Symfony console commands
├── Form/                    Form types (available layer; currently minimal/unused)
├── Integration/SStack/      Future SStack seam; no runtime SStack code
├── Kernel.php               Symfony kernel class (Composer classmap)
├── config/
│   ├── app.toml             Owned application settings
│   ├── packages/            Native PHP Symfony config
│   ├── routes/              PHP route imports + test-only routes
│   ├── services.php         Per-directory PSR-4 wiring and interface aliases
│   └── services_test.php    Test-only controller wiring
├── migrations/              Five Doctrine migration classes
├── public/
│   ├── index.php
│   └── assets/
│       ├── css/             tokens.css, material-symbols.css, base.css, components.css
│       ├── fonts/           Self-hosted Roboto + Material Symbols
│       └── js/              spa-api.js + islands/learner-workspace.js
├── templates/               Twig templates for MPA pages
├── tests/
│   ├── Unit/
│   ├── Architecture/
│   ├── Integration/
│   ├── Functional/          Database-backed HTTP/kernel tests + Fixtures
│   └── Support/Fakes/
├── meta/
│   ├── README.md
│   ├── docs/                Current and historical documentation
│   ├── external/            Committed third-party UI reference material
│   └── scripts/             lms-server + Apache/systemd templates
├── bin/console
├── composer.json / composer.lock
├── phpstan.neon
├── phpunit.xml.dist
├── .php-cs-fixer.php
├── AGENTS.md
└── README.md
```

Important exclusions:

- `config/reference.php` is generated/ignored; do not edit or commit.
- `var/` and `vendor/` are generated/ignored.
- `meta/external/` is third-party UI reference material only; never import it into runtime.
- Historical docs may retain old `src/`, `docs/`, or `scripts/` paths; current live paths are root code and `meta/`.

---

## 3. Local development and operation

### 3.1 Prerequisites

- PHP 8.4 with `fileinfo`, `json`, `mbstring`, `pdo`, `pdo_mysql`; `pcntl` for the admin concurrency integration test.
- Composer 2.
- MySQL 8.4 or MariaDB 12.3; local baseline uses MariaDB.
- Optional: Apache `mod_php` + `systemd` + `pkexec` for the managed local server.
- No Node.js/npm build step is required; vanilla ES modules are served directly.

### 3.2 Install and configure

```bash
composer install
```

Environment files:

- `.env` — committed local defaults.
- `.env.local` — gitignored local DB/URL/secrets; required for local dev.
- `.env.test` — committed test defaults targeting `lms_test`.

Relevant environment values:

- `APP_ENV`, `APP_DEBUG`, `APP_SECRET`
- `APP_BASE_URL` (local default `http://127.0.0.1:8082`; test default `http://localhost:8000`)
- `DATABASE_URL` (local MySQL/MariaDB DSN; tests must use a test DB such as `lms_test`)
- `MAILER_DSN`
- `MESSENGER_TRANSPORT_DSN`, `MESSENGER_FAILED_TRANSPORT_DSN`

Run migrations:

```bash
php bin/console doctrine:migrations:migrate --no-interaction
```

For tests:

```bash
export DATABASE_URL="mysql://<user>:<password>@127.0.0.1:3306/lms_test?charset=utf8mb4"
php bin/console doctrine:migrations:migrate --env=test --no-interaction --allow-no-migration
```

Use credentials from `.env.local`; never commit them.

### 3.3 Local HTTP server

The local helper is `meta/scripts/lms-server`. It manages a dedicated Apache/systemd instance, bound to loopback only, serving `http://127.0.0.1:8082`.

```bash
./meta/scripts/lms-server enable      # install/render/enable/start (pkexec)
./meta/scripts/lms-server toggle      # start/stop (pkexec)
./meta/scripts/lms-server status      # service state + /health + /ready
./meta/scripts/lms-server start|stop|restart|disable|logs|config|doctor|uninstall
```

- Privileged actions use `pkexec`, never `sudo`.
- Local paths: `~/.local/share/sovereignstack-lms/apache/{httpd.conf,logs,run}` and `php-sessions/`.
- Defaults: `LMS_HOST=127.0.0.1`, `LMS_PORT=8082`; override before `enable`.
- If the port changes, update `APP_BASE_URL` in `.env.local` and re-run `enable`.
- After moving classes/autoload: `composer dump-autoload --optimize` then reload Apache.
- Graceful reload without root: `kill -USR1 "$(cat ~/.local/share/sovereignstack-lms/apache/run/apache.pid)"`.
- After the `meta/` relocation, run `enable` once to refresh the installed systemd `Documentation` path.

### 3.4 First platform administrator

```bash
php bin/console app:bootstrap-platform-admin
```

The interactive command creates the first global platform administrator and aborts if one already exists.

### 3.5 Development commands

```bash
composer dump-autoload --optimize
composer validate --strict --no-check-publish
composer audit
php bin/console lint:container --env=test
php bin/console lint:container --env=dev
php bin/console lint:twig templates --env=test
php bin/console debug:router --env=test

composer static-analysis        # PHPStan level max
composer cs-check               # CS-Fixer dry run
composer cs-fix                 # apply CS fixes

vendor/bin/phpunit --testsuite unit,architecture
vendor/bin/phpunit --testsuite integration
vendor/bin/phpunit --testsuite functional
```

### 3.6 Current verification baseline

At the last verified snapshot (code state merged through PR #53):

- Unit + architecture: 416 tests / 5041 assertions.
- Integration: 150 tests / 919 assertions.
- Functional: 89 tests / 3195 assertions.
- PHPStan level max: no errors (upstream upgrade advisory only).
- PHP CS Fixer: no fixable files.
- CI matrix: quality job + integration/functional on MySQL 8.4 and MariaDB 12.3.
- Pre-existing PHPUnit deprecation notices: 65 unit+architecture, 27 integration, 9 functional.

Local caveat: generated `.playwright-mcp/` artifacts may contain YAML and break `ConfigFormatTest`; remove them before running architecture tests.

---

## 4. Configuration reference

### 4.1 Native PHP configuration

Config files live under `config/packages/`:

- `framework.php` — secret, session cookie settings (`HttpOnly`, `SameSite=Lax`, `gc_maxlifetime=1800`), test mode.
- `security.php` — password hashers, provider, firewalls, access control.
- `doctrine.php` — DBAL connection from `DATABASE_URL`.
- `doctrine_migrations.php` — migration configuration.
- `mailer.php` — mailer DSN.
- `messenger.php` — Doctrine transport, failure transport, retry strategy, prototype routing.
- `monolog.php` — stream log in non-test, test handler in test.
- `twig.php` — Twig configuration.

`config/services.php` loads `AppConfig::load(config/app.toml)` as parameters, registers per-root namespaces, aliases interfaces to implementations, and supplies scalar config arguments. `Security/SpaMutationGuardSubscriber` receives `%app.base_url%`; `LocalFileStorage` receives storage root/size; `SymfonyHtmlSanitizer` receives force-HTTPS; `SymfonyAccountMailer` receives base URL and mail-from.

### 4.2 `config/app.toml`

| Key | Purpose |
|---|---|
| `app.prototype_event_table` | Prototype Messenger event table name |
| `app.prototype_failure_table` | Prototype Messenger failure table name |
| `app.file_storage_root` | Private file-storage root (`%kernel.project_dir%/var/storage`) |
| `app.file_storage_max_bytes` | Upload limit (`10485760` = 10 MiB) |
| `app.base_url` | `%env(APP_BASE_URL)%`; used for same-origin guard and links |
| `app.mail_from` | Account mail sender |
| `app.html_sanitizer_force_https` | Forces HTTPS in sanitized HTML links/media |

`AppConfig` rejects missing keys, unknown keys, and wrong scalar types. The TOML parser is `internal/toml`.

### 4.3 Config format guard

`ConfigFormatTest` ensures the only project YAML/YML file is `.github/workflows/ci.yml`. Third-party reference files under `meta/external/` are excluded from that check. Do not add YAML config.

---

## 5. Architecture and request lifecycle

### 5.1 Layers and dependency rules

| Layer | Location | Responsibility | Constraints |
|---|---|---|---|
| HTTP adapter | `Controller/` | Route attributes, request parsing, CSRF checks for MPA forms, rendering Twig or JSON, exception translation | No DBAL or legacy repository imports; delegate business rules to services |
| Use cases | `Service/` | Commands/queries, policies, transactional operations, sanitization, cross-module contracts | No HttpFoundation/HttpKernel/Routing/Twig dependencies |
| Domain model | `Model/` | Entities, value objects, enums, domain exceptions | Framework/database-free |
| Persistence | `Repository/` | Repository interfaces + DBAL implementations | No HTTP/View dependencies |
| Security | `Security/` | User provider, password hasher adapter, permission checker, session/SPA guards, entry point | Uses Support contracts for problem JSON/correlation |
| Shared infra | `Support/` | DB transactions/codecs, audit, outbox, errors, problem responses, correlation, storage, clock, IDs, mail, prototype Messenger | No domain policy; reusable contracts |
| Console | `Command/` | Symfony console adapter | Delegates to service/repositories |
| Integration seam | `Integration/SStack/` | Future host adapter only | Empty until SStack contracts are accepted |
| Kernel | `Kernel.php` | Symfony kernel bootstrap | Composer classmap |

Architecture tests enforce legacy trees remain absent, Models/Services/Repositories boundaries, audit transaction placement, mail confinement, canonical contracts, config format, layout, and token rules.

### 5.2 Request lifecycle

1. Symfony front controller (`public/index.php`) boots the kernel via Runtime.
2. Correlation listener assigns/validates `X-Correlation-ID` (`CorrelationIdSubscriber`, `CorrelationIdHolder`).
3. Session and security firewalls authenticate the request (`main` or `spa_api`).
4. `SessionSecuritySubscriber` validates active status, user `updatedAt` stamp, and maximum session age; invalid MPA sessions redirect to `/login`; invalid SPA sessions return JSON 401.
5. `SpaMutationGuardSubscriber` validates SPA mutations (same-origin, JSON, CSRF).
6. Router maps the request to a controller; the controller calls services.
7. Services enforce permissions and tenant boundaries, open DB transactions through `TransactionManagerInterface`, write audit and outbox rows inside the transaction, and return model/value objects or documented arrays.
8. Controllers render Twig/redirect/JSON or let typed exceptions propagate.
9. `ProblemResponseListener` maps uncaught exceptions to RFC 7807 problem responses.
10. Response listeners add no-store caching and security headers (`NoStoreResponseSubscriber`, `SecurityHeadersSubscriber`).

### 5.3 Error and status mapping

Problem types are prefixed by `https://sovereignstack.dev/problems/`; response content type is `application/problem+json; charset=utf-8`.

| Failure | Status | Type | Detail behavior |
|---|---:|---|---|
| `ModelException` | 422 | `model-violation` | Exception message |
| `ApplicationException` | 400 | `application-error` | Exception message |
| `ValidationException` | 400 | `validation-failed` | Message + `errors` object |
| `NotFoundException` | 404 | `not-found` | Message |
| `ConflictException` | 409 | `conflict` | Message |
| `ForbiddenException` | 403 | `forbidden` | Message |
| `HttpExceptionInterface` | its status | `http-{status}` | Fixed safe status text |
| Other `Throwable` | 500 | `internal-error` | Fixed `An unexpected error occurred.` |

No-leak rule: 500 responses omit exception class/file/line/trace/SQL/DSN/raw message. `instance` is the path only (query excluded); correlation ID is included in the payload and response header.

### 5.4 Transactions, audit, and outbox

- Services call `TransactionManagerInterface::transactional(callable)`; controllers/services/models must not call `beginTransaction()`/`commit()` directly.
- DBAL savepoints provide nested transactions; exceptions roll back and rethrow unchanged.
- `DbalAuditLogger` writes immutable `audit_events`; architecture tests enforce placement inside service transactions.
- `DbalOutboxWriter` writes transactional `outbox_messages` rows for later delivery. Delivery/relay is not implemented yet; event names include `EnrollmentCreated`, `EnrollmentCancelled`, `EnrollmentCompleted`.
- Mail sending happens after commit; transport failures are logged without rolling back account/token/audit changes.

### 5.5 SStack seam

`Integration/SStack/` is empty. No SStack runtime imports are allowed. `SSTACK-MVC-SERVICE-MANIFEST.md` documents the future adapter shape: PSR-7 context mapping to typed service inputs, output/exception mapping, DBAL compatibility, outbox relay, identity/tenancy mapping, and the ESPOKE/ISPOKE host decision. The standalone Symfony application remains authoritative and deployable indefinitely.

---

## 6. Domain reference

### 6.1 Identity and organisation

Tables: `users`, `user_profiles`, `user_tokens`, `roles`, `permissions`, `role_permissions`, `user_roles`, `organisations`, `organisation_memberships`.

Key behavior:

- Registration creates user/profile, assigns global `lms:learner`, issues a 24h email-verification token, and audits inside a transaction; verification mail is sent post-commit.
- Verification activates a `pending_verification` user after consuming a single-use SHA-256-hashed token.
- Password reset requests return a generic response for unknown/inactive accounts; active accounts receive a 1h single-use reset token.
- Password change/reset enforces policy and stores a hash; passwords are never stored/logged raw.
- Login throttling is 5 attempts/15 minutes by IP. After 5 consecutive failures for an account, it locks for 15 minutes; success resets the counter.
- Sessions regenerate on login, use `HttpOnly`/`SameSite=Lax` cookies, idle lifetime 1800s, absolute max 28800s.
- `SessionSecuritySubscriber` revokes sessions on inactive status, changed `updatedAt` stamp, or expired login age. SPA revocation reason values: `status_inactive`, `user_changed`, `session_expired`.
- Roles are seeded with fixed UUIDs. `platform:admin` is global-only; `lms:admin`, `lms:instructor`, `lms:learner` may be global or organisation-scoped.
- 20 seeded permission codes: `course.create`, `course.update`, `course.publish`, `course.archive`, `course.view`, `enrollment.create`, `enrollment.cancel.self`, `enrollment.cancel.other`, `enrollment.view.self`, `enrollment.view.any`, `progress.record.self`, `progress.view.self`, `progress.view.any`, `organisation.members.view`, `organisation.members.manage`, `user.roles.assign`, `user.manage`, `audit.view`, `file.upload`, `file.download`.
- Global role assignments (`organisation_id IS NULL`) remain effective regardless of membership. Organisation-scoped assignments are effective only with an active membership; ending membership revokes them immediately.
- `AdminService` guards the last active global platform administrator and serializes role/status changes with row locks. Self-suspend/deactivate controls are hidden in UI; service rules enforce guards.
- Admin user operations: search, detail, assign/revoke role, suspend/deactivate/reactivate. Audit events for global actions use `organisation_id = NULL`; scoped events carry the organisation.

Detailed contract: [Identity and organisation](IDENTITY-ORGANISATION.md).

### 6.2 Course content

Tables: `courses`, `course_versions`, `course_modules`, `lessons`, `lesson_contents`, `course_categories`, `course_category_assignments`, `course_instructors`.

Key behavior:

- `CourseVisibility`: `public`, `organisation_only`, `restricted`, `archived`.
- `CourseVersionStatus`: `draft`, `review`, `published`, `archived`.
- Lifecycle: `draft` → submit → `review`; reject → `draft`; publish → `published`; archive → `archived`; published/archived → new draft version.
- Only draft versions are editable. `CourseVersion::assertEditable()` plus DB trigger `trg_course_versions_prevent_content_update` protect published/archived content.
- Module/lesson ordering is dense zero-based positions with unique constraints. Reorder validates exact child sets and uses a two-phase negative-position update inside a transaction.
- Lesson HTML is sanitized on write by `SymfonyHtmlSanitizer`: allowed structural/text/media tags, stripped scripts/styles/iframes/objects/embeds and handlers/inline styles, restricted URL schemes (`http`, `https`, `mailto`), dangerous CSS/attributes removed, optional HTTPS forcing.
- Publishing requires review status, a required module with content, and at least one required lesson; it locks the latest version row inside the transaction, checks criteria, updates course pointers, and audits.
- Publish/reject/archive require scoped `user.manage`; instructors can submit for review but not approve their own content.
- Instructors are direct course-level assignments with inclusive `effective_from` and exclusive optional `effective_until`; end must be after start. Assignments persist independently of organisation memberships.
- Course authoring services: `CourseAuthoringService` (list/read/create/update/modules/lessons/content/instructors) and `CoursePublishingService` (submit/reject/publish/archive/new draft).

Detailed contract: [Course content](COURSE-CONTENT.md).

### 6.3 Enrollment and learning

Tables: `enrollments`, `module_progress`, `lesson_progress`, `course_completions`.

Key behavior:

- Enrollments are version-pinned to the current published `course_version_id`; later course publications do not alter existing content.
- `EnrollmentStatus`: `active`, `completed`, `cancelled`. Generated `_active_flag` plus unique `uq_active_enrollment` limits one active row per learner/course while preserving history.
- Re-enrolment creates a new row bound to the then-current published version.
- `ProgressStatus`: `not_started`, `in_progress`, `completed`. Transitions are monotonic; repeats are idempotent no-ops; backwards/stale writes raise `ProgressConflictException`.
- `LearningService` locks the enrollment row, retries conflicting progress transactions up to 3 times, updates lesson/module progress with compare-and-set `version` predicates, and writes audit/outbox.
- Module progress is derived: completed only when the module has lessons and all module lessons are completed.
- Completion requires at least one required module and all required modules complete; optional modules do not block. Completion inserts exactly one `course_completions` row; repeats are idempotent.
- `EnrollmentAccessPolicy` enforces learner self-access, manager view access with `enrollment.view.any`, admin completion with scoped `user.manage`, and active-membership requirements for self-enrolment.
- `EnrollmentWorkspaceQuery` shares pinned course content/progress shaping between MPA and BFF. It returns `enrollment`, `course`, `modules`, and `summary`.
- Outbox events: `EnrollmentCreated`, `EnrollmentCancelled`, `EnrollmentCompleted` with minimal payloads and no credentials.

Detailed contract: [Enrollment and learning](ENROLLMENT-LEARNING.md).

### 6.4 Catalogue and admin

- `LearnerCourseCatalog` provides learner catalogue and preview over course/enrollment content providers scoped by active organisation memberships.
- `AdminService` provides search/detail/role/status operations; `/admin/users/**` renders the server-side admin UI.
- Health endpoints `/health` and `/ready` use `HealthController` and `ConnectionHealthChecker`.

---

## 7. Route and API reference

### 7.1 Baseline + SPA routes (53 total: 49 `app_*` + 4 `spa_*`)

| Route | Methods | Path | Purpose |
|---|---|---|---|
| `app_health` | GET | `/health` | Liveness |
| `app_ready` | GET | `/ready` | Readiness/DB check |
| `app_dashboard` | GET | `/` | Redirect to account or login |
| `app_login` | ANY | `/login` | Login page/form-login check |
| `app_register` | GET/POST | `/register` | Registration |
| `app_verify_email` | GET | `/verify/email/{token}` | Email verification |
| `app_request_password_reset` | GET/POST | `/reset-password` | Request reset |
| `app_reset_password` | GET/POST | `/reset-password/{token}` | Perform reset |
| `app_account` | GET | `/account` | Account, roles, permissions |
| `app_change_password` | GET/POST | `/account/password` | Change password |
| `app_logout` | GET | `/logout` | Baseline GET (405 for authenticated) |
| `security_logout_post` | POST | `/logout` | CSRF logout |
| `app_admin_users` | GET | `/admin/users` | User search/list |
| `app_admin_user_show` | GET | `/admin/users/{id}` | User detail |
| `app_admin_user_role_assign` | POST | `/admin/users/{id}/roles` | Assign global/org role |
| `app_admin_user_role_revoke` | POST | `/admin/users/{id}/roles/revoke` | Revoke role |
| `app_admin_user_deactivate` | POST | `/admin/users/{id}/deactivate` | Deactivate |
| `app_admin_user_reactivate` | POST | `/admin/users/{id}/reactivate` | Reactivate |
| `app_admin_suspend_user` | POST | `/admin/users/{id}/suspend` | Suspend |
| `app_organisations` | GET | `/organisations` | Active organisations list |
| `app_organisation_create` | POST | `/organisations` | Create organisation (`user.manage`) |
| `app_organisation_members` | GET | `/organisations/{organisationId}/members` | Members list |
| `app_organisation_member_add` | POST | `/organisations/{organisationId}/members` | Add member |
| `app_organisation_member_end` | POST | `/organisations/{organisationId}/members/{userId}/end` | End membership |
| `app_courses` | GET | `/courses` | Authoring course list |
| `app_course_new` | GET | `/courses/new` | New course form |
| `app_course_create` | POST | `/courses` | Create draft |
| `app_course_edit` | GET | `/courses/{courseId}` | Edit page |
| `app_course_update` | POST | `/courses/{courseId}` | Update metadata/visibility |
| `app_course_module_add` | POST | `/courses/{courseId}/modules` | Add module |
| `app_course_module_remove` | POST | `/courses/{courseId}/modules/{moduleId}/delete` | Remove module |
| `app_course_modules_reorder` | POST | `/courses/{courseId}/modules/reorder` | Reorder modules |
| `app_course_lesson_add` | POST | `/courses/{courseId}/modules/{moduleId}/lessons` | Add lesson |
| `app_course_lesson_remove` | POST | `/courses/{courseId}/modules/{moduleId}/lessons/{lessonId}/delete` | Remove lesson |
| `app_course_lessons_reorder` | POST | `/courses/{courseId}/modules/{moduleId}/lessons/reorder` | Reorder lessons |
| `app_course_lesson_content` | POST | `/courses/{courseId}/lessons/{lessonId}/content` | Save sanitized HTML/metadata |
| `app_course_submit` | POST | `/courses/{courseId}/submit` | Submit review |
| `app_course_reject` | POST | `/courses/{courseId}/reject` | Reject to draft |
| `app_course_publish` | POST | `/courses/{courseId}/publish` | Publish version |
| `app_course_archive` | POST | `/courses/{courseId}/archive` | Archive version |
| `app_course_new_draft` | POST | `/courses/{courseId}/draft` | Create next draft |
| `app_course_instructor_assign` | POST | `/courses/{courseId}/instructors` | Assign instructor |
| `app_learn_courses` | GET | `/learn/courses` | Learner catalogue |
| `app_learn_course` | GET | `/learn/courses/{courseId}` | Learner course preview |
| `app_enrollments` | GET | `/enrollments` | My enrollments |
| `app_enroll_course` | POST | `/courses/{courseId}/enroll` | Enrol |
| `app_enrollment_show` | GET | `/enrollments/{enrollmentId}` | Learner workspace (supports `?lesson=`) |
| `app_lesson_progress` | POST | `/enrollments/{enrollmentId}/lessons/{lessonId}/progress` | MPA progress fallback |
| `app_complete_enrollment` | POST | `/enrollments/{enrollmentId}/complete` | MPA completion fallback |
| `app_cancel_enrollment` | POST | `/enrollments/{enrollmentId}/cancel` | MPA cancel fallback |
| `spa_enrollment_show` | GET | `/spa-api/v1/enrollments/{enrollmentId}` | SPA workspace JSON |
| `spa_lesson_progress` | POST | `/spa-api/v1/enrollments/{enrollmentId}/lessons/{lessonId}/progress` | SPA progress |
| `spa_enrollment_complete` | POST | `/spa-api/v1/enrollments/{enrollmentId}/complete` | SPA complete |
| `spa_enrollment_cancel` | POST | `/spa-api/v1/enrollments/{enrollmentId}/cancel` | SPA cancel |

Test-only routes (test env only): `/spa-api/v1/probe` (`spa_probe`) and `/_test/problem/{type}`. They are not in dev/prod.

### 7.2 SPA-1 BFF contract

`GET /spa-api/v1/enrollments/{enrollmentId}` returns:

```json
{
  "enrollment": { "id": "...", "status": "active", "courseId": "...", "courseVersionId": "...", "lessonProgress": [], "moduleProgress": [], "completion": null },
  "course": { "id": "...", "versionId": "...", "title": "..." },
  "modules": [
    {
      "id": "...",
      "title": "...",
      "isRequired": true,
      "status": "in_progress",
      "lessons": [{ "id": "...", "title": "...", "contentHtml": "...", "status": "completed" }]
    }
  ],
  "summary": { "totalLessons": 2, "completedLessons": 1 }
}
```

- `POST .../lessons/{lessonId}/progress` body: `{"status":"in_progress"|"completed"}`.
- `POST .../complete` body: `{}`.
- `POST .../cancel` body: `{}`.
- Mutation responses return the same workspace shape plus `message`.
- Body rules: max 64 KiB, JSON depth 32, object-only, `Content-Type: application/json`; validation failures are 400 problem JSON with `errors`.
- Errors flow through `ProblemResponseListener`: 400/403/404/409/422/500; SPA auth/session loss is 401 problem JSON with `X-Auth-Redirect: /login`.
- Enrollment ID/lesson ID route requirements accept UUID format.

---

## 8. Security, sessions, and HTTP

### 8.1 Firewalls and access control

| Firewall/pattern | Behavior |
|---|---|
| `dev` (`^/(_(profiler|wdt)|css|images|js)/`) | Unsecured tooling/assets |
| `spa_api` (`^/spa-api/`) | Lazy provider, shared `main` context, `SpaAuthenticationEntryPoint` |
| `main` (default) | Lazy provider, form login, POST CSRF logout, throttling |

Public paths: `/_test`, `/health`, `/ready`, `/login`, `/register`, `/verify/email`, `/reset-password`, `/assets`. `/spa-api/` and all other paths require `ROLE_USER`.

### 8.2 Login, sessions, tokens

- Password hashing via Symfony password hashers using `auto` for `SecurityUser`/`PasswordUser`.
- Login uses email/password, CSRF, active status, throttling, and session regeneration.
- Idle session expiry `gc_maxlifetime=1800`; absolute max 28800 seconds.
- Cookies: `HttpOnly`, `SameSite=Lax`, secure auto.
- `SessionSecuritySubscriber` checks active status, `_security_user_updated_at`, `_security_login_at`; revokes invalid sessions and audits `user.session_revoked`.
- Verification token TTL 24h; reset token TTL 1h; raw token not stored; SHA-256 hash persisted; single-use; replacement invalidates old token.
- No JWT/bearer tokens.

### 8.3 CSRF

Native MPA forms use `_csrf_token` tied to action-specific token IDs. SPA mutations require `X-CSRF-Token` validated against `CsrfToken('spa_api', token)`. Token IDs include `create_organisation`, `add_membership`, `end_membership`, `logout`, `create_course`, `update_course`, module/lesson/reorder/content/lifecycle actions, `enroll_course`, `lesson_progress`, `complete_enrollment`, `cancel_enrollment`, and admin actions.

### 8.4 SPA mutation guard

For `/spa-api/` methods other than GET/HEAD/OPTIONS:

1. Origin/same-origin:
   - If `Sec-Fetch-Site` present, must be `same-origin`.
   - If `Sec-Fetch-Site` absent, `Origin` must match `APP_BASE_URL` origin (scheme/host/port); comparison is case-insensitive for scheme/host.
   - At least one of `Origin` or `Sec-Fetch-Site` must be present.
2. `Content-Type` must resolve to `json`/`application/json`; otherwise 415.
3. `X-CSRF-Token` must be present and valid for token ID `spa_api`; otherwise 403.

No CORS headers are emitted. Browser requests must be same-origin.

### 8.5 Response headers and caching

- `SecurityHeadersSubscriber` (skips `/_profiler`, `/_wdt`):
  - `Content-Security-Policy`: `default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'`.
  - `Referrer-Policy`: `strict-origin-when-cross-origin`; `no-referrer` on `/reset-password*` and `/verify/email*`.
  - `X-Content-Type-Options: nosniff`.
  - `X-Frame-Options: DENY`.
- `NoStoreResponseSubscriber`: authenticated HTML and all `/spa-api/` responses get `Cache-Control: no-store, private` and `Vary: Cookie` (framework session may add `max-age=0, must-revalidate`; tests assert no-store/private present).

### 8.6 File storage

`FileStorageInterface`/`LocalFileStorage` provides private storage under `var/storage` with opaque keys `YYYY/MM/<uuidv7>.<ext>`, allowlist (PDF, PNG/JPEG/GIF/WebP, text, DOCX/PPTX/XLSX, MP4), extension/MIME consistency, `finfo` magic-byte checks, 10 MiB default limit, executable rejection, traversal containment, and path containment. There is no user-facing upload route/UI yet.

### 8.7 Secrets and privacy

- `.env.local` is gitignored. Never commit credentials, API keys, or test passwords.
- No user data/CSRF tokens in browser storage or service-worker cache.
- Dynamic output uses Twig escaping; lesson HTML is sanitized server-side; JS uses `textContent`/`DOMParser`.
- Third-party reference assets are never loaded at runtime; strict CSP blocks external CDN use.

---

## 9. UI, Material Design 3, and SPA assets

### 9.1 Owned asset set

| File | Role |
|---|---|
| `public/assets/css/tokens.css` | M3 light/dark tokens and extended roles |
| `public/assets/css/material-symbols.css` | Self-hosted PUA icon subset |
| `public/assets/css/base.css` | Reset, layout, shell, skip link, stack/page-header utilities, workspace grid, `[hidden]` reset |
| `public/assets/css/components.css` | Cards, buttons, fields, chips, banners, auth/error cards, tables, lesson prose, workspace components |
| `public/assets/js/spa-api.js` | Fetch client: JSON, same-origin credentials, manual redirect, timeout, 401 handling, `SpaApiError` |
| `public/assets/js/islands/learner-workspace.js` | SPA-1 lesson player/progress/completion/cancel island |

All assets are self-hosted, zero-build, and referenced from `templates/base.html.twig` with cache-busting query strings. Legacy `app.css` is unlinked but selector cleanup is pending UI4.

### 9.2 Templates

`templates/base.html.twig` provides top app bar, skip link, flash banners, main container, and `{% block scripts %}`.

Templates: `identity/security/{login,request_reset,reset}.html.twig`, `identity/registration/register.html.twig`, `identity/account/{index,password}.html.twig`, `organisation/{index,members}.html.twig`, `course/{index,new,edit}.html.twig`, `learning/{index,show}.html.twig`, `enrollment/{index,show}.html.twig`, `admin/users/{index,show}.html.twig`, `error.html.twig`.

### 9.3 Learner workspace island

- Root: `[data-learner-workspace]` with `data-api-base`, `data-csrf-token`, `data-selected-lesson`, `data-enrollment-status`.
- Server renders all lesson panels (non-selected `hidden`) so version-pinned content/HTML checks see all content and no-JS fallback links work.
- Native fallback forms: `data-progress-form`, `data-complete-form`, `data-cancel-form`; island intercepts submit and uses BFF.
- GET workspace on init, apply statuses/summary/content; click lesson links uses `history.pushState` and focus/scroll memory; popstate restores selection.
- 401/`opaqueredirect` triggers `window.location.replace('/login')`; 409 shows warning banner with **Reload latest** button; other errors show alert banner and re-enable controls.
- `aria-busy` on busy forms; buttons disabled during requests; state cleared on `pagehide`; no web storage.
- Sanitized lesson HTML is parsed with `DOMParser`; titles/statuses use `textContent`.

### 9.4 UI migration status

- UI0: M3 tokens/assets/shell foundation complete.
- UI1: shell/identity/account M3 cutover complete.
- UI2: organisation/admin M3 migration pending.
- UI3: course/learning/enrollment M3 migration pending.
- UI4: cleanup and final QA pending.
- Mobile-first/PWA design and small-phone tiers are documented in `MOBILE-FIRST-PWA-TRANSFORMATION-PLAN.md`; no manifest/service worker/offline cache. Known 240–320px title/status sliver defect remains to fix in M1.

---

## 10. Database and migration reference

### 10.1 Tables (26)

| Domain | Tables |
|---|---|
| Identity | `users`, `user_profiles`, `user_tokens`, `roles`, `permissions`, `role_permissions`, `user_roles` |
| Organisation | `organisations`, `organisation_memberships` |
| Course | `courses`, `course_versions`, `course_modules`, `lessons`, `lesson_contents`, `course_categories`, `course_category_assignments`, `course_instructors` |
| Enrollment/learning | `enrollments`, `module_progress`, `lesson_progress`, `course_completions` |
| Support/async | `audit_events`, `outbox_messages`, `messenger_messages`, `messenger_prototype_events`, `messenger_prototype_failures` |

### 10.2 Migrations

| Migration | Purpose |
|---|---|
| `Version20261114000000` | Phase 1 core schema: organisations, users, courses, course_versions, Messenger/outbox/audit/prototype tables |
| `Version20261120000000` | Phase 2B identity/organisation schema + role/permission seeds |
| `Version20261125000000` | Phase 2C course content schema + course-version immutability trigger |
| `Version20261201000000` | Phase 2D enrollment/learning schema |
| `Version20261215000000` | Adds `course.view` permission and maps it to platform/admin/instructor/learner roles |

### 10.3 Important constraints and behaviors

- MySQL 8.4 and MariaDB 12.3 compatibility; no SQLite.
- All LMS tables use InnoDB.
- `enrollments._active_flag` generated virtual column + `uq_active_enrollment` unique index.
- `trg_course_versions_prevent_content_update` blocks content edits on non-editable versions while allowing lifecycle status/published_at updates.
- Unique constraints/order positions protect dense module/lesson ordering.
- `lesson_progress`/`module_progress` `version` columns support compare-and-set updates.
- `course_completions` unique per enrollment ensures exactly-once completion.
- Local MariaDB tuning baseline documented in `LOCAL-DATABASE-TUNING.md`; no speculative indexes added.

---

## 11. Testing and CI

### 11.1 Suites and coverage

- `tests/Unit/` — pure domain/service tests (for example `PermissionCheckerTest`, password policy, model behavior).
- `tests/Architecture/` — `AuditTransactionRulesTest`, `ConfigFormatTest`, `DependencyRulesTest`, `DesignTokensTest`, `MvcDependencyRulesTest`, `ProjectLayoutTest`.
- `tests/Integration/` — DBAL repositories/schema/migrations, identity concurrency/locks, course/enrollment/outbox transaction tests, Messenger transport, route parity, health.
- `tests/Functional/` — HTTP/kernel flows: auth, admin, organisations, courses, enrollment/learning, learner catalogue, problem responses, SPA guardrails, version-pinned learning.
- `tests/Support/Fakes/` — in-memory/fixed fakes used by unit tests.

Important guards:

- 49 `app_*` route parity.
- Only `.github/workflows/ci.yml` as project YAML (`meta/external` excluded).
- Root layout/autoload/`meta` placement.
- No legacy trees/ORM/legacy namespaces.
- Audit writes inside service transactions.
- M3 token contrast and local assets.
- Version-pinned lesson XSS sanitization assertions.

### 11.2 Commands

```bash
vendor/bin/phpunit --testsuite unit,architecture
vendor/bin/phpunit --testsuite integration
vendor/bin/phpunit --testsuite functional
composer static-analysis
composer cs-check
composer validate --strict --no-check-publish
composer audit
php bin/console lint:container --env=test
php bin/console lint:container --env=dev
php bin/console lint:twig templates --env=test
```

Functional/integration need `DATABASE_URL` and migrated test DB. `pcntl` is required for the admin concurrency integration test.

### 11.3 CI jobs (`.github/workflows/ci.yml`)

- **Static Analysis & Unit Tests:** composer validate/audit, no `doctrine/orm` check, CS Fixer dry run, PHPStan max, unit, architecture, dev/test container lint, Twig lint.
- **Integration Tests (MySQL 8.4)** and **Integration Tests (MariaDB 12.3)**: migrations then integration then functional suites.
- PHP extensions include `pdo_mysql`, `pcntl`, etc.; Node is not used.

### 11.4 Browser E2E status

SPA-0/SPA-1 and UI checks have been verified manually via Playwright browser automation, including viewports and conflict/401 flows. There is no committed Playwright/Node package or CI browser job. Adding one requires an explicit tooling decision.

---

## 12. Runtime operations and diagnostics

- Health endpoints: `/health` (public liveness), `/ready` (public DB readiness).
- Logs: `var/log/<env>.log`; correlation IDs added via Monolog processor.
- Local Apache logs: `~/.local/share/sovereignstack-lms/apache/logs/`.
- Mail: `MAILER_DSN`; local verification/reset mail delivery depends on local DSN; failures post-commit are logged without rollback.
- Messenger: `messenger_messages` Doctrine transport with async/failed prototypes; no production worker supervision/outbox relay yet.
- File storage root: configured `app.file_storage_root` (`var/storage`), private/outside public web root.
- Cache/autoload after moves: `composer dump-autoload --optimize`; Apache reload via graceful `USR1`.
- Deployment targets: no production deployment scripts/containers exist yet; P0 deployment topology is outstanding.

---

## 13. Production readiness and roadmap status

### 13.1 Complete

- P0-CFG C0–C4: TOML loader, PHP config parity/cutover, YAML config removal, `symfony/yaml` removal.
- Core MVC extraction, root/meta layout, 49 route parity, config format/layout/token architecture guards.
- Identity/org/course/enrollment/learning domain implementation and tests.
- M3 UI0/UI1, SPA-0/SPA-1.
- Logout CSRF POST hardening.
- Local server/systemd helper and database tuning documentation.

### 13.2 Pending P0

Remaining P0 work: named owners; production topology/environments; secrets/KMS/TLS/HSTS/WAF/rate limits/least privilege; HA/backups/PITR/restore drills and migration/rollback runbooks; Messenger/outbox/scheduler supervision and dead-letter alerting; observability/logs/metrics/tracing/error tracking/dashboards/SLOs/alerting/status page/incident runbooks; OWASP ASVS mapping, SAST/DAST/SBOM/pen-test/vulnerability SLAs/SIEM; automated browser E2E, accessibility, visual regression, load/smoke, backup/restore/rollback rehearsal gates; root-cause local MariaDB vs CI DB-lock flakiness; P0 exit review.

### 13.3 Pending UI/SPA/mobile

- UI2 organisation/admin templates; UI3 course/learning/enrollment; UI4 cleanup/final QA.
- SPA-2 Course Studio (14 actions), SPA-3 catalogue/organisation filtering & QA.
- Mobile-first/PWA plan milestones M0–M6 are proposed only; no PWA implementation approval. Small-phone 240/280/320 layout defect must be fixed in M1.

### 13.4 Gated P1–P5

- P1 teaching core (curriculum/assessments/assignments/grading/communication/credentials/media).
- P2 interoperability (public API/webhooks/LTI/xAPI/SCORM/QTI/H5P/Common Cartridge/SIS).
- P3 identity/privacy/accessibility/localisation.
- P4 analytics/support/operations maturity.
- P5 SStack adapter and hosted cutover.

Do not start P1–P5 before entry gates/owners are agreed. Full details: [Production readiness plan](PRODUCTION-READINESS-PLAN.md), [TODO](PRODUCTION-READINESS-TODO.md), [Project status](PROJECT-STATUS.md).

---

## 14. Troubleshooting

| Symptom | Likely cause | Fix |
|---|---|---|
| `include(.../src/Kernel.php)` | Stale Composer classmap in Apache workers | `composer dump-autoload --optimize`, graceful reload Apache |
| Local server 500 after class/config change | Cached workers/opcache | Reload Apache with `kill -USR1` master PID; check logs |
| Local DB connection fails | `.env.local` DSN/DB service not running | Check `lms-server doctor`, MariaDB service, `.env.local` (do not commit) |
| `ConfigFormatTest` fails on `.yml` | Generated `.playwright-mcp/` or unexpected project YAML | Remove generated artifacts; only `.github/workflows/ci.yml` allowed |
| Functional tests fail booting client | Kernel booted before client (e.g., seeded data) | Use `self::ensureKernelShutdown()` in `client()` override or seed after client setup |
| SPA POST returns 403 | Missing/bad `Origin`/`Sec-Fetch-Site`, invalid/missing `X-CSRF-Token` | Use configured `APP_BASE_URL` origin, same-origin header, fresh `spa_api` token |
| SPA POST returns 415 | Wrong `Content-Type` | Send `application/json` |
| 409 in workspace | Concurrent/stale progress or backward transition | Reload latest; retry valid forward progress |
| 401/redirect to login | Session expired/revoked or account inactive/changed | Sign in again; check account status |
| Mail not received | `MAILER_DSN`/transport issue | Check logs/config; transport failures are post-commit logged |
| Course edit buttons fail | Not owner/assigned instructor/admin; version not draft; publish prerequisites unmet | Check access policy, version status, required module/lesson/content rules |
| Organisation create/member controls missing | Missing `user.manage` or `organisation.members.manage` | Sign in with correct role/membership; verify scopes |
| Last platform admin error | Attempt to remove/suspend/deactivate only active global platform admin | Assign another active platform admin first |
| PHPStan upgrade notice | Upstream advisory in PHPStan 1.12 | Informational; analysis still passes |

---

## 15. Contribution and documentation workflow

- Work on a branch from `main`; analyse/merge previous eligible PRs first; open PR; wait CI green on MySQL 8.4 and MariaDB 12.3; merge when eligible.
- Commit prefix: `feat:`, `fix:`, `refactor:`, `docs:`, `test:`.
- Run full checks before PR: PHPUnit suites, PHPStan, CS Fixer, container/Twig lint, Composer validate/audit, route parity.
- Keep controllers thin; policies/authorization/transactions in services; persistence in DBAL repositories; models framework-free.
- Keep no-config-YAML, no-ORM, no-legacy-tree rules.
- For UI changes: use M3 tokens/self-hosted assets, no inline scripts/styles, verify 1280/390 plus 240/280/320 small-phone stress and light/dark contrast; update `DesignTokensTest` expectations only with justification.
- For SPA changes: preserve server fallback, no web storage, CSRF/same-origin/JSON guard, `DOMParser`/`textContent`, 401/403/409 handling, and tests.
- Update all maintained docs after every merged change: `README.md`, `PROJECT-STATUS.md`, active plans/trackers, `GLOSSARY.md` when terms change, and relevant domain docs.
- Do not rewrite captured facts in historical snapshot docs; add notes instead.

---

## 16. Document map

See [Documentation home](README.md) for the curated index. Key docs: [Project overview](PROJECT-OVERVIEW.md), [User guide](USER-GUIDE.md), [AI agent guide](AI-AGENT-GUIDE.md), [Project status](PROJECT-STATUS.md), [Glossary](GLOSSARY.md), domain docs, [Hybrid SPA plan](HYBRID-SPA-ARCHITECTURE-PLAN.md), [Material design migration](MATERIAL-DESIGN-UI-UX-MIGRATION.md), [Mobile-first PWA plan](MOBILE-FIRST-PWA-TRANSFORMATION-PLAN.md), [Production readiness plan](PRODUCTION-READINESS-PLAN.md), [TODO](PRODUCTION-READINESS-TODO.md), [Local server](LOCAL-SERVER.md), [Local DB tuning](LOCAL-DATABASE-TUNING.md).

---

## 17. Change record

| Date | Change |
|---|---|
| 2026-12-27 | Initial complete technical manual covering stack, layout, setup, configuration, architecture, domains, routes/BFF, security, UI/SPA, database, testing/CI, operations, readiness, troubleshooting, and contribution workflow. |
