# SStack Integration Seam — MVC Service Manifest

| Field | Value |
|---|---|
| Document ID | SS-LMS-ARCH-MVC-003 |
| Status | Current integration seam (standalone Symfony app remains authoritative) |
| Date | 2026-12-22 |
| Architecture | [`TEMPORARY-MVC-MIGRATION-ARCHITECTURE.md`](TEMPORARY-MVC-MIGRATION-ARCHITECTURE.md) |
| Tracker | [`MVC-MIGRATION-TODO.md`](MVC-MIGRATION-TODO.md) |

This document is the boundary between the standalone SovereignStack-LMS and the future SStack host. It is a manifest and constraint set, not an adapter. **No SStack code is imported and `Integration/SStack/` remains empty** until SStack host contracts are accepted and versioned.

---

## 1. Executive position

The LMS is now a feature-grouped MVC modular monolith:

- `Controller/*` — HTTP adapters.
- `Service/*` — framework-neutral use-case boundary, including commands, queries, contracts and policies.
- `Model/*` — typed records, enums and value objects; excluded from service registration.
- `Repository/*` — DBAL persistence interfaces and implementations.
- `Security/*` — authentication/authorisation infrastructure and permission checker.
- `Support/*` — transactions, database codecs, clock, identifiers, audit, outbox, mail, storage, correlation, exceptions, results, HTTP problem responses and messenger prototypes.
- `Command/*` — Symfony console adapter (bootstrap command).
- `templates/*` — journeys (`identity`, `course`, `learning`, `enrollment`, `organisation`, `admin`).

`Shared`, module-level `Domain`/`Application`/`Infrastructure`/`Presentation` trees and legacy handler/controller paths are removed.

SStack is the intended production host, not a current dependency. The standalone Symfony application must remain deployable and tested indefinitely.

---

## 2. Service API inventory

All methods accept typed inputs (`Service/<Feature>/Command` or `Query`) and return plain PHP values, entities or documented exceptions. Services never require an HTTP request or Twig environment.

### Identity

| Service | Methods | Notes |
|---|---|---|
| `Service\Identity\AuthService` | `register`, `verifyEmail`, `requestPasswordReset`, `resetPassword` | Password policy, token purpose/expiry, generic reset responses; registration audit is transactional; verification mail is post-commit. |
| `Service\Identity\AccountService` | `changePassword` | Current-password verification, password policy, transactional password change + audit. |
| `Service\Identity\AdminService` | `searchUsers`, `userDetail`, `assignRole`, `revokeRole`, `suspendUser`, `deactivateUser`, `reactivateUser` | Last-platform-administrator guard, role-row locking, organisation-scoped assignment validation, idempotent role assignment, audit-on-change only. |
| `Service\Identity\UserTokenService` | `issue`, `consume` | Single-use hashed verification/reset tokens; replacement is transactional. |

### Organisation

| Service | Methods | Notes |
|---|---|---|
| `Service\Organisation\OrganisationService` | `create`, `addMembership`, `endMembership`, `listMembers`, `listForActor`, `organisationDetail` | Actor permission checks at the service boundary; transactional write + audit; organisation-scoped queries. Ending membership immediately removes the user's effective organisation-scoped role permissions. |

### Course

| Service | Methods | Notes |
|---|---|---|
| `Service\Course\CourseAuthoringService` | `listVisibleCourses`, `organisationsFor`, `listCourses`, `getCourse`, `courseForEditing`, `create`, `update`, `addModule`, `removeModule`, `reorderModules`, `addLesson`, `removeLesson`, `reorderLessons`, `saveLessonContent`, `assignInstructor`, `instructorsForCourse`, `instructorCandidates` | Draft/review authoring, ordering with duplicate-free exact sets, content sanitisation, instructor effective windows. |
| `Service\Course\CoursePublishingService` | `submitForReview`, `rejectReview`, `publish`, `archive`, `createDraftVersion` | Publish locks the latest course version row inside the transaction before validation; immutable published versions; atomic course pointer update + audit. |
| `Service\Course\LearnerCourseCatalog` | catalogue reads for learner `Controller\Learning` | Read-side adapter over course/enrollment content providers. |

