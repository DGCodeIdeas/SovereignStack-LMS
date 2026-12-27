# SovereignStack-LMS — Contributing Guide

Thank you for considering contributing to SovereignStack-LMS! We welcome contributions of all kinds: documentation, bug fixes, features, architecture review, accessibility, security, and operations improvements.

This project is a standalone Learning Management System extracted from DGLab, built with PHP 8.4, Symfony 7.4, Doctrine DBAL (no ORM), Twig, and owned Material Design 3 CSS. MySQL 8.4 and MariaDB 12.3 are first-class databases; SQLite is not acceptable.

## Table of Contents

- [How to Contribute](#how-to-contribute)
- [Development Environment](#development-environment)
- [Making Changes](#making-changes)
- [Testing](#testing)
- [Coding Standards](#coding-standards)
- [Commit Messages](#commit-messages)
- [Pull Request Process](#pull-request-process)
- [Security](#security)
- [Community](#community)

---

## How to Contribute

1. **Check the status first.** Read [`meta/docs/PROJECT-STATUS.md`](meta/docs/PROJECT-STATUS.md) for finished/current/unfinished work and open decisions. Check `git status --short` and `git log --oneline -5` to avoid duplicating work.
2. **Discuss before you build.** For anything larger than a typo or typo-equivalent fix, open an issue or discuss on an existing issue before writing code. This is especially important for P1–P5 work, which is gated and must not start before entry gates are agreed.
3. **Work on a branch from `main`.** Name branches descriptively, e.g. `fix/login-csrf`, `feat/enrollment-progress`.
4. **Make small, focused changes.** Each PR should address one logical change. Do not bundle unrelated fixes or features.
5. **Run the quality checks.** See the verification matrix below before opening a PR.
6. **Open a PR.** Describe what changed, why, how you verified it, and any known limitations. Link related issues.
7. **Respond to review.** Address review comments promptly. If a change is no longer needed, say so and close the PR.

---

## Development Environment

### Requirements

- PHP 8.4 (`pcntl` extension required for some integration tests)
- Composer 2
- MySQL 8.4 or MariaDB 12.3 (SQLite is not acceptable)
- Optional: Apache/systemd via `meta/scripts/lms-server` for local browser verification

### Setup

```bash
# Clone the repository
git clone <repo-url>
cd SovereignStack-LMS

# Install dependencies
composer install

# Create local environment file (gitignored; never commit it)
cp .env .env.local
# Edit .env.local with your local database credentials and APP_BASE_URL

# Create and migrate the test database
export DATABASE_URL="mysql://<user>:<password>@127.0.0.1:3306/lms_test?charset=utf8mb4"
php bin/console doctrine:migrations:migrate --env=test --no-interaction --allow-no-migration
```

### Local Server (optional)

```bash
./meta/scripts/lms-server enable    # starts local Apache on http://127.0.0.1:8082 (pkexec may prompt)
./meta/scripts/lms-server status    # service health + /health + /ready
./meta/scripts/lms-server logs      # Apache error/access logs
./meta/scripts/lms-server doctor    # dependency/env/port/readiness checks
```

Privileged operations use `pkexec`; never use `sudo`. After changing PHP classes or Composer autoload, run `composer dump-autoload --optimize` then gracefully reload Apache:

```bash
kill -USR1 "$(cat ~/.local/share/sovereignstack-lms/apache/run/apache.pid)"
```

---

## Making Changes

1. Create a branch from `main`:

```bash
git checkout -b fix/your-issue main
```

2. Make your change. Keep it focused on one logical concern.

3. Run the relevant checks (see Testing and Coding Standards below).

4. Commit with a conventional prefix:

```bash
git add <changed-files>
git commit -m "type(scope): short description"
```

Example:

```bash
git commit -m "fix: enrollment progress accepts only monotonic status transitions"
```

### What NOT to do

- Do not commit secrets, credentials, `.env.local`, or test passwords.
- Do not introduce Doctrine ORM, external CDNs, client-side SPA routing for auth/admin routes, JWT/bearer authentication, or a PWA manifest/service worker without explicit approval.
- Do not add client-side routing for auth, verification, password-reset, account-password, or platform-admin routes.
- Do not rewrite historical baseline/spec snapshots; add a relocation/current-state note instead.

---

## Testing

Run the full verification matrix before opening a PR:

```bash
# Code quality
composer validate --strict --no-check-publish
composer audit
composer cs-check            # dry run
composer cs-fix              # apply fixes
composer static-analysis     # PHPStan level max

# Containers and templates
php bin/console lint:container --env=test
php bin/console lint:container --env=dev
php bin/console lint:twig templates --env=test

# Tests (database-backed; requires migrated lms_test)
export DATABASE_URL="mysql://<user>:<password>@127.0.0.1:3306/lms_test?charset=utf8mb4"
php bin/console doctrine:migrations:migrate --env=test --no-interaction --allow-no-migration

vendor/bin/phpunit --testsuite unit,architecture
vendor/bin/phpunit --testsuite integration
vendor/bin/phpunit --testsuite functional
```

- PHPUnit deprecation notices are pre-existing (65 unit+architecture, 27 integration, 9 functional) and are not failures.
- `pcntl` is required for the admin concurrency integration test; skipped where unavailable.
- If you changed PHP classes or Composer autoload, run `composer dump-autoload --optimize` before running tests.

### Targeted test runs

```bash
vendor/bin/phpunit tests/Functional/EnrollmentLearningFlowTest.php --filter testSpa
vendor/bin/phpunit tests/Architecture/ConfigFormatTest.php
```

---

## Coding Standards

- PHP 8.4 syntax.
- Follow existing file conventions: namespaces, strict_types, framework-free models, thin controllers, service-level policy.
- Do not add code comments unless needed to explain non-obvious behavior (being asked for a comment is the exception).
- Keep controllers thin; delegate to Services. Controllers do not use DBAL or legacy repositories directly.
- Service audit writes must be inside a DB transaction.
- Mail sending stays confined to Services/Support.
- Canonical service contracts have one definition.
- Use PHP 8.4 syntax and project conventions.
- Respect the strict CSP: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'. Do not add inline scripts, inline event handlers, inline styles, or external assets.
- Use `textContent`/DOM nodes for non-HTML fields; sanitized lesson HTML may be parsed with `DOMParser`; server-side sanitization remains mandatory.
- Preserve CSRF protection, tenant/organisation membership checks, and service-level permission checks.
- No CORS headers for `/spa-api/`; it is same-origin only.

---

## Commit Messages

Use conventional commit prefixes:

- `feat:` — new user-facing or internal capability
- `fix:` — bug fix
- `refactor:` — code reorganization without behavior change
- `docs:` — documentation only
- `test:` — adding or changing tests

Examples:

```
feat: add enrollment workspace SPA island
fix: enrollment progress rejects backward status transitions
refactor: move enrollment controller to service-layer commands
docs: add technical manual and AI agent guide
test: add route parity test for SPA-1 endpoints
```

Commit messages should be concise and describe *what* changed and *why*, not how.

---

## Pull Request Process

1. Push your branch to the repository.
2. Open a pull request against `main`.
3. Wait for CI to pass on **both** MySQL 8.4 and MariaDB 12.3.
4. Address review comments. Do not force-push after review has begun unless necessary; if you must, explain why.
5. Merge when CI is green and review is approved.

PRs should include:

- What changed and why
- Which routes/endpoints are affected
- How you verified (commands run, results)
- Any known limitations or follow-up work
- Links to related issues

---

## Security

### Reporting

Do **not** disclose security vulnerabilities publicly. Report security issues to the project maintainer through the repository contact. Include steps to reproduce, impact, and suggested mitigation.

### Security rules in this project

- Logout requires POST and a valid Symfony CSRF token; authenticated requests to baseline `GET /logout` return 405 without ending the session.
- `/spa-api/` mutating methods require same-origin assurance, `Content-Type: application/json`, and a valid `X-CSRF-Token` (`spa_api` token ID).
- All non-HTML fields written from JS must use `textContent`/DOM nodes; sanitized lesson HTML may be parsed with `DOMParser`.
- Preserve CSRF protection, tenant/organisation membership checks, and service-level permission checks. Client-side permission flags are UX hints only.
- No CORS headers for `/spa-api/`; it is same-origin only.
- Do not implement a monolithic SPA; continue the selective hybrid MPA + SPA islands architecture.

See `meta/docs/HYBRID-SPA-ARCHITECTURE-PLAN.md` and `meta/docs/MOBILE-FIRST-PWA-TRANSFORMATION-PLAN.md` for security architecture details.

---

## Community

This project follows its [Code of Conduct](CODE_OF_CONDUCT.md). By participating, you are expected to uphold this code. Report unacceptable behavior to the project maintainer.

Be respectful, assume good faith, and remember that documentation and tests are as important as code. Thank you for contributing!
