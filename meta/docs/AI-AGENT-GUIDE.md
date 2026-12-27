# SovereignStack-LMS — AI Agent Guide

| Field | Value |
|---|---|
| Document ID | SS-LMS-AI-AGENT-GUIDE-001 |
| Version | 1.0 — agent-facing operating manual |
| Date | 2026-12-27 |
| Audience | Local CLI agents, cloud/remote agents, IDE agents, read-only agents, human-directed agent sessions |
| Code baseline | `main` at `a2470da`; application features merged through PR #53 |
| Related docs | [AGENTS.md](../../AGENTS.md), [Project overview](PROJECT-OVERVIEW.md), [Technical manual](TECHNICAL-MANUAL.md), [User guide](USER-GUIDE.md), [Project status](PROJECT-STATUS.md), [Glossary](GLOSSARY.md) |

This guide tells an AI agent how to orient, choose safe tools, execute common change types, verify work, and hand off cleanly. All project rules in [`AGENTS.md`](../../AGENTS.md) and the maintained docs remain authoritative.

---

## 1. Authority and reading order

1. **Current user instruction** — follow the current task and permission scope.
2. **Repository state** — `git status`, `git diff`, `git log`, actual code/tests override stale docs.
3. **[`AGENTS.md`](../../AGENTS.md)** — project constraints, commands, pitfalls, agent compatibility.
4. **[Project status](PROJECT-STATUS.md)** — finished/current/unfinished snapshot and open decisions.
5. **[Glossary](GLOSSARY.md)** — project-wide terms and acronyms.
6. **Task-specific docs** — technical manual, domain docs, plans, UI/PWA/production-readiness docs.
7. **Historical docs** — read for provenance; do not treat old pre-relocation paths as current.

If docs conflict: verify against code/tests, fix the current-state doc, and preserve historical captured facts with notes instead of rewrites.

---

## 2. Agent environment matrix

| Capability | If available | If unavailable |
|---|---|---|
| File read/search/write | Work directly in repo | Use whichever file tools exist; otherwise report required changes |
| Shell/PHP/Composer | Run PHPUnit, PHPStan, CS Fixer, console commands | Report exact commands to run; do not fabricate results |
| MySQL/MariaDB + `DATABASE_URL` | Run integration/functional suites against `lms_test` | Run only unit/architecture/static checks; report DB-backed tests not run |
| `gh`/push access | Follow branch → PR → CI → merge workflow when authorized | Leave local commits/patch/diff; report PR/CI as not performed |
| Browser automation | Verify UI/SPA viewports, focus, 401/409 flows | Rely on PHP functional tests/static/Twig/contrast checks; state no browser verification |
| MCP/plugin tools | Use when helpful; never as runtime dependency | Use native CLI/tools; do not block on MCP |
| Local Apache/systemd | Use `meta/scripts/lms-server`; `pkexec` never `sudo` | Do not attempt system administration; report operator steps |
| Network | Install deps only if permitted | Work with tracked files and existing `vendor/` if present |

### Hard privacy/safety rules

- Never commit unless explicitly requested; never push/merge/force-push/change remotes/credentials without authorization.
- Never read, print, commit, or exfiltrate `.env.local`, local credentials, API keys, or test passwords.
- Do not run destructive DB commands against `lms`; tests use `lms_test`.
- Do not discard uncommitted user/agent work. Check `git status --short` and `git diff` first.
- Do not invent browser/CI/PR results. State exactly what ran.
- Do not add external CDNs, inline scripts/styles, JS frameworks, PWA caches, or runtime SStack imports.

---

## 3. Fast repository orientation

| Need | Look here |
|---|---|
| Routes | `php bin/console debug:router --env=dev`; controllers under `Controller/` |
| Domain rules | `Service/<Domain>/` + `Model/<Domain>/` + domain docs in `meta/docs/` |
| Persistence | `Repository/<Domain>/`; migrations in `migrations/` |
| Security/auth | `Security/`, `config/packages/security.php` |
| Shared infrastructure | `Support/`; see `SHARED-INFRASTRUCTURE.md` |
| UI | `templates/`, `public/assets/css/`, `public/assets/js/` |
| Config/DI | `config/packages/*.php`, `config/services.php`, `config/app.toml` |
| Tests/guards | `tests/Unit`, `tests/Architecture`, `tests/Integration`, `tests/Functional` |
| Local server | `meta/scripts/lms-server`, `LOCAL-SERVER.md` |
| Current task register | `meta/docs/PROJECT-STATUS.md` |
| Terms | `meta/docs/GLOSSARY.md` |