### Enrollment and Learning

| Service | Methods | Notes |
|---|---|---|
| `Service\Enrollment\EnrollmentService` | `enrol`, `cancel`, `getEnrollment`, `listEnrollments` | Unique active enrolment, version binding, visibility/membership checks, transactional audit + outbox. |
| `Service\Learning\LearningService` | `recordLessonProgress`, `completeEnrollment` | Enrollment-row lock, optimistic version conflict retry (3 attempts), required-module completion, exactly-once completion row, audit + outbox. |
| `Service\Learning\LessonProgressRecorder` | `recordLessonProgress` | Called inside `LearningService` transaction; updates lesson/module progress with compare-and-set semantics. |

### Supporting services and adapters

| Area | Location | Responsibility |
|---|---|---|
| Transactions | `Support\Database\TransactionManagerInterface`, `DbalTransactionManager` | Service-owned transaction boundary; nested support; rollback propagation. |
| Database codecs / health | `Support\Database\DatabaseValue`, `DateTimeCodec`, `ConnectionHealthChecker` | Scalar/timestamp normalisation and readiness probe. |
| Audit / outbox | `Support\Audit\*`, `Support\Outbox\*` | Transactional audit row and outbox event; outbox delivery is a separate later capability. |
| Mail | `Support\Mail\AccountMailerInterface`, `SymfonyAccountMailer` | Verification/reset mail after commit; transport failure logged, not rolled back. |
| Storage | `Support\Storage\FileStorageInterface`, `LocalFileStorage` | Private local storage with opaque keys and validation. |
| Identity/security | `Security\PermissionChecker`, `Security\Identity\*`, `Security\SecurityUserAwareInterface` | RBAC checks; organisation-scoped roles require active membership; Symfony user provider/password hasher and session revocation subscribers. |
| HTTP problem responses | `Support\Http\ProblemDetailsFactory`, `ProblemResponseListener` | RFC 7807 responses; no internal leakage. |
| Console | `Command\Identity\BootstrapPlatformAdminCommand` | Bootstrap platform admin only. |
| Messenger prototypes | `Support\Messenger\*` | Prototype async/failing message handlers; not part of the LMS business contract. |

### Contracts retained for tests and future adapters

Repository interfaces remain where test doubles or cross-module seams require them (for example `UserRepositoryInterface`, `EnrollmentRepositoryInterface`, `LessonProgressRepositoryInterface`). Cross-module contracts live under `Service/<Feature>/Contract`; adapters implement them for the consuming module. No generic service locator, command bus or ORM is introduced.

---

## 3. Inputs, outputs and failure model

- Inputs are typed commands/queries under `Service/<Feature>/Command` and `Service/<Feature>/Query`.
- Outputs are entities, value objects, summaries or plain arrays documented on the service method.
- Expected failures are typed exceptions under `Support\Exception` (for example `ValidationException`, `ForbiddenException`, `NotFoundException`, `ConflictException`) or model exceptions under `Model/<Feature>/Exception`.
- HTTP controllers translate failures to status codes/flash messages; services do not depend on HTTP.
- A future SStack adapter must map host context into the same typed inputs and map typed exceptions to its own transport responses.

---

## 4. Data ownership and tenancy

### Ownership

The LMS owns its 26 tables and its migration history (see [`migration-baseline/BASELINE.md`](migration-baseline/BASELINE.md)). No schema, table, column or ID change is part of the MVC migration.

| Area | Tables |
|---|---|
| Identity | `users`, `user_profiles`, `user_tokens`, `roles`, `permissions`, `role_permissions`, `user_roles` |
| Organisation | `organisations`, `organisation_memberships` |
| Course | `courses`, `course_versions`, `course_modules`, `lessons`, `lesson_contents`, `course_categories`, `course_category_assignments`, `course_instructors` |
| Enrollment/Learning | `enrollments`, `lesson_progress`, `module_progress`, `course_completions` |
| Support/outbox/messaging | `audit_events`, `outbox_messages`, `messenger_messages`, `messenger_prototype_events`, `messenger_prototype_failures` |

### Identity and tenancy mapping

