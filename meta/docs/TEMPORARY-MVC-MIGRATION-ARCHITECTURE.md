# Temporary MVC Migration — Architecture & SStack Reintegration Plan

| **Document control** | **Value** |
|---|---|
| Document ID | SS-LMS-ARCH-MVC-002 |
| Version | 2.0 — implementation-ready proposal |
| Status | Historical implementation record — migration complete; see relocation note |
| Review date | 13 December 2026 |
| Supersedes | [`migration-archive/SS-LMS-ARCH-MVC-001-v1.0.docx`](migration-archive/SS-LMS-ARCH-MVC-001-v1.0.docx) (SS-LMS-ARCH-MVC-001 v1.0) |
| Primary repository | `DGCodeIdeas/SovereignStack-LMS` |
| Historical source | `DGCodeIdeas/DGLab` at `543329ed84a2148308e0cc455ac7e2fe27cf35f4` |
| Intended future host | `DGCodeIdeas/SStack` |
| Migration style | Incremental feature-slice refactor; zero schema change |
| Review method | Full local clone of all three repositories plus GitHub API, PR, workflow and Actions evidence |

**Status qualification.** SStack is the intended production host, not a runtime that exists yet. Its `main` branch contains one commit (`README-init.md`), no framework code is merged, and its only implementation candidate is CORE-10 in open PR #3. This document therefore treats SStack as a *future contract*, not as a current dependency. The migration must leave a standalone Symfony application that works indefinitely on its own.


> **Relocation note (2026-12-25):** This document records the MVC migration phases and keeps the `src/` paths captured at the time. Application code now lives at the project root (`Controller/`, `Model/`, `Repository/`, `Security/`, `Service/`, `Support/`, `Command/`, `Form/`, `Integration/` and `Kernel.php`), `src/` is removed, and documentation/scripts live under `meta/`. Live documentation references point to `meta/docs/`.

---

## Contents

1. Executive decision
2. Evidence base and method
3. Repository landscape and verified relationships
4. Current architecture and measured complexity
5. Target architecture: pragmatic feature-grouped MVC
6. Feature-by-feature migration map
7. Data, transactions and invariants
8. Authentication, authorisation and tenant isolation
9. Views, forms, validation and HTTP behaviour
10. SStack reintegration boundary
11. GitHub Actions and quality gates
12. Incremental execution plan
13. Pull-request sequencing and review gates
14. Testing strategy and acceptance criteria
15. Operational, deployment and rollback plan
16. Risks, mitigations and decision register
17. Definition of done
- Appendix A — Current artifact inventory
- Appendix B — Route parity checklist
- Appendix C — Handler-to-service migration map
- Appendix D — Repository interface retention decision
- Appendix E — Audit, transaction and mail remediation inventory
- Appendix F — Evidence register and corrections to v1.0
- Appendix G — SStack application-host contract summary
- Appendix H — Glossary

---

# 1. Executive decision

**Decision proposed:** migrate SovereignStack-LMS from its current domain-oriented / layered module structure (`Domain`, `Application`, `Infrastructure`, `Presentation`) to a conventional, feature-grouped **pragmatic MVC modular monolith** for the standalone phase.

This is an internal code-organisation and application-flow refactor. It does **not** change:

- the product scope or user journeys;
- business rules, invariants or security policy;
- the database schema, table names, identifiers, migrations or token/password formats;
- the HTTP contract, route names, redirects or session semantics;
- the supported database engines, MySQL 8.4 and MariaDB 12.3;
- the Symfony 7.4 runtime or Doctrine DBAL-only persistence strategy.

**Target shape:** Symfony 7.4 + Twig + Bootstrap + Doctrine DBAL (no ORM), with feature-grouped `Controller`, `Model`, `Service`, `Repository`, `Form`, `Security` and `Support` areas. Controllers handle HTTP only. Services coordinate use cases, authority checks and transactions. Repositories own SQL and row mapping. Models are plain typed PHP records with only the local behaviour that is genuinely useful. Views remain Twig.

**Why temporary:** the standalone LMS is expected to be re-homed within SStack. The portability seam is therefore the **service/application API**, not the Symfony controller layer. The MVC structure must be easy to understand now and cheap to adapt later. It must not build a second framework inside the LMS.

## 1.1 Why not preserve the current pattern

The current structure is a competent layered modular monolith, but its ceremony is disproportionate to a single Symfony web application:

- 16 controllers are backed by 32 command classes, 38 handlers and 6 query classes.
- One controller (`CourseController`) is 775 lines with 18 constructor dependencies.
- 49 files live under `Application/Contract` (27 interfaces, 14 adapters and 8 records/exceptions).
- 17 domain repository interfaces each have a DBAL implementation and 16 of them have in-memory test doubles.
- Routine edits cross command → handler → domain entity → repository interface → DBAL repository → controller → template.

For a small team expanding a single web application, that vocabulary has a real navigation cost. The goal is to remove architecture ceremony that is not buying leverage — not to remove business rules.

## 1.2 Why not fat controllers

A fat-controller rewrite would be cheaper only for the first few screens. It would quickly produce repeated SQL, scattered permission checks, non-atomic updates, and behaviour that cannot be reused by a future SStack adapter. This proposal keeps a small Service layer as the application-behaviour boundary. That is the practical form of MVC recommended here.

## 1.3 Non-negotiable outcomes

- All learner, instructor, organisation and platform-admin journeys continue to work.
- Existing migrations and tables remain the source of truth. No broad schema renaming, re-keying or ID regeneration.
- MySQL 8.4 and MariaDB 12.3 remain first-class CI targets.
- Organisation scoping, permission rules and account state are enforced in Services and in scoped Repository queries.
- Published course versions remain immutable; enrolments remain bound to the version enrolled in.
- Learning progress and completion retain idempotency, optimistic locking and lifecycle rules.
- Business-facing Services and Models do not depend on Symfony HttpFoundation, Twig, session or Controller classes.
- The migration can be reverted by code rollback without restoring or rewriting data.
- The LMS remains deployable on Symfony after the migration; SStack integration is a separate, later adapter.

---

# 2. Evidence base and method

## 2.1 Sources

This document is based on:

1. A full local clone of `DGCodeIdeas/SovereignStack-LMS` at `148d3e4215d76e07a9cdd77a8410bce1d7a6d5ee` (merge of PR #10, 21 November 2026), including uncommitted work in the working tree.
2. A full local clone of `DGCodeIdeas/DGLab`, main at `ec8d06590a1e725d4dd48b7504a01d56b0143cc2` (README update, 24 November 2026), plus all PR heads fetched from `refs/pull/*/head`.
3. A full local clone of `DGCodeIdeas/SStack`, main at `bce2f4364a31074f19357745d8e695be5e2fec0a` (initial commit), plus all seven PR heads.
4. GitHub REST API snapshots of repository, pull-request and Actions state on 13 December 2026.
5. The CI workflows in `.github/workflows/` of all three repositories and the recent Actions run history.
6. The existing LMS architecture specification and gates in `meta/docs/`.

## 2.2 Verified pinned SHAs

| Repository | Reference | SHA | Date | Meaning |
|---|---|---|---|---|
| LMS | `main` / `HEAD` | `148d3e4215d76e07a9cdd77a8410bce1d7a6d5ee` | 2026-11-21 | Merge of PR #10; current committed baseline |
| LMS | working branch | `feature/phase-2f2-p3-closure` | 2026-12-13 | Points at `main`; 21 modified files and an untracked enum directory are present |
| DGLab | extraction baseline | `543329ed84a2148308e0cc455ac7e2fe27cf35f4` | 2026-11-14 | The LMS source baseline recorded in the LMS README |
| DGLab | `main` | `ec8d06590a1e725d4dd48b7504a01d56b0143cc2` | 2026-11-24 | README update only; code unchanged since the LMS baseline |
| SStack | `main` | `bce2f4364a31074f19357745d8e695be5e2fec0a` | 2026-11-14 | Initial commit; no framework code |
| SStack | PR #1 head | `c838946` | 2026-11-14 | CLI + Core reconstruction (closed, unmerged) |
| SStack | PR #2 head | `d042db1` | 2026-11-16 | CORE-10 spec + K-S0b analysis (open) |
| SStack | PR #3 head | `c377cb4` | 2026-11-17 | CORE-10 implementation (open) |
| SStack | PR #4 head | `1af1b10` | 2026-11-17 | Context restoration report (open) |
| SStack | PR #5 head | `ed8c087` | 2026-11-17 | TOML 1.1 research (open) |
| SStack | PR #6 head | `63c0581` | 2026-11-26 | Application-hosting assessment (open) |
| SStack | PR #7 head | `e87c329` | 2026-11-26 | Application-host placement assessment (open) |

## 2.3 Review limitations

- GitHub repository, PR and workflow counts are time-sensitive snapshots; re-check before implementation.
- SStack PR #6 and PR #7 are read-only architecture assessments. They are evidence of direction, not executable contracts.
- SStack PR #3 has documented defects and is not merged. Its config API is not a stable dependency.
- No production runtime exists for SStack, so no runtime compatibility claim can be made.
- The current LMS working tree is not clean. Phase 0 must create a reproducible baseline from committed code (see §12).

---

# 3. Repository landscape and verified relationships

## 3.1 Three repositories, three jobs

| Repository | Role | Verified state (13 Dec 2026) | Implication for this migration |
|---|---|---|---|
| **DGLab** | Historical framework monorepo and experimental reference implementation | 572 commits; 0 open / 379 closed PRs; 9 workflow files; 3,509 Actions runs; 355 PHP files (including component tests) in `Core`, `Hub`, `Bridge`, `Spokes`, `Products`, `app`; 96 test files; README labels the project an experimental archive and its audit register self-declares incompleteness | Use as provenance and design evidence. Do not treat it as the production host or as a currently stable API. |
| **SovereignStack-LMS** | Standalone Symfony 7.4 LMS extracted from DGLab | 60 commits; 1 open / 9 closed PRs; 1 CI workflow; 79 Actions runs, latest #79 success; 313 PHP source files / 16,488 LOC; 95 test files; 5 migrations; 26 tables | This is the active product to refactor. Preserve its working application and data model. |
| **SStack** | Intended production-oriented reconstruction and successor runtime | 1 commit; 7 PRs (PR #1 closed unmerged; PRs #2–#7 open); 16 Actions runs; no framework code on `main`; only CORE-10 implementation exists in PR #3 | Future host direction. Not an integration target yet. Keep framework-neutral seams and wait for accepted host contracts. |

## 3.2 DGLab: verified state and the stale LMS claim

DGLab main is `ec8d065` and its only change after the LMS extraction baseline `543329e` is a README update on 24 November 2026. **DGLab main's source code has not changed since the LMS was extracted.** This makes the relationship unusually clean: the LMS baseline and DGLab's current main source are the same code state.

DGLab's implementation state at that baseline:

- 14 Core component directories (`Config`, `Container`, `Crypto`, `Database`, `ErrorHandler`, `EventDispatcher`, `Filesystem`, `HttpMessage`, `Kernel`, `Logger`, `Middleware`, `NeoSpx`, `Router`, `View`).
- 2 Hub packages (`Config`, `Identity`).
- 1 Bridge package (`Vanguard`).
- 4 Spoke packages (`External/Canvas`, `Internal/Codex`, `Internal/Showcase`, `Internal/Lms`).
- 9 workflows: `architecture-boundary-lint`, `architecture-fitness`, `architecture-lint`, `ci`, `packages-ci`, `pr-title-lint`, `release-validation`, `release`, `secret-scan`.
- CI includes change detection, component tests, integration tests, architecture validation, static analysis, a secret scan with a canary self-test, and an aggregate gate.
- 3,509 total workflow runs; latest main CI and Secret Scan runs succeeded on 24 November 2026.
- The integrity register is explicitly living and incomplete; the README cites 92 findings, while the V2 register references 84 unique finding IDs across reconciled and out-of-scope sets.

**Correction to v1.0:** the prior document repeated DGLab's README claim that the LMS spoke has "Progress entity/migration, but progress persistence, application service and HTTP/API wiring are not present on `main`." That README statement is stale. At `543329e`, DGLab already contains:

- `Spokes/Internal/Lms/Application/Service/ProgressApplicationService.php`
- `Spokes/Internal/Lms/Infrastructure/Persistence/MySQLProgressRepository.php`
- `Spokes/Internal/Lms/migrations/004_create_progress_table.php` (SQL migration `004_create_progress_table.sql`)
- `app/Controller/Lms/ProgressController.php`
- 14 LMS API routes wired in `app/ApplicationFactory.php`, including course create/list/get/update/publish/archive/versions, module list, enrolment create/cancel/re-enrol, and progress record/get/list.

The DGLab LMS spoke contains 44 PHP files and 7 test files at baseline. It is a wired JSON API slice with course, module, enrolment and progress application services. It is still much smaller than the standalone LMS (313 PHP files), lacks the LMS's organisation tenancy, identity stack, authoring UI, course-content depth and full versioning semantics, but it is not merely an entity/migration foundation.

**Consequence:** the prior document's directional conclusion is right — the standalone LMS has expanded far beyond DGLab's LMS spoke — but its specific evidence is wrong. Reintegration is a product/module design exercise, not a folder copy. The corrected evidence strengthens the case for a service-API seam because DGLab's LMS already demonstrates an HTTP/service split that can inform the future adapter.

## 3.3 SovereignStack-LMS: verified baseline

The LMS is a standalone Symfony 7.4 application (7.4.23 at the committed baseline; 7.4.27 after the security patches in PRs #11 and #15) on PHP 8.4 with Doctrine DBAL 4.5.1, no ORM, Doctrine Migrations and Twig 3.32.1 (custom CSS; no Bootstrap dependency). The committed baseline is `148d3e4` (merge of PR #10, 21 November 2026). PRs #2–#10 are merged; PR #1 remains open but is superseded by the merged foundation work.

The README is stale: it still says Gate 2C is "pending review in PR #5" while PRs #5–#10 are merged. The implementation-state evidence is the PR history and `main`, not the README status paragraph.

Current metrics (verified locally):

| Metric | Value |
|---|---:|
| PHP files in `src/` | 313 |
| Lines in `src/` | 16,488 |
| Feature modules | 6 (`Identity`, `Organisation`, `Course`, `Enrollment`, `Learning`, `Shared`) + empty `Administration` directory |
| Controllers | 16 |
| Controller LOC | 2,141 |
| Handlers | 38 |
| Commands | 32 |
| Queries | 6 |
| Domain repository interfaces | 17 |
| DBAL repository implementations | 17 |
| Entities | 16 |
| Value objects | 19 |
| Enums | 8 |
| Twig templates | 19 |
| Tests | 95 files (59 unit, 26 integration, 8 functional, 2 architecture) |
| Test doubles | 14 shared fakes + 17 module-local test doubles (10 of them repository doubles) |
| Migrations | 5 |
| Tables | 26 (including infrastructure tables) |
| Route attributes | 50 (49 named routes) |

The working tree is **not clean**: 21 tracked files are modified (admin closure work), `src/Identity/Application/Enum/` is untracked, and the v1.0 docx is untracked. Phase 0 must commit or stash this work and tag a clean baseline before any migration commit.

## 3.4 SStack: verified state and host proposals

SStack's `main` contains only `README-init.md`. The repository has seven pull requests:

| PR | Topic | State | Verified content |
|---|---|---|---|
| #1 | CLI + Core reconstruction | Closed, unmerged | 44 files, 1,853 insertions: Kernel, Container, Config, Router, EventDispatcher, ErrorHandler, Logger, CLI. Namespace `SovereignStack\SStack\`. |
| #2 | CORE-10 spec + K-S0b dependency analysis | Open | 14 documents, 2,102 insertions: component inventory, build waves, conflicts, owner decisions, implementation sequence. |
| #3 | Configuration & Environment Loader | Open | 32 files, 3,216 insertions: CORE-10 implementation plus TOML parser and tests. Namespace `SovereignStack\Core\`. |
| #4 | Context restoration report | Open | 979-line report. |
| #5 | TOML 1.1 research | Open | 15 files, 7,057 insertions. |
| #6 | Independent application-hosting assessment | Open | 681-line read-only assessment. |
| #7 | Application-host placement assessment | Open | 547-line read-only assessment. |

Verified SStack facts relevant to the LMS:

- **No framework code is merged.** PR #7 states this explicitly and the clone confirms it.
- **Only CORE-10 exists as an implementation candidate**, and it is in open PR #3. PR #4's fresh-checkout verification records 99 passing tests / 131 assertions at the PR's own PHPStan level 8, but **34 errors at level max + bleedingEdge** and three reproduced TOML parser defects: signed integers lose their sign, invalid datetimes raise the wrong exception type, and nested arrays-of-tables duplicate the parent entry.
- **The namespace is not settled.** PR #1 uses `SovereignStack\SStack\Core\...`; PR #3 uses `SovereignStack\Core\...`; DGLab uses `SovereignStack\Core\...`. A later decision must reconcile this.
- **OD-021 is approved but not recorded in the repository.** PR #7 records that the owner approved multiple independently composed applications as a first-class platform capability. The decision is not in `owner-decisions-2026-11.md`, which is a governance gap.
- **The host is proposed, not implemented.** PR #7 recommends a dedicated Application Host at the installation composition boundary: above Core, below applications, outside Hub and CLI. Each application gets its own manifest, composition root, Kernel instance, container scope, router and providers.
- **The reconstruction sequence is binding:** Core → CLI → independent tiers → Loom → integration (OD-009). SStack is at the very start of Core.
- **The app model is proposed:** an `apps/<id>/app.toml` manifest declaring id, version, composition root, provided/required contracts, route mounts, command namespace, queue consumers and providers; per-app lifecycle states (Registered → Validating → Resolving → Booting → Active/Failed/Draining/Stopped); per-app failure isolation; boot order by contract dependencies.
- **Isolation is honest:** SStack explicitly does not claim security isolation from namespaces or container scopes. Model A (shared process) shares a heap; Model B (separate worker pools) provides process isolation; Model C (separate deployments) provides the strongest boundary. The LMS must not be designed around an assumed security boundary that the host does not provide.

## 3.5 The relationship chain

```
DGLab (experimental framework + historical monorepo)
  main source at 543329e (14 Nov 2026)
        |
        | verified extraction baseline
        v
SovereignStack-LMS (standalone Symfony product)
  main 148d3e4 (21 Nov 2026)
        |
        | temporary internal simplification: layered modules -> MVC
        | keep data model + behaviour + framework-neutral service seam
        v
SStack (intended production host)
  main bce2f43 (one README commit); host proposal only in open PR #6/#7
        |
        | future Application Host: manifests, per-app Kernel, contracts
        v
SStack-hosted LMS application (ESPOKE vs ISPOKE undecided)
```

**Critical interpretation:** these are not three interchangeable branches of one application. DGLab is the historical source. The LMS is the feature-rich standalone product. SStack is the intended successor runtime. The only stable things the LMS can rely on today are its own code, data and tests.

## 3.6 What the relationship means for the refactor

1. **The LMS must remain a complete standalone Symfony application.** SStack cannot host it today.
2. **The service layer is the only viable future seam.** Controllers and Symfony types are replaceable adapters; plain PHP services, typed inputs/outputs and repository contracts are portable.
3. **No SStack imports.** Do not import SStack Core, Kernel, Container, Router, Config or TOML types. Namespaces and contracts are not stable.
4. **Database portability must be proven, not assumed.** LMS supports MySQL 8.4 + MariaDB 12.3. DGLab's database layer is MySQL + SQLite. SStack's CORE-19 native database layer is deferred because Doctrine is a forbidden dependency. MariaDB parity is unproven.
5. **Reintegration is a separate programme.** It starts after SStack has an executable host and accepted contracts; the MVC migration must not block on it.

---

# 4. Current architecture and measured complexity

## 4.1 Current module structure

Each feature module currently contains four layers:

```
src/<Module>/
  Domain/
    Entity/  Enum/  Exception/  Repository/  ValueObject/
  Application/
    Command/  Contract/  Handler/  Policy/  Query/  Security/  Service/  Support/
  Infrastructure/
    Persistence/  Security/  Console/
  Presentation/
    Controller/
```

`Shared` has the same four-layer split plus technical services. `src/Administration` is an empty directory; there is no admin module with PHP files. Admin workflows currently live in `Identity` (`AdminUserController`, `SuspendUserController`, `AssignRoleHandler`, `SuspendUserHandler`, `DeactivateUserHandler`, `ReactivateUserHandler`, `RevokeRoleHandler`) and in `Organisation` for membership operations.

## 4.2 Where the complexity is concentrated

- **Course:** 96 PHP files, 17 handlers, 18 routes in one 775-line controller with 18 constructor dependencies. Course versioning, review, publishing, module/lesson ordering and rich-text content are the most complex behaviours.
- **Identity:** 75 PHP files, 11 handlers, 11 controllers (auth, account, admin, verification, reset) and the token/password/role policies.
- **Enrollment/Learning:** 69 files, 6 handlers; version binding, unique active enrolment, progress recording, completion idempotency and optimistic locking.
- **Shared contracts:** 49 files under `Application/Contract`, including 27 interfaces and 14 adapters. Cross-module adapters exist because modules may only reference each other through contracts.
- **Repository seams:** 17 interfaces, 17 DBAL implementations and 16 in-memory test doubles. These are not pure ceremony; they support 59 unit tests without a database.

## 4.3 What must not be removed

- Explicit transactions for multi-row state changes.
- Scoped repositories and permission checks for organisation isolation.
- Typed inputs/outputs at the service boundary for operations that may later be called outside Symfony.
- Immutable published course versions and version-bound enrolments.
- Audit and outbox persistence, concurrency protection and idempotency.
- Shared services for transactions, clocks, UUIDs, mail, file storage and correlation IDs.
- Repository interfaces that are test seams or cross-module contracts.
- Correlation IDs, structured logs, health and readiness endpoints.

## 4.4 Corrections to the v1.0 document

The v1.0 docx is directionally correct but has these verified defects, all fixed in this document:

1. **DGLab LMS status is understated.** Progress persistence, application service and HTTP wiring exist at baseline; the README claim is stale (§3.2).
2. **DGLab Actions catalogue is overstated.** There are 9 workflows, not the 12 named in v1.0. There is no separate migration-runner, dependency-graph, formatting-audit or test-suite workflow. Migration-runner coverage is inside the CI/integration jobs.
3. **DGLab run count is understated.** 3,509 runs, not "2,500+".
4. **The "Admin module" does not exist.** `src/Administration` is empty; admin code is in Identity/Organisation (§4.1, §6.3).
5. **Audit/outbox atomicity is not a current invariant.** 12 handlers audit after the transaction commits, 10 audit with no explicit transaction, and only 8 audit inside a transaction. The migration must fix this, not merely preserve it (§7.4, Appendix E).
6. **Repository interfaces are test seams.** 16 of 17 have in-memory doubles. Deleting them would slow tests and weaken the future seam. Remove handler/command ceremony instead (§5.7, Appendix D).
7. **Mail side effects are unaddressed.** Registration sends verification mail after commit and before audit; reset mail has similar post-commit semantics. The migration needs an explicit post-commit side-effect policy (§7.6).
8. **The baseline is dirty.** Phase 0 must commit/stash the current admin-closure work and tag a clean baseline (§12).
9. **SStack is less mature than "successor" implies.** No host code, no merged framework code, only CORE-10 in open PR #3 with documented defects. It cannot be a dependency now (§3.4).
10. **The namespace decision is not settled.** SStack PR #1 and PR #3 disagree; the LMS must not import either.

---

# 5. Target architecture: pragmatic feature-grouped MVC

## 5.1 Principles

1. **One request path.** Controller → Service → Repository → DBAL, with Models transported between them.
2. **HTTP is an adapter.** Controllers parse requests, bind forms, call services, and select responses. They do not contain SQL, transactions or business policy.
3. **The Service is the use-case boundary.** It owns authority checks, transactions, workflow sequencing and audit/outbox coordination. It accepts plain PHP inputs and returns plain PHP results or documented exceptions.
4. **Persistence is explicit.** Repositories use DBAL and parameterised SQL, map rows to Models, and require organisation scope on tenant data.
5. **Models are records with useful local behaviour.** Do not rebuild a large DDD aggregate/value-object taxonomy during the temporary phase.
6. **Views are presentation only.** Twig receives explicit view data; it does not call services, repositories or the database.
7. **No new architecture framework.** No BaseController, BaseService, BaseRepository, service locator, custom command bus, generic CRUD engine or abstract repository framework.
8. **Keep the seam.** Services and Models remain free of Symfony HTTP, Twig, session and Controller imports.

## 5.2 Logical components and responsibilities

| Component | Owns | Must not do |
|---|---|---|
| Controller | Route, request parsing, form binding, authentication context hand-off, service invocation, response/redirect selection. | SQL, transaction orchestration, business policy duplication, cross-tenant selection. |
| View (Twig) | Layout, forms presentation, status messages, tables, accessible interactions. | Permission decisions, database calls, state transitions. |
| Model | Typed records and small local invariants. | HTTP request/response, session, SQL connections, service location, environment globals. |
| Service | Business operations, authority checks, transaction boundaries, workflow sequencing, audit/outbox coordination, result mapping. | Twig rendering, route generation, raw Request/Response, ad-hoc SQL. |
| Repository | DBAL SQL, persistence, loading, filtering, pagination, row-to-model mapping. | HTTP concerns, template rendering, permission policy decisions, business transaction ownership. |
| Form | Symfony form types and field-level validation. | Business rules that require database or cross-record checks. |
| Security | Current organisation context, permission checker, optional Symfony voters. | Data access, business workflows. |
| Support | Transactions, clock, identifiers, mail, storage, audit, outbox, correlation. | Become a second framework or service locator. |

## 5.3 Dependency direction

```
HTTP request
    |
    v
Controller --------------------------> View (Twig response)
    |                                    ^
    v                                    |
Service ---------------------------------+ (view data only)
    |
    +----------> Repository(s) ----------> DBAL / MySQL / MariaDB
    |
    +----------> Model (typed records)
    |
    +----------> Support (transaction, clock, ID, mail, storage, audit, outbox)

Future SStack host:
PSR-7 adapter ---> Service boundary ---> Repository / DBAL adapter
```

Rules:

- Controllers may depend on Services, Forms, Security and Symfony HTTP classes.
- Services may depend on Repositories, Models, Support and neutral inputs/outputs.
- Repositories may depend on DBAL and Models.
- Models must not import Symfony, Twig, DBAL or environment globals.
- Templates must not access services, repositories or database connections.
- Dependencies are one-way in normal application code.

## 5.4 Proposed source tree

```
src/
  Controller/
    Identity/          # login, logout, register, verify, request/reset password,
                       # account, change password, dashboard
    Organisation/
    Course/
    Learning/          # learner catalogue and course viewing
    Enrollment/
    Admin/             # platform admin controllers moved from Identity
    Shared/            # health, readiness

  Model/
    Identity/          # User, UserProfile, UserToken, UserStatus, TokenPurpose
    Organisation/      # Organisation, Membership, MembershipStatus, OrganisationStatus
    Course/            # Course, CourseVersion, CourseModule, Lesson, LessonContent,
                       # CourseCategory, CourseInstructor, course enums
    Enrollment/        # Enrollment, CourseCompletion, EnrollmentStatus
    Learning/          # LessonProgress, ModuleProgress, ProgressStatus
    Shared/            # typed IDs, email, clock/uuid interfaces, small value objects

  Service/
    Identity/          # AuthService, AccountService, UserTokenService
    Organisation/      # OrganisationService
    Course/            # CourseAuthoringService, CoursePublishingService,
                       # LearnerCourseCatalog
    Enrollment/        # EnrollmentService
    Learning/          # LearningService, LessonProgressRecorder
    Admin/             # AdminService (composes Identity/Organisation repositories)
    Shared/            # optional shared application services

  Repository/
    Identity/          # concrete DBAL repositories; interfaces only where retained
    Organisation/
    Course/
    Enrollment/
    Learning/

  Form/
    Identity/
    Organisation/
    Course/
    Admin/

  Security/
    CurrentOrganisation.php
    PermissionChecker.php
    Voter/              # only if Symfony voters remain useful

  Support/
    Database/           # DbalTransactionManager
    Clock/
    Identifier/
    Mail/
    Storage/
    Audit/
    Outbox/
    Correlation/

  Integration/
    SStack/             # empty until accepted SStack contracts exist

templates/
  base.html.twig
  identity/
  organisation/
  course/
  learning/
  enrollment/
  admin/
  shared/

migrations/             # unchanged, ordered history
tests/
  Unit/Model|Service|Support
  Integration/Repository
  Functional/Controller
  Security/TenantIsolation
  Architecture/
```

**Implementation status (2026-12-18):**

- **Phase 2:** `src/Support/{Audit,Clock,Correlation,Database,Identifier,Mail,Outbox,Storage}` is implemented. `Shared` retains the exception hierarchy, `Result`/`Error` types, the security marker interface, messenger prototypes and health/problem presentation until their slices move.
- **Phase 3A:** Identity and Organisation models/enums/value objects/exceptions live in `src/Model/{Identity,Organisation}`, shared IDs in `src/Model/Shared/ValueObject`, and their repository interfaces + DBAL implementations in `src/Repository/{Identity,Organisation}`.
- **Phase 3B1:** Identity is on the MVC path: `AuthService`, `AccountService`, `AdminService` and `UserTokenService` live in `src/Service/Identity`; auth/account/admin controllers live in `src/Controller/{Identity,Admin}`; the Identity handler layer is deleted.
- **Phase 3B2:** `OrganisationService` and organisation contracts/adapters live in `src/Service/Organisation`; `OrganisationController` lives in `src/Controller/Organisation`; the organisation handler layer is deleted.
- **Phase 4A:** Course entities/enums/value objects/exceptions live in `src/Model/Course`; Course repository interfaces + DBAL implementations live in `src/Repository/Course`.
- **Phase 4B1:** `CourseAuthoringService` and `CoursePublishingService` are the controller boundary; `CourseController` lives in `src/Controller/Course` and `LearnerCourseController` in `src/Controller/Learning`.
- **Phase 4B2:** The 17 Course handlers are inlined and deleted. `CoursePublishingService::publish()` locks the latest course version inside the transaction before validation; version immutability and service tests cover the workflow. `CourseCategoryRepositoryInterface` is retained because categories are specified and schema-backed.
- **Phase 5A:** Enrollment and Learning models/enums/value objects/exceptions live in `src/Model/{Enrollment,Learning}`; their repository interfaces + DBAL implementations live in `src/Repository/{Enrollment,Learning}`.
- **Phase 5B:** The six Enrollment handlers are folded into `EnrollmentService` and `LearningService`; `EnrollmentController` lives in `src/Controller/Enrollment`; `LessonProgressRecorder` and `LearnerCourseCatalog` live in `src/Service`. Enrollment handler/controller trees are deleted.
- **Phase 5C:** HTTP-level foreign-learner read/mutation denial and a second-connection stale lesson-progress conflict test extend the enrollment/learning concurrency and isolation coverage.
- **Phase 6:** `AdminService` lives in `src/Service/Admin`; `StatusChangeResult` in `src/Model/Identity/Enum`; `PermissionChecker` in `src/Security`; `PasswordPolicy` in `src/Service/Identity`. Admin tests use service terminology, with functional session revocation, no-op audit and last-administrator concurrency coverage.
- **Phase 7:** Templates are grouped by journey (`identity/account`, `identity/registration`, `identity/security`, `learning`); `HealthController` lives in `src/Controller/Shared`; `RouteParityTest` executes the 49-route baseline; the old Shared presentation controller path is removed.
- **Phase 8:** The remaining module `Application`/`Infrastructure`/`Presentation` and `Shared` trees are removed.
- **Complete domain-derived cleanup:** `DomainException`/`DomainUserAwareInterface` are renamed to `ModelException`/`SecurityUserAwareInterface`, unused `Result`/`Error` wrappers are deleted, stale DDD guards are removed, and duplicate contracts are canonicalised to one definition per capability. Rich models, typed commands/queries and retained contracts remain the temporary MVC/SStack seam by design. Service inputs/contracts/policies/adapters live under `src/Service/<Feature>`, technical support (including exceptions, results, HTTP problems and messenger prototypes) lives under `src/Support`, authentication infrastructure lives under `src/Security/Identity`, and the bootstrap console command lives under `src/Command/Identity`. See `meta/docs/SSTACK-MVC-SERVICE-MANIFEST.md` for the service inventory, ownership and SStack boundary.
- **Post-Phase-8 updates:** config cutover merged (PR #35; native PHP config + `config/app.toml`, no config YAML) and the approved Material Design UI programme fused into production readiness (PR #37; implementation pending as UI0–UI4).

- **Root layout (2026-12-25):** application code moved from `src/` to the project root and `src/` removed (PR #43); documentation and scripts moved to `meta/`.

**Naming decision:** keep `Identity` as the feature name for models, services and repositories (matching the existing entity vocabulary and tests). Use `Controller/Identity` for auth and account screens and `Controller/Admin` only for platform-admin screens. This avoids the v1.0 inconsistency of `Controller/Auth` vs `Model/Identity` while still separating the admin journey. If a later team prefers `Auth`, it is a folder rename, not an architecture change.

## 5.5 Naming conventions

| Artifact | Rule | Example |
|---|---|---|
| Controller | Resource/action + `Controller`; one primary operation per action. | `CourseController`, `CoursePublishingController` |
| Service | Capability + `Service`; one service per coherent workflow group. | `CourseAuthoringService`, `CoursePublishingService` |
| Repository | Concrete class if no seam; else `ModelRepository` interface + `DBALModelRepository`. | `DBALCourseRepository`, `CourseRepositoryInterface` |
| Model | Business noun; typed properties; local behaviour only. | `Course`, `CourseVersion`, `Enrollment`, `LessonProgress` |
| Input | Verb + `Input`; plain PHP, no Symfony Request. | `RegisterUserInput`, `PublishCourseInput` |
| Output | Noun + `Summary`/`Result` when a stable typed return is valuable. | `CourseSummary`, `LearnerProgressSummary` |
| Form | Feature + `Type`. | `CourseDraftType`, `RegistrationType` |
| Exception | Documented application exception for expected failures. | `CourseNotPublishableException`, `ConflictException` |

## 5.6 Class granularity rule

Start with one Service per feature workflow, not one Service per database table and not one per route. Split only when a Service has multiple distinct reasons to change, grows too large to review, or has a distinct transaction/security boundary.

Example: `CourseService` may own draft creation, metadata edits and module/lesson ordering. `CoursePublishingService` is separate because publication has version immutability, validation, locking, audit and review-workflow implications.

## 5.7 Interface and adapter retention rule

An interface is retained when at least one of these is true:

1. A test double implements it (fast unit tests).
2. Another module consumes it across a module boundary.
3. The future SStack adapter will need to replace the implementation.
4. Multiple implementations exist (e.g. storage drivers).

Otherwise, use a concrete class first. Do not keep pass-through interfaces that exist only to forward arguments to one implementation.

**Verified consequence:** 16 of the 17 domain repository interfaces are retained because they have in-memory test doubles (the test seam is real). The 17th, `CourseCategoryRepositoryInterface`, has no current application caller and no test double; it is a candidate for deletion or consolidation into `CourseRepository` during the Course slice, after confirming no external consumer. Do not delete it in the skeleton PR. The complexity reduction comes from removing command/handler ceremony and consolidating the 49 `Application/Contract` files, not from deleting test seams.

The 14 `*Adapter` classes under `Application/Contract` should be reviewed per capability. Keep one contract interface per capability (`PermissionCheckerInterface`, `UserOrganisationsInterface`, `UserSearchInterface`, `CourseContentProviderInterface`, `LessonProgressRecorderInterface`, `LearningProgressInterface`, `MembershipCheckerInterface`, `RequiredModulesProviderInterface`, etc.) and delete adapters that only rename or forward to an identical contract in another module. Do this module by module, not in one sweep.

## 5.8 No new architecture framework

Do not introduce:

- a bespoke `BaseController`, `BaseService`, `BaseRepository`;
- a service locator or container passed into services;
- a custom command bus or domain event bus;
- a generic CRUD engine;
- an abstract repository framework;
- a second object-mapping layer over DBAL.

Use Symfony conventions, constructor injection and explicit code.

---

# 6. Feature-by-feature migration map

## 6.1 Module mapping

| Current location/concept | Target placement | Treatment |
|---|---|---|
| `Identity/Domain/Entity`, `ValueObject`, `Enum` | `Model/Identity` | Move user/profile/token records and enums. Keep password/token invariants. Do not rewrite into anemic arrays. |
| `Identity/Application/Handler` | `Service/Identity` | Fold workflows into `AuthService`, `AccountService`, `UserTokenService`. Keep typed inputs only where the method is a stable boundary. |
| `Identity/Domain/Repository` + `Infrastructure/Persistence` | `Repository/Identity` | Keep interfaces as test seams; keep DBAL SQL; move implementations under the concrete repository area. |
| `Identity/Application/Contract`, `Policy`, `Security` | `Service/Identity`, `Security/` | Consolidate cross-module contracts; keep password/token policies; keep Symfony Security wiring. |
| `Identity/Presentation/Controller` | `Controller/Identity` + `Controller/Admin` | Auth/account screens under Identity; admin screens under Admin. Preserve route names/paths. |
| `Organisation/Domain` | `Model/Organisation` | Move organisation/membership records and enums. |
| `Organisation/Application/Handler` | `Service/Organisation` | `OrganisationService` owns create/add/end/list membership and scoped policy. |
| `Organisation/Domain/Repository` + `Infrastructure` | `Repository/Organisation` | Keep DBAL SQL and scoping. |
| `Course/Domain` | `Model/Course` | Move course/version/module/lesson/content/category/instructor records and enums. |
| `Course/Application/Handler` | `Service/Course` | Split authoring/query workflows from publishing/review workflows. |
| `Course/Domain/Repository` + `Infrastructure` | `Repository/Course` | Keep version retrieval, ordering and module/lesson persistence; explicit organisation scope. |
| `Enrollment/Domain` | `Model/Enrollment` | Move enrolment/completion records and enums. |
| `Enrollment/Application/Handler` | `Service/Enrollment` + `Service/Learning` | Enrolment lifecycle in EnrollmentService; progress/completion in LearningService. |
| `Enrollment/Domain/Repository` + `Infrastructure` | `Repository/Enrollment` | Preserve version binding, active-enrolment uniqueness, completion idempotency. |
| `Learning/Domain` | `Model/Learning` | Move lesson/module progress records and status enum. |
| `Learning/Domain/Repository` + `Infrastructure` | `Repository/Learning` | Preserve optimistic locking and compare-and-set semantics. |
| `Shared/Domain` | `Model/Shared` + `Support` | Keep UUID/clock/security interfaces; keep small value objects; delete unused wrappers. |
| `Shared/Application` + `Infrastructure` | `Support` | Keep concrete transaction, audit, outbox, mail, storage and correlation services. |
| `Shared/Presentation` | `Controller/Shared` | Health/readiness. |
| `Presentation` Twig/templates | `templates/` | Reorganise by journey; do not redesign styling in migration PRs. |
| `src/Administration` (empty) | `Controller/Admin`, `Service/Admin` | There is no admin domain module today. Admin code is extracted from Identity/Organisation. |

## 6.2 Handler-to-service examples

| Existing use case | Target service method | Critical invariant |
|---|---|---|
| Register user | `AuthService::register(RegisterUserInput)` | Normalised unique identity; hashed password; no account-existence leak; verification token single-use and expiring. |
| Verify email / reset password | `AuthService::verifyEmail(...)`, `AuthService::resetPassword(...)` | Hashed single-use token; expiry; session revocation as required; generic responses. |
| Change password | `AccountService::changePassword(...)` | Current-password check; hashing; audit. |
| Create/manage organisation membership | `OrganisationService::create(...)`, `addMember(...)`, `endMembership(...)` | Actor has organisation-scoped authority; no cross-tenant membership change. |
| Create/update course draft | `CourseAuthoringService::createDraft(...)`, `updateDraft(...)`, `addModule(...)`, `addLesson(...)` | Only editable draft mutable; positions unique and ordered; visibility rules. |
| Submit/reject review | `CoursePublishingService::submitForReview(...)`, `rejectReview(...)` | Valid state transitions only; reviewer authority. |
| Publish course | `CoursePublishingService::publish(PublishCourseInput)` | Lock/reload draft; validate inside transaction; create immutable version; atomically set current published version; audit/outbox atomic. |
| Archive course | `CoursePublishingService::archive(...)` | Published version remains immutable; existing enrolments unaffected. |
| Assign instructor | `CourseAuthoringService::assignInstructor(...)` | Organisation-scoped instructor assignment; explicit authority. |
| Enrol learner | `EnrollmentService::enrol(EnrolLearnerInput)` | One active enrolment per learner/course; bind to published version; organisation scope. |
| Record progress / complete | `LearningService::recordLessonProgress(...)`, `completeEnrollment(...)` | Optimistic-lock conflict handling; completion idempotency; completion row tied to enrolment/version. |
| Admin operations | `AdminService::suspendUser(...)`, `assignRole(...)`, `deactivateUser(...)`, `reactivateUser(...)` | Serialise concurrent admin changes; preserve last-active-admin rule; session revocation. |

The full 38-handler mapping is in Appendix C.

## 6.3 Admin source correction

`src/Administration` contains zero PHP files. The current admin implementation is in:

- `src/Identity/Presentation/Controller/AdminUserController.php`
- `src/Identity/Presentation/Controller/SuspendUserController.php`
- `src/Identity/Application/Handler/AssignRoleHandler.php`
- `src/Identity/Application/Handler/RevokeRoleHandler.php`
- `src/Identity/Application/Handler/SuspendUserHandler.php`
- `src/Identity/Application/Handler/DeactivateUserHandler.php`
- `src/Identity/Application/Handler/ReactivateUserHandler.php`
- Identity role/user repositories and `PermissionChecker`/policy code.

The target is:

- `Controller/Admin/AdminUserController`, `SuspendUserController` (or a single `AdminUserController` with actions).
- `Service/Admin/AdminService` composing Identity and Organisation repositories.
- Reuse `Model/Identity` and `Model/Organisation`; create admin-specific view models only if needed.
- No new admin database tables and no new admin domain model layer.

## 6.4 Route preservation

All 49 named routes and their paths/methods must remain stable. Route names are the contract used by templates, redirects and functional tests. If a route must change (it should not), add a temporary redirect and a functional test.

The route inventory is in Appendix B. The migration moves controllers; Symfony route attributes move with them. No route path or name change is part of this refactor.

---

# 7. Data, transactions and invariants

## 7.1 Hard rule: no data migration

**Do not rename tables, regenerate IDs, merge identity stores, rewrite password hashes, flatten course versions, or re-key enrolments.**

- Keep the existing five migrations in order.
- Do not add a migration for the MVC move.
- If an additive schema change becomes unavoidable, isolate it in a separate reviewed migration with forward and rollback/data-reconciliation plans.
- Do not adopt Doctrine ORM.

## 7.2 Tables and ownership

The 26 tables in the current schema:

- Identity: `users`, `user_profiles`, `user_tokens`, `roles`, `permissions`, `role_permissions`, `user_roles`
- Organisation: `organisations`, `organisation_memberships`
- Course: `courses`, `course_versions`, `course_modules`, `lessons`, `lesson_contents`, `course_categories`, `course_category_assignments`, `course_instructors`
- Enrollment/Learning: `enrollments`, `lesson_progress`, `module_progress`, `course_completions`
- Shared: `audit_events`, `outbox_messages`, `messenger_messages`, `messenger_prototype_events`, `messenger_prototype_failures`

The tables stay where they are. The code that maps them moves.

## 7.3 Required invariants

| Area | Invariant | Enforcement in MVC |
|---|---|---|
| Identity | Passwords hashed; verification/reset tokens stored as hashes, single-use and expiring; generic responses prevent enumeration. | `AuthService` + user/token repositories + security tests. |
| Organisation | Every tenant resource access is scoped to organisation membership; role/permission checks are organisation-aware. | `OrganisationService`, `PermissionChecker`, scoped repository methods. |
| Course lifecycle | Draft editable; published/archived versions immutable; publish creates a stable version snapshot. | `CoursePublishingService` transaction + repository locking. |
| Course content | Module/lesson positions unique and ordered; rich text sanitised server-side; file types/sizes allowlisted. | `CourseAuthoringService` + `HtmlSanitizerInterface` + `FileStorage`. |
| Enrolment | One active enrolment per learner/course; bound to one published version; re-enrolment creates a new record. | `EnrollmentService` + DB unique constraint/index. |
| Learning progress | Writes use optimistic version checking; stale updates are conflicts, not silent overwrites. | `LearningService` + repository conditional update. |
| Completion | Required modules/lessons meet completion rules; completion row written once and tied to enrolment/version. | `LearningService` transaction + unique constraints/idempotency. |
| Administration | Concurrent suspension/deactivation/role updates cannot remove the last active platform administrator. | `AdminService` serialisation/locking + integration tests. |
| Audit/outbox | Business change and audit/outbox record are atomic when stored in the same database; event delivery is idempotent. | Service transaction + `AuditWriter`/`OutboxWriter` inside the transaction. |
| File content | Opaque keys, allowlisted types, size/MIME validation and safe storage paths. | `Support/Storage` + controller upload validation. |

## 7.4 Transaction pattern

The final code should use the existing `DbalTransactionManager` unless a simpler service-level helper is demonstrably better. The requirement is atomicity, not a new abstraction.

```php
// Illustrative shape; use the project's actual classes.
$transactions->transactional(function () use ($courseId, $organisationId, $actor): PublishedCourseSummary {
    $course = $courses->lockDraftForOrganisation($courseId, $organisationId);
    $permissions->assertCanPublish($actor, $organisationId, $course);
    $courseValidator->assertPublishable($course);

    $version = $courses->insertPublishedVersion($course);
    $courses->setCurrentPublishedVersion($courseId, $version->id());

    $audit->record('course.published', $actor->id(), $organisationId, 'course', $courseId, [...]);
    $outbox->write('CoursePublished', 'course', $courseId, $organisationId, [...]);

    return new PublishedCourseSummary(...);
});
```

Rules:

- Validate the draft **after** acquiring the lock to avoid a validate-then-publish race.
- Use row-level locking or optimistic version checks consistently between edit and publish.
- Services own transaction start/commit/rollback; repositories do not start business transactions.
- Audit and outbox writes happen **inside** the same transaction.

## 7.5 Audit atomicity remediation (required)

A local audit of the 30 state-changing handlers that record audit shows three inconsistent patterns:

- **12 handlers write audit after an explicit transaction commits.** This can leave a committed business change without an audit row if the audit insert fails, or report failure after success. They are:
  `ArchiveCourseHandler`, `CreateCourseHandler`, `PublishCourseHandler`, `RemoveLessonHandler`, `RemoveModuleHandler`, `ReorderLessonsHandler`, `ReorderModulesHandler`, `UpdateCourseHandler`, `RegisterUserHandler`, `ResetPasswordHandler`, `VerifyEmailHandler`, `CreateOrganisationHandler`.
- **10 handlers write business state and audit with no explicit transaction.** They are currently single-row writes, but the write+audit pair is not atomic:
  `AddLessonHandler`, `AddModuleHandler`, `AssignInstructorHandler`, `CreateDraftVersionHandler`, `RejectReviewHandler`, `SaveLessonContentHandler`, `SubmitForReviewHandler`, `ChangePasswordHandler`, `AddMembershipHandler`, `EndMembershipHandler`.
- **8 handlers already write audit inside the transaction:**
  `CancelEnrollmentHandler`, `CompleteEnrollmentHandler`, `EnrollHandler`, `AssignRoleHandler`, `DeactivateUserHandler`, `ReactivateUserHandler`, `RevokeRoleHandler`, `SuspendUserHandler`.

**Required fix in MVC-02:** move all business writes and their audit records into one service transaction. This is a correctness improvement, not a behaviour change in the happy path. It changes failure semantics: if audit persistence fails, the business change rolls back. That is the intended auditability guarantee.

The full inventory is in Appendix E.

**Implementation status (2026-12-14):** Phase 2A moved all 30 handler audit writes inside a service transaction. `tests/Architecture/AuditTransactionRulesTest.php` now enforces the pattern, and the full unit/integration/functional suites pass. See `meta/docs/MVC-MIGRATION-TODO.md` for current status.



## 7.6 Outbox and external side effects

- **Outbox:** the existing `outbox_messages` table supports arbitrary `event_type`, aggregate, organisation and JSON payload. Enrollment already writes `EnrollmentCreated` inside its transaction. Preserve this. The outbox relay/worker is a separately tracked capability; do not block the MVC migration on it.
- **Mail is an external side effect and cannot be atomic with the database.** Current behaviour:
  - `RegisterUserHandler` commits the user/profile/role/token transaction, then sends the verification mail, then audits.
  - `RequestPasswordResetHandler` issues/replaces the reset token, then sends the reset mail.
- **Required policy for the migration:**
  1. Send mail **after** the business transaction commits. Never inside the DB transaction.
  2. Record audit inside the transaction so the business action is always auditable even if the mail transport fails.
  3. Catch and log mail transport failures with the correlation ID. Do not roll back the account or token.
  4. Return a result that distinguishes "account created, mail sent" from "account created, mail delivery failed" where the controller can present a safe message (no account enumeration).
  5. If guaranteed delivery is required, add a `identity.verification_email_requested` / `identity.password_reset_requested` outbox event and an idempotent mail worker in a separate slice. Reuse the existing outbox table; no schema change is required.
  6. Add Mailpit-based integration coverage for the local dev flow and a fake-mailer test for transport failure. **Status (2026-12-14):** fake-mailer failure tests added; Mailpit remains a manual local smoke check.

## 7.7 Concurrency and locking

- **Publish/edit race:** lock or version-check the draft before validation and snapshot insertion.
- **Enrolment:** rely on the unique active-enrolment constraint; translate a duplicate-key violation into the documented application conflict.
- **Progress:** compare-and-set on the progress version; stale writes raise a conflict and are not silently applied.
- **Completion:** write once per enrolment/version; repeated completion requests return the same result.
- **Admin:** serialise last-active-admin changes with row locking and test with concurrent transactions.

## 7.8 File and rich-text content

Preserve the current storage and sanitisation policy. No path, MIME or size rules change during the refactor. File storage remains a support service with opaque keys. Rich text is sanitised server-side and rendered as sanitised HTML, not as arbitrary Twig content.

---

# 8. Authentication, authorisation and tenant isolation

## 8.1 Authentication stays Symfony-backed

Keep Symfony Security for password hashing, sessions, login throttling, CSRF, verification and reset flows. Keep the current user/session model and invalidation behaviour. Do not create a second authentication subsystem or premature SStack identity integration.

## 8.2 Tenant scope is a data-access invariant

Resolve the active organisation from a trusted route/session/membership source into a small `CurrentOrganisation` context. Pass it explicitly to Services and Repositories.

```php
// Preferred
$course = $courses->findForOrganisation($courseId, $currentOrganisation->id());

// Avoid in tenant-facing operations
$course = $courses->find($courseId);
```

Do not infer `organisation_id` from a form field, JSON body or hidden input. Background jobs must carry `organisation_id` explicitly and restore the same context at execution time.

## 8.3 Permission enforcement

- Keep the existing permission catalogue and role-to-permission mapping.
- Check the permission that matches the operation (`course.publish`, not a broader unrelated permission).
- Controllers may perform early Symfony access checks for UX, but Services must enforce authority for non-HTTP callers.
- Reconcile known permission-name/policy inconsistencies in the slice that touches them; do not copy them into new controllers.

## 8.4 Required negative tests

- Tenant A cannot list, read, update, publish, enrol in or inspect progress for Tenant B resources.
- An instructor cannot edit or publish a course unless assigned or authorised by policy.
- A learner cannot retrieve another learner's enrolment/progress by changing an identifier.
- Suspended/deactivated users cannot continue using an authenticated session after revocation takes effect.
- A tenant admin cannot perform platform-wide role or account operations.
- Concurrent admin changes preserve at least one active platform administrator.

---

# 9. Views, forms, validation and HTTP behaviour

## 9.1 Views

- Retain Twig and Bootstrap. Reorganise templates by journey, but do not redesign the UI in architecture PRs.
- Templates receive explicit view data. They do not call services, repositories or the database.
- Escape output by default. Keep sanitised rich text separate from ordinary Twig output.
- Preserve status messages, CSRF fields, pagination and accessibility behaviour.

## 9.2 Forms and validation

- Use Symfony Form Types for HTML form flows where they already fit.
- Use small plain-PHP input classes for service calls.
- Validate input shape in forms/validators; validate business rules in Services/Models.
- A valid form does not imply a course is publishable, a user belongs to an organisation, or an actor has permission.

## 9.3 Error mapping

| Failure type | Service representation | HTTP/UI mapping |
|---|---|---|
| Invalid user input | `ValidationException` / field errors | 422/400 for API; re-render form with field errors. |
| Not found / wrong tenant | Not-found result without leaking cross-tenant existence | 404. |
| Unauthorised | Forbidden/access-denied failure | 403 or login redirect as appropriate. |
| Conflict / stale version | Conflict exception with safe context | 409 or "refresh and retry" message. |
| Unexpected failure | Logged with correlation ID | Generic 500/problem response; no SQL/secrets. |

Keep correlation IDs and RFC 7807 problem responses where already used. The Service layer must not depend on an HTTP-specific problem-response factory.

---

# 10. SStack reintegration boundary

## 10.1 What SStack has today

- One `main` commit with `README-init.md`.
- No framework code merged.
- Seven PRs; only PR #3 (CORE-10 config) is an implementation candidate, and it has documented defects and is unmerged.
- No Application Host, Kernel, Container, Router, CLI, Hub or runtime on `main`.
- A proposed host model in PR #6/#7 and an approved-but-unrecorded OD-021.
- A binding reconstruction order: Core → CLI → independent tiers → Loom → integration.

**Conclusion:** SStack cannot host the LMS now. The MVC migration must not import SStack types, must not target SStack config, and must not block on SStack.

## 10.2 Proposed SStack host model (evidence, not dependency)

PR #6/#7 propose:

- An **Application Host** at the installation composition boundary, above Core and below applications.
- An application manifest `apps/<id>/app.toml` declaring id, version, composition root, provided/required contracts, route mounts, CLI namespace, queue consumers and providers.
- One **Kernel instance per application**, untouched CORE-18 contract.
- Per-app container scope, router, middleware and providers.
- Boot order by `requires` graph; per-app failure isolation; route/mount/queue-prefix conflicts are boot failures.
- Inter-app integration through versioned contracts resolved by the Bridge pattern, not direct imports.
- Isolation models: A (shared process; no memory/security isolation), B (separate worker pools), C (separate deployments). The host makes no false security claims about namespaces or container scopes.

This model is **proposed**, not accepted or implemented. The LMS must be shaped so it can adopt it later without rewrites.

## 10.3 What the LMS must do now

1. Keep Services free of Symfony HTTP, Twig, session and Controller imports.
2. Accept and return plain PHP inputs/outputs or documented exceptions.
3. Keep Models framework-free.
4. Keep repositories behind interfaces where tests or cross-module use require them, but do not expose DBAL types to Services.
5. Keep configuration behind Symfony's config boundary; do not adopt SStack TOML.
6. Keep transactional outbox semantics; do not adopt an SStack event contract.
7. Document the service API inventory (class, method, input, output, exceptions) as the future adapter contract.
8. Keep the standalone Symfony app deployable and tested.

## 10.4 Service contract example

```php
final class CoursePublishingService
{
    public function publish(PublishCourseInput $input): PublishedCourseSummary;
}

final class EnrollmentService
{
    public function enrol(EnrolLearnerInput $input): EnrollmentSummary;
}

final class LearningService
{
    public function recordLessonProgress(RecordLessonProgressInput $input): ProgressSummary;
}

final class OrganisationService
{
    public function addMember(AddOrganisationMemberInput $input): MembershipSummary;
}

final class AdminService
{
    public function suspendUser(SuspendUserInput $input): AdminActionSummary;
}
```

Input records include the actor identifier and organisation identifier where tenant-scoped. Services do not infer actor/tenant from a global session; the Symfony controller populates them from the authenticated context, and a future SStack adapter populates them from its host context.

## 10.5 Future adapter design

Create `src/Integration/SStack/` only when accepted SStack contracts exist. It may contain:

- PSR-7 request/context adapter → LMS service inputs.
- PSR-7 controller/application adapter → LMS service outputs.
- Host/application provider and manifest.
- Database adapter or a compatible DBAL adapter.
- View adapter.
- Event publisher/outbox relay integration.

Do not create placeholder interfaces that duplicate SStack work-in-progress types. Do not add SStack namespaces to `composer.json`.

## 10.6 Database compatibility gate

- LMS: MySQL 8.4 and MariaDB 12.3, DBAL-only.
- DGLab: MySQL + SQLite; no MariaDB guarantee.
- SStack: CORE-19 native database layer deferred; Doctrine is a forbidden dependency.

**Gate:** the LMS remains dual-engine tested until an implemented SStack database adapter proves equivalent migrations, transaction semantics, generated columns, unique indexes and locking on MySQL 8.4 and MariaDB 12.3. A green SStack workflow alone is not evidence.

## 10.7 Identity and tenancy ownership

The LMS currently owns users, profiles, tokens, roles, permissions, organisations and memberships. SStack Hub Identity is not reconstructed. The future integration must decide:

- whether SStack owns identity and the LMS maps its users to SStack identities;
- how organisation ownership and tenancy context cross the boundary;
- how sessions and logout propagate;
- how audit actor IDs map.

Until those decisions are accepted, the LMS keeps its own identity and organisation model. Do not integrate SStack identity prematurely.

## 10.8 ESPOKE vs ISPOKE

DGLab classifies its LMS spoke as an ISPOKE. The standalone LMS has a public identity, public routes, users and lifecycle, so it may behave more like an ESPOKE. This is a product/architecture decision for the SStack owner, not something to infer from a folder name. Record an ADR after the SStack host and target deployment model are explicit.

## 10.9 Reintegration sequence

1. Freeze the MVC standalone contract and data invariants; tag the final Symfony release; export a schema/migration manifest and service API inventory.
2. Wait for SStack host, Core database and view contracts to be accepted, versioned and implemented.
3. Decide ESPOKE/ISPOKE, identity ownership, organisation ownership, routing and tenancy context.
4. Implement the SStack adapter as a separate package/PR without rewriting LMS Services.
5. Run contract tests for service methods, tenant scope, transactions, auth mapping, event delivery and data compatibility.
6. Migrate one vertical slice at a time; keep standalone Symfony as the rollback path until hosted journeys reach parity.
7. Retire the Symfony runtime only after production cutover, data ownership and operational responsibility are accepted.

---

# 11. GitHub Actions and quality gates

## 11.1 What the LMS CI currently proves

The LMS CI is a good foundation and should be preserved:

- PHP 8.4 setup with required extensions.
- Strict Composer validation and install.
- Composer audit.
- Explicit Doctrine ORM absence (DBAL-only guard).
- PHP-CS-Fixer dry run.
- PHPStan at level max.
- Unit and architecture suites.
- YAML and container lint.
- Integration and functional suites on MySQL 8.4 and MariaDB 12.3, after running migrations on each engine.

Verified run history: 79 runs; run #79 succeeded on 21 November 2026.

## 11.2 What changes

| Check | Change | Pass condition |
|---|---|---|
| Composer validate/install | No change. | Strict validation and clean install. |
| Composer audit | Keep. | No unresolved high-risk advisory without documented exception. |
| DBAL-only guard | Keep. | `doctrine/orm` remains absent. |
| CS Fixer / PHPStan max | Keep. | Zero style failures and zero static-analysis errors. |
| Unit tests | Reorganise into `Unit/Service`, `Unit/Model`, `Unit/Support` as files move. | All behavioural tests pass. |
| Architecture tests | Replace DDD namespace rules with MVC dependency rules (below). | Controllers do not query DBAL; Services/Models do not depend on HTTP/View; repositories are tenant-scoped; no old layer tree. |
| Config/container lint | Keep. | Container compiles in test/prod-like configuration. |
| MySQL + MariaDB matrix | Keep exactly; migrations run on both. | All integration and functional suites pass on both engines. |
| Security/tenant suite | Expand. | Cross-tenant read/write and privilege-escalation tests fail closed. |
| Mail failure coverage | Add. | Verification/reset flow leaves an auditable account/token and logs a failed transport, without rolling back the committed business change. |
| SStack contract suite | Add only when an adapter exists. | Hosted adapter satisfies the service contract and DB capability matrix. |

## 11.3 Proposed MVC architecture fitness rules

Add executable tests (`tests/Architecture/MvcDependencyRulesTest.php`) that enforce:

1. `src/Controller/` may depend on `Service/`, `Form/`, `Security/` and Symfony HTTP classes; it must not import `Doctrine\DBAL\Connection` or concrete repositories.
2. `src/Service/` may depend on `Repository/`, `Model/`, `Support/` and neutral records; it must not import `Request`, `Response`, `Session`, `Twig\Environment` or `Controller`.
3. `src/Repository/` may depend on DBAL and `Model/`; it must not import Controller, Twig or Symfony HTTP classes.
4. `src/Model/` must not import Symfony, Twig, DBAL or environment globals.
5. `templates/` must not access services, repositories or DB connections.
6. Tenant-aware repository methods require organisation scope in their signature or a documented platform-global exception.
7. No new `Domain/`, `Application/`, `Infrastructure/` or `Presentation/` subtree is introduced during the temporary phase.
8. No `use SovereignStack\SStack\...` or SStack Core imports.
9. No `doctrine/orm`.
10. `src/Controller/` files do not contain SQL keywords or DBAL calls (best-effort static scan; code review backs it up).
11. Mail sending is confined to `Support/Mail` and Services after the transaction boundary (reviewed; a static rule can flag `MailerInterface` in Controllers/Repositories).

## 11.4 Workflow governance

Keep CI on `main` and feature branches; ensure `pull_request` targets `main`. Use concurrency cancellation, read-only default permissions, bounded job timeouts and pinned third-party actions. Do not multiply workflows to mirror DGLab's monorepo. Add a separate secret-scan workflow only if the team wants DGLab-style gitleaks coverage; the LMS CI should not become a 9-workflow matrix.

DGLab has useful controls worth borrowing selectively:

- **Executable boundary lint with a scan-coverage invariant.** DGLab fails the job when the scanner inspects zero files, preventing a false green. The LMS MVC rules should adopt the same principle.
- **Secret scan with a canary self-test.** DGLab verifies gitleaks can detect a synthetic key before scanning the tree. This is a stronger control than a plain scanner run.
- **Release validation workflow.** The LMS can adopt a release check later if it starts publishing artifacts.
- **DGLab's integration job is MySQL-only.** It runs PHPUnit against a MySQL 8.4 service. The LMS's MySQL + MariaDB matrix is stronger and must be kept.
- **Architecture fitness scripts are DGLab-specific.** Pulse consistency, naming drift and blueprint fidelity checks are tied to DGLab's runtime and blueprints; do not port them as-is.

SStack's current CI (PR #1/#3) is a single quality job with PHPStan level 8 and tests, no DB matrix and no architecture gates. Do not copy it as the LMS gate; the LMS CI is already stronger.

---

# 12. Incremental execution plan

Use feature-slice PRs. Do not open one branch that changes every module, route, service name, view and test.

| Phase | Work | Deliverable | Exit condition | Indicative effort |
|---|---|---|---|---|
| 0. Baseline and freeze | Commit/stash current admin-closure work; create a migration branch from a clean `main`; tag baseline; capture route list, migration list, schema dump, test counts, CI status; update stale README status; confirm PR #1 disposition. | Baseline tag, route parity matrix, metrics snapshot, clean tree. | Reproducible baseline; tests pass on both engines; no uncommitted work. | 1–2 days |
| 1. MVC skeleton | Create target folders and namespace mapping; Symfony autowiring; architecture test skeleton; a smoke controller; no behaviour change. | Skeleton PR; executable MVC rules; route smoke test. | Container compiles; health/login smoke route passes; no migration. | 2–3 days |
| 2. Shared support | Consolidate transaction, clock, UUID, audit, outbox, mail, storage and correlation; fix audit placement; define mail side-effect policy. | `Support/` area; audit/mail remediation; failure tests. | Support tests pass; audit/outbox atomicity tests pass; mail-failure test passes. | 3–5 days |
| 3. Identity + Organisation | Move user/token/profile/role/membership models, repositories, services and controllers; keep auth/session behaviour stable; move admin controllers to `Controller/Admin` where they belong. | Identity/Organisation slice. | Registration, verification, login, reset, password change, organisation/membership and tenant negative tests pass. | 6–9 days |
| 4. Course + Content | Move category, course, version, module, lesson and content code; split authoring and publishing services; preserve version snapshots and sanitisation. | Course slice. | Authoring/publishing tests, concurrent edit/publish, version immutability and sanitisation tests pass. | 8–12 days |
| 5. Enrollment + Learning | Move enrolment, progress, completion and learner catalogue; preserve unique active enrolment, version binding, optimistic lock and completion idempotency. | Enrollment/Learning slice. | All enrollment/progress/completion tests pass on both DB engines. | 5–7 days |
| 6. Admin | Move provisioning, role operations, suspension/deactivation/reactivation and last-admin protection into Admin service/controllers. | Admin slice. | Admin workflows and concurrency regression tests pass. | 3–4 days |
| 7. Views and route cutover | Repoint templates, routes and controllers; remove compatibility wrappers and old layer tree only after all callers migrate. | Cutover PR. | All route/functional tests pass; old path references are gone. | 2–4 days |
| 8. Cleanup and SStack seam | Delete unused abstractions; update docs/README; produce service/API manifest and future adapter design note. | Cleanup + docs PR. | Final MVC architecture tests pass; no schema churn; adapter seam documented. | 2–3 days |

**Indicative total:** 32–49 developer-days for one experienced developer, excluding review latency and CI reruns. With parallel review and a stable product, expect roughly 7–10 elapsed weeks. Estimates are planning aids, not commitments.

## 12.1 Migration mechanics

- Move files in small batches; preserve git history with `git mv` where practical.
- Keep route names and paths stable. If a route must change, add a redirect and a functional test.
- Use one compatibility wrapper only when it enables incremental migration; remove it before completion.
- Do not run old and new service implementations in dual-write mode. One authoritative write path per request.
- Do not combine framework upgrades, driver changes, UI redesign or new product features with the MVC move.
- Do not add a schema migration for the structure move.

---

# 13. Pull-request sequencing and review gates

| PR | Suggested title | Focus | Reviewer gate |
|---|---|---|---|
| MVC-00 | `docs: approve temporary MVC migration baseline` | This document, decision record, inventory, route parity checklist. | Owner approves scope and SStack constraints. |
| MVC-01 | `refactor: add pragmatic MVC skeleton` | Namespaces, folders, wiring, architecture tests, smoke tests. | No business behaviour or schema change; container compiles. |
| MVC-02 | `refactor: consolidate shared support and fix audit/mail side effects` | Transaction, audit, outbox, clock, identifiers, storage, mail. | Atomicity/failure-path tests; mail-failure policy. |
| MVC-03 | `refactor: migrate identity and organisation to MVC` | Models, services, repositories, controllers, forms, admin controller split. | Auth, tenant and security regression suites. |
| MVC-04 | `refactor: migrate course authoring and publishing to MVC` | Course/version/module/lesson/content models, services, SQL, forms. | Version immutability, concurrent publish/edit, sanitisation. |
| MVC-05 | `refactor: migrate enrollment and learning to MVC` | Enrolment/progress/completion + learner journey. | Version binding, optimistic locking, idempotency, DB matrix. |
| MVC-06 | `refactor: migrate platform administration to MVC` | Admin service/controllers/forms. | Last-admin and concurrent role/suspension tests. |
| MVC-07 | `refactor: cut over views and remove the old layer tree` | Template locations, controller mappings, remove adapters. | All functional tests pass; no old imports. |
| MVC-08 | `ci: enforce MVC boundaries and update architecture docs` | CI rules, docs, diagrams, feature map. | CI green on MySQL and MariaDB; no stale status text. |
| MVC-09 | `docs: define the SStack LMS integration contract` | Service inventory, data ownership, host questions, adapter proposal. | No SStack-specific code until host contracts are ratified. |

## 13.1 PR discipline

- One feature slice or one cross-cutting concern per PR.
- Keep PRs reviewable from controller to service to repository to tests.
- PR description must list: behaviour preserved, files moved, SQL changed (ideally none), migrations changed (ideally none), new tests, rollback steps.
- Require all CI checks; do not merge on local tests alone.
- Update architecture and status docs in the same PR that changes implementation.

---

# 14. Testing strategy and acceptance criteria

## 14.1 Test pyramid

| Layer | Coverage emphasis | Examples |
|---|---|---|
| Unit — Models/Services | Lifecycle rules, permissions, service behaviour, exception mapping. | Editable/publishable rules; role/permission assertions; token expiry; completion calculation. |
| Repository integration | DBAL SQL, row mapping, indexes, transactions, locking on real DB. | Scoped course query; active enrolment uniqueness; progress compare-and-set; audit/outbox atomic writes. |
| Functional — Controllers | Routing, forms, session, CSRF, redirects, Twig output, JSON mapping. | Registration/login, course editing, enrolment, progress, admin actions. |
| Security — Tenant isolation | Adversarial identifier changes. | Tenant A cannot read/write Tenant B data; learner cannot read another learner's progress. |
| Concurrency — DB integration | Concurrent transactions and stale updates. | Two instructors publish/edit; duplicate active enrolment; last-admin race. |
| Mail — local + fake | Verification/reset delivery and transport failure. | Mailpit SMTP capture; `RecordingAccountMailer` failure simulation. |
| Contract — future SStack | Service API and adapter compatibility. | SStack adapter calls `CoursePublishingService` without HttpFoundation or the Symfony container. |

## 14.2 Must-pass feature scenarios

- Registration, email verification, login, logout, password reset and password change behave exactly as before.
- Organisation creation, membership management and role assignment remain correct and tenant-scoped.
- Instructors can draft, edit, order modules/lessons, assign instructors, submit/reject review, publish and archive only within their authority.
- A published course version cannot be mutated; publishing a new version does not change existing enrolments.
- Learners can discover eligible published courses, enrol, continue learning and see accurate progress.
- Progress writes reject stale versions safely; repeated completion requests do not create duplicate completion rows.
- Admin operations preserve permissions, session revocation and last-active-admin safeguards.
- Uploads and rich text remain sanitised and protected against traversal, spoofed MIME types and untrusted HTML.
- All migrations apply cleanly on MySQL 8.4 and MariaDB 12.3.
- Audit and outbox records are atomic with business writes.
- Mail transport failure does not roll back a committed account/token change and is logged with a correlation ID.

## 14.3 Migration acceptance gate

- No measurable route-by-route regression against the route parity checklist.
- No unreviewed schema change, ID change or token/password format change.
- All unit, architecture, integration, functional and security tests pass.
- PHPStan max, CS Fixer, Composer audit and Symfony config/container checks pass.
- CI matrix passes on both supported engines.
- The old `Domain`/`Application`/`Infrastructure`/`Presentation` tree and imports are removed or documented as intentionally retained.
- Services can be instantiated without an HTTP Request or Symfony Controller.
- Audit/outbox atomicity and mail failure tests pass.
- Migration and rollback runbooks are reviewed; the standalone release remains deployable.

---

# 15. Operational, deployment and rollback plan

## 15.1 Deployment posture

Keep the current deployment shape and environment variables stable. Do not change the runtime from PHP-FPM/Symfony to SStack/FrankenPHP as part of the code-structure migration.

## 15.2 Rollback

- Tag the verified baseline before the first MVC PR and record its SHA.
- Keep the migration zero-schema-change.
- Deploy the MVC build as an application artifact; on regression, redeploy the previous tagged artifact. No data restoration should be necessary.
- Do not operate old and new implementations with dual writes. For a risky route, cut over one route at a time and revert the route mapping if needed.
- Keep backups and test restore procedures independent of the refactor.

## 15.3 Observability

Preserve correlation IDs, structured logs, safe problem responses and health/readiness endpoints. Logs must not contain passwords, tokens, reset URLs, sensitive lesson content or full tenant data. Track service latency and failed transactions; expose outbox backlog and retry counts when a worker exists.

---

# 16. Risks, mitigations and decision register

## 16.1 Risks

| Risk | Impact | Mitigation |
|---|---|---|
| Business rule lost while moving handlers | Course/enrolment/progress corruption or access bypass | Route/feature parity checklist; one slice at a time; preserve tests; service-level invariant tests. |
| Tenant filtering moves into controllers only | Cross-organisation data leakage | Enforce tenant scope in Services and Repositories; negative tests on every resource. |
| Fat Service/fat Controller regression | New code harder to navigate than the old architecture | One service per workflow; HTTP-only controllers; review checklist and size thresholds. |
| DB schema churn mixed with refactor | Data migration risk and rollback complexity | No schema changes; separate schema PR if unavoidable; dual-engine tests. |
| Symfony leaks into Services | Future SStack adapter cannot reuse business operations | Architecture tests ban HttpFoundation/Twig/Controller imports outside adapters. |
| Interface deletion slows tests | Unit tests require a database; velocity drops | Retain interfaces used by test doubles/cross-module contracts (Appendix D). |
| Audit outside transaction | Unauditable committed changes | MVC-02 remediation inventory; audit inside transaction; failure tests. |
| Mail failure after commit | User sees error although account exists, or no audit | Post-commit mail policy; audit inside transaction; log; optional outbox worker. |
| SStack API changes | Integration rework or premature coupling | Wait for accepted contracts; isolate adapter; version and contract-test. |
| MySQL/MariaDB divergence | Locking/index/migration differences | Retain both engines in CI; add concurrency tests. |
| Stale README/PR descriptions | Engineers misread current state | Update README after every gate; record canonical branch/commit and superseded PRs. |
| Dirty baseline | Migration branches diverge from an unreproducible tree | Phase 0 commit/stash and tag; no migration commit until clean. |

## 16.2 Decision register

| Decision ID | Decision | Rationale / revisit trigger |
|---|---|---|
| MVC-ADR-001 | Adopt feature-grouped pragmatic MVC for the standalone LMS temporarily. | Reduces navigation/ceremony; revisit when SStack packaging is approved. |
| MVC-ADR-002 | Keep Symfony 7.4 during this migration. | Avoid combining structure with framework/runtime migration. |
| MVC-ADR-003 | Keep Doctrine DBAL; do not add ORM. | Matches schema/repository strategy and CI guard. |
| MVC-ADR-004 | Do not introduce CQRS/command bus or service locator. | Not needed for current web workflows. |
| MVC-ADR-005 | The Service layer is the future host seam. | Plain PHP services can be called by Symfony or SStack adapters. |
| MVC-ADR-006 | Keep the schema/migrations unchanged. | Minimises rollback and data risk. |
| MVC-ADR-007 | Keep repository interfaces used by tests/cross-module contracts. | Test seams are real; delete only dead wrappers. |
| MVC-ADR-008 | Audit and outbox writes occur inside the service transaction. | Auditability; current code is inconsistent (Appendix E). |
| MVC-ADR-009 | Mail is sent after commit; failure is logged, not rolled back; optional outbox for guaranteed delivery. | External side effects cannot be atomic with DB. |
| MVC-ADR-010 | Do not decide ESPOKE vs ISPOKE in this migration. | Requires SStack host, deployment and identity decisions. |
| MVC-ADR-011 | Keep MySQL + MariaDB compatibility until SStack proves parity. | DGLab is MySQL + SQLite; SStack DB layer is deferred. |
| MVC-ADR-012 | Do not import SStack code or namespaces. | SStack is pre-implementation; namespaces/contracts unsettled. |

---

# 17. Definition of done

The migration is complete only when all of the following are true:

- A single documented MVC-oriented structure exists with feature-grouped Controllers, Models, Services and Repositories.
- No legacy `Domain`/`Application`/`Infrastructure`/`Presentation` layers remain as parallel implementations, except documented compatibility code with an expiry/removal issue.
- Controllers are thin HTTP adapters; Services are framework-neutral and own business workflows/transactions; Repositories own DBAL persistence; Models are plain typed PHP records/behaviour.
- All current LMS features and security rules pass automated tests and route-parity checks.
- MySQL 8.4 and MariaDB 12.3 CI pass, including migration, concurrency and functional coverage.
- Audit and outbox records are atomic with business writes; mail side effects follow the post-commit policy.
- No new coupling to SStack Core, Kernel, Container, Router or TOML config.
- The service API, data invariants, repository provenance and intended SStack integration path are documented.
- README, architecture docs, contributor instructions and PR templates match the repository state.

> **Final engineering position.** The best short-term architecture is not the most abstract one. It is the simplest MVC structure that preserves the business invariants and deliberately leaves the framework boundary replaceable. Treat the SStack adapter as a later integration milestone, not as a reason to build a second framework inside the LMS now.

---

# Appendix A — Current artifact inventory

## A.1 Modules and file counts

| Area | PHP files | Notes |
|---|---:|---|
| `src/Course` | 96 | Largest module; course/version/module/lesson/content/category/instructor |
| `src/Identity` | 75 | Users, profiles, tokens, roles, auth, admin controllers |
| `src/Enrollment` | 46 | Enrolment, completion, progress recording |
| `src/Shared` | 44 | Transactions, audit, outbox, mail, storage, clock, UUID, correlation |
| `src/Organisation` | 28 | Organisations and memberships |
| `src/Learning` | 23 | Progress models and recorder |
| `src/Administration` | 0 | Empty directory; no admin module |
| `src/Tests` | 0 | Empty directory |
| **Total** | **313** | 16,488 LOC |

## A.2 Artifact counts

| Artifact | Count |
|---|---:|
| Controllers | 16 |
| Route attributes | 50 (49 named routes) |
| Commands | 32 |
| Handlers | 38 |
| Queries | 6 |
| Domain repository interfaces | 17 |
| DBAL repository implementations | 17 |
| Entities | 16 |
| Value objects | 19 |
| Enums | 8 |
| Twig templates | 19 |
| Tests | 95 (59 unit, 26 integration, 8 functional, 2 architecture) |
| Test doubles | 14 shared + 17 module-local test doubles (10 repository doubles) |
| Migrations | 5 |
| Tables | 26 |

## A.3 Current layer directories

`Domain`, `Application`, `Infrastructure`, `Presentation` exist in Course, Enrollment, Identity, Learning, Organisation and Shared. `Administration` is empty.

---

# Appendix B — Route parity checklist

Use this table as the migration checklist. Every row must remain reachable with the same path, method and route name.

| Controller (current) | Method | Path | Route name |
|---|---|---|---|
| CourseController | GET | `/courses` | `app_courses` |
| CourseController | GET | `/courses/new` | `app_course_new` |
| CourseController | POST | `/courses` | `app_course_create` |
| CourseController | GET | `/courses/{courseId}` | `app_course_edit` |
| CourseController | POST | `/courses/{courseId}` | `app_course_update` |
| CourseController | POST | `/courses/{courseId}/modules` | `app_course_module_add` |
| CourseController | POST | `/courses/{courseId}/modules/{moduleId}/delete` | `app_course_module_remove` |
| CourseController | POST | `/courses/{courseId}/modules/reorder` | `app_course_modules_reorder` |
| CourseController | POST | `/courses/{courseId}/modules/{moduleId}/lessons` | `app_course_lesson_add` |
| CourseController | POST | `/courses/{courseId}/modules/{moduleId}/lessons/{lessonId}/delete` | `app_course_lesson_remove` |
| CourseController | POST | `/courses/{courseId}/modules/{moduleId}/lessons/reorder` | `app_course_lessons_reorder` |
| CourseController | POST | `/courses/{courseId}/lessons/{lessonId}/content` | `app_course_lesson_content` |
| CourseController | POST | `/courses/{courseId}/submit` | `app_course_submit` |
| CourseController | POST | `/courses/{courseId}/reject` | `app_course_reject` |
| CourseController | POST | `/courses/{courseId}/publish` | `app_course_publish` |
| CourseController | POST | `/courses/{courseId}/archive` | `app_course_archive` |
| CourseController | POST | `/courses/{courseId}/draft` | `app_course_new_draft` |
| CourseController | POST | `/courses/{courseId}/instructors` | `app_course_instructor_assign` |
| LearnerCourseController | GET | `/learn/courses` | `app_learn_courses` |
| LearnerCourseController | GET | `/learn/courses/{courseId}` | `app_learn_course` |
| EnrollmentController | GET | `/enrollments` | `app_enrollments` |
| EnrollmentController | POST | `/courses/{courseId}/enroll` | `app_enroll_course` |
| EnrollmentController | GET | `/enrollments/{enrollmentId}` | `app_enrollment_show` |
| EnrollmentController | POST | `/enrollments/{enrollmentId}/lessons/{lessonId}/progress` | `app_lesson_progress` |
| EnrollmentController | POST | `/enrollments/{enrollmentId}/complete` | `app_complete_enrollment` |
| EnrollmentController | POST | `/enrollments/{enrollmentId}/cancel` | `app_cancel_enrollment` |
| AccountController | GET | `/account` | `app_account` |
| AdminUserController | GET | `/admin/users` | `app_admin_users` |
| AdminUserController | GET | `/admin/users/{id}` | `app_admin_user_show` |
| AdminUserController | POST | `/admin/users/{id}/roles` | `app_admin_user_role_assign` |
| AdminUserController | POST | `/admin/users/{id}/roles/revoke` | `app_admin_user_role_revoke` |
| AdminUserController | POST | `/admin/users/{id}/deactivate` | `app_admin_user_deactivate` |
| AdminUserController | POST | `/admin/users/{id}/reactivate` | `app_admin_user_reactivate` |
| ChangePasswordController | GET/POST | `/account/password` | `app_change_password` |
| DashboardController | GET | `/` | `app_dashboard` |
| EmailVerificationController | GET | `/verify/email/{token}` | `app_verify_email` |
| LoginController | ANY | `/login` | `app_login` |
| LogoutController | GET | `/logout` | `app_logout` |
| RegistrationController | GET/POST | `/register` | `app_register` |
| RequestPasswordResetController | GET/POST | `/reset-password` | `app_request_password_reset` |
| ResetPasswordController | GET/POST | `/reset-password/{token}` | `app_reset_password` |
| SuspendUserController | POST | `/admin/users/{id}/suspend` | `app_admin_suspend_user` |
| OrganisationController | GET | `/organisations` | `app_organisations` |
| OrganisationController | POST | `/organisations` | `app_organisation_create` |
| OrganisationController | GET | `/organisations/{organisationId}/members` | `app_organisation_members` |
| OrganisationController | POST | `/organisations/{organisationId}/members` | `app_organisation_member_add` |
| OrganisationController | POST | `/organisations/{organisationId}/members/{userId}/end` | `app_organisation_member_end` |
| HealthController | GET | `/health` | `app_health` |
| HealthController | GET | `/ready` | `app_ready` |

Note: `AdminUserController` uses a class-level `/admin/users` prefix; the table shows the effective path.

---

# Appendix C — Handler-to-service migration map

| # | Current handler | Target service method | Critical invariant |
|---:|---|---|---|
| 1 | `Identity/Application/Handler/RegisterUserHandler` | `AuthService::register(RegisterUserInput)` | Unique email; hashed password; verification token; no enumeration. |
| 2 | `Identity/Application/Handler/VerifyEmailHandler` | `AuthService::verifyEmail(token)` | Single-use hashed token; expiry; account activation. |
| 3 | `Identity/Application/Handler/RequestPasswordResetHandler` | `AuthService::requestPasswordReset(email)` | Generic response; single-use token; expiry. |
| 4 | `Identity/Application/Handler/ResetPasswordHandler` | `AuthService::resetPassword(token, password)` | Token consumption; password policy; session invalidation as required. |
| 5 | `Identity/Application/Handler/ChangePasswordHandler` | `AccountService::changePassword(...)` | Current-password check; hashing; audit. |
| 6 | `Identity/Application/Handler/GetUserHandler` | `AccountService::getUser(...)` | Self/admin access only. |
| 7 | `Identity/Application/Handler/AssignRoleHandler` | `AdminService::assignRole(...)` | Platform authority; role/organisation scope; audit. |
| 8 | `Identity/Application/Handler/RevokeRoleHandler` | `AdminService::revokeRole(...)` | Last-admin guard; audit. |
| 9 | `Identity/Application/Handler/SuspendUserHandler` | `AdminService::suspendUser(...)` | Last-admin guard; session revocation. |
| 10 | `Identity/Application/Handler/DeactivateUserHandler` | `AdminService::deactivateUser(...)` | Last-admin guard; session revocation. |
| 11 | `Identity/Application/Handler/ReactivateUserHandler` | `AdminService::reactivateUser(...)` | Authority; audit. |
| 12 | `Organisation/Application/Handler/CreateOrganisationHandler` | `OrganisationService::create(CreateOrganisationInput)` | Creator membership/role; audit. |
| 13 | `Organisation/Application/Handler/AddMembershipHandler` | `OrganisationService::addMember(AddOrganisationMemberInput)` | Organisation-scoped authority; no cross-tenant. |
| 14 | `Organisation/Application/Handler/EndMembershipHandler` | `OrganisationService::endMembership(...)` | Organisation-scoped authority; audit. |
| 15 | `Organisation/Application/Handler/ListOrganisationMembersHandler` | `OrganisationService::listMembers(...)` | Organisation scope. |
| 16 | `Course/Application/Handler/ListCoursesHandler` | `CourseAuthoringService::listCourses(...)` | Organisation scope; visibility. |
| 17 | `Course/Application/Handler/GetCourseHandler` | `CourseAuthoringService::getCourse(...)` | Organisation scope; draft/published visibility. |
| 18 | `Course/Application/Handler/CreateCourseHandler` | `CourseAuthoringService::createDraft(...)` | Instructor/admin authority; category validity. |
| 19 | `Course/Application/Handler/UpdateCourseHandler` | `CourseAuthoringService::updateDraft(...)` | Only editable draft; organisation scope. |
| 20 | `Course/Application/Handler/AddModuleHandler` | `CourseAuthoringService::addModule(...)` | Draft ownership; unique position. |
| 21 | `Course/Application/Handler/RemoveModuleHandler` | `CourseAuthoringService::removeModule(...)` | Draft ownership; ordering/compaction. |
| 22 | `Course/Application/Handler/ReorderModulesHandler` | `CourseAuthoringService::reorderModules(...)` | Draft ownership; unique positions. |
| 23 | `Course/Application/Handler/AddLessonHandler` | `CourseAuthoringService::addLesson(...)` | Draft ownership; module ownership. |
| 24 | `Course/Application/Handler/RemoveLessonHandler` | `CourseAuthoringService::removeLesson(...)` | Draft ownership; ordering/compaction. |
| 25 | `Course/Application/Handler/ReorderLessonsHandler` | `CourseAuthoringService::reorderLessons(...)` | Draft ownership; unique positions. |
| 26 | `Course/Application/Handler/SaveLessonContentHandler` | `CourseAuthoringService::saveLessonContent(...)` | Draft ownership; sanitisation. |
| 27 | `Course/Application/Handler/SubmitForReviewHandler` | `CoursePublishingService::submitForReview(...)` | Valid state transition; content readiness. |
| 28 | `Course/Application/Handler/RejectReviewHandler` | `CoursePublishingService::rejectReview(...)` | Reviewer authority; state transition. |
| 29 | `Course/Application/Handler/PublishCourseHandler` | `CoursePublishingService::publish(PublishCourseInput)` | Lock, validate, immutable version, atomic publish. |
| 30 | `Course/Application/Handler/ArchiveCourseHandler` | `CoursePublishingService::archive(...)` | Published version immutable; enrolments unaffected. |
| 31 | `Course/Application/Handler/CreateDraftVersionHandler` | `CoursePublishingService::createDraftVersion(...)` | One draft; requires published/archived base. |
| 32 | `Course/Application/Handler/AssignInstructorHandler` | `CourseAuthoringService::assignInstructor(...)` | Organisation-scoped assignment; actor authority. |
| 33 | `Enrollment/Application/Handler/EnrollHandler` | `EnrollmentService::enrol(EnrolLearnerInput)` | One active enrolment; published version; org scope. |
| 34 | `Enrollment/Application/Handler/CancelEnrollmentHandler` | `EnrollmentService::cancel(...)` | Learner/admin authority; state transition. |
| 35 | `Enrollment/Application/Handler/GetEnrollmentHandler` | `EnrollmentService::get(...)` | Learner/admin scope; no cross-learner leakage. |
| 36 | `Enrollment/Application/Handler/ListEnrollmentsHandler` | `EnrollmentService::list(...)` | Learner/admin scope. |
| 37 | `Enrollment/Application/Handler/RecordLessonProgressHandler` | `LearningService::recordLessonProgress(...)` | Optimistic lock; required content; idempotency. |
| 38 | `Enrollment/Application/Handler/CompleteEnrollmentHandler` | `LearningService::completeEnrollment(...)` | Required items; exactly-once completion row. |

`Learning` owns `LearningService` and `LessonProgressRecorder`; the service coordinates the enrollment row lock, progress retries and exactly-once completion.

---

# Appendix D — Repository interface retention decision

| # | Interface | DBAL implementation | In-memory test double | Retention decision |
|---:|---|---|---|---|
| 1 | `CourseCategoryRepositoryInterface` | `DBALCourseCategoryRepository` | None found; no application caller | Candidate for deletion or consolidation into `CourseRepository` in the Course slice; keep until callers are confirmed. |
| 2 | `CourseInstructorRepositoryInterface` | `DBALCourseInstructorRepository` | `tests/Unit/Course/Application/Fakes/InMemoryCourseInstructorRepository` | Retain. |
| 3 | `CourseModuleRepositoryInterface` | `DBALCourseModuleRepository` | `.../InMemoryCourseModuleRepository` | Retain. |
| 4 | `CourseRepositoryInterface` | `DBALCourseRepository` | `.../InMemoryCourseRepository` | Retain. |
| 5 | `CourseVersionRepositoryInterface` | `DBALCourseVersionRepository` | `.../InMemoryCourseVersionRepository` | Retain. |
| 6 | `LessonContentRepositoryInterface` | `DBALLessonContentRepository` | `.../InMemoryLessonContentRepository` | Retain. |
| 7 | `LessonRepositoryInterface` | `DBALLessonRepository` | `.../InMemoryLessonRepository` | Retain. |
| 8 | `CourseCompletionRepositoryInterface` | `DBALCourseCompletionRepository` | `tests/Unit/Enrollment/Application/Fakes/InMemoryCourseCompletionRepository` | Retain. |
| 9 | `EnrollmentRepositoryInterface` | `DBALEnrollmentRepository` | `.../InMemoryEnrollmentRepository` | Retain. |
| 10 | `RoleRepositoryInterface` | `DBALRoleRepository` | `tests/Support/Fakes/InMemoryRoleRepository` | Retain. |
| 11 | `UserProfileRepositoryInterface` | `DBALUserProfileRepository` | `tests/Support/Fakes/InMemoryUserProfileRepository` | Retain. |
| 12 | `UserRepositoryInterface` | `DBALUserRepository` | `tests/Support/Fakes/InMemoryUserRepository` | Retain. |
| 13 | `UserTokenRepositoryInterface` | `DBALUserTokenRepository` | `tests/Support/Fakes/InMemoryUserTokenRepository` | Retain. |
| 14 | `LessonProgressRepositoryInterface` | `DBALLessonProgressRepository` | `.../InMemoryLessonProgressRepository` | Retain. |
| 15 | `ModuleProgressRepositoryInterface` | `DBALModuleProgressRepository` | `.../InMemoryModuleProgressRepository` | Retain. |
| 16 | `MembershipRepositoryInterface` | `DBALMembershipRepository` | `tests/Support/Fakes/InMemoryMembershipRepository` | Retain. |
| 17 | `OrganisationRepositoryInterface` | `DBALOrganisationRepository` | `tests/Support/Fakes/InMemoryOrganisationRepository` | Retain. |

The interfaces are not ceremony: they are the unit-test seam for 59 unit tests and the cross-module seam for the future adapter. The migration should move them, not delete them.

---

# Appendix E — Audit, transaction and mail remediation inventory

## E.1 Audit after an explicit transaction (move inside)

1. `Course/Application/Handler/ArchiveCourseHandler`
2. `Course/Application/Handler/CreateCourseHandler`
3. `Course/Application/Handler/PublishCourseHandler`
4. `Course/Application/Handler/RemoveLessonHandler`
5. `Course/Application/Handler/RemoveModuleHandler`
6. `Course/Application/Handler/ReorderLessonsHandler`
7. `Course/Application/Handler/ReorderModulesHandler`
8. `Course/Application/Handler/UpdateCourseHandler`
9. `Identity/Application/Handler/RegisterUserHandler`
10. `Identity/Application/Handler/ResetPasswordHandler`
11. `Identity/Application/Handler/VerifyEmailHandler`
12. `Organisation/Application/Handler/CreateOrganisationHandler`

## E.2 Business write + audit with no explicit transaction (wrap both)

1. `Course/Application/Handler/AddLessonHandler`
2. `Course/Application/Handler/AddModuleHandler`
3. `Course/Application/Handler/AssignInstructorHandler`
4. `Course/Application/Handler/CreateDraftVersionHandler`
5. `Course/Application/Handler/RejectReviewHandler`
6. `Course/Application/Handler/SaveLessonContentHandler`
7. `Course/Application/Handler/SubmitForReviewHandler`
8. `Identity/Application/Handler/ChangePasswordHandler`
9. `Organisation/Application/Handler/AddMembershipHandler`
10. `Organisation/Application/Handler/EndMembershipHandler`

## E.3 Audit already inside the transaction (preserve pattern)

1. `Enrollment/Application/Handler/CancelEnrollmentHandler`
2. `Enrollment/Application/Handler/CompleteEnrollmentHandler`
3. `Enrollment/Application/Handler/EnrollHandler`
4. `Identity/Application/Handler/AssignRoleHandler`
5. `Identity/Application/Handler/DeactivateUserHandler`
6. `Identity/Application/Handler/ReactivateUserHandler`
7. `Identity/Application/Handler/RevokeRoleHandler`
8. `Identity/Application/Handler/SuspendUserHandler`

## E.4 Mail flows

| Flow | Current ordering | Required ordering |
|---|---|---|
| Registration verification | Commit user/profile/role/token → send mail → audit | Commit user/profile/role/token **and audit** → send mail after commit; log failure; optional outbox. |
| Password reset request | Issue/replace token → send mail | Commit token replacement **and audit** (if added) → send mail after commit; log failure. |

The audit row for registration must exist even if the mail transport is down. The account must not be rolled back because a mail server is unreachable.

---

# Appendix F — Evidence register and corrections to v1.0

## F.1 Repository/PR/Actions snapshot

| Item | Verified value |
|---|---|
| LMS `main` | `148d3e4` (merge PR #10), 21 Nov 2026 |
| LMS commits | 60 |
| LMS PRs | 1 open (#1), 9 closed/merged (#2–#10) |
| LMS CI runs | 79; run #79 success, 21 Nov 2026 |
| LMS source | 313 PHP files, 16,488 LOC, 95 test files, 5 migrations, 26 tables |
| DGLab `main` | `ec8d065` (README update), 24 Nov 2026 |
| DGLab extraction baseline | `543329e`, 14 Nov 2026 |
| DGLab commits | 572 |
| DGLab PRs | 0 open, 379 closed |
| DGLab workflows | 9 |
| DGLab Actions runs | 3,509 |
| DGLab code | 355 PHP files (including component tests) in Core/Hub/Bridge/Spokes/Products/app; 96 test files |
| DGLab LMS spoke | 44 PHP files, 7 test files, 14 API routes, migrations 001–009 |
| SStack `main` | `bce2f43` (initial commit), 14 Nov 2026 |
| SStack commits | 1 |
| SStack PRs | 7 (PR #1 closed unmerged; #2–#7 open) |
| SStack CI runs | 16; #16 success, 17 Nov 2026 |
| SStack implementation | CORE-10 only in open PR #3; no framework code on `main` |
| SStack PR #3 checks | 99 tests / 131 assertions at level 8; 34 errors at level max + bleedingEdge; 3 TOML parser defects |

## F.2 Corrections to the v1.0 docx

| v1.0 claim | Verified reality |
|---|---|
| DGLab LMS has no progress persistence/application service/HTTP wiring | All three exist at baseline; README is stale. |
| DGLab has 12 workflow categories including migration-runner/dependency-graph/formatting-audit/test-suite workflows | 9 workflow files; those named workflows do not exist as separate files. |
| DGLab has 2,500+ Actions runs | 3,509. |
| "Admin Domain/Application" is a current module | `src/Administration` is empty; admin code is in Identity/Organisation. |
| Audit/outbox atomicity is a current invariant to preserve | Only 8 of 30 audited handlers write inside a transaction; 12 write after commit; 10 have no explicit transaction. |
| Repository interfaces are removable ceremony | 16 of 17 have in-memory test doubles; they are test seams. |
| SStack is a viable successor runtime direction | It has no merged framework code and no host; only CORE-10 is a candidate. |
| SStack namespaces/contracts are stable enough to reference | PR #1 and PR #3 use different namespace roots; no host exists. |
| Mail side effects are handled by the transaction pattern | Mail is post-commit and unaddressed; a failure can leave a committed account with no audit. |
| The current baseline is clean | 21 modified files, an untracked enum directory and the untracked v1.0 docx exist in the working tree. |

## F.3 Reference links

- LMS repository: <https://github.com/DGCodeIdeas/SovereignStack-LMS>
- LMS CI workflow: <https://github.com/DGCodeIdeas/SovereignStack-LMS/blob/main/.github/workflows/ci.yml>
- LMS PR index: <https://github.com/DGCodeIdeas/SovereignStack-LMS/pulls>
- DGLab repository: <https://github.com/DGCodeIdeas/DGLab>
- DGLab README: <https://github.com/DGCodeIdeas/DGLab/blob/main/README.md>
- DGLab Actions: <https://github.com/DGCodeIdeas/DGLab/actions>
- SStack repository: <https://github.com/DGCodeIdeas/SStack>
- SStack PR index: <https://github.com/DGCodeIdeas/SStack/pulls>
- SStack PR #3 (CORE-10): <https://github.com/DGCodeIdeas/SStack/pull/3>
- SStack PR #6 (hosting assessment): <https://github.com/DGCodeIdeas/SStack/pull/6>
- SStack PR #7 (host placement): <https://github.com/DGCodeIdeas/SStack/pull/7>

---

# Appendix G — SStack application-host contract summary

This is a summary of open proposals (PR #6/#7) for planning only. It is not an accepted contract.

**Host placement:** dedicated Application Host at the installation composition boundary, above Core and below applications, outside Hub and CLI.

**Application manifest (proposed):**

```toml
id = "lms"
version = "1.4.0"

[entry]
composition_root = "Lms\\ApplicationFactory"

[provides]
course-catalog = "1.2.0"

[requires]
identity = ">=1.0"

[routes]
paths = ["/lms", "/courses"]

[commands]
namespace = "lms"

[consumers]
queues = ["lms-events"]

[providers]
boot = ["Lms\\Providers\\RoutingProvider"]
```

**Lifecycle:** Registered → Validating → Resolving → Booting → Active; failure isolates the app; draining/stopped for blue/green swaps and reloads.

**Runtime model:** one Kernel per app; per-app container scope, router, middleware and providers; boot order from `requires`; route/mount/queue conflicts are boot failures.

**Integration:** versioned contracts resolved at boot; the same contract interface is served in-process (Model A) or over HTTP/queue (Models B/C).

**Isolation honesty:** namespace/container separation is organisational discipline, not a security boundary. Model A shares a heap; Model B uses separate worker pools; Model C uses separate deployments.

**Open decisions:** OD-021 record, ESPOKE vs ISPOKE, MariaDB parity, identity ownership, event delivery, config API stability, namespace root.

---

# Appendix H — Glossary

| Term | Meaning |
|---|---|
| **DGLab** | Historical experimental PHP framework/monorepo; source of the LMS extraction. |
| **SovereignStack-LMS** | The standalone Symfony LMS in this repository. |
| **SStack** | Intended production-oriented reconstruction of DGLab and future host. |
| **ESPOKE** | Public-facing application with a singular identity (DGLab term). |
| **ISPOKE** | Staff-only composable worker consumed by an ESPOKE (DGLab term). |
| **Application Host** | Proposed SStack component that registers apps, validates manifests, orders boot, isolates failures and dispatches requests/commands/jobs. |
| **Pragmatic MVC** | Controller → Service → Repository with Models; a small service layer, not DDD/CQRS/microservices. |
| **Model** | Plain typed PHP record with small local behaviour; not an ORM entity. |
| **Service** | Framework-neutral use-case boundary owning authority, transactions, sequencing and audit/outbox. |
| **Repository** | DBAL persistence and row mapping for a Model. |
| **CurrentOrganisation** | Explicit trusted tenant context passed to Services/Repositories. |
| **Transactional outbox** | Event row written in the same transaction as the business change, delivered later by an idempotent worker. |
| **DBAL-only** | Doctrine DBAL for SQL, with no Doctrine ORM. |

---

*End of document.*
