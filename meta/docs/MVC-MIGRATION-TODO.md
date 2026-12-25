# MVC Migration — Progression Tracker

**Architecture source of truth:** [`TEMPORARY-MVC-MIGRATION-ARCHITECTURE.md`](TEMPORARY-MVC-MIGRATION-ARCHITECTURE.md) (SS-LMS-ARCH-MVC-002 v2.0)
**Committed baseline:** `mvc-baseline-2026-12-13` = `5b7748cb6b80c528fa0c6383b534826ac4d95671` (2026-12-14, merge of PR #12); pre-admin baseline `148d3e4` (2026-11-21, merge of PR #10)
**Tracker started:** 2026-12-13

Status legend: `[ ]` not started · `[~]` in progress · `[x]` complete · `[!]` blocked


> **Relocation note (2026-12-25):** Earlier phase checklists below retain `src/...` paths captured at the time of each migration. Application code now lives at the project root (`Controller/`, `Model/`, `Repository/`, `Security/`, `Service/`, `Support/`, `Command/`, `Form/`, `Integration/` and `Kernel.php`); `src/` is removed, and documentation/scripts live under `meta/`.

---

## Current focus

Complete — standalone MVC application with SStack seam. All migration phases, the domain-derived cleanup (PRs #29–#32), and the root-layout/`meta/` relocation are complete; remaining work is tracked as follow-ups in `meta/docs/SSTACK-MVC-SERVICE-MANIFEST.md`.

---

## Phase 0 — Baseline and freeze

- [x] Create this progression tracker.
- [x] Clone and analyse DGLab, SStack and their PR/Actions history.
- [x] Write the v2.0 architecture document and correct the v1.0 evidence defects.
- [x] Record committed baseline SHA and branch state.
- [x] Capture artifact inventory: 313 PHP files, 16,488 LOC, 16 controllers, 38 handlers, 32 commands, 17 repositories, 95 tests, 5 migrations, 26 tables.
- [x] Capture route inventory: 49 named routes across 16 controllers.
- [x] Run local unit + architecture suites: 386 tests / 2,526 assertions.
- [x] Run local integration + functional suites on MariaDB 11.8.6: 218 tests / 3,189 assertions.
- [x] Run PHPStan at level max and PHP CS Fixer: clean.
- [x] Record CI baseline: run #79 success on 2026-11-21, MySQL 8.4 + MariaDB 12.3 matrix.
- [x] Record SStack baseline: main `bce2f43`, one commit, no merged framework code; CORE-10 only in open PR #3.
- [x] Record DGLab baseline: `543329e` extraction baseline; main `ec8d065` README-only update; 9 workflows; 3,509 runs.
- [x] Commit the dirty admin-closure tree and push it to a PR: https://github.com/DGCodeIdeas/SovereignStack-LMS/pull/11 (head `6429f26`).
- [x] Create the baseline evidence bundle: `meta/docs/migration-baseline/BASELINE.md` and `meta/docs/migration-baseline/routes.csv`.
- [x] Open the migration docs PR: https://github.com/DGCodeIdeas/SovereignStack-LMS/pull/12 (head `4d3d1f6`).
- [x] Patch the 2026 Twig/Symfony security advisories in PR #11 (`69f2d20`); `composer audit` is clean and CI is green.
- [x] Confirm PR #11 is merged (`c8cd087`) and `main` is clean; PR #12 is retargeted to `main`.
- [x] Create the migration branch (`refactor/mvc-skeleton`) from clean `main`.
- [x] Tag baseline `mvc-baseline-2026-12-13` at `5b7748c` and push the tag.
- [x] Update the stale README status paragraph and link the migration docs (Phase 1 PR).
- [x] Owner approves MVC-00 (instruction on 2026-12-14 to proceed).

**Exit condition:** reproducible baseline recorded, clean tree, baseline tag, tests green on both supported engines, owner sign-off.

---

## Phase 1 — MVC skeleton

- [x] Create target folders: `Controller/`, `Model/`, `Service/`, `Repository/`, `Form/`, `Security/`, `Support/`, `Integration/SStack/`.
- [x] Confirm namespace/autoload mapping: the existing `SovereignStack\Lms\` PSR-4 root already covers the new folders; no Composer change is needed.
- [x] Add `tests/Architecture/MvcDependencyRulesTest.php` with executable MVC rules.
- [x] Confirm health/login smoke paths with the existing functional/integration tests (no new route).
- [x] Confirm container compiles and health/login smoke paths pass.
- [x] No database migration and no behaviour change.
- [x] Open the Phase 1 PR: https://github.com/DGCodeIdeas/SovereignStack-LMS/pull/13 (head `8b5efc0`).

**Exit condition:** container compiles; MVC rules execute; smoke route passes; no schema change.

---

## Phase 2 — Shared support and correctness fixes

### Phase 2A — Audit and mail correctness

- [x] Move audit writes inside the service transaction for the 12 post-commit handlers (Appendix E.1).
- [x] Wrap write + audit in a transaction for the 10 no-transaction handlers (Appendix E.2).
- [x] Preserve the 8 already-correct handlers (Appendix E.3); all 30 audited handlers now write inside a transaction.
- [x] Implement the post-commit mail policy: audit inside the transaction, mail after commit, log transport failures, optional outbox event.
- [x] Add mail-failure unit coverage for registration and reset request.
- [x] Add `tests/Architecture/AuditTransactionRulesTest.php` to enforce audit-inside-transaction.
- [ ] Add a database rollback failure-path test for audit persistence.
- [ ] Optional: Mailpit-based manual smoke coverage (local dev).
- [x] Open the Phase 2A PR: https://github.com/DGCodeIdeas/SovereignStack-LMS/pull/14 (head `91947b8`).

### Phase 2B — Shared support moves

- [x] Consolidate transaction, database codecs, clock, UUID/token, audit, outbox, mail, storage and correlation under `Support/`.
- [x] Update `config/services.yaml` and `config/services_test.yaml` aliases, excludes and constructor arguments.
- [x] Update `ModuleBoundariesTest` so modules may import `Support` without a contract boundary.
- [x] Move support unit tests to `tests/Unit/Support/`.
- [x] Update `SHARED-INFRASTRUCTURE.md`, the architecture status and this tracker.
- [x] Open the Phase 2B PR: https://github.com/DGCodeIdeas/SovereignStack-LMS/pull/15 (head `0e1f3a0`).
- [x] Review/merge the Phase 2B PR: https://github.com/DGCodeIdeas/SovereignStack-LMS/pull/15 (merged as `e803903`).

**Exit condition:** support tests pass; audit/outbox atomicity tests pass; mail-failure test passes; no behaviour regression.

---

## Phase 3 — Identity and Organisation

### Phase 3A — Models and repositories

- [x] Move Identity models, enums, value objects and exceptions to `src/Model/Identity`.
- [x] Move Organisation models, enums, value objects and exceptions to `src/Model/Organisation`.
- [x] Move shared ID interfaces/value objects to `src/Model/Shared/ValueObject`.
- [x] Move Identity repository interfaces and DBAL implementations to `src/Repository/Identity`.
- [x] Move Organisation repository interfaces and DBAL implementations to `src/Repository/Organisation`.
- [x] Update service aliases, model exclusions, test namespaces and controller/handler imports.
- [x] Add an architecture guard that the old Identity/Organisation domain and persistence trees are gone.
- [x] Open the Phase 3A PR: https://github.com/DGCodeIdeas/SovereignStack-LMS/pull/17 (head `3d62701`).

### Phase 3B1 — Identity services and controllers

- [x] Fold Identity handlers into `AuthService`, `AccountService` and `AdminService`; move `UserTokenService` to `src/Service/Identity`.
- [x] Move auth/account controllers to `src/Controller/Identity`.
- [x] Move admin controllers to `src/Controller/Admin`.
- [x] Delete the Identity handler layer and the dead `GetUserHandler`/`GetUserQuery`.
- [x] Update routes, unit tests, the admin concurrency test and MVC architecture guards.
- [x] Preserve session, CSRF, throttling, verification and reset behaviour (functional suite passes).
- [x] Open the Phase 3B1 PR: https://github.com/DGCodeIdeas/SovereignStack-LMS/pull/18 (head `6e3de6e`).

### Phase 3B2 — Organisation and contracts

- [x] Move Organisation handlers into `OrganisationService`.
- [x] Move `OrganisationController` to `src/Controller/Organisation`.
- [x] Move organisation contracts and adapters into `src/Service/Organisation/Contract` and `src/Service/Organisation`.
- [x] Delete the organisation handler layer.
- [x] Existing tenant isolation and auth regression tests pass.
- [ ] Deduplicate the per-module identity/organisation adapters (deferred to Phase 8 cleanup).
- [x] Open the Phase 3B2 PR: https://github.com/DGCodeIdeas/SovereignStack-LMS/pull/19 (head `541bd4e`).

**Exit condition:** registration, verification, login, logout, reset, password change, organisation/membership and tenant negative tests pass.

---

## Phase 4 — Course and Content

### Phase 4A — Course models and repositories

- [x] Move Course entities, enums, value objects and exceptions to `src/Model/Course`.
- [x] Move Course repository interfaces and DBAL implementations to `src/Repository/Course`.
- [x] Update service aliases, model imports, domain tests and MVC removal guards.
- [ ] Decide the dead `CourseCategoryRepositoryInterface` (delete or fold into `CourseRepository`).
- [x] Open the Phase 4A PR: https://github.com/DGCodeIdeas/SovereignStack-LMS/pull/20 (head `00581d3`).

### Phase 4B1 — Services and controllers

- [x] Add `CourseAuthoringService` and `CoursePublishingService` as the controller boundary.
- [x] Move `CourseController` to `src/Controller/Course`.
- [x] Move `LearnerCourseController` to `src/Controller/Learning`.
- [x] Update routes, container wiring and MVC guards.
- [x] Preserve draft editing, review transitions, version snapshots, archive and sanitisation behaviour (functional suite passes).
- [x] Merge the Phase 4B1 PR: https://github.com/DGCodeIdeas/SovereignStack-LMS/pull/21 (`4fe52ac`).

### Phase 4B2 — Inline handlers and concurrency coverage

- [x] Inline the 17 Course handlers into the two services and delete the handler layer.
- [x] Add the publish row lock (`CourseVersionRepositoryInterface::findLatestForUpdate`) with in-memory lock-usage coverage.
- [x] Version immutability is covered by `CourseVersionTest` and the update-without-draft service test.
- [x] Keep `CourseCategoryRepositoryInterface`: categories are specified and schema-backed; repository coverage remains.
- [x] Note: no Symfony Course form types exist; controller form handling stays as-is.
- [x] Move the service tests to `tests/Unit/Course/Application/Service` and rename them away from Handler terminology.
- [ ] Add a forked two-connection publish concurrency test (follow-up hardening).
- [x] Open the Phase 4B2 PR: https://github.com/DGCodeIdeas/SovereignStack-LMS/pull/22 (head `ac1646a`).

**Exit condition:** authoring/publishing, version immutability, sanitisation and concurrency tests pass on both engines.

---

## Phase 5 — Enrollment and Learning

### Phase 5A — Models and repositories

- [x] Move Enrollment entities/enums/value objects/exceptions to `src/Model/Enrollment`.
- [x] Move Learning entities/enums/value objects/exceptions to `src/Model/Learning`.
- [x] Move Enrollment/Learning repository interfaces and DBAL implementations to `src/Repository`.
- [x] Update service aliases, imports, domain tests and MVC removal guards.
- [x] Open the Phase 5A PR: https://github.com/DGCodeIdeas/SovereignStack-LMS/pull/23 (head `37121f1`).

### Phase 5B — Services and controllers

- [x] Fold enrolment handlers into `EnrollmentService`.
- [x] Fold progress/completion into `LearningService`/`LessonProgressRecorder`.
- [x] Move `EnrollmentController` to `src/Controller/Enrollment`.
- [x] Move `LearnerCourseCatalog` to `src/Service/Course` and `LessonProgressRecorder` to `src/Service/Learning`.
- [x] Preserve unique active enrolment, version binding, optimistic locking and completion idempotency (functional suite passes).
- [x] Open the Phase 5B PR: https://github.com/DGCodeIdeas/SovereignStack-LMS/pull/24 (head `7e02a3c`).

### Phase 5C — Concurrency and isolation tests

- [x] Add HTTP-level coverage that a foreign learner cannot list, read, progress, complete or cancel another learner's enrollment.
- [x] Add a second-connection stale `lesson_progress` save test proving optimistic conflict across connections.
- [x] Existing unit/integration coverage for progress retries, completion idempotency, duplicate active enrolment and foreign actor denial remains green.
- [x] Open the Phase 5C PR: https://github.com/DGCodeIdeas/SovereignStack-LMS/pull/25 (head `5fd8bb1`).

**Exit condition:** all enrolment/progress/completion tests pass on MySQL 8.4 and MariaDB 12.3.

---

## Phase 6 — Administration

- [x] Move `AdminService` to `Service/Admin` over Identity/Organisation repositories.
- [x] Move admin controllers to `Controller/Admin`.
- [x] Preserve last-active-admin guard, role assignment/revocation, suspension, deactivation and reactivation.
- [x] Preserve session revocation and audit placement (`SessionSecuritySubscriber`; functional session tests).
- [x] Add/clarify concurrent admin regression tests (`AdminServiceConcurrencyTest`).
- [x] Move `StatusChangeResult` to `Model/Identity/Enum`, `PermissionChecker` to `Security`, `PasswordPolicy` to `Service/Identity`.
- [x] Rename admin tests away from Handler terminology.
- [x] Open the Phase 6 PR: https://github.com/DGCodeIdeas/SovereignStack-LMS/pull/26 (head `9749fc5`).

**Exit condition:** admin workflows and concurrency tests pass; no duplicate audit on no-op; last-admin invariant holds.

---

## Phase 7 — Views and route cutover

- [x] Reorganise `templates/` by journey (`identity/account`, `identity/registration`, `identity/security`, `learning`).
- [x] Repoint controller render paths; no form/redirect changes were needed.
- [x] Add `RouteParityTest` asserting all 49 documented routes match the router path/name/methods.
- [x] Move `HealthController` to `Controller/Shared`; use `ConnectionHealthChecker` so controllers stay DBAL-free.
- [x] Remove the old `Shared/Presentation/Controller` path and assert legacy template paths are gone.
- [x] Confirm no old namespace imports remain for moved models/repositories/services/controllers.
- [x] Open the Phase 7 PR: https://github.com/DGCodeIdeas/SovereignStack-LMS/pull/27 (head `28c6a26`).

**Exit condition:** all functional tests pass; route parity checklist is executable and green; old controller/template tree removed. Remaining legacy `Application`/`Infrastructure` contracts, commands and adapters are explicitly handled in Phase 8 cleanup.

---

## Phase 8 — Cleanup and SStack seam

- [x] Remove the remaining module `Application`/`Infrastructure`/`Presentation` and `Shared` trees; move commands, contracts, policies, adapters, security infrastructure and console commands to the MVC roots.
- [x] Delete dead code (`GetUserHandler`/`GetUserQuery` removed earlier; unused category code retained by documented decision).
- [x] Update README, architecture status, shared-infrastructure docs and the migration tracker.
- [x] Produce `meta/docs/SSTACK-MVC-SERVICE-MANIFEST.md` with the service/API inventory.
- [x] Document data ownership, identity/tenancy mapping and MySQL/MariaDB compatibility gates.
- [x] Confirm no SStack imports or SStack-specific code (`MvcDependencyRulesTest`).
- [x] Final architecture tests, static analysis and separate integration/functional suites pass.
- [x] Open the Phase 8 PR: https://github.com/DGCodeIdeas/SovereignStack-LMS/pull/28 (head `5404587`).

**Exit condition:** final MVC architecture tests pass; no schema churn; SStack adapter seam documented; standalone release deployable.

---


## Complete domain-derived cleanup (2026-12-22)

- [x] Rename `DomainException` → `ModelException` and `DomainUserAwareInterface`/`domainUserId()` → `SecurityUserAwareInterface`/`securityUserId()` (PR #29).
- [x] Delete unused `Support\Result\Result`/`Error`; retain `ErrorCode` at `Support\ErrorCode` (PR #29).
- [x] Delete stale `ModuleBoundariesTest` DDD layer scans; port the `Internal` guard to `MvcDependencyRulesTest` (PR #29).
- [x] Canonicalise permission, user-organisation and user-search contracts (PR #30).
- [x] Canonicalise learning/enrollment progress, recording, completion-error and membership contracts; delete the unused Course required-modules provider (PR #31).
- [x] Rename `getDomainUser()` → `getModelUser()` and remove the domain-named lesson-not-found alias (this PR).
- [x] Document retained rich models, typed commands/queries and canonical contracts as the temporary MVC/SStack seam.
- [x] Open the domain-cleanup docs PR: https://github.com/DGCodeIdeas/SovereignStack-LMS/pull/32 (head `2da15dc`).

Plan: `.kilo/plans/1797082059365-complete-domain-migration-cleanup.md`.

## Root layout relocation (2026-12-25)

- [x] Move application directories (`Controller`, `Model`, `Repository`, `Security`, `Service`, `Support`, `Command`, `Form`, `Integration`) and `Kernel.php` from `src/` to the project root; remove `src/` (PR #43).
- [x] Move `docs/` to `meta/docs/` and `scripts/` to `meta/scripts/`; update local-server script paths/templates, route parity CSV path, README and current docs (PR #44).
- [x] Add `ProjectLayoutTest` and update architecture/tooling paths for root layout and `meta/`.

---

## PR sequence

All sequence outcomes were delivered through PRs #11–#28; labels are retained for traceability.

- [x] MVC-00 — docs: approve temporary MVC migration baseline
- [x] MVC-01 — refactor: add pragmatic MVC skeleton
- [x] MVC-02 — refactor: consolidate shared support and fix audit/mail side effects
- [x] MVC-03 — refactor: migrate identity and organisation to MVC
- [x] MVC-04 — refactor: migrate course authoring and publishing to MVC
- [x] MVC-05 — refactor: migrate enrollment and learning to MVC
- [x] MVC-06 — refactor: migrate platform administration to MVC
- [x] MVC-07 — refactor: cut over views and remove the old layer tree
- [x] MVC-08 — ci: enforce MVC boundaries and update architecture docs
- [x] MVC-09 — docs: define the SStack LMS integration contract

---

## Open decisions and blockers

| Item | Owner | Status |
|---|---|---|
| Merge the admin-closure PR so `main` is clean | Repository owner | Completed (PR #11) |
| Baseline tag name/date | Repository owner | Completed (`mvc-baseline-2026-12-13`) |
| Keep or delete `CourseCategoryRepositoryInterface` | Engineering | Kept (specified, schema-backed, tested) in Phase 4B2 |
| Mail delivery guarantee (post-commit vs outbox worker) | Product/engineering | Post-commit + log implemented; outbox worker deferred |
| ESPOKE vs ISPOKE classification | SStack architecture authority | Deferred; not part of this migration |
| SStack host contract acceptance | SStack owner | Deferred; do not import SStack code |

---

## Progress log

| Date | Update |
|---|---|
| 2026-12-13 | Tracker created; architecture v2.0 written; baseline metrics/tests/CI captured; admin-closure tree committed as `6429f26` and opened as PR #11; baseline evidence bundle added and opened as PR #12; Twig/Symfony security patch added to PR #11 and all CI checks pass. |
| 2026-12-14 | PR #11 merged as `c8cd087`; PR #12 merged as `5b7748c`; baseline tag `mvc-baseline-2026-12-13` created; PR #13 merged as `f64ff65`; PR #14 merged as `f42fcfa` (Phase 2A audit/mail correctness). |
| 2026-12-18 | Phase 2B merged as `e803903`; Phase 3A merged as `b0bf668`; Phase 3B1 merged as `b3f07a9`; Phase 3B2 merged as `ee83824`; Phase 4A merged as `147e58c`; Phase 4B1 merged as `4fe52ac`; Phase 4B2 merged as `13fa2df`; Phase 5A merged as `7df816f`; Phase 5B merged as `09e051e`; Phase 5C merged as `839df29`; Phase 6 merged as `6aa2372`; Phase 7 merged as `d6993a4`; Phase 8 cleanup and SStack seam implemented. |
| 2026-12-25 | Root layout relocation merged (PR #43): application code moved from `src/` to the project root and `src/` removed. `docs/` and `scripts/` moved under `meta/` (PR #44), with local-server, route-parity, README and current documentation paths updated. |