Quick status checks:

```bash
git status --short
git log --oneline -5
gh pr list --state open        # if available
php bin/console debug:router --env=test
```

---

## 4. Non-negotiable invariants

1. Root code layout: no `src/`; docs/scripts stay under `meta/`; no root `docs/` or `scripts/`.
2. All 49 baseline `app_*` routes remain; `RouteParityTest` must pass. New `/spa-api/v1/...` routes use `spa_*` names.
3. Auth/verification/reset/account-password/admin/token routes stay server-rendered MPA.
4. No monolithic SPA, JWT/bearer browser auth, React/Vue/Bootstrap/Tailwind, external CDN, or JS build step.
5. No PWA manifest/service worker/offline cache without explicit approval.
6. No Doctrine ORM; DBAL + repositories only. MySQL 8.4 and MariaDB 12.3 both compatible; no SQLite.
7. No project config YAML; only `.github/workflows/ci.yml` (`ConfigFormatTest`).
8. Services HTTP/View-free; Models framework/DB-free; Repositories HTTP/View-free; Controllers thin/no DBAL.
9. Service audit writes inside transactions (`AuditTransactionRulesTest`).
10. Lesson HTML sanitized server-side; JS uses `textContent` for non-HTML fields and `DOMParser` for sanitized HTML.
11. No sensitive data or CSRF tokens in `localStorage`, `sessionStorage`, `IndexedDB`, or service-worker cache.
12. Strict CSP: no inline scripts, inline event handlers, inline styles, or external assets.
13. `/spa-api/` mutations require same-origin assurance + `Content-Type: application/json` + valid `X-CSRF-Token` (`spa_api`).
14. Preserve CSRF, tenant/organisation membership checks, and service-side permission enforcement.
15. Never include agent-specific runtime dependencies or local absolute paths in application code.

---

## 5. Task playbooks

### 5.1 Bug fix

1. Reproduce via targeted PHPUnit test or browser tool.
2. Identify whether the bug is domain/service, controller/HTTP, security, UI template/CSS, or JS island.
3. Write/extend a failing test at the right layer.
4. Fix at the highest responsible layer (business rule in service/model; HTTP mapping in controller/listener; presentation in Twig/CSS/JS).
5. Run targeted test then relevant full suite + PHPStan/CS.
6. Update current-state docs if behavior/status changes; never rewrite historical snapshots.

### 5.2 New/modified domain use case

1. Check the relevant domain doc + existing service/commands/queries/policies.
2. Define typed input command/query in `Service/<Domain>/Command|Query/` as existing conventions dictate.
3. Put invariants in `Model/<Domain>/`, permissions/transaction/audit/outbox in `Service/<Domain>/`.
4. Add repository interface + DBAL implementation only if persistence changes; add migration if schema changes.
5. Add thin controller route/action; validate CSRF for MPA or rely on SPA guard for `/spa-api/`.
6. Add unit/architecture/integration/functional coverage as appropriate.
7. Update `GLOSSARY.md`/domain docs/status if terms/status change.

### 5.3 Add a migration

1. Use Doctrine Migrations under `migrations/`; no ORM schema mapping.
2. Maintain MySQL 8.4 + MariaDB 12.3 compatibility (avoid engine-specific constructs without compatibility proof).
3. Preserve baseline migrations; do not edit historical migration files unless task explicitly requires.
4. Add/update schema/repository tests; run integration suite on both engines in CI.
5. Document any table/constraint/trigger change in the technical/domain docs.

### 5.4 MPA template/UI change (M3)

