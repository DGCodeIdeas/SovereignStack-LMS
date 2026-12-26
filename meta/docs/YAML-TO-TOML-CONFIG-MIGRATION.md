# YAML-to-TOML Configuration Migration Plan

| Field | Value |
|---|---|
| Document ID | SS-LMS-ARCH-CONFIG-001 |
| Version | 1.0 — implementation-ready proposal |
| Date | 2026-12-22 |
| Baseline | `main` at `41e1b1b` (merge of PR #37, post-MVC/domain/config cleanups) |
| Status at drafting | C3 cutover implemented: PHP/TOML configs active in `config/`, YAML config files deleted; C4 optional cleanup pending |
| Programme tracking | Fused into `meta/docs/PRODUCTION-READINESS-PLAN.md` §6 (P0-CFG) and `meta/docs/PRODUCTION-READINESS-TODO.md`; this file remains the detailed config design |
| Related documents | `meta/docs/TEMPORARY-MVC-MIGRATION-ARCHITECTURE.md`, `meta/docs/MVC-MIGRATION-TODO.md`, `meta/docs/SSTACK-MVC-SERVICE-MANIFEST.md`, `meta/docs/PRODUCTION-READINESS-PLAN.md` |


> **Relocation note (2026-12-25):** Application code now lives at the project root and documentation under `meta/docs/`. Historical code/config examples below retain pre-relocation `src/` paths as part of the migration record.

> **Current-state note (2026-12-26):** C4 is complete. After a clean Composer install and full-suite verification, the unused direct `symfony/yaml` dependency and redundant `lint:yaml config` CI step were removed. `ConfigFormatTest` remains the active project YAML guard; the C3/C4 instructions below record the original migration plan.

---

## 1. Decision summary

The owner chose the following architecture:

1. **Scope:** migrate all project **application/config YAML** files. `.github/workflows/ci.yml` remains YAML because GitHub Actions consumes YAML only; it is the documented platform exception.
2. **Symfony configuration:** use **native Symfony PHP config** (`.php` array configs), not a custom runtime TOML loader. Symfony 7.4 has no TOML configuration loader and a custom DI/routing TOML loader would duplicate framework internals.
3. **TOML:** application-owned settings move to a new `config/app.toml`, parsed with `internal/toml` **1.1.3** (BSD-3, zero runtime dependencies, TOML 1.0/1.1).
4. **Transition:** build the PHP/TOML configs in a staging tree (`config_php/`), run **dual-read parity tests** against the current YAML, then perform one atomic cutover PR that moves the PHP files into `config/` and deletes the YAML files.

### Important scope statement

This is **not** a literal Symfony-YAML-to-TOML conversion. The selected “native Symfony PHP config” option means:

- Symfony extension, service and routing configuration files become `.php` array configs.
- TOML is retained for application-owned settings (`config/app.toml`) and future SStack-facing configuration.
- All project config YAML files are retired; only `.github/workflows/ci.yml` remains YAML.

If a future requirement is all Symfony configuration in TOML, that requires a custom Symfony TOML loader (see Appendix C). That alternative was explicitly rejected for this migration.

---

## 2. Research findings

### 2.1 YAML inventory (verified on main)

There are exactly **13 project YAML files** outside `vendor/`:

| # | File | Role | Target |
|---:|---|---|---|
| 1 | `config/packages/doctrine.yaml` | DBAL connection | `config/packages/doctrine.php` |
| 2 | `config/packages/doctrine_migrations.yaml` | migrations paths | `config/packages/doctrine_migrations.php` |
| 3 | `config/packages/framework.yaml` | framework + `when@test` | `config/packages/framework.php` |
| 4 | `config/packages/mailer.yaml` | mailer DSN | `config/packages/mailer.php` |
| 5 | `config/packages/messenger.yaml` | transports + routing | `config/packages/messenger.php` |
| 6 | `config/packages/monolog.yaml` | handlers + `when@test` | `config/packages/monolog.php` |
| 7 | `config/packages/security.yaml` | hashers/providers/firewalls/access control | `config/packages/security.php` |
| 8 | `config/packages/twig.yaml` | Twig path/strict variables | `config/packages/twig.php` |
| 9 | `config/routes.yaml` | controller directory imports | `config/routes.php` |
| 10 | `config/routes/test/problem_probe.yaml` | test-only problem probe route | `config/routes/test/problem_probe.php` |
| 11 | `config/services.yaml` | parameters + DI definitions | `config/services.php` + `config/app.toml` |
| 12 | `config/services_test.yaml` | test service overrides | `config/services_test.php` |
| 13 | `.github/workflows/ci.yml` | GitHub Actions | **stays YAML** (platform requirement) |

`config/reference.php` is PHP (not YAML) and stays. `phpunit.xml.dist` is XML and is out of scope. No application YAML files exist under the root application code directories, `templates/`, `tests/`, `meta/docs/` or `bin/`.

### 2.2 Symfony 7.4.27 capabilities

- `Symfony\Component\DependencyInjection\Loader` provides Xml, Yaml, Ini, Php, Glob, Directory and Closure loaders — **no TOML loader**.
- `Symfony\Component\Routing\Loader` provides Xml, Yaml, Php, Attribute, PSR-4 directory and container loaders — **no TOML loader**.
- `MicroKernelTrait` (`vendor/symfony/framework-bundle/Kernel/MicroKernelTrait.php:51-92`) default behavior:
  - imports `config/{packages}/*.{php,yaml}` and `config/{packages}/$env/*.{php,yaml}`;
  - imports `services.yaml` + `services_$env.yaml` when `services.yaml` exists, otherwise `services.php` + `services_$env.php`;
  - imports `routes/$env/*.{php,yaml}`, `routes/*.{php,yaml}`, then `routes.yaml` when present, otherwise `routes.php`;
  - imports the Kernel file as attribute routes.

Consequences:

- Once YAML files are removed, Symfony's default `MicroKernelTrait` automatically loads `config/services.php`, `config/services_test.php`, `config/routes.php`, `config/routes/test/problem_probe.php` and `config/packages/*.php`. **No Kernel override is required.**
- Never keep the same package config in both `config/packages/*.yaml` and `config/packages/*.php`: the `packages/*.{php,yaml}` glob loads both. This is why the parity phase stages PHP files in a sibling directory instead of adding them to `config/` while YAML is active.

#### Native PHP config supports YAML-identical arrays

- `Symfony\Component\DependencyInjection\Loader\PhpFileLoader` accepts a PHP file returning a **plain array** or `App::config([...])` (the `AppReference::config` helper only applies default autowire/autoconfigure to `services`). For an array return, Symfony routes it through the same internal `YamlFileLoader::loadContent()` path used for YAML (`vendor/symfony/dependency-injection/Loader/PhpFileLoader.php:103-190`). It therefore supports the same keys, service prototype `resource`/`exclude`, aliases, arguments, tags, `parameters`, extension namespaces and top-level `when@<env>` blocks.
- `Symfony\Component\Routing\Loader\PhpFileLoader` accepts a PHP route file returning a **plain array**, a `RoutingConfigurator` callable or a `RouteCollection`; the array branch delegates to the YAML routing loader's `loadContent()` (`vendor/symfony/routing/Loader/PhpFileLoader.php:52-67`). The existing route import syntax (`resource: { path, namespace }`, `type: attribute`) and test route definitions can therefore be translated 1:1.
- `config/packages/framework.yaml`'s `when@test` and `config/packages/monolog.yaml`'s `when@test` can be represented as top-level `'when@test' => [...]` entries in the PHP array; the PHP loader checks `when@<env>` exactly as YAML does.
- YAML `~` (`framework.csrf_protection: ~`) is represented as PHP `null`; PHP arrays preserve the same null value for extension processing.

### 2.3 TOML-specific findings

- The current YAML uses **no YAML-specific tags** (`!service`, `!tagged_iterator`, `!php/const`, anchors/aliases). The only special scalar is `~` in `framework.yaml`. This keeps the PHP conversion mechanical.
- TOML has no `null` value. Keeping Symfony extension configs in PHP avoids encoding `~` in TOML; `config/app.toml` is restricted to strings, integers, booleans, arrays and nested tables.
- TOML bare keys may not include `\`, `@` or most punctuation. FQCN keys and `when@test` would require quoted TOML keys if Symfony config were ever expressed in TOML. This is another reason the selected design keeps those files in PHP.
- `internal/toml` 1.1.3 (Packagist, source `php-internal/toml`, BSD-3-Clause, PHP >= 8.1, zero runtime dependencies) exposes `Internal\Toml\Toml::parseToArray(string $toml): array`. It supports TOML 1.0.0 and 1.1.0. Author `config/app.toml` using a TOML 1.0-compatible subset (tables, arrays, strings, integers, booleans) so other tooling can read it.

### 2.4 Parser alternatives considered

| Parser | Version / license | Assessment |
|---|---|---|
| **`internal/toml`** (selected) | 1.1.3, BSD-3, PHP >=8.1, no deps | TOML 1.0/1.1, zero runtime dependencies, smallest adoption surface; parse-to-array API fits `AppConfig`. |
| `php-collective/toml` | 0.1.5, MIT, requires `symfony/polyfill-mbstring` (already installed) | Good AST/error diagnostics, but pre-1.0; SStack research rejected it for zero-dependency policy (not binding on LMS). |
| `devium/toml` | 1.1.2, MIT, `ext-json` + polyfill | Active, but SStack PR #5 research found missing TOML 1.1 features and a latent table bug. |
| `yosymfony/toml` | v1.0.4 (2018), MIT, TOML 0.4 | Outdated; reject. |
| SStack native CORE-10 parser | Unmerged PR #3 | Aligns future SStack, but PR #3 has 3 reproduced TOML parser defects and 34 PHPStan errors at max; PR #5 recommends a native 1.1 rewrite. Do not depend on unmerged SStack code. |

### 2.5 SStack relationship

- SStack PR #3 (`c377cb4`) adds `SovereignStack\Core\Config\Toml\TomlParser` and `ConfigLoader`; PR #5 documents a native TOML 1.1 parser architecture and rejects third-party parsers for SStack's zero-dependency policy. None of this is merged to SStack `main`.
- The LMS needs TOML only for `config/app.toml` application settings in this plan. Keep that behind a narrow `AppConfig` loader so a future SStack host can replace the loader/parser without changing services.
- Do not import SStack namespaces or copy unmerged SStack parser code into the LMS.

---

## 3. Target architecture

### 3.1 Final `config/` layout

```text
config/
  app.toml                       # application-owned values (new)
  bundles.php                    # unchanged
  reference.php                  # unchanged (Symfony config reference)
  services.php                   # replaces services.yaml
  services_test.php              # replaces services_test.yaml
  routes.php                     # replaces routes.yaml
  routes/
    test/
      problem_probe.php          # replaces routes/test/problem_probe.yaml
  packages/
    doctrine.php
    doctrine_migrations.php
    framework.php
    mailer.php
    messenger.php
    monolog.php
    security.php
    twig.php
```

`.github/workflows/ci.yml` remains YAML and is not read by the application.

### 3.2 Application TOML and loader

`config/app.toml` holds the seven values currently under `parameters:` in `config/services.yaml`:

```toml
# Application-owned settings. TOML 1.0-compatible subset.
[app]
prototype_event_table = "messenger_prototype_events"
prototype_failure_table = "messenger_prototype_failures"
file_storage_root = "%kernel.project_dir%/var/storage"
file_storage_max_bytes = 10485760
base_url = "%env(APP_BASE_URL)%"
mail_from = "no-reply@sovereignstack.local"
html_sanitizer_force_https = true
```

Add a small support loader, e.g. `src/Support/Config/AppConfig.php`:

```php
namespace SovereignStack\Lms\Support\Config;

use Internal\Toml\Toml;
use RuntimeException;

final class AppConfig
{
    /** @return array<string, mixed> map of app.* parameter names to TOML values */
    public static function load(string $path): array
    {
        $contents = file_get_contents($path);
        if (false === $contents) {
            throw new RuntimeException(sprintf('Cannot read application config "%s".', $path));
        }

        $parsed = Toml::parseToArray($contents);
        $app = $parsed['app'] ?? null;
        // Validate required keys/types here and throw a clear configuration error.
        // Return ['app.prototype_event_table' => ..., ...].
    }
}
```

Requirements for `AppConfig`:

- Validate the `app` table exists, all seven keys are present and have expected scalar types (`string`, `int`, `bool`), and reject unknown key types/structures with a clear exception.
- Preserve Symfony placeholders (`%kernel.project_dir%`, `%env(APP_BASE_URL)%`) as strings; Symfony resolves them when parameters are compiled.
- Do not pass TOML datetime objects into container parameters; the validator accepts only the documented scalar types.
- Unit-test valid config, missing table/key, wrong type, malformed TOML and file-read failure. Keep `AppConfig` excluded from service autowiring or make it a static-only helper (do not register it as a service).

### 3.3 PHP config files

Use plain array returns for all config files (Symfony's PHP loader routes arrays through the same loader semantics as YAML), with `declare(strict_types=1);`. `App::config([...])` is optional; if used, it only injects default `autowire`/`autoconfigure` into `services` and does not alter other keys.

**Example — `config/packages/framework.php`:**

```php
<?php

declare(strict_types=1);

return [
    'framework' => [
        'secret' => '%env(APP_SECRET)%',
        'http_method_override' => false,
        'handle_all_throwables' => true,
        'csrf_protection' => null,
        'session' => [
            'cookie_httponly' => true,
            'cookie_samesite' => 'lax',
            'cookie_secure' => 'auto',
            'gc_maxlifetime' => 1800,
        ],
    ],
    'when@test' => [
        'framework' => [
            'test' => true,
        ],
    ],
];
```

**Example — `config/routes.php`:**

```php
<?php

declare(strict_types=1);

return [
    'shared_controllers' => [
        'resource' => [
            'path' => '../src/Controller/Shared/',
            'namespace' => 'SovereignStack\\Lms\\Controller\\Shared',
        ],
        'type' => 'attribute',
    ],
    // ... identity, admin, organisation, course, learning, enrollment
];
```

**Example — `config/routes/test/problem_probe.php`:**

```php
<?php

declare(strict_types=1);

use SovereignStack\Lms\Tests\Functional\Fixtures\ProblemProbeController;

return [
    'problem_probe' => [
        'path' => '/_test/problem/{type}',
        'controller' => ProblemProbeController::class,
        'methods' => ['GET'],
    ],
];
```

**Example — `config/services.php`:**

```php
<?php

declare(strict_types=1);

use SovereignStack\Lms\Service\Course\SymfonyHtmlSanitizer;
use SovereignStack\Lms\Support\Config\AppConfig;
use SovereignStack\Lms\Support\Correlation\CorrelationIdProcessor;
use SovereignStack\Lms\Support\Storage\LocalFileStorage;

$parameters = AppConfig::load(__DIR__.'/app.toml');

return [
    'parameters' => $parameters,
    'services' => [
        '_defaults' => [
            'autowire' => true,
            'autoconfigure' => true,
        ],
        'SovereignStack\\Lms\\' => [
            'resource' => '../src/',
            'exclude' => [
                '../src/Model/',
                '../src/Support/Exception/',
                '../src/Support/Result/',
                '../src/Support/Messenger/Message/',
                // ... exact current exclusion list
            ],
        ],
        // aliases, definitions and arguments translated 1:1 from services.yaml
        LocalFileStorage::class => [
            'arguments' => [
                '$rootDirectory' => '%app.file_storage_root%',
                '$maxBytes' => '%app.file_storage_max_bytes%',
            ],
        ],
        CorrelationIdProcessor::class => [
            'autoconfigure' => false,
            'tags' => [
                ['name' => 'monolog.processor'],
            ],
        ],
        // ...
    ],
];
```

`config/services_test.php` translates `services_test.yaml` 1:1 (controller service tag, `DeterministicTokenGenerator` public, token generator alias public, `EnrollmentService`/`LearningService` public). MicroKernelTrait loads `services_test.php` automatically in test env once `services.yaml` is removed.

All class-name keys must use PHP string literals with escaped backslashes; all extension namespace keys retain the exact names from the YAML (`doctrine_migrations`, `framework`, `twig`, `security`, `monolog`, `messenger`, `doctrine`).

### 3.4 Kernel and autoload behavior

- No changes to `src/Kernel.php` are required.
- Once the YAML files are deleted, MicroKernelTrait selects:
  - `config/packages/*.php` (glob includes PHP).
  - `config/services.php` and `config/services_test.php`.
  - `config/routes.php` and `config/routes/test/*.php`.
- Keep `symfony/yaml` installed at least through the cutover: `PhpFileLoader`'s array branch reuses `YamlFileLoader`/its parser internals for array configs. Do not remove it in this migration without proving a clean install and test run without it; track as a separate dependency-cleanup decision.
- `config/reference.php` remains PHP and can be used as the IDE/type reference; no update is required unless Symfony regenerates it.

---

## 4. Dual-read parity phase

### 4.1 Staging tree

Create a sibling staging directory at the same directory depth as `config/`, for example:

```text
config_php/
  app.toml
  services.php
  services_test.php
  routes.php
  routes/
    test/
      problem_probe.php
  packages/
    doctrine.php
    doctrine_migrations.php
    framework.php
    mailer.php
    messenger.php
    monolog.php
    security.php
    twig.php
```

Why sibling `config_php/` instead of adding PHP files inside `config/` while YAML remains:

- `config/services.php` and `config/routes.php` use relative paths (`../src/`); a root-level sibling `config_php/` has the same parent depth, so the same relative paths work.
- `MicroKernelTrait` imports `config/{packages}/*.{php,yaml}`; adding PHP package files under `config/packages/` while YAML exists would load both sets and could duplicate or override extension config. Staging prevents double-loading.
- Production remains on YAML until the cutover PR; the staging tree is exercised only by parity tests.

### 4.2 Parity test design

Add a test (e.g. `tests/Integration/ConfigPhpParityTest.php`) that does not boot the production kernel against PHP while YAML is active:

1. **Package parity:** for each `config/packages/*.yaml`, require the matching `config_php/packages/*.php` (returns array) and compare it to `Symfony\Component\Yaml\Yaml::parseFile(...)` with exact array equality. This includes nested `framework`, `doctrine`, `messenger`, `security`, `monolog`, `twig`, `mailer`, `doctrine_migrations` trees, including `when@test`.
2. **Services parity:** compare the `services` subtree of `config_php/services.php` with `Yaml::parseFile('config/services.yaml')['services']` (normalizing only the TOML-sourced parameter values if compared separately). Compare `services_test.php` with `services_test.yaml`.
3. **Parameter parity:** parse `config_php/app.toml` through `AppConfig::load()` and compare the resulting parameter map with the `parameters` map from `config/services.yaml`; verify the exact seven `app.*` keys and values, including placeholders.
4. **Route parity:** compare `config_php/routes.php` with `config/routes.yaml` arrays and `config_php/routes/test/problem_probe.php` with the test route array. Also verify the loaded route collection matches `meta/docs/migration-baseline/routes.csv` (this is later enforced by `RouteParityTest` after cutover).
5. **Behavioral parity gates:** existing unit/architecture, integration, functional and route tests remain the authoritative behavior checks; they run against YAML until cutover and against PHP/TOML after cutover.

If array equality is too strict for TOML-derived values (for example `%kernel.project_dir%` resolution), compare the raw configured values before container compilation, not resolved values; the parity check is about source config equivalence, not runtime resolution.

### 4.3 Cutover PR

1. Move `config_php/*` into `config/` (preserving `packages/`, `routes/` subdirectories; overwrite `app.toml` path to `config/app.toml`).
2. Delete the 12 YAML files listed in §2.1. Keep `.github/workflows/ci.yml`.
3. Delete `config_php/` after the move.
4. Add an architecture/CI guard (e.g. `tests/Architecture/ConfigFormatTest.php`):
   - `config/**/*.yaml` and `config/**/*.yml` count must be zero;
   - required files exist: `config/app.toml`, `config/services.php`, `config/services_test.php`, `config/routes.php`, `config/packages/*.php` (8 files), `config/routes/test/problem_probe.php`;
   - `.github/workflows/ci.yml` remains the sole project YAML file (documented platform exception).
5. Run the full verification matrix on both DB engines; no route, schema or product behavior change is permitted.

### 4.4 Rollback

Because the PHP/TOML files are additive until cutover, rollback is:

- Before cutover: delete `config_php/` and revert the new dependency/loader; production YAML was never changed.
- After cutover: `git revert` the cutover commit restores the 12 YAML files and MicroKernelTrait automatically resumes loading YAML (the PHP files can remain or be removed in the same revert). `internal/toml`/`AppConfig` can remain inert or be reverted separately.

---

## 5. Implementation sequence

| PR | Scope | Production behavior | Gate |
|---|---|---|---|
| **C1** | Add `internal/toml:^1.1` to Composer; add `src/Support/Config/AppConfig.php`; add `config_php/app.toml`; unit tests for parsing/validation/malformed TOML/missing keys; update tooling paths if needed. | No change (YAML still active). | Composer audit clean; unit/architecture; PHPStan/CS. |
| **C2** | Add all PHP config translations under `config_php/`; add `ConfigPhpParityTest`; verify array parity for all 8 packages, services, services_test, routes, test route and app parameters. | No change (YAML active). | Parity test green; full unit/architecture; container/YAML lint; PHPStan/CS. |
| **C3** | Cutover: move `config_php/*` into `config/`, delete the 12 YAML files and staging directory, add `ConfigFormatTest`, update docs. | **PHP + TOML active**, no schema/route/product change. | Container lint; `RouteParityTest`; integration MySQL/MariaDB; functional; PHPStan/CS; Composer audit; no-config-YAML guard; full CI. |
| **C4** (optional) | Documentation and tooling cleanup: README/config docs, confirm `symfony/yaml` retention decision, remove any staging references. | No change. | Full CI. |

### Tooling notes

- `phpstan.neon` currently analyses `src`, `tests`, `migrations`; add `config` only if PHP config arrays need static analysis or rely on `config/reference.php`/PHPStan Symfony extension. Do not add generated/vendor config.
- Verify PHP-CS-Fixer includes `config/**/*.php` (or add it) so the new PHP config followed project style.
- Keep `symfony/yaml` in `composer.json` for the PHP-array-config internals during C3; evaluate removal separately after clean-install and full-suite verification.
- No changes to `config/bundles.php`, `config/reference.php`, `composer.json` autoload, or `src/Kernel.php`.

---

## 6. Verification matrix

| Gate | Expected |
|---|---|
| C1 unit tests | `AppConfig` parses a valid TOML file; rejects malformed TOML; rejects missing `app` table/keys; rejects wrong types; preserves placeholders as strings. |
| C2 parity tests | Every `config_php/packages/*.php` array equals its YAML counterpart; `services`/`services_test` service trees equal YAML; `app.toml` yields the exact seven `app.*` parameters; route arrays equal YAML; test route equal. |
| C3 `ConfigFormatTest` | Zero `config/**/*.yaml|yml`; required PHP/TOML files exist; `.github/workflows/ci.yml` is the only project YAML. |
| Route parity | `RouteParityTest` confirms all 49 documented routes have unchanged names, paths and methods. |
| Container/config lint | `php bin/console lint:container --env=test`, `php bin/console lint:yaml config --parse-tags` (only if any YAML remains in config; after cutover use appropriate PHP/container checks), `composer validate --strict`. |
| Static/style | PHPStan level max; PHP-CS-Fixer `cs-check` clean. |
| Application suites | Unit + architecture; integration; functional; CI on MySQL 8.4 and MariaDB 12.3. |
| Dependency | `composer audit` clean with `internal/toml 1.1.3`. |

No schema, migration, route path/name, HTTP status or product behavior changes are allowed.

---

## 7. Risks and mitigations

| Risk | Mitigation |
|---|---|
| Symfony PHP array semantics differ from YAML for an edge case (`when@test`, `null`, service prototype `exclude`, tags, aliases, route `resource` path/namespace) | Use plain-array PHP configs routed through Symfony's own `PhpFileLoader`/YAML-equivalent branch; C2 parity tests compare every file before cutover; container lint + functional suite after cutover. |
| Both YAML and PHP loaded simultaneously (`packages/*.{php,yaml}` glob) | Stage in `config_php/`; never put same config in `config/` in both formats; cutover deletes YAML before final verification. |
| `services_test.php` naming/loading order | MicroKernelTrait loads `services.php` then `services_test.php`; confirm test container exposes `EnrollmentService`/`LearningService` and deterministic token generator; container lint in test env. |
| TOML parser/format limitations (`null`, datetimes, quoted FQCN keys) | Keep Symfony extension/service config in PHP; restrict `app.toml` to scalar/tables; validate types in `AppConfig`; TOML 1.0-compatible subset. |
| `%kernel.project_dir%`/`%env(...)%` placeholders inside TOML strings | Pass as strings into `parameters`; verify parameter resolution in container parity/functional tests. |
| `internal/toml` supply-chain/API risk | Pin `^1.1`, BSD-3, zero deps; isolated behind `AppConfig`; unit tests; `composer audit`; document fallback parser if needed. |
| GitHub Actions cannot consume TOML | Keep `.github/workflows/ci.yml` YAML as the documented single platform exception; add guard that no other project YAML remains. |
| Literal “all config in TOML” expectation mismatch | Document the selected hybrid clearly (this document + README/config docs); Appendix C describes the rejected custom Symfony TOML loader if requirements change. |
| Rollback risk | C1/C2 are additive and production remains YAML; C3 is a code-only revert restoring YAML; no data/schema changes. |

---

## 8. Definition of done

- [ ] All 12 `config/**/*.yaml` files are replaced by native PHP config files (`config/packages/*.php`, `services.php`, `services_test.php`, `routes.php`, `routes/test/problem_probe.php`).
- [ ] `config/app.toml` exists with the seven application values; `AppConfig` parses/validates it with `internal/toml 1.1.3`.
- [ ] No `config/**/*.yaml|yml` files remain; `.github/workflows/ci.yml` is the only project YAML, documented as a GitHub Actions platform exception.
- [ ] Dual-read parity tests passed before YAML deletion; cutover passes container/route parity and full CI on MySQL 8.4 and MariaDB 12.3.
- [ ] No schema, route, status-code or product behavior change (no config behavior drift).
- [ ] Documentation (`README.md`, config/architecture docs and this plan status) records the final hybrid (PHP Symfony config + TOML app settings) and the CI exception.

---

## Appendix A — YAML file translation checklist

| YAML | PHP | Key parity notes |
|---|---|---|
| `config/packages/doctrine.yaml` | `config/packages/doctrine.php` | `dbal.connections.default.url`, `profiling_collect_backtrace` |
| `config/packages/doctrine_migrations.yaml` | `config/packages/doctrine_migrations.php` | FQCN key `SovereignStack\Lms\Migrations` → PHP string key |
| `config/packages/framework.yaml` | `config/packages/framework.php` | `csrf_protection` `~` → PHP `null`; `when@test` top-level array |
| `config/packages/mailer.yaml` | `config/packages/mailer.php` | `framework.mailer.dsn` |
| `config/packages/messenger.yaml` | `config/packages/messenger.php` | transport options/retry strategy, `routing` FQCN keys |
| `config/packages/monolog.yaml` | `config/packages/monolog.php` | channels `['!event']`; `when@test` handler override |
| `config/packages/security.yaml` | `config/packages/security.php` | password hasher/provider FQCN keys; firewall arrays; `access_control` list |
| `config/packages/twig.yaml` | `config/packages/twig.php` | `default_path`, `strict_variables` |
| `config/routes.yaml` | `config/routes.php` | seven directory imports with `resource: { path, namespace }` and `type: attribute` |
| `config/routes/test/problem_probe.yaml` | `config/routes/test/problem_probe.php` | `problem_probe` path/controller/methods |
| `config/services.yaml` | `config/services.php` | parameters sourced from `app.toml`; service aliases/definitions/args/tags 1:1 |
| `config/services_test.yaml` | `config/services_test.php` | public test services/fixture tag/alias |
| `.github/workflows/ci.yml` | **retained YAML** | GitHub Actions platform constraint |

## Appendix B — Comparison summary: selected vs rejected approaches

| Approach | Result |
|---|---|
| Native Symfony PHP arrays + `config/app.toml` + `internal/toml` + parity staging | **Selected.** No custom framework loader; uses Symfony's supported PHP config path; TOML remains for app-owned settings and future SStack alignment. |
| Custom runtime `TomlFileLoader` for DI/routing + Kernel overrides | Rejected: would duplicate Symfony YAML loader semantics for services/routes; only YAML-like arrays exist today, and Symfony has no supported TOML loader. |
| Build-time TOML→PHP compiler | Rejected: adds a generation step/artifacts; native PHP array configs are simpler and directly supported. |
| Native PHP config only (no TOML) | Not selected: `config/app.toml` preserves a TOML application-config seam and uses the chosen `internal/toml` parser. |
| SStack CORE-10 parser vendoring | Rejected for this migration: SStack PR #3 is unmerged and has known parser defects; future SStack integration can replace `AppConfig` behind the seam. |

## Appendix C — If literal Symfony TOML is later required

If the requirement changes to make `config/packages/*.toml`, `services.toml` and `routes.toml` the actual runtime files, the following additional work is required:

1. Add a parser abstraction over `internal/toml` and a `TomlFileLoader` for DI that mirrors Symfony `PhpFileLoader`/`YamlFileLoader` array semantics, including `when@<env>`, extension configs, parameters, services, aliases, tags, prototype `resource`/`exclude`, and `null` conventions.
2. Add a `TomlRouteLoader` supported by the routing loader resolver; override `Kernel::getContainerLoader()` (protected DI resolver extension point) and register a routing loader service/tag or override route loading to include `.toml`.
3. Handle FQCN keys via quoted TOML keys (`['SovereignStack\Lms\...']`) and represent YAML `~`/null with an explicit convention (omit/empty table is not always equivalent).
4. Add a TOML 1.0/1.1 conformance test suite and parity tests against PHP config; validate on both MySQL/MariaDB CI engines.
5. Keep this as a separate decision: it is substantially more custom framework surface than the selected native PHP config option and is not part of this plan.
