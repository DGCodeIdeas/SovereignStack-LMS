# Material Design 3 UI/UX Template Research & Synthesis

| Field | Value |
|---|---|
| Document ID | SS-LMS-UI-RESEARCH-001 |
| Version | 1.0 |
| Date | 2026-12-24 |
| Baseline | `main` at `c2a0a8a` (merge of PR #40, post-UI0/initial UI1) |
| Related plans | [`MATERIAL-DESIGN-UI-UX-MIGRATION.md`](MATERIAL-DESIGN-UI-UX-MIGRATION.md), [`MATERIAL-DESIGN-TOKENS.md`](MATERIAL-DESIGN-TOKENS.md), [`PRODUCTION-READINESS-PLAN.md`](PRODUCTION-READINESS-PLAN.md) |

---

## 1. Search engines and registries queried

To avoid converging on one ecosystem or generic AI SaaS pattern, template discovery and critical UI/UX counter-research were run across **14 open and obscure search engines / registries** on 2026-12-24:

| Engine / Registry | Query focus | Notable findings |
|---|---|---|
| **DuckDuckGo HTML** | `material design 3 html css dashboard template open source`, `material design 3 lms` | BeerCSS, MDUI, Creative Tim, Goodash, ThemeSelection Materio Academy, Anvil M3 |
| **Marginalia Search** (`search.marginalia.nu` & `old-search`) | `material design template css`, `material design admin dashboard html` | Lightweight indie HTML/CSS essays, minimalist static CSS patterns, anti-bloat critiques |
| **Mojeek** | `material design 3 dashboard template html css` | Independent index surfacing framework-free CSS system discussions and documentation portals |
| **Lobste.rs** | `material design` stories | Critical engineering discussions: Jens Oliver Meiert's Material Design flaws (density/whitespace), M3 Expressive critiques (`xylight.dev`) |
| **HN Algolia** | `material design 3 web css` | BeerCSS discussions, Material Web maintenance-mode threads, M3 token ergonomics |
| **Dev.to API** | `tag=materialdesign` | Practical Material 3 web-component and CSS-variable dark-mode patterns |
| **Wiby** | `material design css` | Plain-HTML baseline contrast against heavy JS frameworks |
| **GitHub Search CLI** | `material design 3 dashboard`, `material 3 admin template`, `material design lms` | `creativetimofficial/material-dashboard-free`, `royce002/bs5-material3-dashboard`, `onllm-dev/onWatch`, `zdhxiong/mdui`, `beercss/beercss` |
| **GitLab Public API** | `material design template` | Self-hosted dashboard forks and Material SCSS themes |
| **Codeberg API** | `material design template` | Open-source non-GitHub M3/CSS experiments |
| **NPM Registry** | `material design 3 css ui` | `@material/web` 2.5.0 (maintenance mode), `beercss` 5.0.3, `mdui` 2.1.x, `material-symbols` 0.51.0, `@material/material-color-utilities` |
| **Packagist** | `material design` | PHP/Symfony integration landscape (no maintained Symfony 7.4 M3 bundle) |
| **Archive.org** | `material design dashboard template` | Historical M1/M2 dashboard templates illustrating outdated floating-header anti-patterns to avoid |
| **SourceForge & Wikipedia** | `material design dashboard template` / `Material Design 3` | Historical evolution from Material 1 paper-shadow metaphor to M3 tonal surfaces |

---

## 2. Comparative analysis of 8 varied sample templates

### 2.1 Materio Academy / LMS Dashboard (`demos.themeselection.com/.../app-academy-dashboard.html`)
- **Domain fit:** Closest direct LMS reference (Academy/Course dashboard).
- **Layout & navigation:** Persistent collapsible left navigation rail/drawer paired with a compact top utility bar (theme switcher Light/Dark/System, notifications, profile menu).
- **Key LMS patterns:** Welcome summary band with metric chips (hours spent, assessments, completions), Popular Instructors list, Top Courses list, Course Progress data table with inline linear progress indicators and status chips.
- **What to adopt:** Clear separation between navigation shell, page summary header, and data-dense course/enrolment tables; explicit progress indicators and status chips.
- **What to reject:** Heavy Bootstrap JS bundle, decorative illustration clutter, and soft drop shadows on every sibling card (`gpt-thin-border-wide-shadow` smell).

### 2.2 MaterialM Admin (`bootstrapdemos.wrappixel.com/materialM/dist/main/index.html`)
- **Layout & navigation:** Responsive vertical/horizontal rail with icon-leading nav items, boxed/side authentication layouts (split brand/context vs single centered card), and dark/light surface parity.
- **Key patterns:** Consistent 12px–16px card radii (`--md-sys-shape-corner-medium`/`large`), pill-shaped active nav indicator (`primary-container` fill + `on-primary-container` ink), restrained 1px `outline-variant` borders on dark cards instead of glowing shadows.
- **What to adopt:** Pill-shaped active navigation state (`border-radius: 9999px`, `primary-container` tint), centered auth card geometry (`28rem` max width), and clear distinction between primary filled CTAs and outlined/tonal secondary actions.
- **What to reject:** Multi-page Bootstrap JS dependencies, RTL/layout widget chrome, and gradient hero banners.

### 2.3 Creative Tim Material Dashboard (`creativetimofficial/material-dashboard`)
- **Inspected files:** `pages/dashboard.html`, `pages/sign-in.html`, `assets/css/material-dashboard.css`.
- **Observations:** Uses a fixed left sidebar, outlined form inputs (`input-group-outline`), and floating gradient card headers on auth/metric cards.
- **What to reject (critical):** Floating overlapping pink/dark gradient headers (`mt-n4` overlapping card tops) and heavy coloured box-shadows are **Material 1/2 legacy tells**, not Material Design 3. M3 replaces floating shadows with tonal surface hierarchy (`surface-container-low`, `surface-container`, `surface-container-high`) and restrained hairline outlines (`outline-variant`).

### 2.4 BeerCSS 5.0.3 (`beercss/beercss` — `src/materialDesign3/page.vue`, `src/gmail/page.vue`, `src/cdn/beer.css`)
- **Architecture:** Pure semantic HTML + CSS M3 Expressive (~14.5 kB brotli) without React/Vue coupling.
- **Key patterns:**
  - `nav.left` / `nav.top` responsive navigation bar using semantic `<nav>` + icon+label `<a class="...">` links.
  - `main.surface-container.round.padding` shell giving clear tonal contrast between the outer page ground (`--md-sys-color-surface-container`) and elevated white/dark cards (`--md-sys-color-surface` / `--md-sys-color-surface-container-lowest`).
  - Semantic `<fieldset>` / `<label>` / `<input>` / `<table>` / `<article>` elements styled directly with M3 state layers (`hover` 8%, `focus` 10%).
- **What to adopt:** Semantic HTML shell with tonal ground vs card contrast, crisp 4px/8px/12px/16px/28px M3 shape hierarchy, and zero-JS navigation responsiveness.
- **What to reject:** Adopting BeerCSS's single-letter utility class names (`.s`, `.m`, `.l`, `.row.max`) which obscure intent in Twig templates; use explicit `.m3-*` classes instead.

### 2.5 MDUI (`zdhxiong/mdui` v2 & v3 M3 Expressive)
- **Architecture:** Framework-agnostic M3 Web Components + CSS token variables (`--mdui-color-*`, `--mdui-shape-corner-*`, `--mdui-typescale-*`).
- **Key patterns:** Strict separation of layout chrome (`top-app-bar`, `navigation-rail`, `layout-main`), `chip` variants (assist, filter, input, suggestion), linear progress bars, and outlined vs filled text-field states.
- **What to adopt:** M3 chip anatomy (leading icon + label, `outline-variant` border, `8px` small corner radius per M3 chip spec rather than oversized pills everywhere), outlined text-field height (`48px` minimum), and clear focus-ring contrast.
- **What to reject:** Custom shadow-DOM web components (`<mdui-text-field>`) which complicate Symfony server-rendered form submission, `novalidate` validation feedback, and CSRF hidden inputs.

### 2.6 onWatch Dashboard (`onllm-dev/onWatch` — `internal/web/static/style.css`)
- **Architecture:** Production Go + HTML + CSS dashboard with zero frontend framework and full light/dark mode.
- **Key patterns:**
  - Explicit **5-step surface ladder**: `--surface-page`, `--surface-card`, `--surface-raised`, `--surface-inset`, `--surface-row-hover`.
  - Dedicated **ink tokens** vs **fill tokens** (`--accent-teal-ink` for WCAG AA text on surfaces vs `--accent-teal` for badges/fills).
  - Compact tabular numeric data (`font-variant-numeric: tabular-nums`), responsive breakpoints (`<= 900px`, `<= 640px`), and zero horizontal page overflow.
- **What to adopt:** Tonal surface stepping (`surface-container-low` page ground vs `surface-container-lowest` form/content cards vs `surface-container` inset/table headers), `tabular-nums` on counts/dates/pages, and separate ink vs container tokens for semantic alerts.

### 2.7 Anvil M3 & Goodash M3
- **Key patterns:** Clean split between primary task area and contextual sidebar metadata; restrained use of Expressive 28px extra-large corners only for hero/auth/empty-state cards while keeping dense admin tables at 12px (`medium`) and inputs at 8px (`small`).

### 2.8 Critical UX & Accessibility Counter-Research (`meiert.com`, `impeccable` craft floor, WCAG 2.2)
- **Material Design density trap (Jens Oliver Meiert):** Over-padding cards, oversized hero titles, and repetitive nested cards starve information density in admin/instructor workflows. Fix: flatten nested cards (use proximity, hairline dividers, and headings instead of boxes inside boxes), widen the main content container to `80rem` (`1280px`) so multi-column admin/course/enrolment tables breathe without cramped scrolling, and keep auth forms focused at `28rem`.
- **AI-slop & M1/M2 tells to ban:** No side-tab accent borders on rounded alerts/cards, no gradient headings/text, no neon dark-mode glow shadows, no decorative eyebrow kickers above every `<h1>`, no pulsing status dots, and no unlabelled icon-only controls.

---

## 3. Concrete UI/UX rules derived for SovereignStack-LMS

1. **Shell & tonal ground:** Page ground uses `--md-sys-color-surface-container-low` (light `#f3f3fd`, dark `#191b22`); primary cards and forms sit on `--md-sys-color-surface-container-lowest` (light `#ffffff`, dark `#0c0e14`) with a crisp `1px solid var(--md-sys-color-outline-variant)` edge—avoiding floating heavy shadows on every card row.
2. **M3 Top App Bar & navigation:** Full-width sticky/clean top bar (`--md-sys-color-surface`, `1px` bottom `outline-variant`), brand mark with Material Symbols icon, pill-shaped active nav indicator (`aria-current="page"`, `--md-sys-color-secondary-container` fill + `--md-sys-color-on-secondary-container` text), and clean wrap/horizontal scroll on `360px` viewports with ≥ `44px–48px` touch height.
3. **Severity-accurate banners:** Flash messages use `.m3-banner` with semantic container tokens (`success`, `warning`, `info`, `error`), a leading Material Symbol PUA icon (`aria-hidden="true"`), `role="alert"` for `error`/`danger`/`warning` and `role="status"` for `success`/`info` (fixing the current `role="status"` bug on error flashes).
4. **Auth & form craft:** Centered `28rem` `.m3-auth-shell` with `24px–32px` padding, `16px` (`--md-sys-shape-corner-large`) corners, `48px` min-height outlined inputs (`--md-sys-shape-corner-small`), explicit `aria-invalid="true"` + `aria-describedby` linking inputs to hints and error paragraphs, and full-width or aligned primary filled buttons.
5. **Button system:** Unified `.m3-button` hierarchy across filled (`.m3-button`), tonal (`.m3-button--tonal`), outlined (`.m3-button--outlined`), text (`.m3-button--text`), and error/danger (`.m3-button--danger`), all ≥ `44px` (`48px` on primary/auth), full pill radius (`9999px`), state-layer hover/focus, and `prefers-reduced-motion` support.
6. **Information-dense tables:** `.m3-table-container` horizontal scroll wrapper, `surface-container` header row, `tabular-nums`, `<caption>`, `scope="col"`, and clean inline action buttons without hiding columns.
7. **Unified light + dark parity:** All legacy `.site-header`, `.form`, `.button`, `.panel`, `.details`, `.alert`, `.tag`, `.data-table`, `.lesson-content`, `.organisation-list` selectors are retired or styled with M3 tokens inside `@layer components` in `components.css` so dark mode works cleanly across every LMS page immediately.