1. Read `MATERIAL-DESIGN-UI-UX-MIGRATION.md`, `MATERIAL-DESIGN-TOKENS.md`, `base.html.twig`.
2. Use owned M3 classes/tokens only; no raw hex in components.css; no inline style/script.
3. Preserve form `method`/`action`/`_csrf_token`/field `name`/`id`/autocomplete/submit names.
4. Maintain accessible labels, aria-describedby/aria-invalid, skip link, heading hierarchy, 44/48px targets.
5. Verify `lint:twig`, `DesignTokensTest`, `ui_detect_antipatterns`/`ui_a11y_audit_twig`/`ui_contrast_audit` if available.
6. Check 1280px + 390px and 240/280/320px small-phone stress; light/dark token contrast; reduced motion.
7. If no browser/UI tools, say so; rely on tests/static checks.

### 5.5 SPA island/BFF change

1. Read `HYBRID-SPA-ARCHITECTURE-PLAN.md`, SPA-0/SPA-1 implementation notes, current `spa-api.js`/islands.
2. BFF controller stays thin over service layer; validate JSON body (64 KiB max, depth 32, object-only, explicit fields) and let `ProblemResponseListener` map exceptions.
3. Preserve `/spa-api/` firewall/session sharing, CSRF `spa_api` token, same-origin guard, `no-store`, CSP.
4. Keep native forms/server fallback; no web storage; DOM-safe rendering; 401 hard redirect; 403 error; 409 reload/retry UX; `aria-busy`; focus/announcements.
5. Update `data-*` hooks and server template; cache-bust script URL query when asset changes.
6. Add functional BFF/guardrail tests; verify with browser automation at 240/280/320/390/1280 and 401/409 flows if available.
7. Update `HYBRID-SPA-ARCHITECTURE-PLAN.md`, `PROJECT-STATUS.md`, README/docs indexes if scope/status changes.

### 5.6 Security/auth change

1. Read identity/organisation docs, `config/packages/security.php`, `Security/`, `Support/Http`.
2. Keep service-level permission/membership enforcement; never rely on client flags.
3. Check CSRF tokens, same-origin guard, session revocation markers, audit in transaction, last-admin guards, scoped roles.
4. Add positive + negative functional/integration tests (403/401/409, foreign learner, inactive membership).
5. Avoid leaking exception detail; problem responses follow no-leak rule.
6. Use `ProblemDetailsFactory`/correlation IDs; do not inline different JSON error shapes.

### 5.7 Documentation/status update

1. Check `git status` and current docs; follow maintained-doc sync rules.
2. Update README/status/active plan/tracker/glossary as relevant.
3. Do not rewrite historical captured facts; append relocation/current-state notes.
4. Verify relative links (no broken links) and `git diff --check`.
5. If docs include YAML examples/artifacts, ensure `ConfigFormatTest` remains green.

### 5.8 PR/CI workflow

1. Check `gh pr list --state open`; analyze/merge previous eligible PRs first when authorized.
2. Branch from `main`; commit with prefix (`feat:`, `fix:`, `refactor:`, `docs:`, `test:`).
3. Push PR when authorized; wait for CI quality + MySQL/MariaDB integration jobs.
4. Merge when eligible; update docs/status with merged state.
5. If `gh`/push unavailable: leave local commits/patch, list checks run/not run, report remaining human steps.

---

## 6. Verification matrix by change type

| Change type | Minimum local checks |
|---|---|
| Docs only | `git diff --check`; link check; `ConfigFormatTest` if YAML/tooling artifacts could exist |
| PHP domain/service | Targeted unit tests; `vendor/bin/phpunit --testsuite unit,architecture`; PHPStan; CS Fixer |
| Controller/HTTP | Targeted functional test; functional suite; PHPStan; CS Fixer; Twig/container lint as relevant |
| Migration/repository | Integration suite on configured DB; both engine compatibility CI; schema/migration tests |
| Security/auth | Functional + integration negative tests; session/CSRF/origin tests; route parity |
| Twig/CSS | `lint:twig`, unit/architecture (DesignTokensTest), UI audits if available, viewport checks |
| JS island/BFF | Functional BFF tests; manual/Playwright browser checks; syntax check; CSP/no-storage review |
| Full release candidate | All unit/architecture/integration/functional; PHPStan; CS; Composer validate/audit; container dev/test lint; Twig lint; route parity; docs sync |

