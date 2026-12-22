# Complete migration of remaining domain-derived items

| Field | Value |
|---|---|
| Status | Proposed — implementation-ready after owner review |
| Date | 2026-12-22 |
| Baseline | `main` `58821de` (`docs: link the Phase 8 PR` on top of the Phase 8 merge) |
| Baseline tag | `mvc-baseline-2026-12-13` → `5b7748c` |
| Related docs | `docs/TEMPORARY-MVC-MIGRATION-ARCHITECTURE.md`, `docs/MVC-MIGRATION-TODO.md`, `docs/SSTACK-MVC-SERVICE-MANIFEST.md` |
| Chosen scope | **Structural + naming cleanup.** Keep rich models, typed commands/queries and service contracts as the temporary MVC seam; remove stale DDD guards, delete dead wrappers, rename the two remaining `Domain*` types, and canonicalise duplicate contracts. |
| Hard constraints | No schema, route-path, HTTP status or product-behaviour change except the explicitly listed problem-type/error-code string rename. Preserve the merge-previous-PR rule for every implementation PR. |

---

## 1. Decision summary

The temporary MVC migration is structurally complete: there are no `Domain` directories or namespaces in `src/`, `tests/` or `config/`, and no legacy `Application`/`Infrastructure`/`Presentation` trees or root `Shared` tree remain.

“Complete” in this plan therefore means the **remaining domain-derived artefacts** are finished, not that the domain model is redesigned:

1. Remove stale DDD architecture-test language.
2. Delete unused production wrappers.
3. Rename the only two production types still named `Domain*`.
4. Collapse duplicate per-feature contract interfaces to one canonical interface per capability.
5. Explicitly retain (and document) rich `Model` classes, typed `Command`/`Query` inputs and canonical contracts as the temporary MVC/SStack seam.

This avoids a high-risk rewrite to anemic DTOs while making “no Domain layer, namespace, file or production identifier” literally true.

---

## 2. Verified current state

Evidence gathered from `main` `58821de` on 2026-12-22.

### 2.1 Already migrated

