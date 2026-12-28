# SovereignStack-LMS — Project Status

| Field | Value |
|---|---|
| Document ID | SS-LMS-STATUS-001 |
| Version | 0.5 — documentation suite: PROJECT-OVERVIEW, USER-GUIDE, TECHNICAL-MANUAL, AI-AGENT-GUIDE, GLOSSARY; updated AGENTS.md/README/README links |
| Date | 2026-12-26 |
| Code baseline | `main` at `166fdbf` (merge of PR #53); no open PRs at snapshot |
| Purpose | Single maintained view of finished, current, and unfinished work |
| Status legend | **Complete** = merged and verified · **Current** = active/next · **Not started** = no implementation yet · **Decision needed** = blocked on owner/product choice · **Not approved** = explicitly out of scope |

> **Snapshot note:** the working tree at the time of writing contains uncommitted documentation updates: the mobile-first plan v0.3 expansion, related index/tracker links, this status document, and the glossary. Code and merged documentation are at PR #53. Check `git status --short` and `git log --oneline -5` before acting; do not treat uncommitted documentation as merged.

---

## 1. Executive summary

SovereignStack-LMS is a standalone modular-monolith LMS extracted from DGLab. The MVC extraction, root-layout relocation, configuration cutover, Material Design 3 UI0/UI1, SPA-0 security guardrails, and SPA-1 learner workspace island are complete and merged through PR #53.

The application is **not production-certified** for the interoperable enterprise LMS scope. P0-CFG is complete; the remaining P0 operability, security, and quality foundations are the next programme priority. UI2 is the next UI slice. SPA-2 (Course Authoring Studio) and SPA-3 (catalogue/organisation filtering) are not started. A mobile-first, app-like PWA transformation proposal is documented, but PWA implementation is not approved.

Current code and CI are green on MySQL 8.4 and MariaDB 12.3. The latest verified local baseline is 416 unit/architecture tests, 150 integration tests, and 89 functional tests, with PHPStan level max and PHP CS Fixer clean.

---

## 2. Finished work

| Workstream | Status | Evidence / notes |
|---|---|---|
| Standalone extraction and architecture baseline | Complete | 163 approved architecture decisions; feature-grouped modular monolith; 49 named `app_*` routes; route parity guarded by `RouteParityTest`. |
| MVC migration and cleanup | Complete | Gates 2A–2F, temporary MVC migration, domain-derived cleanup migrations (PRs #29–#32), and follow-up manifest complete. |
| Root application layout | Complete | Application code moved from `src/` to the project root; `src/` removed; `ProjectLayoutTest` guards the layout (PR #43). |
| `meta/` relocation | Complete | `docs/` → `meta/docs/`, `scripts/` → `meta/scripts/`; local-server paths, route-parity CSV path, README, and current docs updated (PR #44, PR #45). |
| Agent handoff and UI references | Complete | `AGENTS.md` context, `meta/external/` Material Kit/MDB reference material committed with nested `.git` metadata removed; `ConfigFormatTest` excludes third-party reference YAML (PR #50). |
| Configuration cutover | Complete | P0-CFG C0–C4: native Symfony PHP config plus `config/app.toml`; all 12 YAML config files removed; unused direct `symfony/yaml` dependency removed; `.github/workflows/ci.yml` remains the only project YAML (PRs #33–#35, #51). |
| Material Design 3 UI foundation and shell | Complete | UI0 tokens/assets and UI1 shell/identity/account cutover; self-hosted Roboto/Material Symbols; owned M3 component CSS; legacy `app.css` unlinked; `DesignTokensTest` guards tokens/assets (PRs #39–#41). |
| Hybrid SPA architecture plan | Complete as plan | Selective hybrid MPA + SPA islands plan approved; monolithic SPA explicitly rejected (PR #42). |
| SPA-0 security and HTTP guardrails | Complete | `/spa-api/` firewall and JSON 401 entry point; session revocation JSON 401; same-origin/JSON/CSRF mutation guard; no-store authenticated/API caching; CSP/Referrer/nosniff/DENY headers; 13 functional guardrail tests (PR #47). |
| SPA-1 learner workspace island | Complete | Enrollment BFF endpoints, shared workspace query, deep-linked lesson selection, async progress/complete/cancel, 409 reload flow, server-rendered fallback, no web storage (PR #48). |
| Organisation access control | Complete | Organisation-scoped role permissions require active membership; ending membership removes scoped access immediately; UI hides organisation controls without permission (PRs #46, #49). |
| Logout hardening | Complete | Logout requires POST and a valid Symfony CSRF token; authenticated baseline `GET /logout` returns 405 without ending the session, preserving route parity (PR #52). |
| CI quality gates | Complete | Composer validate/audit, no Doctrine ORM, PHPStan max, PHP CS Fixer, unit + architecture, `ConfigFormatTest`, `RouteParityTest`, Twig lint, dev/test container lint, integration + functional on MySQL 8.4 and MariaDB 12.3. |
| Local server and docs relocation | Complete | Local Apache helper and templates moved under `meta/scripts/`; installed systemd unit documentation path can be refreshed with `./meta/scripts/lms-server enable`; Apache `DocumentRoot` unchanged. |
| Mobile-first/PWA proposal and external UI audit | Complete as proposal; expansion uncommitted | Merged proposal PR #53 documents small-phone UX, low-data resilience, app-like continuity, shell-only offline boundaries, and the retained Material Kit/MDB audit. A v0.3 expansion with 240–320px Playwright evidence is in the working tree, not yet committed. |

---

## 3. Current work

### 3.1 Programme state

- **P0-CFG is complete.** Remaining P0 operability/security/quality foundations are next.
- **UI2 — organisation/admin Material Design 3 migration** is the next UI slice.
- **SPA-2 and SPA-3 are not started.**
- **Mobile-first/PWA implementation is not approved.** The proposal and reference audit are documentation only.
- **No open PRs** at snapshot. The working tree contains uncommitted documentation updates listed in the snapshot note.
- **P1–P5 remain gated** and must not start before their entry gates are agreed.

### 3.2 Active documentation work

| Item | State | Next action |
|---|---|---|
| Mobile-first PWA transformation plan v0.3 | Uncommitted working-tree expansion | Review, then commit with the status document or as a separate docs PR. |
| Project status document | Uncommitted new file | Commit and link from maintained indexes. |
| Project glossary | Uncommitted new file | Commit and link from maintained indexes; keep synchronized when terminology changes. |
| README/docs/tracker links for the status, glossary, and expanded mobile proposal | Uncommitted working-tree edits | Include in the same docs commit. |

---

## 4. Unfinished work

### 4.1 Immediate known defect

| Item | Status | Detail |
|---|---|---|
| Small-phone lesson title/status row defect | **Current defect; not yet fixed** | Playwright smoke testing at 240–320px found that fixed-width status chips can squeeze lesson titles into a narrow vertical sliver even though the page has no horizontal overflow. At 240px the title received about 12px width beside an 87px status chip. Fix by stacking title/status on narrow screens, applying `min-width: 0`, and adding 240/280/320px regression coverage. Track as part of mobile milestone M1. |

### 4.2 SPA-1 follow-ups

| Item | Status | Detail |
|---|---|---|
| `learning/show` learner workspace island | **Not implemented** | The SPA plan mentions mounting the island on `learning/show` as well as `enrollment/show`; it is currently only on `enrollment/show`. The course preview remains server-rendered. Decide whether this belongs in SPA-3 or a dedicated UX follow-up. |
| Automated browser E2E harness | **Not implemented** | SPA-1 browser verification was manual through Playwright browser automation. The repository has no committed Playwright/Node E2E package or CI browser step. Adding it requires an explicit tooling decision because the project has no Node toolchain/build step. |
| Small-phone regression coverage | **Not implemented** | No automated checks currently exercise 240/280/320px layouts, long titles plus status chips, or translated text. Add to the mobile M1 gate. |

### 4.3 SPA-2 — Course Authoring Studio island (not started)

- Read `meta/docs/HYBRID-SPA-ARCHITECTURE-PLAN.md` §7.1, §8 and SEC-10.
- Add thin `/spa-api/v1/courses/{courseId}/...` BFF endpoints over `CourseAuthoringService`/`CoursePublishingService` for all 14 actions: update course metadata, assign instructor, submit, reject, publish, archive, new draft, module add/remove/reorder, lesson add/remove/reorder, and lesson content save.
- Add a dependency-free M3 island on `templates/course/edit.html.twig` while preserving native forms, keyboard Up/Down reorder controls, dirty-draft `beforeunload`/lesson-switch guard, sanitized HTML preview via `DOMParser`, optimistic `versionId`/revision conflict handling (409 non-destructive warning without discarding unsaved textarea text), and zero web storage.
- Required gates: functional + browser E2E for all 14 actions, XSS payload sanitization, concurrent publish 409, keyboard navigation, and UI craft/a11y checks.

### 4.4 SPA-3 — catalogue/organisation filtering and QA (not started)

- Progressive client-assisted search/filter on `/learn/courses`, `/courses`, `/organisations/{id}/members`.
- Full OWASP ASVS + WCAG 2.2 AA review for SPA regions and documentation sync.
- Could absorb the `learning/show` island/UX follow-up and cross-location course-preview improvements.

### 4.5 Material Design 3 UI migration remaining

| Phase | Status | Scope |
|---|---|---|
| UI2 — organisation/admin | **Not started** | Organisation index/members and admin user index/show: M3 cards, filter forms, responsive data tables, chips, danger actions, pagination; preserve last-admin and permission behavior. |
| UI3 — course/learning/enrollment | **Not started** | Course index/new/edit, learning index/show, enrollment index/show, and lesson prose: M3 layout/forms while preserving route, form, and CSRF contracts. |
| UI4 — cleanup/QA | **Not started** | Remove legacy `app.css` classes/selectors; final accessibility, contrast, reduced-motion, zoom, responsive, dark-mode, and visual checks; update docs/README/screenshots. |

### 4.6 Production-readiness P0 remaining

| Item | Status | Detail |
|---|---|---|
| Named owners | **Not started** | SRE/Ops, Security, Privacy/Legal, Accessibility, Product/Instructional Design, Integrations, SStack Architecture. |
| Production topology and environments | **Not started** | Standalone staging topology, environments, data residency, RPO/RTO, support model. |
| Deployment hardening | **Not started** | Secrets/KMS, TLS/HSTS/CSP/security headers, WAF/rate limits, least-privilege service accounts. |
| Data platform | **Not started** | DB HA/backup/PITR, restore drills, migration/rollback runbook, object storage, cache/session store, file backup. |
| Async platform | **Not started** | Supervised Messenger consumers, mail queue/retry/dead-letter, outbox relay, scheduler ownership, failed-job alerting. |
| Observability | **Not started** | Structured logs, metrics, tracing, error tracking, dashboards, SLOs/error budgets, alert routing, status page, incident/postmortem runbooks. |
| Security programme | **Not started** | OWASP ASVS 5.0.0 mapping, SAST/DAST/dependency/SBOM gates, penetration test, vulnerability SLAs, audit-log export/SIEM. |
| Quality gates | **Not started** | Automated browser E2E, automated accessibility, visual regression, load/smoke tests, backup/restore and rollback rehearsals. |
| DB-lock flakiness | **Not started** | Root-cause local MariaDB 11.8.6 vs CI combined-suite DB-lock flakiness and add a CI guard. |
| P0 exit review | **Not started** | Staging parity, restore/rollback rehearsal, SLO/alerts, ASVS findings, E2E/a11y/load gates. |

### 4.7 P1–P5 — gated and not started

| Phase | Scope | Status |
|---|---|---|
| P1 — Teaching core | Curriculum model, assessments, assignments, grading, attendance/participation, communication, credentials, media/authoring | **Not started; entry gate required** |
| P2 — Interoperability | Public API, webhooks, LTI 1.3/Advantage, xAPI/cMI5, SCORM/QTI/H5P/Common Cartridge, OneRoster/SIS | **Not started; entry gate required** |
| P3 — Identity, privacy, accessibility, localisation | SAML/OIDC/SCIM/MFA, session/device management, privacy/DSAR/retention, WCAG 2.2 AA ACR, localisation/RTL | **Not started; entry gate required** |
| P4 — Analytics, support, operations maturity | Analytics pipeline, dashboards/reports, help/onboarding, support operations, commerce boundary | **Not started; entry gate required** |
| P5 — SStack adapter and hosted cutover | ESPOKE/ISPOKE decision, adapter, compatibility proof, hosted parity, cutover/rollback rehearsal | **Not started; entry gate required** |

### 4.8 Open decisions and blockers

| Item | Owner | Status |
|---|---|---|
| Named phase owners, launch window, and budget | Repository owner | Pending at programme kickoff |
| Browser E2E tooling and CI runner | Engineering + Product | Pending explicit tooling decision; no Node toolchain today |
| Production topology, data residency, RPO/RTO, support model | SRE + Legal/DPO | Pending P0 |
| Identity provider choice (SAML/OIDC/SCIM) and MFA policy | Security + SStack Authority | Pending P3 |
| Standards certification scope (LTI/SCORM/xAPI/QTI) | Product + Integrations | Pending P2 entry |
| Retention periods, legal holds, DSAR SLAs | Privacy counsel/DPO | Pending P3 |
| Accessibility target evidence (ACR author/reviewer) | Accessibility Lead | Pending P3 |
| ESPOKE/ISPOKE and host deployment model | SStack Architecture Authority | Pending P5 |
| Material UI owners and design/accessibility review | Design/UX + Accessibility | UI0 assets resolved; review pending UI2–UI4 |
| Mobile device/browser floor, role-task parity, and PWA/offline scope | Product + Engineering + Accessibility + Privacy/Security | Mobile-first proposal documented; target-user research and implementation decision pending |

### 4.9 Explicitly not approved

- Monolithic client-side SPA.
- JWT/bearer-token authentication or client-side routing for auth/admin/token routes.
- PWA manifest, service worker, offline content cache, or installability implementation without a new explicit owner decision.
- Importing Material Kit/MDB runtime assets, Bootstrap, React/Vue, Tailwind, external CDNs, or a JavaScript build step.
- Starting P1–P5 implementation before their entry gates are agreed.

---

## 5. Verification baseline

Latest local verification at this snapshot:

| Suite | Result | Notes |
|---|---|---|
| Unit + architecture | 416 tests, 5041 assertions | Includes `ProjectLayoutTest`, `ConfigFormatTest`, `DesignTokensTest`, MVC dependency rules, audit transaction rules. |
| Integration | 150 tests, 919 assertions | Includes `RouteParityTest`; MySQL/MariaDB migration checks. |
| Functional | 89 tests, 3195 assertions | Includes SPA-0 guardrails, SPA-1 BFF/workspace, auth, enrolment, learning, organisation, and admin flows. |
| PHPStan | Level max, no errors | Current PHPStan 1.12 series reports an upgrade notice; analysis passes. |
| PHP CS Fixer | 0 fixable files | Dry run clean. |
| Route parity | 49 `app_*` baseline routes | New `spa_*` routes are additive; test-only `spa_probe` exists only in test configuration. |
| CI | Green at PR #53 | Integration matrix on MySQL 8.4 and MariaDB 12.3, plus static analysis/unit job. |

Known local caveats:

- PHPUnit deprecation notices are pre-existing (65 unit+architecture, 27 integration, 9 functional) and are not failures.
- Database-backed suites require a migrated `lms_test` database and a local `DATABASE_URL` override. Use credentials from `.env.local`; do not commit secrets.
- Generated browser-automation artifacts under `.playwright-mcp/` can contain YAML snapshots and break the local `ConfigFormatTest` YAML guard even though the directory is gitignored. Remove generated artifacts before running architecture tests.
- The local Apache instance may serve stale Composer classmaps after class moves; run `composer dump-autoload --optimize` and gracefully reload workers.

---

## 6. Recent merged PR history

| PR | Change |
|---|---|
| #53 | Mobile-first LMS and installable PWA transformation proposal |
| #52 | Require CSRF-protected POST logout |
| #51 | Remove unused Symfony YAML dependency |
| #50 | Merge LMS handoff context and external UI references |
| #49 | Enforce active membership for organisation-scoped permissions |
| #48 | Add progressive learner workspace SPA island |
| #47 | Add SPA API security and HTTP guardrails |
| #46 | Hide organisation controls without permission |
| #45 | Record merged root and meta relocation status |
| #44 | Move docs and scripts into `meta/` |
| #43 | Move application code from `src/` to project root |
| #42 | Add selective hybrid SPA architecture and security plan |
| #39–#41 | Material Design 3 UI0/UI1 foundation, shell, identity/account, research, and Kilo UI ecosystem |

---

## 7. Recommended next actions

1. **Commit the current documentation work** (mobile-first plan v0.3, status document, glossary, and index/tracker links) through the normal PR workflow.
2. **Fix the small-phone lesson title/status defect** and add 240/280/320px regression coverage before or within mobile milestone M1.
3. **Decide the mobile/PWA implementation gate**: target device floor, role-task parity, installability, offline scope, privacy, and accessibility. Do not add a manifest/service worker before approval.
4. **Continue the approved programme order**: remaining P0 foundations, UI2, then SPA-2/SPA-3 according to owner priority.
5. **Keep this document synchronized** after every merged change; update `README.md`, `PRODUCTION-READINESS-TODO.md`, `HYBRID-SPA-ARCHITECTURE-PLAN.md`, and `MATERIAL-DESIGN-UI-UX-MIGRATION.md` with the merged state.

---

## 8. Maintenance rules

- Update this document after every implementation, merge, or status change.
- Keep finished items tied to merged PRs or verified commits; do not mark work complete from intent.
- Keep historical snapshots unchanged; add current-state notes instead of rewriting captured facts.
- Do not include secrets, credentials, `.env.local` contents, or test passwords.
- When this document and a detailed plan disagree, verify against code/tests first, then correct the current-state document.
- Update `GLOSSARY.md` when new project-specific terms enter active plans or implementation.

---

## 9. Glossary

See [`GLOSSARY.md`](GLOSSARY.md) for maintained project-wide definitions covering architecture, configuration/environments, local operations, identity/organisation, course content, enrollment/learning, shared infrastructure, security, UI/UX, SPA/PWA, testing/CI, migration history, production readiness/interoperability, and project-status terminology.

---

## 10. Change record

| Date | Change |
|---|---|
| 2026-12-26 | Initial project status snapshot: finished foundation through PR #53, current P0/UI/SPA/mobile state, unfinished P0–P5 work, open decisions, verification baseline, and next actions. |
| 2026-12-26 | Added the maintained glossary and linked it from this status document and the documentation indexes. |
| 2026-12-26 | Generalized `AGENTS.md` from a Codex-specific handoff to tool-agnostic guidance for local, cloud, IDE, read-only, and human-directed agents; clarified conditional tooling and privacy boundaries. |
| 2026-12-27 | Expanded `GLOSSARY.md` to project-wide scope covering configuration, domains, shared infrastructure, local operations, testing guards, migration history, and production readiness/interoperability terminology. |
| 2026-12-27 | Added multi-audience documentation suite: `PROJECT-OVERVIEW.md`, `USER-GUIDE.md`, `TECHNICAL-MANUAL.md`, `AI-AGENT-GUIDE.md`; updated `README.md`, `AGENTS.md`, `meta/docs/README.md` links; governance docs `CHANGELOG.md`, `CODE_OF_CONDUCT.md`, `CONTRIBUTING.md`, `SECURITY.md` added. |
| 2026-12-28 | Single-use token consumption made atomic: `DBALUserTokenRepository::markConsumed` now updates only unconsumed rows (`consumed_at IS NULL` guard) and rejects a concurrent second consumer (fail-closed `TokenInvalidException`); repository race-window integration test and aligned in-memory fake added. Test-count baseline refresh lands with CI. |
