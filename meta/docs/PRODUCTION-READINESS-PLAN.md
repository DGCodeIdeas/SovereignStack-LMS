# Production Readiness Plan — Interoperable Enterprise LMS

| Field | Value |
|---|---|
| Document ID | SS-LMS-PROD-PLAN-001 |
| Version | 1.0 — implementation-ready proposal |
| Date | 2026-12-23 |
| Baseline | `main` at `9f0175b` (merge of PR #41); MVC, domain cleanup, P0-CFG config cutover (C0–C3) and M3 UI0+UI1 are implemented; remaining P0 foundations and UI2–UI4 are pending |
| Related documents | `meta/docs/TEMPORARY-MVC-MIGRATION-ARCHITECTURE.md`, `meta/docs/SSTACK-MVC-SERVICE-MANIFEST.md`, `meta/docs/MVC-MIGRATION-TODO.md`, `meta/docs/YAML-TO-TOML-CONFIG-MIGRATION.md`, `meta/docs/MATERIAL-DESIGN-UI-UX-MIGRATION.md`, `meta/docs/MATERIAL-DESIGN-TEMPLATE-RESEARCH.md`, `meta/docs/HYBRID-SPA-ARCHITECTURE-PLAN.md`, `meta/docs/MOBILE-FIRST-PWA-TRANSFORMATION-PLAN.md` |
| Tracker | `meta/docs/PRODUCTION-READINESS-TODO.md` |
| Status | Proposed; no production-readiness code implemented yet |

**Current-state note (2026-12-26):** The baseline and verified-current-state
sections below record the plan's original PR #41 snapshot. Since that snapshot,
P0-CFG C0–C4, UI0/UI1, SPA-0 and SPA-1 have been implemented. P0-CFG C4 removed
the unused direct `symfony/yaml` dependency after clean-install/full-suite
verification; `ConfigFormatTest` guards the project YAML rule. Current code
makes organisation-scoped role permissions depend on active membership and adds Twig
plus dev/test container linting to CI. Logout now requires POST and a valid CSRF
token; authenticated requests to the baseline GET route return 405 without
changing session state. The P0 operational, security and quality exit gate
remains open; see the current
[README](../../README.md) and [progress tracker](PRODUCTION-READINESS-TODO.md)
for live status. A [mobile-first LMS and installable PWA transformation proposal](MOBILE-FIRST-PWA-TRANSFORMATION-PLAN.md) now defines small-phone and low-connectivity requirements; implementation approval remains pending.

---

## 1. Decision basis

The target is **not** the current standalone LMS alone. The owner decisions for this plan are:

| Decision | Selected value |
|---|---|
| Production deployment model | **SStack-hosted later**; standalone LMS remains the development/reference deployment until the SStack adapter and hosted cutover gates pass |
| Core learning scope | **Interoperable enterprise LMS**: full teaching core plus standards-based interoperability |
| Compliance/accessibility bar | **WCAG 2.2 AA + FERPA/GDPR education-privacy programme** |
| Enterprise must-haves | **SSO/SCIM + public API/webhooks**; commerce is deferred (entitlements/billing owned outside this plan unless SStack assigns them) |
| Configuration format | **Native Symfony PHP config + `config/app.toml` via `internal/toml ^1.1`**; C1–C3 cutover complete (dual-read parity in `config_php/`, then atomic cutover). `.github/workflows/ci.yml` remains YAML (platform exception). Tracked as **P0-CFG** (§6) and detailed in `meta/docs/YAML-TO-TOML-CONFIG-MIGRATION.md` / `meta/docs/YAML-TO-TOML-CONFIG-MIGRATION-TODO.md` |
| UI programme | **Approved Material Design 3 migration**: owned M3 token CSS + Twig refresh, selective Expressive, light+dark via `prefers-color-scheme` from seed `#2457c5`, self-hosted Roboto/Material Symbols; **UI0 + UI1 implemented**, UI2–UI4 pending (§6 UI). Detailed in `meta/docs/MATERIAL-DESIGN-UI-UX-MIGRATION.md`, `meta/docs/MATERIAL-DESIGN-TOKENS.md` and `meta/docs/MATERIAL-DESIGN-TEMPLATE-RESEARCH.md` |
| Proof standard | “Production-level” may be claimed only after the Definition of Done in §10 passes with evidence |

This plan does **not** provide legal advice. FERPA/GDPR/operator obligations require privacy counsel/DPO review, data-controller/processor mapping and jurisdiction-specific decisions before any public or institutional production launch.

---

## 2. Verified current baseline

Evidence was inspected in the repository (not accepted from titles or prior summaries).

### 2.1 Present and working

- Routes/controllers/services/templates: auth/account, dashboard, organisations/memberships, course authoring/learning, enrolment/progress/completion, platform admin, health/readiness.
- Security basics: Symfony form login with CSRF (hidden `_csrf_token` on mutating forms), login throttling (5 attempts / 15 minutes), `failed_login_count`/`locked_until` fields, session revocation subscriber, password policy helpers, permission checks in services, organisation-scoped queries, audit + outbox writes in the same transaction.
- Course lifecycle: draft → review → publish (immutable versions, row-locked publish), archive/new draft, instructors, rich lesson HTML sanitization.
- Tests/tooling: PHPUnit unit/architecture/integration/functional plus `ConfigFormatTest`/`RouteParityTest` guards, PHPStan level max, PHP-CS-Fixer, Composer audit/validate, container lint in CI, MySQL 8.4 + MariaDB 12.3 integration matrix.
- Docs: architecture, tracer, migration baselines, identity/organisation, course content, enrollment/learning and shared-infrastructure notes.

### 2.2 Verified absences (search + route/service/template inventory)

- **Teaching/assessment:** no quiz/exam/question-bank/assignment/submission/grading/rubric/gradebook/transcript/attendance controllers, services, routes or templates.
- **Media/content pipeline:** no upload/media library/video/audio/caption/transcode/thumbnail/virus-scan pipeline; lessons are sanitized HTML + metadata. Storage classes exist, but no upload workflow was found.
- **Interoperability:** no SCORM runtime, xAPI LRS/statements, cMI5, QTI rendering/scoring, H5P, Common Cartridge import/export, LTI launch/service endpoints, OneRoster/SIS, Caliper or public REST/GraphQL API.
- **Communication:** no notification inbox, announcements, calendar/deadlines, discussions/forums, messaging/chat, reminders or webhooks.
- **Enterprise identity:** no SAML/OIDC SSO, SCIM provisioning, MFA/WebAuthn/passkeys/TOTP, breached-password screening, device/session management UI or directory sync.
- **Commerce:** no catalogue entitlements, checkout, subscriptions, invoices/tax/refunds or coupon/trial logic (explicitly deferred in this plan).
- **Analytics/support:** no learner/instructor/admin dashboards beyond simple lists, no custom reports/exports, item analytics, at-risk alerts, help centre, onboarding or status page.
- **Accessibility/i18n:** templates are hardcoded English; no translations, RTL, locale/time-zone handling, accessibility audit/ACR/VPAT, screen-reader/keyboard test programme or accessible-document workflow was found. The approved Material Design plan is **not implemented**.
- **Operations:** no Dockerfile/compose/IaC; the only deployment assets are a local Apache config template and systemd launcher bound to `127.0.0.1:8082`; sessions are file-backed; mail is sent synchronously in auth flows; the outbox has no relay/worker; Messenger is configured for prototype messages, not supervised production consumers. No backup/restore artefacts or drills were found.
- **Quality evidence:** no browser e2e, accessibility, visual-regression, load/chaos or backup-restore test tooling in Composer/PHPUnit configuration. Local combined-suite execution has intermittently shown fork/DB-lock flakiness; CI is the authoritative gate.

### 2.3 Production blockers

The current build may be a credible **standalone foundation**, but it must not be described as a production-level LMS until at least **P0–P3** pass their exit gates for the chosen SStack-hosted enterprise scope.

---

## 3. Standards and evidence baseline

| Baseline | Requirement used in this plan |
|---|---|
| **WCAG 2.2** (W3C Recommendation, 2023; ISO/IEC 40500:2025; EN 301 549 direction) | Target **AA** conformance for web content and authoring flows; produce an Accessibility Conformance Report (ACR/VPAT), remediate blockers, and test keyboard/screen-reader/zoom/reduced-motion/dark-mode. |
| **OWASP ASVS 5.0.0** (2025) | Use as the security-verification yardstick; map controls to ASVS requirements using `v5.0.0-<chapter>.<section>.<requirement>` identifiers; no production claim without an ASVS assessment and remediation of critical/high findings. |
| **IMS LTI 1.3 / LTI Advantage** | Platform/tool deployments, OIDC third-party login, signed JWT launches, `deployment_id`, `resource_link`, context/user/role claims, services (NRPS/AGS/Deep Linking) and HTTPS security framework expectations. |
| **xAPI (ADL)** | Experience API data model and LRS processing/security parts; production interoperability requires statement production/forwarding to an LRS with actor/verb/object semantics and privacy controls. |
| **SCORM / QTI / H5P / Common Cartridge** | Enterprise content/assessment interoperability baseline for packaged content, item exchange/rendering/scoring and interactive content. Implement behind conformance fixtures, not ad-hoc importers. |
| **FERPA / GDPR (and counsel-confirmed local law)** | Education-record privacy, consent/disclosure accounting, access/export/erasure/anonymisation, retention/legal hold, breach process, processor/subprocessor inventory and operator runbooks. Legal review required. |

---

## 4. Definition of “production-level” for this programme

A production claim is allowed only when **all** are true:

1. The P0–P5 exit gates in §6 pass with recorded evidence (tests, drills, audits, conformance fixtures or certificates where required).
2. A named owner accepts residual P1/P2 risks, support SLAs and incident/on-call ownership.
3. Data-protection impact assessment, retention schedule, subprocessor list and accessibility ACR are approved by the responsible product/legal stakeholders.
4. Hosted parity is demonstrated on the SStack target environment (or, if launched standalone temporarily, the same operability gates pass on the standalone topology and the limitation is documented).
5. Rollback, restore, breach and incident rehearsals have been executed, not merely written down.

---

## 5. Gap register (condensed)

| ID | Gap | Severity | Phase |
|---|---|---|---|
| GAP-01 | No production deployment topology, IaC/container/systemd hardening, staging parity, secrets/KMS, DB HA, object storage/CDN, cache/session strategy | P0 blocker | P0 |
| GAP-02 | No backup/restore, DR, RPO/RTO, rollback drills or data-residency plan | P0 blocker | P0 |
| GAP-03 | No observability: metrics, tracing, error tracking, alerting, SLOs, status page, runbooks | P0 blocker | P0 |
| GAP-04 | Async work not productionised: synchronous auth mail, outbox without relay, prototype-only Messenger routing, no supervised workers/scheduler | P0 blocker | P0 |
| GAP-05 | Security programme incomplete: MFA/passkeys, SSO/SCIM, breached passwords, audit export/SIEM, IP allowlisting, pen-test/ASVS evidence | P0 blocker | P0/P3 |
| GAP-06 | Assessments/assignments/grading/feedback/gradebook/transcripts absent | P0 blocker | P1 |
| GAP-07 | Certificates/badges, cohorts/paths/prerequisites, attendance, deadlines/extensions absent | P0/P1 | P1 |
| GAP-08 | Media/upload pipeline, AV scanning, captions/transcripts, thumbnails/transcoding absent | P0/P1 | P1 |
| GAP-09 | Discussions, announcements, calendar, notifications/reminders, messaging absent | P1 | P1 |
| GAP-10 | Public API/webhooks absent | P0 for enterprise scope | P2 |
| GAP-11 | LTI 1.3/Advantage, SCORM/xAPI/cMI5/QTI/H5P/Common Cartridge absent | P0 for enterprise scope | P2 |
| GAP-12 | SIS/OneRoster/Caliper and warehouse exports absent | P1 | P2/P4 |
| GAP-13 | Analytics/reporting/at-risk/item analysis absent | P1 | P4 |
| GAP-14 | WCAG 2.2 AA evidence, ATAG authoring checks, accessible documents absent | P0 blocker | P3 |
| GAP-15 | FERPA/GDPR workflows (DSAR, erasure, retention, consent, breach, DPA) not implemented | P0 blocker | P3 |
| GAP-16 | i18n/l10n/RTL, locale/date/time-zone handling absent | P1 | P3 |
| GAP-17 | Enterprise identity provisioning (SAML/OIDC/SCIM) absent | P0 for enterprise scope | P3 |
| GAP-18 | Commerce/entitlements absent | Deferred by decision | — |
| GAP-19 | Help/onboarding/support/status absent | P1 | P4 |
| GAP-20 | E2E/a11y/visual/load/chaos/restore-rehearsal tests absent; intermittent combined-suite DB-lock flakiness observed locally | P0 quality gate | P0 |
| GAP-21 | 12 `config/**/*.yaml` files remain; no validated TOML app-config/`AppConfig` seam for secrets/hosting parity | P0 foundation | P0-CFG |

---

## 6. Phased plan

Owners are role placeholders. Replace with named people at programme kickoff; do not start implementation PRs for a phase until its entry gate is met. Follow the repository rule: **analyse and merge previous eligible PRs before pushing the next PR**.

### P0 — Operability, security and quality foundations

**Owner:** SRE/Ops Lead (with Engineering + Security)

| Workstream | Deliverables |
|---|---|
| Hosting topology | Production target definition (SStack host seam retained); container or VM/systemd equivalent for standalone staging; environment parity (dev/test/staging/prod); secrets management/KMS; TLS/HSTS/CSP/security headers; WAF/rate-limit edge controls |
| Configuration management (P0-CFG) | Completed C1–C4 per `meta/docs/YAML-TO-TOML-CONFIG-MIGRATION-TODO.md`: `internal/toml` + `AppConfig` + `app.toml` (C1), PHP translations + `ConfigPhpParityTest` (C2), atomic cutover/delete YAML + `ConfigFormatTest` (C3), and removal of the unused direct `symfony/yaml` dependency plus redundant YAML lint command after clean-install/full-suite verification (C4). `.github/workflows/ci.yml` is the sole YAML exception. |
| Data platform | DB HA/backup policy, PITR, restore drills, object-storage for files, Redis/cache strategy, shared sessions, DB migration/rollback runbook, read/backpressure plan |
| Async platform | Supervised Messenger consumers, mail queue/retry/dead-letter, outbox relay with idempotent delivery, scheduler/cron ownership, failed-job alerting |
| Observability | Structured logs with correlation IDs, metrics/traces/error tracking, dashboards, SLOs/error budgets, alert routing/on-call, status page, incident/postmortem runbooks |
| Security programme | ASVS mapping and assessment, dependency/SBOM scanning, SAST/DAST, periodic pen test, vulnerability SLAs, headers/CSP/session hardening, audit export to SIEM |
| Quality gates | Browser e2e (Playwright or equivalent), accessibility automation, visual regression for key flows, load/smoke tests, backup-restore and rollback rehearsals; root-cause the intermittent combined-suite DB-lock hang |

**Exit gate:** staging parity proven; restore + rollback rehearsed; SLO/alerts live; ASVS critical/high findings remediated or risk-accepted by security owner; e2e/a11y/load gates wired into CI; P0-CFG cutover (C1–C3) merged with parity/route/container gates green and no `config/**/*.yaml` remaining (`.github/workflows/ci.yml` exception only).

### P1 — Teaching core (assessments to certificates)

**Owner:** Product/Instructional Design Lead (with Engineering + Accessibility)

| Workstream | Deliverables |
|---|---|
| Curriculum model | Learning paths/curricula, prerequisites/cohorts/sections, deadlines/extensions/grace periods, completion rules beyond module-required checks |
| Assessments | Question banks/items, quizzes/exams (timed, attempts, randomization pools where required), QTI-ready item model, item analysis hooks |
| Assignments | Instructions/materials, submission types (file/text/online), resubmission/late policy, originality workflow hooks |
| Grading | Rubrics, manual/automatic marking, feedback annotations, moderation/second marking where required, gradebook, transcripts, appeals/regrade audit |
| Attendance & participation | Attendance/presence, participation credit, session logs where applicable; synchronous-session hooks only as records unless a live provider is selected |
| Communication | Announcements, calendar/syllabus, reminders, discussions/forums, learner↔instructor messaging, notification inbox/preferences |
| Credentials | Completion certificates, verifiable badges/credentials, expiry/renewal, revoke/reissue audit, public verification page |
| Media/authoring | Managed uploads, media library, virus scanning, image optimization, captions/transcripts, accessible document handling, content reuse/import |

**Exit gate:** complete teach → assign/submit → assess/grade → feedback → gradebook/transcript → certificate journey passes functional, accessibility and data-protection tests; no HTML-only workaround for assessed work.

### P2 — Interoperability

**Owner:** Integrations Lead (with Security + SStack Architecture Authority)

| Workstream | Deliverables |
|---|---|
| Public API | Versioned REST (and/or GraphQL only if justified) for courses, enrolments, progress, assessments/grades (as scoped), certificates; OAuth2/OIDC client credentials + scopes, pagination, idempotency, rate limits, OpenAPI contract tests |
| Webhooks/events | Signed webhooks for enrolment/completion/grade/certificate/user lifecycle events; retry/dead-letter, replay tooling, event catalogue |
| LTI 1.3 / Advantage | Platform and/or tool conformance slice agreed with SStack: OIDC launch, JWT verification, deployments, resource links, context/roles, NRPS/AGS/Deep Linking as scoped; conformance fixtures |
| Learning records | xAPI/cMI5 statement production + LRS forwarding/storage, actor privacy/forwarding rules; SCORM 1.2/2004 runtime import/playback/tracking if required by customers |
| Content/assessment exchange | QTI import/render/scoring/results, H5P, Common Cartridge import/export, EPUB/accessible documents where in scope |
| SIS/standards data | OneRoster/SIS provisioning/results exchange, Caliper events, warehouse exports with schema contracts |

**Exit gate:** interoperability fixtures pass against reference tools/LRS; API contract tests and webhook delivery/retry tests pass; unsupported standards are explicitly documented, not implied.

### P3 — Identity, privacy, accessibility and localisation

**Owner:** Identity & Privacy Lead (with Security, Accessibility/UX, Legal/DPO)

| Workstream | Deliverables |
|---|---|
| Enterprise identity | SAML/OIDC SSO, SCIM provisioning/deprovisioning, MFA/WebAuthn/passkeys/TOTP, breached-password screening, forced reset/rotation, session/device management, break-glass admin, support impersonation with audit |
| Privacy programme | Records inventory, lawful-basis/consent mapping, DSAR export/erasure/anonymisation, retention/legal-hold jobs, breach response, subprocessor/DPA pack (counsel-reviewed) |
| Accessibility | WCAG 2.2 AA remediation programme, ACR/VPAT, ATAG authoring checks, accessible document/media workflows, keyboard/screen-reader test evidence, accessibility statement/feedback route |
| Internationalisation | Translation catalogue/process, locale/date/number/time-zone handling, RTL layout, pseudo-localisation and locale QA |
| Support access | Audited support roles, consent-based impersonation/read-only diagnostic views, exportable audit evidence |

**Exit gate:** SSO/SCIM conformance tests pass; DSAR/erasure drill passes; external or independently reviewed WCAG ACR approved for the target surface; no known AA blocker remains.

### P4 — Analytics, support and operations maturity

**Owner:** Product Analytics Lead (with SRE + Support)

| Workstream | Deliverables |
|---|---|
| Learning analytics | Event taxonomy and LRS pipeline, learner/instructor/org/platform dashboards, custom reports/exports, item/course analysis, retention and at-risk indicators |
| Data platform | Warehouse/ETL contracts, data-quality checks, retention/archiving for analytics, privacy-preserving aggregation |
| Help and onboarding | Help centre, guided onboarding/tours, interactive help, release notes, status page, support tickets/SLAs, feedback loop |
| Experimentation | Feature flags, controlled rollouts, A/B analysis guardrails (if product requires experiments) |
| Commerce (deferred) | No checkout/subscription work in this programme unless a later decision assigns entitlements to the LMS; document the boundary with SStack/billing owner |

**Exit gate:** dashboard/report numbers reconcile to gradebook/LRS sources; support and incident processes rehearsed; deferred commerce boundary documented.

### P5 — SStack adapter and hosted cutover

**Owner:** SStack Architecture Authority (with Engineering + SRE + Security/Privacy)

| Workstream | Deliverables |
|---|---|
| Host decision | ESPOKE/ISPOKE classification, deployment model (shared/separate pools/deployments), manifest and resource limits |
| Adapter | `Integration/SStack` adapter only after accepted host contracts: context/identity mapping, PSR-7 or host routing, database adapter, view/event/mail ownership |
| Compatibility proof | MySQL 8.4 + MariaDB 12.3 schema/index/lock parity, migration rehearsal, data ownership and backup/restore on host storage |
| Cutover | Hosted parity suite (auth, courses, assessments, grades, certificates, LTI/xAPI, reports), observability parity, rollback rehearsal, DNS/traffic and support handover |
| Contract freeze | Versioned service/API/event contracts; breaking-change policy and deprecation window |

**Exit gate:** hosted parity and rollback rehearsals pass; SStack owners accept identity, tenancy, mail/outbox and data ownership; standalone fallback retirement (if any) is an explicit later decision.

### UI — Material Design 3 (approved parallel programme)

**Owner:** Design/UX Lead (with Engineering + Accessibility)

| Workstream | Deliverables |
|---|---|
| UI0 Foundation | M3 light/dark tokens from `#2457c5`, CSS layers, self-hosted Roboto + Material Symbols with licenses, base layout/focus/skip-link skeleton; no template rewrite yet |
| UI1 Shell + identity/account | Top app bar/navigation, flash banners, forms/buttons, auth/account templates |
| UI2 Organisation/admin | Cards, filter forms, responsive data tables, chips, danger actions |
| UI3 Course/learning/enrollment | Course hierarchy/forms, catalogue, lesson prose, progress tables/forms, error state |
| UI4 Cleanup/QA | Remove legacy `app.css` selectors, accessibility/dark/reduced-motion/zoom/responsive checks, docs and visual review |

**Status:** UI0 (PR #39) and UI1 (PR #40 + PR #41: shell, top app bar with active state, severity-aware banners, auth/account & error templates, shared M3 component CSS with `app.css` unlinked, template research, and reusable `.kilo/` UI tooling) are implemented. UI2–UI4 template refactoring/QA remains pending.

**Exit gate:** all 19 templates use the owned M3 token CSS system; light/dark, keyboard/screen-reader, 200% zoom, reduced-motion and compact/medium/expanded checks pass; functional/route parity remains green. UI completion does not close any P0–P5 functional gap.

---

## 7. Sequencing and dependencies

```text
P0 Operability/Security/Quality
  └─> P1 Teaching Core ──> P2 Interoperability ──> P4 Analytics/Support
        │                       │
        └──────────> P3 Identity/Privacy/A11y/i18n ──> P5 SStack Adapter/Cutover
```

- P0 must start before public/production exposure; P1 and P3 can overlap after P0 foundations exist.
- P2 depends on stable P1 data models (assessments/grades/certificates) and P0 API/security foundations.
- P4 depends on P1/P2 data events; do not build dashboards on ad-hoc queries before the event/LRS taxonomy exists.
- P5 depends on P0–P3 contracts; do not implement SStack-specific code before host contracts are accepted.
- Material Design UI migration is **approved** (owned M3 token CSS + Twig refresh, selective Expressive, light+dark, self-hosted Roboto/Material Symbols) as parallel programme **UI0–UI4** (§6); it can proceed in parallel with P0 foundations, but it does not close any P0–P5 functional gaps.
- Config track **P0-CFG (C1–C3)** precedes final P0 deployment/secrets sign-off; P5 reuses the `AppConfig`/TOML seam rather than importing SStack config code.

Suggested PR discipline: one workstream slice per PR; analyse/merge previous eligible PRs first; include tests and docs in the same slice; no schema/route/behaviour change without its gate evidence.

---

## 8. Verification matrix

| Gate | Evidence required |
|---|---|
| Functional | Role-based journeys: learner, instructor, org admin, platform admin; foreign-tenant denial; assessment → grade → certificate |
| Integration/standards | LTI launch/service fixtures, SCORM/xAPI statement fixtures, QTI import/score fixtures, API contract tests, webhook retry tests, SIS/SCIM fixtures |
| Accessibility | Automated scans + manual keyboard/screen-reader checks; WCAG 2.2 AA ACR; authoring/accessible-document checks |
| Security | ASVS mapping, SAST/DAST/dependency scans, pen-test remediation, session/MFA/SSO tests |
| Privacy | DSAR export/erasure drill, retention job proof, breach tabletop, subprocessor/DPA pack status |
| Performance/SRE | Load/smoke baseline, SLO dashboards/alerts, backup/restore drill, rollback rehearsal, incident postmortem template |
| Data quality | Report/LRS reconciliation against gradebook/enrolment sources; schema-contract tests |
| Config format | C2 parity (YAML vs PHP/TOML), C3 `ConfigFormatTest` + `RouteParityTest` + container lint; Composer audit for `internal/toml`; no-config-YAML guard (CI workflow exception only) |
| UI foundation (UI0) | `DesignTokensTest` (required light/dark tokens, no duplicates, WCAG AA contrast pairs, local/subset font assets, no CDN, base template links/skip link), `lint:twig`, functional suite |
| Hosted parity | SStack adapter suite on MySQL 8.4 and MariaDB 12.3; cutover/rollback rehearsal |

---

## 9. Risks, assumptions and open decisions

| ID | Item | Handling |
|---|---|---|
| R1 | “Production” is claimed before P0 gates pass | This plan is the gate; standalone local deployment must be labelled development/internal only until P0 passes |
| R2 | Standards scope explodes (SCORM + xAPI + QTI + LTI + OneRoster + Caliper all at once) | Sequence P2 by customer commitment; certify one profile at a time (e.g., LTI tool → xAPI → SCORM/QTI) |
| R3 | FERPA/GDPR duties are jurisdiction- and role-specific | Privacy counsel/DPO owns lawful basis, residency, retention periods and breach timelines; engineering implements approved controls only |
| R4 | SStack host contracts change during P5 | Freeze adapter work until host contracts are versioned; keep standalone seam in services/contracts |
| R5 | MySQL-only features break MariaDB parity | Keep dual-engine CI and migration fixtures as release gates; no engine-specific SQL without parity tests |
| R6 | Accessibility debt in authoring tools invalidates content conformance | Include ATAG/authoring checks and accessible templates in P1/P3, not only learner pages |
| R7 | Commerce pressure pulls billing into LMS | Explicitly deferred; entitlements remain an SStack/commerce-owner decision |
| R8 | Dual PHP/YAML loading (`packages/*.{php,yaml}` glob) or staging-path drift during config cutover | Stage in sibling `config_php/`; never duplicate the same config in `config/` in both formats; parity tests + atomic cutover; rollback by restoring YAML |
| OQ1 | Named owners, target launch window and budget | Assign at programme kickoff; update this plan before implementation PRs |
| OQ2 | Data residency, retention periods and backup RPO/RTO targets | Decide in P0 with operators/legal; record values here before P0 exit |
| OQ3 | Supported browsers/devices and offline/PWA expectations | Decide in P3/P4 using the [mobile-first PWA proposal](MOBILE-FIRST-PWA-TRANSFORMATION-PLAN.md); verify actual learner devices and decide whether shell-only offline behavior is approved |
| OQ4 | Live-session/proctoring/plagiarism requirements | Decide only if assessed programmes require them; otherwise keep out of P1 scope and document exclusions |
| OQ5 | Config staging/`AppConfig` details and `symfony/yaml` retention | Resolved: `config_php/` removed, `Support/Config/AppConfig.php` schema implemented, and unused direct `symfony/yaml` dependency removed after clean-install/full-suite verification |

---

## 10. Definition of done for a production claim

- [ ] P0 exit gate evidenced: staging parity, secrets, backup/restore + rollback rehearsals, workers/mail/outbox supervision, observability/alerts, ASVS assessment, e2e/a11y/load gates in CI; config cutover C1–C3 merged (`ConfigFormatTest`/`RouteParityTest` green, no `config/**/*.yaml`).
- [ ] P1 exit gate evidenced: assessments, assignments, grading/rubrics, gradebook/transcripts, certificates and media pipeline pass functional/accessibility/privacy tests.
- [ ] P2 exit gate evidenced: API/webhooks and each promised standard (LTI, xAPI/LRS, SCORM, QTI, H5P/Common Cartridge, SIS/OneRoster as scoped) pass conformance fixtures.
- [ ] P3 exit gate evidenced: SSO/SCIM/MFA, DSAR/erasure, retention/breach processes, WCAG 2.2 AA ACR and i18n/RTL checks are approved by accountable owners.
- [ ] P4 exit gate evidenced: analytics reconcile to source data; support/status/runbooks are staffed processes, not documents alone.
- [ ] P5 exit gate evidenced: SStack hosted parity, database compatibility proof and rollback rehearsal pass; identity/tenancy/mail/outbox ownership accepted by SStack owners.
- [ ] Known limitations (including deferred commerce and any excluded standards) are stated publicly in release notes; the word “production” is not used for unsupported surfaces.

---

## Appendix A — Current evidence inventory

| Area | Code evidence |
|---|---|
| Routes | 49 app routes (`php bin/console debug:router`): auth, account, dashboard, organisations, courses, learning catalogue, enrolments/progress, admin users, health/ready. |
| Services | `AuthService`, `AccountService`, `AdminService`, `OrganisationService`, `CourseAuthoringService`, `CoursePublishingService`, `EnrollmentService`, `LearningService` (+ token/audit/outbox/storage support). |
| Models/repositories | `Model/{Identity,Organisation,Course,Enrollment,Learning,Shared}`; `Repository/{Identity,Organisation,Course,Enrollment,Learning}` (14 DBAL repositories). |
| Templates | 19 Twig templates; custom CSS, no JS, no i18n catalogue use found. |
| Tests | PHPUnit unit/architecture/integration/functional (410/149/68 at last full local run; counts vary by suite selection) plus `DesignTokensTest`, `ConfigFormatTest` and `RouteParityTest`. No browser/a11y/load tooling found. |
| Deployment | `meta/scripts/lms-server`, Apache template, systemd user-unit template for local `127.0.0.1:8082`; no Dockerfile/compose/IaC/backup assets found. |
| Async/mail | Messenger transports configured for prototype messages; auth mail is synchronous with transport-failure logging; outbox rows are written but no relay was found. |
| Security | Login throttling, CSRF, HttpOnly/SameSite/secure-auto cookies, session revocation, permission checks, audit. No MFA/SSO/SCIM/passkeys grep hits in production code. |

## Appendix B — Online references used

- WCAG 2 Overview (W3C WAI): <https://www.w3.org/WAI/standards-guidelines/wcag/>
- OWASP Application Security Verification Standard (ASVS 5.0.0): <https://owasp.org/www-project-application-security-verification-standard/>
- IMS LTI Core Specification 1.3: <https://www.imsglobal.org/spec/lti/v1p3/>
- ADL xAPI Specification: <https://github.com/adlnet/xAPI-Spec/blob/master/xAPI.md> (About/Data/Communication parts)
- Repository evidence: routes/controllers/services/templates/config/scripts/tests inventoried locally on 2026-12-22/23; grep absence results are scoped to the application code root, `config/`, `templates/`, `tests/` and docs noted in §2.
- Configuration migration detail: `meta/docs/YAML-TO-TOML-CONFIG-MIGRATION.md` and `meta/docs/YAML-TO-TOML-CONFIG-MIGRATION-TODO.md` (Symfony 7.4 loader research, `internal/toml` evaluation, dual-read parity design).