- LMS currently owns its users, profiles, tokens, roles, permissions, organisations and memberships.
- `SecurityUser` / `DbalUserProvider` adapts LMS users into Symfony Security; `SessionSecuritySubscriber` revokes live sessions on account-status or security-version changes.
- Tenant-scoped operations carry explicit `organisation_id` in the service input; repositories scope queries by organisation (no hidden session/form inference).
- Actor and learner identifiers are explicit inputs (`actorUserId`, `learnerUserId`, incoming/outgoing `instructorUserId`).
- SStack identity ownership is **undecided**: the future adapter must decide whether SStack Hub Identity owns users or maps to LMS users, and how organisation membership and session revocation cross the boundary. Until then, LMS identity remains authoritative.

---

## 5. SStack boundary constraints

1. **No SStack imports.** No `SovereignStack\SStack\*`, `SovereignStack\Core\*`, `SovereignStack\Hub\*` or `SovereignStack\Bridge\*` imports in the LMS.
2. **No SStack runtime assumption.** SStack `main` has no merged framework code; only CORE-10 exists in open PR #3 with documented defects. The LMS must not depend on it.
3. **Service boundary is the seam.** Services and Models are framework-neutral; controllers, Twig, Symfony Security and console are adapters that a host can replace.
4. **Configuration stays Symfony.** Do not adopt SStack TOML/config types while SStack namespaces and config API are unsettled.
5. **Database compatibility gate.** LMS supports MySQL 8.4 and MariaDB 12.3 with DBAL-only SQL. DGLab's database layer is MySQL + SQLite; SStack's native database layer is deferred (CORE-19). A future adapter must prove equivalent migrations, locks, generated columns and unique indexes on both LMS engines.
6. **Events.** LMS keeps its transactional outbox table and event names (`EnrollmentCreated`, `EnrollmentCancelled`, `EnrollmentCompleted`). SStack event delivery is not a dependency; an outbox relay/worker is a separate capability.
7. **Application classification.** DGLab classified LMS as an ISPOKE; the standalone LMS has public user journeys and may be ESPOKE-like. This decision belongs to SStack architecture after host and deployment models are accepted.

### Future adapter shape (not implemented)

When SStack host contracts are accepted, `Integration/SStack/` may contain:

- a manifest/application provider for the SStack host;
- PSR-7 request/context → typed service input mapping;
- service output/exception → PSR-7 response mapping;
- DBAL/database adapter satisfying the MySQL/MariaDB gate;
- outbox publisher/relay integration;
- identity/tenancy mapping per the accepted ownership decision.

No placeholder interfaces or SStack-specific code are added now.

---

## 6. Verification gates

| Gate | Command / evidence |
|---|---|
| Unit + architecture | `vendor/bin/phpunit --testsuite unit,architecture` |
| Integration | `vendor/bin/phpunit --testsuite integration` (MySQL 8.4 and MariaDB 12.3) |
| Functional | `vendor/bin/phpunit --testsuite functional` (both engines) |
| Route parity | `RouteParityTest` against `meta/docs/migration-baseline/routes.csv` (49 routes) |
| Static analysis | `composer static-analysis` (PHPStan max) |
| Style | `composer cs-check` |
| Container/config format | `php bin/console lint:container --env=test`, `php bin/console lint:container --env=dev`, `php bin/console lint:twig templates --env=test`, `ConfigFormatTest` (no config YAML), `RouteParityTest` |
| Dependency audit | `composer audit` clean |
| No legacy trees | `MvcDependencyRulesTest::testLegacyLayerTreesAreGone` |
| No contracts/bus/ORM | `ModuleBoundariesTest` + `MvcDependencyRulesTest` |

---

## 7. Known follow-ups

- Deduplicate per-module contract adapters in the final cleanup pass.
- Add a forked two-connection publish concurrency test (row lock is implemented; lock-usage coverage exists).
- Add a database rollback failure-path test for audit persistence failure (transaction rule test enforces placement; rollback path is covered by DBAL transaction tests).
- Decide identity/tenancy ownership and ESPOKE/ISPOKE classification with SStack owners before implementing the adapter.
