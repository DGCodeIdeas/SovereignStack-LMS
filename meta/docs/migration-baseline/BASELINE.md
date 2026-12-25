# MVC Migration — Phase 0 Baseline

**Captured:** 2026-12-13 · **Updated:** 2026-12-14 (PR #11 merged)
**Architecture:** [`../TEMPORARY-MVC-MIGRATION-ARCHITECTURE.md`](../TEMPORARY-MVC-MIGRATION-ARCHITECTURE.md) (SS-LMS-ARCH-MVC-002 v2.0)
**Tracker:** [`../MVC-MIGRATION-TODO.md`](../MVC-MIGRATION-TODO.md)

---

## 1. Git baseline

| Item | Value |
|---|---|
| Committed `main` / `HEAD` | `5b7748cb6b80c528fa0c6383b534826ac4d95671` (2026-12-14) |
| Commit meaning | Merge of PR #12 (`docs: add temporary MVC migration architecture and baseline`) |
| Pre-admin baseline | `148d3e4215d76e07a9cdd77a8410bce1d7a6d5ee` (2026-11-21, merge of PR #10) |
| Committed branch | `main` |
| Admin closure work | PR #11, head `69f2d20`; merged as `c8cd087` |
| Docs/baseline work | PR #12, head `3dcc506`; merged as `5b7748c` |
| Migration baseline tag | `mvc-baseline-2026-12-13` → `5b7748c` (annotated tag, pushed) |
| Working tree after baseline | Clean; Phase 1 work starts on `refactor/mvc-skeleton` |

The migration starts from tagged clean `main` at `5b7748c`.

## 2. Environment

| Item | Value |
|---|---|
| PHP | 8.4.27 |
| Symfony | 7.4.27 (7.4.23 at `148d3e4`; patched in PRs #11 and #15) |
| Twig | 3.32.1 (patched in PRs #11 and #27) |
| Doctrine DBAL | 4.5.1 |
| PHPUnit | 11.5.58 |
| Local database | MariaDB 11.8.6 (Ubuntu package) |
| Target databases | MySQL 8.4 and MariaDB 12.3 (CI matrix) |
| ORM | Absent by design and CI guard |
| Mailer | `null://null` in committed env files; local Mailpit available for manual auth-flow testing |

Local MariaDB 11.8.6 is a smoke environment only. CI MySQL 8.4 and MariaDB 12.3 remain authoritative.

## 3. Code and artifact inventory

| Metric | Value |
|---|---:|
| PHP files in `src/` | 313 |
| Lines in `src/` | 16,488 |
| Feature modules | Identity, Organisation, Course, Enrollment, Learning, Shared (+ empty `Administration`) |
| Controllers | 16 |
| Controller LOC | 2,141 |
| Route attributes | 50 |
| Named routes | 49 |
| Commands | 32 |
| Handlers | 38 |
| Queries | 6 |
| Domain repository interfaces | 17 |
| DBAL repository implementations | 17 |
| Entities | 16 |
| Value objects | 19 |
| Enums | 8 |
| Twig templates | 19 |
| Tests | 95 files (59 unit, 26 integration, 8 functional, 2 architecture) |
| Test doubles | 14 shared fakes + 17 module-local test doubles (10 repository doubles) |
| Migrations | 5 |
| Tables | 26 |

### Tables

`audit_events`, `course_categories`, `course_category_assignments`, `course_completions`, `course_instructors`, `course_modules`, `courses`, `course_versions`, `enrollments`, `lesson_contents`, `lesson_progress`, `lessons`, `messenger_messages`, `messenger_prototype_events`, `messenger_prototype_failures`, `module_progress`, `organisation_memberships`, `organisations`, `outbox_messages`, `permissions`, `role_permissions`, `roles`, `user_profiles`, `user_roles`, `users`, `user_tokens`.

### Migrations

1. `Version20261114000000.php`
2. `Version20261120000000.php`
3. `Version20261125000000.php`
4. `Version20261201000000.php`
5. `Version20261215000000.php`

No migration is added by the MVC refactor.

## 4. Route baseline

The full 49-route parity inventory is in [`routes.csv`](routes.csv), with current controller, target controller, method, path and route name. Every route must remain reachable with the same path, method and name through Phase 7.

## 5. Test evidence

### 5.1 Unit and architecture

Command:

```bash
vendor/bin/phpunit --testsuite unit,architecture --no-coverage
```

Result: **386 tests, 2,526 assertions** — OK, with 61 PHPUnit deprecations. PHPUnit 11.5.58, PHP 8.4.27.

### 5.2 Integration and functional

Command:

```bash
DATABASE_URL="mysql://DBOps:DBOpsPass@127.0.0.1:3306/lms_test?charset=utf8mb4" \
  vendor/bin/phpunit --testsuite integration,functional --no-coverage
```

Result: **218 tests, 3,189 assertions** — OK, with 34 PHPUnit deprecations on local MariaDB 11.8.6.

Notes:

- `.env.test` uses `root` over TCP; local MariaDB uses unix-socket authentication for root and rejects that. The `DATABASE_URL` override to the local DBOps account is required for local runs only.
- The first full run produced one transient `ConnectionLost` (`MySQL server has gone away`) inside the forked `AdminHandlerConcurrencyTest`. The test passed in isolation (1 test / 9 assertions) and the full suite passed on rerun. CI should be watched for flakiness.

### 5.3 Targeted admin evidence

| Suite | Result |
|---|---|
| `AdminOperationsTest` | 15 tests / 654 assertions |
| `AdminHandlerConcurrencyTest` | 1 test / 9 assertions |
| Targeted admin unit tests | 25 tests / 66 assertions |

### 5.4 Static checks

| Check | Result |
|---|---|
| `composer static-analysis` (PHPStan level max) | No errors |
| `composer cs-check` | 0 of 455 files to fix |

## 6. CI and repository baseline

### SovereignStack-LMS

- 60 commits at `main`.
- 1 open PR (#1) and 9 closed/merged PRs (#2–#10) at the pre-PR-#11 snapshot.
- 1 CI workflow.
- 79 Actions runs; run #79 succeeded on 2026-11-21.
- CI covers Composer validation/audit, DBAL-only guard, CS Fixer, PHPStan max, unit/architecture suites, YAML/container lint, and integration/functional suites on MySQL 8.4 + MariaDB 12.3.

### DGLab

- Extraction baseline `543329ed84a2148308e0cc455ac7e2fe27cf35f4` (2026-11-14).
- Main `ec8d06590a1e725d4dd48b7504a01d56b0143cc2` (2026-11-24, README-only update).
- 572 commits; 0 open / 379 closed PRs; 9 workflow files; 3,509 Actions runs.
- 355 PHP files (including component tests) across Core/Hub/Bridge/Spokes/Products/app; 96 test files.
- LMS spoke at baseline: 44 PHP files, 7 test files, migrations 001–009, 14 wired API routes. Progress persistence, application service and HTTP controller exist; the README claim that they are absent is stale.

### SStack

- Main `bce2f4364a31074f19357745d8e695be5e2fec0a` (2026-11-14); one commit; no framework code merged.
- 7 PRs: PR #1 closed unmerged; PRs #2–#7 open; 16 Actions runs.
- CORE-10 implementation only in open PR #3: 99 tests / 131 assertions at PHPStan level 8, 34 errors at level max + bleedingEdge, 3 reproduced TOML parser defects.
- Application Host exists only as proposals in PR #6/#7. OD-021 is approved via directive but not recorded in the repository.
- Namespace root is inconsistent between PR #1 (`SovereignStack\SStack\Core\...`) and PR #3 (`SovereignStack\Core\...`).

## 7. Reproduce the baseline

```bash
# Committed baseline
git rev-parse HEAD

# Source metrics
find src -name '*.php' | wc -l
find src -name '*.php' -print0 | xargs -0 cat | wc -l

# Test suites
vendor/bin/phpunit --testsuite unit,architecture --no-coverage
DATABASE_URL="mysql://DBOps:DBOpsPass@127.0.0.1:3306/lms_test?charset=utf8mb4" \
  vendor/bin/phpunit --testsuite integration,functional --no-coverage

# Static checks
composer static-analysis
composer cs-check

# Route inventory
# See routes.csv; regenerate from #[Route] attributes after any route change.
```

## 8. Freeze status

| Gate | Status |
|---|---|
| Clean `main` | Reached: PRs #11 and #12 merged; `main` = `5b7748c` |
| Baseline tag | Created and pushed: `mvc-baseline-2026-12-13` → `5b7748c` |
| Local unit/architecture | Pass |
| Local integration/functional | Pass (MariaDB 11.8.6) |
| CI MySQL 8.4 + MariaDB 12.3 | Baseline run #79 pass; PR #11 and #12 checks pass after the security lockfile update |
| README status correction | Updated in the Phase 1 PR |
| Owner approval of MVC-00 | Received on 2026-12-14 (instruction to proceed) |

Phase 0 is complete. The next phase is the MVC skeleton and the first feature slice (shared support and correctness fixes).
