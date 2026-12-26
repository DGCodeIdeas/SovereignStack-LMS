# YAML-to-TOML Config Migration — Progression Tracker

**Architecture source of truth:** [`YAML-TO-TOML-CONFIG-MIGRATION.md`](YAML-TO-TOML-CONFIG-MIGRATION.md) (SS-LMS-ARCH-CONFIG-001 v1.0)
**Baseline:** `main` at `41e1b1b` (merge of PR #37)
**Tracker started:** 2026-12-22

Status legend: `[ ]` not started · `[~]` in progress · `[x]` complete · `[!]` blocked


> **Relocation note (2026-12-25):** Application code now lives at the project root and documentation under `meta/docs/`. Completed C1 entries below may retain paths captured at the time; current paths are `Support/Config/AppConfig.php` and `Kernel.php`.

---

## Current focus

C3 merged (PR #35) and C4 cleanup complete — PHP/TOML configs are active in `config/`, all 12 YAML config files and `config_php/` are removed, the unused direct `symfony/yaml` dependency is removed, and `ConfigFormatTest` guards the format. Programme tracking: `meta/docs/PRODUCTION-READINESS-PLAN.md` §6 (P0-CFG) and `meta/docs/PRODUCTION-READINESS-TODO.md`; this file remains the detailed config checklist.

---

## Recorded decisions

| Decision | Value |
|---|---|
| Scope | All 12 `config/**/*.yaml` files migrate; `.github/workflows/ci.yml` stays YAML as the GitHub Actions platform exception |
| Symfony config strategy | Native Symfony PHP array config (`.php`); no custom runtime TOML DI/routing loader |
| TOML scope | Application-owned settings in `config/app.toml`, read via `AppConfig` |
| TOML parser | `internal/toml` `^1.1` (1.1.3; BSD-3; TOML 1.0/1.1; zero runtime deps) |
| Transition | Dual-read parity harness in sibling `config_php/`, then atomic cutover/delete YAML |
| Rollback | Before cutover: delete staging; after cutover: revert cutover commit restoring YAML |
| Hard limits | No schema, migration, route path/name, HTTP status or product-behaviour change |

---

## Phase C0 — Research and baseline

- [x] Inventory project YAML: 12 `config/**/*.yaml` + `.github/workflows/ci.yml`; no other project YAML.
- [x] Confirm Symfony 7.4.27 has no TOML loader; document `MicroKernelTrait` YAML/PHP selection and `PhpFileLoader` array semantics.
- [x] Confirm current YAML uses no YAML-specific tags; document `when@test` and `csrf_protection: ~` semantics.
- [x] Confirm GitHub Actions requires YAML; record CI exception.
- [x] Review SStack CORE-10 TOML PRs (#3 unmerged defects; #5 native 1.1 research).
- [x] Evaluate parser candidates (`internal/toml`, `php-collective/toml`, `devium/toml`, `yosymfony/toml`, SStack native).
- [x] Write architecture/plan document: `meta/docs/YAML-TO-TOML-CONFIG-MIGRATION.md`.
- [x] Create this progression tracker.
- [x] Confirm clean `main` at start of C1 and create branch `feat/toml-config-loader`.

**Exit condition:** decisions recorded; no runtime/config changes made.

---

## PR C1 — Adopt `internal/toml` and `AppConfig`

- [x] `composer require internal/toml:^1.1`; update `composer.lock`; `composer audit` clean (1.1.3).
- [x] Add `config_php/app.toml` with the seven `[app]` keys from `config/services.yaml` (TOML 1.0-compatible subset).
- [x] Add `Support/Config/AppConfig.php`:
  - [x] parse TOML with `Internal\Toml\Toml::parseToArray()`;
  - [x] validate `[app]` table and all seven keys/types (`string`/`int`/`bool`);
  - [x] map to `app.*` parameter names and preserve `%kernel...%`/`%env(...)%` strings;
  - [x] clear exception on unreadable/malformed/missing/wrong-type/unknown config.
- [x] Ensure `AppConfig` is not registered as a service (`config/services.yaml` excludes `../Support/Config/`).
- [x] Unit tests: valid TOML, malformed TOML, missing table/key, wrong type, unknown key, unreadable path, placeholder preservation (11 tests / 32 assertions).
- [x] Run unit/architecture (401 tests / 4,359 assertions), PHPStan max, CS Fixer, container lint, composer validate/audit.
- [x] Open PR C1: https://github.com/DGCodeIdeas/SovereignStack-LMS/pull/33 (head `5d0c6d4`).

**Exit condition:** dependency and `AppConfig` fully tested; production still loads YAML; training/parity staging exists.

---

## PR C2 — Native Symfony PHP config translation + dual-read parity

- [x] Add PHP config equivalents under `config_php/` (no active runtime switch yet):
  - [x] `config_php/packages/doctrine.php`
  - [x] `config_php/packages/doctrine_migrations.php`
  - [x] `config_php/packages/framework.php` (including `when@test`, `csrf_protection => null`)
  - [x] `config_php/packages/mailer.php`
  - [x] `config_php/packages/messenger.php`
  - [x] `config_php/packages/monolog.php` (including `when@test`)
  - [x] `config_php/packages/security.php`
  - [x] `config_php/packages/twig.php`
  - [x] `config_php/services.php` (parameters from `AppConfig::load(config_php/app.toml)`; services 1:1)
  - [x] `config_php/services_test.php` (public test services, fixture tag, token alias)
  - [x] `config_php/routes.php` (7 controller directory imports with path/namespace/type)
  - [x] `config_php/routes/test/problem_probe.php`
- [x] Verify no PHP config is added inside active `config/` while YAML exists (avoids `packages/*.{php,yaml}` double-load).
- [x] Add `tests/Unit/Support/Config/ConfigPhpParityTest.php` comparing:
  - [x] each package YAML array to its PHP array (including `when@test`);
  - [x] `services.yaml` services tree to `services.php` services tree (full array including TOML parameters);
  - [x] `services_test.yaml` to `services_test.php`;
  - [x] `app.toml`/`AppConfig` parameters to `services.yaml` `parameters`;
  - [x] `routes.yaml`/test route arrays to PHP route arrays.
- [x] Confirm relative resource paths in `config_php/` match `config/` depth.
- [x] Run parity test (13 tests / 64 assertions), full unit/architecture (414 tests / 4,423 assertions), container lint, PHPStan max, CS Fixer (406 files clean), composer validate/audit; YAML remains authoritative.
- [x] Open PR C2: https://github.com/DGCodeIdeas/SovereignStack-LMS/pull/34 (head `9f7d1c7`).

**Exit condition:** all 12 YAML configs have verified PHP/TOML equivalents; parity tests green; production unchanged.

---

## PR C3 — Atomic cutover and YAML deletion

- [x] Move `config_php/*` into `config/` preserving `packages/` and `routes/` subdirectories; delete `config_php/`.
- [x] Delete the 12 YAML files:
  - [x] `config/packages/doctrine.yaml`
  - [x] `config/packages/doctrine_migrations.yaml`
  - [x] `config/packages/framework.yaml`
  - [x] `config/packages/mailer.yaml`
  - [x] `config/packages/messenger.yaml`
  - [x] `config/packages/monolog.yaml`
  - [x] `config/packages/security.yaml`
  - [x] `config/packages/twig.yaml`
  - [x] `config/routes.yaml`
  - [x] `config/routes/test/problem_probe.yaml`
  - [x] `config/services.yaml`
  - [x] `config/services_test.yaml`
- [x] Keep `.github/workflows/ci.yml` unchanged as the single YAML platform exception.
- [x] Confirm no `Kernel.php` change is needed; `MicroKernelTrait` selects `services.php`/`services_test.php`, `routes.php`/`routes/test/*.php`, and `packages/*.php`.
- [x] Add `tests/Architecture/ConfigFormatTest.php`:
  - [x] zero `config/**/*.yaml|yml` files;
  - [x] required PHP/TOML files exist and `config_php/` is removed;
  - [x] `.github/workflows/ci.yml` remains the only project YAML.
- [~] Verify:
  - [x] `RouteParityTest` (49 routes unchanged);
  - [x] container lint (dev/test) + test container services exposed (`EnrollmentService`, `LearningService` via integration wiring);
  - [x] PHPStan max, CS Fixer, composer validate/audit;
  - [x] unit/architecture (404 tests / 4,377 assertions), integration (149/908), functional (68/2,588) suites locally;
  - [x] CI green on MySQL 8.4 + MariaDB 12.3 (PR #35).
- [x] Update config/migration docs and this tracker (README requires no config-format change); mark PR C3 complete after merge.
- [x] Open PR C3: https://github.com/DGCodeIdeas/SovereignStack-LMS/pull/35 (head `3f09d70`).

**Exit condition:** PHP + TOML configs active; no config YAML remains; all behavior/parity/CI gates green; rollback verified by revert plan.

---

## PR C4 — Optional cleanup and docs

- [x] Remove the unused direct `symfony/yaml` dependency after a clean Composer install and full test suite without the component.
- [ ] Include `config/` PHP files in PHPStan/CS Fixer scope if desired.
- [x] Confirm `config/bundles.php` is unchanged; generated `config/reference.php` remains ignored.
- [x] Finalize docs and config-format conventions; `ConfigFormatTest` remains the no-config-YAML guard and CI no longer invokes `lint:yaml config`.

---

## Verification checklist

- [x] AppConfig valid/malformed/missing/type/unknown/unreadable unit tests pass (11 tests).
- [x] C2 parity tests passed before cutover (13 tests / 64 assertions; parity test removed after cutover).
- [x] C3 `ConfigFormatTest` passes: no config YAML; required PHP/TOML present and staging removed; CI YAML sole exception.
- [x] `RouteParityTest` passes (49 routes unchanged).
- [x] `php bin/console lint:container --env=test` and `--env=dev` pass.
- [x] `composer validate --strict` and `composer audit` pass.
- [x] PHPStan level max and PHP-CS-Fixer pass.
- [x] Unit + architecture, integration and functional suites pass locally and in CI on MySQL 8.4 + MariaDB 12.3 (PR #35).
- [x] No schema, migration, route, HTTP or product behaviour change.

---

## PR sequence

- [x] C1 — `feat: add TOML application config loader` (`internal/toml`, `AppConfig`, `config_php/app.toml`, tests) — PR #33
- [x] C2 — `refactor: add PHP config equivalents and parity tests` (`config_php/*`, `ConfigPhpParityTest`) — PR #34
- [x] C3 — `refactor: cut over config to native PHP and TOML` (move files, delete YAML, `ConfigFormatTest`) — PR #35
- [x] C4 — remove unused YAML dependency and redundant lint step; document the completed config migration cleanup.

Rule: analyse and merge each prior eligible PR before pushing the next PR.

---

## Open decisions and blockers

| Item | Owner | Status |
|---|---|---|
| CI workflow exception (YAML required by GitHub Actions) | Accepted | Recorded in plan; keep `.github/workflows/ci.yml` YAML |
| `config_php/` staging directory name/layout | Engineering | Proposed; can be renamed during C1/C2 as long as paths match `config/` depth |
| `AppConfig` location (`Support/Config/AppConfig.php`) | Engineering | Proposed; exclude from service autowiring or static-only |
| `internal/toml` version constraint | Engineering | `^1.1` (1.1.3 verified metadata) |
| `symfony/yaml` removal | Engineering | Removed after clean-install/full-suite verification; `ConfigFormatTest` is the active YAML guard |
| Literal Symfony-config TOML | Owner/architecture | Out of scope per selected native PHP config option; Appendix C of plan covers rejected custom-loader path |
| SStack reuse of `AppConfig` | SStack architecture authority | Future seam only; no SStack imports now |

---

## Progress log

| Date | Update |
|---|---|
| 2026-12-22 | Config migration plan (SS-LMS-ARCH-CONFIG-001) and progression tracker created; decisions recorded; no config files changed; next: PR C1. |
| 2026-12-23 | PR C1 implemented: `internal/toml` 1.1.3, `AppConfig` + `config_php/app.toml`, 11 unit tests; YAML remains active; next: open PR C1 then C2. |
| 2026-12-24 | PR C2 implemented: all 12 YAML configs mirrored under `config_php/`; `ConfigPhpParityTest` 13 tests green; YAML remains active; next: PR C2 review/merge then C3 cutover. |
| 2026-12-24 | PR C3 implemented: config cut over to PHP/TOML, 12 YAML configs deleted, `config_php/` removed, `ConfigFormatTest` + route parity/container/static/suites green locally; next: open PR C3. |
| 2026-12-24 | PR C3 merged (#35): PHP/TOML configs active; C4 optional cleanup pending. |
| 2026-12-26 | C4 completed in the follow-up config cleanup: `symfony/yaml` removed after clean-install/full-suite verification; redundant YAML lint removed, with `ConfigFormatTest` retained as the format guard. |
