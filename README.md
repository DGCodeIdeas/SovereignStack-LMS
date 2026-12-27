# SovereignStack LMS

**Standalone Learning Management System** — an independent LMS foundation extracted from [DGLab](https://github.com/DGCodeIdeas/DGLab). Production-readiness work is tracked in [`meta/docs/PRODUCTION-READINESS-PLAN.md`](meta/docs/PRODUCTION-READINESS-PLAN.md); the app is not yet certified for production for the interoperable enterprise LMS scope.

[![CI](https://github.com/DGCodeIdeas/SovereignStack-LMS/actions/workflows/ci.yml/badge.svg)](https://github.com/DGCodeIdeas/SovereignStack-LMS/actions/workflows/ci.yml)

## Status

**Gates 2A–2F, the temporary MVC + domain-derived cleanup migrations, the YAML-to-TOML configuration cutover, and the root-layout relocation are complete.** PR #1 is closed as superseded by the merged foundation work.

- **Architecture:** feature-grouped MVC at the project root (`Controller`, `Service`, `Model`, `Repository`, `Security`, `Support`, `Command`, `Form`, `Integration/SStack`, `Kernel.php`); `src/` is removed, and documentation and local-server scripts live under `meta/`. Legacy domain/application/infrastructure/presentation and root `Shared` trees are removed.
- **Configuration:** native Symfony PHP array configs plus `config/app.toml` (parsed with `internal/toml` 1.1.3); no config YAML or direct YAML parser dependency remains. `.github/workflows/ci.yml` is the sole YAML platform exception.
- **Organisation access:** organisation-scoped roles grant permissions only while the user has an active membership; global role assignments remain effective. Existing course-instructor assignments are separate course-level grants.
- **Authentication:** logout is a POST with a Symfony CSRF token. Authenticated requests to the baseline `GET /logout` route return 405 without ending the session; the route remains for route parity.
- **Production readiness:** P0–P5 programme tracked in [`meta/docs/PRODUCTION-READINESS-PLAN.md`](meta/docs/PRODUCTION-READINESS-PLAN.md) and [`meta/docs/PRODUCTION-READINESS-TODO.md`](meta/docs/PRODUCTION-READINESS-TODO.md); **P0-CFG is complete**, while the remaining P0 operability/security/quality foundations are next. Target scope is an SStack-hosted interoperable enterprise LMS with WCAG 2.2 AA + FERPA/GDPR, SSO/SCIM and API/webhooks; commerce is deferred.
- **UI:** Material Design 3 **UI0 + UI1 are implemented** (`public/assets/css/{tokens,material-symbols,base,components}.css` in light/dark mode, M3 top app bar with active state and skip link, severity-aware flash banners, centered auth/error cards, M3 fields/buttons/chips, and M3 token styling for shared tables/cards; `base.html.twig` no longer loads `app.css`), backed by multi-engine template research (`meta/docs/MATERIAL-DESIGN-TEMPLATE-RESEARCH.md`), reusable `.kilo/` skills/agents/commands/MCP/plugin, and UI2–UI4 template cleanups pending (`meta/docs/MATERIAL-DESIGN-UI-UX-MIGRATION.md`, `meta/docs/MATERIAL-DESIGN-TOKENS.md`).
- **Hybrid SPA and mobile:** SPA-0 security/HTTP guardrails (PR #47) and SPA-1 learner workspace island (PR #48) are implemented; SPA-2 (Course Authoring Studio) and SPA-3 (catalogue/organisation filtering & QA) remain pending. A mobile-first, installable PWA transformation is documented as a proposal, including app-like navigation/continuity and an audit of retained UI references; no PWA manifest, service worker, or offline cache is implemented or approved. See [Mobile-First LMS and Installable PWA Transformation Plan](meta/docs/MOBILE-FIRST-PWA-TRANSFORMATION-PLAN.md).
- **Project status snapshot:** see [`meta/docs/PROJECT-STATUS.md`](meta/docs/PROJECT-STATUS.md) for the maintained finished/current/unfinished work view, verification baseline, open decisions, and next actions.
- **Baseline:** tagged `mvc-baseline-2026-12-13`; migration history is in [`meta/docs/MVC-MIGRATION-TODO.md`](meta/docs/MVC-MIGRATION-TODO.md), [`meta/docs/TEMPORARY-MVC-MIGRATION-ARCHITECTURE.md`](meta/docs/TEMPORARY-MVC-MIGRATION-ARCHITECTURE.md), and [`meta/docs/SSTACK-MVC-SERVICE-MANIFEST.md`](meta/docs/SSTACK-MVC-SERVICE-MANIFEST.md).

- **Specification version:** 2.1 (revised)
- **Architecture decisions:** 163 approved (A-001–A-040, D-001–D-040, E-001–E-040, ADR-001–ADR-040, DB-041–DB-043)
- **Source baseline:** DGLab `543329ed84a2148308e0cc455ac7e2fe27cf35f4` (verified 2026-11-14); the handover's `25d4e96…`/`b153ab8…` were stale/incorrect, and `543329e…` is the verified shared `main`.

## Technology stack

| Layer | Technology |
|---|---|
| Language | PHP 8.4 |
| Framework | Symfony 7.4.27 |
| Architecture | Modular Monolith |
| Database access | Doctrine DBAL 4.5.1 (no ORM) |
| Migrations | Doctrine Migrations 3.9.8 |
| Primary database | MySQL 8.4 LTS |
| Alternative database | MariaDB 12.3 LTS (first-class supported) |
| Test framework | PHPUnit 11.5 |
| Static analysis | PHPStan 1.12 |
| UUID generation | Symfony UID (`symfony/uid`), UUIDv7 |
| Configuration | Native Symfony PHP array config + `config/app.toml` via `internal/toml` 1.1.3 (no config YAML) |
| Rich-text editor | Sanitised HTML textarea; HugeRTE integration is a planned follow-up (not yet implemented) |
| Frontend | Twig + owned Material Design 3 CSS (`public/assets/css/{tokens,material-symbols,base,components}.css`, light/dark, self-hosted Roboto/Material Symbols; UI0 + UI1 complete, UI2–UI4 template cleanup pending) + dependency-free ES module SPA islands (SPA-0/SPA-1 implemented); no Bootstrap or JS framework |
| CI/CD | GitHub Actions (`.github/workflows/ci.yml`, sole remaining YAML) |

## Quick start

```bash
composer install
cp .env .env.local   # .env is committed for local development; use .env.local for overrides
php bin/console doctrine:migrations:migrate
php -S 127.0.0.1:8000 -t public
# or, with the Symfony CLI:
symfony server:start
```

## Local development server

A persistent local Apache instance is available on **http://127.0.0.1:8082**:

```bash
./meta/scripts/lms-server enable      # install + enable at boot + start (pkexec)
./meta/scripts/lms-server toggle      # start/stop
./meta/scripts/lms-server status      # service + /health + /ready
./meta/scripts/lms-server logs
./meta/scripts/lms-server disable     # stop + remove boot autostart
```

Privileged actions use `pkexec`, never `sudo`. See
[`meta/docs/LOCAL-SERVER.md`](meta/docs/LOCAL-SERVER.md) for paths, persistence,
troubleshooting and port changes.

## Test commands

| Command | Purpose |
|---|---|
| `composer test` | Unit and architecture suites |
| `composer test:integration` | Integration suite (requires `DATABASE_URL`) |
| `composer static-analysis` | PHPStan at level max |
| `composer cs-check` | PHP-CS-Fixer dry run |

The service-level admin concurrency integration test requires the `pcntl` extension.
It is available in the CI PHP runtime and in the local PHP 8.4 installation; on
platforms without `pcntl`, that test is skipped rather than treated as a
failure. Run the functional suite with `vendor/bin/phpunit --testsuite functional`.
CI also lints Twig templates and the service container in both `test` and `dev` environments.

## Database support

Both **MySQL 8.4** and **MariaDB 12.3** are mandatory targets. Integration tests must run against both engines; CI enforces this with a matrix. SQLite is not acceptable.

## Health endpoints

| Endpoint | Purpose |
|---|---|
| `/health` | Liveness probe |
| `/ready` | Readiness probe (checks the database) |

## Documentation

The complete architecture specification and supporting deliverables are in [`meta/docs/`](meta/docs/) (see also [`meta/README.md`](meta/README.md) and [`meta/docs/README.md`](meta/docs/README.md)):

- [`meta/docs/PROJECT-OVERVIEW.md`](meta/docs/PROJECT-OVERVIEW.md) — Plain-language project overview for non-technical and new readers: purpose, users, capabilities, gaps, architecture, status, and roadmap
- [`meta/docs/USER-GUIDE.md`](meta/docs/USER-GUIDE.md) — Role-based guide for learners, instructors/authors, organisation admins, platform admins, and troubleshooting
- [`meta/docs/TECHNICAL-MANUAL.md`](meta/docs/TECHNICAL-MANUAL.md) — Complete technical reference: stack, layout, setup, configuration, architecture, domains, routes/BFF, security, UI/SPA, database, testing/CI, operations, and contribution workflow
- [`meta/docs/AI-AGENT-GUIDE.md`](meta/docs/AI-AGENT-GUIDE.md) — AI-agent operating manual: reading order, environment fallback, invariants, task playbooks, verification matrix, pitfalls, and handoff template
- [`meta/docs/PROJECT-STATUS.md`](meta/docs/PROJECT-STATUS.md) — Maintained project status snapshot: finished work, current focus, unfinished work, verification baseline, open decisions, and next actions
- [`meta/docs/GLOSSARY.md`](meta/docs/GLOSSARY.md) — Project-wide glossary covering architecture, configuration, domains, local operations, security, UI/UX, SPA/PWA, testing, migration, and production-readiness terms
- [`meta/docs/README.md`](meta/docs/README.md) — Documentation home organized by audience and topic
- [`meta/docs/SHARED-INFRASTRUCTURE.md`](meta/docs/SHARED-INFRASTRUCTURE.md) — Support infrastructure: transactions, error codes, problem responses, correlation IDs, file storage
- [`meta/docs/IDENTITY-ORGANISATION.md`](meta/docs/IDENTITY-ORGANISATION.md) — Identity and organisation: schema, RBAC seed catalogue, authentication, tokens, security, and organisation isolation
- [`meta/docs/COURSE-CONTENT.md`](meta/docs/COURSE-CONTENT.md) — Course content: schema, lifecycle, version immutability, ordering, authorisation, sanitisation and presentation routes
- [`meta/docs/ENROLLMENT-LEARNING.md`](meta/docs/ENROLLMENT-LEARNING.md) — Enrollment and learning: schema, version binding, progress rules, completion, outbox writer, isolation and routes
- [`meta/docs/LOCAL-SERVER.md`](meta/docs/LOCAL-SERVER.md) — Persistent local Apache/systemd toggle, pkexec usage and troubleshooting
- [`meta/docs/LOCAL-DATABASE-TUNING.md`](meta/docs/LOCAL-DATABASE-TUNING.md) — Local MariaDB baseline, measurements and production-only recommendations
- [`meta/docs/TEMPORARY-MVC-MIGRATION-ARCHITECTURE.md`](meta/docs/TEMPORARY-MVC-MIGRATION-ARCHITECTURE.md) — Temporary MVC migration and SStack reintegration plan (SS-LMS-ARCH-MVC-002 v2.0)
- [`meta/docs/MVC-MIGRATION-TODO.md`](meta/docs/MVC-MIGRATION-TODO.md) — MVC migration progression tracker
- [`meta/docs/migration-baseline/BASELINE.md`](meta/docs/migration-baseline/BASELINE.md) — Phase 0 baseline evidence and route parity checklist
- [`meta/docs/SSTACK-MVC-SERVICE-MANIFEST.md`](meta/docs/SSTACK-MVC-SERVICE-MANIFEST.md) — MVC service/API manifest, data ownership and SStack integration seam
- [`meta/docs/YAML-TO-TOML-CONFIG-MIGRATION.md`](meta/docs/YAML-TO-TOML-CONFIG-MIGRATION.md) — Config migration plan (C3 cutover and C4 dependency cleanup complete: native PHP config + TOML app settings)
- [`meta/docs/YAML-TO-TOML-CONFIG-MIGRATION-TODO.md`](meta/docs/YAML-TO-TOML-CONFIG-MIGRATION-TODO.md) — Config migration tracker (C0–C4 complete)
- [`meta/docs/MATERIAL-DESIGN-UI-UX-MIGRATION.md`](meta/docs/MATERIAL-DESIGN-UI-UX-MIGRATION.md) — Material Design 3 UI/UX migration plan (UI0 + UI1 implemented; UI2–UI4 pending)
- [`meta/docs/MATERIAL-DESIGN-TOKENS.md`](meta/docs/MATERIAL-DESIGN-TOKENS.md) — M3 token generation, contrast checks, self-hosted fonts/icons, licenses and PUA map
- [`meta/docs/MATERIAL-DESIGN-TEMPLATE-RESEARCH.md`](meta/docs/MATERIAL-DESIGN-TEMPLATE-RESEARCH.md) — Multi-engine Material Design UI/UX template research and design synthesis
- [`meta/docs/HYBRID-SPA-ARCHITECTURE-PLAN.md`](meta/docs/HYBRID-SPA-ARCHITECTURE-PLAN.md) — Hybrid MPA + SPA islands architecture and security edge-case plan (SPA-0 guardrails and SPA-1 learner workspace island implemented; SPA-2–SPA-3 pending)
- [`meta/docs/MOBILE-FIRST-PWA-TRANSFORMATION-PLAN.md`](meta/docs/MOBILE-FIRST-PWA-TRANSFORMATION-PLAN.md) — Mobile-first LMS and optional installable PWA proposal, including app-like continuity, small-phone evidence, low-data resilience, and the retained external UI reference audit (implementation approval pending)
- [`meta/docs/PRODUCTION-READINESS-PLAN.md`](meta/docs/PRODUCTION-READINESS-PLAN.md) — Production readiness gap analysis and P0–P5 roadmap
- [`meta/docs/PRODUCTION-READINESS-TODO.md`](meta/docs/PRODUCTION-READINESS-TODO.md) — Production readiness progression tracker (P0-CFG complete; P0 foundations next)
- [`meta/docs/SPEC-001-v2.1.md`](meta/docs/SPEC-001-v2.1.md) — Complete architecture specification (160 + 3 decisions)
- [`meta/docs/DELIVERABLE-B-CHANGE-SUMMARY.md`](meta/docs/DELIVERABLE-B-CHANGE-SUMMARY.md) — Change summary
- [`meta/docs/DELIVERABLE-C-TRACEABILITY-MATRIX.md`](meta/docs/DELIVERABLE-C-TRACEABILITY-MATRIX.md) — Decision traceability matrix
- [`meta/docs/DELIVERABLE-D-PHASE1-READINESS.md`](meta/docs/DELIVERABLE-D-PHASE1-READINESS.md) — Phase 1 readiness report
- [`meta/docs/DELIVERABLE-E-OUTSTANDING-QUESTIONS.md`](meta/docs/DELIVERABLE-E-OUTSTANDING-QUESTIONS.md) — Outstanding questions
- [`meta/docs/PHASE-1-IMPLEMENTATION-REPORT.md`](meta/docs/PHASE-1-IMPLEMENTATION-REPORT.md) — Phase 1 implementation report
- [`meta/docs/extraction/EXTRACTION-MANIFEST.md`](meta/docs/extraction/EXTRACTION-MANIFEST.md) — Extraction manifest
- [`meta/docs/extraction/migration-history.md`](meta/docs/extraction/migration-history.md) — Migration history

## Extraction strategy

**Copy, not move.** The LMS implementation in DGLab becomes a frozen reference copy after extraction. This repository becomes the authoritative implementation. There is no ongoing two-way synchronisation between the repositories.

## License

Apache-2.0. See [`LICENSE`](LICENSE).

## Repository governance

- Protected `main` branch (to be configured)
- Reviewed pull requests required
- All 163 architectural decisions are the approved baseline
- Implementation proceeds phase by phase against that baseline