- No `src/**/Domain` directories and no `namespace ...\Domain...` declarations.
- No `\Domain\` FQCN references in `src/` or `config/`. The only occurrences are forbidden-pattern literals in architecture tests that guard against reintroduction.
- No root `src/Shared`; only target MVC subfolders `src/Controller/Shared` and `src/Model/Shared` remain.
- No module `Application`/`Infrastructure`/`Presentation` trees: `Course`, `Enrollment`, `Identity`, `Organisation` and `Learning` now use `Model`, `Service`, `Repository`, `Security` and `Command` roots.
- No SStack imports; `src/Integration/SStack` remains an empty seam.

### 2.2 Remaining domain-derived surface

| Item | Evidence | Disposition in this plan |
|---|---|---|
| Rich models | `src/Model`: 16 entities, 19 value objects, 9 enums, 31 exceptions; e.g. `User::register()`, `Course::publishVersion()` own invariants | **Keep** under `Model`; document as the model layer, not a Domain layer |
| Typed inputs | 32 files under `src/Service/*/Command`, 5 under `src/Service/*/Query` | **Keep** class names and locations; rename-to-`Input` and flattening are out of scope |
| Contracts/adapters | 48 files under `src/Service/*/Contract`; 14 `*Adapter` classes overall | **Canonicalise** per §5.4; delete markers/duplicates |
| `DomainException` | `src/Support/Exception/DomainException.php`; extended by model exceptions; caught by HTTP factories/controllers; default code `ErrorCode::DOMAIN_VIOLATION` → problem type `domain-violation` / log code `domain_violation` | **Rename** to `ModelException`; rename error code and problem strings (§5.1) |
| `DomainUserAwareInterface` | `src/Security/DomainUserAwareInterface.php:12`, `domainUserId(): string`; implemented by `SecurityUser`; used by 4 controllers | **Rename** to `SecurityUserAwareInterface` / `securityUserId()` (§5.1) |
| Dead wrappers | `src/Support/Result/Result.php`, `Error.php` have **zero production references**; only `ResultTest` uses them. `ErrorCode` is used by support exceptions | **Delete** `Result`/`Error` + their tests; move `ErrorCode` out of the `Result` namespace (§5.2) |
| Stale guards | `tests/Architecture/ModuleBoundariesTest.php:30` scans `/Domain/`; `:60` scans `/Application/`; both pass vacuously. `NON_MODULE_ROOTS` still lists obsolete `Shared` | **Remove/consolidate** into `MvcDependencyRulesTest` (§5.3) |
| Historical docs | `docs/SPEC-001-v2.1.md`, extraction manifest, architecture migration map mention Domain | **Leave as historical**; current docs/manifest must not present them as current structure |

### 2.3 Duplicate contracts today

| Capability | Current definitions | Canonical owner proposed |
|---|---|---|
| Permission checking | `Identity`, `Course` (extends Identity), `Organisation` (extends Identity), `Enrollment` (duplicate) + adapters in Course/Organisation/Enrollment | `Service\Identity\Contract\PermissionCheckerInterface`, implemented by `Security\PermissionChecker` |
| User organisations | Identical interfaces in Identity, Course, Organisation + adapters in Identity/Course/Organisation | `Service\Organisation\Contract\UserOrganisationsInterface`, implemented by `Service\Organisation\UserOrganisationsAdapter` |
| User search | Identical interfaces in Identity and Course + Course adapter | `Service\Identity\Contract\UserSearchInterface`, implemented by `Service\Identity\UserSearch` |
| Learning progress | `Learning\LearningProgressInterface`; `Enrollment\LearningProgressInterface extends` it + adapter | `Service\Learning\Contract\LearningProgressInterface`, implemented by `Service\Learning\LearningProgress` |
| Lesson progress recording | `Learning\LessonProgressRecorderInterface`; `Enrollment\LessonProgressRecorderInterface extends` it + adapter | `Service\Learning\Contract\LessonProgressRecorderInterface`, implemented by `Service\Learning\LessonProgressRecorder` |
| Completion errors | `Learning\CompletionErrorsInterface` and `Enrollment\CompletionErrorsInterface` + Enrollment adapter | `Service\Learning` canonical contract/exceptions (see §5.4 audit step) |
| Progress status parsing | `Enrollment\ProgressStatusInterface extends Learning\ProgressInterface` + adapter | `Service\Learning\Contract\ProgressInterface`, implemented by `Service\Learning\Progress` |
| Membership | `Organisation\MembershipCheckerInterface` and `Enrollment\MembershipInterface` (identical signature) + Enrollment adapter | `Service\Organisation\Contract\MembershipCheckerInterface`, implemented by `Service\Organisation\MembershipChecker` |
| Required modules | `Learning\RequiredModulesInterface` + adapter; `Course\RequiredModulesProviderInterface` | Audit first; keep Learning as canonical unless Course's published-version view is genuinely different |

Retained as intentionally distinct: `HtmlSanitizerInterface`, `PasswordHasherInterface`, `CourseContentProviderInterface`/`EnrollmentCourseContentInterface` (different read models), repository interfaces with test doubles, and single-implementation support ports that are SStack seams.

---

## 3. Scope

### In scope

- Rename the two remaining production `Domain*` types and their members/error strings.
- Delete unused `Support\Result\Result` and `Support\Result\Error`; relocate `ErrorCode` to `Support\ErrorCode`.
- Remove stale DDD layer scans from `ModuleBoundariesTest`; merge any unique guard into `MvcDependencyRulesTest`.
- Collapse duplicate contract interfaces/adapters listed in §2.3 to one canonical interface per capability.
- Update DI aliases, tests/fakes, README/architecture/manifest/docs references.
- Add/extend architecture guards so the cleanup cannot regress.

### Out of scope

- No database schema, migration, table, column or ID change.
- No route path/name/method, form, Twig-structure, status-code or product-behaviour change — except the problem `type`/log `error_code` string rename in §5.1, which is called out as the sole visible string change.
- No flattening/anemic rewrite of `Model` entities/value objects; no behaviour moves out of models.
- No renaming of `*Command`/`*Query` classes to `*Input` and no replacement of typed inputs with scalars/arrays.
- No SStack adapter implementation, SStack imports or host-contract work.
- No rewrite of historical `SPEC-001-v2.1.md` or extraction documents.
- Tracked follow-ups remain separate: forked two-connection publish concurrency test, audit-rollback failure test, adapter deduplication beyond the canonicalisation in §5.4, ESPOKE/ISPOKE and identity-ownership decisions.

---

## 4. Target end state

```
src/
  Controller/        # Identity, Admin, Organisation, Course, Learning, Enrollment, Shared
  Service/           # Identity, Organisation, Course, Enrollment, Learning, Admin
    <Feature>/
      Command/       # retained typed inputs (no rename in this migration)
      Query/         # retained typed inputs
      Contract/      # canonical contracts only (§5.4)
      *Service.php
  Model/             # Entity/ValueObject/Enum/Exception subfolders retained
  Repository/        # interfaces + DBAL implementations
  Security/          # PermissionChecker, DomainUserAwareInterface renamed, Identity/*
  Support/
    Exception/       # ModelException, ApplicationException, typed HTTP exceptions
    ErrorCode.php    # moved out of Support\Result
    Http/, Messenger/, Audit/, Outbox/, Mail/, Storage/, Database/, Clock/, Identifier/, Correlation/
  Command/Identity/  # BootstrapPlatformAdminCommand
  Integration/SStack/ # remains empty
```

Acceptance greps (production code/config; architecture-test guard literals and historical docs excluded):

```bash
find src -iname '*domain*'                 # zero results
grep -rn '\\\\Domain\\\\|\\bDomain\\b' src config   # zero results (after renames)
grep -rn 'SovereignStack\\\\Lms\\\\Shared' src config tests  # zero results
grep -rn 'interface PermissionCheckerInterface' src  # exactly 1 definition
grep -rn 'interface UserOrganisationsInterface' src # exactly 1 definition
```

---

## 5. Workstreams

Each workstream is one reviewable PR. Before pushing the next PR, analyse and merge the previous eligible PR (existing project rule).

### WS1 — Naming cleanup (PR A)

**Rename map (exact):**

| Current | Target |
|---|---|
| `Support\Exception\DomainException` | `Support\Exception\ModelException` (`src/Support/Exception/ModelException.php`) |
| `ErrorCode::DOMAIN_VIOLATION` / `'domain_violation'` | `ErrorCode::MODEL_VIOLATION` / `'model_violation'` |
| Problem type `'domain-violation'` (factory) | `'model-violation'` |
| Log code `'domain_violation'` (listener) | `'model_violation'` |
| `Security\DomainUserAwareInterface` / `domainUserId()` | `Security\SecurityUserAwareInterface` / `securityUserId()` |

Steps:

1. Move/rename `DomainException.php` → `ModelException.php`; update class name, constructor default `ErrorCode::MODEL_VIOLATION`, all subclasses (`InvalidAccountStateException`, `TokenInvalidException`, `TokenExpiredException`, `InvalidCourseContentException`, `CourseNotEditableException`, `InvalidCourseTransitionException`, `CourseNotPublishedException`, `InvalidEnrollmentTransitionException`), catch sites in `ProblemDetailsFactory`, `ProblemResponseListener`, `CourseController`, `EnrollmentController`, and tests.
2. Rename `ErrorCode::DOMAIN_VIOLATION` and its backing values in `ProblemDetailsFactory` (`domain-violation`) and `ProblemResponseListener` (`domain_violation`); update `ExceptionTest`/`ResultTest` expectations. Treat the string change as the only visible API/logging change; call it out in the PR body.
3. Rename `DomainUserAwareInterface` → `SecurityUserAwareInterface` and `domainUserId()` → `securityUserId()` in the interface, `SecurityUser`, and the four controllers (`Course`, `Enrollment`, `Learning/LearnerCourse`, `Organisation`); update docs that reference it.
4. Run grep gates: no `*Domain*` files in `src`, no `DomainException|DomainUserAware|domainUserId|DOMAIN_VIOLATION|domain_violation|domain-violation` in `src`/`config`.
5. Validate: autoload dump, container lint, unit/architecture, integration, functional, PHPStan, CS Fixer.

### WS2 — Dead result wrappers (same PR as WS1 if clean, otherwise separate)

1. Delete `src/Support/Result/Result.php` and `src/Support/Result/Error.php` plus `tests/Unit/Support/Result/ResultTest.php` after confirming zero production references (`grep -rn "Support\\\\Result\\\\\(Result\|Error\)"` outside tests).
2. Move `ErrorCode` from `Support\Result\ErrorCode` to `src/Support/ErrorCode.php` (`SovereignStack\Lms\Support\ErrorCode`); update exception classes and tests. If the move proves disproportionate during implementation, keep `Support\Result\ErrorCode` and document it as the retained error-code enum; do not keep the dead `Result`/`Error` classes either way.
3. Validate exceptions and problem responses still pass (`ExceptionTest`, functional error flows).

### WS3 — Stale architecture guards (same PR as WS1/WS2 if clean)

1. In `MvcDependencyRulesTest`, add `SovereignStack\Internal` to the forbidden DGLab/SStack import list (currently `ModuleBoundariesTest::testDgLabNamespacesAreNotUsed` is the only place checking it; `MvcDependencyRulesTest` checks `SStack\Core\Hub\Bridge`).
2. Delete `tests/Architecture/ModuleBoundariesTest.php` after confirming its remaining checks are covered:
   - Domain/Application layer scans are vacuous (paths do not exist) → delete.
   - DGLab-namespace and ORM checks → ported/superseded by `MvcDependencyRulesTest`.
   - Module-contract scan is vacuous because every root is in `NON_MODULE_ROOTS` → delete; cross-feature rules are now `MvcDependencyRulesTest` + explicit service dependencies.
3. Keep the guard literals that intentionally name forbidden paths (`Domain`, `Application`, etc.) — they are test assertions, not production artefacts. Acceptance greps in §4 exclude `tests/Architecture` guard strings and historical docs.
4. If deletion is judged too broad during review, the fallback is to delete only the two vacuous layer tests and remove `Shared` from `NON_MODULE_ROOTS`; record the decision in the PR.

### WS4 — Canonical contracts (PRs B–D, one capability group per PR)

General transformation for every capability below: pick the canonical owner, repoint consumers to it, delete marker/duplicate interfaces and now-unused adapters, collapse DI aliases to one, update fakes/tests, then grep for exactly one `interface <Name>` definition under `src`.

| PR | Capability | Canonical | Delete | Repoint |
|---|---|---|---|---|
| B1 | Permission checking | `Service\Identity\Contract\PermissionCheckerInterface` (impl `Security\PermissionChecker`) | Course + Organisation marker interfaces/adapters; Enrollment duplicate + adapter | `CourseAccessPolicy`, `OrganisationService`, `EnrollmentAccessPolicy`; one `services.yaml` alias |
| B2 | User organisations + user search | Organisations: `Service\Organisation\Contract\UserOrganisationsInterface`; Search: `Service\Identity\Contract\UserSearchInterface` | Identity/Course `UserOrganisations*`; Course `UserSearch*` | `AdminService`, `CourseAuthoringService`; update `FakeUserOrganisations` to the Organisation contract |
| C | Learning progress/recording | `Service\Learning\Contract\LearningProgressInterface`, `LessonProgressRecorderInterface`, `ProgressInterface` | Enrollment marker interfaces + `LearningProgressAdapter`, `LessonProgressRecorderAdapter`, `ProgressStatusAdapter` | `EnrollmentService`, `LearningService` inject Learning contracts/concrete `Service\Learning\LearningProgress`/`Progress` |
| C | Completion errors | Single canonical contract + exceptions in `Service\Learning\Contract` (audit adapter first) | Enrollment duplicate interface/adapter if pure mapping | `LearningService` throws canonical exceptions directly |
| C | Membership | `Service\Organisation\Contract\MembershipCheckerInterface` | Enrollment `MembershipInterface` + `MembershipCheckerAdapter` | `EnrollmentService` |
| C | Required modules | Audit Course vs Learning shapes first; keep Learning canonical unless Course read-model differs | Course duplicate only if signatures/semantics match | Publishing/completion consumers per audit result |

Implementation rules for WS4:

- Audit each duplicate's signature and adapter body before deleting; if semantics differ, keep a documented distinct contract and record why in the PR (do not force a merge).
- Prefer deleting marker interfaces (`extends` with no members) and pass-through adapters; retain an adapter only for a real test seam, module boundary or future SStack seam.
- Update `config/services.yaml` aliases in the same PR; run container lint plus architecture tests before functional tests.
- Update test fakes in the same PR (`FakePermissionChecker`, `FakeUserOrganisations`, enrollment/learning fakes).

### WS5 — Explicit retention (no code change)

Document in `docs/SSTACK-MVC-SERVICE-MANIFEST.md` and the architecture status note:

- `Model/<Feature>/{Entity,ValueObject,Enum,Exception}` subfolders and rich model behaviour are retained intentionally; “Model” is the MVC model layer, not a Domain layer.
- `Service/<Feature>/Command|Query` typed inputs are retained; renaming to `*Input` or flattening is deferred/out of scope.
- Repository interfaces with test doubles and the contracts retained after WS4 are the SStack/test seam.

### WS6 — Docs and final verification

1. Update `README.md` status, `docs/SHARED-INFRASTRUCTURE.md` (paths already `Support\*`; fix any remaining `Shared` wording), `docs/COURSE-CONTENT.md` (`DomainUserAwareInterface`, contract path), `docs/ENROLLMENT-LEARNING.md`, `docs/IDENTITY-ORGANISATION.md`, `docs/SSTACK-MVC-SERVICE-MANIFEST.md`, `docs/TEMPORARY-MVC-MIGRATION-ARCHITECTURE.md` status notes, and `docs/MVC-MIGRATION-TODO.md`.
2. Leave historical `SPEC-001-v2.1.md`/extraction docs unchanged; add a one-line note in the manifest that historical documents retain original terminology.
3. Final gates: route parity, no-legacy-tree guards, no-SStack-import guard, full unit/architecture/integration/functional suites, PHPStan max, CS Fixer, container/YAML lint, Composer audit; CI MySQL 8.4 + MariaDB 12.3.

---

## 6. PR sequence

| PR | Title (suggested) | Scope | Gate before next PR |
|---|---|---|---|
| A | `refactor: remove remaining domain naming and dead wrappers` | WS1 + WS2 + WS3 | All suites green; problem-type rename called out |
| B | `refactor: canonicalise permission, organisation and search contracts` | WS4 B1–B2 | Container lint + DI wiring test green |
| C | `refactor: canonicalise learning and enrollment contracts` | WS4 C | Progress/completion suites green |
| D | `docs: complete domain migration cleanup` | WS5/WS6 docs + final guards | Full CI matrix green; manifest matches code |

---

## 7. Risks and mitigations

| Risk | Mitigation |
|---|---|
| Problem type/log string rename (`domain-violation` → `model-violation`, `domain_violation` → `model_violation`) breaks clients/tests matching on it | Isolate in PR A; grep tests/docs; call out in PR body; accept as the sole intentional string change |
| Contract dedupe changes dependency direction (e.g. Identity/Course → Organisation contract) | Canonical-owner table (§2.3/WS4); container lint; architecture tests; keep adapters where a real seam is lost |
| Deleting marker interfaces breaks test fakes/type hints | Update fakes in same PR; run unit suite before integration |
| `ModuleBoundariesTest` deletion removes a unique guard | Port the `Internal` forbidden import into `MvcDependencyRulesTest` first; keep no-regression greps |
| `Result`/`Error` deletion hits a hidden production reference | Pre-flight grep must show zero production hits; stop and retain if any appear |
| Scope creep into model/command redesign | WS5 explicitly freezes model behaviour and command/query naming for this migration |

---

## 8. Definition of done

- [ ] No `*Domain*` files, `Domain` namespaces or production `Domain` identifiers remain (`DomainException`, `DomainUserAwareInterface`, `domainUserId`, `DOMAIN_VIOLATION` gone from `src`/`config`).
- [ ] `Support\Result\Result` and `Support\Result\Error` deleted; `ErrorCode` retained (moved or documented) with all exception/problem behaviour intact.
- [ ] Stale vacuous DDD layer tests removed; equivalent no-DGLab/no-ORM/no-legacy-tree guards live in `MvcDependencyRulesTest`.
- [ ] Exactly one definition remains for each canonicalised contract in scope (§5.4); marker/duplicate interfaces and pass-through adapters deleted.
- [ ] No schema, route, Twig-structure or product-behaviour change (except the documented problem-string rename).
- [ ] Unit, architecture, integration and functional suites pass locally; CI green on MySQL 8.4 and MariaDB 12.3.
- [ ] README/docs/tracker/manifest describe the final state; historical documents are labelled by the manifest as historical.

---

## Appendix A — Rename map

| From | To |
|---|---|
| `Support\Exception\DomainException` | `Support\Exception\ModelException` |
| `ErrorCode::DOMAIN_VIOLATION` (`domain_violation`) | `ErrorCode::MODEL_VIOLATION` (`model_violation`) |
| Problem type `domain-violation` | `model-violation` |
| `Security\DomainUserAwareInterface::domainUserId()` | `Security\SecurityUserAwareInterface::securityUserId()` |
| `Support\Result\Result`, `Support\Result\Error` | Deleted (unused in production) |
| `Support\Result\ErrorCode` | `Support\ErrorCode` (recommended; fallback: keep namespace, delete siblings) |

## Appendix B — Contract canonicalisation matrix

See §2.3 for the current duplicates and §5.4 (WS4) for the per-capability implementation steps. Retained distinct contracts: `HtmlSanitizerInterface`, `PasswordHasherInterface`, course/enrollment read models (`CourseContentProviderInterface` vs `EnrollmentCourseContentInterface`), and repository interfaces with test doubles.
