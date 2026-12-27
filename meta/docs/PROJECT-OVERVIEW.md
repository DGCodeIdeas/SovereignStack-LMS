# SovereignStack-LMS — Project Overview

| Field | Value |
|---|---|
| Document ID | SS-LMS-OVERVIEW-001 |
| Version | 0.1 — multi-audience overview |
| Date | 2026-12-27 |
| Audience | Non-technical stakeholders, new team members, product owners, support staff, and anyone wanting a plain-language understanding of the project |
| Code baseline | `main` at `a2470da` (documentation commit; application features merged through PR #53) |
| Related docs | [User guide](USER-GUIDE.md), [Technical manual](TECHNICAL-MANUAL.md), [AI agent guide](AI-AGENT-GUIDE.md), [Project status](PROJECT-STATUS.md), [Glossary](GLOSSARY.md) |

---

## 1. What is SovereignStack-LMS?

SovereignStack-LMS is a standalone Learning Management System (LMS). It was extracted from a larger application called DGLab so it can evolve and be deployed as its own product.

At its core, the LMS is intended to help people:

- create an account and sign in securely;
- belong to one or more organisations;
- create, review, publish, and archive courses;
- organise courses into modules and lessons;
- assign instructors to courses;
- let learners discover and enrol in courses;
- deliver version-pinned lesson content;
- record lesson progress and course completion;
- administer users, roles, and permissions.

The project is currently a strong, well-tested foundation, but it is **not yet production-certified** for the full enterprise LMS vision. Several large capabilities—such as assessments, grading, integrations, and mobile/PWA installation—are planned or proposed rather than implemented.

---

## 2. Who uses the LMS?

| Audience | What they do |
|---|---|
| **Learner** | Creates an account, signs in, browses available courses, enrols, studies lessons, marks progress, completes or cancels enrolments. |
| **Instructor / course author** | Creates course drafts, edits metadata, builds modules and lessons, writes sanitised lesson HTML, and submits courses for review. |
| **Organisation administrator** | Views organisation members, adds members, ends memberships, and manages organisation-scoped access. |
| **Platform administrator** | Creates/manages organisations, manages users and roles, suspends/deactivates/reactivates accounts, and bootstraps the first platform administrator. |
| **Support/operations** | Runs health checks, investigates errors using correlation IDs, maintains the local server and database, and monitors future production operations. |
| **Product/design/accessibility** | Guides the remaining UI migration, mobile-first improvements, accessibility evidence, and future PWA decisions. |
| **Engineers and AI agents** | Maintain and extend the codebase under the architecture, security, and documentation rules. |

Detailed role instructions are in the [User guide](USER-GUIDE.md).

---

## 3. What can users do today?

### 3.1 Accounts and security

Implemented:

- Register with email, display name, and password.
- Verify an email address using a single-use verification link.
- Sign in and sign out.
- Request and complete a password reset.
- Change a password while signed in.
- View account status, roles, and permissions.
- Be protected by session limits, login throttling, account lockout, CSRF protection, and session revocation when account status or password changes.
- Use server-rendered login, registration, reset, verification, and account-password pages.

### 3.2 Organisations and memberships

Implemented:

- List organisations where the current user has an active membership.
- Create an organisation (requires the global `user.manage` permission, currently platform-admin capability).
- View organisation members.
- Add an existing user by user ID.
- End an organisation membership.
- Scope role assignments to an organisation; scoped permissions are effective only while membership is active.
- Protect global and organisation-scoped permissions on the server.

### 3.3 Course authoring and publishing

Implemented:

- Create a course draft under an organisation.
- Edit course title, description, slug, and visibility.
- Add, remove, and reorder modules.
- Mark modules required or optional.
- Add, remove, and reorder lessons.
- Write lesson content as HTML; the server sanitises it before storage.
- Assign instructors with effective-from/effective-until windows.
- Submit a draft for review.
- Reject review back to draft.
- Publish, archive, and create a new draft version under the current lifecycle rules.
- Keep published/archived content immutable and version-pinned.

### 3.4 Learner catalogue, enrolment, and progress

Implemented:

- Browse a learner course catalogue.
- View course descriptions and content within the learner's organisations.
- Enrol in a published course.
- View personal enrolments.
- Open a learner workspace for an enrolment.
- Switch between lessons with deep-link support.
- Mark lessons in progress or completed.
- Complete a course when required modules are complete.
- Cancel an active enrolment.
- Retain historical completed/cancelled enrolments; re-enrolment creates a new row bound to the then-current published version.

The learner workspace includes a progressive JavaScript island for smoother lesson switching and progress updates, while native forms remain available as a fallback.

### 3.5 User administration

Implemented:

- Search users by email, display name, status, or role.
- View user account, status, memberships, and role assignments.
- Assign global or organisation-scoped roles.
- Revoke roles.
- Suspend, deactivate, and reactivate accounts.
- Protect the last active global platform administrator from removal or deactivation.
- Bootstrap the first platform administrator from the console.

### 3.6 Operational endpoints and tooling

Implemented:

- `/health` liveness endpoint.
- `/ready` readiness endpoint with database connectivity checking.
- Local Apache/systemd helper under `meta/scripts/lms-server`.
- MySQL 8.4 and MariaDB 12.3 compatibility.
- Automated unit, architecture, integration, and functional test suites.
- Local and CI static analysis, coding-standard, Twig, and container checks.

---

## 4. What is not available yet?

The project is honest about its boundaries. The following are **not implemented** or not approved:

### Learning and teaching features

- Assessments, quizzes, exams, question banks, attempts, and item analysis.
- Assignments, submissions, plagiarism/originality integrations, and resubmission workflows.
- Rubrics, moderation, gradebook, transcripts, appeals, or certificates/badges.
- Attendance/participation and learner/instructor communication tools.
- User-facing media library, upload browser, virus scanning, captions, or rich-text editor (HugeRTE is a follow-up; current lesson input is a plain HTML textarea).
- Analytics dashboards/reports beyond current administrative and progress data.
- Commerce, billing, or entitlement management.

### Interoperability

- Public API and webhooks.
- LTI 1.3/Advantage.
- xAPI/cMI5/LRS.
- SCORM, QTI, H5P, and Common Cartridge import/export.
- OneRoster/SIS integration and Caliper.

### Enterprise identity, privacy, and localisation

- SAML/OIDC SSO, SCIM provisioning, and MFA/WebAuthn.
- Active session/device management and delegated support access.
- Formal DSAR automation, retention/legal hold workflows, and breach response.
- Full localisation and RTL support.
- Completed accessibility conformance report (ACR/VPAT).

### UI, SPA, and mobile/PWA

- UI2 (organisation/admin M3 migration), UI3 (course/learning/enrolment M3 migration), and UI4 (cleanup/final QA) remain pending.
- SPA-2 (Course Authoring Studio) and SPA-3 (catalogue/organisation filtering) remain pending.
- The mobile-first PWA transformation is a documented proposal only.
- There is **no** web app manifest, service worker, offline cache, install prompt, or standalone app mode.
- There is **no** monolithic SPA and no React/Vue/Bootstrap/Tailwind or build step.
- Very-small-phone polish is still in progress; a 240–320px lesson-title/status layout defect was identified for the first mobile milestone.

### Production operations

- Named owners and production topology/environments.
- Production secrets/KMS, TLS/HSTS/WAF/rate-limit hardening, and least-privilege deployment.
- HA/backups/PITR/restore drills and migration/rollback runbooks.
- Supervised async workers, outbox relay, scheduler ownership, and dead-letter handling.
- Production observability, dashboards, SLOs, alerting, status page, and incident runbooks.
- Full security programme: ASVS mapping, SAST/DAST/SBOM gates, penetration test, vulnerability SLAs, SIEM export.
- Automated browser E2E in CI, automated accessibility, visual regression, load/smoke, and backup/rollback rehearsals.

See the [Project status](PROJECT-STATUS.md) and [Production readiness plan](PRODUCTION-READINESS-PLAN.md) for the detailed gap register.

---

## 5. How does the application work at a high level?

The LMS uses a **hybrid web architecture**:

1. **Server-rendered pages** (Symfony + Twig) provide the main experience and work without JavaScript.
2. **Selective SPA islands** add app-like behavior to high-interaction areas such as the learner workspace.
3. **The server enforces security and business rules.** The browser does not decide permissions; client-side flags only influence presentation.
4. **Same-origin BFF endpoints** under `/spa-api/v1/...` let islands update progress and completion using the existing session and CSRF protection.
5. **The design system is self-hosted Material Design 3 CSS** with no external CDNs, frameworks, or build step.
6. **The database layer is DBAL only** (no ORM), with versioned migrations and support for both MySQL 8.4 and MariaDB 12.3.

This architecture is intentionally chosen to avoid a fragile monolithic SPA and to keep authentication, administration, and account security as dependable server-rendered flows.

---

## 6. Current quality and release status

### Verified foundation

- All baseline routes preserved: 49 named `app_*` routes.
- SPA-0 security guardrails and SPA-1 learner workspace island are implemented.
- Material Design 3 UI0 + UI1 are implemented.
- Automated tests cover unit/domain behavior, architecture rules, database repositories/migrations, and HTTP/user journeys.
- Latest verified local baseline: 416 unit/architecture tests, 150 integration tests, and 89 functional tests, with PHPStan max and PHP CS Fixer clean.
- CI runs static/unit checks and integration + functional suites against MySQL 8.4 and MariaDB 12.3.

### Release classification

- **Not production-certified.**
- Current focus: remaining P0 operability/security/quality foundations, UI2, and agreed follow-ups.
- P1–P5 phases are gated and not started.
- Mobile-first/PWA implementation requires explicit product/security/privacy/accessibility decisions.

A concise maintained summary lives in [Project status](PROJECT-STATUS.md).

---

## 7. Key concepts in plain language

| Concept | Simple meaning |
|---|---|
| **Organisation** | A tenant/workspace that owns courses and memberships. |
| **Role and permission** | What a user is allowed to do; checked on the server. |
| **Course** | The top-level learning product, with one or more versions. |
| **Course version** | A draft/review/published/archived version; published versions are locked. |
| **Module** | A required or optional section inside a course version. |
| **Lesson** | An ordered piece of content inside a module; has sanitised HTML content. |
| **Enrolment** | A learner's binding to one published course version. |
| **Progress** | A learner's `not_started`, `in_progress`, or `completed` state per lesson, aggregated per module. |
| **Completion** | A permanent record that a learner completed all required modules. |
| **CSRF** | Protection preventing another website from silently submitting actions for a signed-in user. |
| **CSP** | Browser security policy that restricts scripts, styles, fonts, and connections to trusted self-hosted assets. |
| **SPA island** | A small interactive JavaScript region on an otherwise server-rendered page. |
| **PWA** | An installable/offline-capable web app. Proposed here, not implemented or approved. |
| **P0–P5** | Phases of production-readiness and product expansion; P0-CFG is complete, remaining P0 is next, P1–P5 are gated. |
| **UI0–UI4** | Material Design 3 migration phases; UI0 and UI1 are complete. |
| **SPA-0–SPA-3** | Hybrid SPA phases; SPA-0 and SPA-1 are complete. |

The full vocabulary is in the [Glossary](GLOSSARY.md).

---

## 8. How to try it locally

A developer or operator can start the local server at `http://127.0.0.1:8082` using `./meta/scripts/lms-server enable` or `toggle`. Local credentials and accounts are intentionally not stored in the repository.

For the first platform administrator, a technical operator can run:

```bash
php bin/console app:bootstrap-platform-admin
```

Local demo data and test accounts are disposable. See the [User guide](USER-GUIDE.md) for flows and the [Technical manual](TECHNICAL-MANUAL.md) for setup, commands, and troubleshooting.

---

## 9. Roadmap at a glance

1. **Remaining P0 foundations:** deployment/secrets/backups, async/observability, security/quality gates, P0 exit review.
2. **UI2–UI4:** finish Material Design 3 migration and cleanup.
3. **SPA-2 and SPA-3:** Course Authoring Studio and catalogue/organisation filtering.
4. **Mobile-first/PWA decision:** approve target device floor, shell/offline boundaries, privacy, and accessibility; then implement milestones M0–M6 after approval.
5. **P1–P5 (gated):** teaching core, interoperability, identity/privacy/accessibility/localisation, analytics/support/operations, SStack adapter/hosted cutover.

Detailed sequencing and dependencies are in the [Production readiness plan](PRODUCTION-READINESS-PLAN.md), [Hybrid SPA plan](HYBRID-SPA-ARCHITECTURE-PLAN.md), and [Mobile-first PWA plan](MOBILE-FIRST-PWA-TRANSFORMATION-PLAN.md).

---

## 10. Documentation map

| Need | Read |
|---|---|
| Plain-language overview | This document |
| Step-by-step role instructions | [User guide](USER-GUIDE.md) |
| Architecture, setup, APIs, security, operations | [Technical manual](TECHNICAL-MANUAL.md) |
| AI/agent workflows and guardrails | [AI agent guide](AI-AGENT-GUIDE.md), [AGENTS.md](../../AGENTS.md) |
| Current finished/current/unfinished work | [Project status](PROJECT-STATUS.md) |
| Terms and acronyms | [Glossary](GLOSSARY.md) |
| Identity/organisation detail | [Identity and organisation](IDENTITY-ORGANISATION.md) |
| Course content detail | [Course content](COURSE-CONTENT.md) |
| Enrollment/learning detail | [Enrollment and learning](ENROLLMENT-LEARNING.md) |
| Shared infrastructure | [Shared infrastructure](SHARED-INFRASTRUCTURE.md) |
| SStack seam | [SStack MVC service manifest](SSTACK-MVC-SERVICE-MANIFEST.md) |
| UI migration | [Material design UI/UX migration](MATERIAL-DESIGN-UI-UX-MIGRATION.md) |
| Mobile/PWA proposal | [Mobile-first PWA transformation plan](MOBILE-FIRST-PWA-TRANSFORMATION-PLAN.md) |
| Production readiness | [Production readiness plan](PRODUCTION-READINESS-PLAN.md) / [TODO](PRODUCTION-READINESS-TODO.md) |

---

## 11. Change record

| Date | Change |
|---|---|
| 2026-12-27 | Initial multi-audience project overview covering purpose, users, current capabilities, gaps, architecture, status, local trial, and roadmap. |