Commands are in `AGENTS.md` and the [Technical manual](TECHNICAL-MANUAL.md#35-development-commands). Do not claim CI/browser results unless actually run.

---

## 7. Common pitfalls and resolutions

| Pitfall | Resolution |
|---|---|
| Stale Composer classmap after class move | `composer dump-autoload --optimize`; graceful Apache reload (`kill -USR1` pid) |
| Local Apache workers keep old code | Graceful reload; check Apache logs; clear opcache via new workers |
| `ConfigFormatTest` fails on `.playwright-mcp/` YAML | Remove generated `.playwright-mcp/` artifacts; never commit them |
| Test boots kernel before `client()` | Seed before or override `client()` with `self::ensureKernelShutdown()`; follow existing patterns |
| CSRF tests fail | Set `_csrf/<tokenId>` session token or read form token; SPA header `X-CSRF-Token`, token ID `spa_api` |
| SPA 403 in tests | Use `APP_BASE_URL` origin (`http://localhost:8000` in test) and/or `Sec-Fetch-Site: same-origin`; send valid CSRF |
| SPA 415 | Send `Content-Type: application/json` (JSON body object) |
| Workspace 409 | Reload latest; do not overwrite; ensure progress moves forward only |
| 401 in SPA | Session invalid/revoked; redirect `/login`; inspect `SessionSecuritySubscriber` |
| Functional tests fail DB connection | Need `DATABASE_URL` override targeting `lms_test`; migrate test DB |
| PHPUnit deprecations | Pre-existing; not failures (check counts in status/technical manual) |
| PHPStan upgrade notice | Upstream notice; errors still fail analysis |
| `meta/external` YAML breaks guard | `ConfigFormatTest` excludes `meta/external`; do not remove exclusion |
| Historical doc path mismatch | Current paths are root code + `meta/`; do not rewrite old snapshots |

---

## 8. Current priority/task register for agents

Read live [`PROJECT-STATUS.md`](PROJECT-STATUS.md) first; summary at snapshot:

1. **Immediate known defect:** 240–320px learner lesson title/status sliver (fixed-width status chip squeezes title). Add responsive stack/`min-width:0` fix and regression coverage.
2. **SPA-1 follow-ups:** `learning/show` island not mounted; no committed Playwright/Node E2E harness.
3. **SPA-2:** Course Authoring Studio island over 14 actions with BFF endpoints, dirty-draft guard, sanitized preview, keyboard ordering, 409 non-destructive conflict, no storage.
4. **SPA-3:** catalogue/organisation filtering + OWASP/WCAG QA.
5. **UI2–UI4:** organisation/admin M3; course/learning/enrollment M3; cleanup and final QA.
6. **P0 remaining:** deployment/secrets/backups, async/observability, security/quality gates, DB-lock flake, P0 exit review.
7. **Mobile/PWA:** proposal only; needs explicit decision on device floor/role parity/offline/security/privacy/a11y before implementation. Do not add manifest/service worker/offline cache without approval.
8. **P1–P5:** gated; do not start before entry gates/owners are agreed.

Task-specific docs to open before starting are linked in `PROJECT-STATUS.md`.

---

## 9. Stop conditions and authorization boundaries

Stop and report rather than guessing when:

- A task requires a decision in the open-decisions register (owners, topology, IdP, standards scope, retention, accessibility ownership, SStack model, mobile/PWA approval, commerce).
- The requested change would violate an invariant (monolithic SPA, JWT, PWA cache, ORM, YAML config, legacy tree, external CDN/build, route parity).
- Secrets/credentials would need to be read, exposed, or committed.
- A destructive/database/admin action is requested without clear permission.
- Local/cloud tooling is insufficient to verify a claim; state what could not be checked.
- Uncommitted user/agent work conflicts with the requested edit.

When authorized, proceed with reversible, tested changes; otherwise provide a patch/plan and exact verification commands.

---

## 10. Handoff/output template

When finishing a task, report:

1. **Summary** of files/areas changed.
2. **Behavior/decisions** made and any docs updated.
3. **Verification** actually run (commands/results; note skipped checks and why).
4. **Known limitations/remaining work** or open decisions.
5. **Git state** (branch/commit/PR if any; pushed or local only).

Do not pad with speculation. Do not claim tests, CI, browser, or merges that were not run.

---

## 11. Change record

| Date | Change |
|---|---|
| 2026-12-27 | Initial AI agent guide covering authority, environment fallback, invariants, task playbooks, verification matrix, pitfalls, priority register, stop conditions, and handoff template. |
