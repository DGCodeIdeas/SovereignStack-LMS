# Material Design 3 Design Tokens & Assets (UI0)

| Field | Value |
|---|---|
| Document ID | SS-LMS-UI-TOKENS-001 |
| Version | 1.0 |
| Date | 2026-12-24 |
| Related plan | [`MATERIAL-DESIGN-UI-UX-MIGRATION.md`](MATERIAL-DESIGN-UI-UX-MIGRATION.md) (UI0 + UI1) |
| Status | UI0 + UI1 implemented: tokens, base/component M3 CSS, self-hosted Roboto/Material Symbols, shell + auth/account + error templates live; UI2–UI4 pending |

## 1. Files

| File | Purpose |
|---|---|
| `public/assets/css/tokens.css` | M3 light/dark color roles, extended success/warning/info roles, typography, shape, elevation, motion, state and spacing tokens |
| `public/assets/css/base.css` | Roboto `@font-face`, reset, base typography/focus/reduced-motion, layout classes, skip link |
| `public/assets/css/components.css` | M3 top app bar/nav, banners, auth/content cards, outlined fields, pill buttons, details, chips, responsive data tables, plus temporary legacy-class mappings until UI2–UI4 |
| `public/assets/css/material-symbols.css` | Self-hosted Material Symbols Rounded subset `@font-face` / `.material-symbols-rounded` / `.m3-icon` |
| `public/assets/fonts/roboto/roboto-latin-variable.woff2` | Roboto variable Latin subset (43 KB) |
| `public/assets/fonts/roboto/OFL.txt` | Roboto license (SIL Open Font License 1.1) |
| `public/assets/fonts/material-symbols/material-symbols-rounded.woff2` | Material Symbols Rounded subset (40 KB, 39 PUA glyphs) |
| `public/assets/fonts/material-symbols/LICENSE.txt` | Material Symbols license (Apache-2.0) |

`templates/base.html.twig` loads only these four M3 stylesheets (legacy `app.css` is no longer linked) and provides:
- `color-scheme: light dark` and light/dark `theme-color` meta tags;
- a `.m3-skip-link` to `#main-content`;
- `.m3-top-app-bar` with active route indicator (`aria-current="page"`);
- severity-aware `.m3-banner` flash roles (`alert` for error/danger/warning, `status` for success/info);
- `id="main-content"` on the main region.

## 2. Color generation

- **Seed:** `#2457c5` (current brand primary).
- **Tool:** `@material/material-color-utilities` **0.3.0** (used locally; 0.4.0 latest at research time had broken Node ESM imports).
- **Scheme:** `SchemeContent` light/dark with contrast level `0`. Chosen for a brand-faithful M3 palette (primary `#003fa4`, primary container `#2457c5` in light; dark primary `#b3c5ff`), while M3 Expressive is applied selectively through shape, type, elevation and motion tokens rather than rotating the brand palette.
- **Generated roles:** primary/on-primary/primary-container/on-primary-container, secondary/tertiary + containers, error + container, surface/surface-variant/surface-dim/surface-bright/surface-container-lowest/low/high/highest, outline/outline-variant, shadow/scrim, inverse-surface/on-surface/primary, background/on-background, surface-tint.
- **Token naming:** `--md-sys-color-*` (M3 roles), `--md-sys-typescale-*`, `--md-sys-shape-*`, `--md-sys-elevation-*`, `--md-sys-motion-*`, `--md-sys-state-*`, `--m3-space-*`.
- **Theme switching:** `:root` light tokens; `@media (prefers-color-scheme: dark) { :root { ... } }` dark tokens. No JavaScript theme toggle in this migration.

### 2.1 Extended semantic roles

M3 does not define success/warning/info roles. They are generated as tonal extensions from these seeds:

| Role | Seed | Light tones (base / on / container / on-container) | Dark tones |
|---|---|---|---|
| Success | `#1e8e3e` | 40 / 100 / 90 / 10 | 80 / 20 / 30 / 90 |
| Warning | `#8a5a00` | 40 / 100 / 90 / 10 | 80 / 20 / 30 / 90 |
| Info | `#00639b` | 40 / 100 / 90 / 10 | 80 / 20 / 30 / 90 |

