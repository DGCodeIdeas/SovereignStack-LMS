# Move Application Code from `src/` to Project Root + Relocate Docs/Scripts to `meta/`

| Field | Value |
|---|---|
| Document ID | SS-LMS-PATH-001 |
| Version | 1.0 — implementation-ready plan |
| Date | 2026-12-24 |
| Baseline | `main` at `201dbd3986b53eeb9acaaec0968e0993c9206a74` (merge of PR #42) |
| Status | Implemented — R1 merged in PR #43; R2 (`docs/` + `scripts/` → `meta/`) verified for PR #44 |
| Related docs | `README.md`, `meta/docs/PRODUCTION-READINESS-PLAN.md`, `meta/docs/MATERIAL-DESIGN-UI-UX-MIGRATION.md`, `meta/docs/SSTACK-MVC-SERVICE-MANIFEST.md`, `meta/docs/HYBRID-SPA-ARCHITECTURE-PLAN.md` |

## 1. Decisions and scope

Confirmed with the owner:

1. **Move application PHP directories out of `src/` to the project root** and remove `src/`.
2. **New specialized folder `meta/` contains only `docs/` and `scripts/`:**
   - `docs/` → `meta/docs/`
   - `scripts/` → `meta/scripts/`
3. **Preserve every PHP namespace and class name** (`SovereignStack\Lms\...`) and update only filesystem/autoload/DI/route/tooling mappings.
4. **Keep platform/runtime/tooling files at root** where Symfony, Composer, GitHub or Kilo expect them (listed in §2.2).
5. **No schema, route name/path, HTTP, security, UI or product behaviour changes.** All 49 routes remain identical (`RouteParityTest`); existing tests must stay green.

### Target root layout

```text
/ (project root)
├── Controller/
├── Model/
├── Repository/
├── Security/
├── Service/
├── Support/
├── Command/
├── Form/                         # currently only .gitkeep
├── Integration/SStack/           # seam marker .gitkeep
├── Kernel.php
├── bin/
├── config/
├── migrations/
├── public/
├── templates/
├── tests/
├── var/                          # runtime cache/logs (ignored)
├── vendor/                       # Composer (ignored)
├── meta/
│   ├── README.md                 # new short pointer/index for meta contents
│   ├── docs/                     # moved from /docs
│   └── scripts/                  # moved from /scripts (lms-server + templates)
├── .github/                      # stays root (GitHub Actions discovery)
├── .kilo/                        # stays root (Kilo discovery)
├── kilo.json                     # stays root (Kilo project config)
├── .env / .env.local / .env.test # stays root (Symfony Dotenv boot)
├── .gitignore
├── composer.json / composer.lock
├── README.md / LICENSE
├── phpstan.neon
├── phpunit.xml.dist
└── .php-cs-fixer.php
```

### 1.1 Out of scope / explicitly not moved

- `.github/` (GitHub only reads workflows at repo-root `.github/workflows`).
- `.kilo/`, `kilo.json` (Kilo discovers project `.kilo/` and root `kilo.json`; `kilo.json` relative plugin/MCP paths point at `.kilo/`).
- `bin/`, `config/`, `migrations/`, `public/`, `templates/`, `tests/`, `var/`, `vendor/`.
- `composer.json`, `composer.lock`, `.env*`, `.gitignore`, `README.md`, `LICENSE`.
- `phpstan.neon`, `phpunit.xml.dist`, `.php-cs-fixer.php` (keep root default discovery; chosen `meta/docs + meta/scripts only`).
- Generated ignored caches `.phpunit.cache/`, `.php-cs-fixer.cache/`, `var/` content: clean/recreate locally, never commit/move.
- `tests/` stays root (test code, not clutter; standard PHPUnit/Composer autoload-dev).

## 2. Current coupling inventory (verified on `main`)

### 2.1 `src/` contents to move

| Current path | Target path |
|---|---|
| `src/Controller/` | `Controller/` |
| `src/Model/` | `Model/` |
| `src/Repository/` | `Repository/` |
| `src/Security/` | `Security/` |
| `src/Service/` | `Service/` |
| `src/Support/` | `Support/` |
| `src/Command/` | `Command/` |
| `src/Form/` (contains `.gitkeep`) | `Form/` |
| `src/Integration/SStack/` (contains `.gitkeep`) | `Integration/SStack/` |
| `src/Kernel.php` | `Kernel.php` |
| `src/Tests/` (empty) | remove (do not recreate) |

### 2.2 Root items that remain (platform constraints)

- Symfony runtime: `bin/`, `config/`, `migrations/`, `public/`, `templates/`, `tests/`, `var/`, `vendor/`, `.env*`.
- Composer/GitHub: `composer.json`, `composer.lock`, `.github/workflows/ci.yml`, `.gitignore`, `README.md`, `LICENSE`.
- Kilo tooling: `.kilo/`, `kilo.json`.
- Tool configs: `phpstan.neon`, `phpunit.xml.dist`, `.php-cs-fixer.php` (kept root so existing CLI/CI/IDE defaults remain valid).

### 2.3 Files/directories that must be updated (path couplings)

| File | Coupling today | Required change |
|---|---|---|
| `composer.json` | `autoload.psr-4`: `SovereignStack\Lms\` → `src/`; `Migrations\` → `migrations/`; dev Tests → `tests/` | Split into per-root-directory PSR-4 mappings + `classmap: ["Kernel.php"]`; keep Migrations and Tests unchanged |
| `config/services.php` | single `'SovereignStack\Lms\\' => ['resource' => '../src/', 'exclude' => ../src/...]` | Register each code root explicitly; update Support excludes; do not register `Model`, empty `Form`, empty `Integration`, or `Kernel.php` as services |
| `config/routes.php` | 7 × `../src/Controller/<Feature>/` | 7 × `../Controller/<Feature>/` (route names/namespaces unchanged) |
| `phpunit.xml.dist` | `<source><include><directory>src</directory>` | Include every root code directory + `<file>Kernel.php</file>`; keep `KERNEL_CLASS` and test suites unchanged |
| `phpstan.neon` | `paths: - src` (plus tests/migrations) | List each root code directory + `Kernel.php` + `tests` + `migrations`; verify Symfony extension finds Kernel via classmap |
| `.php-cs-fixer.php` | Finder `in(__DIR__.'/src')` (plus tests/migrations/config) | Include root code dirs + `tests`, `migrations`, `config`, and root `Kernel.php` (via Finder append/explicit path); exclude `var`/`vendor` |
| `tests/Architecture/MvcDependencyRulesTest.php` | Many `self::root().'/src/...'` paths (`TARGET_DIRECTORIES`, legacy list, template scan, production scans, forbidden patterns) | Replace `root().'/src/'.$dir` with `root().'/'.$dir`; scan all root code dirs + Kernel; add explicit `assertDirectoryDoesNotExist(root().'/src')`; retain legacy-tree assertions at root |
| `tests/Architecture/AuditTransactionRulesTest.php` | `Finder::in(self::root().'/src/Service')` | `Finder::in(self::root().'/Service')`; existing `/Learning/LessonProgressRecorder.php` suffix skip still valid |
| `tests/Integration/RouteParityTest.php` | `dirname(__DIR__, 2).'/docs/migration-baseline/routes.csv'` | `meta/docs/migration-baseline/routes.csv` (in R2 after docs move) |
| `scripts/lms-server` | `APP_ROOT="$(dirname "${BASH_SOURCE[0]}")/.."`; template paths `${APP_ROOT}/scripts/...` | After move to `meta/scripts/lms-server`: `APP_ROOT="$(dirname "${BASH_SOURCE[0]}")/../.."`; template paths `${APP_ROOT}/meta/scripts/apache/...` and `${APP_ROOT}/meta/scripts/systemd/...`; `.env.local` stays `${APP_ROOT}/.env.local` |
| `scripts/apache/httpd.conf.template` | comment "Rendered by scripts/lms-server"; `DocumentRoot "__APP_ROOT__/public"` | Update comment to `meta/scripts/lms-server`; keep DocumentRoot `__APP_ROOT__/public` unchanged |
| `scripts/systemd/sovereignstack-lms.service.template` | `Documentation=file://__APP_ROOT__/docs/LOCAL-SERVER.md` | `file://__APP_ROOT__/meta/docs/LOCAL-SERVER.md`; WorkingDirectory/ConditionPathExists stay root |
| `README.md` | ~15 links `docs/...`; status says PRs #2–#41 | Repoint links to `meta/docs/...`; update current state with relocation and PR #43/#44 |
| `docs/LOCAL-SERVER.md` | `./scripts/lms-server` commands | `./meta/scripts/lms-server` (all occurrences); note refresh installed unit after move (`meta/scripts/lms-server enable`) |
| Current architecture/status docs | absolute `src/...` and `docs/...` path references | Update current docs to root code paths and `meta/docs`; leave historical snapshots' captured facts and mark them pre-relocation if needed |
| `tests/Architecture/ConfigFormatTest.php` | root YAML scan excludes `vendor`, `var`, `node_modules`; expects only `.github/workflows/ci.yml` | No code change expected; verify `meta/docs`/`meta/scripts` contain no YAML and test still passes |
| `.github/workflows/ci.yml` | no `src` path references; CLI tools/configs stay root | No change expected; verify CI commands discover root configs and composer autoload |
| `bin/console`, `public/index.php`, `src`-free | Use `vendor/autoload_runtime.php` + `Kernel` class | No change; Kernel classmap keeps autoload working |
| `config/packages/twig.php`, `doctrine_migrations.php` | `%kernel.project_dir%/templates`, migrations | No change |

## 3. Detailed implementation

### 3.1 Composer autoload (exact shape)

```json
"autoload": {
    "psr-4": {
        "SovereignStack\\Lms\\Command\\": "Command/",
        "SovereignStack\\Lms\\Controller\\": "Controller/",
        "SovereignStack\\Lms\\Form\\": "Form/",
        "SovereignStack\\Lms\\Integration\\": "Integration/",
        "SovereignStack\\Lms\\Migrations\\": "migrations/",
        "SovereignStack\\Lms\\Model\\": "Model/",
        "SovereignStack\\Lms\\Repository\\": "Repository/",
        "SovereignStack\\Lms\\Security\\": "Security/",
        "SovereignStack\\Lms\\Service\\": "Service/",
        "SovereignStack\\Lms\\Support\\": "Support/"
    },
    "classmap": [
        "Kernel.php"
    ]
}
```

- Keep `autoload-dev` unchanged (`"SovereignStack\\Lms\\Tests\\": "tests/"`).
- **Do not** map `"SovereignStack\\Lms\\": "./"`: Composer's optimized classmap would scan the project root (including `vendor/`, `var/`, `docs/`, `tests/`, `meta/`) and risks collisions/performance.
- `SovereignStack\Lms\Kernel` resolves through `classmap` for root `Kernel.php`.
- Run `composer dump-autoload --optimize` and verify `vendor/composer/autoload_psr4.php` + `autoload_classmap.php` contain the new mappings and no `src/` entries.

### 3.2 Symfony DI resource registration (`config/services.php`)

Replace the single `'SovereignStack\Lms\\' => ['resource' => '../src/', 'exclude' => [...]]` block with per-root blocks. Mandatory:

- Register non-data/non-empty roots:
  - `SovereignStack\Lms\Controller\\` → `../Controller/`
  - `SovereignStack\Lms\Command\\` → `../Command/`
  - `SovereignStack\Lms\Repository\\` → `../Repository/`
  - `SovereignStack\Lms\Security\\` → `../Security/`
  - `SovereignStack\Lms\Service\\` → `../Service/`
  - `SovereignStack\Lms\Support\\` → `../Support/` with updated excludes:
    - `../Support/Config/`
    - `../Support/Exception/`
    - `../Support/Messenger/Message/`
    - `../Support/Audit/AuditLoggerInterface.php`
    - `../Support/Clock/ClockInterface.php`
    - `../Support/Database/TransactionManagerInterface.php`
    - `../Support/Identifier/TokenGeneratorInterface.php`
    - `../Support/Identifier/UuidGeneratorInterface.php`
    - `../Support/Mail/AccountMailerInterface.php`
    - `../Support/Outbox/OutboxWriterInterface.php`
    - `../Support/Storage/FileStorageInterface.php`
    - (drop obsolete `../Support/Result/` and `Kernel.php` exclude)
- Do **not** register:
  - `Model/` (plain records/enums/VOs/entities/exceptions; currently excluded).
  - `Form/` (empty until populated; add block later if form types are introduced) or omit; verify container.
  - `Integration/` (empty seam; add only when the SStack adapter is implemented).
  - `Kernel.php` (no service).
- Keep all existing aliases/arguments/parameters unchanged; their FQCNs are unchanged.
- Run `php bin/console lint:container --env=test` and `--env=dev`; if any service from `Form`/`Integration` is expected later, add its block when the first class lands.

### 3.3 Routing (`config/routes.php`)

Replace each `../src/Controller/<Feature>/` path with `../Controller/<Feature>/` for:
`shared_controllers`, `identity_controllers`, `admin_controllers`, `organisation_controllers`, `course_controllers`, `learning_controllers`, `enrollment_controllers`. Namespaces/types stay unchanged. Verify `debug:router` = 49 `app_*` routes and `RouteParityTest` passes.

### 3.4 Tooling paths

- `phpunit.xml.dist`: replace `<directory>src</directory>` with directories:
  `Controller`, `Model`, `Repository`, `Security`, `Service`, `Support`, `Command`, `Form`, `Integration`, plus `<file>Kernel.php</file>`; keep `<source>` and suites/tests paths. (If PHPUnit rejects an empty `<file>`? `Kernel.php` exists at root; empty dirs are valid; verify.)
- `phpstan.neon`: paths = each root code dir (`Controller`, `Model`, `Repository`, `Security`, `Service`, `Support`, `Command`, `Form`, `Integration`), `Kernel.php`, `tests`, `migrations`; exclude vendor; confirm `vendor/bin/phpstan analyse` still resolves Kernel through Composer classmap and `phpstan-symfony`; if kernel discovery warns, add explicit `symfony` console loader/container path rather than moving Kernel back.
- `.php-cs-fixer.php`: Finder `in([...])` over all root code directories + `tests`, `migrations`, `config`, plus append `Kernel.php`; keep `notName('reference.php')`/exclude rules; verify `composer cs-check` reports Kernel.php included.
- `scripts/lms-server`: update `APP_ROOT` to `../..` and template paths to `${APP_ROOT}/meta/scripts/...`; keep `.env.local` root check, `DocumentRoot __APP_ROOT__/public`, systemd WorkingDirectory root. Update `scripts/apache/httpd.conf.template` comment and `scripts/systemd/...` Documentation path to `meta/docs/LOCAL-SERVER.md`. Run `bash -n` and `./meta/scripts/lms-server doctor` (from root or arbitrary CWD) if safe; `enable` requires pkexec and is documented as user step to refresh installed unit Documentation path.
- `config/services.php`/`config/routes.php`/`config/app.toml` remain at root; `config/routes/test/problem_probe.php` remains path loaded by MicroKernelTrait; verify `ConfigFormatTest`.

### 3.5 Architecture tests & relocation guards

Update `MvcDependencyRulesTest`:
- `TARGET_DIRECTORIES` checks `root().'/'.$directory` (not `/src/`).
- Legacy layer guard checks `root().'/Domain'`, `/Application`, `/Infrastructure`, `/Presentation` absent; add `assertDirectoryDoesNotExist(root().'/src')`.
- `testLegacyLayerTreesAreGone` checks each old relative path at project root (e.g., `Course/Application`, `Identity/Domain`, `Shared`, etc.) and `src` absent.
- Template render scan uses `root().'/Controller'`.
- Production code scans (`testNoDomainArtefactsRemainInProductionCode`, `testNoSStackOrDglabNamespacesAreImported`, `testDoctrineOrmIsAbsent`, `testCanonicalContractsHaveSingleDefinitions`, `assertNoForbiddenPatterns`) use a single `productionFiles()` helper over root code dirs + `Kernel.php` (never `tests/`, `config/`, `vendor/`, `meta/`).
- `assertNoForbiddenPatterns` path = `root().'/'.$directory`.

`AuditTransactionRulesTest`: Finder `root().'/Service'` (skip `/Learning/LessonProgressRecorder.php` remains).

Add `tests/Architecture/ProjectLayoutTest.php` (relocation guard):
- `src/` must not exist; assert `meta/docs`, `meta/scripts`, root `Kernel.php` and all app root directories exist; assert `Form`, `Integration/SStack` markers exist; assert root `docs/` and root `scripts/` do not exist.
- Assert `composer.json` autoload has per-root PSR-4 entries and `classmap` includes `Kernel.php`, and no `"SovereignStack\\Lms\\"` root mapping.
- Assert no `src/` path appears in `composer.json`, `config/services.php`, `config/routes.php`, `phpunit.xml.dist`, `phpstan.neon`, `.php-cs-fixer.php` (guard against regression).

## 4. Migration execution sequence (PRs)

### PR R0 — Baseline and preflight (optional combined into R1)
- Confirm clean working tree; record `git rev-parse HEAD` and last green CI run.
- Capture current local test baseline: unit+architecture 411/4,914; integration 149/908; functional 68/2,588 (or current counts from `phpunit`); route count 49.
- Inventory `grep -rnE 'src/|docs/|scripts/'` across `src`, `config`, `tests`, `scripts`, `composer.json`, tool configs, `.github`, `README.md`, `docs` (record in PR description; historical docs excluded from edits).

### PR R1 — Move application code out of `src/` to project root
Steps (single atomic PR; app must boot at every commit):
1. Create branch `refactor/move-app-to-root`.
2. `git mv`:
   ```bash
   for d in Controller Model Repository Security Service Support Command Form Integration; do
     git mv "src/$d" "$d"
   done
   git mv src/Kernel.php Kernel.php
   # remove empty src/Tests if present; remove empty src after verifying
   find src -type d -empty -delete 2>/dev/null || true
   ```
   (Do not `git mv src` wholesale because `src/Tests` is empty and all top-level dirs are explicit.)
3. Update `composer.json` autoload per §3.1; run `composer dump-autoload --optimize`; verify no `src/` entries in `vendor/composer/autoload_*`.
4. Update `config/services.php` per §3.2 and `config/routes.php` per §3.3.
5. Update `phpunit.xml.dist`, `phpstan.neon`, `.php-cs-fixer.php` per §3.4.
6. Update `tests/Architecture/MvcDependencyRulesTest.php`, `tests/Architecture/AuditTransactionRulesTest.php`, add `tests/Architecture/ProjectLayoutTest.php` per §3.5. Do **not** move docs/scripts yet; `RouteParityTest` stays `docs/...` in this PR.
7. Clear cache (`rm -rf var/cache/*` or `php bin/console cache:clear --env=test`/`cache:warmup`), run full checks:
   - `composer validate --strict`, `composer audit`, `composer static-analysis`, `composer cs-check`
   - `php bin/console lint:container --env=test`, `--env=dev`; `php bin/console debug:router` (49)
   - `vendor/bin/phpunit --testsuite unit,architecture`, `integration`, `functional` (with `DATABASE_URL` local override)
   - `git grep -n 'src/' -- composer.json config tests phpstan.neon phpunit.xml.dist .php-cs-fixer.php .github` returns zero (test/config code paths)
8. Open PR; ensure CI green on MySQL 8.4 + MariaDB 12.3; merge. Existing PR #1 is old; no eligible open PR.

**Exit:** app boots and runs entirely from root code dirs; `src/` absent; no behavior/schema/route change.

### PR R2 — Move `docs/` and `scripts/` into `meta/`
Depends on R1 merged (analyse/merge before pushing).
1. Create branch `refactor/move-meta-docs-scripts`.
2. `mkdir -p meta`; `git mv docs meta/docs`; `git mv scripts meta/scripts`.
3. Update scripts:
   - `meta/scripts/lms-server`: `APP_ROOT="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/../.." && pwd)"`; template paths `${APP_ROOT}/meta/scripts/apache/...`, `${APP_ROOT}/meta/scripts/systemd/...`; verify no `${APP_ROOT}/scripts/` remains.
   - `meta/scripts/apache/httpd.conf.template`: update rendered-by comment only; `DocumentRoot __APP_ROOT__/public` unchanged.
   - `meta/scripts/systemd/sovereignstack-lms.service.template`: `Documentation=file://__APP_ROOT__/meta/docs/LOCAL-SERVER.md`; WorkingDirectory/ConditionPathExists stay root.
   - Add `meta/README.md` short pointer: docs live in `meta/docs`; local server toggle is `meta/scripts/lms-server`; runtime code is at project root (no `src/`).
4. Update references:
   - `tests/Integration/RouteParityTest.php`: CSV path `meta/docs/migration-baseline/routes.csv`.
   - `README.md`: every `docs/...` link → `meta/docs/...`; docs list additions; status/current state update.
   - Current docs (`meta/docs/LOCAL-SERVER.md`, `PRODUCTION-READINESS-PLAN.md`, `PRODUCTION-READINESS-TODO.md`, `MATERIAL-DESIGN-*`, `HYBRID-SPA-*`, `YAML-TO-TOML-*`, `SSTACK-MVC-SERVICE-MANIFEST.md`, `TEMPORARY-MVC-MIGRATION-ARCHITECTURE.md` current status/target sections, `SHARED-INFRASTRUCTURE.md`, `IDENTITY-ORGANISATION.md`, `COURSE-CONTENT.md`, `ENROLLMENT-LEARNING.md`, `MVC-MIGRATION-TODO.md`):
     - update `./scripts/...` → `./meta/scripts/...`;
     - update current `src/...` paths → root code paths;
     - update `docs/...` links/prose where repo-root-relative to `meta/docs/...`; internal relative links among moved docs remain valid.
   - Historical snapshots (`SPEC-001-v2.1.md`, `PHASE-1-IMPLEMENTATION-REPORT.md`, `DELIVERABLE-*.md`, `docs/extraction/*`, `docs/migration-baseline/*`, `docs/migration-archive/*`, pre-relocation architecture mapping/migration history sections): **do not rewrite captured facts**; add a short `meta/docs/README.md` note (or header note) that historical documents may refer to pre-relocation `src/`, `docs/`, `scripts/` paths; only update live links that would break.
   - `scripts` references in README/docs/scripts: grep all `scripts/` and `docs/` and update current-state references.
   - `MvcDependencyRulesTest`/architecture paths unaffected unless they reference docs (none); `ConfigFormatTest` root YAML scan now includes `meta/`; verify no YAML introduced there (only `.github/workflows/ci.yml`).
5. Validate:
   - `bash -n meta/scripts/lms-server`; optionally `./meta/scripts/lms-server doctor` from repo root (no root/no pkexec side effects).
   - Grep gates: no `src/` references in code/config/tooling; no root `docs/` or `scripts/` directory; current docs links resolve (relative markdown link check or `find`/grep script); `ConfigFormatTest`, `RouteParityTest`, `ProjectLayoutTest` pass.
   - Full unit/architecture/integration/functional; `lint:container`, PHPStan, CS Fixer, composer validate/audit; CI proven.
   - Run `meta/scripts/lms-server enable` (user/pkexec) only if local installed systemd unit should refresh Documentation path; document this in PR as operator step, not CI.
6. Open PR; CI green; merge. If local development Apache was running from old path, its rendered vhost config still has `DocumentRoot __APP_ROOT__/public`, which did not change; only `systemd` Documentation refresh requires re-enable. Note in PR.

**Exit:** `docs/` and `scripts/` exist only under `meta/`; app code root layout unchanged; all tests/CI green; docs current state updated and historical docs labelled.

## 5. Risks and mitigations

| Risk | Mitigation |
|---|---|
| `composer dump-autoload` not run after path move; autoload maps stale | Run `composer dump-autoload --optimize` in R1; CI installs fresh from composer.json; verify vendor autoload contains no `src/` before tests. |
| Symfony DI resource blocks miss a namespace or over-register models/exceptions | Explicit per-root blocks per §3.2; run `lint:container --env=test` and `--env=dev`; compare service IDs before/after with `bin/console debug:container` if needed; keep Support excludes exact. |
| Phpstan-symfony cannot discover Kernel at root | Kernel class remains `SovereignStack\Lms\Kernel` with classmap; if extension warning appears, configure `symfony.console_application_loader` or container path in `phpstan.neon`; do not move Kernel back. |
| PHPUnit source/CS Fixer Finder miss `Kernel.php` | Include explicit `<file>Kernel.php</file>` and Finder append; verify `composer cs-check` covers same file count + `Kernel.php`. |
| Root PSR-4 mapping optimizes by scanning vendor/docs/meta | Use per-directory PSR-4 + classmap only; `ProjectLayoutTest` asserts no root mapping. |
| Scripts moved break `APP_ROOT` or installed systemd unit | Update `../..` and template paths; `bash -n`; verify `doctor`; document running `meta/scripts/lms-server enable` to refresh Documentation path; Apache DocumentRoot unchanged. |
| Docs move breaks tests/systemd/README links | Update `RouteParityTest`, systemd Documentation, README and current docs; keep relative links within moved docs; check links; historical docs note. |
| `ConfigFormatTest` YAML scan picks up new YAML in meta | No YAML in `meta/docs` or `meta/scripts`; test asserts only `.github/workflows/ci.yml`; run it. |
| Namespace/path mismatch in tests or PHPStan | No namespace renames; per-dir maps match namespaces exactly; run full suites. |
| Concurrent branches/worktree state | Follow repo rule: clean baseline, one PR at a time, merge R1 before R2; don't use stash across worktrees. |

## 6. Verification checklist

- [x] R0 baseline captured; clean branch.
- [x] R1: all app dirs + `Kernel.php` at root; `src/` removed; `src/Tests` gone.
- [x] R1: composer autoload per-dir + Kernel classmap; `composer dump-autoload --optimize`; no `src/` in autoload maps.
- [x] R1: `config/services.php`, `config/routes.php`, `phpunit.xml.dist`, `phpstan.neon`, `.php-cs-fixer.php` updated and verified.
- [x] R1: architecture tests updated + `ProjectLayoutTest` added; unit/architecture/integration/functional pass; route parity 49; container lint dev/test; PHPStan max; CS Fixer; composer validate/audit; CI green.
- [x] R2: `docs/` → `meta/docs/`; `scripts/` → `meta/scripts/`; root docs/scripts absent; `meta/README.md` added.
- [x] R2: `meta/scripts/lms-server` root detection/templates, apache comment, systemd Documentation path updated; `bash -n` + doctor verified.
- [x] R2: `RouteParityTest`, README links, current docs `src/`/`scripts/`/`docs/` references updated; historical docs noted, not rewritten.
- [x] R2: full test suites, `ConfigFormatTest` (only `.github/workflows/ci.yml` YAML), `ProjectLayoutTest`, container lint, PHPStan, CS Fixer, composer audit, CI green.
- [x] All maintained docs updated with final layout/current state.

## 7. Definition of done

- Root contains only `Controller/`, `Model/`, `Repository/`, `Security/`, `Service/`, `Support/`, `Command/`, `Form/`, `Integration/`, `Kernel.php`, Symfony runtime dirs (`bin/`, `config/`, `migrations/`, `public/`, `templates/`, `tests/`, `var/`, `vendor/`), platform/composer/tooling files, and `meta/`; `src/` no longer exists.
- `meta/` contains `meta/docs/` and `meta/scripts/` (plus `meta/README.md`), no runtime code.
- No namespace/class changes; no route/schema/behaviour changes; all 49 routes and all existing tests pass.
- `composer validate --strict`, `composer audit`, PHPStan max, CS Fixer, `lint:container`, PHPUnit unit/architecture/integration/functional, and CI MySQL 8.4/MariaDB 12.3 are green.
- README/current docs/scripts/systemd references point to the new layout; historical docs retain captured facts with a pre-relocation note.
