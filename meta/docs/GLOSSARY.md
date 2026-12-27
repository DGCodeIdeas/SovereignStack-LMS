# SovereignStack-LMS — Project Glossary

| Field | Value |
|---|---|
| Document ID | SS-LMS-GLOSSARY-001 |
| Version | 0.2 — project-wide glossary |
| Date | 2026-12-27 |
| Purpose | Define project, architecture, domain, configuration, operations, security, UI/UX, SPA/PWA, testing, migration, and production-readiness terms used across SovereignStack-LMS |
| Scope | Entire repository and current programme; historical documents may use older names, paths, or status labels |
| Related docs | [Project status](PROJECT-STATUS.md), [Identity and organisation](IDENTITY-ORGANISATION.md), [Course content](COURSE-CONTENT.md), [Enrollment and learning](ENROLLMENT-LEARNING.md), [Shared infrastructure](SHARED-INFRASTRUCTURE.md), [SStack manifest](SSTACK-MVC-SERVICE-MANIFEST.md), [Hybrid SPA plan](HYBRID-SPA-ARCHITECTURE-PLAN.md), [Material design migration](MATERIAL-DESIGN-UI-UX-MIGRATION.md), [Mobile-first PWA plan](MOBILE-FIRST-PWA-TRANSFORMATION-PLAN.md), [Production readiness plan](PRODUCTION-READINESS-PLAN.md) |

---

## 1. Project, governance, and repository