Token names: `--m3-color-success`, `--m3-color-on-success`, `--m3-color-success-container`, `--m3-color-on-success-container` (same pattern for `warning` and `info`). Paired contrast ratios are asserted by `tests/Architecture/DesignTokensTest.php` (≥4.5:1 in both schemes).

## 3. Typography, shape, motion

- **Roboto** variable Latin WOFF2, `font-weight: 100 900`, `font-display: swap`, system fallback stack; self-hosted, no Google Fonts CDN request.
- **M3 typescale tokens:** display/headline/title/body/label sizes, line heights and weights for large/medium/small.
- **Shape tokens:** none (0), extra-small (4), small (8), medium (12), large (16), extra-large (28), full (9999px).
- **Elevation:** levels 0–5.
- **Motion:** short/medium/long/extra-long durations plus standard/emphasized easing; `prefers-reduced-motion` collapses animation/transition durations in `base.css`.
- **State layers:** hover 0.08, focus 0.10, pressed 0.10, dragged 0.16, disabled content/container opacities.

## 4. Material Symbols subset

The full variable font is 5.2 MB, so UI0 ships a **40 KB PUA-codepoint subset** (39 core icons). The subset intentionally has no GSUB ligature words; use HTML entities/codepoints and `aria-hidden="true"` for decorative icons, with text labels or `aria-label` for controls.

| Icon | Codepoint | Icon | Codepoint |
|---|---|---|---|
| `home` | `U+E9B2` | `menu` | `U+E5D2` |
| `dashboard` | `U+E871` | `school` | `U+E80C` |
| `groups` | `U+F233` | `admin_panel_settings` | `U+EF3D` |
| `account_circle` | `U+F20B` | `logout` | `U+E9BA` |
| `login` | `U+EA77` | `search` | `U+EF7A` |
| `add` | `U+E145` | `edit` | `U+F097` |
| `delete` | `U+E92E` | `check_circle` | `U+F0BE` |
| `error` | `U+F8B6` | `warning` | `U+F083` |
| `info` | `U+E88E` | `arrow_back` | `U+E5C4` |
| `arrow_forward` | `U+E5C8` | `expand_more` | `U+E5CF` |
| `visibility` | `U+E8F4` | `lock` | `U+E899` |
| `mail` | `U+E159` | `calendar_month` | `U+EBCC` |
| `assignment` | `U+E85D` | `quiz` | `U+F04C` |
| `workspace_premium` | `U+E7AF` | `settings` | `U+E8B8` |
| `close` | `U+E5CD` | `filter_list` | `U+E152` |
| `chevron_right` | `U+E5CC` | `more_vert` | `U+E5D4` |
| `person` | `U+F0D3` | `badge` | `U+EA67` |
| `book` | `U+E86E` | `download` | `U+F090` |
| `upload` | `U+F09B` | `fact_check` | `U+F0C5` |
| `play_lesson` | `U+F047` | | |

Example: `<span class="material-symbols-rounded" aria-hidden="true">&#xE9B2;</span>`.

To add icons: extend the PUA list, re-subset the official Roboto/Material Symbols sources, update this table and `tests/Architecture/DesignTokensTest.php` subset guard.

## 5. Usage contract

- Component class prefix: `m3-*` (e.g. `m3-container`, `m3-page-header`, `m3-skip-link`).
- CSS layers order: `@layer reset, base, layout, components, utilities;` declared in `base.css`; legacy unlayered `app.css` remains authoritative during UI0 and is removed in UI4.
- Use semantic M3 tokens rather than raw hex values in component CSS.
- Do not add external font/CDN URLs; self-host all assets and keep licenses beside them.
- All interactive targets retain visible `:focus-visible` styles and 48px touch targets where practical; form labels/errors remain accessible.

## 6. Verification

`tests/Architecture/DesignTokensTest.php` verifies:
- required assets exist, fonts are local subsets (payload guard), and no external font/CDN URLs appear in templates/CSS;
- required M3 + extended semantic tokens are defined with unique keys in both light and dark blocks;
- key foreground/background role pairs meet WCAG AA (4.5:1 text pairs, 3:1 outline/surface);
- `base.html.twig` links the new assets and contains the skip-link/main target.

`php bin/console lint:twig templates`, unit/architecture, integration and functional suites remain the UI0 gates.
