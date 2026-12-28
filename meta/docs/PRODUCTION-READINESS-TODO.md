# Production Readiness — Progression Tracker

**Plan source of truth:** [`PRODUCTION-READINESS-PLAN.md`](PRODUCTION-READINESS-PLAN.md) (SS-LMS-PROD-PLAN-001 v1.0)
**Baseline:** `main` at `c2a0a8a` (merge of PR #40)
**Tracker started:** 2026-12-23

The baseline above is historical. Current implementation status is recorded in
the root [`README.md`](../../README.md) and the progress log below.

Status legend: `[ ]` not started · `[~]` in progress · `[x]` complete · `[!]` blocked

---

## Current focus

Remaining P0 foundations next (P0-CFG C0–C4 complete). Current code makes organisation-scoped permissions conditional on active membership and lints Twig templates plus dev/test service containers in CI. Material Design 3 **UI0 + UI1 are implemented** (shell, auth/account & error templates live; reusable `.kilo/` UI skills/agents/commands/MCP/plugin active); UI2 (organisation/admin templates) is the next UI slice. A mobile-first LMS and installable PWA proposal is documented, with implementation approval pending; see [MOBILE-FIRST-PWA-TRANSFORMATION-PLAN.md](MOBILE-FIRST-PWA-TRANSFORMATION-PLAN.md). The standalone build is a development/internal foundation until the P0 exit gate passes. Do not start P1–P5 implementation PRs until their entry gates are agreed.

---

## Recorded decisions

| Decision | Value |
|---|---|
| Production model | SStack-hosted later; standalone remains development/reference until hosted parity passes |
| Core scope | Interoperable enterprise LMS (teaching core + standards) |
| Compliance bar | WCAG 2.2 AA + FERPA/GDPR education-privacy programme (counsel/DPO-owned) |
| Enterprise must-haves | SSO/SCIM + public API/webhooks; commerce deferred to owning programme |
| Proof rule | “Production-level” only after P0–P5 exit gates pass with evidence |
| Configuration format | Native Symfony PHP config + `config/app.toml` via `internal/toml ^1.1`; C1–C4 complete, including removal of the unused direct `symfony/yaml` dependency (see `meta/docs/YAML-TO-TOML-CONFIG-MIGRATION-TODO.md`) |
| UI programme | **Approved Material Design 3 migration**: owned M3 token CSS + Twig refresh, selective Expressive, light+dark via `prefers-color-scheme` from `#2457c5`, self-hosted Roboto/Material Symbols; **UI0 + UI1 implemented**, UI2–UI4 pending (see `meta/docs/MATERIAL-DESIGN-UI-UX-MIGRATION.md`, `meta/docs/MATERIAL-DESIGN-TOKENS.md`, `meta/docs/MATERIAL-DESIGN-TEMPLATE-RESEARCH.md`) |
| PR rule | Analyse and merge previous eligible PRs before pushing the next PR |

---

## Phase P0 — Operability, security and quality foundations

### P0-CFG — Configuration format (YAML → native PHP config + TOML app settings)

- [x] C0 research/baseline in `meta/docs/YAML-TO-TOML-CONFIG-MIGRATION-TODO.md` (inventory, Symfony loader findings, parser evaluation, plan + tracker).
- [x] C1: `internal/toml ^1.1` (1.1.3), `AppConfig` loader + `config_php/app.toml`, validation unit tests (11 tests), service exclusion and static/container/audit checks.
- [x] C2: PHP config equivalents under `config_php/` (8 packages, services, services_test, routes, test route) + `ConfigPhpParityTest` (13 tests / 64 assertions green; YAML still active).
- [x] C3: atomic cutover — moved configs into `config/`, deleted the 12 YAML files and `config_php/`, added `ConfigFormatTest`; `.github/workflows/ci.yml` remains the sole YAML exception.
- [x] C3 verification: `RouteParityTest`, container lint, PHPStan/CS, Composer audit, integration + functional passed locally; CI green on MySQL 8.4/MariaDB 12.3 (PR #35).
- [x] C4: removed the unused direct `symfony/yaml` dependency after the PHP/TOML cutover; `ConfigFormatTest` remains the format guard and the redundant `lint:yaml config` CI step is removed.

- [x] Inventory current routes/controllers/services/templates/tests and deployment assets.
- [x] Record decision basis and gap register in the production-readiness plan.
- [x] Add CI linting for Twig templates and both test/dev service containers.
- [x] Require POST plus a valid CSRF token for logout; authenticated GET requests to the baseline route return 405 without changing session state.
- [x] Make single-use token consumption atomic at the storage boundary: `DBALUserTokenRepository::markConsumed` updates only unconsumed rows and rejects a concurrent second consumer with `TokenInvalidException` (fail-closed). Integration race-window and unit coverage added; found by an independent static review (2026-12-28).
- [ ] Assign named owners for SRE/Ops, Security, Privacy/Legal, Accessibility, Product/Instructional Design, Integrations and SStack Architecture.
- [ ] Decide production topology for standalone staging (container/VM/systemd), environments, data residency, RPO/RTO and support model.
- [ ] Harden deployment: secrets/KMS, TLS/HSTS/CSP/security headers, WAF/rate limits, least-privilege service accounts.
- [ ] Data platform: DB HA/backup (PITR), restore drills, migration/rollback runbook, object storage, cache/session store and file backup.
- [ ] Async platform: supervised Messenger consumers, mail queue/retry/dead-letter, outbox relay, scheduler/cron ownership, failed-job alerting.
- [ ] Observability: structured logs, metrics, tracing, error tracking, dashboards, SLOs/error budgets, alert routing, status page, incident/postmortem runbooks.
- [ ] Security programme: OWASP ASVS 5.0.0 mapping/assessment, SAST/DAST/dependency/SBOM gates, pen test, vulnerability SLAs, audit-log export/SIEM.
- [ ] Quality gates: browser e2e tests, automated accessibility checks, visual regression for key flows, load/smoke tests, backup/restore and rollback rehearsals.
- [ ] Root-cause intermittent combined-suite DB-lock flakiness (local MariaDB 11.8.6 vs CI engines) and add a CI guard.
- [ ] P0 exit gate review.

**Exit condition:** staging parity proven; restore + rollback rehearsed; SLO/alerts live; ASVS critical/high findings remediated or risk-accepted; e2e/a11y/load gates in CI; P0-CFG cutover (C1–C3) merged with parity/route/container gates green and no `config/**/*.yaml` remaining.

---

## Phase P1 — Teaching core

- [ ] Curriculum model: learning paths, prerequisites, cohorts/sections, deadlines/extensions/grace periods.
- [ ] Assessments: question banks/items, quizzes/exams, attempts, randomization pools, item-analysis hooks (QTI-ready model).
- [ ] Assignments: instructions/materials, submission types, resubmission/late policy, originality workflow hooks.
- [ ] Grading: rubrics, manual/automatic marking, feedback, moderation, gradebook, transcripts, appeals/regrade audit.
- [ ] Attendance/participation and completion-evidence rules beyond current progress checks.
- [ ] Communication: announcements, calendar/syllabus, reminders, discussions/forums, messaging, notification inbox/preferences.
- [ ] Credentials: certificates, verifiable badges/credentials, expiry/renewal, revoke/reissue, public verification.
- [ ] Media/authoring: managed uploads, media library, virus scanning, image optimization, captions/transcripts, accessible documents, content reuse/import.
- [ ] Fix audit rollback failure-path test coverage for assessment/grade writes.
- [ ] P1 exit gate review (teach → assign/submit → assess/grade → feedback → gradebook/transcript → certificate E2E).

**Exit condition:** complete teaching journey passes functional, accessibility and privacy tests; no HTML-only workaround for assessed work.

---

## Phase P2 — Interoperability

- [ ] Public API: versioned REST (or justified alternative), OAuth2/OIDC client credentials + scopes, pagination, idempotency, rate limits, OpenAPI contract tests.
- [ ] Webhooks: signed enrolment/completion/grade/certificate/user events, retry/dead-letter/replay, event catalogue and docs.
- [ ] LTI 1.3 / Advantage: deployments, OIDC/JWT launches, resource links, context/role claims, NRPS/AGS/Deep Linking (as scoped), conformance fixtures.
- [ ] Learning records: xAPI/cMI5 statement production and LRS forwarding/storage, actor/privacy rules and profiles.
- [ ] Content/assessment exchange: SCORM runtime/import, QTI import/render/score/results, H5P, Common Cartridge import/export.
- [ ] SIS/standards data: OneRoster/SIS exchange, Caliper events, warehouse exports with schema contracts.
- [ ] P2 exit gate review (reference-tool/LRS conformance fixtures per promised standard).

**Exit condition:** promised standards pass conformance-style fixtures; unsupported standards are explicitly documented.

---

## Phase P3 — Identity, privacy, accessibility and localisation

- [ ] Enterprise identity: SAML/OIDC SSO, SCIM provisioning/deprovisioning, MFA/WebAuthn/passkeys/TOTP, breached-password screening, forced reset/rotation.
- [ ] Session/device management, delegated support access/impersonation audit, break-glass admin.
- [ ] Privacy programme: records inventory, lawful-basis/consent mapping, DSAR export/erasure/anonymisation, retention/legal-hold jobs, breach process, DPA/subprocessor pack (counsel-reviewed).
- [ ] Accessibility: WCAG 2.2 AA remediation, ACR/VPAT, ATAG authoring checks, accessible media/documents, keyboard/screen-reader evidence, accessibility statement/feedback route.
- [ ] Localisation: translation workflow/catalogues, locale resolution, date/number/time-zone formatting, RTL layout, pseudo-localisation QA.
- [ ] P3 exit gate review (SSO/SCIM tests, DSAR drill, independent ACR approval).

**Exit condition:** enterprise identity conformance, privacy drills and accessibility evidence are approved by accountable owners.

---

## Phase P4 — Analytics, support and operations maturity

- [ ] Analytics pipeline: event taxonomy, LRS/warehouse flow, data-quality checks, retention for analytics.
- [ ] Dashboards/reports: learner/instructor/org/platform views, custom reports/exports, item/course analysis, at-risk alerts; reconcile to gradebook/LRS sources.
- [ ] Help/onboarding: help centre, guided onboarding, release notes, feedback loop.
- [ ] Support operations: ticket/SLA model, status page, incident comms, feature flags/controlled rollouts.
- [ ] Commerce boundary: confirm entitlements/billing ownership (deferred here unless SStack assigns it); document exclusion.
- [ ] P4 exit gate review.

**Exit condition:** reports reconcile; support/incident processes rehearsed; deferred commerce boundary documented.

---

## Phase P5 — SStack adapter and hosted cutover

- [ ] Host decision: ESPOKE/ISPOKE classification, deployment/isolation model, manifest and resource limits.
- [ ] Adapter: context/identity mapping, routing/PSR-7 integration, database adapter, view/event/mail ownership in `Integration/SStack`.
- [ ] Compatibility proof: MySQL 8.4 + MariaDB 12.3 schema/index/lock parity, migration rehearsal, backup/restore on host storage.
- [ ] Hosted parity suite: auth, courses, assessments, grades, certificates, LTI/xAPI, reports, accessibility and security checks on the host.
- [ ] Cutover/rollback rehearsal, DNS/traffic plan, support handover and contract freeze (versioning/deprecation policy).
- [ ] P5 exit gate review.

**Exit condition:** hosted parity and rollback rehearsals pass; SStack owners accept identity, tenancy, mail/outbox and data ownership.

---

## Parallel programme — Material Design 3 UI migration (approved)

- [x] UI0 Foundation: M3 light/dark tokens from `#2457c5` (`SchemeContent`), CSS layers, self-hosted Roboto (43 KB OFL) + Material Symbols (40 KB PUA subset, Apache-2.0) with licenses, base shell/focus/skip link, base template asset/meta links; contrast/asset checks in `DesignTokensTest` (PR #39).
- [x] UI1 Shell + identity/account: M3 top app bar with `aria-current="page"` and icons, severity-aware flash banners, shared M3 component CSS (`components.css` unlinking `app.css`), centered auth/error cards, `aria-invalid`/`aria-describedby` field error wiring on register/reset/change-password, account details/chips, plus multi-engine template research and reusable `.kilo/` skills/agents/commands/MCP/plugin (PR #40 + PR #41).
- [ ] UI2 Organisation/admin: cards, filter forms, responsive data tables, chips, danger actions.
- [ ] UI3 Course/learning/enrollment: course hierarchy/forms, catalogue, lesson prose, progress tables/forms, error state.
- [ ] UI4 Cleanup/QA: remove legacy CSS selectors/classes, accessibility/dark/reduced-motion/zoom/responsive/visual checks, docs.

**Exit condition:** all 19 templates use the owned M3 token CSS system; accessibility/responsive/route-parity checks pass. UI completion does not close P0–P5 functional gaps.

---

## Verification checklist

- [ ] Functional role journeys pass (learner, instructor, org admin, platform admin; foreign-tenant denial).
- [ ] Browser e2e, accessibility (automated + manual), visual-regression, load/smoke and restore/rollback tests are in CI.
- [ ] Standards fixtures pass for every promised standard (LTI/xAPI/SCORM/QTI/H5P/CC/SIS as scoped).
- [ ] OWASP ASVS assessment has no unaccepted critical/high findings.
- [ ] WCAG 2.2 AA ACR/VPAT approved; DSAR/erasure and breach tabletops executed.
- [ ] Route parity remains green; no schema/behaviour regression outside approved phase scope.
- [x] UI0 tokens/assets: `DesignTokensTest` passes (required light/dark tokens, WCAG AA contrast pairs, local subset fonts, no CDN, base template links/skip link).
- [ ] Material UI (UI1–UI4): WCAG contrast, keyboard/screen-reader, dark mode, reduced motion, 200% zoom and compact/medium/expanded visual checks pass.
- [x] Config format: C2 parity passed before cutover; C3 `ConfigFormatTest`/`RouteParityTest` + container lint green; no `config/**/*.yaml` remains (CI workflow exception only).
- [ ] PHPStan max, CS Fixer, container lint, `ConfigFormatTest`/`RouteParityTest`, Composer audit and full CI (MySQL 8.4 + MariaDB 12.3) pass.

---

## PR sequence

- [x] CFG-C1 — `feat: add TOML application config loader` (`internal/toml`, `AppConfig`, `config_php/app.toml`) — PR #33
- [x] CFG-C2 — `refactor: add PHP config equivalents and parity tests` (`config_php/*`, `ConfigPhpParityTest`) — PR #34
- [x] CFG-C3 — `refactor: cut over config to native PHP and TOML` (move files, delete YAML, `ConfigFormatTest`) — PR #35
- [x] CFG-C4 — remove unused `symfony/yaml` dependency and redundant config YAML lint; document the completed cleanup.
- [ ] P0-a — deployment/secrets/backup foundation
- [ ] P0-b — async mail/outbox + observability
- [ ] P0-c — security/quality gates (e2e, a11y, load, restore)
- [ ] P1-a — curriculum + media/authoring foundations
- [ ] P1-b — assessments/assignments/grading
- [ ] P1-c — communication + credentials
- [ ] P2-a — public API + webhooks
- [ ] P2-b — LTI 1.3/Advantage
- [ ] P2-c — xAPI/LRS + SCORM/QTI/H5P/CC
- [ ] P3-a — SSO/SCIM/MFA
- [ ] P3-b — privacy/DSAR/retention
- [ ] P3-c — accessibility ACR + i18n/RTL
- [ ] P4 — analytics/support/operations maturity
- [ ] P5 — SStack adapter + hosted cutover
- [x] UI0 — `feat: add Material 3 token foundation` (tokens, base CSS, self-hosted fonts/icons) — PR #39
- [x] UI1 — `feat: migrate shell and identity/account UI to Material 3` — PR #40 + PR #41 (research, `.kilo/` ecosystem & full visible M3 cutover)
- [ ] UI2 — `feat: migrate organisation and admin UI to Material 3`
- [ ] UI3 — `feat: migrate course, learning and enrollment UI to Material 3`
- [ ] UI4 — `docs: complete Material Design 3 UI migration` (cleanup, accessibility/visual QA)

Rule: analyse and merge each previous eligible PR before pushing the next PR.

---

## Open decisions and blockers

| Item | Owner | Status |
|---|---|---|
| Named phase owners and launch window/budget | Repository owner | Pending at programme kickoff |
| Browser E2E tooling and CI runner (the repository has no Node toolchain) | Engineering + Product | Pending an explicit tooling decision |
| Production topology, data residency, RPO/RTO and support model | SRE + Legal/DPO | Pending P0 |
| Identity provider choice (SAML/OIDC/SCIM) and MFA policy | Security + SStack Authority | Pending P3 |
| Standards certification scope (which LTI/SCORM/xAPI/QTI profiles are promised) | Product + Integrations | Pending P2 entry |
| Retention periods, legal holds and DSAR SLAs | Privacy counsel/DPO | Pending P3 |
| Accessibility target evidence (ACR author/reviewer) | Accessibility Lead | Pending P3 |
| Commerce/entitlement ownership | Product + SStack Authority | Deferred from LMS plan |
| ESPOKE/ISPOKE and host deployment model | SStack Architecture Authority | Pending P5 |
| Config staging/`AppConfig` details and `symfony/yaml` retention | Engineering | Resolved for C1–C4: `config_php/` staging removed, `Support/Config/AppConfig.php` schema implemented, and unused direct YAML dependency removed after clean-install/full-suite verification |
| Material UI owners/assets (Designer/Accessibility reviewer, font/icon source and licenses) | Design/UX + Accessibility | UI0 assets resolved (self-hosted Roboto OFL + Material Symbols Apache-2.0 subset); design/accessibility review pending UI2–UI4 |
| Mobile device/browser floor, role-task parity, and PWA/offline scope | Product + Engineering + Accessibility + Privacy/Security | Mobile-first proposal documented; target-user research and implementation decision pending |

---

## Progress log

| Date | Update |
|---|---|
| 2026-12-23 | Plan and tracker created from the production-gap research; P0 is the next focus; no production-readiness code implemented yet. |
| 2026-12-23 | YAML-to-TOML config migration fused into P0 as P0-CFG (C1–C4); detailed config checklist remains in `meta/docs/YAML-TO-TOML-CONFIG-MIGRATION-TODO.md`. |
| 2026-12-23 | P0-CFG C1 implemented: `internal/toml`, `AppConfig`, `config_php/app.toml`, tests; YAML remains active; next C2 after C1 merge. |
| 2026-12-24 | P0-CFG C2 implemented: PHP config mirrors + `ConfigPhpParityTest`; YAML remains active; next C3 cutover. |
| 2026-12-24 | P0-CFG C3 implemented: PHP/TOML configs active, 12 YAML configs deleted, `ConfigFormatTest` guard added; local checks green; CI pending PR C3. |
| 2026-12-24 | Material Design UI programme fused into production readiness (PR #37); UI implementation pending. |
| 2026-12-24 | Material UI0 foundation implemented (PR #39): M3 light/dark tokens, base CSS/layers/skip link, self-hosted Roboto 43 KB + Material Symbols 40 KB subset, `DesignTokensTest`; UI1–UI4 pending. |
| 2026-12-24 | Multi-engine Material Design template research documented, reusable `.kilo/` skills/agents/commands/MCP/plugin created, and full visible Material UI1 cutover (`app.css` unlinked, `aria-current`/`aria-invalid`/`aria-describedby`, severity-aware banners) implemented (PR #40 + PR #41). |
| 2026-12-25 | Root layout relocation merged (PR #43): application code moved from `src/` to the project root; `docs/` and `scripts/` moved under `meta/` (PR #44) with current paths/links updated. |
| 2026-12-26 | SPA-0 security and HTTP guardrails implemented: `/spa-api/` JSON 401 entry point/session revocation, JSON/same-origin/CSRF mutation guard, no-store authenticated/API caching, CSP/Referrer/nosniff/DENY headers; SPA-1–SPA-3 pending. |
| 2026-12-26 | SPA-1 learner workspace island implemented: `/spa-api/v1/enrollments/**` BFF endpoints, shared workspace query, progressive lesson player with deep-linked lesson selection, async progress/complete/cancel, 409 reload flow, and server-rendered fallback; SPA-2–SPA-3 pending. |
| 2026-12-26 | Organisation-scoped role permissions now require active membership, so ending membership removes scoped access immediately in existing sessions; integration and functional regression coverage added. CI now lints Twig templates and both test/dev containers; cross-engine CI remains pending for this branch. |
| 2026-12-26 | PR #49 merged after MySQL 8.4, MariaDB 12.3, and static/unit CI passed. |
| 2026-12-26 | Mobile-first LMS and installable PWA transformation proposal documented for small-phone, low-data, and intermittent-connectivity use; it does not approve implementation, service-worker caching, or offline learning. |
| 2026-12-26 | Audited all retained material-kit and MDB references; the mobile proposal now defines a stable app-like shell and continuity behavior using owned M3 and focused islands, without importing third-party runtime assets. |
| 2026-12-26 | Added maintained `meta/docs/PROJECT-STATUS.md`: finished work through PR #53, current P0/UI/SPA/mobile state, unfinished P0–P5 work, open decisions, verification baseline, and next actions. |
| 2026-12-26 | Added maintained `meta/docs/GLOSSARY.md` for architecture, security, UI/UX, SPA/PWA, testing, and production-readiness terminology. |
| 2026-12-26 | P0-CFG C4 completed: removed the unused direct `symfony/yaml` dependency and `lint:yaml config` CI step; `ConfigFormatTest` remains the project YAML guard. |
| 2026-12-26 | Logout now requires POST and Symfony CSRF validation; authenticated GET `/logout` requests return 405 without ending the session, preserving route parity. |
