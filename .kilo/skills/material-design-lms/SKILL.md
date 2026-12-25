---
name: material-design-lms
description: Guides Material Design 3 UI/UX implementation in SovereignStack-LMS (Symfony 7.4 + Twig + CSS custom properties). Enforces M3 tonal surface hierarchy, selective M3 Expressive accents, restrained admin table density, self-hosted Roboto + PUA Material Symbols, and WCAG 2.2 AA light/dark parity.
metadata:
  project: SovereignStack-LMS
---

# Material Design 3 for SovereignStack-LMS

Apply this skill whenever building or updating Twig templates, CSS layers, or UI components in SovereignStack-LMS.

## Authoritative Project Grounding

- **Design Plan & Tokens:** Follow `meta/docs/MATERIAL-DESIGN-UI-UX-MIGRATION.md`, `meta/docs/MATERIAL-DESIGN-TOKENS.md`, and `meta/docs/MATERIAL-DESIGN-TEMPLATE-RESEARCH.md`.
- **Zero-Build CSS Layers:** `@layer reset, base, layout, components, utilities;` inside `public/assets/css/`. Color/type/shape/elevation/motion tokens live in `public/assets/css/tokens.css` (`--md-sys-*` and `--m3-*`). Never hardcode raw hex values in `components.css` or inline `<style>` tags in Twig.
- **Server-Rendered Symfony/Twig:** Keep native HTML forms, `method`/`action`, `_csrf_token`, `novalidate`, field `name`/`id`, `autocomplete`, and submit button `name`/`value` contracts untouched. No JS framework, no `@material/web`, no Bootstrap, and no external CDNs.

## Material Design 3 LMS Rules

1. **Tonal Hierarchy Over Heavy Shadows:** Set the page canvas to `--md-sys-color-surface-container-low`, primary auth/form/content cards to `--md-sys-color-surface-container-lowest` with `1px solid var(--md-sys-color-outline-variant)`, and table/inset headers to `--md-sys-color-surface-container`.
2. **Top App Bar & Navigation:** Use `.m3-top-app-bar` on `--md-sys-color-surface` with `1px` bottom border, pill active indicator (`aria-current="page"`, `--md-sys-color-secondary-container`), skip link (`.m3-skip-link` → `#main-content`), and clean mobile wrapping without JavaScript.
3. **Severity-Accurate Flash Banners:** Use `.m3-banner` with semantic container tokens, leading Material Symbols PUA icon (`aria-hidden="true"`), `role="alert"` for `error`/`danger`/`warning`, and `role="status"` for `success`/`info`. Never use `side-tab` left accent bars on rounded containers.
4. **Auth & Utility Forms:** Center auth screens in `.m3-auth-shell` (`max-width: 28rem`), use `48px` minimum height outlined inputs (`.m3-field__control`), link helper hints and field errors via `aria-describedby` and `aria-invalid="true"`, and use plain-English copy.
5. **Buttons & Touch Targets:** Standardize every button on `.m3-button` variants (`--filled` default, `--tonal`, `--outlined`, `--text`, `--danger`), minimum `44px` height (`48px` in forms/auth), pill radius (`--md-sys-shape-corner-full`), visible `:focus-visible` ring, and no layout-shifting hover rules.
6. **Self-Hosted PUA Material Symbols:** Render icons with `<span class="material-symbols-rounded" aria-hidden="true">&#xE...;</span>` using the 39-glyph subset documented in `meta/docs/MATERIAL-DESIGN-TOKENS.md` (do not use ligature words).

## Mandatory Verification Before Completion

- Run `php bin/console lint:twig templates` and `vendor/bin/phpunit --testsuite unit,architecture,functional`.
- Run `ui_detect_antipatterns`, `ui_a11y_audit_twig`, and `ui_contrast_audit` (via MCP or plugin tools).
- Verify rendered desktop (`1280px`) and mobile (`390px`) light and dark DOM/computed styles.