| Term | Definition |
|---|---|
| **SovereignStack-LMS** | The standalone Learning Management System extracted from DGLab and maintained in this repository. |
| **DGLab** | The original parent application from which the LMS was extracted. It is a reference source, not a runtime dependency. |
| **SStack** | The intended host platform/integration target for the LMS. Adapter work and hosted cutover are future P5 work. |
| **Modular monolith** | A single deployable application organised by feature/domain modules rather than separate network-deployed services. |
| **MVC** | Model–View–Controller. The LMS uses feature-grouped controllers, framework-free domain models, services, and repositories rather than legacy layered/domain trees. |
| **Root layout** | Application PHP directories live at the project root (`Controller/`, `Model/`, `Repository/`, `Security/`, `Service/`, `Support/`, `Command/`, `Form/`, `Integration/`) plus `Kernel.php`; `src/` does not exist. |
| **Legacy trees** | Removed `Shared`, module-level `Domain`/`Application`/`Infrastructure`/`Presentation`, and `src/` trees. Architecture tests guard against reintroduction. |
| **`meta/`** | Non-runtime project material: `meta/docs/` for documentation and `meta/scripts/` for local-server helpers/templates. |
| **`meta/external/`** | Committed third-party UI references (Material Kit, MDB UI kit ZIP, MDB source clone); not canonical source and excluded from runtime import. |
| **`AGENTS.md`** | The root agent context-initialization document for local, cloud, IDE, read-only, and human-directed agents. |
| **Maintained document** | README, `PROJECT-STATUS.md`, `GLOSSARY.md`, active plans/trackers, manifests, and index notes that must reflect the merged implementation state. |
| **Historical document** | A snapshot preserving captured facts/paths (for example pre-relocation `src/`, `docs/`, or `scripts/` references); do not rewrite its captured history. |
| **Architecture decision** | One of the 163 approved baseline decisions in `SPEC-001-v2.1.md` (A/D/E/ADR/DB families). |
| **Gate 2A–2F** | The staged implementation gates covering the core identity, organisation, course content, enrollment/learning, and delivery foundation. |
| **Phase 1 / Phase 2B / 2C / 2D** | Historical delivery phases: foundation/schema; identity and organisation; course content; enrollment and learning. |
| **MVC migration** | The completed migration from legacy layered trees to the current framework-neutral MVC modular monolith. |
| **Domain-derived cleanup** | Cleanup PRs (#29–#32) that removed residual legacy trees and aligned code ownership with the MVC boundaries. |
| **Root/meta relocation** | PRs #43–#45 that moved runnable code to the project root and docs/scripts into `meta/`. |
| **Migration baseline** | The recorded route/architecture baseline used to detect accidental regressions; see `meta/docs/migration-baseline/BASELINE.md`. |
| **Route parity** | The guarantee that all 49 baseline named `app_*` routes remain compatible. `tests/Integration/RouteParityTest.php` compares them with `meta/docs/migration-baseline/routes.csv`. |
| **49 baseline routes** | The preserved named `app_*` routes from the extraction baseline. New SPA endpoints are additive. |
| **`app_*` route** | Existing server-rendered named route; auth/admin routes remain MPA and are never replaced by client-side routing. |
| **`spa_*` route** | Additive same-origin BFF route under `/spa-api/v1/...`; does not replace `app_*` routes. |
| **API surface** | The additive SPA BFF endpoints and future public API; not a replacement for existing MPA routes. |
| **Maintained-doc sync** | Project rule to update README, status, active plans/trackers, manifests, and index notes after every change. |
| **Standing PR rule** | Analyse and merge each previous eligible PR before pushing the next PR. |
| **Conventional prefix** | Commit style such as `feat:`, `fix:`, `refactor:`, `docs:`, or `test:`. |
| **Agent handoff** | Context in `AGENTS.md` plus status/glossary/docs intended for a fresh local or cloud agent session. |

---

## 2. Stack, configuration, and environments

| Term | Definition |
|---|---|
| **PHP 8.4** | Required application runtime language version. |
| **Symfony 7.4** | Application framework (currently 7.4.27). |
| **Doctrine DBAL** | Database abstraction layer used for SQL, transactions, and persistence. |
| **Doctrine Migrations** | Versioned schema migrations under `migrations/`; required for MySQL/MariaDB compatibility. |
| **No ORM** | Doctrine ORM must remain absent. Persistence uses DBAL repositories, not ORM entities. |
| **SQLite** | Not an acceptable database for this project. |
| **MySQL 8.4** | First-class supported database engine used in CI and production compatibility targets. |
| **MariaDB 12.3** | First-class supported database engine used in CI and production compatibility targets. |
| **Twig** | Server-side template engine used for MPA pages. |
| **Native Symfony PHP config** | Configuration files under `config/packages/`, `config/services.php`, and `config/routes/` using native PHP arrays. |
| **No config YAML** | Project YAML configuration was removed; `ConfigFormatTest` enforces only `.github/workflows/ci.yml` as project YAML. |
| **`config/app.toml`** | Application-owned TOML settings for file storage, prototype tables, base URL, mail sender, and HTML sanitizer behavior. |
| **`internal/toml`** | The project-owned TOML parser dependency used by `AppConfig`. |
| **`AppConfig`** | Loader/validator for `config/app.toml`; validates required keys/types and exposes `app.*` parameters. |
| **`app.base_url`** | Configured base URL parameter (`APP_BASE_URL`) used for same-origin SPA validation and absolute URLs. |
| **`app.file_storage_root`** | Configured private file-storage root (`var/storage` by default). |
| **`app.file_storage_max_bytes`** | Maximum upload size (10 MiB default). |
| **`app.html_sanitizer_force_https`** | Forces HTTPS for links/media during lesson HTML sanitization. |
| **`app.prototype_event_table` / `app.prototype_failure_table`** | Prototype Messenger event/failure table names. |
| **`app.mail_from`** | Default sender address for account mail. |
| **`.env`** | Committed local defaults (base URL and DB root URL). |
| **`.env.local`** | Gitignored local environment file with local DB/base URL and secrets; never commit or exfiltrate. |
| **`.env.test`** | Committed test defaults targeting `lms_test`. |
| **`DATABASE_URL`** | Database connection URL. Local tests may require an override targeting `lms_test`. |
| **`APP_BASE_URL`** | Environment value used for configured origin and `app.base_url`. |
| **`APP_ENV`** | Symfony environment (`dev`, `test`, `prod`); local Apache runs `dev`, tests run `test`. |
| **`lms`** | Local development database used by the local Apache `dev` app. |
| **`lms_test`** | Local/test database for integration and functional tests; must not be used to clobber dev data. |
| **`vendor/`** | Composer-installed dependencies; absent in a clean cloud checkout until installation. |
| **`var/`** | Generated runtime/cache/log/storage data; generally gitignored. |
| **`var/storage`** | Private file-storage root outside the public web root. |
| **`public/assets`** | Self-hosted CSS, fonts, and ES module JS assets. |
| **`config/reference.php`** | Generated/ignored Symfony reference config; contains old example paths; do not edit or commit. |
| **`composer.json` / `composer.lock`** | Composer dependency and autoload source of truth. |
| **`phpunit.xml.dist`** | PHPUnit suites and configuration. |
| **`phpstan.neon`** | PHPStan level-max configuration. |
| **`.php-cs-fixer.php`** | PHP-CS-Fixer configuration. |

---

## 3. Local operations and developer tooling

| Term | Definition |
|---|---|
| **`lms-server`** | Local Apache/systemd toggle script at `meta/scripts/lms-server`. |
| **`lms-server enable`** | Installs/renders config, enables systemd boot unit, and starts the local server; prompts through `pkexec`. |
| **`lms-server toggle/start/stop/restart/disable`** | Service lifecycle helpers; privileged actions use `pkexec`, never `sudo`. |
| **`lms-server status/doctor/config/logs/uninstall`** | Local diagnostics, rendered-config validation, logs, and unit removal helpers. |
| **Local Apache** | Dedicated local Apache instance managed by the systemd unit, serving the LMS at `http://127.0.0.1:8082`. |
| **`LMS_HOST` / `LMS_PORT`** | Local server bind overrides (defaults `127.0.0.1` / `8082`); loopback only. |
| **`pkexec`** | Privilege-escalation helper for local systemd unit actions; graphical polkit agent may be required. |
| **Systemd unit** | `sovereignstack-lms.service` installed for the local Apache instance; `ConditionPathExists` requires `.env.local`. |
| **Local persistent paths** | `~/.local/share/sovereignstack-lms/apache/{httpd.conf,logs,run}` and PHP sessions under `~/.local/share/sovereignstack-lms/php-sessions/`. |
| **Graceful Apache reload** | `kill -USR1 "$(cat ~/.local/share/sovereignstack-lms/apache/run/apache.pid)"` to reload workers without root. |
| **Stale Composer classmap** | Symptom after class moves (`include(.../src/Kernel.php)`); fix with `composer dump-autoload --optimize` and Apache reload. |
| **Local database tuning** | Development-only MariaDB baseline documented in `LOCAL-DATABASE-TUNING.md`; no schema/index/global changes were applied. |
| **InnoDB** | Storage engine for all LMS tables. |
| **Buffer pool** | InnoDB cache; local baseline is 128 MiB with healthy hit ratio; production sizing is deferred. |
| **Slow query log** | Local diagnostic enabled with 1-second threshold; production retention/threshold needs operator approval. |
| **`EXPLAIN` / `ANALYZE TABLE`** | Query-plan and statistics tools used for local tuning; no speculative indexes were added. |
| **`php bin/console`** | Symfony console entry point (`debug:router`, `lint:container`, `lint:twig`, migrations, app commands). |
| **BootstrapPlatformAdminCommand** | `Command/Identity/BootstrapPlatformAdminCommand` creates the first platform admin when none exists. |
| **`MCP`** | Model Context Protocol tool server integration; optional agent tooling, not an application runtime dependency. |
| **Playwright browser automation** | Optional browser-level verification tooling; SPA-1 verification was manual/agent-driven, not a committed CI harness. |
| **`.playwright-mcp/`** | Generated browser-automation artifact directory; gitignored, but its YAML snapshots can trip the local YAML guard until removed. |
| **Kilo / `.kilo/`** | Optional Kilo agent skills/agents/commands reference; not authoritative for other agents. |

---

## 4. Identity and organisation domain

| Term | Definition |
|---|---|
| **Identity tables** | `users`, `user_profiles`, `roles`, `permissions`, `role_permissions`, `user_roles`, and `user_tokens`. |
| **Organisation tables** | `organisations` and `organisation_memberships`. |
| **`User`** | Account aggregate with identity, status, password hash, failure/lockout, and timestamps. |
| **`UserId`** | Typed user identifier value object. |
| **`Email`** | Validated email value object used for user identity and lookup. |
| **`UserProfile`** | Display name, preferred timezone, and JSON metadata associated with a user. |
| **`UserStatus`** | User lifecycle statuses: `pending_verification`, `active`, `suspended`, `deactivated`. |
| **`StatusChangeResult`** | Admin status-change outcome enum: `CHANGED`, `ALREADY_TARGET`, `INACTIVE_OTHER`. |
| **`UserToken`** | Single-use account token record with purpose, hash, expiry, and consumed timestamp. |
| **`TokenPurpose`** | Purpose enum: `email_verification` (24h expiry) and `password_reset` (1h expiry). |
| **Token hashing** | Only SHA-256 token hashes are stored; raw tokens never hit DB/logs/audit payloads. |
| **Single-use token** | Token consumption sets `consumed_at`; replay is rejected. |
| **Token replacement** | Issuing a new token for the same user/purpose replaces the previous active token. |
| **`AuthService`** | Identity use cases: register, verify email, request/reset password. |
| **`AccountService`** | Authenticated account operations, including password change. |
| **`AdminService`** | Admin user search/detail, role assignment/revocation, suspend/deactivate/reactivate with guards and locks. |
| **`UserTokenService`** | Issues and consumes hashed single-use verification/reset tokens. |
| **`DbalUserProvider`** | Symfony user-provider adapter over the DBAL user repository. |
| **`SecurityUser` / `SecurityUserAwareInterface`** | Symfony security principal adapter and interface exposing the authenticated model user id. |
| **Password policy** | Password validation rules applied at registration/reset/change; passwords are hashed, never stored raw. |
| **Login throttling** | Symfony login throttling: 5 attempts per 15 minutes per client. |
| **Account lockout** | Five consecutive failed logins lock an account for 15 minutes; success resets counters. |
| **Session lifetime** | Idle limit `gc_maxlifetime` 1800 seconds; absolute maximum session age 28800 seconds (8 hours). |
| **Session regeneration** | Session id regeneration on interactive login; password change invalidates current session. |
| **Session revocation marker** | `_security_user_updated_at` and `_security_login_at` session values checked on each request. |
| **Revocation reasons** | SPA revocation JSON reasons include `status_inactive`, `user_changed`, and `session_expired`. |
| **`Role` / `Permission`** | Role definition and permission code record; seeded with fixed UUIDs for environment-stable RBAC identity. |
| **RBAC** | Role-based access control checked server-side through `PermissionChecker` and role repository. |
| **Role codes** | `platform:admin`, `lms:admin`, `lms:instructor`, `lms:learner`. |
| **`platform:admin`** | Global-only platform administrator role; all 20 permissions; cannot be assigned organisation-scoped. |
| **`lms:admin`** | LMS administrator role; all 20 permissions; may be scoped/global per assignment rules. |
| **`lms:instructor`** | Instructor role with course authoring/listing/archive, enrollment/progress view-any, member view, and file permissions. |
| **`lms:learner`** | Learner role; self-enrollment/cancel/view, self-progress record/view, and file download; assigned globally on registration. |
| **Permission codes** | `course.create`, `course.update`, `course.publish`, `course.archive`, `course.view`, `enrollment.create`, `enrollment.cancel.self`, `enrollment.cancel.other`, `enrollment.view.self`, `enrollment.view.any`, `progress.record.self`, `progress.view.self`, `progress.view.any`, `organisation.members.view`, `organisation.members.manage`, `user.roles.assign`, `user.manage`, `audit.view`, `file.upload`, `file.download`. |
| **`course.view`** | Permission to view learner course catalogue/preview content; mapped to platform/admin/instructor/learner roles. |
| **`user.manage`** | Global/platform permission for organisation creation and user administration; also used by scoped organisation administrators for administrative operations. |
| **`organisation.members.view`** | Permission to view organisation membership within the matching organisation scope. |
| **`organisation.members.manage`** | Permission to add members and end memberships within the organisation scope. |
| **Global role assignment** | `user_roles.organisation_id IS NULL`; remains effective regardless of organisation membership. |
| **Organisation-scoped role assignment** | `user_roles.organisation_id` set; effective only while an active membership exists in that organisation. |
| **Active membership** | A membership row with status `active`; ending membership removes organisation-scoped permissions immediately. |
| **Membership statuses** | `active` and `ended`. |
| **Organisation statuses** | `active`, `suspended`, and `archived`. |
| **Organisation** | Tenant/ownership record with name, unique slug, status, and timestamps. |
| **Organisation isolation** | Service/policy rule that scoped operations and queries cannot cross into another organisation. |
| **Organisation listing** | Membership-based listing; only organisations where the actor has an active membership appear. |
| **Organisation creation** | Global `user.manage` operation; creator receives an active membership. |
| **Last-platform-admin guard** | Transactional role-row-locked guard preventing removal/suspension/deactivation of the last active global `platform:admin`. |
| **Role-row lock** | `SELECT ... FOR UPDATE` on the `roles` row serializing administrative bootstrap/role/status changes and preventing lock inversion. |
| **Admin audit context** | Global administrative audit events use `organisation_id = NULL`; scoped administrative events carry the organisation id. |
| **Reactivation** | Transactional `AdminService` operation clearing status/lockout/failure state for suspended/deactivated/locked users; no-op when already active/unlocked. |
| **Registration** | Creates user/profile, assigns global `lms:learner`, issues verification token, writes audit in one transaction, and sends verification mail after commit. |
| **Email verification** | Consumes single-use verification token and activates a `pending_verification` user. |
| **Password reset request** | Generic/silent response for unknown/inactive accounts; issues single-use 1h reset token for active accounts. |
| **Password reset** | Consumes reset token, enforces policy, stores new hash, audits change. |
| **Identity route family** | `/register`, `/verify/email/{token}`, `/login`, `POST /logout`, `/reset-password`, `/reset-password/{token}`, `/account/password`, and account/profile pages. |
| **Admin route family** | `/admin/users/**` server-rendered platform administration routes. |
| **Forty-nine baseline route contract** | All baseline `app_*` routes, including auth/admin and logout GET parity route, remain registered and tested. |

---

## 5. Course content domain

| Term | Definition |
|---|---|
| **Course tables** | `courses`, `course_versions`, `course_modules`, `lessons`, `lesson_contents`, `course_categories`, `course_category_assignments`, `course_instructors`. |
| **Course** | Organisation-owned record with owner, slug, visibility, current published version references, and version history. |
| **`CourseId`** | Typed course identifier value object. |
| **`CourseVisibility`** | Course visibility values: `public`, `organisation_only`, `restricted`, `archived`. |
| **`CourseVersion`** | Versioned title/description/status record with immutable published/archived content. |
| **`CourseVersionId`** | Typed course-version identifier. |
| **`CourseVersionStatus`** | Lifecycle states: `draft`, `review`, `published`, `archived`. |
| **Course lifecycle** | `draft → review → published → archived`; `review → draft` via reject; `published/archived → new draft` with next version number. |
| **`CourseModule`** | Ordered module within a course version; has title, position, and required flag. |
| **`CourseModuleId`** | Typed course-module identifier. |
| **`Lesson`** | Ordered lesson within a module. |
| **`LessonId`** | Typed lesson identifier. |
| **`LessonContent`** | Sanitized HTML plus JSON metadata for a lesson. |
| **`CourseInstructor`** | Direct course-level instructor assignment with effective window. |
| **Effective window** | `effective_from` inclusive, `effective_until` exclusive; creation rejects end time not after start. |
| **`CourseAuthoringService`** | Course listing/editing use cases: create/update, modules/lessons add/remove/reorder, content save, instructor assignment, candidate lookup. |
| **`CoursePublishingService`** | Lifecycle use cases: submit, reject, publish, archive, new draft. |
| **`CourseAccessPolicy`** | Policy granting edit to owner, assigned instructor, or administrator with scoped `user.manage`. |
| **`CourseVersionResolver`** | Resolves editable/draft version and enforces draft-only mutations via `requireDraft()`. |
| **`CourseVersion::assertEditable()`** | Model guard rejecting content changes on non-draft versions. |
| **Published immutability** | Published/archived content is protected by application guards and DB trigger `trg_course_versions_prevent_content_update`. |
| **Immutable content trigger** | DB trigger rejecting changes to course/version identity, title, description, or creator on non-editable versions while allowing lifecycle status/published_at transitions. |
| **Dense ordering** | Modules/lessons use zero-based integer positions with unique `(parent, position)` constraints. |
| **Two-phase reorder** | Transactional reorder: move all siblings to negative positions, then assign requested zero-based positions; avoids transient unique collisions. |
| **Exact-set reorder validation** | Submitted id list must exactly match current child set, with no duplicates. |
| **Draft-only authoring** | Only draft versions accept metadata/module/lesson/content mutations. |
| **Submit for review** | Moves a draft to `review`; requires at least one module with non-empty title. |
| **Publish** | Administrator-only transition from review to published; every required module must have at least one lesson with content; updates course published pointers atomically. |
| **Reject review** | Administrator-only transition from review back to draft. |
| **Archive** | Moves published version to archived and clears course published-version pointers. |
| **New draft** | Creates next draft version only when latest version is published/archived and no other draft exists. |
| **`SymfonyHtmlSanitizer`** | Sanitizes lesson HTML before persistence; allows structural/text/media tags, drops scripts/styles/iframes/objects/embeds, limits URL schemes, removes event handlers/inline styles, optionally forces HTTPS. |
| **Lesson HTML allowlist** | Allowed structural/text/media tags including headings, paragraphs, lists, tables, links, images, and code blocks. |
| **`HugeRTE`** | Planned future self-hosted MIT rich-text editor with pinned versions/integrity; not currently integrated. |
| **Course categories** | Organisation-scoped categories with unique slug and many-to-many course assignments. |
| **Instructor assignment** | Direct course-level grant that can survive organisation-membership end; removed by explicit expiry/removal. |
| **`LearnerCourseCatalog`** | Read-side learner catalogue service over course/enrollment content providers. |
| **Course authoring routes** | `/courses`, `/courses/new`, `/courses/{id}`, module/lesson/content/reorder/lifecycle POST routes under `app_course_*` names. |
| **Course Studio** | Planned SPA-2 high-interaction authoring island over `CourseAuthoringService`/`CoursePublishingService`. |

---

## 6. Enrollment and learning domain

| Term | Definition |
|---|---|
| **Enrollment tables** | `enrollments`, `module_progress`, `lesson_progress`, and `course_completions`. |
| **`Enrollment`** | Learner's binding to one course version with lifecycle status, timestamps, and progress. |
| **`EnrollmentStatus`** | `active`, `completed`, `cancelled`. |
| **Version binding** | Enrollment stores both course id and the published course version id at enrollment time; content stays pinned even after newer versions publish. |
| **`_active_flag`** | Generated virtual column (`1` for active, `NULL` otherwise) supporting one active enrollment per learner/course while allowing historical rows. |
| **Unique active enrollment** | `uq_active_enrollment` ensures at most one active row per learner/course; cancelled/completed rows can accumulate. |
| **Re-enrollment** | Creates a new active row bound to the current published version; historical rows are not reused/deleted. |
| **Enrollment lifecycle** | `active → completed` or `active → cancelled`; completed/cancelled terminal rows require a new enrollment to re-enter. |
| **`InvalidEnrollmentTransitionException`** | Model failure for an invalid enrollment lifecycle transition. |
| **`CourseNotPublishedException`** | Enrollment failure when the course has no current published version. |
| **`ProgressStatus`** | Lesson progress states: `not_started`, `in_progress`, `completed`. |
| **Monotonic progress** | Progress transitions only advance `not_started → in_progress → completed`; backwards transitions raise conflict. |
| **Idempotent progress repeat** | Re-recording the current status is a no-op with no timestamp/version/row-count change. |
| **Module progress** | Aggregated module state derived from the published lesson set; completed only when non-empty and all module lessons are completed. |
| **`ProgressConflictException`** | Conflict on backwards progress or stale optimistic `version` compare-and-set write. |
| **Optimistic version** | `lesson_progress.version` and `module_progress.version` used in `WHERE id = ? AND version = ?` updates. |
| **Retry cap** | `LearningService::recordLessonProgress()` retries conflicting transactions up to 3 times with short backoff, then returns conflict. |
| **Enrollment row lock** | `SELECT ... FOR UPDATE` on the enrollment before progress/completion reads/writes to avoid lock inversion. |
| **`LearningService`** | Progress recording and completion use cases with locking, retries, required-module validation, audit/outbox. |
| **`LessonProgressRecorder`** | Internal recorder updating lesson/module progress with compare-and-set semantics inside the service transaction. |
| **Completion** | Marks enrollment completed and inserts exactly one immutable `course_completions` row; idempotent retry returns existing completion. |
| **`CannotCompleteEmptyCourseException`** | Completion failure when the course has no required modules. |
| **`IncompleteModulesException`** | Completion failure when any required module is incomplete. |
| **Optional module** | Module ignored for completion requirements. |
| **Required module** | Module that must contain lessons and have all lessons completed for completion. |
| **`EnrollmentAccessPolicy`** | Central policy: learners manage only own; managers may view with `enrollment.view.any`; admins may complete with scoped `user.manage`; self-enrollment requires active membership unless admin. |
| **`EnrollmentService`** | Enroll, cancel, get, and list enrollments with authorization, version binding, audit, and outbox writes. |
| **`EnrollmentWorkspaceQuery`** | Shared query returning enrollment + pinned course view + module/lesson progress rows + summary for MPA and SPA BFF. |
| **Workspace summary** | `{totalLessons, completedLessons}` counts used in learner UI. |
| **Outbox events** | `EnrollmentCreated`, `EnrollmentCancelled`, `EnrollmentCompleted`; minimal payloads, no credentials. |
| **`DbalOutboxWriter`** | Insert-only transactional outbox writer inside caller transaction with duplicate-safe insert. |
| **Pending outbox** | Future outbox row state for a not-yet-implemented relay worker. |
| **Enrollment route family** | `/enrollments`, `/courses/{courseId}/enroll`, `/enrollments/{enrollmentId}`, progress/complete/cancel routes, plus additive `/spa-api/v1/enrollments/**` endpoints. |
| **Learner workspace** | Enrollment lesson view with progress/completion controls and the current SPA-1 island. |
| **SPA-1 BFF endpoints** | `GET /spa-api/v1/enrollments/{enrollmentId}`, `POST .../lessons/{lessonId}/progress`, `POST .../complete`, `POST .../cancel`. |
| **Workspace JSON shape** | `enrollment`, `course` (`id`, `versionId`, `title`, or null), `modules` (id/title/isRequired/status/lessons id/title/contentHtml/status), `summary`, and optional mutation `message`. |

---

## 7. Shared infrastructure and error model

| Term | Definition |
|---|---|
| **Shared infrastructure** | Reusable framework-neutral services in `Support/` for transactions, DB codecs, audit, outbox, errors, HTTP problems, correlation, storage, clock, identifiers, mail, health, and Messenger prototypes. |
| **`TransactionManagerInterface`** | The only supported transaction boundary; services call `transactional(callable)`. |
| **`DbalTransactionManager`** | DBAL implementation with commit/rollback, nested savepoints, and original exception propagation. |
| **No partial commit** | Contract that callers never observe half-applied units of work. |
| **Direct transaction calls** | Controllers/services/models must not call `beginTransaction()`, `commit()`, or `rollBack()` directly. |
| **`DatabaseValue` / `DateTimeCodec`** | Scalar/boolean/timestamp normalization codecs for DB rows. |
| **`ConnectionHealthChecker`** | Readiness probe helper used by `/ready`. |
| **`AuditLoggerInterface` / `DbalAuditLogger`** | Immutable audit event writer inside the service transaction. |
| **`AuditLogger` event** | Recorded action type, actor, organisation scope (nullable for global admin), target, payload, timestamp. |
| **`OutboxWriterInterface`** | Contract for transactional outbox rows for later delivery. |
| **`ErrorCode`** | Stable machine-readable error code constants. |
| **`ModelException`** | Domain/model failure mapped to HTTP 422 `model-violation`. |
| **`ApplicationException`** | Application failure mapped to HTTP 400 `application-error`. |
| **`ValidationException`** | Input validation failure mapped to HTTP 400 `validation-failed` with `errors`. |
| **`NotFoundException`** | Missing resource mapped to HTTP 404 `not-found`. |
| **`ConflictException`** | State/optimistic conflict mapped to HTTP 409 `conflict`. |
| **`ForbiddenException`** | Policy denial mapped to HTTP 403 `forbidden`. |
| **`HttpExceptionInterface`** | Symfony HTTP exception mapped to `http-{status}` with fixed safe detail. |
| **`ProblemResponseListener`** | Kernel exception listener writing RFC 7807 problem JSON. |
| **`ProblemDetailsFactory`** | Central factory mapping throwables and constructing problem JSON with optional extra fields. |
| **Problem details / RFC 7807** | `application/problem+json; charset=utf-8` error body with type/title/status/detail/instance/correlation_id/errors. |
| **Problem namespace** | `https://sovereignstack.dev/problems/` base for problem types. |
| **No-leak rule** | 500 responses never include exception class/file/line/SQL/DSN/raw message; detail is fixed safe text. |
| **4xx safe detail** | HTTP exception messages use status-specific safe text rather than raw internal messages. |
| **Correlation ID** | Per-request ID accepted via `X-Correlation-ID` if matching allowed pattern, otherwise generated UUIDv7; returned on response and attached to logs. |
| **`CorrelationIdHolder`** | Request-scoped holder for the correlation id. |
| **`CorrelationIdSubscriber`** | Request/response and kernel-terminate lifecycle listener for correlation IDs. |
| **`CorrelationIdProcessor`** | Monolog processor adding `correlation_id` to log records. |
| **`X-Correlation-ID`** | HTTP header for correlation propagation. |
| **`FileStorageInterface`** | Module-facing private file-storage contract. |
| **`LocalFileStorage`** | Private local implementation under `var/storage` with opaque keys, allowlist, MIME/magic-byte checks, size limits, and traversal containment. |
| **Opaque storage key** | `YYYY/MM/<uuidv7>.<ext>` key; physical path never returned. |
| **Storage allowlist** | PDF, PNG/JPEG/GIF/WebP, plain text, DOCX/PPTX/XLSX, and MP4; executables rejected. |
| **Magic-byte validation** | `finfo` check ensuring bytes match declared MIME/extension. |
| **`ClockInterface` / `SystemClock`** | Injectable time source for deterministic tests. |
| **`UuidGeneratorInterface` / `SymfonyUidUuidGenerator`** | UUIDv7 generation abstraction/implementation. |
| **`TokenGeneratorInterface` / `RandomTokenGenerator`** | Opaque security-token generation abstraction/implementation. |
| **`AccountMailerInterface` / `SymfonyAccountMailer`** | Post-commit verification/password-reset mail sender; transport failure logs but does not roll back account/token/audit. |
| **Messenger prototypes** | `Support/Messenger/*` prototype async/failure handlers and prototype tables; not part of the LMS business contract. |
| **Health endpoints** | `/health` liveness and `/ready` readiness (DB check). |
| **Test-only problem probe** | `/_test/problem/{type}` route loaded only in test environment via test route config. |

---

## 8. Authentication, security, sessions, and SPA HTTP guardrails

| Term | Definition |
|---|---|
| **Symfony Security firewall** | Request authentication layer; `dev`, `spa_api`, and `main` firewalls. |
| **`dev` firewall** | Unsecured local tooling pattern for profiler/WDT/assets. |
| **`spa_api` firewall** | `^/spa-api/` firewall with lazy provider, shared `main` security context, and `SpaAuthenticationEntryPoint`. |
| **`main` firewall** | Form-login firewall for the server-rendered MPA with CSRF, throttling, logout, and session security. |
| **Public paths** | Login, registration, email verification, password reset, health, readiness, and static assets. |
| **Form login** | `email`/`password` login with CSRF, active-user requirement, failure counters, and session regeneration. |
| **Logout** | `POST /logout` with CSRF; invalidates session; baseline `GET /logout` returns 405 without ending session. |
| **`security_logout_post`** | POST logout route name; `app_logout` remains GET baseline for route parity. |
| **CSRF** | Symfony CSRF protection for native forms and SPA mutations. |
| **`_csrf_token`** | Hidden native form CSRF field. |
| **`X-CSRF-Token`** | Header required for `/spa-api/` mutations; validates token ID `spa_api`. |
| **`spa_api` token ID** | CSRF token id rendered into the learner workspace and checked by `SpaMutationGuardSubscriber`. |
| **CSRF token IDs (examples)** | `create_course`, `update_course`, `add_module`, `remove_module`, `reorder_modules`, `add_lesson`, `remove_lesson`, `reorder_lessons`, `save_content`, `submit_review`, `reject_review`, `publish_course`, `archive_course`, `new_draft`, `enroll_course`, `lesson_progress`, `complete_enrollment`, `cancel_enrollment`, `create_organisation`, `add_membership`, `end_membership`, `logout`. |
| **Cookie session** | Symfony `HttpOnly`, `SameSite=Lax` cookie-backed session; no JWT/bearer token browser store. |
| **Session revocation** | Invalidating sessions when account status/security stamp changes or absolute login age is exceeded. |
| **`SessionSecuritySubscriber`** | Checks status/stamp/login age; MPA redirects to `/login`, SPA gets JSON 401 with `session-revoked` and `X-Auth-Redirect`. |
| **`SpaAuthenticationEntryPoint`** | Returns `401 application/problem+json` with `authentication-required` and `X-Auth-Redirect: /login` for unauthenticated `/spa-api/`. |
| **`SpaMutationGuardSubscriber`** | Rejects non-GET/HEAD/OPTIONS `/spa-api/` requests unless same-origin, JSON content type, and valid CSRF token. |
| **Same-origin assurance** | `Sec-Fetch-Site: same-origin` when present; otherwise `Origin` must equal configured `APP_BASE_URL` origin; at least one required. |
| **`Sec-Fetch-Site`** | Browser metadata header checked for SPA mutations. |
| **`Origin`** | Fallback origin check for older clients when `Sec-Fetch-Site` is absent. |
| **415 Unsupported Media Type** | Returned for non-`application/json` SPA mutation bodies. |
| **403 Forbidden** | Returned for missing/bad origin assurance or missing/invalid SPA CSRF token. |
| **SPA JSON body limit** | `SpaEnrollmentController` caps request body at 64 KiB, JSON decode depth 32, object-only bodies, explicit error handling. |
| **`NoStoreResponseSubscriber`** | Marks authenticated HTML and all `/spa-api/` responses `no-store, private` with `Vary: Cookie`. |
| **`SecurityHeadersSubscriber`** | Emits baseline CSP, `Referrer-Policy`, `X-Content-Type-Options: nosniff`, and `X-Frame-Options: DENY`; token routes use `no-referrer`. |
| **CSP** | Strict Content Security Policy: self-only scripts/styles/fonts/connect, data images, object-src none, base-uri self, form-action self, frame-ancestors none. |
| **No CORS** | `/spa-api/` is same-origin only; no CORS headers are issued. |
| **JWT / bearer tokens** | Explicitly unapproved for browser authentication; cookie session remains authoritative. |
| **MPA forever** | Auth, verification, password reset, account-password, platform-admin, and token routes remain strict server-rendered MPA. |

---

## 9. Material Design 3 and UI/UX

| Term | Definition |
|---|---|
| **Material Design 3 (M3)** | Google's third-generation design system used through an owned token/component CSS implementation. |
| **M3 tokens** | Named colour, typography, shape, elevation, and motion values exposed as CSS custom properties. |
| **`--md-sys-*` / `--m3-*`** | CSS custom-property families for Material system and project tokens. |
| **Owned M3 CSS** | Self-hosted CSS layers under `public/assets/css/`; no third-party CSS framework or runtime component library. |
| **CSS layers** | `@layer reset, base, layout, components, utilities;` inside `base.css`/component files. |
| **`tokens.css`** | Generated M3 light/dark tokens and extended semantic roles. |
| **`material-symbols.css`** | Self-hosted Material Symbols Rounded PUA subset. |
| **`base.css`** | Reset, layout primitives, shell, skip link, stack/page-header utilities, workspace grid, `[hidden]` reset. |
| **`components.css`** | Cards, fields, buttons, chips, banners, auth/error cards, tables, lesson prose, workspace component rules. |
| **Legacy `app.css`** | Old UI stylesheet; unlinked from the base template and pending final selector cleanup. |
| **Zero-build CSS** | Plain CSS served directly without a bundler/build step. |
| **Self-hosted assets** | Roboto and Material Symbols stored under `public/assets`; no CDN runtime. |
| **PUA** | Private Use Area codepoints for Material Symbols icons; no ligature words. |
| **Material Symbols Rounded** | Self-hosted icon font; decorative icons use `aria-hidden="true"`. |
| **Color seed `#2457c5`** | Original brand seed used to generate M3 light/dark tonal schemes. |
| **Light/dark mode** | Token-driven palettes switched via `prefers-color-scheme`. |
| **UI0** | Completed M3 foundation: tokens/assets, base shell, self-hosted fonts/icons, design-token guards. |
| **UI1** | Completed M3 shell/identity/account cutover: top app bar, banners, auth/error cards, fields, buttons, chips, visible template migration. |
| **UI2** | Pending M3 migration for organisation/admin templates. |
| **UI3** | Pending M3 migration for course/learning/enrollment templates. |
| **UI4** | Pending cleanup and accessibility/responsive/dark-mode/reduced-motion/zoom/visual QA. |
| **M3 Expressive** | Selective M3 shape/type/motion used where it aids hierarchy; data-dense admin surfaces remain restrained. |
| **Tonal surfaces** | M3 surface hierarchy using tonal containers instead of heavy shadows. |
| **Top app bar** | Persistent M3 navigation header with active-page indication, icons, and skip link. |
| **Skip link** | `.m3-skip-link` targeting `#main-content` for keyboard/AT users. |
| **M3 banner** | Severity-aware status/alert banner variants (`info`, `success`, `warning`, `error`). |
| **M3 button variants** | Filled, tonal, outlined, text, and danger styles. |
| **M3 field** | Outlined form field with visible label, hint/error wiring, and 48px minimum height. |
| **M3 chip** | Compact status/label element with tonal container. |
| **M3 card** | Content container using tonal surface hierarchy and outline variant. |
| **Auth shell** | Centered `.m3-auth-shell` layout for login/register/reset flows. |
| **Error card** | `.m3-error-card` shell for error pages. |
| **Lesson prose** | `.m3-prose`/lesson-content typography for sanitized lesson HTML. |
| **Touch target** | Interactive control area; minimum 44px, 48px for forms/auth. |
| **Focus-visible ring** | Visible keyboard focus indicator required on interactive controls. |
| **Reduced motion** | `prefers-reduced-motion` behavior disabling or minimizing non-essential transitions. |
| **Safe-area insets** | Browser-provided spacing for persistent controls around notches/system UI. |
| **Reflow** | Content re-arrangement at narrow widths/high zoom without two-dimensional scrolling except where WCAG allows. |
| **Horizontal overflow** | Unintended sideways page scrolling; a failure signal. |
| **Small-phone tiers** | Test widths 240/280 stress, 320 contractual reflow baseline, 360/390 common phones, 768 tablet, 1280 desktop. |
| **Title/status sliver defect** | Narrow-width defect where fixed status chips squeeze lesson/course titles into a vertical sliver; fix by stacking title/status and `min-width: 0`. |
| **Fluid app feel** | Product perception of an app-like LMS: stable navigation, quick feedback, preserved context, minimal disruptive reloads. |
| **App-like continuity** | High-frequency flows preserve location/focus/scroll/state while still supporting URLs, Back/Forward, refresh, and server fallback. |
| **WCAG 2.2 AA** | Accessibility conformance target. |
| **ACR / VPAT** | Accessibility Conformance Report / Voluntary Product Accessibility Template. |
| **ATAG** | Authoring Tool Accessibility Guidelines for future authoring/editor tooling. |
| **Material template research** | Documented comparison of external Material/Bootstrap/M3 template sources and derived project UI rules. |
| **`DesignTokensTest`** | Guard for token light/dark pairs, WCAG AA contrast, local assets, base template links/skip link, and token-only components. |

---

## 10. SPA and PWA terminology

| Term | Definition |
|---|---|
| **MPA** | Multi-page application; baseline server-rendered LMS with native form flows. |
| **SPA** | Single-page application; a monolithic client-side SPA is explicitly not approved. |
| **SPA island** | Focused progressively enhanced JS region mounted onto a server-rendered page. |
| **Hybrid MPA + SPA islands** | Approved architecture: server-rendered pages with selective islands for high-interaction tasks. |
| **BFF** | Backend-for-frontend; `/spa-api/v1/...` same-origin JSON endpoints over the service layer. |
| **SPA-0** | Completed `/spa-api/` security/HTTP guardrails (JSON 401, mutation guard, no-store, CSP/headers). |
| **SPA-1** | Completed learner workspace island: enrollment BFF, shared workspace query, lesson switching, progress/complete/cancel, 409/401 handling, server fallback. |
| **SPA-2** | Pending Course Authoring Studio island over 14 authoring/lifecycle actions. |
| **SPA-3** | Pending catalogue/organisation filtering and QA. |
| **Course Authoring Studio** | Future SPA-2 editing workspace for metadata, instructor assignment, modules/lessons, content, lifecycle. |
| **Course Studio 14 actions** | Update metadata, assign instructor, submit, reject, publish, archive, new draft, module add/remove/reorder, lesson add/remove/reorder, lesson content save. |
| **Server-rendered fallback** | Native forms and full-page requests remain functional without JS; islands must not replace them as a prerequisite. |
| **Deep link** | URL selecting specific server state, such as `?lesson=<lessonId>`. |
| **`history.pushState`** | Browser API used for in-page lesson URL updates while retaining Back/Forward. |
| **`popstate`** | Browser event restoring selected lesson from URL history. |
| **`pagehide`** | Browser event used by the island to clear in-memory state. |
| **409 Conflict** | Concurrent update/optimistic-lock conflict; UI must not silently overwrite and must offer reload/retry. |
| **401 session loss** | API/session-revoked response; island clears memory and hard-redirects to `/login`. |
| **403 forbidden** | Authorization/CSRF/origin rejection; UI surfaces error safely and re-enables controls. |
| **`aria-busy`** | Accessibility state on busy forms/buttons during async operations. |
| **Live region** | Accessible status/alert announcement region for async feedback. |
| **No web storage** | Project rule prohibiting user/course/enrollment data, grades, drafts, or CSRF tokens in `localStorage`, `sessionStorage`, `IndexedDB`, or service-worker caches. |
| **`spa-api.js`** | Dependency-free same-origin API client with manual redirect, timeout, JSON body, 401 handling, and `SpaApiError`. |
| **`SpaApiError`** | Client error object carrying status/problem/detail from BFF responses. |
| **`learner-workspace.js`** | SPA-1 island module: fetch/apply workspace, lesson selection, async mutations, conflict/reload UX, safe DOM rendering. |
| **`data-learner-workspace`** | Root hook for the learner workspace island. |
| **`data-api-base` / `data-csrf-token` / `data-selected-lesson`** | Root data attributes connecting page to BFF and initial selected lesson. |
| **`data-lesson-panel` / `data-lesson-link`** | Server-rendered lesson panel and navigation hooks toggled by the island. |
| **`data-progress-form` / `data-complete-form` / `data-cancel-form`** | Native fallback forms intercepted by the island for BFF mutations. |
| **`DOMParser`** | Safe parser for server-sanitized lesson HTML before DOM insertion. |
| **`textContent`** | Safe text assignment for all non-HTML fields. |
| **Playwright MCP** | Optional browser-automation tooling used for manual responsive/interaction verification; not a committed test package. |
| **PWA** | Progressive Web Application; a mobile-first proposal only, implementation not approved. |
| **Web app manifest** | PWA install metadata; no manifest exists. |
| **Service worker** | Browser background script for caching/offline; no service worker exists and offline caching is unapproved. |
| **App shell** | Minimal app chrome/navigation concept for PWA; no implemented shell/offline cache. |
| **Shell-only offline** | Proposal boundary allowing only static shell assets at most, never private learner/course data; not implemented. |
| **Install prompt / standalone display** | PWA installation/display concepts; not implemented or approved. |
| **Low-data mode** | Proposed slow/metered-network UX behavior; not implemented. |
| **Mobile-first PWA plan** | `MOBILE-FIRST-PWA-TRANSFORMATION-PLAN.md`; product/technical proposal with 240–320px Playwright evidence and external-reference audit. |

---

## 11. Testing, CI, and quality gates

| Term | Definition |
|---|---|
| **Unit tests** | Fast tests of framework-free domain/value/service behavior (`vendor/bin/phpunit --testsuite unit`). |
| **Architecture tests** | Guards enforcing layout, dependencies, config format, tokens, audit transactions, route parity, and absence of legacy trees. |
| **Integration tests** | Database-backed tests for DBAL/repositories/migrations/route parity (`--testsuite integration`). |
| **Functional tests** | Kernel/HTTP tests for auth, organisations, courses, enrollment/learning, admin, UI/SPA guardrails (`--testsuite functional`). |
| **`DatabaseWebTestCase`** | Functional base class booting the test kernel, migrating once per process, and exposing DBAL; `truncate()` boots the kernel. |
| **`ensureKernelShutdown()`** | Used by tests that seed data before creating a client to avoid booted-kernel client errors. |
| **KernelBrowser** | Symfony functional test HTTP client. |
| **`pcntl`** | PHP extension required for the admin concurrency integration regression test; skipped where unavailable. |
| **`ConfigFormatTest`** | YAML guard: only `.github/workflows/ci.yml` allowed as project YAML; `meta/external` excluded. |
| **`ProjectLayoutTest`** | Root layout/autoload/`meta/` location guard. |
| **`RouteParityTest`** | 49 baseline `app_*` route parity comparison with baseline CSV. |
| **`MvcDependencyRulesTest`** | Architecture layer/legacy-tree/production-dependency guard. |
| **`AuditTransactionRulesTest`** | Audit writes inside service transactions guard. |
| **`ModuleBoundariesTest`** | Contract/service-boundary guard (no bus/ORM/legacy adapters). |
| **`DesignTokensTest`** | Token/contrast/local-asset/template guard. |
| **`SpaSecurityGuardrailsTest`** | SPA-0 functional tests for 401, mutation guard, CSRF/origin/content-type, no-store, headers. |
| **`EnrollmentLearningFlowTest`** | Enrollment/progress/completion/cancel/SPA-1 functional tests. |
| **`VersionPinnedLearningTest`** | Version immutability/content pinning/XSS sanitization tests. |
| **`OrganisationAccessTest`** | Organisation/membership/RBAC/CSRF/UI permission tests. |
| **`CourseContentFlowTest`** | Course lifecycle/ordering/sanitization/isolation/instructor tests. |
| **`AuthenticationFlowTest`** | Registration/verification/login/reset/change-password/session tests. |
| **`ProblemResponseTest`** | RFC 7807/error mapping/no-leak/correlation tests. |
| **Test-only routes** | `/_test/problem/{type}` and `/spa-api/v1/probe` (`spa_probe`) loaded only in test env. |
| **PHPUnit deprecations** | Pre-existing notices (not failures) in project test runs. |
| **PHPStan max** | `composer static-analysis`; currently level max with an upstream 1.12 upgrade advisory. |
| **PHP CS Fixer** | `composer cs-check` (dry run) / `composer cs-fix`; must report no fixable files. |
| **Composer gates** | `composer validate --strict --no-check-publish` and `composer audit`. |
| **Container lint** | `php bin/console lint:container --env=test` and `--env=dev`. |
| **Twig lint** | `php bin/console lint:twig templates --env=test`. |
| **CI quality job** | Static validation/analysis, CS, unit+architecture, config/layout/route/container/Twig guards, dependency audit. |
| **CI database matrix** | Integration+functional suites against MySQL 8.4 and MariaDB 12.3. |
| **Browser automation artifacts** | `.playwright-mcp/` generated screenshots/snapshots/YAML; remove before local YAML guard runs. |
| **No Node toolchain** | No `package.json`, Playwright test package, or bundler in repo; adding automated browser E2E needs explicit tooling decision. |
| **Backup/restore rehearsal** | Operational backup restore proof; pending P0. |
| **Rollback rehearsal** | Operational deployment/schema rollback proof; pending P0. |
| **Load/smoke tests** | Performance/availability checks; pending P0. |
| **Visual regression** | Automated visual diff checks; pending P0. |

---

## 12. Production readiness and interoperability

| Term | Definition |
|---|---|
| **Production readiness** | The P0–P5 programme needed before production certification for the interoperable enterprise scope. |
| **Production certification** | Formal state confirming the target enterprise LMS scope is ready; not yet achieved. |
| **P0** | Operability, security, and quality foundations. P0-CFG complete; remaining P0 next. |
| **P0-CFG** | Completed configuration-format work C0–C4: TOML loader, PHP config parity/cutover, config YAML removal, YAML parser dependency removal. |
| **P1** | Teaching core: curriculum, assessments, assignments, grading, attendance/participation, communication, credentials, media/authoring. Gated. |
| **P2** | Interoperability: public API, webhooks, LTI, xAPI/LRS, SCORM/QTI/H5P/Common Cartridge, SIS standards. Gated. |
| **P3** | Identity/privacy/accessibility/localisation: SSO/SCIM/MFA, session/delegated access, DSAR/retention, WCAG/ACR, translations/RTL. Gated. |
| **P4** | Analytics, support, and operations maturity. Gated. |
| **P5** | SStack adapter and hosted cutover. Gated. |
| **Entry gate** | Required owner/product/security decision before starting a gated phase. |
| **P0 exit gate** | Review proving staging parity, restore/rollback, SLO/alerts, ASVS remediation, and E2E/a11y/load gates. |
| **P0-a / P0-b / P0-c** | Future PR sequence slices for deployment/backups, async/observability, and security/quality gates. |
| **P1-a/b/c** | Future slices for curriculum/media, assessments/grading, and communication/credentials. |
| **P2-a/b/c** | Future slices for public API/webhooks, LTI, and xAPI/content standards. |
| **P3-a/b/c** | Future slices for SSO/SCIM/MFA, privacy/DSAR/retention, and accessibility/i18n. |
| **Curriculum** | Learning-path, prerequisite, cohort/section, deadline/extension/grace-period model planned in P1. |
| **Assessments** | Question banks/items, quizzes/exams, attempts, randomization pools, item-analysis hooks planned in P1. |
| **Assignments** | Instructions/materials, submission types, resubmission/late policy, originality hooks planned in P1. |
| **Grading** | Rubrics, manual/automatic marking, feedback, moderation, gradebook, transcripts, appeals/regrade audit planned in P1. |
| **Credentials** | Certificates, verifiable badges, expiry/renewal, revoke/reissue, public verification planned in P1. |
| **Media/authoring** | Managed uploads, media library, virus scanning, image optimization, captions/transcripts, accessible documents, reuse/import planned in P1. |
| **Public API** | Versioned REST (or justified alternative) with OAuth2/OIDC client credentials, scopes, pagination, idempotency, rate limits, OpenAPI contracts. |
| **Webhooks** | Signed enrolment/completion/grade/certificate/user events with retry/dead-letter/replay and event catalogue. |
| **LTI 1.3 / Advantage** | Deployments, OIDC/JWT launches, resource links, context/role claims, NRPS/AGS/Deep Linking. |
| **xAPI / cMI5** | Learning-record statements and profile forwarding/storage in an LRS. |
| **LRS** | Learning Record Store receiving xAPI statements. |
| **SCORM** | Packaged learning-content runtime/import standard. |
| **QTI** | Question & Test Interoperability assessment import/render/score/results standard. |
| **H5P** | Interactive HTML5 content format. |
| **Common Cartridge** | Course-content packaging/import/export standard. |
| **OneRoster / SIS** | Student-information-system exchange standard and SIS integration scope. |
| **Caliper** | Learning-analytics event specification. |
| **OAuth2 / OIDC client credentials** | Planned machine/API client authentication and scopes. |
| **OpenAPI** | Planned API contract description and contract testing. |
| **Idempotency** | Safe retry semantics for API writes. |
| **Rate limits** | Request throttling controls. |
| **SSO / SCIM** | Single sign-on and provisioning/deprovisioning. |
| **SAML / OIDC** | Enterprise identity protocols considered for P3. |
| **MFA / WebAuthn / passkeys** | Multi-factor and phishing-resistant authentication options. |
| **Session/device management** | Future security feature for active session/device control. |
| **Delegated support access** | Future audited impersonation/support access and break-glass admin. |
| **Privacy programme** | Records inventory, lawful basis/consent, DSAR export/erasure, retention/legal hold, breach process, DPA/subprocessor pack. |
| **DSAR** | Data subject access request. |
| **FERPA / GDPR** | Privacy/regulatory regimes relevant to learner data. |
| **WCAG 2.2 AA** | Accessibility target for product and evidence. |
| **ATAG** | Authoring-tool accessibility guidelines. |
| **ACR / VPAT** | Accessibility conformance report/document. |
| **Localisation / RTL** | Translation workflow, locale resolution, formatting, pseudo-localisation, right-to-left layout. |
| **Analytics pipeline** | Event taxonomy, warehouse/LRS flow, data-quality checks, analytics retention. |
| **Dashboards/reports** | Learner/instructor/org/platform views, exports, course/item analysis, at-risk alerts reconciled to gradebook/LRS. |
| **Help/onboarding** | Help centre, guided onboarding, release notes, feedback loop. |
| **Support operations** | Ticket/SLA model, status page, incident comms, feature flags, controlled rollouts. |
| **Commerce boundary** | Deferred entitlement/billing ownership unless SStack assigns it. |
| **Host decision** | ESPOKE/ISPOKE classification, deployment/isolation model, manifest/resource limits. |
| **SStack adapter** | Future `Integration/SStack` manifest/request-context/database/view/event/mail mapping; not implemented. |
| **Hosted parity suite** | Future auth/course/assessment/grade/certificate/LTI/xAPI/report/a11y/security checks on host. |
| **Cutover/rollback rehearsal** | Future DNS/traffic plan, hosted cutover, rollback proof, support handover, contract freeze. |
| **OWASP ASVS 5.0.0** | Application Security Verification Standard used for security assessment. |
| **SAST / DAST / SBOM** | Static analysis, dynamic analysis, and software bill of materials gates. |
| **Penetration test** | Independent security assessment before production. |
| **SIEM** | Security information/event management export and alerting integration. |
| **SLO / error budget** | Service-level objective and allowed error budget. |
| **Observability** | Structured logs, metrics, tracing, error tracking, dashboards, alerting, status page, incident/postmortem runbooks. |
| **PITR** | Point-in-time recovery for database backups. |
| **RPO / RTO** | Recovery point objective and recovery time objective. |
| **HA** | High availability. |
| **WAF** | Web application firewall. |
| **HSTS** | HTTP Strict Transport Security. |
| **KMS / secrets management** | Managed secrets and access controls. |
| **Least privilege** | Minimum required permissions for service accounts/operators. |
| **Messenger** | Symfony async message component for supervised consumers. |
| **Outbox relay** | Future worker publishing pending outbox rows. |
| **Dead-letter** | Queue destination for repeatedly failing messages. |
| **Scheduler/cron ownership** | Explicit ownership of scheduled jobs and failed-job alerting. |
| **Backup/restore runbook** | Documented recovery procedure and drill. |
| **Migration/rollback runbook** | Documented schema/deployment migration and rollback process. |
| **ESPOKE / ISPOKE** | SStack host deployment/classification concepts relevant to P5. |
| **Commerce deferred** | Billing/entitlement ownership is outside current programme scope. |

---

## 13. Migration, extraction, and historical terms

| Term | Definition |
|---|---|
| **Extraction strategy** | Copy the LMS implementation from DGLab into a standalone repository; DGLab becomes a frozen reference and the standalone repo is authoritative. |
| **Source baseline** | Verified DGLab `main` commit `543329ed84a2148308e0cc455ac7e2fe27cf35f4` used for extraction evidence. |
| **Specification v2.1** | Architecture specification with 160 original plus 3 follow-up decisions (163 total). |
| **Architecture decision families** | `A-*` (application), `D-*` (domain), `E-*` (engineering), `ADR-*` (decisions), `DB-*` (database). |
| **Committing baseline tag** | `mvc-baseline-2026-12-13` = `5b7748cb6b80c528fa0c6383b534826ac4d95671` (merge of PR #12). |
| **Pre-admin baseline** | `148d3e4` (merge of PR #10). |
| **Pre-relocation paths** | Historical `src/`, root `docs/`, root `scripts/` references preserved in historical docs; current layout uses root code and `meta/`. |
| **`TEMPORARY-MVC-MIGRATION-ARCHITECTURE.md`** | Historical MVC/SStack migration architecture record; historical paths preserved. |
| **`MVC-MIGRATION-TODO.md`** | MVC progression tracker; completed migration record plus relocation notes. |
| **`SSTACK-MVC-SERVICE-MANIFEST.md`** | Current service/API manifest and SStack seam constraints; no SStack runtime code exists. |
| **`SPEC-001-v2.1.md`** | Complete architecture specification and decision baseline. |
| **`DELIVERABLE-*` / `PHASE-1-*`** | Historical extraction/readiness/implementation reports; do not rewrite captured facts. |
| **Gate 2A–2F** | Staged foundation/domain implementation gates. |
| **Phase 2B** | Identity and organisation subsystem. |
| **Phase 2C** | Course content/authoring subsystem. |
| **Phase 2D** | Enrollment and learning subsystem. |
| **Domain-derived cleanup** | Removal/cleanup of legacy trees and residual contracts after MVC extraction (PRs #29–#32). |
| **Root-layout relocation** | PR #43 move of `src/` application code to root. |
| **`meta/` relocation** | PR #44 move of docs/scripts to `meta/`; PR #45 status sync. |
| **External reference intake** | PR #50 commit of `meta/external` Material Kit/MDB references with nested `.git` metadata removed. |
| **Mobile-first proposal** | PR #53 introduction of the mobile/PWA plan; v0.3 audit expansion later in working tree. |
| **Historical glossary appendix** | Earlier migration architecture had an Appendix H glossary; current maintained glossary is this file. |

---

## 14. Project status terms

| Term | Definition |
|---|---|
| **Complete** | Merged and verified; not merely planned or locally drafted. |
| **Current** | Active/next focus at status snapshot. |
| **Not started** | No implementation exists. |
| **Decision needed** | Blocked on owner/product/security choice. |
| **Not approved** | Explicitly outside approved scope until a new decision. |
| **Status snapshot** | Maintained `PROJECT-STATUS.md` view of finished/current/unfinished work. |
| **Finished work** | Merged PRs/verified commits with tests/CI evidence. |
| **Unfinished work** | Defects, pending phases, open decisions, and unapproved directions. |
| **Maintained-doc sync** | Updating README/status/active plans/trackers after merged changes. |
| **Historical snapshot** | Preserved record of captured facts/paths; add notes instead of rewriting. |
| **Uncommitted working tree** | Local changes not yet merged/committed; must be inspected before editing or relying on status. |

---

## 15. Maintenance

- Add new project-specific terms here when they enter active plans, routes, tables, services, UI components, or operational tooling.
- Keep definitions aligned with the implementation and active plans; do not define unimplemented future terms as if they exist.
- Link this glossary from `README.md`, `meta/docs/README.md`, `AGENTS.md`, and `PROJECT-STATUS.md`.
- Update the version and change record when the glossary scope changes.
- Do not include secrets, credentials, local passwords, or `.env.local` contents.

---

## Change record

| Date | Change |
|---|---|
| 2026-12-26 | Initial maintained glossary covering architecture, security, UI/UX, SPA/PWA, testing, and production-readiness terms. |
| 2026-12-27 | Expanded to project-wide scope: configuration/environments, local operations, identity/organisation, course content, enrollment/learning, shared infrastructure, domain error model, detailed testing guards, migration history, and full P0–P5/interoperability vocabulary. |
