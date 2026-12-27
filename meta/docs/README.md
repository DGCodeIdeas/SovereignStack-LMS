# SovereignStack-LMS — Documentation Home

This directory contains the project documentation, moved from the former root `docs/` folder. Internal relative links between documents in this folder remain valid.

## Current layout

Application PHP code lives at the project root (`Controller/`, `Model/`, `Repository/`, `Security/`, `Service/`, `Support/`, `Command/`, `Form/`, `Integration/` and `Kernel.php`); `src/` no longer exists. Local server scripts and templates live in `meta/scripts/` (relative: [`../scripts/`](../scripts/)).

## Start here

| If you are… | Start with | Then read |
|---|---|---|
| New to the project / non-technical stakeholder | [Project overview](PROJECT-OVERVIEW.md) | [User guide](USER-GUIDE.md), [Project status](PROJECT-STATUS.md), [Glossary](GLOSSARY.md) |
| A learner, instructor, organisation admin, or platform admin | [User guide](USER-GUIDE.md) | [Project overview](PROJECT-OVERVIEW.md), [Glossary](GLOSSARY.md) |
| A developer, architect, operator, or security reviewer | [Technical manual](TECHNICAL-MANUAL.md) | [Shared infrastructure](SHARED-INFRASTRUCTURE.md), domain docs below, active plans |
| An AI agent (local, cloud, IDE, read-only) | [`AGENTS.md`](../../AGENTS.md) | [AI agent guide](AI-AGENT-GUIDE.md), [Project status](PROJECT-STATUS.md), [Glossary](GLOSSARY.md), [Technical manual](TECHNICAL-MANUAL.md) |
| Looking for current work status | [Project status](PROJECT-STATUS.md) | [Production readiness TODO](PRODUCTION-READINESS-TODO.md), [Hybrid SPA plan](HYBRID-SPA-ARCHITECTURE-PLAN.md), [Mobile-first PWA plan](MOBILE-FIRST-PWA-TRANSFORMATION-PLAN.md) |
| Looking for a term or acronym | [Glossary](GLOSSARY.md) | Relevant domain/plan document |

Root [README](../../README.md) is the top-level project entry point.

## Core handbooks

- [Project overview](PROJECT-OVERVIEW.md) — plain-language purpose, audiences, implemented capabilities, gaps, architecture, status, local trial, and roadmap.
- [User guide](USER-GUIDE.md) — step-by-step flows for learners, instructors/course authors, organisation administrators, platform administrators, and troubleshooting.
- [Technical manual](TECHNICAL-MANUAL.md) — stack, layout, setup, configuration, architecture, domains, routes/BFF, security, UI/SPA, database, testing/CI, operations, readiness, troubleshooting, contribution workflow.
- [AI agent guide](AI-AGENT-GUIDE.md) — authority order, environment fallback, invariants, task playbooks, verification matrix, pitfalls, priority register, stop conditions, handoff template.
- [Project status](PROJECT-STATUS.md) — maintained finished/current/unfinished work snapshot, verification baseline, open decisions, next actions.
- [Glossary](GLOSSARY.md) — project-wide definitions covering architecture, configuration, operations, domains, security, UI/UX, SPA/PWA, testing, migration history, production readiness, and status terms.
- [`AGENTS.md`](../../AGENTS.md) — canonical root context loaded by agents; tool-agnostic rules for local/cloud/IDE/read-only/human-directed sessions.

## Architecture and domain reference

