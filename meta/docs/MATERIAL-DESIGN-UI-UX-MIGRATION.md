# Material Design 3 UI/UX Migration Plan

| Field | Value |
|---|---|
| Document ID | SS-LMS-UI-ARCH-001 |
| Version | 1.0 — implementation-ready proposal |
| Date | 2026-12-22 |
| Baseline | `main` at `c2a0a8a` (merge of PR #40) |
| Scope | Replace the current custom/Bootstrap-assumed UI with Material Design 3 (M3) using an owned token CSS system and a full Twig refresh |
| Status | UI0 (PR #39) + UI1 (PR #40 + PR #41 visible M3 cutover, research & `.kilo/` tooling) implemented: M3 tokens, base/components CSS, shell, auth/account & error templates active (`app.css` unlinked); UI2–UI4 cleanup/QA pending |
| Design tokens | `meta/docs/MATERIAL-DESIGN-TOKENS.md` (token source, contrast results, font/icon licenses and PUA map) |
| Template research | `meta/docs/MATERIAL-DESIGN-TEMPLATE-RESEARCH.md` (multi-engine template comparison & synthesis) |
| Hybrid SPA plan | `meta/docs/HYBRID-SPA-ARCHITECTURE-PLAN.md` (SPA-0 guardrails and SPA-1 learner workspace island implemented; selective SPA islands SPA-2–SPA-3 pending) |
| Mobile product proposal | `meta/docs/MOBILE-FIRST-PWA-TRANSFORMATION-PLAN.md` (small-phone flows, accessibility, low-data behavior, and optional PWA; implementation approval pending) |
| Programme tracking | Fused into `meta/docs/PRODUCTION-READINESS-PLAN.md` §6 (UI programme) and `meta/docs/PRODUCTION-READINESS-TODO.md`; this file remains the detailed UI design |

---

## Current mobile/PWA note

A separate [mobile-first LMS and installable PWA proposal](MOBILE-FIRST-PWA-TRANSFORMATION-PLAN.md) sets small phones as a primary design target and audits the retained external UI references for app-like interaction patterns. The existing UI0–UI4 migration has not yet completed the responsive and accessibility verification described there; PWA and offline implementation remain unapproved.

## 1. Decision summary

The owner selected:

1. **Implementation:** an **owned Material 3 token/component CSS system** plus a refresh of all Twig templates. No third-party CSS framework and no Material Web runtime dependency.
2. **Material expression:** **selective M3 Expressive** — M3 color/type/shape/elevation/motion tokens, with Expressive shape/type/motion used where it aids hierarchy; admin and data-dense surfaces stay restrained.
3. **Theme:** light and dark palettes generated from the current brand seed **`#2457c5`**, switched automatically with `prefers-color-scheme` (no JavaScript toggle in this migration).
4. **Fonts/icons:** **self-host Roboto + Material Symbols** under `public/assets`, with system-font fallback and no runtime CDN dependency.
5. **Baseline clarification:** the repository currently has **no Bootstrap dependency and no Bootstrap CSS/JS**. The current UI is a 252-line `public/assets/app.css` with custom classes and 19 Twig templates. This migration therefore replaces the custom UI rather than removing a Bootstrap package.

### Non-goals

- No controller, route, form field, CSRF, validation, session, database or product-flow changes.
- No JavaScript framework/SPA, no custom-element runtime, no Material Web/Lit adoption.
- No Material You dynamic user-color picker or theme toggle in this migration.
- No new pages or new product features; empty states/iconography/active nav are presentation improvements only.
- No CDN runtime fonts/icons; no external stylesheet fetch.

---

## 2. Current UI audit

### 2.1 Stack and assets

- `composer.json` includes `symfony/asset-mapper`, but there is no `config/packages/asset_mapper.yaml`, no `importmap.php`, no `assets/` directory and no `package.json`.
- `templates/base.html.twig` loads only `<link rel="stylesheet" href="/assets/app.css">`.
- `public/assets/app.css` is 252 lines of hand-written CSS with `:root` variables (`--primary: #2457c5`, light-only `color-scheme: light`).
- No JavaScript exists in the app (`<script>`, `data-*` behaviors, modals, dropdowns, tabs are absent).
- 19 Twig templates: base, error, 6 identity/auth/account pages, 2 admin pages, 3 course pages, 2 learning pages, 2 enrollment pages, 2 organisation pages.

### 2.2 Current components and classes

| Current pattern | Files/classes | Notes |
|---|---|---|
| Top navigation | `.site-header`, `.site-nav`, `.brand`, `.nav-links` | Plain links; no active state, skip link, responsive disclosure or icon affordance |
| Alerts/flashes | `.alert`, `.alert-error`, `.alert-success`, `.alert-danger`, `.alert-warning`, `.alert-info` | Flash loop uses `role="status"` for every label, including errors |
| Forms | `.form`, `.form-field`, `.form-links`, `.field-hint`, `.field-error` | Native inputs/selects/textareas, `novalidate`, CSRF hidden fields; server-side errors rendered as `<p class="field-error" role="alert">` |
| Buttons | `.button`, `.button-secondary`, `.danger` | Some `<button>` elements have no class (e.g., learning/enrollment actions); one secondary button styles only; no consistent size/state model |
| Containers | `.panel`, `.details`, `.details-row` | Cards and definition lists |
| Tables | `<table>`, `<table class="data-table">` | Captions present; no responsive wrapper; dense columns/actions |
| Status/chips | `.tag-list`, `.tag` | Text chips for roles/permissions/status |
| Prose/content | `.lesson-content`, `.muted` | Sanitized lesson HTML; 60ch max width |
| Organisation list | `.organisation-list`, `.member-count` | Simple list with count |
| Error page | `templates/error.html.twig` | Minimal fallback; inherits base layout |

### 2.3 UX/accessibility gaps found

- No skip-to-content link; no `aria-current` on navigation.
- No responsive layout strategy for wide tables; container max-width is `40rem`, narrower than several tables.
- Navigation wraps without a compact/mobile pattern.
- Flash alert roles are not label-sensitive (errors should not use `role="status"`).
- Form inputs rely on visual adjacency for hints/errors; add `aria-describedby`/`aria-invalid` where errors/hints exist.
- Button components are inconsistent (`button` class omitted on several action buttons; danger/secondary coverage is partial).
- No dark theme support; print/zoom/reduced-motion behavior is not defined.
- No visual design tokens beyond a handful of hex variables; no Material typography, shape, elevation or state-layer system.

---

## 3. Online research findings

Verified online on 2026-12-22.

| Source / package | Current finding | Implication |
|---|---|---|
| Material Design 3 / **M3 Expressive** (`m3.material.io`, “M3 Expressive: Engaging UX Design”) | Current Material Design direction; M3 plus expressive color/type/shape/motion | Use M3 token roles and selective Expressive styling; do not treat a CSS framework as the spec substitute |
| **`@material/web` 2.5.0** (`material-components/material-web`, Apache-2.0, Lit-based) | Latest 2.5.0 (npm 2026-07-15). **Maintenance mode** announced 2024-06-10 (discussion #5642); no planned new features/components. Has button/checkbox/chip/dialog/divider/fab/focus ring/icon/icon-button/list/menu/progress/radio/ripple/select/slider/switch/tabs/text-field. Roadmap lists missing components: card, data table, top app bar, navigation bar/drawer/rail, snackbar, banner, badge, autocomplete, segmented button, tooltip, etc. | Not selected as the primary system: missing cards/nav/table/snackbar and maintenance risk; adopting it would still require custom CSS and JS/Lit/shadow DOM/form integration |
| **Material Components for Web (`material-components-web` 14.0.0)** | GitHub repository **archived** (last push 2025-01-13) | Not selected; legacy Material 2 implementation, not latest Material 3 |
| **BeerCSS 5.0.3** (MIT, active 2026-12-03, ~14.5 kB, `material-dynamic-colors` dependency) | Third-party CSS framework claiming M3 Expressive; components include card, table, snackbar, navigation, input, select, typography, etc. | Valid accelerated alternative, but third-party/design-control trade-off; owned CSS selected for complete control and no extra runtime dependency |
| **Material Color Utilities** (`@material/material-color-utilities`, Apache-2.0) | Latest 0.4.0 had broken Node ESM imports at research time; **0.3.0 used locally** to generate tokens | Use at design/build generation time to derive the `#2457c5` light/dark tonal palettes (`SchemeContent` for brand fidelity); commit static tokens; no runtime JS dependency |
| **Material Symbols** (`material-symbols`, Apache-2.0) | Latest variable icon font/CSS | Self-host a subset (Rounded selected; UI0 ships 39 PUA glyphs, 40 KB); include license |
| **Roboto** (Google Fonts, **SIL OFL 1.1**) | M3 default typeface | Self-host Latin variable WOFF2 (43 KB) with system-font fallback; include OFL license |
| **Symfony 7.4 PHP/Twig frontend** | No `package.json`/importmap consumption today; direct static asset path | Keep zero-build static CSS/font assets; no Node toolchain required |

### Why not `@material/web` or BeerCSS

- `@material/web` is the official web-component library, but its maintenance-mode status and missing components (cards, tables, navigation, snackbar/banner, etc.) make it unsuitable as the complete system for this server-rendered LMS. Using it would require Lit/AssetMapper importmap setup, custom-element form handling and shadow-DOM overrides for the majority of screens.
- BeerCSS would speed up markup migration but introduces a third-party visual/API layer and a dynamic-colors dependency. The app has only ~250 lines of custom CSS and 19 simple Twig templates; an owned M3 token layer is smaller to govern and aligns with the SStack/standalone UI ownership.
- MDC is archived and Material 2-era; rejected.

---

## 4. Target UI/UX architecture

### 4.1 Principles

1. **M3 tokens, not ad-hoc hex values.** Every color, type role, shape, elevation and motion value comes from semantic custom properties.
2. **Semantic HTML first.** Native `<form>`, `<input>`, `<select>`, `<textarea>`, `<button>`, `<table>`, `<dl>`, headings and lists remain the interaction model; no JS is required for the primary journeys.
3. **Server-rendered Twig.** Forms remain POST + CSRF + server validation; `novalidate` stays where present; no client-side state.
4. **Selective Expressive.** Use Expressive shape/type/motion to create hierarchy on learner-facing surfaces; keep admin/table screens compact, predictable and dense.
5. **Accessible by default.** WCAG 2.2 AA contrast, visible focus, 48 px touch targets, skip link, keyboard order, error associations, reduced-motion support and color-independent semantics.
6. **Zero-build, self-contained assets.** CSS files and WOFF2 fonts live under `public/assets`; no CDN, no Node build required. `symfony/asset-mapper` remains optional/not required for this migration.

### 4.2 Asset and CSS layout

```text
public/assets/
  css/
    tokens.css        # :root light tokens + prefers-color-scheme dark tokens
    base.css          # reset, typography, layout/window classes, focus, skip link
    components.css    # top app bar, buttons, fields, cards, banners, tables, chips, details, prose
  fonts/
    roboto/
      roboto-latin-variable.woff2
      LICENSE.txt
    material-symbols/
      material-symbols-rounded.woff2
      material-symbols.css
      LICENSE.txt
```

Link `tokens.css`, `base.css`, `components.css` (and optionally `material-symbols.css`) from `templates/base.html.twig`. Keep the stylesheets unminified/readable in source; minification is optional deployment tooling (not introduced in this migration). Add cache-busting via deployment/versioning or `asset()`/static version query if needed; do not introduce a build step.

CSS organization uses cascade layers:

```css
@layer tokens, reset, base, layout, components, utilities;
```

No `app.css` legacy selectors remain in the final state. Class names use an `m3-` component prefix (for example `m3-top-app-bar`, `m3-button`, `m3-button--outlined`, `m3-button--danger`, `m3-card`, `m3-data-table`, `m3-banner`, `m3-chip`, `m3-text-field`) to avoid colliding with generic layout names and to make component ownership explicit.

### 4.3 Token system

**Color (light + dark):** Generate tonal palettes from seed `#2457c5` using Material Color Utilities/Material Theme Builder and commit the resulting values. Required M3 roles include:

- `primary`, `on-primary`, `primary-container`, `on-primary-container`
- `secondary`, `on-secondary`, `secondary-container`, `on-secondary-container`
- `tertiary`, `on-tertiary`, `tertiary-container`, `on-tertiary-container`
- `error`, `on-error`, `error-container`, `on-error-container`
- `surface`, `on-surface`, `surface-variant`, `on-surface-variant`, `surface-dim`, `surface-bright`, `surface-container-lowest/low/high/highest`
- `outline`, `outline-variant`, `shadow`, `scrim`, `inverse-surface`, `inverse-on-surface`, `inverse-primary`

Token names use the standard M3 custom-property convention, e.g. `--md-sys-color-primary`, `--md-sys-color-on-primary`, `--md-sys-color-surface-container`, `--md-sys-color-outline-variant`.

Add M3 does not define semantic success/warning/info roles; define application roles explicitly and verify contrast in both schemes:

- `--m3-color-success`, `--m3-color-on-success`, `--m3-color-success-container`, `--m3-color-on-success-container`
- `--m3-color-warning`, `--m3-color-on-warning`, `--m3-color-warning-container`, `--m3-color-on-warning-container`
- `--m3-color-info`, `--m3-color-on-info`, `--m3-color-info-container`, `--m3-color-on-info-container`
- Map flash labels: `error`/`danger` → M3 error roles; `success` → success roles; `warning` → warning roles; `info` → info/primary-container roles.

Theme switching:

```css
:root { color-scheme: light dark; /* light tokens */ }
@media (prefers-color-scheme: dark) {
  :root { /* dark tokens */ }
}
```

Keep a future `[data-theme="dark"]` hook only if a user toggle is added later; do not add JavaScript now.

**Typography:** Self-hosted variable Roboto with M3 type roles: display (large/medium/small), headline, title, body and label (large/medium/small). Map current elements:

| Element | M3 role / treatment |
|---|---|
| Page `h1` | `headline-medium` or `headline-small` (compact: headline-small) |
| Section `h2` | `title-large` |
| Sub-section `h3`/`h4` | `title-medium` / `title-small` |
| Body copy | `body-large` (16sp) / `body-medium` (14sp) |
| Form labels/buttons | `label-large` |
| Helper/error text | `body-small` / `label-medium` |
| Lesson prose | `body-large`, line-height ≥ 1.6, max 65–75ch |

Font stack: `'Roboto', system-ui, -apple-system, 'Segoe UI', Helvetica, Arial, sans-serif`; `@font-face` `font-display: swap`; preload only the primary WOFF2 if performance measurement justifies it.

**Shape:** token scales `none`, `extra-small` (4px), `small` (8px), `medium` (12px), `large` (16px), `extra-large` (28px), `full` (999px). Selective Expressive: cards/panels use medium/large corners, primary buttons use full/rounded shape, chips full; dense tables/inputs use small/medium. Do not apply large expressive corners to every admin container.

**Elevation:** token levels 0–5; prefer outlined/tonal cards for admin clarity; use a low elevation for top app bar/surfaces if needed. Avoid heavy shadows in dark mode; use surface tonal roles + outline.

**Motion:** use M3 duration/easing tokens for hover/focus/expand/enter; subtle only. Always respect `@media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation-duration: 0.01ms !important; transition-duration: 0.01ms !important; scroll-behavior: auto !important; } }` (scoped sensibly).

### 4.4 Layout and navigation

- Window size classes: compact `<600px`, medium `600–839px`, expanded `840–1199px`, large `1200–1599px`, extra-large `≥1600px`.
- Page shell: skip link → top app bar/navigation → main content. Use a `max-width` around `80rem` for app pages; auth pages use a centered card around `26–28rem`; lesson prose `65–75ch`.
- Navigation remains server-rendered links. On compact widths, allow a scrollable/wrapping primary nav row (or native `<details>` disclosure if needed); do not require JavaScript. Mark the current route with `aria-current="page"` where Twig can determine it. Include a visible brand and clear sign-in/register or signed-in links.
- Tables wrap in a responsive `.m3-table-container` with horizontal scrolling and a minimum width; keep captions and all actions accessible. Consider stacked mobile cards only where it improves readability without hiding actions.
- Forms use M3 outlined text fields/selects/textareas with 48px touch targets; group related fields in cards with clear section headings; use responsive two-column form rows where it helps at expanded widths.

### 4.5 Accessibility and UX requirements

- Skip link as first focusable element; `main` target with `id="main-content"`.
- Correct heading hierarchy (`h1` once per page; nested `h2`/`h3`/`h4`); no heading level for visual size alone.
- Inputs keep existing `id`/`name`/`type`/`autocomplete`/`required`/`pattern`/`novalidate`; add `aria-describedby` for hints/errors and `aria-invalid="true"` for field errors where Twig has errors. Error text must not rely on color alone.
- Flash banners: use `role="alert"` for error/danger/warning and `role="status"` for success/info; include an icon plus text; do not use `alert` for ordinary informational copy.
- All interactive controls have accessible names; icon-only controls use `aria-label` or visually hidden text; decorative icons use `aria-hidden="true"`.
- Keyboard: logical DOM order, visible focus ring with ≥3:1 contrast, no keyboard traps, buttons/links distinguishable by role.
- Contrast: verify light and dark tokens with WCAG 2.2 AA for text, controls and focus indicators; verify semantic success/warning/info roles in both schemes.
- Touch targets: minimum 48×48 CSS px or equivalent spacing for mobile controls.
- Motion: respect `prefers-reduced-motion`; no autoplay/looping animations.
- Tables: keep `<caption>`, `<thead>`, `scope="col"`; ensure action forms remain keyboard reachable.
- Forms with destructive actions keep existing semantics and labels; styling danger actions must not add accidental confirmation behavior without product scope.

---

## 5. Component specification and class migration

| Current component | Target M3 component/classes | Rules |
|---|---|---|
| `.site-header`/`.site-nav`/`.nav-links` | `.m3-top-app-bar`, `.m3-nav-list`, `.m3-nav-link` | Sticky/standard top app bar, brand, primary nav, wrap/scroll at compact; `aria-current` support |
| `.alert`, `.alert-*` | `.m3-banner .m3-banner--error/--success/--warning/--info/--danger` | Inline page banner (not JS snackbar); role by severity; icon + text; container/on-container colors |
| `.form`, `.form-field`, `.form-links` | `.m3-form-card`, `.m3-field`, `.m3-field__label`, `.m3-field__control`, `.m3-field__hint`, `.m3-field__error`, `.m3-form-links` | Preserve native controls, `novalidate`, hidden CSRF fields; use fieldset/legend for groups; 48px controls |
| `.button` | `.m3-button` (filled) | All action buttons get a consistent component class; preserve `type`, `name`, `value`, `disabled`, `formaction` |
| `.button-secondary`; unclassed buttons | `.m3-button--outlined` / `.m3-button--tonal` | Consistent secondary actions; no unclassed `<button>` remains |
| `.danger` | `.m3-button--danger` (or outlined error variant) | Error color roles; preserve label/disabled state |
| `.panel` | `.m3-card` (outlined/tonal/elevated variant) | Section cards; avoid nested shadow clutter; responsive padding |
| `.details`/`.details-row` | `.m3-card` + `.m3-key-value-list` / semantic `<dl>` | Keep `<dl>/<dt>/<dd>`; two-column details on expanded, stacked on compact |
| `.tag-list`/`.tag` | `.m3-chip-list`, `.m3-chip` (assist/status) | Non-interactive chips use text; status chips combine label (and optional icon), not color alone |
| Tables | `.m3-data-table-container`, `.m3-data-table` | Caption/thead/scope preserved; horizontal scroll wrapper; row hover/selected tokens; action cell controls use `.m3-button--text`/icon+label |
| `.lesson-content` | `.m3-prose` | Sanitized HTML; M3 body type scale; max width; heading/list/table/`pre` spacing; images responsive |
| Navigation/page actions | `.m3-page-header`, `.m3-page-actions` | Align title/action button (e.g., Create course) consistently |
| `.organisation-list`/`.member-count` | `.m3-list` / `.m3-list-item` + `.m3-chip` | Preserve link/action semantics; count as supporting text |
| `.muted` | `.m3-supporting-text` | Use token-based on-surface-variant color |
| `error.html.twig` | `.m3-error-state`/`.m3-card` | Centered error card, clear heading, safe return link; no sensitive details |

### State and density rules

- Buttons/fields have hover, focus-visible, pressed and disabled states using M3 state layers; disabled controls remain clearly legible.
- Admin/table screens use compact density: 40–44px row heights where appropriate; touch targets still meet 48px where interactive.
- Learner-facing pages can use larger Expressive headline/hero shapes; avoid oversized type inside tables/cards.

---

## 6. Template-by-template migration map

| Template | Current purpose/components | Target M3/UX changes |
|---|---|---|
| `base.html.twig` | Header/nav, container, flash loop, block body | Skip link, M3 top app bar/nav, robust flash banner roles/icons, page layout width classes, asset links/meta theme-color, `aria-current` where possible; no JS |
| `error.html.twig` | Minimal error heading | Centered M3 error card/state with safe recovery link; keep no sensitive detail |
| `identity/security/login.html.twig` | Login form, error alert | Centered auth card; M3 outlined fields; error banner; primary filled button; focus/autocomplete preserved |
| `identity/registration/register.html.twig` | Registration form, hints/errors | Auth card; M3 fields; hint/error association; password policy hint; primary button |
| `identity/security/request_reset.html.twig` | Email reset form | Auth card; outlined email field; primary submit; generic messaging preserved |
| `identity/security/reset.html.twig` | New-password form | Auth card; password/confirmation fields with hints/errors; primary button |
| `identity/account/password.html.twig` | Change-password form | Auth card/panel; M3 fields; preserve current/new/confirmation semantics |
| `identity/account/index.html.twig` | Account details, roles/permissions chips, change-password link | M3 key-value card; chip lists; primary/secondary button for change password |
| `admin/users/index.html.twig` | Search filters + user table + pagination | Filter card with M3 fields/selects + filled search button; responsive data table; status chips; M3 pagination links |
| `admin/users/show.html.twig` | User details, roles table/assign form, organisations list, account actions | Detail card; roles data table + assign form card; org list/chips; danger actions in a clearly labeled account-actions section; preserve last-admin/self restrictions |
| `organisation/index.html.twig` | Organisation list/count + create form | M3 list/cards for organisations with counts; create-organisation form card; clear headings |
| `organisation/members.html.twig` | Members table with end-membership action + add form | Responsive M3 table; tonal/secondary end button; add-member form card; UUID hint; preserve CSRF/fields |
| `course/index.html.twig` | Courses table + create course button/status tag | Page header with filled Create button; M3 data table; status chip; empty state |
| `course/new.html.twig` | Create-course form | Form card; M3 selects/fields/textarea; hint/error associations; primary submit |
| `course/edit.html.twig` | Long authoring page: metadata, edit form, instructors table/assign, lifecycle actions, modules/lessons nested panels/forms, reorder buttons, content textarea | Sectioned M3 cards; clear hierarchy (`h1`→`h2`→`h3`→`h4`); lifecycle action group with appropriate emphasis/danger styling; disabled reorder buttons retain state; nested module/lesson cards; sticky-free no-JS layout; responsive forms; preserve every form action, hidden input, CSRF token and button name/value |
| `learning/index.html.twig` | Published course catalogue table + enroll forms | Catalogue M3 cards/table; description/type hierarchy; filled/tonal Enroll buttons with accessible names; empty state |
| `learning/show.html.twig` | Course description, module/lesson content and required tag, enroll CTA | M3 article/cards; required/optional chips; readable lesson prose; clear enroll CTA; no data/behavior change |
| `enrollment/index.html.twig` | Enrollment table with status/dates | Responsive M3 data table; status chips; readable dates; empty state |
| `enrollment/show.html.twig` | Enrollment details/tag, progress table with per-lesson forms/buttons, fallback progress identifiers, complete/cancel actions | Detail card; responsive progress table; buttons styled and preserved as `name="status"` submit buttons; status chips; progress section hierarchy; complete/cancel actions clearly separated |

All templates must preserve existing Twig variables, routes, form `method`/`action`, hidden `_csrf_token`, field names/ids/values, `novalidate`, `autocomplete`, `required`, `pattern`, `maxlength`, `aria-label` where present, and all button `name`/`value` semantics.

---

## 7. Self-hosted typography and icons

- Download Roboto variable WOFF2 (SIL OFL 1.1) and Material Symbols Rounded variable WOFF2/CSS (Apache-2.0) from official Google Fonts/Material Symbols sources; store license/attribution files next to the assets (implemented in UI0).
- Prefer Latin subset WOFF2; use `font-display: swap`; preload only the primary Roboto file if there is a measured need; avoid loading all weights/axes unnecessarily.
- `material-symbols.css` maps the icon font with a `.material-symbols-rounded` class; use `font-variation-settings` only for required axes. Icons are decorative (`aria-hidden="true"`) unless the control is icon-only, in which case provide an accessible name via `aria-label` or visually hidden text.
- Icon usage is selective: navigation/admin actions, alert severity, empty states and status chips; do not replace clear text labels with ambiguous icons.
- Do not add Google Fonts or jsDelivr `<link>`/`<script>` tags; update CSP only if a policy exists (`style-src 'self'; font-src 'self'` compatible).

---

## 8. Migration phases and PR sequence

Each PR is reviewable and keeps all application behavior unchanged. Before pushing the next PR, analyse and merge the previous eligible PR.

| PR | Scope | Exit gate |
|---|---|---|
| **UI0 — Foundation** | Add `tokens.css` (generated light/dark M3 palettes from `#2457c5`, semantic success/warning/info roles), `base.css` reset/layout/typography/focus/skip link, component skeleton; self-host Roboto + Material Symbols with licenses; update base asset links/meta; add a design-token README/usage note. No template component rewrite yet. | Visual smoke of base page; tokens unique/defined; contrast checks light/dark; no route/behavior change; `lint:twig`, functional tests pass |
| **UI1 — Shell and identity/account** | Migrate `base.html.twig` top app bar/nav/skip link/flash banners; migrate login/register/request-reset/reset/account/password templates and shared form/button/banner components. | Auth/account flows pass functional tests; keyboard/focus/skip link checks; 360px and 1280px layouts; dark mode check |
| **UI2 — Organisation and admin** | Migrate organisation index/members and admin users index/show: cards, filter forms, data tables, chips, danger actions, pagination. | Organisation/admin functional tests pass; responsive tables; last-admin/danger actions preserved; accessibility/keyboard checks |
| **UI3 — Course, learning, enrollment** | Migrate course index/new/edit, learning index/show, enrollment index/show, lesson prose; nested course authoring hierarchy and progress forms. | All course/learning/enrollment functional tests pass; route parity; responsive tables; form control names/values/CSRF unchanged; dark mode |
| **UI4 — Cleanup and QA** | Remove legacy `app.css` classes and obsolete selectors; verify no template uses old classes; final accessibility/contrast/reduced-motion/zoom/dark-mode checks; update docs/README/screenshots/decision notes. | Full CI (MySQL 8.4 + MariaDB 12.3), `lint:twig`, container lint, PHPStan/CS, manual viewport matrix, no legacy classes |

### Gates for every UI PR

1. No controller/route/schema changes; `RouteParityTest` remains green.
2. Functional tests (especially forms/auth/admin/course/enrollment flows) pass.
3. `php bin/console lint:twig templates` passes; Twig templates remain valid; no missing CSS asset links.
4. Manual UI checks: light/dark (`prefers-color-scheme`), 360px compact, 768px medium, 1280px expanded, keyboard-only navigation, 200% zoom, `prefers-reduced-motion`.
5. No JS dependency for primary flows; no external asset requests.
6. No legacy `app.css` selector remains in final state (UI4).

---

## 9. Testing and quality matrix

| Area | Verification |
|---|---|
| Templating | `php bin/console lint:twig templates`; route/functional tests; template render smoke for all 19 templates |
| Behavioral preservation | Existing functional/integration suites; route parity (49 routes); CSRF hidden fields; form names/values/buttons preserved |
| Accessibility | Keyboard navigation, focus order/visible focus, skip link, heading hierarchy, labels/`aria-describedby`/`aria-invalid`, table captions/scope, contrast light+dark, 200% zoom, reduced motion; automated axe/Lighthouse as available |
| Responsive | Compact 360px, medium 768px, expanded 1280px; no horizontal page overflow; table wrappers; touch targets |
| Theme | `prefers-color-scheme: light` and `dark`; verify semantic success/warning/error/info contrast in both |
| Assets | Self-hosted WOFF2 loads locally/offline; license files present; no CDN requests; font fallback renders |
| Visual review | Capture before/after screenshots for key pages (base/nav, auth form, admin table, course edit nested forms, enrollment progress, dark mode) for review/regression |
| Tooling | `lint:container`, PHPStan max, CS Fixer, composer validation; no new PHP runtime dependency |

---

## 10. Risks and mitigations

| Risk | Mitigation |
|---|---|
| Current UI is custom, not Bootstrap; assumptions about Bootstrap classes are wrong | Treat `app.css` and templates as baseline; no Bootstrap removal; audit classes via this document before/after each PR |
| Owned CSS becomes an unmaintained mini-framework | Keep token/component layers small and documented; one component spec (§5), no one-off selectors; extend only with reuse; use the token table as contract |
| `@material/web` maintenance mode / incomplete components avoided | No Material Web dependency; native HTML + CSS avoids shadow DOM/JS maintenance; revisit only if official web component set becomes complete and maintained |
| Font/icon payload and licensing | Subset WOFF2, preload selectively, `font-display: swap`, fallback stack; include license files (Roboto SIL OFL 1.1; Material Symbols Apache-2.0); UI0 fonts are 43 KB + 40 KB |
| Dark-mode/contrast failures | Generate palettes via M3 color utilities; check theme roles and semantic custom roles in both schemes; automated/manual contrast audit |
| Form/action regressions during markup rewrite | Preserve every `method`/`action`/hidden CSRF/name/value/type/autocomplete/required; run functional tests after each template group; never alter form flow in a UI PR |
| Expressive motion or large shapes reduce admin density/accessibility | Selective Expressive: restrained admin density, subtle motion only, `prefers-reduced-motion`, 48px targets |
| Tables overflow on mobile | Responsive wrapper with horizontal scroll, keep captions/actions; evaluate stacked mobile cards only if tested and no actions hidden |
| External asset/privacy/CSP issues | Self-host all fonts/icons/CSS; no CDN references; check CSP compatibility |
| Browser CSS support differences | Use baseline modern CSS features with fallbacks; test Chrome/Firefox/Safari; avoid experimental selectors for core layout |

---

## 11. Definition of done

- [ ] All 19 templates use the M3 component/class system; no legacy `public/assets/app.css` selectors or classes remain.
- [ ] `tokens.css` defines complete light/dark M3 roles from seed `#2457c5`, plus accessible success/warning/info semantic roles; `prefers-color-scheme` switching verified.
- [ ] Self-hosted Roboto and Material Symbols assets and license files exist under `public/assets`; no Google CDN/jsDelivr request at runtime.
- [ ] All auth, account, organisation, admin, course, learning and enrollment flows pass existing functional tests; forms/CSRF/names/values/routes unchanged.
- [ ] Keyboard-only, screen-reader semantics, skip link, focus visible, 200% zoom, reduced-motion, compact/medium/expanded viewport and light/dark checks pass.
- [ ] Tables are responsive and captions/actions preserved; icons have accessible names or are decorative.
- [ ] CI passes on MySQL 8.4 and MariaDB 12.3; `lint:twig`, `lint:container`, PHPStan max, CS Fixer and route parity remain clean.
- [ ] README/docs/UI notes reflect the new M3 asset structure and decisions.

---

## Appendix A — Current CSS variables and target role mapping

| Current variable | Value | Target M3 role / usage |
|---|---|---|
| `--background` | `#f5f7fb` | `--md-sys-color-surface-container-lowest/low` / page background |
| `--surface` | `#ffffff` | `--md-sys-color-surface` / `surface-container-lowest` |
| `--text` | `#172033` | `--md-sys-color-on-surface` |
| `--muted` | `#5b6478` | `--md-sys-color-on-surface-variant` |
| `--border` | `#d7dce8` | `--md-sys-color-outline-variant` / `outline` |
| `--primary` | `#2457c5` | **seed color** for palette generation; do not reuse raw hex as the only token |
| `--primary-hover` | `#1b45a0` | state-layer/hover of primary; replaced by M3 states |
| `--danger-bg` / `--danger-text` | `#fdecec` / `#962020` | `--md-sys-color-error-container` / `--md-sys-color-on-error-container` |
| `--success-bg` / `--success-text` | `#e8f7ee` / `#17693b` | custom `--m3-color-success-container` / `--m3-color-on-success-container` |

## Appendix B — Research references

- Material Design 3: <https://m3.material.io/>
- M3 Expressive: <https://m3.material.io/blog/building-with-m3-expressive>
- Material Web (2.5.0; maintenance-mode notice): <https://github.com/material-components/material-web> and discussion <https://github.com/material-components/material-web/discussions/5642>
- Material Components for Web (archived): <https://github.com/material-components/material-components-web>
- Material Color Utilities: <https://github.com/material-foundation/material-color-utilities> (npm `@material/material-color-utilities` 0.4.0)
- Material Symbols: <https://fonts.google.com/icons> / <https://github.com/google/material-design-icons> (npm `material-symbols` 0.51.0)
- Roboto: <https://fonts.google.com/specimen/Roboto>
- BeerCSS (considered, not selected): <https://www.beercss.com/> / <https://github.com/beercss/beercss> (5.0.3, MIT)
- WCAG 2.2: <https://www.w3.org/TR/WCAG22/>
- Symfony Twig/AssetMapper documentation: <https://symfony.com/doc/current/templates.html> / <https://symfony.com/doc/current/frontend/asset_mapper.html>

## Appendix C — Optional future Material Web integration

Not selected for this migration. If a future decision requires official web components:

1. Add Symfony Asset Mapper/importmap support (`importmap.php`, package install, JS build or local vendor).
2. Use `@material/web` components only where they cover the need (button/text-field/select/dialog/tabs/switch) and own CSS for cards, tables, top app bar, navigation, banners/snackbar.
3. Ensure form participation, server-rendered validation/error association and CSRF hidden inputs work with custom elements.
4. Re-evaluate maintenance status and component coverage before committing to a rewrite.