- [Shared infrastructure](SHARED-INFRASTRUCTURE.md) — transactions, DBAL codecs, audit, outbox, errors/problem JSON, correlation, storage, clock, IDs, mail, Messenger prototypes, testing.
- [Identity and organisation](IDENTITY-ORGANISATION.md) — schema, RBAC seeds, registration/verification/reset/login/change-password, tokens, session security, admin guards, organisation isolation.
- [Course content](COURSE-CONTENT.md) — schema, lifecycle, version immutability, ordering, authorisation, HTML sanitisation, presentation routes.
- [Enrollment and learning](ENROLLMENT-LEARNING.md) — schema, version binding, progress rules, completion, optimistic locking, outbox, isolation, routes.
- [SStack MVC service manifest](SSTACK-MVC-SERVICE-MANIFEST.md) — service API inventory, data ownership, tenancy mapping, SStack boundary constraints.
- [Complete architecture specification](SPEC-001-v2.1.md) — historical architecture baseline with 160 + 3 decisions.
- [Temporary MVC migration architecture](TEMPORARY-MVC-MIGRATION-ARCHITECTURE.md) — historical migration/SStack reintegration plan; captured paths preserved.
- [MVC migration tracker](MVC-MIGRATION-TODO.md) — migration progression and relocation notes.
- [Migration baseline](migration-baseline/BASELINE.md) — Phase 0 baseline evidence and route parity checklist.

## UI, SPA, and mobile plans

- [Material Design UI/UX migration](MATERIAL-DESIGN-UI-UX-MIGRATION.md) — UI0/UI1 complete; UI2–UI4 pending.
- [Material Design tokens](MATERIAL-DESIGN-TOKENS.md) — token generation, contrast, self-hosted assets, PUA icon map.
- [Material Design template research](MATERIAL-DESIGN-TEMPLATE-RESEARCH.md) — template comparison and design synthesis.
- [Hybrid SPA architecture plan](HYBRID-SPA-ARCHITECTURE-PLAN.md) — approved MPA + selective SPA islands direction, SPA-0/SPA-1 implemented, SPA-2/SPA-3 pending.
- [Mobile-first PWA transformation plan](MOBILE-FIRST-PWA-TRANSFORMATION-PLAN.md) — product/technical proposal for small-phone-first app-like experience, external UI reference audit, Playwright evidence, shell-only offline boundaries; PWA implementation not approved.

## Operations and production readiness

- [Local server](LOCAL-SERVER.md) — persistent local Apache/systemd toggle, `pkexec` usage, troubleshooting.
- [Local database tuning](LOCAL-DATABASE-TUNING.md) — local MariaDB baseline, measurements, production-only recommendations.
- [Production readiness plan](PRODUCTION-READINESS-PLAN.md) — P0–P5 gap analysis, owners, entry/exit gates, and roadmap.
- [Production readiness TODO](PRODUCTION-READINESS-TODO.md) — maintained progression tracker (P0-CFG complete; remaining P0 next; P1–P5 gated).
- [YAML-to-TOML config migration](YAML-TO-TOML-CONFIG-MIGRATION.md) and [tracker](YAML-TO-TOML-CONFIG-MIGRATION-TODO.md) — completed C0–C4 cutover record.

## Historical and provenance records

Historical snapshots preserve captured facts and may contain pre-relocation `src/`, `docs/`, or `scripts/` paths. Use the current layout above for live work; do not rewrite captured history.

- [Migration history](extraction/migration-history.md)
- [Extraction manifest](extraction/EXTRACTION-MANIFEST.md)
- [Deliverable B change summary](DELIVERABLE-B-CHANGE-SUMMARY.md)
- [Deliverable C traceability matrix](DELIVERABLE-C-TRACEABILITY-MATRIX.md)
- [Deliverable D Phase 1 readiness](DELIVERABLE-D-PHASE1-READINESS.md)
- [Deliverable E outstanding questions](DELIVERABLE-E-OUTSTANDING-QUESTIONS.md)
- [Phase 1 implementation report](PHASE-1-IMPLEMENTATION-REPORT.md)

## Maintenance rules

- Update the relevant current-state documents after every merged change: `README.md`, `PROJECT-STATUS.md`, active plans/trackers, and `GLOSSARY.md` when terminology changes.
- Keep `AGENTS.md`, `AI-AGENT-GUIDE.md`, and `TECHNICAL-MANUAL.md` aligned with implemented behavior.
- Do not rewrite historical snapshots; add current-state or relocation notes instead.
- Do not include secrets, credentials, `.env.local` contents, or test passwords.
- Verify relative links and `ConfigFormatTest` after documentation changes that add links or YAML-like artifacts.
